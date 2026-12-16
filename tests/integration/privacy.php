<?php
declare(strict_types=1);
require_once dirname(__DIR__,2).'/bootstrap.php';

use Pazardayiz\Infrastructure\Database;
use Pazardayiz\Identity\{Realm,AccountStore,SessionStore,MfaStore,EnrollmentAuthority,Totp,VerifiedSessionStore};
use Pazardayiz\Privacy\{Vault,KeyStore,Forbidden,Missing,Held};
use Pazardayiz\Http\PrivacyEndpoint;

(function():void{
    $db=Database::connect();$companies=[];$dir=sys_get_temp_dir().'/pz-ac14-'.bin2hex(random_bytes(12));mkdir($dir,0700);
    $master=random_bytes(32);$mfa=random_bytes(32);$authority=random_bytes(32);
    $check=static function(bool $ok,string $label):void{if(!$ok)throw new RuntimeException('AC14 '.$label);echo "PASS AC14 $label\n";};
    $denied=static function(callable $fn,string $expected,string $label)use($check):void{
        try{$fn();}catch(\Throwable $e){$check($e instanceof $expected,$label);return;}$check(false,$label);
    };
    $make=static function(int $company)use($db,$mfa,$authority):array{
        $email=bin2hex(random_bytes(16)).'@example.invalid';$password=bin2hex(random_bytes(24));$secret=random_bytes(20);
        $owner=(new AccountStore($db,Realm::Owner))->create($email,$password,$company);
        $legacy=(new SessionStore($db,Realm::Owner))->login($email,$password,$company);
        $approval=EnrollmentAuthority::fromApproval(EnrollmentAuthority::issue(Realm::Owner,$owner,$company,$authority),$authority);
        (new MfaStore($db,Realm::Owner,$mfa))->enroll($approval,$email,$password,$company,$secret,Totp::code($secret,intdiv(time(),30)));
        $q=$db->prepare('SELECT last_counter FROM pz_owner_mfa WHERE account_id=?');$q->execute([$owner]);
        $counter=max((int)$q->fetchColumn()+1,intdiv(time(),30));
        $verified=(new VerifiedSessionStore($db,Realm::Owner,$mfa))->login($email,$password,Totp::code($secret,$counter),$company);
        if($verified===null)throw new RuntimeException('MFA fixture failed');
        return [$owner,$legacy,$verified['token'],$verified['csrf']];
    };
    try{
        foreach([1,2] as $_){$db->exec('INSERT INTO pz_identity_companies () VALUES ()');$companies[]=(int)$db->lastInsertId();}
        [$c,$other]=$companies;
        [$owner,$legacy,$t,$csrf]=$make($c);[$otherOwner,$otherLegacy,$ot,$oc]=$make($other);
        $keys=new KeyStore($dir,$master);$vault=new Vault($db,$keys);$endpoint=new PrivacyEndpoint($vault,'https://example.invalid');
        $pair=sodium_crypto_box_keypair();$pub=bin2hex(sodium_crypto_box_publickey($pair));
        $contact=['name'=>'Fixture Person','email'=>'private@example.invalid'];
        $denied(fn()=>$vault->contact($legacy,$csrf,$c,3600,$contact),Forbidden::class,'legacy owner denied');
        $denied(fn()=>$vault->contact($t,$csrf,$other,3600,$contact),Forbidden::class,'tenant substitution denied');
        $denied(fn()=>$vault->contact($t,str_repeat('0',64),$c,3600,$contact),Forbidden::class,'bad CSRF denied');
        $denied(fn()=>$vault->contact($t,$csrf,$c,3600,[...$contact,'password'=>'fixture']),InvalidArgumentException::class,'PII field allowlist denies secret');
        $denied(fn()=>$vault->contact($t,$csrf,$c,0,$contact),InvalidArgumentException::class,'invalid retention denied');
        $id=$vault->contact($t,$csrf,$c,3600,$contact);
        $q=$db->prepare('SELECT * FROM pz_privacy_records WHERE company_id=? AND id=?');$q->execute([$c,$id]);$old=$q->fetch();
        $check(is_array($old)&&!str_contains($old['ciphertext'],$contact['email'])&&!str_contains($old['ciphertext'],$contact['name']),'contact encrypted at rest');
        $wrapped=file_get_contents($dir.'/'.$c.'-'.$id.'.key');
        $key=$keys->resolve($c,$id);
        $check(is_string($wrapped)&&strlen($wrapped)===72&&is_string($key)&&!str_contains($wrapped,$key),'wrapped record key separate from database');
        sodium_memzero($key);
        $sealed=base64_decode($vault->export($t,$csrf,$c,$id,$pub),true);
        $plain=sodium_crypto_box_seal_open($sealed,$pair);
        $check(is_string($plain)&&json_decode($plain,true,16,JSON_THROW_ON_ERROR)['data']===$contact,'encrypted export decrypts only for recipient');
        $check(sodium_crypto_box_seal_open($sealed,sodium_crypto_box_keypair())===false,'wrong export recipient denied');
        $denied(fn()=>$vault->export($ot,$oc,$other,$id,$pub),Missing::class,'other owner cannot export record');
        $denied(fn()=>$vault->erase($ot,$oc,$other,$id),Missing::class,'other owner cannot erase record');
        $denied(fn()=>$vault->hold($ot,$oc,$other,$id,true),Missing::class,'other owner cannot hold record');
        $denied(fn()=>$vault->export($t,$csrf,$c,$id,str_repeat('0',64)),InvalidArgumentException::class,'invalid recipient public key rejected');
        $db->prepare('UPDATE pz_owner_accounts SET active=0 WHERE id=?')->execute([$owner]);
        $denied(fn()=>$vault->export($t,$csrf,$c,$id,$pub),Forbidden::class,'disabled actor denied');
        $db->prepare('UPDATE pz_owner_accounts SET active=1 WHERE id=?')->execute([$owner]);
        $changed=$old['ciphertext'];$changed[0]=chr(ord($changed[0])^1);
        $db->prepare('UPDATE pz_privacy_records SET ciphertext=? WHERE company_id=? AND id=?')->execute([$changed,$c,$id]);
        $denied(fn()=>$vault->export($t,$csrf,$c,$id,$pub),RuntimeException::class,'cipher tamper rejected');
        $db->prepare('UPDATE pz_privacy_records SET ciphertext=? WHERE company_id=? AND id=?')->execute([$old['ciphertext'],$c,$id]);
        $recovered=sodium_crypto_box_seal_open(base64_decode($vault->export($t,$csrf,$c,$id,$pub),true),$pair);
        $check(is_string($recovered)&&json_decode($recovered,true,16,JSON_THROW_ON_ERROR)['data']===$contact,'original cipher restored and export verified');
        $wrongVault=new Vault($db,new KeyStore($dir,random_bytes(32)));
        $denied(fn()=>$wrongVault->export($t,$csrf,$c,$id,$pub),RuntimeException::class,'wrong wrapping key fails closed');
        $denied(fn()=>$vault->erase($t,$csrf,$c,$id,true),Held::class,'not expired purge denied');
        $vault->hold($t,$csrf,$c,$id,true);
        $denied(fn()=>$vault->erase($t,$csrf,$c,$id),Held::class,'legal hold denies erase');
        // Model an older DB snapshot with no hold, retaining current separate authority.
        $db->prepare('UPDATE pz_privacy_records SET legal_hold=0 WHERE company_id=? AND id=?')->execute([$c,$id]);
        $denied(fn()=>$vault->erase($t,$csrf,$c,$id),Held::class,'external hold survives stale DB row');
        $vault->hold($t,$csrf,$c,$id,false);
        $vault->erase($t,$csrf,$c,$id);
        $q->execute([$c,$id]);$check($q->fetch()===false&&!file_exists($dir.'/'.$c.'-'.$id.'.key'),'erase removes row and key');
        $db->prepare('INSERT INTO pz_privacy_records(company_id,id,kind,expires_epoch,legal_hold,nonce,ciphertext) VALUES (?,?,?,?,?,?,?)')->execute([$c,$id,$old['kind'],$old['expires_epoch'],$old['legal_hold'],$old['nonce'],$old['ciphertext']]);
        // Even a stale wrapped key copy cannot override the current denial marker.
        file_put_contents($dir.'/'.$c.'-'.$id.'.key',$wrapped);chmod($dir.'/'.$c.'-'.$id.'.key',0600);
        $denied(fn()=>$vault->export($t,$csrf,$c,$id,$pub),Missing::class,'restored ciphertext and stale wrapped key cannot resurrect erased PII');
        $vault->erase($t,$csrf,$c,$id);
        foreach([
            ['../escape.txt','text/plain','hello'],['nested/payload.txt','text/plain','hello'],['payload.php.txt','text/plain','hello'],
            ['payload.html','text/html','<script>'],['safe.txt','text/plain','<?php echo 1; ?>'],
            ['safe.txt','text/plain',"\x7fELF\x00"],['safe.txt','text/plain','<svg onload=alert(1)>'],
            ['safe.txt','text/plain',str_repeat('a',8193)],['safe.txt','text/plain',"\xff"],
            ['safe.txt','application/zip','PK'],['safe.txt','text/plain','%PDF-1.7'],
            ['safe.txt','text/plain','MZpayload']
        ] as [$name,$type,$content]){
            $denied(fn()=>$vault->upload($t,$csrf,$c,3600,$name,$type,base64_encode($content)),InvalidArgumentException::class,'unsafe file rejected');
        }
        $fid=$vault->upload($t,$csrf,$c,3600,'document.txt','text/plain',base64_encode("Example document\n"));
        $export=sodium_crypto_box_seal_open(base64_decode($vault->export($t,$csrf,$c,$fid,$pub),true),$pair);
        $result=json_decode($export,true,16,JSON_THROW_ON_ERROR);
        $check($result['data']===['media_type'=>'text/plain','content_base64'=>base64_encode("Example document\n")],'safe upload exact sealed export without user filename');
        $denied(fn()=>$vault->export($ot,$oc,$other,$fid,$pub),Missing::class,'file cross tenant denied');
        // Advance only this disposable record's expiry to exercise purge without waiting.
        $db->prepare('UPDATE pz_privacy_records SET expires_epoch=UNIX_TIMESTAMP()-1 WHERE company_id=? AND id=?')->execute([$c,$fid]);
        $denied(fn()=>$vault->export($t,$csrf,$c,$fid,$pub),Missing::class,'expired data denied export');
        $vault->erase($t,$csrf,$c,$fid,true);
        $q->execute([$c,$fid]);$check($q->fetch()===false,'expired record purged');
        $events=$db->prepare('SELECT action,record_id,actor_id FROM pz_privacy_events WHERE company_id=? ORDER BY event_id');$events->execute([$c]);$audit=$events->fetchAll();
        $check(count($audit)>=10&&!str_contains(json_encode($audit),$contact['email'])&&!str_contains(json_encode($audit),$contact['name'])&&array_column($audit,'action')===['create','export','export','hold','release','erase','erase','create','export','expire'],'metadata-only privacy audit exact successful operation sequence');
        $check(array_column($audit,'record_id')===[$id,$id,$id,$id,$id,$id,$id,$fid,$fid,$fid]&&array_values(array_unique(array_map('intval',array_column($audit,'actor_id'))))===[$owner],'audit exact record and MFA owner; denied operations never log success');
        $db->prepare('DELETE FROM pz_owner_sessions WHERE token_hash=?')->execute([hash('sha256',$t)]);
        $denied(fn()=>$vault->contact($t,$csrf,$c,3600,$contact),Forbidden::class,'revoked session denied');
        $server=['HTTPS'=>'on','HTTP_X_PZ_COMPANY'=>(string)$c,'HTTP_ORIGIN'=>'https://example.invalid','CONTENT_TYPE'=>'application/json','HTTP_X_CSRF_TOKEN'=>$csrf];
        $check($endpoint->handle('POST','/api/v1/privacy/contact',array_replace($server,['HTTPS'=>'off']),[],'{}')->status===403,'non TLS rejected');
        $check($endpoint->handle('POST','/api/v1/privacy/contact',$server,[],str_repeat('x',20001))->status===413,'bounded HTTP request');
    }finally{
        foreach($companies as $company){
            foreach(['pz_privacy_events','pz_privacy_records','pz_owner_accounts'] as $table)$db->prepare("DELETE FROM $table WHERE company_id=?")->execute([$company]);
            $db->prepare('DELETE FROM pz_identity_companies WHERE id=?')->execute([$company]);
        }
        foreach(glob($dir.'/*') as $path)unlink($path);rmdir($dir);
    }
})();
