<?php
declare(strict_types=1);
namespace Pazardayiz\Privacy;

use PDO;
use RuntimeException;
use InvalidArgumentException;

/** All operations own a transaction, lock tenant then live MFA owner/session, and use composite scope. */
final class Vault
{
    public function __construct(private readonly PDO $db,private readonly KeyStore $keys) {}
    private function scoped(#[\SensitiveParameter] string $token,#[\SensitiveParameter] string $csrf,int $company,callable $fn): mixed
    {
        if($company<=0||!preg_match('/\Aowner\.[a-f0-9]{64}\z/D',$token)||!preg_match('/\A[a-f0-9]{64}\z/D',$csrf))throw new Forbidden();
        if($this->db->inTransaction())throw new RuntimeException('Privacy owns transaction');
        $this->db->beginTransaction();
        try{
            $q=$this->db->prepare('SELECT id FROM pz_identity_companies WHERE id=? FOR UPDATE');$q->execute([$company]);
            if($q->fetchColumn()===false)throw new Forbidden();
            $q=$this->db->prepare('SELECT s.account_id,s.csrf_hash FROM pz_owner_sessions s JOIN pz_owner_accounts a ON a.company_id=s.company_id AND a.id=s.account_id WHERE s.token_hash=? AND s.company_id=? AND s.mfa_verified=1 AND s.expires_at>UTC_TIMESTAMP(6) AND a.active=1 FOR UPDATE');
            $q->execute([hash('sha256',$token),$company]);$actor=$q->fetch();
            if(!$actor||!is_string($actor['csrf_hash'])||!hash_equals($actor['csrf_hash'],hash('sha256',$csrf)))throw new Forbidden();
            $result=$fn((int)$actor['account_id']);
            $this->db->commit();return $result;
        }catch(\Throwable $e){if($this->db->inTransaction())$this->db->rollBack();throw $e;}
    }
    private function event(int $company,string $id,int $actor,string $action): void
    {
        $this->db->prepare('INSERT INTO pz_privacy_events(company_id,record_id,actor_id,action) VALUES (?,?,?,?)')->execute([$company,$id,$actor,$action]);
    }
    private function record(int $company,string $id): array
    {
        if(!preg_match('/\A[a-f0-9]{32}\z/D',$id))throw new InvalidArgumentException('Invalid record');
        $q=$this->db->prepare('SELECT * FROM pz_privacy_records WHERE company_id=? AND id=? FOR UPDATE');
        $q->execute([$company,$id]);$row=$q->fetch();if(!$row)throw new Missing();
        return $row;
    }
    private function now(): int {return (int)$this->db->query('SELECT UNIX_TIMESTAMP()')->fetchColumn();}
    private function aad(int $company,string $id,string $kind,int $expires): string {return "PZ-PRIVACY-V1\n$company\n$id\n$kind\n$expires";}
    private function create(string $token,string $csrf,int $company,string $kind,int $seconds,#[\SensitiveParameter] array $data): string
    {
        Policy::lifetime($seconds);
        return $this->scoped($token,$csrf,$company,function(int $actor)use($company,$kind,$seconds,$data){
            $q=$this->db->prepare('SELECT COUNT(*) FROM pz_privacy_records WHERE company_id=?');$q->execute([$company]);
            if((int)$q->fetchColumn()>=Policy::MAX_RECORDS)throw new InvalidArgumentException('Privacy record capacity');
            $id=bin2hex(random_bytes(16));$expires=$this->now()+$seconds;$nonce=random_bytes(24);
            $key=$this->keys->issue($company,$id);
            try{
                $cipher=sodium_crypto_aead_xchacha20poly1305_ietf_encrypt(json_encode($data,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE),$this->aad($company,$id,$kind,$expires),$nonce,$key);
                $this->db->prepare('INSERT INTO pz_privacy_records(company_id,id,kind,expires_epoch,nonce,ciphertext) VALUES (?,?,?,?,?,?)')->execute([$company,$id,$kind,$expires,$nonce,$cipher]);
                $this->event($company,$id,$actor,'create');return $id;
            }catch(\Throwable $e){$this->keys->erase($company,$id);throw $e;}
            finally{sodium_memzero($key);}
        });
    }
    public function contact(string $token,string $csrf,int $company,int $seconds,#[\SensitiveParameter] array $fields): string
    {return $this->create($token,$csrf,$company,'contact',$seconds,Policy::contact($fields));}
    public function upload(string $token,string $csrf,int $company,int $seconds,string $name,string $type,#[\SensitiveParameter] string $data): string
    {return $this->create($token,$csrf,$company,'text_file',$seconds,Policy::file($name,$type,$data));}
    public function export(string $token,string $csrf,int $company,string $id,string $publicKey): string
    {
        if(!preg_match('/\A[a-f0-9]{64}\z/D',$publicKey))throw new InvalidArgumentException('Invalid export recipient key');
        return $this->scoped($token,$csrf,$company,function(int $actor)use($company,$id,$publicKey){
            $row=$this->record($company,$id);
            if((int)$row['expires_epoch']<=$this->now())throw new Missing();
            $key=$this->keys->resolve($company,$id);if($key===null)throw new Missing();
            try{
                $plain=sodium_crypto_aead_xchacha20poly1305_ietf_decrypt($row['ciphertext'],$this->aad($company,$id,$row['kind'],(int)$row['expires_epoch']),$row['nonce'],$key);
                if($plain===false)throw new RuntimeException('Privacy integrity failure');
                try{
                    $payload=json_encode(['record_id'=>$id,'company_id'=>$company,'kind'=>$row['kind'],'data'=>json_decode($plain,true,16,JSON_THROW_ON_ERROR)],JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);
                    try{$sealed=sodium_crypto_box_seal($payload,hex2bin($publicKey));}catch(\SodiumException){throw new InvalidArgumentException('Invalid export recipient key');}
                    $this->event($company,$id,$actor,'export');return base64_encode($sealed);
                }finally{sodium_memzero($plain);}
            }finally{sodium_memzero($key);}
        });
    }
    public function hold(string $token,string $csrf,int $company,string $id,bool $held): void
    {
        $this->scoped($token,$csrf,$company,function(int $actor)use($company,$id,$held){
            $this->record($company,$id);
            $key=$this->keys->resolve($company,$id);if($key===null)throw new Missing();sodium_memzero($key);
            $this->keys->hold($company,$id,$held);
            $this->db->prepare('UPDATE pz_privacy_records SET legal_hold=? WHERE company_id=? AND id=?')->execute([(int)$held,$company,$id]);
            $this->event($company,$id,$actor,$held?'hold':'release');
        });
    }
    public function erase(string $token,string $csrf,int $company,string $id,bool $expiredOnly=false): void
    {
        $this->scoped($token,$csrf,$company,function(int $actor)use($company,$id,$expiredOnly){
            $row=$this->record($company,$id);
            if((int)$row['legal_hold']!==0||$this->keys->held($company,$id))throw new Held();
            if($expiredOnly&&(int)$row['expires_epoch']>$this->now())throw new Held();
            $this->keys->erase($company,$id);
            $this->db->prepare('DELETE FROM pz_privacy_records WHERE company_id=? AND id=?')->execute([$company,$id]);
            $this->event($company,$id,$actor,$expiredOnly?'expire':'erase');
        });
    }
}
