<?php
declare(strict_types=1);
require dirname(__DIR__,2).'/bootstrap.php';
use Pazardayiz\Infrastructure\{Database,Maintenance,Migrator,Installation};
use Pazardayiz\Operations\Queue;
// Disposable CI only; deliberately killed after the committed lease before executing it.
if(getenv('GITHUB_ACTIONS')!=='true'||getenv('PZ_DB_NAME')!=='pz007_ci')throw new RuntimeException('Fixture not authorized');
$m=new Maintenance((string)getenv('PZ_STATE_DIR'));
$m->synchronized(false,function()use($m){$db=Database::connect();if($m->active()||!(new Installation($db,new Migrator($db,dirname(__DIR__,2).'/database/migrations'),$m))->ready())throw new RuntimeException('Unavailable');
    $lease=(new Queue($db,2))->claim();if(!$lease)throw new RuntimeException('No lease');echo json_encode($lease,JSON_THROW_ON_ERROR).PHP_EOL;flush();sleep(60);
});
