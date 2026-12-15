<?php
declare(strict_types=1);
if (PHP_VERSION_ID < 80500 || PHP_VERSION_ID >= 80600 || !extension_loaded('pdo_mysql')) {
    throw new RuntimeException('PHP 8.5 and PDO MySQL required');
}
spl_autoload_register(static function (string $class): void {
    $prefix = 'Pazardayiz\\';
    if (!str_starts_with($class, $prefix)) { return; }
    $relative = substr($class, strlen($prefix));
    if (!preg_match('/\A[A-Za-z_][A-Za-z0-9_]*(?:\\\\[A-Za-z_][A-Za-z0-9_]*)*\z/D', $relative)) { return; }
    $path = __DIR__ . '/src/' . str_replace('\\', '/', $relative) . '.php';
    if (is_file($path)) { require $path; }
});
