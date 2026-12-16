<?php
declare(strict_types=1);
namespace Pazardayiz\Identity;

use PDO;
use RuntimeException;
use InvalidArgumentException;

final class VerifiedSessionStore
{
    public function __construct(private readonly PDO $db,private readonly Realm $realm,#[\SensitiveParameter] private readonly string $key) {}
    private function scope(?int $company): array
    {
        if($this->realm->scoped() ? ($company===null || $company<=0) : $company!==null) throw new InvalidArgumentException('Invalid company scope');
        return $company===null?[]:[$company];
    }
    public function login(string $email,#[\SensitiveParameter] string $password,#[\SensitiveParameter] string $code,?int $company=null): ?array
    {
        $scope=$this->scope($company);
        if($this->db->inTransaction()) throw new RuntimeException('Login owns transaction');
        $this->db->beginTransaction();
        try{
            $accounts='pz_'.$this->realm->value.'_accounts';
            $sessions='pz_'.$this->realm->value.'_sessions';
            $where=$scope?' AND company_id=?':'';
            $id=(new AccountStore($this->db,$this->realm))->authenticate($email,$password,$company);
            if($id===null){$this->db->commit();return null;}
            $q=$this->db->prepare("SELECT password_hash,active FROM $accounts WHERE id=?$where FOR UPDATE");
            $q->execute([$id,...$scope]);$row=$q->fetch(PDO::FETCH_ASSOC);
            if(!$row || !(int)$row['active'] || !password_verify($password,$row['password_hash'])){$this->db->commit();return null;}
            if(!(new MfaStore($this->db,$this->realm,$this->key))->consume($id,$company,$code)){$this->db->commit();return null;}
            $token=$this->realm->value.'.'.bin2hex(random_bytes(32));$csrf=bin2hex(random_bytes(32));
            $columns=$scope?',company_id':'';$values=$scope?',?':'';
            $this->db->prepare("INSERT INTO $sessions(token_hash,account_id,expires_at,mfa_verified,csrf_hash$columns) VALUES (?,?,DATE_ADD(UTC_TIMESTAMP(6),INTERVAL 1 HOUR),1,?$values)")->execute([hash('sha256',$token),$id,hash('sha256',$csrf),...$scope]);
            $this->db->commit();
            return ['token'=>$token,'csrf'=>$csrf];
        }catch(\Throwable $e){if($this->db->inTransaction())$this->db->rollBack();throw $e;}
    }
    public function resolve(#[\SensitiveParameter] string $token,?int $company=null,#[\SensitiveParameter] ?string $csrf=null): ?int
    {
        $scope=$this->scope($company);
        if(!preg_match('/\A'.$this->realm->value.'\.[a-f0-9]{64}\z/D',$token)) return null;
        $sessions='pz_'.$this->realm->value.'_sessions';$accounts='pz_'.$this->realm->value.'_accounts';
        $join=$scope?' AND a.company_id=s.company_id':'';$where=$scope?' AND s.company_id=?':'';
        $q=$this->db->prepare("SELECT a.id,s.csrf_hash FROM $sessions s JOIN $accounts a ON a.id=s.account_id$join WHERE s.token_hash=? AND s.expires_at>UTC_TIMESTAMP(6) AND s.mfa_verified=1 AND a.active=1$where");
        $q->execute([hash('sha256',$token),...$scope]);$row=$q->fetch(PDO::FETCH_ASSOC);
        if(!$row || !is_string($row['csrf_hash']))return null;
        if($csrf!==null && (!preg_match('/\A[a-f0-9]{64}\z/D',$csrf)||!hash_equals($row['csrf_hash'],hash('sha256',$csrf))))return null;
        return (int)$row['id'];
    }
    public function logout(string $token,?int $company,string $csrf): bool
    {
        if($this->resolve($token,$company,$csrf)===null)return false;
        (new SessionStore($this->db,$this->realm))->revoke($token,$company);
        return true;
    }
}
