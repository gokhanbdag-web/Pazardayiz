<?php
declare(strict_types=1);
// CI-only TLS termination fixture. Excluded from release..
if(PHP_SAPI!=='cli-server'||getenv('PZ_TEST_TLS_PROXY')!=='1'||($_SERVER['REMOTE_ADDR']??'')!=='127.0.0.1'){http_response_code(403);exit;}
$_SERVER['HTTPS']='on';
require $_SERVER['DOCUMENT_ROOT'].'/index.php';
