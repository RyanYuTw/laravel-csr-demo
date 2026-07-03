<?php

namespace App\Http\Controllers;

use OpenApi\Attributes as OA;

#[OA\Info(
    version: '1.0.0',
    title: '政府無障礙電商暨智慧客服 API',
    description: '示範 Laravel Controller-Service-Repository 架構的 Demo 系統'
)]
#[OA\SecurityScheme(
    securityScheme: 'sanctum',
    type: 'http',
    scheme: 'bearer',
    bearerFormat: 'Sanctum Token'
)]
abstract class Controller
{
    //
}
