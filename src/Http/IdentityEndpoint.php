<?php
declare(strict_types=1);
namespace Pazardayiz\Http;

use PDO;
use Pazardayiz\Identity\{Realm,VerifiedSessionStore,Authorization};

final class IdentityEndpoint
{
    public function __construct(private readonly PDO $db,private readonly string $origin,#[\SensitiveParameter] private readonly string $key)
    {
        if(!preg_match('~\Ahttps://[a-zA-Z0-9.-]+(?::[0-9]+)?\z~D',$origin))throw new \InvalidArgumentException('HTTPS origin required');
    }
    public function handle(string $method,string $path,array $server,array $cookies,string $body): Response
    {
        if(!preg_match('~\A/auth/(admin|customer|owner|personnel)/(login|session|logout|permission)\z~D',$path,$m))return new Response(404,['error'=>'not_found']);
        if(($server['HTTPS']??'')!=='on')return new Response(403,['error'=>'https_required']);
        $realm=Realm::from($m[1]);$action=$m[2];$expected=$action==='session'?'GET':'POST';
        if($method!==$expected)return new Response(405,['error'=>'method_not_allowed'],['Allow'=>$expected]);
        if($method==='POST' && (!hash_equals($this->origin,$server['HTTP_ORIGIN']??'') || !preg_match('~\Aapplication/json(?:\s*;.*)?\z~iD',$server['CONTENT_TYPE']??'')))return new Response(403,['error'=>'origin_or_type']);
        if(strlen($body)>8192)return new Response(413,['error'=>'too_large']);
        try{
            $data=$method==='POST'?json_decode($body,true,16,JSON_THROW_ON_ERROR):[];
            if(!is_array($data))return new Response(400,['error'=>'invalid_request']);
            $company=null;
            if($realm->scoped()){
                $raw=$server['HTTP_X_PZ_COMPANY']??'';
                if(!is_string($raw)||!preg_match('/\A[1-9][0-9]{0,17}\z/D',$raw))return new Response(400,['error'=>'invalid_scope']);
                $company=(int)$raw;
            }elseif(isset($server['HTTP_X_PZ_COMPANY']))return new Response(400,['error'=>'invalid_scope']);
            $store=new VerifiedSessionStore($this->db,$realm,$this->key);
            $name='__Host-pz-'.$realm->value;
            $cookie=static fn(string $value,int $age):string=>$name.'='.$value.'; Path=/; Max-Age='.$age.'; Secure; HttpOnly; SameSite=Strict';
            if($action==='login'){
                foreach(['email','password','code'] as $field)if(!isset($data[$field])||!is_string($data[$field]))return new Response(400,['error'=>'invalid_request']);
                $session=$store->login($data['email'],$data['password'],$data['code'],$company);
                if($session===null)return new Response(401,['error'=>'invalid_credentials']);
                return new Response(200,['csrf'=>$session['csrf']],['Set-Cookie'=>$cookie($session['token'],3600)]);
            }
            $token=$cookies[$name]??'';
            if(!is_string($token))return new Response(401,['error'=>'unauthorized']);
            if($action==='session'){
                $id=$store->resolve($token,$company);
                return $id===null?new Response(401,['error'=>'unauthorized']):new Response(200,['account_id'=>$id]);
            }
            $csrf=$server['HTTP_X_CSRF_TOKEN']??'';
            if(!is_string($csrf)||$csrf===''||$store->resolve($token,$company,$csrf)===null)return new Response(403,['error'=>'forbidden']);
            if($action==='logout'){
                if(!$store->logout($token,$company,$csrf))return new Response(403,['error'=>'forbidden']);
                return new Response(200,['status'=>'ok'],['Set-Cookie'=>$cookie('',0)]);
            }
            if($realm!==Realm::Personnel || !is_int($data['branch']??null)||!is_int($data['warehouse']??null)||!is_string($data['permission']??null))return new Response(403,['error'=>'forbidden']);
            return (new Authorization($this->db))->permitsPersonnel($token,$company,$data['branch'],$data['warehouse'],$data['permission'])?new Response(200,['allowed'=>true]):new Response(403,['error'=>'forbidden']);
        }catch(\InvalidArgumentException|\JsonException){return new Response(400,['error'=>'invalid_request']);}
    }
}
