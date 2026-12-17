<?php
declare(strict_types=1);
// Only the authorized deployment/operator account may invoke this CLI.
if(PHP_SAPI!=='cli'){http_response_code(404);exit(1);}
require dirname(__DIR__).'/bootstrap.php';
use Pazardayiz\Infrastructure\{Database,Maintenance,Migrator,Installation};
use Pazardayiz\Operations\Queue;
try{
    $dir=getenv('PZ_STATE_DIR');if(!$dir||!str_starts_with($dir,'/'))throw new RuntimeException('Absolute state directory required');
    $maintenance=new Maintenance($dir);$command=$argv[1]??'';
    $operator=['start','stop','drain','status','source:register','source:revoke','schedule:enable','schedule:disable','worker:once','scheduler:once','worker:run','scheduler:run'];
    if(!in_array($command,$operator,true))throw new RuntimeException('Invalid command');
    $scope=function()use($argv):int{if(!preg_match('/\A[1-9][0-9]{0,17}\z/D',$argv[2]??''))throw new RuntimeException('Invalid company');return (int)$argv[2];};
    $tick=function()use($command,$maintenance,$argv,$scope):array{
        return $maintenance->synchronized(false,function()use($command,$maintenance,$argv,$scope){
            $db=Database::connect();$installation=new Installation($db,new Migrator($db,dirname(__DIR__).'/database/migrations'),$maintenance);
            if(!$installation->ready())throw new RuntimeException('Installation unavailable');
            $queue=new Queue($db);
            if($command==='status')return $queue->status()+['maintenance'=>$maintenance->active()];
            if($command==='stop'||$command==='drain'){$queue->mode($command==='stop'?'stopped':'draining');return $queue->status();}
            if($maintenance->active())throw new RuntimeException('Maintenance active');
            switch($command){
                case 'start':$queue->mode('running');return $queue->status();
                case 'source:register':$queue->register($scope(),$argv[3]??'',$argv[4]??'');return ['status'=>'registered'];
                case 'source:revoke':$queue->revoke($scope(),$argv[3]??'');return ['status'=>'revoked'];
                case 'schedule:enable':case 'schedule:disable':$queue->schedule($scope(),$command==='schedule:enable');return ['status'=>'updated'];
                case 'worker:once':case 'worker:run':$queue->runOnce();return $queue->status();
                case 'scheduler:once':case 'scheduler:run':$queue->tickScheduler();return $queue->status();
            }
            throw new RuntimeException('Invalid command');
        });
    };
    if(in_array($command,['worker:run','scheduler:run'],true)){
        $stopping=false;
        if(function_exists('pcntl_async_signals')&&function_exists('pcntl_signal')){
            pcntl_async_signals(true);pcntl_signal(SIGTERM,function()use(&$stopping){$stopping=true;});pcntl_signal(SIGINT,function()use(&$stopping){$stopping=true;});
        }
        do{$status=$tick();if($status['mode']!=='running')break;if(!$stopping)usleep(250000);}while(!$stopping);
        echo "Operations process stopped\n";
    }else echo json_encode($tick(),JSON_THROW_ON_ERROR).PHP_EOL;
}catch(Throwable $error){
    // Fixed exception class/category only; never disclose SQL text, credentials or receipt content.
    $category=$error instanceof PDOException?'database_'.(int)($error->errorInfo[1]??0):'operation_refused';
    fwrite(STDERR,"Operations command refused or unavailable ($category); inspect protected operator state.\n");exit(1);
}
