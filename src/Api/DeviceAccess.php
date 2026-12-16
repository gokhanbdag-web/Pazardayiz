<?php
declare(strict_types=1);
namespace Pazardayiz\Api;

use PDO;
use RuntimeException;
use InvalidArgumentException;

/** Ed25519 device credentials; never accept browser cookies as API credentials. */
final class DeviceAccess
{
    public const PERMISSION='api.device.read';
    public const LIMIT=60;
    public function __construct(private readonly PDO $db) {}

    private function transaction(callable $operation): mixed
    {
        if($this->db->inTransaction())throw new RuntimeException('API owns transaction');
        $this->db->beginTransaction();
        try{$result=$operation();$this->db->commit();return $result;}
        catch(\Throwable $e){if($this->db->inTransaction())$this->db->rollBack();throw $e;}
    }

    private function lockCompany(int $company): bool
    {
        $q=$this->db->prepare('SELECT id FROM pz_identity_companies WHERE id=? FOR UPDATE');
        $q->execute([$company]);return $q->fetchColumn()!==false;
    }
    private function owner(string $token,string $csrf,int $company): int
    {
        if($company<=0||!preg_match('/\Aowner\.[a-f0-9]{64}\z/D',$token)||!preg_match('/\A[a-f0-9]{64}\z/D',$csrf)||!$this->lockCompany($company))throw new RuntimeException('Forbidden');
        $q=$this->db->prepare('SELECT a.id,s.csrf_hash FROM pz_owner_sessions s JOIN pz_owner_accounts a ON a.company_id=s.company_id AND a.id=s.account_id WHERE s.token_hash=? AND s.company_id=? AND s.mfa_verified=1 AND s.expires_at>UTC_TIMESTAMP(6) AND a.active=1 FOR UPDATE');
        $q->execute([hash('sha256',$token),$company]);$r=$q->fetch();
        if(!$r||!is_string($r['csrf_hash'])||!hash_equals($r['csrf_hash'],hash('sha256',$csrf)))throw new RuntimeException('Forbidden');
        return (int)$r['id'];
    }
    private function permitted(int $company,int $account,int $branch,int $warehouse): bool
    {
        $q=$this->db->prepare('SELECT 1 FROM pz_personnel_accounts a
          JOIN pz_auth_personnel_grants g ON g.company_id=a.company_id AND g.account_id=a.id
          JOIN pz_auth_roles r ON r.company_id=g.company_id AND r.id=g.role_id
          JOIN pz_auth_permissions p ON p.company_id=r.company_id AND p.role_id=r.id
          JOIN pz_auth_branches b ON b.company_id=g.company_id AND b.id=g.branch_id
          JOIN pz_auth_warehouses w ON w.company_id=g.company_id AND w.branch_id=g.branch_id AND w.id=g.warehouse_id
          WHERE a.company_id=? AND a.id=? AND g.branch_id=? AND g.warehouse_id=? AND p.permission=? AND a.active=1 AND r.active=1 AND b.active=1 AND w.active=1 AND g.expires_at>UTC_TIMESTAMP(6) LIMIT 1 FOR UPDATE');
        $q->execute([$company,$account,$branch,$warehouse,self::PERMISSION]);return $q->fetchColumn()!==false;
    }
    public function register(string $token,string $csrf,int $company,int $account,int $branch,int $warehouse,string $publicKey,int $seconds): string
    {
        if(min($company,$account,$branch,$warehouse)<=0||$seconds<1||$seconds>2592000||!preg_match('/\A[a-f0-9]{64}\z/D',$publicKey))throw new InvalidArgumentException('Invalid device');
        return $this->transaction(function()use($token,$csrf,$company,$account,$branch,$warehouse,$publicKey,$seconds){
            $owner=$this->owner($token,$csrf,$company);
            if(!$this->permitted($company,$account,$branch,$warehouse))throw new RuntimeException('Forbidden');
            $id=bin2hex(random_bytes(16));
            $this->db->prepare('INSERT INTO pz_api_devices(id,company_id,owner_id,account_id,branch_id,warehouse_id,public_key,expires_at) VALUES (?,?,?,?,?,?,?,TIMESTAMPADD(SECOND,?,UTC_TIMESTAMP(6)))')->execute([$id,$company,$owner,$account,$branch,$warehouse,$publicKey,$seconds]);
            return $id;
        });
    }
    public function revoke(string $token,string $csrf,int $company,string $id): bool
    {
        if(!preg_match('/\A[a-f0-9]{32}\z/D',$id))throw new InvalidArgumentException('Invalid device');
        return $this->transaction(function()use($token,$csrf,$company,$id){
            $this->owner($token,$csrf,$company);
            $q=$this->db->prepare('UPDATE pz_api_devices SET revoked_at=UTC_TIMESTAMP(6) WHERE id=? AND company_id=? AND revoked_at IS NULL');
            $q->execute([$id,$company]);return $q->rowCount()===1;
        });
    }
    public static function message(string $id,int $company,int $timestamp,string $nonce): string
    {
        return implode("\n",['PZ-API-V1','GET','/api/v1/device',$id,(string)$company,(string)$timestamp,$nonce]);
    }
    /** One transaction serializes rate, replay and scope checks, including across workers. */
    public function read(string $id,int $company,int $timestamp,string $nonce,string $signature): array
    {
        if($company<=0||!preg_match('/\A[a-f0-9]{32}\z/D',$id)||!preg_match('/\A[a-f0-9]{32}\z/D',$nonce)||!preg_match('/\A[a-f0-9]{128}\z/D',$signature))return [401,['error'=>'unauthorized']];
        return $this->transaction(function()use($id,$company,$timestamp,$nonce,$signature){
            if(!$this->lockCompany($company))return [401,['error'=>'unauthorized']];
            $q=$this->db->prepare('SELECT d.*,a.active AS owner_active FROM pz_api_devices d JOIN pz_owner_accounts a ON a.company_id=d.company_id AND a.id=d.owner_id WHERE d.id=? AND d.company_id=? AND d.revoked_at IS NULL AND d.expires_at>UTC_TIMESTAMP(6) FOR UPDATE');
            $q->execute([$id,$company]);$d=$q->fetch();
            $now=(int)$this->db->query('SELECT UNIX_TIMESTAMP()')->fetchColumn();
            if(!$d||!(int)$d['owner_active']||$timestamp<$now-60||$timestamp>$now+60||!sodium_crypto_sign_verify_detached(hex2bin($signature),self::message($id,$company,$timestamp,$nonce),hex2bin($d['public_key'])))return [401,['error'=>'unauthorized']];
            $window=intdiv($now,60);
            $this->db->prepare('INSERT IGNORE INTO pz_api_device_rate(device_id,window_id,hits) VALUES (?,?,0)')->execute([$id,$window]);
            $q=$this->db->prepare('SELECT window_id,hits FROM pz_api_device_rate WHERE device_id=? FOR UPDATE');$q->execute([$id]);$rate=$q->fetch();
            $hits=(int)$rate['window_id']===$window?(int)$rate['hits']:0;
            if($hits>=self::LIMIT)return [429,['error'=>'rate_limited'],['Retry-After'=>(string)(60-$now%60)]];
            $this->db->prepare('UPDATE pz_api_device_rate SET window_id=?,hits=? WHERE device_id=?')->execute([$window,$hits+1,$id]);
            $this->db->prepare('DELETE FROM pz_api_device_nonces WHERE device_id=? AND expires_at<?')->execute([$id,$now]);
            $q=$this->db->prepare('INSERT IGNORE INTO pz_api_device_nonces(device_id,nonce,expires_at) VALUES (?,?,?)');$q->execute([$id,$nonce,$timestamp+60]);
            if($q->rowCount()!==1)return [401,['error'=>'replay']];
            if(!$this->permitted($company,(int)$d['account_id'],(int)$d['branch_id'],(int)$d['warehouse_id']))return [403,['error'=>'forbidden']];
            return [200,['device_id'=>$id,'company_id'=>$company,'account_id'=>(int)$d['account_id'],'branch_id'=>(int)$d['branch_id'],'warehouse_id'=>(int)$d['warehouse_id']]];
        });
    }
}
