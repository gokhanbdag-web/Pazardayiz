<?php
declare(strict_types=1);
require dirname(__DIR__,2).'/bootstrap.php';
use Pazardayiz\Infrastructure\{Database,Maintenance,Migrator,Installation};
function ok(bool $condition,string $label):void {if(!$condition)throw new RuntimeException($label);echo "PASS $label\n";}
function refused(callable $call,string $label):void {try{$call();}catch(RuntimeException $e){echo "PASS $label\n";return;}throw new LogicException($label);}
$db=Database::connect();
$dir=sys_get_temp_dir().'/pz010-'.bin2hex(random_bytes(8));mkdir($dir,0700);
$migrations=$dir.'/migrations';mkdir($migrations,0700);
$source=dirname(__DIR__,2).'/database/migrations';
copy($source.'/0001_installation.sql',$migrations.'/0001_installation.sql');
$m=new Maintenance($dir);$mig=new Migrator($db,$migrations);$install=new Installation($db,$mig,$m);
ok(!$install->ready(),'fresh database not ready');
refused(fn()=>$install->apply(),'install without maintenance rejected');
$m->enable();
$mig->migrate();
$id=bin2hex(random_bytes(16));
$db->prepare('INSERT INTO pz_installation VALUES (1,?,UTC_TIMESTAMP(6))')->execute([$id]);
ok(!$install->ready(),'old schema not ready for current release');
copy($source.'/0002_release.sql',$migrations.'/0002_release.sql');
$install->apply();
ok($install->ready()&&$m->active(),'upgrade ready but maintenance retained');
ok($db->query('SELECT installation_id FROM pz_installation')->fetchColumn()===$id,'upgrade preserves installation identity');
$install->apply();
ok((int)$db->query('SELECT COUNT(*) FROM pz_migration_history')->fetchColumn()===2,'idempotent replay');
$install->resume();ok(!$m->active(),'verified resume');
$m->enable();
$m->synchronized(true,function()use($m){refused(fn()=>$m->synchronized(false,fn()=>null),'request excluded during lifecycle operation');});
$db->exec("UPDATE pz_installation SET release_version='9.0.0'");
refused(fn()=>$install->apply(),'downgrade refused');
ok(!$install->ready(),'incompatible release not ready');
$db->exec("UPDATE pz_installation SET release_version='0.1.0'");
file_put_contents($migrations.'/0001_installation.sql',"SELECT 1;\n");
refused(fn()=>$install->apply(),'checksum tampering rejected');
refused(fn()=>$install->resume(),'tampering blocks resume');
copy($source.'/0001_installation.sql',$migrations.'/0001_installation.sql');
file_put_contents($migrations.'/0004_gap.sql',"SELECT 1;\n");
refused(fn()=>$install->apply(),'sequence gap rejected');
unlink($migrations.'/0004_gap.sql');
file_put_contents($migrations.'/0003_bad.sql',"CREATE TABLE broken SQL;\n");
refused(fn()=>$install->apply(),'failed DDL rejected');
ok($db->query("SELECT state FROM pz_migration_history WHERE name='0003_bad.sql'")->fetchColumn()==='dirty','durable dirty marker');
refused(fn()=>$install->apply(),'dirty history blocks replay');
refused(fn()=>$install->resume(),'dirty history blocks resume');
ok($m->active(),'failed update retains maintenance');
// Disposable fixture repair only, never an automatic production repair.
$db->exec("DELETE FROM pz_migration_history WHERE name='0003_bad.sql'");
unlink($migrations.'/0003_bad.sql');
$install->resume();
ok($install->ready(),'reviewed fixture recovery');

 // AC11: upgrade the verified P10 installation without changing its history.
 $m->enable();
 copy($source.'/0003_identity_isolation.sql',$migrations.'/0003_identity_isolation.sql');
 ok(!$install->ready(),'P11 pending migration blocks readiness');
 $install->apply();
 ok($install->ready()&&$m->active(),'P11 upgrade ready under maintenance');
 ok($db->query('SELECT installation_id FROM pz_installation')->fetchColumn()===$id,'P11 preserves installation identity');
 $install->apply();
 ok((int)$db->query('SELECT COUNT(*) FROM pz_migration_history WHERE state=\'applied\'')->fetchColumn()===3,'P11 all three migrations replay');
 $install->resume();
 ok(!$m->active(),'P11 verified resume');
 require __DIR__.'/identity.php';
 $m->enable();
 copy($source.'/0004_authorization.sql',$migrations.'/0004_authorization.sql');
 ok(!$install->ready(),'P12 pending migration blocks readiness');
 $install->apply();
 ok($install->ready()&&$m->active(),'P12 upgrade ready under maintenance');
 ok($db->query('SELECT installation_id FROM pz_installation')->fetchColumn()===$id,'P12 preserves installation identity');
 $install->apply();
 ok((int)$db->query("SELECT COUNT(*) FROM pz_migration_history WHERE state='applied'")->fetchColumn()===4,'P12 four migrations replay');
 $install->resume();
 require __DIR__.'/authorization.php';

foreach(glob($migrations.'/*') as $file)unlink($file);rmdir($migrations);
unlink($dir.'/lifecycle.lock');rmdir($dir);
