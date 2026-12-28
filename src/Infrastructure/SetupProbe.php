<?php
declare(strict_types=1);
namespace Pazardayiz\Infrastructure;

final class SetupProbe
{
    /** Probe the operator-configured HTTPS target before taking the lifecycle lock. */
    public static function verify(string $origin): void
    {
        if(PHP_SAPI!=='cli'||!preg_match('~\Ahttps://[a-zA-Z0-9.-]+(?::[0-9]+)?\z~D',$origin))throw new \RuntimeException();
        $ssl=['verify_peer'=>true,'verify_peer_name'=>true];
        $ca=getenv('PZ_SETUP_CA');
        if($ca!==false&&$ca!==''){
            if(!str_starts_with($ca,'/')||!is_file($ca))throw new \RuntimeException();
            $ssl['cafile']=$ca;
        }
        $context=stream_context_create(['ssl'=>$ssl,'http'=>[
            'timeout'=>4,'ignore_errors'=>true,'follow_location'=>0,'max_redirects'=>0,
        ]]);
        foreach(['/health','/index.php','/.env','/.git/config','/bootstrap.php','/dispatch.php',
            '/public/index.php','/database/migrations/0001_installation.sql','/bin/setup.php',
            '/src/Identity/MfaStore.php','/SHA256SUMS','/%2eenv','/%73rc/Identity/MfaStore.php'] as $path){
            $body=@file_get_contents($origin.$path,false,$context,0,512);
            $headers=http_get_last_response_headers();
            $status=(int)(explode(' ',$headers[0]??'')[1]??0);
            if($body===false)throw new \RuntimeException();
            if(in_array($path,['/health','/index.php'],true)){
                if($status!==503||json_decode($body,true)!==['error'=>'service_unavailable'])throw new \RuntimeException();
            }elseif(!in_array($status,[403,404],true))throw new \RuntimeException();
        }
    }
}
