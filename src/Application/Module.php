<?php
declare(strict_types=1);
namespace Pazardayiz\Application;
use Pazardayiz\Http\Router;
interface Module
{
    public function name(): string;
    public function register(Router $router): void;
}
