<?php
declare(strict_types=1);
use Pazardayiz\Api\IngressLimit;
use Pazardayiz\Infrastructure\Database;

(function():void{
    $db=Database::connect();$limit=new IngressLimit($db);
    $check=static function(bool $ok,string $label):void{if(!$ok)throw new RuntimeException('AC13 ingress '.$label);echo "PASS AC13 ingress $label\n";};
    $peer='192.0.2.10';$bucket=IngressLimit::bucket($peer);
    $other='198.51.100.10';
    if(IngressLimit::bucket($other)===$bucket)throw new RuntimeException('Fixture collision');
    $seed=static function(int $b,int $hits,int $offset=0)use($db):void{
        $db->prepare('INSERT INTO pz_api_ingress_rate(bucket,window_id,hits) VALUES (?,FLOOR(UNIX_TIMESTAMP()/60)+?,?) ON DUPLICATE KEY UPDATE window_id=VALUES(window_id),hits=VALUES(hits)')->execute([$b,$offset,$hits]);
    };
    try{
        $check(IngressLimit::bucket('::ffff:192.0.2.10')===$bucket,'mapped IPv4 canonicalized');
        $check(IngressLimit::bucket('2001:db8:1:2::1')===IngressLimit::bucket('2001:db8:1:2::99'),'IPv6 network aggregation');
        $remaining=60-(int)$db->query('SELECT MOD(UNIX_TIMESTAMP(),60)')->fetchColumn();
        if($remaining<8)sleep($remaining+1);
        $seed(0,0);$seed($bucket,IngressLimit::PEER_LIMIT-1);
        $workers=[];
        foreach(range(1,4) as $i){
            $p=proc_open([PHP_BINARY,__DIR__.'/api_ingress_worker.php'],[['pipe','r'],['pipe','w'],['pipe','w']],$pipes);
            if(!is_resource($p))throw new RuntimeException('Worker start failed');
            $workers[]=[$p,$pipes];
        }
        foreach($workers as [$p,$pipes])if(trim((string)fgets($pipes[1]))!=='READY')throw new RuntimeException('Worker readiness failed');
        foreach($workers as [$p,$pipes]){fwrite($pipes[0],$peer."\n");fclose($pipes[0]);}
        $allowed=0;$blocked=0;
        foreach($workers as [$p,$pipes]){
            $raw=trim(stream_get_contents($pipes[1]));fclose($pipes[1]);$err=stream_get_contents($pipes[2]);fclose($pipes[2]);
            if(proc_close($p)!==0||!ctype_digit($raw))throw new RuntimeException('Worker failure '.$err);
            if((int)$raw===0)$allowed++;elseif((int)$raw<=60)$blocked++;
        }
        $check($allowed===1&&$blocked===3,'four independent workers one last peer slot');
        $check($limit->admit($other)===0,'separate peer shard has capacity');
        $seed(0,IngressLimit::GLOBAL_LIMIT);
        $check($limit->admit($other)>0,'global capacity enforced');
        $seed(0,IngressLimit::GLOBAL_LIMIT,-1);$seed($bucket,IngressLimit::PEER_LIMIT,-1);
        $check($limit->admit($peer)===0,'new window resets both counters');
        $check((int)$db->query('SELECT COUNT(*) FROM pz_api_ingress_rate')->fetchColumn()<=4097,'storage bounded by bucket domain');
    }finally{$db->exec('DELETE FROM pz_api_ingress_rate');}
})();
