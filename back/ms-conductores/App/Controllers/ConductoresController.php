<?php
namespace App\Controllers;

use App\Models\Conductor;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class ConductoresController
{
    private const ESTADOS = ['disponible', 'en_ruta', 'inactivo'];

    private const REQUERIDOS = [
        'nombres', 'apellidos', 'documento', 'telefono', 'correo',
        'numero_licencia', 'categoria_licencia', 'fecha_vencimiento_licencia'
    ];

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

    // Valida formato de los campos que lleguen. Devuelve la lista de errores.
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

        if (isset($d['correo']) && !filter_var($d['correo'], FILTER_VALIDATE_EMAIL)) {
            $errores[] = 'El correo no tiene un formato válido';
        }

        if (isset($d['fecha_vencimiento_licencia'])) {
            $fecha = $d['fecha_vencimiento_licencia'];
            $objeto = \DateTime::createFromFormat('Y-m-d', (string) $fecha);

            if (!$objeto || $objeto->format('Y-m-d') !== $fecha) {
                $errores[] = 'La fecha de vencimiento debe tener formato AAAA-MM-DD';
            } elseif ($fecha < date('Y-m-d')) {
                $errores[] = 'La licencia está vencida';
            }
        }

        if (isset($d['estado']) && !in_array($d['estado'], self::ESTADOS, true)) {
            $errores[] = 'El estado debe ser: disponible, en_ruta o inactivo';
        }

        return $errores;
    }

    // Revisa documento, licencia y correo repetidos (ignora al propio conductor al editar)
    private function duplicados(array $d, ?int $id = null): array
    {
        $errores = [];
        $campos = [
            'documento' => 'ese documento',
            'numero_licencia' => 'ese número de licencia',
            'correo' => 'ese correo',
        ];

        foreach ($campos as $columna => $texto) {
            if (!isset($d[$columna])) {
                continue;
            }
            $consulta = Conductor::where($columna, $d[$columna]);
            if ($id !== null) {
                $consulta->where('id', '!=', $id);
            }
            if ($consulta->exists()) {
                $errores[] = "Ya existe un conductor con $texto";
            }
        }

        return $errores;
    }

    // GET /conductores?documento=...&licencia=...&estado=...
    public function listar(Request $request, Response $response): Response
    {
        $params = $request->getQueryParams();
        $query = Conductor::query();

        if (!empty($params['documento'])) {
            $query->where('documento', 'LIKE', '%' . trim($params['documento']) . '%');
        }
        if (!empty($params['licencia'])) {
            $query->where('numero_licencia', 'LIKE', '%' . trim($params['licencia']) . '%');
        }
        if (!empty($params['estado'])) {
            $query->where('estado', trim($params['estado']));
        }

        $conductores = $query->orderBy('id', 'desc')->get();
        $response->getBody()->write($conductores->toJson(JSON_UNESCAPED_UNICODE));
        return $response->withHeader('Content-Type', 'application/json');
    }

    // GET /conductores/{id}
    public function obtener(Request $request, Response $response, array $args): Response
    {
        $conductor = Conductor::find((int) $args['id']);
        if (!$conductor) {
            return $this->json($response, ['error' => 'Conductor no encontrado'], 404);
        }
        return $this->json($response, $conductor);
    }

    // POST /conductores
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

        $errores = $this->duplicados($datos);
        if (count($errores) > 0) {
            return $this->json($response, ['errores' => $errores], 409);
        }

        $conductor = Conductor::create($datos);
        return $this->json($response, $conductor->fresh(), 201);
    }

    // PUT /conductores/{id}  (solo se modifican los campos enviados)
    public function editar(Request $request, Response $response, array $args): Response
    {
        $conductor = Conductor::find((int) $args['id']);
        if (!$conductor) {
            return $this->json($response, ['error' => 'Conductor no encontrado'], 404);
        }

        $datos = $this->leerJson($request);
        if ($datos === null) {
            return $this->json($response, ['error' => 'El cuerpo debe ser un JSON válido'], 400);
        }

        $datos = array_intersect_key($datos, array_flip($conductor->getFillable()));

        $errores = $this->validar($datos, false);
        if (count($errores) > 0) {
            return $this->json($response, ['errores' => $errores], 400);
        }

        $errores = $this->duplicados($datos, $conductor->id);
        if (count($errores) > 0) {
            return $this->json($response, ['errores' => $errores], 409);
        }

        $conductor->update($datos);
        return $this->json($response, $conductor->fresh());
    }

    // PATCH /conductores/{id}/estado  { "estado": "disponible" }
    public function cambiarEstado(Request $request, Response $response, array $args): Response
    {
        $conductor = Conductor::find((int) $args['id']);
        if (!$conductor) {
            return $this->json($response, ['error' => 'Conductor no encontrado'], 404);
        }

        $datos = $this->leerJson($request);
        if ($datos === null || !isset($datos['estado']) || !in_array($datos['estado'], self::ESTADOS, true)) {
            return $this->json($response, ['error' => 'El estado debe ser: disponible, en_ruta o inactivo'], 400);
        }

        // un conductor con la licencia vencida no puede quedar disponible ni en ruta
        if ($datos['estado'] !== 'inactivo' && $conductor->fecha_vencimiento_licencia < date('Y-m-d')) {
            return $this->json($response, ['error' => 'La licencia del conductor está vencida'], 400);
        }

        $conductor->estado = $datos['estado'];
        $conductor->save();
        return $this->json($response, $conductor);
    }
}