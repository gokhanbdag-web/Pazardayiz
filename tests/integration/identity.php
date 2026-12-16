<?php
declare(strict_types=1);
require_once dirname(__DIR__,2).'/bootstrap.php';
use Pazardayiz\Infrastructure\Database;
use Pazardayiz\Identity\{Realm,AccountStore,SessionStore};

(function (): void {
    $db=Database::connect();
    $check=static function(bool $condition,string $label):void {
        if (!$condition) throw new RuntimeException('AC11 '.$label);
        echo "PASS AC11 $label\n";
    };
    $reject=static function(callable $operation,string $label)use($check):void {
        try {$operation();} catch (InvalidArgumentException|PDOException $e) {
            $check(true,$label);return;
        }
        $check(false,$label);
    };
    $db->beginTransaction();
    try {
        $db->exec('INSERT INTO pz_identity_companies () VALUES ()');
        $one=(int)$db->lastInsertId();
        $db->exec('INSERT INTO pz_identity_companies () VALUES ()');
        $two=(int)$db->lastInsertId();
        $email='ac11-'.bin2hex(random_bytes(8)).'@example.invalid';
        $ids=[];$tokens=[];$passwords=[];
        foreach(Realm::cases() as $realm) {
            $key=$realm->value;$company=$realm->scoped()?$one:null;
            $accounts=new AccountStore($db,$realm);
            $sessions=new SessionStore($db,$realm);
            $passwords[$key]=bin2hex(random_bytes(16));
            $ids[$key]=$accounts->create($email,$passwords[$key],$company);
            $check($accounts->authenticate(strtoupper($email),$passwords[$key],$company)===$ids[$key],"$key correct credentials");
            $check($accounts->authenticate($email,'wrong-password',$company)===null,"$key wrong password rejected");
            $reject(fn()=>$accounts->create($email,$passwords[$key],$company),"$key duplicate rejected");
            $tokens[$key]=$sessions->login($email,$passwords[$key],$company);
            $check(is_string($tokens[$key])&&$sessions->resolve($tokens[$key],$company)===$ids[$key],"$key session resolves");
            $check($sessions->login($email,'wrong-password',$company)===null,"$key bad login cannot issue session");
            $stored=$db->query("SELECT password_hash FROM pz_{$key}_accounts WHERE id=".$ids[$key])->fetchColumn();
            $check(password_get_info($stored)['algoName']==='argon2id'&&$stored!==$passwords[$key],"$key password hash");
            $q=$db->prepare("SELECT COUNT(*) FROM pz_{$key}_sessions WHERE token_hash=?");
            $q->execute([hash('sha256',$tokens[$key])]);
            $check((int)$q->fetchColumn()===1,"$key hashed token storage");
            $reject(fn()=>$accounts->authenticate($email,$passwords[$key],$realm->scoped()?null:$one),"$key invalid scope rejected");
        }
        foreach(Realm::cases() as $realm) {
            $key=$realm->value;$company=$realm->scoped()?$one:null;
            $accounts=new AccountStore($db,$realm);$sessions=new SessionStore($db,$realm);
            foreach(Realm::cases() as $other) {
                if($other===$realm)continue;
                $check($accounts->authenticate($email,$passwords[$other->value],$company)===null,"$key rejects {$other->value} password");
                $check($sessions->resolve($tokens[$other->value],$company)===null,"$key rejects {$other->value} token");
                $sessions->revoke($tokens[$other->value],$company);
                $check((new SessionStore($db,$other))->resolve($tokens[$other->value],$other->scoped()?$one:null)===$ids[$other->value],"$key cannot revoke {$other->value} token");
            }
            if($realm->scoped()){
                $check($accounts->authenticate($email,$passwords[$key],$two)===null,"$key other company login rejected");
                $check($sessions->resolve($tokens[$key],$two)===null,"$key other company session rejected");
                $sessions->revoke($tokens[$key],$two);
                $check($sessions->resolve($tokens[$key],$one)===$ids[$key],"$key other company revoke rejected");
                $reject(fn()=>$db->prepare("INSERT INTO pz_{$key}_sessions(token_hash,account_id,company_id,expires_at) VALUES (?,?,?,DATE_ADD(UTC_TIMESTAMP(6),INTERVAL 1 HOUR))")->execute([str_repeat('a',64),$ids[$key],$two]),"$key cross-company FK rejected");
                $otherId=$accounts->create($email,bin2hex(random_bytes(16)),$two);
                $check($otherId!==$ids[$key],"$key same email independent company");
            }
        }
        foreach(Realm::cases() as $realm) {
            $key=$realm->value;$company=$realm->scoped()?$one:null;
            $sessions=new SessionStore($db,$realm);
            $db->exec("UPDATE pz_{$key}_accounts SET active=0 WHERE id=".$ids[$key]);
            $check($sessions->resolve($tokens[$key],$company)===null,"$key inactive account denied");
            $db->exec("UPDATE pz_{$key}_accounts SET active=1 WHERE id=".$ids[$key]);
            $db->prepare("UPDATE pz_{$key}_sessions SET expires_at=UTC_TIMESTAMP(6) WHERE token_hash=?")->execute([hash('sha256',$tokens[$key])]);
            $check($sessions->resolve($tokens[$key],$company)===null,"$key expired token denied");
            $new=$sessions->login($email,$passwords[$key],$company);
            $check(is_string($new)&&$new!==$tokens[$key],"$key fresh token");
            $sessions->revoke($new,$company);
            $check($sessions->resolve($new,$company)===null,"$key revoked token denied");
        }
    } finally {
        $db->rollBack();
    }
})();
