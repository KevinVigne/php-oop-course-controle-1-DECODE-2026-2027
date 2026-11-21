<?php

namespace App\Lib\Http;

class Response
{
    public int $statusCode;
    public string $content;
    public array $headers = [];
}
