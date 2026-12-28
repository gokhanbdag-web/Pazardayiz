<?php
declare(strict_types=1);
use Pazardayiz\Infrastructure\{Database,Maintenance,Installation,Migrator};

if(PHP_SAPI!=='cli'){http_response_code(404);exit(1);}
require dirname(__DIR__).'/bootstrap.php';
try{
    $lock=new Maintenance((string)getenv('PZ_STATE_DIR'));
    $lock->synchronized(false,static function()use($lock):void{
        $db=Database::connect();
        if($lock->active()||!(new Installation($db,new Migrator($db,dirname(__DIR__).'/database/migrations'),$lock))->ready())throw new RuntimeException();
        $notice=$db->query("SELECT n.event_id,a.email FROM pz_admin_notices n
            JOIN pz_system_events e ON e.id=n.event_id AND e.event_name='installation.completed'
            JOIN pz_first_admin f ON f.account_id=e.admin_id
            JOIN pz_admin_accounts a ON a.id=e.admin_id AND a.active=1
            WHERE n.state IN ('pending','failed') AND n.attempts<3 ORDER BY n.event_id LIMIT 1")->fetch();
        if(!$notice)return;
        if(!filter_var($notice['email'],FILTER_VALIDATE_EMAIL)||preg_match('/[\r\n]/',$notice['email']))throw new RuntimeException();
        $claim=$db->prepare("UPDATE pz_admin_notices SET state='sending',attempts=attempts+1 WHERE event_id=? AND state IN ('pending','failed') AND attempts<3");
        $claim->execute([$notice['event_id']]);
        if($claim->rowCount()!==1)return;
        // After an ambiguous process crash, leave 'sending' for operator reconciliation.
        $sent=@mail($notice['email'],'Pazardayiz installation','Administrator registration completed. MFA is active.');
        $db->prepare("UPDATE pz_admin_notices SET state=? WHERE event_id=? AND state='sending'")->execute([$sent?'submitted':'failed',$notice['event_id']]);
        if(!$sent)throw new RuntimeException();
        error_log('PZ installation.notice.submitted');
    });
}catch(Throwable){
    fwrite(STDERR,"Notice unavailable or submission failed.\n");
    exit(1);
}
