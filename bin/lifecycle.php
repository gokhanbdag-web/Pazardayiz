<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli') { http_response_code(404); exit(1); }
require dirname(__DIR__).'/bootstrap.php';
use Pazardayiz\Infrastructure\{Database,Maintenance,Migrator,Installation};
try {
    $dir=getenv('PZ_STATE_DIR');
    if (!$dir || !str_starts_with($dir,'/')) { throw new RuntimeException('Absolute state directory required'); }
    $maintenance=new Maintenance($dir);
    $command=$argv[1]??'';
    $maintenance->synchronized(true, function() use ($command,$maintenance): void {
    if ($command==='maintenance:on') { $maintenance->enable(); }
    else {
        $db=Database::connect();
        $installation=new Installation($db,new Migrator($db,dirname(__DIR__).'/database/migrations'),$maintenance);
        match($command) {
            'install','upgrade'=>$installation->apply(),
            'maintenance:off'=>$installation->resume(),
            'status'=>print(json_encode(['ready'=>$installation->ready(),'maintenance'=>$maintenance->active(),'release'=>Installation::RELEASE]).PHP_EOL),
            default=>throw new RuntimeException('Unknown lifecycle command'),
        };
    }
    });
} catch (Throwable $e) {
    fwrite(STDERR,"Lifecycle operation failed; check controlled operator logs and migration journal.\n");
    exit(1);
}
