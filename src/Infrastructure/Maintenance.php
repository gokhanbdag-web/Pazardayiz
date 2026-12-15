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
        if ($this->active() && !unlink($this->directory.'/maintenance.flag')) { throw new RuntimeException('Cannot disable maintenance'); }
    }
}
