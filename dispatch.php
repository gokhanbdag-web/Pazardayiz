<?php
declare(strict_types=1);
ini_set('display_errors', '0');
$requestPath=explode('?',$_SERVER['REQUEST_URI']??'/',2)[0];
if (!preg_match('~\A/(?:index\.php|health|(?:auth|api)/[a-zA-Z0-9_/-]+)?\z~D',$requestPath) || str_contains($requestPath,'//')) {
    http_response_code(404);
    header('Cache-Control: no-store');
    exit;
}
try {
    require __DIR__ . '/bootstrap.php';
    $kernel = new \Pazardayiz\Application\Kernel(new \Pazardayiz\Modules\HealthModule());
    $method=$_SERVER['REQUEST_METHOD'] ?? 'GET';
    $uri=$_SERVER['REQUEST_URI'] ?? '/';
    try {
        $state=getenv('PZ_STATE_DIR');
        if (!$state || !str_starts_with($state,'/')) { throw new RuntimeException('State unavailable'); }
        $maintenance=new \Pazardayiz\Infrastructure\Maintenance($state);
        $response=$maintenance->synchronized(false,function() use ($maintenance,$kernel,$method,$uri) {
            $db=\Pazardayiz\Infrastructure\Database::connect();
            $installation=new \Pazardayiz\Infrastructure\Installation($db,new \Pazardayiz\Infrastructure\Migrator($db,__DIR__.'/database/migrations'),$maintenance);
            if ($maintenance->active() || !$installation->ready()) { throw new RuntimeException('Service unavailable'); }
            $path=parse_url($uri,PHP_URL_PATH);
            if(is_string($path)&&str_starts_with($path,'/auth/')){
                $retry=(new \Pazardayiz\Api\IngressLimit($db))->admit((string)($_SERVER['REMOTE_ADDR']??''));
                if($retry>0)return new \Pazardayiz\Http\Response(429,['error'=>'ingress_rate_limited'],['Retry-After'=>(string)$retry]);
                if(parse_url($uri,PHP_URL_QUERY)!==null)return new \Pazardayiz\Http\Response(400,['error'=>'invalid_request']);
                $key=base64_decode((string)getenv('PZ_MFA_KEY'),true);
                $origin=getenv('PZ_AUTH_ORIGIN');
                if($key===false||strlen($key)!==32||!is_string($origin))throw new RuntimeException('Identity configuration unavailable');
                $body=file_get_contents('php://input',false,null,0,8193);
                if($body===false)throw new RuntimeException('Request unavailable');
                return (new \Pazardayiz\Http\IdentityEndpoint($db,$origin,$key))->handle($method,$path,$_SERVER,$_COOKIE,$body);
            }
            if(is_string($path)&&str_starts_with($path,'/api/')){
                $retry=(new \Pazardayiz\Api\IngressLimit($db))->admit((string)($_SERVER['REMOTE_ADDR']??''));
                if($retry>0)return new \Pazardayiz\Http\Response(429,['error'=>'ingress_rate_limited'],['Retry-After'=>(string)$retry]);
                if($path==='/api/v1/webhooks/inbox'){
                    if(parse_url($uri,PHP_URL_QUERY)!==null)return new \Pazardayiz\Http\Response(400,['error'=>'invalid_request']);
                    $body=file_get_contents('php://input',false,null,0,8193);
                    if($body===false)throw new RuntimeException('Request unavailable');
                    return (new \Pazardayiz\Http\WebhookEndpoint(new \Pazardayiz\Operations\Queue($db)))->handle($method,$_SERVER,$body);
                }
                $origin=getenv('PZ_AUTH_ORIGIN');
                if(!is_string($origin)||!preg_match('~\Ahttps://[a-zA-Z0-9.-]+(?::[0-9]+)?\z~D',$origin))throw new RuntimeException('API configuration unavailable');
                if(parse_url($uri,PHP_URL_QUERY)!==null)return new \Pazardayiz\Http\Response(400,['error'=>'invalid_request']);
                if(str_starts_with($path,'/api/v1/privacy/')){
                    $keyDir=getenv('PZ_PRIVACY_KEY_DIR');$master=base64_decode((string)getenv('PZ_PRIVACY_MASTER_KEY'),true);
                    if(!is_string($keyDir)||$master===false)throw new RuntimeException('Privacy unavailable');
                    $body=file_get_contents('php://input',false,null,0,\Pazardayiz\Http\PrivacyEndpoint::MAX_BODY+1);
                    if($body===false)throw new RuntimeException('Request unavailable');
                    $vault=new \Pazardayiz\Privacy\Vault($db,new \Pazardayiz\Privacy\KeyStore($keyDir,$master));
                    return (new \Pazardayiz\Http\PrivacyEndpoint($vault,$origin))->handle($method,$path,$_SERVER,$_COOKIE,$body);
                }
                $body=file_get_contents('php://input',false,null,0,8193);
                if($body===false)throw new RuntimeException('Request unavailable');
                return (new \Pazardayiz\Http\ApiEndpoint(new \Pazardayiz\Api\DeviceAccess($db),$origin))->handle($method,$path,$_SERVER,$_COOKIE,$body);
            }
            return $kernel->handle($method,in_array($path,['/','/index.php'],true)?'/health':$uri);
        });
    } catch (Throwable) {
        $response=new \Pazardayiz\Http\Response(503,['error'=>'service_unavailable'],['Retry-After'=>'60']);
    }
    $response->send();
} catch (Throwable $error) {
    error_log('PZ bootstrap failure ' . get_class($error));
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo '{"error":"internal_error"}';
}
