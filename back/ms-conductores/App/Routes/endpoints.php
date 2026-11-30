<?php
use App\Middleware\AuthMiddleware;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

return function ($app) {
    // Comprueba que el microservicio está activo
    $app->get('/ping', function (Request $request, Response $response) {
        $response->getBody()->write(json_encode([
            'servicio' => 'ms-conductores',
            'estado'   => 'ok'
        ]));
        return $response->withHeader('Content-Type', 'application/json');
    });

    // Todas las rutas de conductores exigen token válido y sesión activa
    $app->group('/conductores', function ($grupo) {
        $grupo->get('', 'App\Controllers\ConductoresController:listar');
        $grupo->get('/{id:[0-9]+}', 'App\Controllers\ConductoresController:obtener');
        $grupo->post('', 'App\Controllers\ConductoresController:crear');
        $grupo->put('/{id:[0-9]+}', 'App\Controllers\ConductoresController:editar');
        $grupo->patch('/{id:[0-9]+}/estado', 'App\Controllers\ConductoresController:cambiarEstado');
    })->add(new AuthMiddleware());
};