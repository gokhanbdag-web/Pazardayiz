<?php
declare(strict_types=1);
namespace Pazardayiz\Application;
use Pazardayiz\Http\{Router,Response};
use LogicException;
use Throwable;
final class Kernel
{
    private Router $router;
    public function __construct(Module ...$modules)
    {
        $router = new Router();
        $names = [];
        foreach ($modules as $module) {
            $name = $module->name();
            if (!preg_match('/\A[a-z][a-z0-9-]*\z/D', $name) || isset($names[$name])) {
                throw new LogicException('Invalid or duplicate module');
            }
            $names[$name] = true;
            $module->register($router);
        }
        $this->router = $router;
    }
    public function handle(string $method, string $uri): Response
    {
        try {
            return $this->router->dispatch($method, $uri);
        } catch (Throwable $error) {
            $id = bin2hex(random_bytes(12));
            error_log('PZ request failure ' . $id . ' ' . get_class($error));
            return new Response(500, ['error'=>'internal_error', 'request_id'=>$id]);
        }
    }
}
