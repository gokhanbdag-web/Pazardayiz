<?php
declare(strict_types=1);
require dirname(__DIR__,2).'/bootstrap.php';
$db=\Pazardayiz\Infrastructure\Database::connect();
$api=new \Pazardayiz\Http\ApiEndpoint(new \Pazardayiz\Api\DeviceAccess($db),'https://example.invalid');
echo "READY\n";flush();
$s=json_decode((string)fgets(STDIN),true,16,JSON_THROW_ON_ERROR);
echo $api->handle('GET','/api/v1/device',$s,[],'')->status."\n";
