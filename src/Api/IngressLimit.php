<?php
declare(strict_types=1);
namespace Pazardayiz\Api;
use PDO;
use RuntimeException;

/** Bounded storage. Bucket zero is global; 1..4096 are peer-network shards.
 * Only the transport peer is trusted, never arbitrary forwarding headers.
 */
final class IngressLimit
{
    public const PEER_LIMIT=300;
    public const GLOBAL_LIMIT=6000;
    public function __construct(private readonly PDO $db) {}

    public static function bucket(string $peer): int
    {
        $packed=inet_pton($peer);
        if($packed===false)throw new RuntimeException('Missing valid transport peer');
        if(strlen($packed)===16){
            if(substr($packed,0,12)===str_repeat("\0",10)."\xff\xff")$packed=substr($packed,12);
            else $packed=substr($packed,0,8); // IPv6 /64
        }
        return 1+(hexdec(substr(hash('sha256',$packed),0,3)));
    }

    /** Returns zero when admitted, otherwise seconds until the next UTC window. */
    public function admit(string $peer): int
    {
        $bucket=self::bucket($peer);
        if($this->db->inTransaction())throw new RuntimeException('Ingress owns transaction');
        $this->db->beginTransaction();
        try{
            // Duplicate INSERT IGNORE may take a shared record lock; concurrent
            // upgrades to FOR UPDATE can deadlock. Acquire an exclusive lock
            // directly with a no-op upsert, always global before peer.
            $this->db->exec('INSERT INTO pz_api_ingress_rate(bucket,window_id,hits) VALUES (0,0,0) ON DUPLICATE KEY UPDATE bucket=VALUES(bucket)');
            $q=$this->db->query('SELECT window_id,hits FROM pz_api_ingress_rate WHERE bucket=0 FOR UPDATE');
            $global=$q->fetch();
            $now=(int)$this->db->query('SELECT UNIX_TIMESTAMP()')->fetchColumn();
            $window=intdiv($now,60);
            $retry=60-$now%60;
            $hits=(int)$global['window_id']===$window?(int)$global['hits']:0;
            if($hits>=self::GLOBAL_LIMIT){$this->db->commit();return $retry;}
            $this->db->prepare('INSERT INTO pz_api_ingress_rate(bucket,window_id,hits) VALUES (?,0,0) ON DUPLICATE KEY UPDATE bucket=VALUES(bucket)')->execute([$bucket]);
            $q=$this->db->prepare('SELECT window_id,hits FROM pz_api_ingress_rate WHERE bucket=? FOR UPDATE');
            $q->execute([$bucket]);$row=$q->fetch();
            $local=(int)$row['window_id']===$window?(int)$row['hits']:0;
            if($local>=self::PEER_LIMIT){$this->db->commit();return $retry;}
            $q=$this->db->prepare('UPDATE pz_api_ingress_rate SET window_id=?,hits=? WHERE bucket=?');
            $q->execute([$window,$hits+1,0]);$q->execute([$window,$local+1,$bucket]);
            $this->db->commit();return 0;
        }catch(\Throwable $e){if($this->db->inTransaction())$this->db->rollBack();throw $e;}
    }
}
