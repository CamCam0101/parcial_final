<?php
use App\Middleware\AuthMiddleware;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

return function ($app) {
    $app->get('/ping', function (Request $request, Response $response) {
        $response->getBody()->write(json_encode([
            'servicio' => 'ms-rutas',
            'estado'   => 'ok'
        ]));
        return $response->withHeader('Content-Type', 'application/json');
    });

    $app->group('/rutas', function ($grupo) {
        $grupo->get('', 'App\Controllers\RutasController:listar');
        $grupo->get('/{id:[0-9]+}', 'App\Controllers\RutasController:obtener');
        $grupo->post('', 'App\Controllers\RutasController:crear');
        $grupo->put('/{id:[0-9]+}', 'App\Controllers\RutasController:editar');
    })->add(new AuthMiddleware());

    $app->group('/programaciones', function ($grupo) {
        $grupo->get('', 'App\Controllers\ProgramacionesController:listar');
        $grupo->get('/{id:[0-9]+}', 'App\Controllers\ProgramacionesController:obtener');
        $grupo->post('', 'App\Controllers\ProgramacionesController:crear');
        $grupo->put('/{id:[0-9]+}', 'App\Controllers\ProgramacionesController:editar');
        $grupo->patch('/{id:[0-9]+}/estado', 'App\Controllers\ProgramacionesController:cambiarEstado');
    })->add(new AuthMiddleware());
};