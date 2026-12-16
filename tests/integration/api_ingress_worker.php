<?php
declare(strict_types=1);
require dirname(__DIR__,2).'/bootstrap.php';
$limiter=new \Pazardayiz\Api\IngressLimit(\Pazardayiz\Infrastructure\Database::connect());
echo "READY\n";flush();
$peer=trim((string)fgets(STDIN));
echo $limiter->admit($peer)."\n";
