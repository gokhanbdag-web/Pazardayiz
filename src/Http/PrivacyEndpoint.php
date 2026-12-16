<?php
declare(strict_types=1);
namespace Pazardayiz\Http;

use Pazardayiz\Privacy\{Vault,Forbidden,Missing,Held};

final class PrivacyEndpoint
{
    public const MAX_BODY=20000;
    public function __construct(private readonly Vault $vault,private readonly string $origin) {}
    public function handle(string $method,string $path,array $server,array $cookies,#[\SensitiveParameter] string $body): Response
    {
        if(($server['HTTPS']??'')!=='on')return new Response(403,['error'=>'https_required']);
        $raw=$server['HTTP_X_PZ_COMPANY']??'';
        if(!is_string($raw)||!preg_match('/\A[1-9][0-9]{0,17}\z/D',$raw))return new Response(400,['error'=>'invalid_scope']);
        if($method!=='POST')return new Response(405,['error'=>'method_not_allowed'],['Allow'=>'POST']);
        $action=substr($path,strlen('/api/v1/privacy/'));
        $fields=match($action){
            'contact'=>['seconds','fields'],
            'upload'=>['seconds','filename','media_type','content_base64'],
            'export'=>['record_id','recipient_key'],
            'hold'=>['record_id','held'],
            'erase','expire'=>['record_id'],
            default=>null
        };
        if($fields===null)return new Response(404,['error'=>'not_found']);
        if(!hash_equals($this->origin,(string)($server['HTTP_ORIGIN']??''))||!preg_match('~\Aapplication/json(?:\s*;.*)?\z~iD',(string)($server['CONTENT_TYPE']??'')))return new Response(403,['error'=>'origin_or_type']);
        if(strlen($body)>self::MAX_BODY)return new Response(413,['error'=>'too_large']);
        $token=(string)($cookies['__Host-pz-owner']??'');$csrf=(string)($server['HTTP_X_CSRF_TOKEN']??'');$company=(int)$raw;
        try{
            $data=json_decode($body,true,16,JSON_THROW_ON_ERROR);
            if(!is_array($data))throw new \InvalidArgumentException();
            $keys=array_keys($data);sort($keys);sort($fields);
            if($keys!==$fields)throw new \InvalidArgumentException();
            foreach($data as $key=>$value){
                $valid=match($key){'seconds'=>is_int($value),'fields'=>is_array($value),'held'=>is_bool($value),default=>is_string($value)};
                if(!$valid)throw new \InvalidArgumentException();
            }
            if($action==='contact')return new Response(201,['record_id'=>$this->vault->contact($token,$csrf,$company,$data['seconds'],$data['fields'])]);
            if($action==='upload')return new Response(201,['record_id'=>$this->vault->upload($token,$csrf,$company,$data['seconds'],$data['filename'],$data['media_type'],$data['content_base64'])]);
            if($action==='export')return new Response(200,['sealed_export'=>$this->vault->export($token,$csrf,$company,$data['record_id'],$data['recipient_key'])]);
            if($action==='hold')$this->vault->hold($token,$csrf,$company,$data['record_id'],$data['held']);
            else $this->vault->erase($token,$csrf,$company,$data['record_id'],$action==='expire');
            return new Response(200,['status'=>'ok']);
        }catch(\InvalidArgumentException|\JsonException){return new Response(400,['error'=>'invalid_request']);}
        catch(Forbidden){return new Response(403,['error'=>'forbidden']);}
        catch(Missing){return new Response(404,['error'=>'not_found']);}
        catch(Held){return new Response(409,['error'=>'retention_or_hold']);}
    }
}
