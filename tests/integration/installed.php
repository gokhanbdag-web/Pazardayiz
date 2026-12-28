<?php
declare(strict_types=1);
require dirname(__DIR__,2).'/bootstrap.php';
use Pazardayiz\Infrastructure\Database;
use Pazardayiz\Identity\Totp;
if(PHP_SAPI!=='cli'||getenv('PZ_DB_NAME')!=='pz016_ci')exit(1);
$db=Database::connect();
$root=getenv('PZ_TEST_RELEASE');
$email='first@example.invalid';
$password=bin2hex(random_bytes(20));
$secret=random_bytes(20);
$check=static function(bool $ok,string $label):void{
    if(!$ok)throw new RuntimeException($label);
    echo "PASS AC16 $label\n";
};
$run=static function(array $command,array $input=[])use($root):int{
    $p=proc_open([PHP_BINARY,...$command],[['pipe','r'],['file','/dev/null','w'],['file',$root.'/operator.log','a']],$pipes,$root.'/private');
    fwrite($pipes[0],json_encode($input,JSON_THROW_ON_ERROR));fclose($pipes[0]);
    return proc_close($p);
};
$setup=['bin/setup.php'];
$args=['email'=>$email,'password'=>$password,'totp_base64'=>base64_encode($secret),'code'=>Totp::code($secret,intdiv(time(),30))];
$check($run($setup,['code'=>'invalid']+$args)!==0&&$run($setup,['password'=>'bad']+$args)!==0,'invalid MFA and password denied before DDL');
$check((int)$db->query('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE()')->fetchColumn()===0,'empty database intact');
$check($run($setup,$args)===0,'one-shot empty DB installation');
$check($run($setup,$args)!==0,'second installation refused');
$account=(int)$db->query('SELECT account_id FROM pz_first_admin WHERE singleton=1')->fetchColumn();
$check($account>0&&(int)$db->query('SELECT COUNT(*) FROM pz_admin_accounts')->fetchColumn()===1,'only one first administrator');
$check((int)$db->query("SELECT COUNT(*) FROM pz_system_events WHERE event_name='installation.completed'")->fetchColumn()===1,'durable audit');
$check($run(['-d','sendmail_path=/bin/false','bin/notify.php'])!==0&&$db->query('SELECT state FROM pz_admin_notices')->fetchColumn()==='failed','mail rejection remains retryable');
$mail=['-d','sendmail_path=/usr/bin/msmtp --host=127.0.0.1 --port=10255 --from=install@example.invalid -t','bin/notify.php'];
$check($run($mail)===0&&$run($mail)===0&&$db->query('SELECT state FROM pz_admin_notices')->fetchColumn()==='submitted','local SMTP submission and no duplicate');
$log=file_get_contents($root.'/operator.log');
$check(str_contains($log,'installation.completed')&&!str_contains($log,$password)&&!str_contains($log,base64_encode($secret)),'redacted operator log');
$request=static function(string $method,string $path,array $headers=[],string $body=''):array{
    $ctx=stream_context_create(['http'=>['method'=>$method,'header'=>implode("\r\n",$headers),'content'=>$body,'ignore_errors'=>true,'timeout'=>10],'ssl'=>['cafile'=>getenv('PZ_TEST_CA'),'verify_peer'=>true,'verify_peer_name'=>true]]);
    $result=file_get_contents('https://localhost:8443'.$path,false,$ctx);
    if($result===false)throw new RuntimeException('HTTPS transport failed');
    $responseHeaders=http_get_last_response_headers();
    return [(int)explode(' ',$responseHeaders[0])[1],$responseHeaders,json_decode($result,true,16,JSON_THROW_ON_ERROR)];
};
$check($request('GET','/')[2]===['status'=>'ok'],'installed HTTPS root health');
$check($request('GET','/index.php')[0]===200,'direct root entry');
$q=$db->prepare('SELECT last_counter FROM pz_admin_mfa WHERE account_id=?');
    $q->execute([$account]);$counter=max((int)$q->fetchColumn()+1,intdiv(time(),30));
    $headers=['Origin: https://localhost:8443','Content-Type: application/json'];
    $payload=json_encode(['email'=>$email,'password'=>$password,'code'=>Totp::code($secret,$counter)],JSON_THROW_ON_ERROR);
    $check($request('POST','/auth/admin/login',['Origin: https://evil.invalid','Content-Type: application/json'],$payload)[0]===403,'cross-origin rejected');
    $check($request('POST','/auth/admin/login',$headers,json_encode(['email'=>$email,'password'=>$password.'x','code'=>Totp::code($secret,$counter)]))[0]===401,'wrong password rejected');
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
