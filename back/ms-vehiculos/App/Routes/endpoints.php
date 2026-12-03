<?php
use App\Middleware\AuthMiddleware;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

return function ($app) {
    // Comprueba que el microservicio está activo
    $app->get('/ping', function (Request $request, Response $response) {
        $response->getBody()->write(json_encode([
            'servicio' => 'ms-vehiculos',
            'estado'   => 'ok'
        ]));
        return $response->withHeader('Content-Type', 'application/json');
    });

    // Todas las rutas de vehículos exigen token válido y sesión activa
    $app->group('/vehiculos', function ($grupo) {
        $grupo->get('', 'App\Controllers\VehiculosController:listar');
        $grupo->get('/{id:[0-9]+}', 'App\Controllers\VehiculosController:obtener');
        $grupo->post('', 'App\Controllers\VehiculosController:crear');
        $grupo->put('/{id:[0-9]+}', 'App\Controllers\VehiculosController:editar');
        $grupo->patch('/{id:[0-9]+}/estado', 'App\Controllers\VehiculosController:cambiarEstado');
    })->add(new AuthMiddleware());
};