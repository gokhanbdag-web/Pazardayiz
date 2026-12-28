<?php
declare(strict_types=1);
use Pazardayiz\Infrastructure\{Database,Installation,Maintenance,Migrator};
use Pazardayiz\Identity\{AccountStore,Realm,EnrollmentAuthority,MfaStore,Totp};

if(PHP_SAPI!=='cli'){http_response_code(404);exit(1);}
ini_set('display_errors','0');
umask(0077);
require dirname(__DIR__).'/bootstrap.php';

function privateDirectory(string $name): string
{
    $dir=(string)getenv($name);
    if(!str_starts_with($dir,'/') || realpath($dir)!==$dir || !is_dir($dir) || !is_writable($dir)
        || (fileperms($dir)&0077)!==0 || str_starts_with($dir.'/',dirname(__DIR__).'/')
        || str_starts_with($dir.'/',dirname(__DIR__,2).'/web/'))throw new RuntimeException();
    return $dir;
}

try {
    if($argc!==1 || stream_isatty(STDIN))throw new RuntimeException();
    $input=stream_get_contents(STDIN,4097);
    if(strlen($input)>4096)throw new RuntimeException();
    $args=json_decode($input,true,5,JSON_THROW_ON_ERROR);
    foreach(['email','password','totp_base64','code'] as $name)if(!is_string($args[$name]??null))throw new RuntimeException();
    $secret=base64_decode($args['totp_base64'],true);
    $key=base64_decode((string)getenv('PZ_MFA_KEY'),true);
    $privacy=base64_decode((string)getenv('PZ_PRIVACY_MASTER_KEY'),true);
    $state=privateDirectory('PZ_STATE_DIR');
    if(privateDirectory('PZ_PRIVACY_KEY_DIR')===$state || !extension_loaded('sodium')
        || !in_array('argon2id',password_algos(),true)
        || !preg_match('~\Ahttps://[a-zA-Z0-9.-]+(?::[0-9]+)?\z~D',(string)getenv('PZ_AUTH_ORIGIN'))
        || !is_string($key)||strlen($key)!==32||!is_string($privacy)||strlen($privacy)!==32||$key===$privacy
        || !is_string($secret)||strlen($secret)!==20||Totp::matchingCounter($secret,$args['code'],time())===null
        || !filter_var($args['email'],FILTER_VALIDATE_EMAIL)||strlen($args['email'])>254||preg_match('/[^\x21-\x7e]/',$args['email'])
        || strlen($args['password'])<12 || strlen($args['password'])>1024)throw new RuntimeException();

    \Pazardayiz\Infrastructure\SetupProbe::verify((string)getenv('PZ_AUTH_ORIGIN'));
    $lock=new Maintenance($state);
    $lock->synchronized(true,static function()use($lock,$args,$secret,$key): void {
        $db=Database::connect();
        $name='pz.setup.'.substr(hash('sha256',(string)$db->query('SELECT DATABASE()')->fetchColumn()),0,48);
        $q=$db->prepare('SELECT GET_LOCK(?,0)');
        $q->execute([$name]);
        if((int)$q->fetchColumn()!==1)throw new RuntimeException();
        try {
            if((int)$db->query('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE()')->fetchColumn()!==0)throw new RuntimeException();
            $lock->enable();
            $lock->beginProvisioning();
            $install=new Installation($db,new Migrator($db,dirname(__DIR__).'/database/migrations'),$lock);
            $install->apply();
            $db->beginTransaction();
            try {
                $id=(new AccountStore($db,Realm::Admin))->create($args['email'],$args['password']);
                $authority=random_bytes(32);
                $approval=EnrollmentAuthority::issue(Realm::Admin,$id,null,$authority);
                (new MfaStore($db,Realm::Admin,$key))->enrollInTransaction(
                    EnrollmentAuthority::fromApproval($approval,$authority),$args['email'],$args['password'],null,$secret,$args['code']
                );
                $db->prepare('INSERT INTO pz_first_admin(singleton,account_id) VALUES (1,?)')->execute([$id]);
                $db->prepare("INSERT INTO pz_system_events(event_name,admin_id) VALUES ('installation.completed',?)")->execute([$id]);
                $db->prepare('INSERT INTO pz_admin_notices(event_id) VALUES (?)')->execute([$db->lastInsertId()]);
                $db->commit();
            }catch(Throwable $e){
                if($db->inTransaction())$db->rollBack();
                throw $e;
            }
            $lock->finishProvisioning();
            $install->resume();
            error_log('PZ installation.completed');
        }finally{
            $db->prepare('SELECT RELEASE_LOCK(?)')->execute([$name]);
        }
    });
    echo "Installation ready; notice queued.\n";
}catch(Throwable){
    fwrite(STDERR,"Setup refused or incomplete. Check the private migration journal and maintenance state.\n");
    exit(1);
}
