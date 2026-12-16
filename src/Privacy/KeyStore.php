<?php
declare(strict_types=1);
namespace Pazardayiz\Privacy;

use RuntimeException;

/** Separate, private key authority; never restore this directory from an application DB backup. */
final class KeyStore
{
    public function __construct(private readonly string $directory, #[\SensitiveParameter] private readonly string $master)
    {
        $real=realpath($directory);
        $public=realpath(dirname(__DIR__,2));
        if(strlen($master)!==32 || $real===false || $real!==$directory || !is_dir($real)
            || ($public!==false && ($real===$public || str_starts_with($real,$public.'/')))
            || (fileperms($real)&0777)!==0700 || !is_readable($real) || !is_writable($real)) {
            throw new RuntimeException('Privacy key authority unavailable');
        }
    }
    private function stem(int $company,string $id): string
    {
        if($company<=0 || !preg_match('/\A[a-f0-9]{32}\z/D',$id))throw new \InvalidArgumentException('Invalid privacy scope');
        return $this->directory.'/'.$company.'-'.$id;
    }
    private function writeNew(string $path,#[\SensitiveParameter] string $data): void
    {
        $file=@fopen($path,'xb');
        if($file===false)throw new RuntimeException('Key authority write unavailable');
        try{
            if(!chmod($path,0600) || fwrite($file,$data)!==strlen($data) || !fflush($file) || !fsync($file))
                throw new RuntimeException('Key authority write incomplete');
        }catch(\Throwable $e){fclose($file);@unlink($path);throw $e;}
        fclose($file);
    }
    private function marker(string $path): bool
    {
        clearstatcache(true,$path);
        if(is_link($path))throw new RuntimeException('Unsafe key authority');
        if(!file_exists($path))return false;
        if(!is_file($path)||(fileperms($path)&0777)!==0600)throw new RuntimeException('Unsafe key authority');
        return true;
    }
    private function context(int $company,string $id): string {return "PZ-PRIVACY-KEY-V1\n$company\n$id";}
    public function issue(int $company,string $id): string
    {
        $stem=$this->stem($company,$id);
        if($this->marker($stem.'.erased')||$this->marker($stem.'.hold'))throw new RuntimeException('Record unavailable');
        $key=random_bytes(32);$nonce=random_bytes(24);
        $this->writeNew($stem.'.key',$nonce.sodium_crypto_aead_xchacha20poly1305_ietf_encrypt($key,$this->context($company,$id),$nonce,$this->master));
        return $key;
    }
    public function resolve(int $company,string $id): ?string
    {
        $stem=$this->stem($company,$id);
        if($this->marker($stem.'.erased')||!$this->marker($stem.'.key'))return null;
        $wrapped=file_get_contents($stem.'.key',false,null,0,73);
        if(!is_string($wrapped)||strlen($wrapped)!==72)throw new RuntimeException('Key authority integrity failure');
        $key=sodium_crypto_aead_xchacha20poly1305_ietf_decrypt(substr($wrapped,24),$this->context($company,$id),substr($wrapped,0,24),$this->master);
        if($key===false)throw new RuntimeException('Key authority integrity failure');
        return $key;
    }
    public function held(int $company,string $id): bool {return $this->marker($this->stem($company,$id).'.hold');}
    public function hold(int $company,string $id,bool $hold): void
    {
        $path=$this->stem($company,$id).'.hold';
        if($hold&&!$this->marker($path))$this->writeNew($path,"held\n");
        if(!$hold&&$this->marker($path)&&!unlink($path))throw new RuntimeException('Hold release failed');
    }
    public function erase(int $company,string $id): void
    {
        $stem=$this->stem($company,$id);
        if($this->held($company,$id))throw new RuntimeException('Legal hold');
        // Write denial marker before removing the key or DB row. A rollback cannot resurrect access.
        if(!$this->marker($stem.'.erased'))$this->writeNew($stem.'.erased',"erased\n");
        if($this->marker($stem.'.key')&&!unlink($stem.'.key'))throw new RuntimeException('Key erasure failed');
    }
}
