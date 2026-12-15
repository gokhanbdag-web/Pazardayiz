<?php
declare(strict_types=1);
// AC08 disposable loopback prototype, never a production endpoint.
if (getenv('PZ08_FIXTURE') !== '1' || (PHP_SAPI !== 'cli' && PHP_SAPI !== 'cli-server')) {
    http_response_code(404); exit;
}
function db(): PDO {
    return new PDO('mysql:host=127.0.0.1;port=3306;dbname=pz08_fixture;charset=utf8mb4',
        'pz08', (string)getenv('PZ08_DB_PASSWORD'), [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false]);
}
function reply(int $status, array $data): never {
    http_response_code($status); header('Content-Type: application/json'); header('Cache-Control: no-store');
    echo json_encode($data, JSON_THROW_ON_ERROR); exit;
}
function fixture(PDO $d): void {
    $d->exec("CREATE TABLE IF NOT EXISTS offer (tenant INT NOT NULL, id INT NOT NULL, sku VARCHAR(32) NOT NULL, title VARCHAR(120) NOT NULL, price_minor BIGINT NOT NULL, PRIMARY KEY(tenant,id), UNIQUE KEY search_sku(tenant,sku)) ENGINE=InnoDB");
    $d->exec("CREATE TABLE IF NOT EXISTS allocation (tenant INT NOT NULL, id INT NOT NULL, remaining INT NOT NULL CHECK (remaining>=0), PRIMARY KEY(tenant,id)) ENGINE=InnoDB");
    $d->exec("CREATE TABLE IF NOT EXISTS reservation (tenant INT NOT NULL, request_key VARCHAR(64) NOT NULL, allocation_id INT NOT NULL, quantity INT NOT NULL CHECK(quantity>0), PRIMARY KEY(tenant,request_key), FOREIGN KEY(tenant,allocation_id) REFERENCES allocation(tenant,id)) ENGINE=InnoDB");
    $d->exec("CREATE TABLE IF NOT EXISTS outbox (tenant INT NOT NULL, request_key VARCHAR(64) NOT NULL, created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6), done_at DATETIME(6) NULL, PRIMARY KEY(tenant,request_key), KEY pending(done_at,created_at), FOREIGN KEY(tenant,request_key) REFERENCES reservation(tenant,request_key)) ENGINE=InnoDB");
    $d->beginTransaction();
    $s=$d->prepare('INSERT INTO offer(tenant,id,sku,title,price_minor) VALUES (?,?,?,?,?)');
    foreach([1,2] as $tenant) for($i=1;$i<=10000;$i++) $s->execute([$tenant,$i,sprintf('SKU-%06d',$i),"Fixture product ".$i,10000+$i]);
    $d->exec('INSERT INTO allocation VALUES (1,1,1),(1,2,1000),(2,1,1),(2,3,10)');
    $d->commit();
    echo json_encode(['php'=>PHP_VERSION,'sapi'=>PHP_SAPI,'db'=>$d->query('SELECT VERSION()')->fetchColumn(),'offers'=>20000],JSON_THROW_ON_ERROR).PHP_EOL;
}
function drain(PDO $d): void {
    $d->beginTransaction();
    $rows=$d->query('SELECT tenant,request_key,TIMESTAMPDIFF(MICROSECOND,created_at,CURRENT_TIMESTAMP(6))/1000 AS age_ms FROM outbox WHERE done_at IS NULL ORDER BY created_at LIMIT 500 FOR UPDATE')->fetchAll(PDO::FETCH_ASSOC);
    $s=$d->prepare('UPDATE outbox SET done_at=CURRENT_TIMESTAMP(6) WHERE tenant=? AND request_key=? AND done_at IS NULL');
    foreach($rows as $row) $s->execute([$row['tenant'],$row['request_key']]);
    $d->commit();
    echo json_encode(['drained'=>count($rows),'max_age_ms'=>max([0.0,...array_map('floatval',array_column($rows,'age_ms'))]),'pending'=>(int)$d->query('SELECT COUNT(*) FROM outbox WHERE done_at IS NULL')->fetchColumn()],JSON_THROW_ON_ERROR).PHP_EOL;
}
$d=db();
if(PHP_SAPI==='cli'){
    match($argv[1]??''){ 'seed'=>fixture($d), 'drain'=>drain($d), default=>throw new RuntimeException('fixture command required') }; exit;
}
if(!in_array($_SERVER['REMOTE_ADDR']??'', ['127.0.0.1','::1'],true)) reply(404,['error'=>'not_found']);
$auth=$_SERVER['HTTP_AUTHORIZATION']??'';
$tenant=0;
foreach([1,2] as $t){$token=getenv("PZ08_TOKEN_$t");if(is_string($token)&&strlen($token)>=32&&hash_equals('Bearer '.$token,$auth)) $tenant=$t;}
if(!$tenant) reply(401,['error'=>'unauthorized']);
$path=parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH);
$method=$_SERVER['REQUEST_METHOD'];
try {
    if($path==='/search'&&$method==='GET'){
        $q=$_GET['q']??'';
        if(!is_string($q)||!preg_match('/^SKU-[0-9]{1,6}$/D',$q)) reply(400,['error'=>'invalid_query']);
        $s=$d->prepare('SELECT id,sku,title,price_minor FROM offer WHERE tenant=? AND sku LIKE ? ORDER BY sku LIMIT 30');
        $s->execute([$tenant,$q.'%']);reply(200,['items'=>$s->fetchAll(PDO::FETCH_ASSOC)]);
    }
    if($path==='/reserve'&&$method==='POST'){
        $raw=file_get_contents('php://input',false,null,0,4097);
        if(strlen($raw)>4096)reply(400,['error'=>'invalid_input']);
        $v=json_decode($raw,true,8,JSON_THROW_ON_ERROR);
        if(!is_array($v)||count($v)!==3||!is_int($v['allocation']??null)||$v['allocation']<1||!is_int($v['quantity']??null)||$v['quantity']<1||$v['quantity']>1000||!is_string($v['key']??null)||!preg_match('/^[A-Za-z0-9_-]{1,64}$/D',$v['key']))reply(400,['error'=>'invalid_input']);
        $d->beginTransaction();
        $s=$d->prepare('SELECT remaining FROM allocation WHERE tenant=? AND id=? FOR UPDATE');$s->execute([$tenant,$v['allocation']]);$remaining=$s->fetchColumn();
        if($remaining===false){$d->rollBack();reply(404,['error'=>'not_found']);}
        $s=$d->prepare('SELECT allocation_id,quantity FROM reservation WHERE tenant=? AND request_key=? FOR UPDATE');$s->execute([$tenant,$v['key']]);$old=$s->fetch(PDO::FETCH_ASSOC);
        if($old){$d->rollBack();if((int)$old['allocation_id']!==$v['allocation']||(int)$old['quantity']!==$v['quantity'])reply(409,['error'=>'identity_conflict']);reply(200,['accepted'=>true,'replay'=>true]);}
        if((int)$remaining<$v['quantity']){$d->rollBack();reply(409,['error'=>'insufficient_stock']);}
        $s=$d->prepare('UPDATE allocation SET remaining=remaining-? WHERE tenant=? AND id=?');$s->execute([$v['quantity'],$tenant,$v['allocation']]);
        $s=$d->prepare('INSERT INTO reservation VALUES (?,?,?,?)');$s->execute([$tenant,$v['key'],$v['allocation'],$v['quantity']]);
        $s=$d->prepare('INSERT INTO outbox(tenant,request_key) VALUES (?,?)');$s->execute([$tenant,$v['key']]);
        $d->commit();reply(200,['accepted'=>true,'replay'=>false]);
    }
    if($path==='/state'&&$method==='GET'){
        $s=$d->prepare('SELECT id,remaining FROM allocation WHERE tenant=? ORDER BY id');$s->execute([$tenant]);$a=$s->fetchAll(PDO::FETCH_ASSOC);
        $s=$d->prepare('SELECT COUNT(*) FROM reservation WHERE tenant=?');$s->execute([$tenant]);$count=(int)$s->fetchColumn();
        $s=$d->prepare('SELECT COUNT(*) FROM outbox WHERE tenant=?');$s->execute([$tenant]);reply(200,['allocations'=>$a,'reservations'=>$count,'outbox'=>(int)$s->fetchColumn()]);
    }
    reply(404,['error'=>'not_found']);
}catch(JsonException $e){if($d->inTransaction())$d->rollBack();reply(400,['error'=>'invalid_json']);}
catch(PDOException $e){if($d->inTransaction())$d->rollBack();if($e->getCode()==='23000')reply(409,['error'=>'identity_conflict']);reply(503,['error'=>'retry_later']);}
