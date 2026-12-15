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
        $maintenance=new \\Pazardayiz\\Infrastructure\\Maintenance($state);
        $response=$maintenance->synchronized(false,function() use ($maintenance,$kernel,$method,$uri) {
            $db=\\Pazardayiz\\Infrastructure\\Database::connect();
            $installation=new \\Pazardayiz\\Infrastructure\\Installation($db,new \\Pazardayiz\\Infrastructure\\Migrator($db,dirname(__DIR__).'/database/migrations'),$maintenance);
            if ($maintenance->active() || !$installation->ready()) { throw new RuntimeException('Service unavailable'); }
            return $kernel->handle($method,$uri);
        });
    } catch (Throwable) {
        $response=new \\Pazardayiz\\Http\\Response(503,['error'=>'service_unavailable'],['Retry-After'=>'60']);
    }
    $response->send();
} catch (Throwable $error) {
    error_log('PZ bootstrap failure ' . get_class($error));
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo '{"error":"internal_error"}';
}
