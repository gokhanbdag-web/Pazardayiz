<?php
declare(strict_types=1);
namespace Pazardayiz\Http;
use Pazardayiz\Operations\Queue;

final class WebhookEndpoint
{
    public function __construct(private readonly Queue $queue){}
    public function handle(string $method,array $server,string $body):Response
    {
        if(($server['HTTPS']??'')!=='on')return new Response(403,['error'=>'https_required']);
        if($method!=='POST')return new Response(405,['error'=>'method_not_allowed'],['Allow'=>'POST']);
        if(strlen($body)>8192)return new Response(413,['error'=>'too_large']);
        if(!preg_match('~\Aapplication/json(?:\s*;\s*charset=utf-8)?\z~iD',(string)($server['CONTENT_TYPE']??'')))return new Response(400,['error'=>'invalid_type']);
        $company=(string)($server['HTTP_X_PZ_COMPANY']??'');$timestamp=(string)($server['HTTP_X_PZ_TIMESTAMP']??'');
        if(!preg_match('/\A[1-9][0-9]{0,17}\z/D',$company)||!preg_match('/\A[0-9]{1,12}\z/D',$timestamp))return new Response(400,['error'=>'invalid_scope']);
        [$status,$result]=$this->queue->receive((int)$company,(string)($server['HTTP_X_PZ_SOURCE']??''),(int)$timestamp,(string)($server['HTTP_X_PZ_SIGNATURE']??''),$body);
        return new Response($status,[($status<300?'status':'error')=>$result]);
    }
}
