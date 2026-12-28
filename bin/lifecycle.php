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
    if ($command==='maintenance:on') {
        $maintenance->enable();
        // The flag remains set even if database access fails. Do not auto-resume workers after restore.
        try {
            $db=Database::connect();
            if((int)$db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='pz_ops_control'")->fetchColumn()===1)
                (new \Pazardayiz\Operations\Queue($db))->mode('stopped');
        } catch (Throwable) {
            // Preserve P10 offline maintenance entry; the flag excludes processing regardless of DB state.
            fwrite(STDERR,"Maintenance enabled; operations state unavailable. Resume requires verified database readiness.\n");
        }
    }
    else {
        $db=Database::connect();
        $installation=new Installation($db,new Migrator($db,dirname(__DIR__).'/database/migrations'),$maintenance);
        if(in_array($command,['install','upgrade'],true)
            && !(int)$db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='pz_installation'")->fetchColumn()){
            throw new RuntimeException('Use the first administrator setup on a fresh database');
        }
        match($command) {
            'install','upgrade'=>$installation->apply(),
            'maintenance:off'=>(function()use($db,$installation){if(!$installation->ready())throw new RuntimeException('Installation not ready');(new \Pazardayiz\Operations\Queue($db))->mode('stopped');$installation->resume();})(),
            'status'=>print(json_encode(['ready'=>$installation->ready(),'maintenance'=>$maintenance->active(),'release'=>Installation::RELEASE]).PHP_EOL),
            default=>throw new RuntimeException('Unknown lifecycle command'),
        };
    }
    });
} catch (Throwable $e) {
    fwrite(STDERR,"Lifecycle operation failed; check controlled operator logs and migration journal.\n");
    exit(1);
}
