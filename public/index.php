<?php
declare(strict_types=1);
ini_set('display_errors', '0');
try {
    require dirname(__DIR__) . '/bootstrap.php';
    $kernel = new \Pazardayiz\Application\Kernel(new \Pazardayiz\Modules\HealthModule());
    $kernel->handle($_SERVER['REQUEST_METHOD'] ?? 'GET', $_SERVER['REQUEST_URI'] ?? '/')->send();
} catch (Throwable $error) {
    error_log('PZ bootstrap failure ' . get_class($error));
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo '{"error":"internal_error"}';
}
