<?php
declare(strict_types=1);
require_once dirname(__DIR__,2).'/bootstrap.php';
use Pazardayiz\Infrastructure\Database;
use Pazardayiz\Identity\{Realm,AccountStore,SessionStore,Authorization,RoleManagement,MfaStore,EnrollmentAuthority,Totp,VerifiedSessionStore};

(function():void{
    $db=Database::connect();
    $check=static function(bool $ok,string $label):void{if(!$ok)throw new RuntimeException('AC12 '.$label);echo "PASS AC12 $label\n";};
    $denied=static function(callable $operation,string $label)use($check):void{
        try{$operation();}catch(RuntimeException|InvalidArgumentException){$check(true,$label);return;}
        $check(false,$label);
    };
    $companies=[];$accounts=[];$key=random_bytes(32);$authorityKey=random_bytes(32);
    $password=bin2hex(random_bytes(24));$email=bin2hex(random_bytes(16)).'@example.invalid';
    $make=static function(Realm $realm,int $company)use($db,$email,$password,$key,$authorityKey,&$accounts):array{
        $id=(new AccountStore($db,$realm))->create($email,$password,$company);
        $accounts[]=[$realm,$id];
        $legacy=(new SessionStore($db,$realm))->login($email,$password,$company);
        $secret=random_bytes(20);
        $approval=EnrollmentAuthority::fromApproval(EnrollmentAuthority::issue($realm,$id,$company,$authorityKey),$authorityKey);
        (new MfaStore($db,$realm,$key))->enroll($approval,$email,$password,$company,$secret,Totp::code($secret,intdiv(time(),30)));
        $q=$db->prepare('SELECT last_counter FROM pz_'.$realm->value.'_mfa WHERE account_id=?');$q->execute([$id]);
        $counter=max((int)$q->fetchColumn()+1,intdiv(time(),30));
        $verified=(new VerifiedSessionStore($db,$realm,$key))->login($email,$password,Totp::code($secret,$counter),$company);
        if($verified===null)throw new RuntimeException('Verified fixture failed');
        return [$id,$legacy,$verified];
    };
    try{
        foreach([1,2] as $i){$db->exec('INSERT INTO pz_identity_companies () VALUES ()');$companies[]=(int)$db->lastInsertId();}
        [$company,$other]=$companies;
        [$ownerId,$legacy,$owner]=$make(Realm::Owner,$company);
        [$otherOwnerId,$otherLegacy,$otherOwner]=$make(Realm::Owner,$other);
        [$personnelId,$personnelLegacy,$personnel]=$make(Realm::Personnel,$company);
        [$otherPersonnelId,$otherPersonnelLegacy,$otherPersonnel]=$make(Realm::Personnel,$other);
        $manager=new RoleManagement($db);$gate=new Authorization($db);
        $token=$owner['token'];$csrf=$owner['csrf'];
        $denied(fn()=>$manager->createRole($legacy,$csrf,$company,1),'legacy owner cannot manage roles');
        $denied(fn()=>$manager->createRole($token,str_repeat('0',64),$company,1),'wrong CSRF cannot manage roles');
        $denied(fn()=>$manager->createRole($token,$csrf,$other,1),'owner cannot manage another tenant');
        $denied(fn()=>$manager->createRole($personnel['token'],$personnel['csrf'],$company,1),'personnel cannot manage roles');
        foreach([[$company,$owner],[$other,$otherOwner]] as [$tenant,$actor]){
            $manager->createBranch($actor['token'],$actor['csrf'],$tenant,1);
            $manager->createWarehouse($actor['token'],$actor['csrf'],$tenant,1,1);
            $manager->createRole($actor['token'],$actor['csrf'],$tenant,1);
            $manager->setPermission($actor['token'],$actor['csrf'],$tenant,1,'stock.read',true);
        }
        $denied(fn()=>$manager->grant($token,$csrf,$company,$otherPersonnelId,1,1,1,3600),'cross tenant grant denied');
        $denied(fn()=>$manager->grant($token,$csrf,$company,$personnelId,1,1,99,3600),'unknown warehouse denied');
        $denied(fn()=>$manager->grant($token,$csrf,$company,$personnelId,1,1,1,0),'invalid duration denied');
        $check(!$gate->permitsPersonnel($personnel['token'],$company,1,1,'stock.read'),'management default deny');
        $manager->grant($token,$csrf,$company,$personnelId,1,1,1,3600);
        $check($gate->permitsPersonnel($personnel['token'],$company,1,1,'stock.read'),'real MFA personnel grant effective');
        $check(!$gate->permitsPersonnel($otherPersonnel['token'],$other,1,1,'stock.read'),'same resource IDs do not leak grant');
        $manager->setPermission($token,$csrf,$company,1,'stock.read',false);
        $check(!$gate->permitsPersonnel($personnel['token'],$company,1,1,'stock.read'),'permission management revokes access');
        $manager->setPermission($token,$csrf,$company,1,'stock.read',true);
        $manager->setActive($token,$csrf,$company,'warehouse',1,false,1);
        $check(!$gate->permitsPersonnel($personnel['token'],$company,1,1,'stock.read'),'warehouse management disables access');
        $denied(fn()=>$manager->grant($token,$csrf,$company,$personnelId,1,1,1,3600),'inactive warehouse grant denied');
        $manager->setActive($token,$csrf,$company,'warehouse',1,true,1);
        $manager->setActive($token,$csrf,$company,'role',1,false);
        $check(!$gate->permitsPersonnel($personnel['token'],$company,1,1,'stock.read'),'role management disables access');
        $manager->setActive($token,$csrf,$company,'role',1,true);
        $manager->setActive($token,$csrf,$company,'branch',1,false);
        $check(!$gate->permitsPersonnel($personnel['token'],$company,1,1,'stock.read'),'branch management disables access');
        $manager->setActive($token,$csrf,$company,'branch',1,true);
        $manager->revoke($token,$csrf,$company,$personnelId,1,1,1);
        $check(!$gate->permitsPersonnel($personnel['token'],$company,1,1,'stock.read'),'grant management immediately revokes access');
        (new SessionStore($db,Realm::Owner))->revoke($token,$company);
        $denied(fn()=>$manager->createRole($token,$csrf,$company,2),'revoked owner cannot manage roles');
        $db->prepare('UPDATE pz_owner_accounts SET active=0 WHERE id=?')->execute([$otherOwnerId]);
        $denied(fn()=>$manager->createRole($otherOwner['token'],$otherOwner['csrf'],$other,2),'inactive owner cannot manage roles');
    }finally{
        foreach($companies as $company){
            foreach(['pz_auth_personnel_grants','pz_auth_permissions','pz_auth_warehouses','pz_auth_roles','pz_auth_branches'] as $table)$db->prepare("DELETE FROM $table WHERE company_id=?")->execute([$company]);
        }
        foreach($accounts as [$realm,$id])$db->prepare('DELETE FROM pz_'.$realm->value.'_accounts WHERE id=?')->execute([$id]);
        foreach($companies as $company)$db->prepare('DELETE FROM pz_identity_companies WHERE id=?')->execute([$company]);
    }
})();
