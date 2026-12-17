<?php
declare(strict_types=1);
namespace Pazardayiz\Operations;

use PDO;
use RuntimeException;
use Pazardayiz\Application\UnitOfWork;

/** Trusted local service only. No caller-controlled handler, target URL or executable. */
final class Queue
{
    public const MAX_ATTEMPTS=5;
    private int $transientRetries=0;
    public function transientRetries():int {return $this->transientRetries;}
    public function __construct(private readonly PDO $db,private readonly int $leaseSeconds=30,private readonly int $lockWaitSeconds=3)
    {
        if($leaseSeconds<2||$leaseSeconds>300||$lockWaitSeconds<1||$lockWaitSeconds>10)throw new RuntimeException('Invalid operation timing');
    }
    private function tx(callable $fn):mixed
    {
        // Short, local, rollback-safe transactions only; no remote side effects to repeat.
        // READ COMMITTED avoids next-key gap contention between concurrent claim and enqueue.
        for($attempt=1;;$attempt++){
            if($this->db->inTransaction())throw new RuntimeException('Operations transaction already active');
            $this->db->exec("SET SESSION innodb_lock_wait_timeout={$this->lockWaitSeconds}");
            $this->db->exec('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
            try{return (new UnitOfWork($this->db))->run($fn);}
            catch(\PDOException $e){
                $driver=(int)($e->errorInfo[1]??0);
                if($attempt>=5||!in_array($driver,[1205,1213],true))throw $e;
                $this->transientRetries++;
                usleep(random_int(10000,50000)*$attempt);
            }
        }
    }
    private function query(string $sql,array $args=[]):\PDOStatement
    {
        $q=$this->db->prepare($sql);$q->execute($args);return $q;
    }
    private function control():string
    {
        $mode=$this->query('SELECT mode FROM pz_ops_control WHERE id=1 FOR UPDATE')->fetchColumn();
        if(!in_array($mode,['stopped','running','draining'],true))throw new RuntimeException('Operations control missing');
        return $mode;
    }
    public function mode(string $mode):void
    {
        if(!in_array($mode,['stopped','running','draining'],true))throw new RuntimeException('Invalid mode');
        $this->tx(function()use($mode){
            $prior=$this->control();
            if($prior!==$mode)$this->query('UPDATE pz_ops_control SET mode=?,worker_seen_at=NULL,scheduler_seen_at=NULL WHERE id=1',[$mode]);
        });
    }
    public function register(int $company,string $source,string $key):void
    {
        if($company<1||!preg_match('/\A[0-9a-f]{32}\z/D',$source)||!preg_match('/\A[0-9a-f]{64}\z/D',$key)||$key===str_repeat('0',64))throw new RuntimeException('Invalid source registration');
        $this->query('INSERT INTO pz_ops_source(company_id,source_id,public_key) VALUES (?,?,?)',[$company,$source,$key]);
    }
    public function revoke(int $company,string $source):void
    {
        if($this->query('UPDATE pz_ops_source SET active=0 WHERE company_id=? AND source_id=? AND active=1',[$company,$source])->rowCount()!==1)throw new RuntimeException('Active source not found');
    }
    public function schedule(int $company,bool $active):void
    {
        if($company<1)throw new RuntimeException('Invalid scope');
        if($active)$this->query('INSERT INTO pz_ops_schedule(company_id,next_at) VALUES (?,UTC_TIMESTAMP(6)) ON DUPLICATE KEY UPDATE active=1',[$company]);
        else $this->query('UPDATE pz_ops_schedule SET active=0 WHERE company_id=?',[$company]);
    }
    public static function message(int $company,string $source,int $timestamp,string $digest):string
    {
        return "PZ-OPS-WEBHOOK-V1\nPOST\n/api/v1/webhooks/inbox\n$company\n$source\n$timestamp\n$digest";
    }
    /** Exact body digest + tenant/source signature. Only opaque receipt metadata is admitted. */
    public function receive(int $company,string $source,int $timestamp,string $signature,string $body):array
    {
        if($company<1||!preg_match('/\A[0-9a-f]{32}\z/D',$source)||!preg_match('/\A[0-9a-f]{128}\z/D',$signature)||abs(time()-$timestamp)>300)return [401,'unauthorized'];
        if(strlen($body)>8192)return [413,'too_large'];
        $digest=hash('sha256',$body);
        return $this->tx(function()use($company,$source,$timestamp,$signature,$body,$digest){
            $binding=$this->query('SELECT public_key,active,last_sequence FROM pz_ops_source WHERE company_id=? AND source_id=? FOR UPDATE',[$company,$source])->fetch();
            if(!$binding||(int)$binding['active']!==1||!sodium_crypto_sign_verify_detached(hex2bin($signature),self::message($company,$source,$timestamp,$digest),hex2bin($binding['public_key'])))return [401,'unauthorized'];
            try{$event=json_decode($body,true,8,JSON_THROW_ON_ERROR);}catch(\JsonException){return [400,'invalid_event'];}
            if(!is_array($event)||json_encode($event,JSON_THROW_ON_ERROR)!==$body||count($event)!==5||($event['version']??null)!==1||($event['type']??null)!=='integration.receipt'||!is_int($event['sequence']??null)||$event['sequence']<1||$event['sequence']>9007199254740991)return [400,'invalid_event'];
            foreach(['event_id','reference_id'] as $part){if(!is_string($event[$part]??null)||!preg_match('/\A[0-9a-f]{32}\z/D',$event[$part]))return [400,'invalid_event'];}
            $prior=$this->query('SELECT digest FROM pz_ops_inbox WHERE company_id=? AND source_id=? AND event_id=?',[$company,$source,$event['event_id']])->fetchColumn();
            if($prior!==false)return hash_equals((string)$prior,$digest)?[200,'duplicate']:[409,'conflict'];
            if($event['sequence']!==(int)$binding['last_sequence']+1)return [409,'sequence_conflict'];
            $this->query('INSERT INTO pz_ops_inbox(company_id,source_id,event_id,sequence_no,reference_id,digest) VALUES (?,?,?,?,?,?)',[$company,$source,$event['event_id'],$event['sequence'],$event['reference_id'],$digest]);
            $id=(int)$this->db->lastInsertId();
            $this->query("INSERT INTO pz_ops_job(company_id,kind,inbox_id) VALUES (?,'inbox',?)",[$company,$id]);
            $this->query('UPDATE pz_ops_source SET last_sequence=? WHERE company_id=? AND source_id=?',[$event['sequence'],$company,$source]);
            return [202,'accepted'];
        });
    }
    public function tickScheduler():int
    {
        return $this->tx(function(){
            $mode=$this->control();$this->query('UPDATE pz_ops_control SET scheduler_seen_at=UTC_TIMESTAMP(6) WHERE id=1');
            if($mode!=='running')return 0;
            $due=$this->query('SELECT company_id,next_at FROM pz_ops_schedule WHERE active=1 AND next_at<=UTC_TIMESTAMP(6) ORDER BY next_at,company_id LIMIT 50 FOR UPDATE')->fetchAll();
            foreach($due as $s){
                $company=(int)$s['company_id'];
                $this->query('INSERT INTO pz_ops_reconciliation(company_id,slot_at) VALUES (?,?)',[$company,$s['next_at']]);
                $id=(int)$this->db->lastInsertId();
                $this->query("INSERT INTO pz_ops_job(company_id,kind,reconciliation_id) VALUES (?,'reconcile',?)",[$company,$id]);
                // Coalesce missed ticks; never enqueue an unbounded catch-up flood.
                $this->query('UPDATE pz_ops_schedule SET next_at=DATE_ADD(UTC_TIMESTAMP(6),INTERVAL 60 SECOND) WHERE company_id=?',[$company]);
            }
            return count($due);
        });
    }
    public function claim():?array
    {
        return $this->tx(function(){
            $mode=$this->control();$this->query('UPDATE pz_ops_control SET worker_seen_at=UTC_TIMESTAMP(6) WHERE id=1');
            if($mode!=='running')return null;
            // Exhausted crashed leases remain visible for operator reconciliation; no silent deletion.
            $this->query("UPDATE pz_ops_job SET state='dead',lease_token=NULL,lease_until=NULL,error_code='lease_exhausted' WHERE state='leased' AND lease_until<=UTC_TIMESTAMP(6) AND attempts>=5 ORDER BY lease_until LIMIT 100");
            $row=$this->query("SELECT id,company_id,attempts FROM pz_ops_job WHERE attempts<5 AND ((state IN ('ready','retry') AND available_at<=UTC_TIMESTAMP(6)) OR (state='leased' AND lease_until<=UTC_TIMESTAMP(6))) ORDER BY available_at,id LIMIT 1 FOR UPDATE SKIP LOCKED")->fetch();
            if(!$row)return null;
            $token=bin2hex(random_bytes(16));$id=(int)$row['id'];$company=(int)$row['company_id'];
            $this->query("UPDATE pz_ops_job SET state='leased',attempts=attempts+1,lease_token=?,lease_until=DATE_ADD(UTC_TIMESTAMP(6),INTERVAL {$this->leaseSeconds} SECOND),error_code=NULL WHERE id=? AND company_id=?",[$token,$id,$company]);
            return ['id'=>$id,'company'=>$company,'token'=>$token];
        });
    }
    private function locked(array $lease):array|false
    {
        return $this->query("SELECT * FROM pz_ops_job WHERE id=? AND company_id=? AND state='leased' AND lease_token=? AND lease_until>UTC_TIMESTAMP(6) FOR UPDATE",[$lease['id'],$lease['company'],$lease['token']])->fetch();
    }
    /** One short local transaction: business receipt, outbox enqueue and completion commit together. */
    public function complete(array $lease):bool
    {
        return $this->tx(function()use($lease){
            $job=$this->locked($lease);if(!$job)return false;
            $company=(int)$job['company_id'];
            switch($job['kind']){
                case 'inbox':
                    $in=$this->query('SELECT i.*,s.active FROM pz_ops_inbox i JOIN pz_ops_source s ON s.company_id=i.company_id AND s.source_id=i.source_id WHERE i.company_id=? AND i.id=? FOR UPDATE',[$company,$job['inbox_id']])->fetch();
                    if(!$in||(int)$in['active']!==1||$in['processed_at']!==null)throw new RuntimeException('Inbox state unavailable');
                    $receipt=hash('sha256',"pz-receipt-v1\n$company\n{$in['source_id']}\n{$in['event_id']}\n{$in['digest']}");
                    $this->query('INSERT INTO pz_ops_outbox(company_id,inbox_id,receipt_digest) VALUES (?,?,?)',[$company,$in['id'],$receipt]);
                    $out=(int)$this->db->lastInsertId();
                    $this->query("INSERT INTO pz_ops_job(company_id,kind,outbox_id) VALUES (?,'outbox',?)",[$company,$out]);
                    $this->query('UPDATE pz_ops_inbox SET processed_at=UTC_TIMESTAMP(6) WHERE company_id=? AND id=?',[$company,$in['id']]);break;
                case 'outbox':
                    $out=$this->query('SELECT * FROM pz_ops_outbox WHERE company_id=? AND id=? FOR UPDATE',[$company,$job['outbox_id']])->fetch();
                    if(!$out||$out['published_at']!==null)throw new RuntimeException('Outbox state unavailable');
                    // Durable local receipt sink. No remote call/provider activation in P15.
                    $this->query('INSERT INTO pz_ops_receipt(company_id,outbox_id,receipt_digest) VALUES (?,?,?)',[$company,$out['id'],$out['receipt_digest']]);
                    $this->query('UPDATE pz_ops_outbox SET published_at=UTC_TIMESTAMP(6) WHERE company_id=? AND id=?',[$company,$out['id']]);break;
                case 'reconcile':
                    $mismatch=$this->mismatches($company);
                    $this->query('UPDATE pz_ops_reconciliation SET checked_at=UTC_TIMESTAMP(6),mismatch_count=? WHERE company_id=? AND id=?',[$mismatch,$company,$job['reconciliation_id']]);break;
                default:throw new RuntimeException('Unknown handler');
            }
            $this->query("UPDATE pz_ops_job SET state='done',lease_token=NULL,lease_until=NULL,error_code=NULL WHERE id=? AND company_id=?",[$job['id'],$company]);
            return true;
        });
    }
    public function fail(array $lease):bool
    {
        return $this->tx(function()use($lease){$job=$this->locked($lease);if(!$job)return false;
            $delay=min(60,2**(int)$job['attempts']);$state=(int)$job['attempts']>=self::MAX_ATTEMPTS?'dead':'retry';
            $this->query("UPDATE pz_ops_job SET state=?,available_at=DATE_ADD(UTC_TIMESTAMP(6),INTERVAL $delay SECOND),lease_token=NULL,lease_until=NULL,error_code='handler_failed' WHERE id=? AND company_id=?",[$state,$job['id'],$job['company_id']]);return true;});
    }
    public function runOnce():bool
    {
        $lease=$this->claim();if(!$lease)return false;
        try{return $this->complete($lease);}catch(\Throwable){$this->fail($lease);return true;}
    }
    public function mismatches(int $company):int
    {
        $in=(int)$this->query("SELECT COUNT(*) FROM pz_ops_inbox i LEFT JOIN pz_ops_job j ON j.company_id=i.company_id AND j.inbox_id=i.id LEFT JOIN pz_ops_outbox o ON o.company_id=i.company_id AND o.inbox_id=i.id WHERE i.company_id=? AND (j.id IS NULL OR (i.processed_at IS NULL AND (j.state='done' OR o.id IS NOT NULL)) OR (i.processed_at IS NOT NULL AND (j.state<>'done' OR o.id IS NULL)))",[$company])->fetchColumn();
        $out=(int)$this->query("SELECT COUNT(*) FROM pz_ops_outbox o LEFT JOIN pz_ops_job j ON j.company_id=o.company_id AND j.outbox_id=o.id LEFT JOIN pz_ops_receipt r ON r.company_id=o.company_id AND r.outbox_id=o.id WHERE o.company_id=? AND (j.id IS NULL OR (o.published_at IS NULL AND (j.state='done' OR r.outbox_id IS NOT NULL)) OR (o.published_at IS NOT NULL AND (j.state<>'done' OR r.outbox_id IS NULL OR r.receipt_digest<>o.receipt_digest)))",[$company])->fetchColumn();
        return $in+$out;
    }
    public function status():array
    {
        $c=$this->query('SELECT mode,worker_seen_at,scheduler_seen_at,IF(worker_seen_at>=DATE_SUB(UTC_TIMESTAMP(6),INTERVAL 60 SECOND),1,0) AS worker_healthy,IF(scheduler_seen_at>=DATE_SUB(UTC_TIMESTAMP(6),INTERVAL 60 SECOND),1,0) AS scheduler_healthy FROM pz_ops_control WHERE id=1')->fetch();
        if(!$c)throw new RuntimeException('Operations control missing');
        $counts=array_fill_keys(['ready','leased','retry','done','dead'],0);
        foreach($this->query('SELECT state,COUNT(*) AS amount FROM pz_ops_job GROUP BY state')->fetchAll() as $row)$counts[$row['state']]=(int)$row['amount'];
        $expired=(int)$this->query("SELECT COUNT(*) FROM pz_ops_job WHERE state='leased' AND lease_until<=UTC_TIMESTAMP(6)")->fetchColumn();
        return ['mode'=>$c['mode'],'worker_healthy'=>$c['mode']==='running'&&(bool)$c['worker_healthy'],'scheduler_healthy'=>$c['mode']==='running'&&(bool)$c['scheduler_healthy'],'worker_seen_at'=>$c['worker_seen_at'],'scheduler_seen_at'=>$c['scheduler_seen_at'],'counts'=>$counts,'expired_leases'=>$expired,'drained'=>$c['mode']!=='running'&&$counts['leased']===$expired];
    }
}
