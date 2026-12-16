<?php
declare(strict_types=1);
namespace Pazardayiz\Privacy;

use InvalidArgumentException;

/** Deliberately limited file/personal-data formats, never executable or publicly served. */
final class Policy
{
    public const MAX_FILE=8192;
    public const MAX_RECORDS=100;
    public static function lifetime(int $seconds): void
    {
        if($seconds<60||$seconds>31536000)throw new InvalidArgumentException('Retention outside configured technical bounds');
    }
    public static function contact(#[\SensitiveParameter] array $p): array
    {
        $keys=array_keys($p);sort($keys);
        if($keys!==['email','name']||!is_string($p['name'])||!is_string($p['email'])
            ||strlen($p['name'])<1||strlen($p['name'])>160||!preg_match('/\A[\p{L}\p{M} .\'-]+\z/uD',$p['name'])
            ||strlen($p['email'])>254||!filter_var($p['email'],FILTER_VALIDATE_EMAIL))throw new InvalidArgumentException('Invalid contact fields');
        return ['name'=>$p['name'],'email'=>$p['email']];
    }
    public static function file(string $name,string $type,#[\SensitiveParameter] string $base64): array
    {
        if(!preg_match('/\A[A-Za-z0-9_-]{1,64}\.txt\z/D',$name)||$type!=='text/plain'||strlen($base64)>10924)
            throw new InvalidArgumentException('Unsupported file');
        $bytes=base64_decode($base64,true);
        if($bytes===false||base64_encode($bytes)!==$base64||strlen($bytes)<1||strlen($bytes)>self::MAX_FILE
            ||!preg_match('//u',$bytes)||preg_match('/[\x00-\x08\x0b-\x0c\x0e-\x1f\x7f<>]/',$bytes)
            ||preg_match('/\A(?:%PDF-|PK\x03\x04|MZ|#!)/D',$bytes))throw new InvalidArgumentException('Unsafe file content');
        // Do not persist the client filename; bytes are never rendered or executed.
        return ['media_type'=>'text/plain','content_base64'=>$base64];
    }
}
