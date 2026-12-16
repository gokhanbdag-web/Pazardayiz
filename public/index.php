<?php
declare(strict_types=1);
ini_set('display_errors', '0');
try {
    require dirname(__DIR__) . '/bootstrap.php';
    $kernel = new \Pazardayiz\Application\Kernel(new \Pazardayiz\Modules\HealthModule());
    $method=$_SERVER['REQUEST_METHOD'] ?? 'GET';
    $uri=$_SERVER['REQUEST_URI'] ?? '/';
    try {
        $state=getenv('PZ_STATE_DIR');
        if (!$state || !str_starts_with($state,'/')) { throw new RuntimeException('State unavailable'); }
        $maintenance=new \Pazardayiz\Infrastructure\Maintenance($state);
        $response=$maintenance->synchronized(false,function() use ($maintenance,$kernel,$method,$uri) {
            $db=\Pazardayiz\Infrastructure\Database::connect();
            $installation=new \Pazardayiz\Infrastructure\Installation($db,new \Pazardayiz\Infrastructure\Migrator($db,dirname(__DIR__).'/database/migrations'),$maintenance);
            if ($maintenance->active() || !$installation->ready()) { throw new RuntimeException('Service unavailable'); }
            $path=parse_url($uri,PHP_URL_PATH);
            if(is_string($path)&&str_starts_with($path,'/auth/')){
                $key=base64_decode((string)getenv('PZ_MFA_KEY'),true);
                $origin=getenv('PZ_AUTH_ORIGIN');
                if($key===false||strlen($key)!==32||!is_string($origin))throw new RuntimeException('Identity configuration unavailable');
                $body=file_get_contents('php://input',false,null,0,8193);
                if($body===false)throw new RuntimeException('Request unavailable');
                return (new \Pazardayiz\Http\IdentityEndpoint($db,$origin,$key))->handle($method,$path,$_SERVER,$_COOKIE,$body);
            }
            return $kernel->handle($method,$uri);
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
