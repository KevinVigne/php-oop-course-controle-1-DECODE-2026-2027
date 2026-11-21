<?php

namespace App\Lib\Http;

class Request
{
    private readonly string $uri;
    private readonly string $method;
    private readonly array $headers;
    private readonly array $body;

    public function __construct()
    {
        $this->uri = $_SERVER['REQUEST_URI'];
        $this->method = $_SERVER['REQUEST_METHOD'];
        $this->headers = getallheaders();

        $rawBody = file_get_contents('php://input');
        $decodedBody = [];

        if (is_string($rawBody) && trim($rawBody) !== '') {
            $decodedBody = json_decode($rawBody, true);

            if (is_array($decodedBody) === false) {
                throw new \UnexpectedValueException(
                    'Invalid JSON body: ' . json_last_error_msg()
                );
            }
        }

        $this->body = $decodedBody;
    }

    public function getUri(): string
    {
        return $this->uri;
    }

    public function getMethod(): string
    {
        return $this->method;
    }

    public function getBody(): array
    {
        return $this->body;
    }

    public function getHeaders(): array
    {
        return $this->headers;
    }
}
