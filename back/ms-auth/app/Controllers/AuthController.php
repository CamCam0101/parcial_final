<?php
namespace App\Controllers;

use App\Models\Usuario;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class AuthController
{
    private function json(Response $response, $data, int $status = 200): Response
    {
        $response->getBody()->write(json_encode($data, JSON_UNESCAPED_UNICODE));
        return $response->withStatus($status)->withHeader('Content-Type', 'application/json');
    }

    // POST /login  { "usuario": "...", "password": "..." }
    public function login(Request $request, Response $response): Response
    {
        $data = json_decode((string) $request->getBody(), true);

        if (!is_array($data) || empty($data['usuario']) || empty($data['password'])) {
            return $this->json($response, ['error' => 'Usuario y contraseña son obligatorios'], 400);
        }

        // el usuario puede escribir su nombre de usuario o su correo
        $usuario = Usuario::where('usuario', $data['usuario'])
            ->orWhere('correo', $data['usuario'])
            ->first();

        // las contraseñas del insumo están en texto plano; también se acepta bcrypt
        $correcta = $usuario !== null && (
            $usuario->contrasena === $data['password'] ||
            password_verify($data['password'], $usuario->contrasena)
        );

        if (!$correcta) {
            return $this->json($response, ['error' => 'Credenciales incorrectas'], 401);
        }

        if ($usuario->estado !== 'activo') {
            return $this->json($response, ['error' => 'El usuario está inactivo'], 403);
        }

        $usuario->token = bin2hex(random_bytes(32));
        $usuario->sesion_activa = 1;
        $usuario->save();

        return $this->json($response, [
            'mensaje' => 'Inicio de sesión exitoso',
            'token' => $usuario->token,
            'usuario' => $usuario
        ]);
    }

    // POST /logout  (requiere token, lo valida el middleware)
    public function logout(Request $request, Response $response): Response
    {
        $usuario = $request->getAttribute('usuario');

        $usuario->token = null;
        $usuario->sesion_activa = 0;
        $usuario->save();

        return $this->json($response, ['mensaje' => 'Sesión cerrada']);
    }

    // GET /validar  (requiere token, lo valida el middleware)
    public function validar(Request $request, Response $response): Response
    {
        return $this->json($response, [
            'valido' => true,
            'usuario' => $request->getAttribute('usuario')
        ]);
    }
}