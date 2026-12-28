<?php
declare(strict_types=1);
namespace Pazardayiz\Infrastructure;
use RuntimeException;

final class Maintenance
{
    public function __construct(private readonly string $directory)
    {
        if (!is_dir($directory) || is_link($directory)) { throw new RuntimeException('Invalid maintenance directory'); }
    }
    public function synchronized(bool $exclusive, callable $operation): mixed
    {
        $path=$this->directory.'/lifecycle.lock';
        if (is_link($path)) { throw new RuntimeException('Invalid lifecycle lock'); }
        $fp=fopen($path,'c+');
        if ($fp===false) { throw new RuntimeException('Cannot open lifecycle lock'); }
        try {
            if (!flock($fp,($exclusive?LOCK_EX:LOCK_SH)|LOCK_NB)) { throw new RuntimeException('Lifecycle busy'); }
            return $operation();
        } finally { fclose($fp); }
    }
    public function provisioning(): bool
    {
        $path=$this->directory.'/provisioning.pending';
        return file_exists($path)||is_link($path);
    }
    public function beginProvisioning(): void
    {
        if(!$this->active()||$this->provisioning())throw new RuntimeException('Provisioning blocked');
        $file=fopen($this->directory.'/provisioning.pending','x');
        if(!$file)throw new RuntimeException('Provisioning unavailable');
        fclose($file);
    }
    public function finishProvisioning(): void
    {
        $path=$this->directory.'/provisioning.pending';
        if(!$this->active()||is_link($path)||!unlink($path))throw new RuntimeException('Provisioning incomplete');
    }
    public function active(): bool { return file_exists($this->directory.'/maintenance.flag') || is_link($this->directory.'/maintenance.flag'); }
    public function enable(): void
    {
        $path=$this->directory.'/maintenance.flag';
        if ($this->active()) { return; }
        $fp=@fopen($path,'x');
        if ($fp===false) { if ($this->active()) { return; } throw new RuntimeException('Cannot enable maintenance'); }
        chmod($path,0600); fclose($fp);
    }
    public function disable(): void
    {
        if ($this->provisioning()) throw new RuntimeException('Incomplete provisioning');
        if ($this->active() && !unlink($this->directory.'/maintenance.flag')) { throw new RuntimeException('Cannot disable maintenance'); }
    }
}
