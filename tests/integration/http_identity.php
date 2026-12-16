<?php
declare(strict_types=1);
require dirname(__DIR__,2).'/bootstrap.php';
use Pazardayiz\Infrastructure\Database;
use Pazardayiz\Identity\{Realm,AccountStore,MfaStore,EnrollmentAuthority,Totp};

$db=Database::connect();
$key=base64_decode((string)getenv('PZ_MFA_KEY'),true);
if($key===false || strlen($key)!==32)throw new RuntimeException('Missing test key');
$email=bin2hex(random_bytes(16)).'@example.invalid';
$password=bin2hex(random_bytes(24));
$secret=random_bytes(20);
$account=(new AccountStore($db,Realm::Admin))->create($email,$password,null);
$check=static function(bool $ok,string $label):void{if(!$ok)throw new RuntimeException($label);echo "PASS AC12 HTTP $label\n";};
$request=static function(string $method,string $path,array $headers=[],string $body=''):array{
    $ctx=stream_context_create(['http'=>['method'=>$method,'header'=>implode("\r\n",$headers),'content'=>$body,'ignore_errors'=>true,'timeout'=>10],'ssl'=>['cafile'=>getenv('PZ_TEST_CA'),'verify_peer'=>true,'verify_peer_name'=>true]]);
    $result=file_get_contents('https://localhost:8443'.$path,false,$ctx);
    if($result===false)throw new RuntimeException('HTTPS transport failed');
    $responseHeaders=http_get_last_response_headers();
    return [(int)explode(' ',$responseHeaders[0])[1],$responseHeaders,json_decode($result,true,16,JSON_THROW_ON_ERROR)];
};
try{
    $counter=intdiv(time(),30);
    $authorityKey=random_bytes(32);
    $approval=EnrollmentAuthority::issue(Realm::Admin,$account,null,$authorityKey);
    (new MfaStore($db,Realm::Admin,$key))->enroll(EnrollmentAuthority::fromApproval($approval,$authorityKey),$email,$password,null,$secret,Totp::code($secret,intdiv(time(),30)));
    $q=$db->prepare('SELECT last_counter FROM pz_admin_mfa WHERE account_id=?');
    $q->execute([$account]);$counter=max((int)$q->fetchColumn()+1,intdiv(time(),30));
    $headers=['Origin: https://localhost:8443','Content-Type: application/json'];
    $payload=json_encode(['email'=>$email,'password'=>$password,'code'=>Totp::code($secret,$counter)],JSON_THROW_ON_ERROR);
    $check($request('POST','/auth/admin/login',['Origin: https://evil.invalid','Content-Type: application/json'],$payload)[0]===403,'cross-origin rejected');
    [$status,$responseHeaders,$body]=$request('POST','/auth/admin/login',$headers,$payload);
    $check($status===200 && isset($body['csrf'])&&!isset($body['token']),'MFA login over TLS');
    $cookie='';
    foreach($responseHeaders as $header)if(str_starts_with(strtolower($header),'set-cookie: ')){
        $check(str_contains($header,'Secure; HttpOnly; SameSite=Strict'),'secure cookie attributes');
        $cookie=explode(';',substr($header,12))[0];
    }
    $check(str_starts_with($cookie,'__Host-pz-admin='),'realm cookie received');
    $check($request('GET','/auth/admin/session',['Cookie: '.$cookie])[0]===200,'session resolved');
    $check($request('POST','/auth/admin/login',$headers,$payload)[0]===401,'replay rejected');
    $check($request('POST','/auth/admin/logout',[...$headers,'Cookie: '.$cookie],'{}')[0]===403,'missing CSRF rejected');
    $check($request('POST','/auth/admin/logout',[...$headers,'Cookie: '.$cookie,'X-CSRF-Token: '.str_repeat('0',64)],'{}')[0]===403,'incorrect CSRF rejected');
    $check($request('POST','/auth/admin/logout',[...$headers,'Cookie: '.$cookie,'X-CSRF-Token: '.$body['csrf']],'{}')[0]===200,'logout');
    $check($request('GET','/auth/admin/session',['Cookie: '.$cookie])[0]===401,'revocation enforced');
}finally{$db->prepare('DELETE FROM pz_admin_accounts WHERE id=?')->execute([$account]);}
