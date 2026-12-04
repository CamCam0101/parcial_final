<?php
namespace App\Controllers;

use App\Models\Ruta;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class RutasController
{
    private const REQUERIDOS = ['ciudad_origen', 'ciudad_destino', 'distancia', 'tiempo_estimado'];

    private function json(Response $response, $data, int $status = 200): Response
    {
        $response->getBody()->write(json_encode($data, JSON_UNESCAPED_UNICODE));
        return $response->withStatus($status)->withHeader('Content-Type', 'application/json');
    }

    private function leerJson(Request $request): ?array
    {
        $datos = json_decode((string) $request->getBody(), true);
        return is_array($datos) ? $datos : null;
    }

    private function validar(array $d, bool $creando): array
    {
        $errores = [];

        if ($creando) {
            foreach (self::REQUERIDOS as $campo) {
                if (!isset($d[$campo]) || trim((string) $d[$campo]) === '') {
                    $errores[] = "El campo $campo es obligatorio";
                }
            }
        }

        if (isset($d['distancia']) && (!is_numeric($d['distancia']) || $d['distancia'] <= 0)) {
            $errores[] = 'La distancia debe ser mayor a cero';
        }

        if (
            isset($d['ciudad_origen'], $d['ciudad_destino']) &&
            strcasecmp(trim($d['ciudad_origen']), trim($d['ciudad_destino'])) === 0
        ) {
            $errores[] = 'La ciudad de origen y destino no pueden ser iguales';
        }

        return $errores;
    }

    private function rutaDuplicada(string $origen, string $destino, ?int $id = null): bool
    {
        $consulta = Ruta::whereRaw('LOWER(ciudad_origen) = ?', [mb_strtolower(trim($origen))])
            ->whereRaw('LOWER(ciudad_destino) = ?', [mb_strtolower(trim($destino))]);

        if ($id !== null) {
            $consulta->where('id', '!=', $id);
        }

        return $consulta->exists();
    }

    // GET /rutas?origen=...&destino=...
    public function listar(Request $request, Response $response): Response
    {
        $params = $request->getQueryParams();
        $query = Ruta::query();

        if (!empty($params['ciudad'])) {
            $ciudad = '%' . trim($params['ciudad']) . '%';
            $query->where(function ($q) use ($ciudad) {
                $q->where('ciudad_origen', 'LIKE', $ciudad)
                ->orWhere('ciudad_destino', 'LIKE', $ciudad);
            });
        }

        $rutas = $query->orderBy('id', 'desc')->get();
        $response->getBody()->write($rutas->toJson(JSON_UNESCAPED_UNICODE));
        return $response->withHeader('Content-Type', 'application/json');
    }

    // GET /rutas/{id}
    public function obtener(Request $request, Response $response, array $args): Response
    {
        $ruta = Ruta::find((int) $args['id']);
        if (!$ruta) {
            return $this->json($response, ['error' => 'Ruta no encontrada'], 404);
        }
        return $this->json($response, $ruta);
    }

    // POST /rutas
    public function crear(Request $request, Response $response): Response
    {
        $datos = $this->leerJson($request);
        if ($datos === null) {
            return $this->json($response, ['error' => 'El cuerpo debe ser un JSON válido'], 400);
        }

        $errores = $this->validar($datos, true);
        if (count($errores) > 0) {
            return $this->json($response, ['errores' => $errores], 400);
        }

        $datos['ciudad_origen'] = trim($datos['ciudad_origen']);
        $datos['ciudad_destino'] = trim($datos['ciudad_destino']);

        if ($this->rutaDuplicada($datos['ciudad_origen'], $datos['ciudad_destino'])) {
            return $this->json($response, ['error' => 'Ya existe una ruta registrada con ese origen y destino'], 409);
        }

        $ruta = Ruta::create($datos);
        return $this->json($response, $ruta->fresh(), 201);
    }

    // PUT /rutas/{id}
    public function editar(Request $request, Response $response, array $args): Response
    {
        $ruta = Ruta::find((int) $args['id']);
        if (!$ruta) {
            return $this->json($response, ['error' => 'Ruta no encontrada'], 404);
        }

        $datos = $this->leerJson($request);
        if ($datos === null) {
            return $this->json($response, ['error' => 'El cuerpo debe ser un JSON válido'], 400);
        }

        $datos = array_intersect_key($datos, array_flip($ruta->getFillable()));

        $errores = $this->validar($datos, false);
        if (count($errores) > 0) {
            return $this->json($response, ['errores' => $errores], 400);
        }

        $origen = isset($datos['ciudad_origen']) ? trim($datos['ciudad_origen']) : $ruta->ciudad_origen;
        $destino = isset($datos['ciudad_destino']) ? trim($datos['ciudad_destino']) : $ruta->ciudad_destino;

        if (strcasecmp($origen, $destino) === 0) {
            return $this->json($response, ['error' => 'La ciudad de origen y destino no pueden ser iguales'], 400);
        }

        if ($this->rutaDuplicada($origen, $destino, $ruta->id)) {
            return $this->json($response, ['error' => 'Ya existe otra ruta con ese origen y destino'], 409);
        }

        if (isset($datos['ciudad_origen'])) {
            $datos['ciudad_origen'] = $origen;
        }
        if (isset($datos['ciudad_destino'])) {
            $datos['ciudad_destino'] = $destino;
        }

        $ruta->update($datos);
        return $this->json($response, $ruta->fresh());
    }
}