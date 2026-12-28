<?php
declare(strict_types=1);
namespace Pazardayiz\Identity;

use PDO;
use RuntimeException;
use InvalidArgumentException;

final class MfaStore
{
    public function __construct(private readonly PDO $db,private readonly Realm $realm,#[\SensitiveParameter] private readonly string $key)
    {
        if(strlen($key)!==32 || !function_exists('sodium_crypto_secretbox')) throw new RuntimeException('MFA key unavailable');
    }
    private function scope(?int $company): array
    {
        if($this->realm->scoped() ? ($company===null || $company<=0) : $company!==null) throw new InvalidArgumentException('Invalid company scope');
        return $company===null ? [] : [$company];
    }
    private function context(int $account,?int $company): string
    {
        return $this->realm->value.':'.($company??0).':'.$account.':';
    }
    // Initial enrollment is restricted to trusted provisioning, with credentials and possession proof.
    public function enroll(EnrollmentAuthority $authority,string $email,#[\SensitiveParameter] string $password,?int $company,#[\SensitiveParameter] string $secret,#[\SensitiveParameter] string $proof): void
    {
        if($this->db->inTransaction())throw new RuntimeException('Enrollment owns transaction');
        $this->db->beginTransaction();
        try {
            $this->enrollInTransaction($authority,$email,$password,$company,$secret,$proof);
            $this->db->commit();
        } catch(\Throwable $e) {
            if($this->db->inTransaction())$this->db->rollBack();
            throw $e;
        }
    }

    public function enrollInTransaction(EnrollmentAuthority $authority,string $email,#[\SensitiveParameter] string $password,?int $company,#[\SensitiveParameter] string $secret,#[\SensitiveParameter] string $proof): void
    {
        if(!$this->db->inTransaction())throw new RuntimeException('Enrollment requires transaction');
        $scope=$this->scope($company);
        $account=(new AccountStore($this->db,$this->realm))->authenticate($email,$password,$company);
        if($account===null) throw new InvalidArgumentException('Enrollment credentials invalid');
        if(strlen($secret)<20 || strlen($secret)>64) throw new InvalidArgumentException('Invalid MFA secret');
        $counter=Totp::matchingCounter($secret,$proof,time());
        if($counter===null) throw new InvalidArgumentException('MFA possession proof required');
        $nonce=random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $box=$nonce.sodium_crypto_secretbox($this->context($account,$company).$secret,$nonce,$this->key);
        $table='pz_'.$this->realm->value.'_mfa';
        $columns=$scope?',company_id':'';
        $values=$scope?',?':'';

            $authority->consume($this->db,$this->realm,$account,$company);
            $accounts='pz_'.$this->realm->value.'_accounts';
            $where=$scope?' AND company_id=?':'';
            $q=$this->db->prepare("SELECT password_hash,active FROM $accounts WHERE id=?$where FOR UPDATE");
            $q->execute([$account,...$scope]);
            $row=$q->fetch(PDO::FETCH_ASSOC);
            if(!$row||!(int)$row['active']||!password_verify($password,$row['password_hash']))throw new InvalidArgumentException('Enrollment credentials invalid');
            $this->db->prepare("INSERT INTO $table(account_id,secret_box,last_counter$columns) VALUES (?,?,?$values)")->execute([$account,$box,$counter,...$scope]);
            $sessions='pz_'.$this->realm->value.'_sessions';
            $this->db->prepare("DELETE FROM $sessions WHERE account_id=?$where")->execute([$account,...$scope]);

    }
    // Locks and consumes the counter atomically. Caller must own a transaction.
    public function consume(int $account,?int $company,#[\SensitiveParameter] string $code): bool
    {
        if(!$this->db->inTransaction()) throw new RuntimeException('MFA requires transaction');
        $scope=$this->scope($company);
        $table='pz_'.$this->realm->value.'_mfa';
        $where='account_id=?'.($scope?' AND company_id=?':'');
        $q=$this->db->prepare("SELECT secret_box,last_counter,failures,(blocked_until>UTC_TIMESTAMP(6)) AS blocked,(blocked_until<=UTC_TIMESTAMP(6)) AS elapsed FROM $table WHERE $where FOR UPDATE");
        $q->execute([$account,...$scope]);
        $row=$q->fetch(PDO::FETCH_ASSOC);
        if(!$row || (int)$row['blocked']===1) return false;
        $box=$row['secret_box'];
        $plain=sodium_crypto_secretbox_open(substr($box,SODIUM_CRYPTO_SECRETBOX_NONCEBYTES),substr($box,0,SODIUM_CRYPTO_SECRETBOX_NONCEBYTES),$this->key);
        $context=$this->context($account,$company);
        if($plain===false || !str_starts_with($plain,$context)) return false;
        $counter=Totp::matchingCounter(substr($plain,strlen($context)),$code,time());
        if($counter===null || $counter<=(int)$row['last_counter']){
            $failures=((int)$row['elapsed']===1?0:(int)$row['failures'])+1;
            $blocked=$failures>=5?'DATE_ADD(UTC_TIMESTAMP(6),INTERVAL 5 MINUTE)':'NULL';
            $this->db->prepare("UPDATE $table SET failures=?,blocked_until=$blocked WHERE $where")->execute([$failures,$account,...$scope]);
            return false;
        }
        $this->db->prepare("UPDATE $table SET last_counter=?,failures=0,blocked_until=NULL WHERE $where")->execute([$counter,$account,...$scope]);
        return true;
    }
}
