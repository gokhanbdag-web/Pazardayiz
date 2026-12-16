<?php
declare(strict_types=1);
/** Validate actual response values against every keyword used in the response schemas. */
function apiContractValue(mixed $value,array $schema,string $path):void
{
    $fail=static fn()=>throw new RuntimeException('AC13 OpenAPI mismatch: '.$path);
    foreach(array_keys($schema) as $keyword)if(!in_array($keyword,['type','required','properties','pattern','minimum','maximum','const'],true))$fail();
    if(isset($schema['type'])&&!match($schema['type']){'object'=>is_array($value)&&!array_is_list($value),'string'=>is_string($value),'integer'=>is_int($value),default=>false})$fail();
    if(array_key_exists('const',$schema)&&$value!==$schema['const'])$fail();
    if(isset($schema['pattern'])&&(!is_string($value)||preg_match('~'.$schema['pattern'].'~D',$value)!==1))$fail();
    if(isset($schema['minimum'])&&$value<$schema['minimum'])$fail();
    if(isset($schema['maximum'])&&$value>$schema['maximum'])$fail();
    foreach($schema['required']??[] as $field)if(!is_array($value)||!array_key_exists($field,$value))$fail();
    foreach($schema['properties']??[] as $field=>$child)if(array_key_exists($field,$value))apiContractValue($value[$field],$child,$path.'.'.$field);
}
function apiContractResponse(array $spec,string $method,string $path,int $status,array $headers,array $body):void
{
    $route=parse_url($path,PHP_URL_PATH);
    $response=$spec['paths'][$route][strtolower($method)]['responses'][(string)$status]??null;
    if(!$response)throw new RuntimeException('AC13 undocumented response '.$method.' '.$route.' '.$status);
    apiContractValue($body,$response['content']['application/json']['schema'],$route);
    $normalized=[];foreach($headers as $header){$parts=explode(':',$header,2);if(count($parts)===2)$normalized[strtolower($parts[0])]=trim($parts[1]);}
    foreach($response['headers']??[] as $name=>$header)apiContractValue($normalized[strtolower($name)]??null,$header['schema'],$route.' '.$name);
    echo "PASS AC13 OpenAPI response $method $route $status\n";
}
