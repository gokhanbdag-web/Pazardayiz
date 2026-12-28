<?php
declare(strict_types=1);
namespace Pazardayiz\Infrastructure;
use PDO;
use RuntimeException;

final class Installation
{
    public const RELEASE='0.1.0';
    public function __construct(private readonly PDO $db,private readonly Migrator $migrator,private readonly Maintenance $maintenance) {}
    public function apply(): void
    {
        if (!$this->maintenance->active()) { throw new RuntimeException('Maintenance required'); }
        // Check a previously installed release before any DDL.
        $exists=$this->db->query("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='pz_installation' AND COLUMN_NAME='release_version'")->fetchColumn();
        if ((int)$exists===1) {
            $prior=$this->db->query('SELECT release_version FROM pz_installation WHERE id=1')->fetchColumn();
            if ($prior!==false && (!preg_match('/\\A[0-9]+\\.[0-9]+\\.[0-9]+\\z/D',(string)$prior) || version_compare((string)$prior,self::RELEASE,'>'))) {
                throw new RuntimeException('Invalid release or downgrade refused');
            }
        }
        $this->migrator->migrate();
        // Never overwrite an existing installation identity.
        $q=$this->db->prepare("INSERT INTO pz_installation(id,installation_id,created_at,release_version) VALUES (1,?,UTC_TIMESTAMP(6),?) ON DUPLICATE KEY UPDATE id=id");
        $q->execute([bin2hex(random_bytes(16)),self::RELEASE]);
        $current=$this->db->query('SELECT release_version FROM pz_installation WHERE id=1')->fetchColumn();
        if (!is_string($current) || version_compare($current,self::RELEASE,'>')) { throw new RuntimeException('Downgrade refused'); }
        $q=$this->db->prepare('UPDATE pz_installation SET release_version=? WHERE id=1');
        $q->execute([self::RELEASE]);
    }
    public function ready(): bool
    {
        if ($this->maintenance->provisioning() || !$this->migrator->ready()) { return false; }
        try { return $this->db->query('SELECT release_version FROM pz_installation WHERE id=1')->fetchColumn()===self::RELEASE; }
        catch (\Throwable) { return false; }
    }
    public function resume(): void
    {
        if (!$this->ready()) { throw new RuntimeException('Installation not ready'); }
        $this->maintenance->disable();
    }
}
