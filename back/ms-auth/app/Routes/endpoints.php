<?php
use App\Middleware\AuthMiddleware;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

return function ($app) {
    // Comprueba que el microservicio está activo
    $app->get('/ping', function (Request $request, Response $response) {
        $response->getBody()->write(json_encode([
            'servicio' => 'ms-auth',
            'estado'   => 'ok'
        ]));
        return $response->withHeader('Content-Type', 'application/json');
    });

    // Rutas públicas
    $app->post('/login', 'App\Controllers\AuthController:login');

    // Rutas protegidas: exigen token válido y sesión activa
    $app->group('', function ($grupo) {
        $grupo->post('/logout', 'App\Controllers\AuthController:logout');
        $grupo->get('/validar', 'App\Controllers\AuthController:validar');
    })->add(new AuthMiddleware());
};