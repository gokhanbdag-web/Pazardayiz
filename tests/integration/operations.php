<?php
declare(strict_types=1);
require dirname(__DIR__,2).'/bootstrap.php';
use Pazardayiz\Infrastructure\Database;
use Pazardayiz\Operations\Queue;
$db=Database::connect();$queue=new Queue($db,2);
$check=static function(bool $ok,string $label):void{if(!$ok)throw new RuntimeException('AC15 '.$label);echo "PASS AC15 $label\n";};
$q=static function(string $sql,array $args=[])use($db):PDOStatement{$x=$db->prepare($sql);$x->execute($args);return $x;};
$count=static fn(string $sql,array $args=[]):int=>(int)$q($sql,$args)->fetchColumn();
$root=dirname(__DIR__,2);
$spawn=static function(array $args)use($root):array{
    $proc=proc_open([PHP_BINARY,...$args],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes,$root);
    if(!is_resource($proc))throw new RuntimeException('Cannot spawn CLI subprocess');fclose($pipes[0]);stream_set_timeout($pipes[1],10);return [$proc,$pipes];
};
$finish=static function(array $child):array{[$p,$pipes]=$child;$out=stream_get_contents($pipes[1]);$err=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);return [proc_close($p),$out,$err];};
$cli=static function(array $args,bool $success=true)use($spawn,$finish):array{[$code,$out]=$finish($spawn(['bin/operations.php',...$args]));if(($code===0)!==$success)throw new RuntimeException('Unexpected operations exit: '.$args[0]);return $success?json_decode($out,true,8,JSON_THROW_ON_ERROR):[];};
$lifecycle=static function(string $cmd)use($spawn,$finish):void{[$code]=$finish($spawn(['bin/lifecycle.php',$cmd]));if($code!==0)throw new RuntimeException('Lifecycle fixture failed');};
$wait=static function(callable $predicate,string $label)use($check):void{for($i=0;$i<100;++$i){if($predicate()){$check(true,$label);return;}usleep(100000);}throw new RuntimeException('AC15 timeout '.$label);};
$request=static function(string $method,string $path,array $headers=[],string $body=''):array{
    $ctx=stream_context_create(['http'=>['method'=>$method,'header'=>implode("\r\n",$headers),'content'=>$body,'ignore_errors'=>true,'timeout'=>10],'ssl'=>['cafile'=>getenv('PZ_TEST_CA'),'verify_peer'=>true,'verify_peer_name'=>true]]);
    $raw=file_get_contents('https://localhost:8443'.$path,false,$ctx);if($raw===false)throw new RuntimeException('TLS transport unavailable');
    $h=http_get_last_response_headers();return [(int)explode(' ',$h[0])[1],json_decode($raw,true,8,JSON_THROW_ON_ERROR)];
};
$path='/api/v1/webhooks/inbox';$event=static fn(int $sequence,string $eventId,string $ref):string=>json_encode(['version'=>1,'type'=>'integration.receipt','event_id'=>$eventId,'sequence'=>$sequence,'reference_id'=>$ref],JSON_THROW_ON_ERROR);
$sign=static function(int $company,string $source,string $body,string $private,?int $when=null):array{$when??=time();return ['Content-Type: application/json','X-PZ-Company: '.$company,'X-PZ-Source: '.$source,'X-PZ-Timestamp: '.$when,'X-PZ-Signature: '.bin2hex(sodium_crypto_sign_detached(Queue::message($company,$source,$when,hash('sha256',$body)),$private))];};
$pair=sodium_crypto_sign_keypair();$private=sodium_crypto_sign_secretkey($pair);$public=bin2hex(sodium_crypto_sign_publickey($pair));
$other=sodium_crypto_sign_keypair();$otherPrivate=sodium_crypto_sign_secretkey($other);$otherPublic=bin2hex(sodium_crypto_sign_publickey($other));$source=bin2hex(random_bytes(16));
$db->exec('INSERT INTO pz_identity_companies () VALUES ()');$a=(int)$db->lastInsertId();$db->exec('INSERT INTO pz_identity_companies () VALUES ()');$b=(int)$db->lastInsertId();
$active=[];
try{
    $check($cli(['status'])['mode']==='stopped','installed operations default stopped');
    $db->beginTransaction();$q('SELECT mode FROM pz_ops_control WHERE id=1 FOR UPDATE')->fetchColumn();
    $lockChild=$spawn(['tests/integration/operations_lock_fixture.php']);$active[]=$lockChild;
    $ready=fgets($lockChild[1][1]);if(trim((string)$ready)!=='READY')throw new RuntimeException('Lock retry process unavailable');
    usleep(1400000);$db->commit();
    [$lockExit,$lockOut,$lockErr]=$finish($lockChild);array_pop($active);
    $check($lockExit===0&&str_contains($lockOut,'RETRY_COMPLETED'),'real MariaDB lock timeout recovers via bounded transaction retry');
    $cli(['source:register',(string)$a,$source,$public]);$cli(['source:register',(string)$b,$source,$otherPublic]);
    $id=bin2hex(random_bytes(16));$ref=bin2hex(random_bytes(16));$body=$event(1,$id,$ref);$proof=$sign($a,$source,$body,$private);
    $check($request('POST',$path,$proof,$body)===[202,['status'=>'accepted']],'real verified TLS signed event accepted');
    $check($request('POST',$path,$proof,$body)===[200,['status'=>'duplicate']],'stable idempotent webhook repeat');
    $changed=$event(1,$id,bin2hex(random_bytes(16)));
    $check($request('POST',$path,$sign($a,$source,$changed,$private),$changed)[0]===409,'same event differing digest denied');
    $wrong=$event(3,bin2hex(random_bytes(16)),$ref);
    $check($request('POST',$path,$sign($a,$source,$wrong,$private),$wrong)[0]===409,'out-of-order sequence denied');
    $check($request('POST',$path,$sign($b,$source,$body,$private),$body)[0]===401,'cross-tenant signed replay denied');
    $check($request('POST',$path,$sign($b,$source,$body,$otherPrivate),$body)[0]===202,'independent tenant same source/event ID accepted');
    $check($request('POST',$path,$sign($a,$source,$body,$private,time()-301),$body)[0]===401,'stale signed event denied');
    $check($request('POST',$path,$proof,$changed)[0]===401,'changed signed body denied');
    $duplicateKey=substr($body,0,-1).',"version":1}';
    $check($request('POST',$path,$sign($a,$source,$duplicateKey,$private),$duplicateKey)[0]===400,'ambiguous duplicate JSON key denied');
    $check($request('POST',$path.'?x=1',$proof,$body)[0]===400,'unsigned query denied');
    $check($request('GET',$path,$proof)[0]===405,'method denied');
    $check($request('POST',$path,$proof,str_repeat('x',8193))[0]===413,'bounded transport body');
    $bad=json_encode(['version'=>1,'type'=>'unknown','event_id'=>$id,'sequence'=>2,'reference_id'=>$ref],JSON_THROW_ON_ERROR);
    $check($request('POST',$path,$sign($a,$source,$bad,$private),$bad)[0]===400,'undeclared event handler denied');
    $check($count('SELECT COUNT(*) FROM pz_ops_inbox WHERE company_id IN (?,?)',[$a,$b])===2&&$count('SELECT COUNT(*) FROM pz_ops_job WHERE company_id IN (?,?)',[$a,$b])===2,'transactional scoped inbox and one job each');
    $cli(['worker:once']);$check($count("SELECT COUNT(*) FROM pz_ops_job WHERE state='ready' AND company_id IN (?,?)",[$a,$b])===2,'stopped worker cannot claim');
    $cli(['start']);
    // Crash after the real database lease has committed. Kill the actual child, not a simulated flag.
    $crash=$spawn(['tests/integration/operations_crash_fixture.php']);$active[]=$crash;
    $line=fgets($crash[1][1]);if(!$line)throw new RuntimeException('Crash lease not obtained');$lease=json_decode($line,true,8,JSON_THROW_ON_ERROR);
    $check($count("SELECT COUNT(*) FROM pz_ops_job WHERE id=? AND state='leased' AND attempts=1",[$lease['id']])===1,'separate process committed lease');
    $cross=$lease;$cross['company']=$lease['company']===$a?$b:$a;
    $check(!$queue->complete($cross),'cross tenant lease fencing');
    proc_terminate($crash[0],9);$finish($crash);array_pop($active);
    $cli(['drain']);$check($cli(['status'])['mode']==='draining','drain stops new claims');$cli(['worker:once']);
    $check($count("SELECT COUNT(*) FROM pz_ops_job WHERE state='ready' AND company_id IN (?,?)",[$a,$b])===1,'drain preserves pending jobs');
    sleep(3);$check(!$queue->complete($lease),'expired fencing token rejected');
    $check($cli(['status'])['drained']===true,'expired lease reported after drain');
    $cli(['start']);
    $w1=$spawn(['bin/operations.php','worker:run']);$active[]=$w1;$w2=$spawn(['bin/operations.php','worker:run']);$active[]=$w2;
    $wait(fn()=>$count('SELECT COUNT(*) FROM pz_ops_receipt WHERE company_id IN (?,?)',[$a,$b])===2,'crashed job reclaims and both real workers publish durable receipts');
    $check($count('SELECT attempts FROM pz_ops_job WHERE id=?',[$lease['id']])===2,'crash lease reclaimed exactly once');
    $check($count('SELECT COUNT(*) FROM pz_ops_outbox WHERE company_id IN (?,?)',[$a,$b])===2,'transactional outbox exactly once per inbox');
    $check(!$queue->complete($lease)&&$queue->mismatches($a)===0&&$queue->mismatches($b)===0,'old fenced lease cannot duplicate and queue reconciles');
    $cli(['schedule:enable',(string)$a]);$cli(['schedule:enable',(string)$b]);
    $s1=$spawn(['bin/operations.php','scheduler:run']);$active[]=$s1;$s2=$spawn(['bin/operations.php','scheduler:run']);$active[]=$s2;
    $wait(fn()=>$count('SELECT COUNT(*) FROM pz_ops_reconciliation WHERE company_id IN (?,?) AND checked_at IS NOT NULL AND mismatch_count=0',[$a,$b])===2,'two real schedulers generate one reconciliation each');
    $check($count('SELECT COUNT(*) FROM pz_ops_reconciliation WHERE company_id IN (?,?)',[$a,$b])===2,'scheduler duplicate slot prevented');
    $status=$cli(['status']);$check($status['worker_healthy']&&$status['scheduler_healthy'],'operator live process health');
    $cli(['drain']);while($active){$child=array_shift($active);[$exit,$out,$err]=$finish($child);$check($exit===0&&str_contains($out,'Operations process stopped'),'real process drains and exits (exit='.$exit.', diagnostic='.substr(trim($err),0,200).')');}
    $check($cli(['status'])['drained']===true,'drain confirms no active lease');
    $original=$q('SELECT receipt_digest FROM pz_ops_receipt WHERE company_id=?',[$a])->fetchColumn();
    $q('UPDATE pz_ops_receipt SET receipt_digest=? WHERE company_id=?',[str_repeat('0',64),$a]);
    $check($queue->mismatches($a)===1&&$queue->mismatches($b)===0,'reconciliation detects contained receipt mismatch');
    $q('UPDATE pz_ops_receipt SET receipt_digest=? WHERE company_id=?',[$original,$a]);
    $body2=$event(2,bin2hex(random_bytes(16)),$ref);
    $check($request('POST',$path,$sign($a,$source,$body2,$private),$body2)[0]===202,'durable intake during drain');
    $cli(['source:revoke',(string)$a,$source]);$check($request('POST',$path,$sign($a,$source,$body2,$private),$body2)[0]===401,'revocation denies replay');
    $cli(['start']);$cli(['worker:once']);
    $retry=$q("SELECT id,attempts,state,available_at>UTC_TIMESTAMP(6) AS backoff_pending FROM pz_ops_job WHERE company_id=? AND state='retry'",[$a])->fetch();
    $check($retry&&(int)$retry['attempts']===1&&(int)$retry['backoff_pending']===1,'handler failure rolls back and schedules bounded retry');
    $check($count('SELECT COUNT(*) FROM pz_ops_outbox WHERE company_id=?',[$a])===1,'failed handler has no partial outbox');
    $cli(['worker:once']);$check($count('SELECT attempts FROM pz_ops_job WHERE id=?',[$retry['id']])===1,'retry backoff prevents immediate retry');
    // Accelerate only disposable fixture timestamps, not implementation backoff.
    for($i=2;$i<=5;$i++){$q('UPDATE pz_ops_job SET available_at=UTC_TIMESTAMP(6) WHERE id=?',[$retry['id']]);$cli(['worker:once']);}
    $check($count("SELECT COUNT(*) FROM pz_ops_job WHERE id=? AND state='dead' AND attempts=5 AND error_code='handler_failed'",[$retry['id']])===1,'retry cap retains dead letter');
    $cli(['stop']);$check($cli(['status'])['mode']==='stopped','operator stop');
    $restart=$cli(['start']);$check(!$restart['worker_healthy']&&!$restart['scheduler_healthy'],'restart does not inherit old heartbeat');$lifecycle('maintenance:on');$check($cli(['status'])['mode']==='stopped'&&$cli(['status'])['maintenance']===true,'P10 maintenance stops operations');
    $cli(['worker:once'],false);$check($request('POST',$path,$proof,$body)[0]===503,'maintenance rejects webhook ingress');
    $lifecycle('maintenance:off');$check($cli(['status'])['mode']==='stopped'&&!$cli(['status'])['maintenance'],'P10 resume requires explicit operations start');
    $check($queue->mismatches($a)===0&&$queue->mismatches($b)===0,'verified queue reconciliation including dead letter');
}finally{
    if($db->inTransaction())$db->rollBack();
    foreach($active as $child){if(is_resource($child[0])){proc_terminate($child[0],9);$finish($child);}}
    $queue->mode('stopped');
    foreach(['pz_ops_job','pz_ops_receipt','pz_ops_outbox','pz_ops_inbox','pz_ops_reconciliation','pz_ops_schedule','pz_ops_source'] as $table)$q("DELETE FROM $table WHERE company_id IN (?,?)",[$a,$b]);
    $q('DELETE FROM pz_identity_companies WHERE id IN (?,?)',[$a,$b]);
}
