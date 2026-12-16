<?php
declare(strict_types=1);
require dirname(__DIR__,2).'/bootstrap.php';
use Pazardayiz\Infrastructure\Database;
use Pazardayiz\Identity\{Realm,AccountStore,MfaStore,EnrollmentAuthority,Totp,RoleManagement};
use Pazardayiz\Api\DeviceAccess;
$db=Database::connect();
$key=base64_decode((string)getenv('PZ_MFA_KEY'),true);
if($key===false||strlen($key)!==32)throw new RuntimeException('Missing test key');
$check=static function(bool $ok,string $label):void{if(!$ok)throw new RuntimeException('AC13 TLS '.$label);echo "PASS AC13 TLS $label\n";};
$request=static function(string $method,string $path,array $headers=[],string $body=''):array{
    $ctx=stream_context_create(['http'=>['method'=>$method,'header'=>implode("\r\n",$headers),'content'=>$body,'ignore_errors'=>true,'timeout'=>10],'ssl'=>['cafile'=>getenv('PZ_TEST_CA'),'verify_peer'=>true,'verify_peer_name'=>true]]);
    $result=file_get_contents('https://localhost:8443'.$path,false,$ctx);
    if($result===false)throw new RuntimeException('HTTPS transport failed');
    $responseHeaders=http_get_last_response_headers();
    return [(int)explode(' ',$responseHeaders[0])[1],$responseHeaders,json_decode($result,true,16,JSON_THROW_ON_ERROR)];
};

$spec=json_decode(file_get_contents(dirname(__DIR__,2).'/docs/api-v1.openapi.json'),true,64,JSON_THROW_ON_ERROR);
$check($spec['openapi']==='3.1.0'&&count($spec['paths'])===3,'OpenAPI route inventory');
$db->exec('INSERT INTO pz_identity_companies () VALUES ()');$company=(int)$db->lastInsertId();
try{
    $email=bin2hex(random_bytes(16)).'@example.invalid';$password=bin2hex(random_bytes(24));
    $owner=(new AccountStore($db,Realm::Owner))->create($email,$password,$company);
    $personnel=(new AccountStore($db,Realm::Personnel))->create($email,$password,$company);
    $secret=random_bytes(20);$authority=random_bytes(32);
    $approval=EnrollmentAuthority::issue(Realm::Owner,$owner,$company,$authority);
    (new MfaStore($db,Realm::Owner,$key))->enroll(EnrollmentAuthority::fromApproval($approval,$authority),$email,$password,$company,$secret,Totp::code($secret,intdiv(time(),30)));
    $q=$db->prepare('SELECT last_counter FROM pz_owner_mfa WHERE account_id=?');$q->execute([$owner]);
    $counter=max((int)$q->fetchColumn()+1,intdiv(time(),30));
    $headers=['Origin: https://localhost:8443','Content-Type: application/json','X-PZ-Company: '.$company];
    [$status,$responseHeaders,$body]=$request('POST','/auth/owner/login',$headers,json_encode(['email'=>$email,'password'=>$password,'code'=>Totp::code($secret,$counter)],JSON_THROW_ON_ERROR));
    $check($status===200,'real owner MFA login');
    $cookie='';foreach($responseHeaders as $h)if(str_starts_with(strtolower($h),'set-cookie: '))$cookie=explode(';',substr($h,12))[0];
    $check(str_starts_with($cookie,'__Host-pz-owner='),'owner cookie');
    $token=substr($cookie,strlen('__Host-pz-owner='));$csrf=$body['csrf'];
    $manager=new RoleManagement($db);
    $manager->createBranch($token,$csrf,$company,1);$manager->createWarehouse($token,$csrf,$company,1,1);
    $manager->createRole($token,$csrf,$company,1);$manager->setPermission($token,$csrf,$company,1,DeviceAccess::PERMISSION,true);
    $manager->grant($token,$csrf,$company,$personnel,1,1,1,3600);
    $pair=sodium_crypto_sign_keypair();$private=sodium_crypto_sign_secretkey($pair);
    $payload=json_encode(['account_id'=>$personnel,'branch_id'=>1,'warehouse_id'=>1,'public_key'=>bin2hex(sodium_crypto_sign_publickey($pair)),'seconds'=>3600],JSON_THROW_ON_ERROR);
    $auth=[...$headers,'Cookie: '.$cookie,'X-CSRF-Token: '.$csrf];
    $check($request('POST','/api/v1/devices',[...$headers,'Cookie: '.$cookie],$payload)[0]===403,'missing CSRF rejected');
    [$status,,$body]=$request('POST','/api/v1/devices',$auth,$payload);
    $check($status===201&&isset($spec['paths']['/api/v1/devices']['post']['responses'][(string)$status]),'registration documented response');
    $id=$body['device_id'];
    $signed=static function()use($id,$company,$private):array{
        $ts=time();$nonce=bin2hex(random_bytes(16));
        return ['X-PZ-Company: '.$company,'X-PZ-Device: '.$id,'X-PZ-Timestamp: '.$ts,'X-PZ-Nonce: '.$nonce,'X-PZ-Signature: '.bin2hex(sodium_crypto_sign_detached(DeviceAccess::message($id,$company,$ts,$nonce),$private))];
    };
    $proof=$signed();[$status,,$body]=$request('GET','/api/v1/device',$proof);
    $check($status===200&&$body['company_id']===$company&&$body['account_id']===$personnel,'signed scope over real TLS');
    $schema=$spec['paths']['/api/v1/device']['get']['responses']['200']['content']['application/json']['schema'];
    foreach($schema['required'] as $name)$check(array_key_exists($name,$body)&&match($schema['properties'][$name]['type']){'integer'=>is_int($body[$name]),'string'=>is_string($body[$name]),default=>false},'OpenAPI response field '.$name);
    $check($request('GET','/api/v1/device',$proof)[0]===401,'replay rejected');
    $check($request('GET','/api/v1/device?unexpected=1',$signed())[0]===400,'unsigned query rejected');
    $manager->revoke($token,$csrf,$company,$personnel,1,1,1);
    $check($request('GET','/api/v1/device',$signed())[0]===403,'live grant revocation');
    $manager->grant($token,$csrf,$company,$personnel,1,1,1,3600);
    $check($request('POST','/api/v1/devices/revoke',$auth,json_encode(['device_id'=>$id],JSON_THROW_ON_ERROR))[0]===200,'device revocation');
    $check($request('GET','/api/v1/device',$signed())[0]===401,'revoked device denied');
}finally{
    foreach(['pz_api_devices','pz_auth_personnel_grants','pz_auth_permissions','pz_auth_warehouses','pz_auth_roles','pz_auth_branches','pz_personnel_accounts','pz_owner_accounts'] as $table)$db->prepare("DELETE FROM $table WHERE company_id=?")->execute([$company]);
    $db->prepare('DELETE FROM pz_identity_companies WHERE id=?')->execute([$company]);
}
