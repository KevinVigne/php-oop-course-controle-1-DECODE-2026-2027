<?php

namespace App\Controllers;

use App\Lib\Http\Request;
use App\Lib\Http\Response;
use App\Lib\Controllers\AbstractController;

class HomeController extends AbstractController
{
    public function process(Request $request): Response
    {
        $response = new Response();
        $response->statusCode = 200;
        $response->headers['Content-Type'] = 'application/json';
        $response->content = json_encode(['status' => 'success']);

        return $response;
    }
}