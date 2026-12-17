<?php
declare(strict_types=1);
require dirname(__DIR__,2).'/bootstrap.php';
use Pazardayiz\Infrastructure\Database;
use Pazardayiz\Operations\Queue;
// A distinct disposable database connection must wait for the parent-held control row.
if(getenv('GITHUB_ACTIONS')!=='true'||getenv('PZ_DB_NAME')!=='pz007_ci')throw new RuntimeException('Fixture not authorized');
$db=Database::connect();echo "READY\n";flush();
$queue=new Queue($db,30,1);$queue->mode('stopped');
if($queue->transientRetries()<1)throw new RuntimeException('Expected real lock retry not observed');
echo "RETRY_COMPLETED\n";
