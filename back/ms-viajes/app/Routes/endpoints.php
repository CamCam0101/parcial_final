<?php
use App\Middleware\AuthMiddleware;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

return function ($app) {
    $app->get('/ping', function (Request $request, Response $response) {
        $response->getBody()->write(json_encode([
            'servicio' => 'ms-viajes',
            'estado'   => 'ok'
        ]));
        return $response->withHeader('Content-Type', 'application/json');
    });

    $app->group('/seguimientos', function ($grupo) {
        $grupo->get('', 'App\Controllers\SeguimientosController:listar');
        $grupo->get('/{id:[0-9]+}', 'App\Controllers\SeguimientosController:obtener');
        $grupo->get('/viaje/{programacionId:[0-9]+}', 'App\Controllers\SeguimientosController:historialPorViaje');
        $grupo->post('', 'App\Controllers\SeguimientosController:crear');
    })->add(new AuthMiddleware());
};