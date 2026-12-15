<?php
declare(strict_types=1);
namespace Pazardayiz\Infrastructure;
use PDO;
use RuntimeException;

final class Migrator
{
    public function __construct(private readonly PDO $db, private readonly string $directory) {}
    public function manifest(): array
    {
        if (!is_dir($this->directory)) { throw new RuntimeException('Migration directory missing'); }
        $files=glob($this->directory.'/*.sql');
        if (!$files) { throw new RuntimeException('Migration manifest empty'); }
        sort($files,SORT_STRING);
        $manifest=[];
        foreach ($files as $file) {
            $name=basename($file);
            if (!preg_match('/\A([0-9]{4})_[a-z0-9_]+\.sql\z/D',$name,$m) || (int)$m[1]!==count($manifest)+1 || is_link($file)) {
                throw new RuntimeException('Invalid migration sequence');
            }
            $sql=file_get_contents($file);
            if ($sql===false || trim($sql)==='') { throw new RuntimeException('Empty migration'); }
            $manifest[$name]=['sql'=>$sql,'checksum'=>hash('sha256',$sql)];
        }
        return $manifest;
    }
    private function lockName(): string
    {
        return 'pz_migrate_'.substr(hash('sha256',(string)$this->db->query('SELECT DATABASE()')->fetchColumn()),0,48);
    }
    public function migrate(): void
    {
        if ($this->db->inTransaction() || (int)$this->db->query('SELECT @@autocommit')->fetchColumn()!==1) { throw new RuntimeException('Migration requires autocommit'); }
        $lock=$this->lockName();
        $q=$this->db->prepare('SELECT GET_LOCK(?,0)');$q->execute([$lock]);
        if ((int)$q->fetchColumn()!==1) { throw new RuntimeException('Migration locked'); }
        try {
            $this->db->exec("CREATE TABLE IF NOT EXISTS pz_migration_history (name VARCHAR(191) PRIMARY KEY, checksum CHAR(64) NOT NULL, state VARCHAR(16) NOT NULL, applied_at DATETIME(6) NULL) ENGINE=InnoDB");
            $manifest=$this->manifest();
            $applied=$this->validateHistory($manifest);
            foreach (array_slice($manifest,$applied,null,true) as $name=>$entry) {
                // MariaDB DDL implicitly commits: mark dirty durably before executing.
                $q=$this->db->prepare("INSERT INTO pz_migration_history(name,checksum,state) VALUES (?,?,'dirty')");
                $q->execute([$name,$entry['checksum']]);
                $this->db->exec($entry['sql']);
                $q=$this->db->prepare("UPDATE pz_migration_history SET state='applied',applied_at=UTC_TIMESTAMP(6) WHERE name=? AND state='dirty'");
                $q->execute([$name]);
                if ($q->rowCount()!==1) { throw new RuntimeException('Migration journal failure'); }
            }
        } finally {
            $q=$this->db->prepare('SELECT RELEASE_LOCK(?)');$q->execute([$lock]);
        }
    }
    private function validateHistory(array $manifest): int
    {
        $rows=$this->db->query('SELECT name,checksum,state FROM pz_migration_history ORDER BY name')->fetchAll(PDO::FETCH_ASSOC);
        $names=array_keys($manifest);
        foreach ($rows as $i=>$row) {
            if (($names[$i]??null)!==$row['name'] || $row['state']!=='applied' || !hash_equals($manifest[$row['name']]['checksum'],$row['checksum'])) {
                throw new RuntimeException('Dirty, unknown or changed migration; restore or reviewed repair required');
            }
        }
        return count($rows);
    }
    public function ready(): bool
    {
        try {
            $manifest=$this->manifest();
            return $this->validateHistory($manifest)===count($manifest);
        } catch (\Throwable) { return false; }
    }
}
