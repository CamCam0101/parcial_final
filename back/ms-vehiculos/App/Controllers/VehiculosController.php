<?php
namespace App\Controllers;

use App\Models\Vehiculo;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class VehiculosController
{
    private const ESTADOS = ['disponible', 'en_ruta', 'mantenimiento', 'inactivo'];

    private const REQUERIDOS = ['placa', 'tipo_vehiculo', 'capacidad_carga', 'modelo', 'marca'];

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

    // Valida los campos que lleguen. Devuelve la lista de errores.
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

        if (isset($d['capacidad_carga']) && (!is_numeric($d['capacidad_carga']) || $d['capacidad_carga'] <= 0)) {
            $errores[] = 'La capacidad de carga debe ser mayor a cero';
        }

        if (isset($d['estado']) && !in_array($d['estado'], self::ESTADOS, true)) {
            $errores[] = 'El estado debe ser: disponible, en_ruta, mantenimiento o inactivo';
        }

        return $errores;
    }

    // Revisa que la placa no esté repetida (ignora al propio vehículo al editar)
    private function placaDuplicada(array $d, ?int $id = null): bool
    {
        if (!isset($d['placa'])) {
            return false;
        }
        $consulta = Vehiculo::where('placa', $d['placa']);
        if ($id !== null) {
            $consulta->where('id', '!=', $id);
        }
        return $consulta->exists();
    }

    // GET /vehiculos?placa=...&estado=...&tipo=...
        public function listar(Request $request, Response $response): Response
    {
        $params = $request->getQueryParams();
        $query = Vehiculo::query();

        if (!empty($params['placa'])) {
            $query->where('placa', 'LIKE', '%' . trim($params['placa']) . '%');
        }
        if (!empty($params['estado'])) {
            $query->where('estado', trim($params['estado']));
        }
        if (!empty($params['tipo'])) {
            $query->where('tipo_vehiculo', 'LIKE', '%' . trim($params['tipo']) . '%');
        }

        $vehiculos = $query->orderBy('id', 'desc')->get();
        $response->getBody()->write($vehiculos->toJson(JSON_UNESCAPED_UNICODE));
        return $response->withHeader('Content-Type', 'application/json');
    }

    // GET /vehiculos/{id}
    public function obtener(Request $request, Response $response, array $args): Response
    {
        $vehiculo = Vehiculo::find((int) $args['id']);
        if (!$vehiculo) {
            return $this->json($response, ['error' => 'Vehículo no encontrado'], 404);
        }
        return $this->json($response, $vehiculo);
    }

    // POST /vehiculos
    public function crear(Request $request, Response $response): Response
    {
        $datos = $this->leerJson($request);
        if ($datos === null) {
            return $this->json($response, ['error' => 'El cuerpo debe ser un JSON válido'], 400);
        }

        if (isset($datos['placa'])) {
            $datos['placa'] = strtoupper(trim($datos['placa']));
        }

        $errores = $this->validar($datos, true);
        if (count($errores) > 0) {
            return $this->json($response, ['errores' => $errores], 400);
        }

        if ($this->placaDuplicada($datos)) {
            return $this->json($response, ['error' => 'Ya existe un vehículo con esa placa'], 409);
        }

        $vehiculo = Vehiculo::create($datos);
        return $this->json($response, $vehiculo->fresh(), 201);
    }

    // PUT /vehiculos/{id}  (solo se modifican los campos enviados)
    public function editar(Request $request, Response $response, array $args): Response
    {
        $vehiculo = Vehiculo::find((int) $args['id']);
        if (!$vehiculo) {
            return $this->json($response, ['error' => 'Vehículo no encontrado'], 404);
        }

        $datos = $this->leerJson($request);
        if ($datos === null) {
            return $this->json($response, ['error' => 'El cuerpo debe ser un JSON válido'], 400);
        }

        $datos = array_intersect_key($datos, array_flip($vehiculo->getFillable()));
        if (isset($datos['placa'])) {
            $datos['placa'] = strtoupper(trim($datos['placa']));
        }

        $errores = $this->validar($datos, false);
        if (count($errores) > 0) {
            return $this->json($response, ['errores' => $errores], 400);
        }

        if ($this->placaDuplicada($datos, $vehiculo->id)) {
            return $this->json($response, ['error' => 'Ya existe un vehículo con esa placa'], 409);
        }

        $vehiculo->update($datos);
        return $this->json($response, $vehiculo->fresh());
    }

    // PATCH /vehiculos/{id}/estado  { "estado": "mantenimiento" }
    public function cambiarEstado(Request $request, Response $response, array $args): Response
    {
        $vehiculo = Vehiculo::find((int) $args['id']);
        if (!$vehiculo) {
            return $this->json($response, ['error' => 'Vehículo no encontrado'], 404);
        }

        $datos = $this->leerJson($request);
        if ($datos === null || !isset($datos['estado']) || !in_array($datos['estado'], self::ESTADOS, true)) {
            return $this->json($response, ['error' => 'El estado debe ser: disponible, en_ruta, mantenimiento o inactivo'], 400);
        }

        $vehiculo->estado = $datos['estado'];
        $vehiculo->save();
        return $this->json($response, $vehiculo);
    }
}