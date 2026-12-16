<?php
declare(strict_types=1);
namespace Pazardayiz\Identity;

use PDO;
use RuntimeException;

/**
 * Independent, offline provisioning authority. Approval secrets are not
 * derived from account passwords or the MFA encryption key.
 * The provisioning process must keep the authority key outside the web runtime.
 */
final class EnrollmentAuthority
{
    private function __construct(private readonly string $token,#[\SensitiveParameter] private readonly string $key)
    {
        if(strlen($key)!==32)throw new RuntimeException('Enrollment key unavailable');
    }

    public static function issue(Realm $realm,int $account,?int $company,#[\SensitiveParameter] string $key):string
    {
        if(PHP_SAPI!=='cli'||strlen($key)!==32||$account<=0||($realm->scoped()?($company===null||$company<=0):$company!==null))throw new RuntimeException('Invalid provisioning context');
        $payload=implode(':',[$realm->value,$account,$company??0,time()+300,bin2hex(random_bytes(32))]);
        return $payload.'.'.hash_hmac('sha256',$payload,$key);
    }

    public static function fromApproval(#[\SensitiveParameter] string $token,#[\SensitiveParameter] string $key):self
    {
        if(PHP_SAPI!=='cli')throw new RuntimeException('Offline provisioning required');
        return new self($token,$key);
    }

    public function consume(PDO $db,Realm $realm,int $account,?int $company):void
    {
        if(!$db->inTransaction())throw new RuntimeException('Approval requires transaction');
        $parts=explode('.',$this->token);
        if(count($parts)!==2||!hash_equals(hash_hmac('sha256',$parts[0],$this->key),$parts[1]))throw new \InvalidArgumentException('Invalid enrollment approval');
        $fields=explode(':',$parts[0]);
        if(count($fields)!==5||$fields[0]!==$realm->value||$fields[1]!==(string)$account||$fields[2]!==(string)($company??0)||!ctype_digit($fields[3])||(int)$fields[3]<=time()||(int)$fields[3]>time()+300||!preg_match('/\A[a-f0-9]{64}\z/D',$fields[4]))throw new \InvalidArgumentException('Invalid enrollment approval scope');
        $q=$db->prepare('INSERT INTO pz_mfa_enrollment_consumed(token_hash,expires_at) VALUES (?,FROM_UNIXTIME(?))');
        $q->execute([hash('sha256',$this->token),(int)$fields[3]]);
    }
}
