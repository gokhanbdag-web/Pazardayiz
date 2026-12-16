<?php
declare(strict_types=1);
require dirname(__DIR__,2).'/bootstrap.php';
use Pazardayiz\Infrastructure\Database;
use Pazardayiz\Identity\{Realm,AccountStore,MfaStore,EnrollmentAuthority,Totp};

$db=Database::connect();$key=base64_decode((string)getenv('PZ_MFA_KEY'),true);
if($key===false||strlen($key)!==32)throw new RuntimeException('Missing TLS fixture key');
require __DIR__.'/api_contract.php';
$privacySpec=json_decode(file_get_contents(dirname(__DIR__,2).'/docs/privacy-v1.openapi.json'),true,64,JSON_THROW_ON_ERROR);
$check=static function(bool $ok,string $label):void{if(!$ok)throw new RuntimeException('AC14 TLS '.$label);echo "PASS AC14 TLS $label\n";};
$request=static function(string $path,array $headers,string $body,string $method='POST')use($privacySpec):array{
    $ctx=stream_context_create(['http'=>['method'=>$method,'header'=>implode("\r\n",$headers),'content'=>$body,'ignore_errors'=>true,'timeout'=>10],'ssl'=>['cafile'=>getenv('PZ_TEST_CA'),'verify_peer'=>true,'verify_peer_name'=>true]]);
    $raw=file_get_contents('https://localhost:8443'.$path,false,$ctx);
    if($raw===false)throw new RuntimeException('HTTPS transport failed');
    $headers=http_get_last_response_headers();$status=(int)explode(' ',$headers[0])[1];$data=json_decode($raw,true,16,JSON_THROW_ON_ERROR);
    if(str_starts_with($path,'/api/v1/privacy/')&&$method==='POST')apiContractResponse($privacySpec,$method,$path,$status,$headers,$data);
    return [$status,$headers,$data];
};
$companies=[];
try{
    $sessions=[];
    for($i=0;$i<2;$i++){
        $db->exec('INSERT INTO pz_identity_companies () VALUES ()');$company=(int)$db->lastInsertId();$companies[]=$company;
        $email=bin2hex(random_bytes(16)).'@example.invalid';$password=bin2hex(random_bytes(24));$secret=random_bytes(20);$authority=random_bytes(32);
        $owner=(new AccountStore($db,Realm::Owner))->create($email,$password,$company);
        (new MfaStore($db,Realm::Owner,$key))->enroll(EnrollmentAuthority::fromApproval(EnrollmentAuthority::issue(Realm::Owner,$owner,$company,$authority),$authority),$email,$password,$company,$secret,Totp::code($secret,intdiv(time(),30)));
        $q=$db->prepare('SELECT last_counter FROM pz_owner_mfa WHERE account_id=?');$q->execute([$owner]);$counter=max((int)$q->fetchColumn()+1,intdiv(time(),30));
        $base=['Origin: https://localhost:8443','Content-Type: application/json','X-PZ-Company: '.$company];
        [$status,$rh,$data]=$request('/auth/owner/login',$base,json_encode(['email'=>$email,'password'=>$password,'code'=>Totp::code($secret,$counter)],JSON_THROW_ON_ERROR));
        $check($status===200,'owner MFA login');$cookie='';
        foreach($rh as $h)if(str_starts_with(strtolower($h),'set-cookie: '))$cookie=explode(';',substr($h,12))[0];
        $check(str_starts_with($cookie,'__Host-pz-owner='),'owner cookie');
        $sessions[]=[...$base,'Cookie: '.$cookie,'X-CSRF-Token: '.$data['csrf']];
    }
    [$auth,$other]=$sessions;$endpoint='/api/v1/privacy/';
    $call=fn(string $action,array $headers,array $data)=>$request($endpoint.$action,$headers,json_encode($data,JSON_THROW_ON_ERROR));
    $payload=['seconds'=>3600,'fields'=>['name'=>'TLS Fixture','email'=>'tls@example.invalid']];
    $check($call('contact',array_slice($auth,0,4),$payload)[0]===403,'missing CSRF rejected');
    $check($call('contact',['Origin: https://evil.invalid',...array_slice($auth,1)],$payload)[0]===403,'cross origin rejected');
    [$status,$rh,$response]=$call('contact',$auth,$payload);
    $check($status===201&&!isset($response['data']),'contact create does not return PII');
    $headerText=strtolower(implode("\n",$rh));
    $check(str_contains($headerText,'cache-control: no-store')&&str_contains($headerText,'x-content-type-options: nosniff')&&str_contains($headerText,'content-security-policy:')&&str_contains($headerText,'strict-transport-security:'),'private TLS response hardening');
    $id=$response['record_id'];$pair=sodium_crypto_box_keypair();$export=['record_id'=>$id,'recipient_key'=>bin2hex(sodium_crypto_box_publickey($pair))];
    $check($call('export',$other,$export)[0]===404,'other tenant has no record access');
    [$status,,$response]=$call('export',$auth,$export);
    $check($status===200&&!str_contains(json_encode($response),'tls@example.invalid'),'sealed export no plaintext');
    $plain=json_decode(sodium_crypto_box_seal_open(base64_decode($response['sealed_export'],true),$pair),true,16,JSON_THROW_ON_ERROR);
    $check($plain['data']===$payload['fields']&&$plain['company_id']===$companies[0],'sealed export exact scope');
    $check($call('hold',$auth,['record_id'=>$id,'held'=>true])[0]===200,'legal hold');
    $check($call('erase',$auth,['record_id'=>$id])[0]===409,'held erase denied');
    $check($call('hold',$auth,['record_id'=>$id,'held'=>false])[0]===200,'hold released');
    $check($call('erase',$auth,['record_id'=>$id])[0]===200,'record erased');
    $check($call('export',$auth,$export)[0]===404,'erased record unavailable');
    $file=['seconds'=>3600,'filename'=>'sample.txt','media_type'=>'text/plain','content_base64'=>base64_encode('Safe fixture text')];
    $check($call('upload',$auth,array_replace($file,['filename'=>'../sample.txt']))[0]===400,'path traversal rejected');
    $check($call('upload',$auth,array_replace($file,['content_base64'=>base64_encode('<script>alert(1)</script>')]))[0]===400,'active content rejected');
    $check($request($endpoint.'upload',$auth,str_repeat('x',20001))[0]===413,'oversized body rejected');
    $check($request($endpoint.'upload?ignored=1',$auth,json_encode($file,JSON_THROW_ON_ERROR))[0]===400,'query injection rejected');
    [$status,,$response]=$call('upload',$auth,$file);$check($status===201,'private file uploaded');
    $fid=$response['record_id'];$check($call('erase',$other,['record_id'=>$fid])[0]===404,'cross tenant file erase denied');
    $check($call('erase',$auth,['record_id'=>$fid])[0]===200,'owner file erase');
}finally{
    foreach($companies as $company){
        foreach(['pz_privacy_events','pz_privacy_records','pz_owner_accounts'] as $table)$db->prepare("DELETE FROM $table WHERE company_id=?")->execute([$company]);
        $db->prepare('DELETE FROM pz_identity_companies WHERE id=?')->execute([$company]);
    }
}
