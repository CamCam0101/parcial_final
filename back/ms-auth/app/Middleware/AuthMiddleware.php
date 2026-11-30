<?php
namespace App\Middleware;

use App\Models\Usuario;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\RequestHandlerInterface as RequestHandler;
use Slim\Psr7\Response as SlimResponse;

class AuthMiddleware
{
    public function __invoke(Request $request, RequestHandler $handler): Response
    {
        // Cabecera esperada:  Authorization: Bearer <token>
        $cabecera = $request->getHeaderLine('Authorization');
        $token = trim(str_ireplace('Bearer', '', $cabecera));

        if ($token === '') {
            return $this->noAutorizado('Token no enviado');
        }

        $usuario = Usuario::where('token', $token)
            ->where('sesion_activa', 1)
            ->where('estado', 'activo')
            ->first();

        if ($usuario === null) {
            return $this->noAutorizado('Token inválido o sesión inactiva');
        }

        // el controlador recibe al usuario ya validado
        return $handler->handle($request->withAttribute('usuario', $usuario));
    }

    private function noAutorizado(string $mensaje): Response
    {
        $response = new SlimResponse();
        $response->getBody()->write(json_encode(['error' => $mensaje], JSON_UNESCAPED_UNICODE));
        return $response->withStatus(401)->withHeader('Content-Type', 'application/json');
    }
}