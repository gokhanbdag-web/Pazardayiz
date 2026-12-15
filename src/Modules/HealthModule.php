<?php
declare(strict_types=1);
namespace Pazardayiz\Modules;
use Pazardayiz\Application\Module;
use Pazardayiz\Http\{Router,Response};
final class HealthModule implements Module
{
    public function name(): string { return 'health'; }
    public function register(Router $router): void
    {
        $router->register('GET', '/health', static fn()=>new Response(200, ['status'=>'ok']));
    }
}
