<?php
declare(strict_types=1);
require_once dirname(__DIR__,2).'/bootstrap.php';
use Pazardayiz\Infrastructure\Database;
use Pazardayiz\Identity\{Realm,AccountStore,SessionStore,Authorization};

(function (): void {
    $db=Database::connect();
    $check=static function(bool $ok,string $label):void {
        if(!$ok) throw new RuntimeException('AC12 '.$label);
        echo "PASS AC12 $label\n";
    };
    $db->beginTransaction();
    try {
        $db->exec('INSERT INTO pz_identity_companies () VALUES ()');
        $c=(int)$db->lastInsertId();
        $db->exec('INSERT INTO pz_identity_companies () VALUES ()');
        $other=(int)$db->lastInsertId();
        $email=bin2hex(random_bytes(12)).'@example.invalid';
        $password=bin2hex(random_bytes(16));
        $account=(new AccountStore($db,Realm::Personnel))->create($email,$password,$c);
        $sessions=new SessionStore($db,Realm::Personnel);
        $token=$sessions->login($email,$password,$c);
        $check(is_string($token),'fixture session issued');
        $gate=new Authorization($db);
        $check(!$gate->permitsPersonnel($token,$c,1,1,'stock.read'),'default deny');
        $db->prepare('INSERT INTO pz_auth_branches(company_id,id) VALUES (?,1),(?,2)')->execute([$c,$c]);
        $db->prepare('INSERT INTO pz_auth_warehouses(company_id,branch_id,id) VALUES (?,1,1),(?,1,2),(?,2,1)')->execute([$c,$c,$c]);
        $db->prepare('INSERT INTO pz_auth_roles(company_id,id) VALUES (?,1)')->execute([$c]);
        $db->prepare("INSERT INTO pz_auth_permissions VALUES (?,1,'stock.read')")->execute([$c]);
        $db->prepare('INSERT INTO pz_auth_personnel_grants VALUES (?,?,1,1,1,DATE_ADD(UTC_TIMESTAMP(6),INTERVAL 1 HOUR))')->execute([$c,$account]);
        $check(!$gate->permitsPersonnel($token,$c,1,1,'stock.read'),'password only cannot use grant');
        // Fixture models a verified session; actual MFA issuance is independently tested in mfa.php.
        $db->prepare('UPDATE pz_personnel_sessions SET mfa_verified=1,csrf_hash=? WHERE token_hash=?')->execute([hash('sha256',random_bytes(32)),hash('sha256',$token)]);
        $check($gate->permitsPersonnel($token,$c,1,1,'stock.read'),'explicit warehouse grant');
        $check(!$gate->permitsPersonnel($token,$c,1,2,'stock.read'),'other warehouse denied');
        $check(!$gate->permitsPersonnel($token,$c,2,1,'stock.read'),'other branch denied');
        $check(!$gate->permitsPersonnel($token,$other,1,1,'stock.read'),'other company denied');
        $check(!$gate->permitsPersonnel($token,$c,1,1,'stock.write'),'other operation denied');
        $check(!$gate->permitsPersonnel('owner.'.substr($token,10),$c,1,1,'stock.read'),'wrong realm denied');
        $db->prepare('UPDATE pz_auth_roles SET active=0 WHERE company_id=?')->execute([$c]);
        $check(!$gate->permitsPersonnel($token,$c,1,1,'stock.read'),'disabled role denied');
        $db->prepare('UPDATE pz_auth_roles SET active=1 WHERE company_id=?')->execute([$c]);
        $db->prepare('UPDATE pz_auth_warehouses SET active=0 WHERE company_id=? AND branch_id=1 AND id=1')->execute([$c]);
        $check(!$gate->permitsPersonnel($token,$c,1,1,'stock.read'),'disabled warehouse denied');
        $db->prepare('UPDATE pz_auth_warehouses SET active=1 WHERE company_id=? AND branch_id=1 AND id=1')->execute([$c]);
        $db->prepare('UPDATE pz_auth_personnel_grants SET expires_at=UTC_TIMESTAMP(6) WHERE company_id=?')->execute([$c]);
        $check(!$gate->permitsPersonnel($token,$c,1,1,'stock.read'),'expired grant denied');
        $db->prepare('UPDATE pz_auth_personnel_grants SET expires_at=DATE_ADD(UTC_TIMESTAMP(6),INTERVAL 1 HOUR) WHERE company_id=?')->execute([$c]);
        $db->prepare("DELETE FROM pz_auth_permissions WHERE company_id=? AND role_id=1 AND permission='stock.read'")->execute([$c]);
        $check(!$gate->permitsPersonnel($token,$c,1,1,'stock.read'),'permission removal immediately enforced');
        $db->prepare("INSERT INTO pz_auth_permissions VALUES (?,1,'stock.read')")->execute([$c]);
        $db->prepare('UPDATE pz_auth_branches SET active=0 WHERE company_id=? AND id=1')->execute([$c]);
        $check(!$gate->permitsPersonnel($token,$c,1,1,'stock.read'),'disabled branch denied');
        $db->prepare('UPDATE pz_auth_branches SET active=1 WHERE company_id=? AND id=1')->execute([$c]);
        $db->prepare('DELETE FROM pz_auth_personnel_grants WHERE company_id=? AND account_id=?')->execute([$c,$account]);
        $check(!$gate->permitsPersonnel($token,$c,1,1,'stock.read'),'grant removal immediately enforced');
        $sessions->revoke($token,$c);
        $check(!$gate->permitsPersonnel($token,$c,1,1,'stock.read'),'revoked session denied');
    } finally {$db->rollBack();}
})();
