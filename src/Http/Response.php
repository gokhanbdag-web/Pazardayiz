<?php
declare(strict_types=1);
namespace Pazardayiz\Http;
final readonly class Response
{
    public function __construct(public int $status, public array $body, public array $headers = []) {}
    public function send(): void
    {
        $json = json_encode($this->body, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        http_response_code($this->status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        header('X-Content-Type-Options: nosniff');
        foreach ($this->headers as $name => $value) { header("$name: $value"); }
        echo $json;
    }
}
