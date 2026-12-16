<?php
declare(strict_types=1);
require_once dirname(__DIR__,2).'/bootstrap.php';
use Pazardayiz\Infrastructure\Database;
use Pazardayiz\Identity\{Realm,AccountStore,SessionStore,MfaStore,EnrollmentAuthority,Totp,VerifiedSessionStore};
use Pazardayiz\Http\IdentityEndpoint;

(function():void{
    $db=Database::connect();
    $check=static function(bool $value,string $label):void{if(!$value)throw new RuntimeException('AC12 '.$label);echo "PASS AC12 $label\n";};
    $check(Totp::code('12345678901234567890',1)==='287082','RFC TOTP vector');
    $key=random_bytes(32);$password=bin2hex(random_bytes(20));
    $db->exec('INSERT INTO pz_identity_companies () VALUES ()');$company=(int)$db->lastInsertId();
    $endpoint=new IdentityEndpoint($db,'https://example.invalid',$key);
    $server=['HTTPS'=>'on','HTTP_ORIGIN'=>'https://example.invalid','CONTENT_TYPE'=>'application/json'];
    foreach(Realm::cases() as $realm){
        $scope=$realm->scoped()?$company:null;$email=bin2hex(random_bytes(12)).'@example.invalid';
        $account=(new AccountStore($db,$realm))->create($email,$password,$scope);
        $store=new VerifiedSessionStore($db,$realm,$key);
        $secret=random_bytes(20);$counter=intdiv(time(),30);
        $code=Totp::code($secret,$counter);
        $check($store->login($email,$password,$code,$scope)===null,$realm->value.' unenrolled rejected');
        $authorityKey=random_bytes(32);
        $approval=EnrollmentAuthority::issue($realm,$account,$scope,$authorityKey);
        try{
            (new MfaStore($db,$realm,$key))->enroll(EnrollmentAuthority::fromApproval($approval,random_bytes(32)),$email,$password,$scope,$secret,Totp::code($secret,intdiv(time(),30)));
            $check(false,$realm->value.' forged approval accepted');
        }catch(\InvalidArgumentException){$check(true,$realm->value.' forged approval denied');}
        $authority=EnrollmentAuthority::fromApproval($approval,$authorityKey);
        (new MfaStore($db,$realm,$key))->enroll($authority,$email,$password,$scope,$secret,Totp::code($secret,intdiv(time(),30)));
        try{
            (new MfaStore($db,$realm,$key))->enroll($authority,$email,$password,$scope,$secret,Totp::code($secret,intdiv(time(),30)));
            $check(false,$realm->value.' approval reused');
        }catch(\PDOException){$check(true,$realm->value.' approval reuse denied');}
        try {
            (new MfaStore($db,$realm,$key))->enroll($authority,$email,'wrong-password',$scope,random_bytes(20),$code);
            $check(false,$realm->value.' wrong enrollment password');
        } catch (\InvalidArgumentException) {
            $check(true,$realm->value.' wrong enrollment password denied');
        }
        $legacy=(new SessionStore($db,$realm))->login($email,$password,$scope);
        $check($store->resolve($legacy,$scope)===null,$realm->value.' password only denied');
        $headers=$server;if($scope!==null)$headers['HTTP_X_PZ_COMPANY']=(string)$scope;
        $path='/auth/'.$realm->value;
        // Enrollment consumes its counter. Use the next unused counter in the normal +1 window.
        $q=$db->prepare('SELECT last_counter FROM pz_'.$realm->value.'_mfa WHERE account_id=?');
        $q->execute([$account]);$used=(int)$q->fetchColumn();
        $counter=max($used+1,intdiv(time(),30));
        $code=Totp::code($secret,$counter);
        $payload=json_encode(['email'=>$email,'password'=>$password,'code'=>$code],JSON_THROW_ON_ERROR);
        $check($endpoint->handle('POST',$path.'/login',array_replace($headers,['HTTPS'=>'off']),[],$payload)->status===403,$realm->value.' HTTP denied');
        $check($endpoint->handle('POST',$path.'/login',array_replace($headers,['HTTP_ORIGIN'=>'https://evil.invalid']),[],$payload)->status===403,$realm->value.' cross origin denied');
        $result=$endpoint->handle('POST',$path.'/login',$headers,[],$payload);
        $check($result->status===200,$realm->value.' MFA HTTP login');
        $cookie=$result->headers['Set-Cookie'];
        $check(str_contains($cookie,'Secure; HttpOnly; SameSite=Strict')&&str_starts_with($cookie,'__Host-pz-'),$realm->value.' secure cookie flags');
        $check(!isset($result->body['token']),$realm->value.' token absent from JSON');
        $token=explode('=',explode(';',$cookie)[0],2)[1];$csrf=$result->body['csrf'];
        $cookies=['__Host-pz-'.$realm->value=>$token];
        $check($store->resolve($token,$scope)===$account,$realm->value.' verified session');
        $check($store->login($email,$password,$code,$scope)===null,$realm->value.' TOTP replay rejected');
        $check($endpoint->handle('GET',$path.'/session',$headers,$cookies,'')->status===200,$realm->value.' HTTP session');
        $check($endpoint->handle('POST',$path.'/logout',$headers,$cookies,'{}')->status===403,$realm->value.' missing CSRF rejected');
        $check($endpoint->handle('POST',$path.'/logout',array_replace($headers,['HTTP_X_CSRF_TOKEN'=>str_repeat('0',64)]),$cookies,'{}')->status===403,$realm->value.' wrong CSRF rejected');
        $result=$endpoint->handle('POST',$path.'/logout',array_replace($headers,['HTTP_X_CSRF_TOKEN'=>$csrf]),$cookies,'{}');
        $check($result->status===200 && str_contains($result->headers['Set-Cookie'],'Max-Age=0'),$realm->value.' logout clears cookie');
        $check($store->resolve($token,$scope)===null,$realm->value.' logout revokes session');
        for($i=0;$i<5;$i++) {
            $check($store->login($email,$password,'invalid',$scope)===null,$realm->value.' invalid MFA attempt '.$i);
        }
        $q=$db->prepare('SELECT blocked_until>UTC_TIMESTAMP(6) FROM pz_'.$realm->value.'_mfa WHERE account_id=?');
        $q->execute([$account]);
        $check((int)$q->fetchColumn()===1,$realm->value.' persistent MFA lockout');
        $check($store->login($email,$password,Totp::code($secret,intdiv(time(),30)+1),$scope)===null,$realm->value.' valid code cannot bypass lockout');
        $db->prepare('DELETE FROM pz_'.$realm->value.'_accounts WHERE id=?')->execute([$account]);
    }
    $db->prepare('DELETE FROM pz_identity_companies WHERE id=?')->execute([$company]);
})();
