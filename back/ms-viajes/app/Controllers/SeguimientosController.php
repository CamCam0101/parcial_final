<?php
namespace App\Controllers;

use App\Models\Conductor;
use App\Models\ProgramacionViaje;
use App\Models\SeguimientoViaje;
use App\Models\Vehiculo;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class SeguimientosController
{
    private const ESTADOS = ['programado', 'en_transito', 'retrasado', 'finalizado', 'cancelado'];

    private const REQUERIDOS = ['programacion_viaje_id', 'fecha', 'hora', 'estado'];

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

    private function fechaValida(string $fecha): bool
    {
        $obj = \DateTime::createFromFormat('Y-m-d', $fecha);
        return $obj && $obj->format('Y-m-d') === $fecha;
    }

    private function horaValida(string $hora): bool
    {
        return (bool) preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $hora);
    }

    private function validar(array $d): array
    {
        $errores = [];

        foreach (self::REQUERIDOS as $campo) {
            if (!isset($d[$campo]) || trim((string) $d[$campo]) === '') {
                $errores[] = "El campo $campo es obligatorio";
            }
        }

        if (isset($d['fecha']) && !$this->fechaValida((string) $d['fecha'])) {
            $errores[] = 'La fecha debe tener formato AAAA-MM-DD';
        }

        if (isset($d['hora']) && !$this->horaValida((string) $d['hora'])) {
            $errores[] = 'La hora debe tener formato HH:MM o HH:MM:SS';
        }

        if (isset($d['estado']) && !in_array($d['estado'], self::ESTADOS, true)) {
            $errores[] = 'El estado debe ser: programado, en_transito, retrasado, finalizado o cancelado';
        }

        return $errores;
    }

    // GET /seguimientos?programacion_viaje_id=...&estado=...
    public function listar(Request $request, Response $response): Response
    {
        $filtros = $request->getQueryParams();
        $consulta = SeguimientoViaje::query();

        if (!empty($filtros['programacion_viaje_id'])) {
            $consulta->where('programacion_viaje_id', (int) $filtros['programacion_viaje_id']);
        }
        if (!empty($filtros['estado'])) {
            $consulta->where('estado', $filtros['estado']);
        }

        return $this->json($response, $consulta->orderBy('fecha')->orderBy('hora')->get());
    }

    // GET /seguimientos/{id}
    public function obtener(Request $request, Response $response, array $args): Response
    {
        $seguimiento = SeguimientoViaje::find((int) $args['id']);
        if (!$seguimiento) {
            return $this->json($response, ['error' => 'Seguimiento no encontrado'], 404);
        }
        return $this->json($response, $seguimiento);
    }

    // GET /seguimientos/viaje/{programacionId}
    public function historialPorViaje(Request $request, Response $response, array $args): Response
    {
        $programacionId = (int) $args['programacionId'];
        $programacion = ProgramacionViaje::find($programacionId);
        if (!$programacion) {
            return $this->json($response, ['error' => 'Programación de viaje no encontrada'], 404);
        }

        $historial = SeguimientoViaje::where('programacion_viaje_id', $programacionId)
            ->orderBy('fecha')
            ->orderBy('hora')
            ->orderBy('id')
            ->get();

        return $this->json($response, [
            'programacion' => $programacion,
            'seguimientos' => $historial,
        ]);
    }

    // POST /seguimientos
    public function crear(Request $request, Response $response): Response
    {
        $datos = $this->leerJson($request);
        if ($datos === null) {
            return $this->json($response, ['error' => 'El cuerpo debe ser un JSON válido'], 400);
        }

        $errores = $this->validar($datos);
        if (count($errores) > 0) {
            return $this->json($response, ['errores' => $errores], 400);
        }

        $programacion = ProgramacionViaje::find((int) $datos['programacion_viaje_id']);
        if (!$programacion) {
            return $this->json($response, ['error' => 'La programación de viaje indicada no existe'], 404);
        }

        if (in_array($programacion->estado, ['finalizado', 'cancelado'], true)) {
            return $this->json($response, ['error' => 'No se pueden registrar novedades a un viaje ya ' . $programacion->estado], 409);
        }

        $seguimiento = SeguimientoViaje::create($datos);

        // Actualiza el estado actual de la programación
        $programacion->estado = $datos['estado'];
        $programacion->save();

        // Si el viaje termina o se cancela, libera conductor y vehículo
        if (in_array($datos['estado'], ['finalizado', 'cancelado'], true)) {
            $conductor = Conductor::find($programacion->conductor_id);
            if ($conductor) {
                $conductor->estado = 'disponible';
                $conductor->save();
            }

            $vehiculo = Vehiculo::find($programacion->vehiculo_id);
            if ($vehiculo) {
                $vehiculo->estado = 'disponible';
                $vehiculo->save();
            }
        }

        return $this->json($response, $seguimiento->fresh(), 201);
    }
}