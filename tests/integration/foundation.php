<?php
declare(strict_types=1);
require dirname(__DIR__, 2) . '/bootstrap.php';
use Pazardayiz\Application\{Kernel,Module,UnitOfWork};
use Pazardayiz\Http\{Router,Response};
use Pazardayiz\Modules\HealthModule;
use Pazardayiz\Infrastructure\Database;
function check(bool $ok, string $label): void {
    if (!$ok) { throw new RuntimeException($label); }
    echo "PASS $label\n";
}
function reject(callable $operation, string $class, string $label): void {
    try { $operation(); } catch (Throwable $e) { check($e instanceof $class, $label); return; }
    throw new RuntimeException("Expected rejection: $label");
}
$kernel = new Kernel(new HealthModule());
check($kernel->handle('GET','/health')->status===200, 'health route');
check($kernel->handle('GET','/health?x=1')->status===200, 'query separated');
check($kernel->handle('GET','/missing')->status===404, 'missing route');
$r=$kernel->handle('POST','/health');
check($r->status===405 && $r->headers['Allow']==='GET', 'method rejected');
reject(fn()=>new Kernel(new HealthModule(),new HealthModule()), LogicException::class,'duplicate module rejected');
$router=new Router();
$router->register('GET','/health',fn()=>new Response(200,[]));
reject(fn()=>$router->register('GET','/health',fn()=>new Response(200,[])),LogicException::class,'duplicate route rejected');
$bad=new class implements Module {
    public function name(): string {return 'failure';}
    public function register(Router $router): void {
        $router->register('GET','/failure',static function(): Response {throw new RuntimeException('secret_fixture');});
    }
};
$r=(new Kernel($bad))->handle('GET','/failure');
check($r->status===500 && isset($r->body['request_id']) && !str_contains(json_encode($r->body),'secret_fixture'),'safe error response');
$db=Database::connect();
check(str_contains($db->query('SELECT VERSION()')->fetchColumn(),'MariaDB'),'real MariaDB');
$db->exec('CREATE TEMPORARY TABLE pz007_probe (id INT PRIMARY KEY) ENGINE=InnoDB');
$work=new UnitOfWork($db);
$work->run(fn(PDO $p)=>$p->exec('INSERT INTO pz007_probe VALUES (1)'));
check((int)$db->query('SELECT COUNT(*) FROM pz007_probe')->fetchColumn()===1,'transaction commit');
reject(fn()=>$work->run(function(PDO $p):void{$p->exec('INSERT INTO pz007_probe VALUES (2)');throw new DomainException('rollback');}),DomainException::class,'transaction failure');
check((int)$db->query('SELECT COUNT(*) FROM pz007_probe WHERE id=2')->fetchColumn()===0,'transaction rollback');
reject(fn()=>$work->run(fn()=>$work->run(fn()=>null)),LogicException::class,'nested transaction rejected');
check(!$db->inTransaction(),'transaction released');
putenv('PZ_DB_NAME');
reject(fn()=>Database::connect(),RuntimeException::class,'missing config rejected');
