<?php
declare(strict_types=1);
require_once dirname(__DIR__,2).'/bootstrap.php';
use Pazardayiz\Infrastructure\Database;
use Pazardayiz\Identity\{Realm,AccountStore,SessionStore,Authorization,RoleManagement,MfaStore,EnrollmentAuthority,Totp,VerifiedSessionStore};

(function():void{
    $db=Database::connect();
    $check=static function(bool $ok,string $label):void{if(!$ok)throw new RuntimeException('AC13 '.$label);echo "PASS AC13 $label\n";};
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
        $manager=new RoleManagement($db);
        $api=new \Pazardayiz\Api\DeviceAccess($db);
        $endpoint=new \Pazardayiz\Http\ApiEndpoint($api,'https://example.invalid');
        $token=$owner['token'];$csrf=$owner['csrf'];
        foreach([[$company,$owner],[$other,$otherOwner]] as [$tenant,$actor]){
            $manager->createBranch($actor['token'],$actor['csrf'],$tenant,1);
            $manager->createWarehouse($actor['token'],$actor['csrf'],$tenant,1,1);
            $manager->createRole($actor['token'],$actor['csrf'],$tenant,1);
            $manager->setPermission($actor['token'],$actor['csrf'],$tenant,1,'api.device.read',true);
        }
        $pair=sodium_crypto_sign_keypair();$secret=sodium_crypto_sign_secretkey($pair);$public=bin2hex(sodium_crypto_sign_publickey($pair));
        $denied(fn()=>$api->register($token,$csrf,$company,$personnelId,1,1,$public,3600),'no grant no device');
        $manager->grant($token,$csrf,$company,$personnelId,1,1,1,3600);
        $denied(fn()=>$api->register($legacy,$csrf,$company,$personnelId,1,1,$public,3600),'legacy owner rejected');
        $denied(fn()=>$api->register($token,str_repeat('0',64),$company,$personnelId,1,1,$public,3600),'bad CSRF rejected');
        $denied(fn()=>$api->register($token,$csrf,$company,$otherPersonnelId,1,1,$public,3600),'cross tenant account rejected');
        $server=['HTTPS'=>'on','HTTP_X_PZ_COMPANY'=>(string)$company,'HTTP_ORIGIN'=>'https://example.invalid','CONTENT_TYPE'=>'application/json','HTTP_X_CSRF_TOKEN'=>$csrf];
        $cookies=['__Host-pz-owner'=>$token];
        $body=json_encode(['account_id'=>$personnelId,'branch_id'=>1,'warehouse_id'=>1,'public_key'=>$public,'seconds'=>3600],JSON_THROW_ON_ERROR);
        $check($endpoint->handle('POST','/api/v1/devices',array_replace($server,['HTTP_ORIGIN'=>'https://evil.invalid']),$cookies,$body)->status===403,'registration origin rejected');
        $response=$endpoint->handle('POST','/api/v1/devices',$server,$cookies,$body);
        $check($response->status===201,'MFA owner registers device');$id=$response->body['device_id'];
        $signed=static function(int $tenant,?int $time=null,?string $nonce=null)use($secret,$id):array{
            $time??=time();$nonce??=bin2hex(random_bytes(16));
            return ['HTTPS'=>'on','HTTP_X_PZ_COMPANY'=>(string)$tenant,'HTTP_X_PZ_DEVICE'=>$id,'HTTP_X_PZ_TIMESTAMP'=>(string)$time,'HTTP_X_PZ_NONCE'=>$nonce,'HTTP_X_PZ_SIGNATURE'=>bin2hex(sodium_crypto_sign_detached(\Pazardayiz\Api\DeviceAccess::message($id,$tenant,$time,$nonce),$secret))];
        };
        $call=fn(array $s)=>$endpoint->handle('GET','/api/v1/device',$s,[],'');
        $s=$signed($company);
        $check($call(array_replace($s,['HTTPS'=>'off']))->status===403,'HTTP rejected');
        $check($call(array_replace($s,['HTTP_X_PZ_SIGNATURE'=>str_repeat('0',128)]))->status===401,'forged proof rejected');
        $check($call($signed($other))->status===401,'wrong tenant rejected even signed');
        $check($call($signed($company,time()-120))->status===401,'stale proof rejected');
        $r=$call($s);$check($r->status===200&&$r->body['account_id']===$personnelId&&$r->body['warehouse_id']===1,'signed read exact scope');
        $check($call($s)->status===401,'replay rejected');
        $manager->setPermission($token,$csrf,$company,1,'api.device.read',false);
        $check($call($signed($company))->status===403,'permission revoke immediate');
        $manager->setPermission($token,$csrf,$company,1,'api.device.read',true);
        $manager->setActive($token,$csrf,$company,'warehouse',1,false,1);
        $check($call($signed($company))->status===403,'warehouse disabled');
        $manager->setActive($token,$csrf,$company,'warehouse',1,true,1);
        $check($call($signed($company,time()+120))->status===401,'future proof rejected');
        $check($endpoint->handle('POST','/api/v1/device',$s,[],'')->status===405,'wrong method rejected');
        $check($endpoint->handle('GET','/api/v1/device',$s,[],'{}')->status===400,'unsigned body rejected');
        $check($endpoint->handle('GET','/api/v1/device',['HTTPS'=>'on','HTTP_X_PZ_COMPANY'=>(string)$company],$cookies,'')->status===400,'owner cookie not device authentication');
        $manager->setActive($token,$csrf,$company,'role',1,false);
        $check($call($signed($company))->status===403,'role disabled');
        $manager->setActive($token,$csrf,$company,'role',1,true);
        $manager->setActive($token,$csrf,$company,'branch',1,false);
        $check($call($signed($company))->status===403,'branch disabled');
        $manager->setActive($token,$csrf,$company,'branch',1,true);
        $manager->revoke($token,$csrf,$company,$personnelId,1,1,1);
        $check($call($signed($company))->status===403,'grant removed');
        $manager->grant($token,$csrf,$company,$personnelId,1,1,1,3600);
        $db->prepare('UPDATE pz_personnel_accounts SET active=0 WHERE id=?')->execute([$personnelId]);
        $check($call($signed($company))->status===403,'personnel disabled');
        $db->prepare('UPDATE pz_personnel_accounts SET active=1 WHERE id=?')->execute([$personnelId]);
        $db->prepare('UPDATE pz_owner_accounts SET active=0 WHERE id=?')->execute([$ownerId]);
        $check($call($signed($company))->status===401,'issuing owner disabled');
        $db->prepare('UPDATE pz_owner_accounts SET active=1 WHERE id=?')->execute([$ownerId]);
        $db->prepare('UPDATE pz_api_devices SET expires_at=UTC_TIMESTAMP(6) WHERE id=?')->execute([$id]);
        $check($call($signed($company))->status===401,'device expired');
        $db->prepare('UPDATE pz_api_devices SET expires_at=TIMESTAMPADD(SECOND,3600,UTC_TIMESTAMP(6)) WHERE id=?')->execute([$id]);
        // Set a deterministic current-window fixture, not a configurable limit bypass.
        $db->prepare('UPDATE pz_api_device_rate SET window_id=FLOOR(UNIX_TIMESTAMP()/60),hits=60 WHERE device_id=?')->execute([$id]);
        $r=$call($signed($company));
        if($r->status!==429){$db->prepare('UPDATE pz_api_device_rate SET window_id=FLOOR(UNIX_TIMESTAMP()/60),hits=60 WHERE device_id=?')->execute([$id]);$r=$call($signed($company));}
        $check($r->status===429&&isset($r->headers['Retry-After']),'rate ceiling and retry header');
        $db->prepare('UPDATE pz_api_device_rate SET window_id=FLOOR(UNIX_TIMESTAMP()/60)-1 WHERE device_id=?')->execute([$id]);
        $check($call($signed($company))->status===200,'new window restores quota');
        // Spawn independent PHP processes with independent database connections.
        $race=static function(array $requests):array{
            $workers=[];
            foreach($requests as $req){
                $p=proc_open([PHP_BINARY,__DIR__.'/api_race_worker.php'],[['pipe','r'],['pipe','w'],['pipe','w']],$pipes);
                if(!is_resource($p))throw new RuntimeException('Worker start failed');
                $workers[]=[$p,$pipes,$req];
            }
            foreach($workers as [$p,$pipes,$req]){
                if(trim((string)fgets($pipes[1]))!=='READY')throw new RuntimeException('Worker readiness failed');
            }
            foreach($workers as [$p,$pipes,$req]){fwrite($pipes[0],json_encode($req,JSON_THROW_ON_ERROR)."\n");fclose($pipes[0]);}
            $statuses=[];
            foreach($workers as [$p,$pipes,$req]){
                $statuses[]=(int)trim(stream_get_contents($pipes[1]));fclose($pipes[1]);
                $err=stream_get_contents($pipes[2]);fclose($pipes[2]);
                if(proc_close($p)!==0)throw new RuntimeException('Race worker failed: '.$err);
            }
            sort($statuses);return $statuses;
        };
        // Avoid crossing the UTC minute boundary during the fixed-window concurrency test.
        $remaining=60-(int)$db->query('SELECT MOD(UNIX_TIMESTAMP(),60)')->fetchColumn();
        if($remaining<8)sleep($remaining+1);
        $db->prepare('UPDATE pz_api_device_rate SET window_id=FLOOR(UNIX_TIMESTAMP()/60),hits=59 WHERE device_id=?')->execute([$id]);
        $check($race(array_map(fn()=>$signed($company),range(1,4)))===[200,429,429,429],'four concurrent workers last quota exactly one accepted');
        $db->prepare('UPDATE pz_api_device_rate SET window_id=FLOOR(UNIX_TIMESTAMP()/60),hits=0 WHERE device_id=?')->execute([$id]);
        $same=$signed($company);
        $check($race(array_fill(0,4,$same))===[200,401,401,401],'four concurrent workers same nonce exactly one accepted');
        $check(!$api->revoke($otherOwner['token'],$otherOwner['csrf'],$other,$id),'cross tenant revoke denied');
        $check($api->revoke($token,$csrf,$company,$id),'owner revokes device');
        $check($call($signed($company))->status===401,'revoked device rejected');
    }finally{
        foreach($companies as $company){
            foreach(['pz_api_devices','pz_auth_personnel_grants','pz_auth_permissions','pz_auth_warehouses','pz_auth_roles','pz_auth_branches'] as $table)$db->prepare("DELETE FROM $table WHERE company_id=?")->execute([$company]);
        }
        foreach($accounts as [$realm,$id])$db->prepare('DELETE FROM pz_'.$realm->value.'_accounts WHERE id=?')->execute([$id]);
        foreach($companies as $company)$db->prepare('DELETE FROM pz_identity_companies WHERE id=?')->execute([$company]);
    }
})();
