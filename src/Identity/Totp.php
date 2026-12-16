<?php
declare(strict_types=1);
namespace Pazardayiz\Identity;

final class Totp
{
    public static function code(#[\SensitiveParameter] string $secret,int $counter): string
    {
        if(strlen($secret)<20 || $counter<0) throw new \InvalidArgumentException('Invalid TOTP input');
        $hash=hash_hmac('sha1',pack('N2',intdiv($counter,4294967296),$counter%4294967296),$secret,true);
        $offset=ord($hash[19])&15;
        $value=unpack('N',substr($hash,$offset,4))[1]&0x7fffffff;
        return str_pad((string)($value%1000000),6,'0',STR_PAD_LEFT);
    }
    public static function matchingCounter(#[\SensitiveParameter] string $secret,#[\SensitiveParameter] string $code,int $now): ?int
    {
        if(!preg_match('/\A[0-9]{6}\z/D',$code)) return null;
        $counter=intdiv($now,30);
        foreach([$counter,$counter-1,$counter+1] as $candidate) {
            if($candidate>=0 && hash_equals(self::code($secret,$candidate),$code)) return $candidate;
        }
        return null;
    }
}
