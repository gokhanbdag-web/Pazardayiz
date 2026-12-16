<?php
declare(strict_types=1);
require dirname(__DIR__,2).'/bootstrap.php';
use Pazardayiz\Infrastructure\Database;
use Pazardayiz\Identity\{Realm,AccountStore,MfaStore,EnrollmentAuthority,Totp,VerifiedSessionStore};
use Pazardayiz\Privacy\{Vault,KeyStore,Missing};

$dir=getenv('PZ_PRIVACY_KEY_DIR');$master=base64_decode((string)getenv('PZ_PRIVACY_MASTER_KEY'),true);
if(!is_string($dir)||$master===false)throw new RuntimeException('Restore key authority unavailable');
$keys=new KeyStore($dir,$master);
$db=Database::connect();$vault=new Vault($db,$keys);
$state=getenv('PZ_PRIVACY_RESTORE_STATE');if(!is_string($state))throw new RuntimeException('Missing CI restore state');
if(($argv[1]??'')==='seed'){
    $db->exec('INSERT INTO pz_identity_companies () VALUES ()');$company=(int)$db->lastInsertId();
    $email=bin2hex(random_bytes(16)).'@example.invalid';$password=bin2hex(random_bytes(24));$secret=random_bytes(20);$mfa=random_bytes(32);$authority=random_bytes(32);
    $owner=(new AccountStore($db,Realm::Owner))->create($email,$password,$company);
    (new MfaStore($db,Realm::Owner,$mfa))->enroll(EnrollmentAuthority::fromApproval(EnrollmentAuthority::issue(Realm::Owner,$owner,$company,$authority),$authority),$email,$password,$company,$secret,Totp::code($secret,intdiv(time(),30)));
    $q=$db->prepare('SELECT last_counter FROM pz_owner_mfa WHERE account_id=?');$q->execute([$owner]);$counter=max((int)$q->fetchColumn()+1,intdiv(time(),30));
    $session=(new VerifiedSessionStore($db,Realm::Owner,$mfa))->login($email,$password,Totp::code($secret,$counter),$company);
    if(!$session)throw new RuntimeException('Restore fixture MFA failed');
    $id=$vault->contact($session['token'],$session['csrf'],$company,3600,['name'=>'Restore Fixture','email'=>'restore@example.invalid']);
    $kp=sodium_crypto_box_keypair();
    if(file_put_contents($state,json_encode(['company'=>$company,'id'=>$id,'token'=>$session['token'],'csrf'=>$session['csrf'],'public'=>bin2hex(sodium_crypto_box_publickey($kp)),'keypair'=>base64_encode($kp)],JSON_THROW_ON_ERROR))===false||!chmod($state,0600))throw new RuntimeException('Restore fixture state failed');
    echo "PASS AC14 restore fixture encrypted record seeded\n";exit;
}
if(($argv[1]??'')!=='verify')throw new RuntimeException('Invalid fixture stage');
$s=json_decode(file_get_contents($state),true,16,JSON_THROW_ON_ERROR);$company=$s['company'];$id=$s['id'];
try{
    putenv('PZ_DB_NAME=pz010_restore');putenv('PZ_DB_USER=root');putenv('PZ_DB_PASSWORD='.(string)getenv('MYSQL_PWD'));
    $restoredDb=Database::connect();$restored=new Vault($restoredDb,$keys);
    $export=$restored->export($s['token'],$s['csrf'],$company,$id,$s['public']);
    $plain=sodium_crypto_box_seal_open(base64_decode($export,true),base64_decode($s['keypair'],true));
    if(!is_string($plain)||json_decode($plain,true,16,JSON_THROW_ON_ERROR)['data']['email']!=='restore@example.invalid')throw new RuntimeException('Restored record mismatch');
    echo "PASS AC14 actual MariaDB backup restore decrypts authorized non-erased record\n";
    $vault->erase($s['token'],$s['csrf'],$company,$id);
    $q=$restoredDb->prepare('SELECT COUNT(*) FROM pz_privacy_records WHERE company_id=? AND id=?');$q->execute([$company,$id]);
    if((int)$q->fetchColumn()!==1)throw new RuntimeException('Restore fixture row missing');
    try{$restored->export($s['token'],$s['csrf'],$company,$id,$s['public']);}
    catch(Missing){echo "PASS AC14 actual old MariaDB backup cannot resurrect erased record\n";return;}
    throw new RuntimeException('Erased data resurrected');
}finally{
    foreach(['pz_privacy_events','pz_privacy_records','pz_owner_accounts'] as $table)$db->prepare("DELETE FROM $table WHERE company_id=?")->execute([$company]);
    $db->prepare('DELETE FROM pz_identity_companies WHERE id=?')->execute([$company]);
}
