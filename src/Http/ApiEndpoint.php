<?php
declare(strict_types=1);
namespace Pazardayiz\Http;
use Pazardayiz\Api\DeviceAccess;

final class ApiEndpoint
{
    public function __construct(private readonly DeviceAccess $devices,private readonly string $origin) {}
    public function handle(string $method,string $path,array $server,array $cookies,string $body): Response
    {
        if(($server['HTTPS']??'')!=='on')return new Response(403,['error'=>'https_required']);
        $raw=$server['HTTP_X_PZ_COMPANY']??'';
        if(!is_string($raw)||!preg_match('/\A[1-9][0-9]{0,17}\z/D',$raw))return new Response(400,['error'=>'invalid_scope']);
        $company=(int)$raw;
        if($path==='/api/v1/device'){
            if($method!=='GET')return new Response(405,['error'=>'method_not_allowed'],['Allow'=>'GET']);
            $time=$server['HTTP_X_PZ_TIMESTAMP']??'';
            if(!is_string($time)||!preg_match('/\A[0-9]{1,12}\z/D',$time)||$body!=='')return new Response(400,['error'=>'invalid_request']);
            $r=$this->devices->read((string)($server['HTTP_X_PZ_DEVICE']??''),$company,(int)$time,(string)($server['HTTP_X_PZ_NONCE']??''),(string)($server['HTTP_X_PZ_SIGNATURE']??''));
            return new Response($r[0],$r[1],$r[2]??[]);
        }
        if(!in_array($path,['/api/v1/devices','/api/v1/devices/revoke'],true))return new Response(404,['error'=>'not_found']);
        if($method!=='POST')return new Response(405,['error'=>'method_not_allowed'],['Allow'=>'POST']);
        if(!hash_equals($this->origin,(string)($server['HTTP_ORIGIN']??''))||!preg_match('~\Aapplication/json(?:\s*;.*)?\z~iD',(string)($server['CONTENT_TYPE']??'')))return new Response(403,['error'=>'origin_or_type']);
        if(strlen($body)>8192)return new Response(413,['error'=>'too_large']);
        try{
            $data=json_decode($body,true,16,JSON_THROW_ON_ERROR);
            if(!is_array($data))return new Response(400,['error'=>'invalid_request']);
            $token=(string)($cookies['__Host-pz-owner']??'');$csrf=(string)($server['HTTP_X_CSRF_TOKEN']??'');
            if($path==='/api/v1/devices/revoke'){
                if(!is_string($data['device_id']??null))return new Response(400,['error'=>'invalid_request']);
                return $this->devices->revoke($token,$csrf,$company,$data['device_id'])?new Response(200,['status'=>'revoked']):new Response(404,['error'=>'not_found']);
            }
            foreach(['account_id','branch_id','warehouse_id','seconds'] as $k)if(!is_int($data[$k]??null))return new Response(400,['error'=>'invalid_request']);
            if(!is_string($data['public_key']??null))return new Response(400,['error'=>'invalid_request']);
            $id=$this->devices->register($token,$csrf,$company,$data['account_id'],$data['branch_id'],$data['warehouse_id'],$data['public_key'],$data['seconds']);
            return new Response(201,['device_id'=>$id]);
        }catch(\InvalidArgumentException|\JsonException){return new Response(400,['error'=>'invalid_request']);}
        catch(\PDOException $e){if($e->getCode()==='23000')return new Response(409,['error'=>'conflict']);throw $e;}
        catch(\RuntimeException){return new Response(403,['error'=>'forbidden']);}
    }
}
