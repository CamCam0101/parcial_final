<?php
namespace App\Controllers;

use App\Models\Conductor;
use App\Models\ProgramacionViaje;
use App\Models\Ruta;
use App\Models\Vehiculo;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class ProgramacionesController
{
    private const ESTADOS = ['programado', 'en_transito', 'retrasado', 'finalizado', 'cancelado'];

    private const REQUERIDOS = [
        'conductor_id',
        'vehiculo_id',
        'ruta_id',
        'fecha_salida',
        'hora_salida',
        'fecha_estimada_llegada',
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

    private function fechaValida(string $fecha): bool
    {
        $obj = \DateTime::createFromFormat('Y-m-d', $fecha);
        return $obj && $obj->format('Y-m-d') === $fecha;
    }

    private function horaValida(string $hora): bool
    {
        return (bool) preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $hora);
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

        if (isset($d['fecha_salida']) && !$this->fechaValida((string) $d['fecha_salida'])) {
            $errores[] = 'La fecha_salida debe tener formato AAAA-MM-DD';
        }

        if (isset($d['fecha_estimada_llegada']) && !$this->fechaValida((string) $d['fecha_estimada_llegada'])) {
            $errores[] = 'La fecha_estimada_llegada debe tener formato AAAA-MM-DD';
        }

        if (
            isset($d['fecha_salida'], $d['fecha_estimada_llegada']) &&
            $this->fechaValida((string) $d['fecha_salida']) &&
            $this->fechaValida((string) $d['fecha_estimada_llegada']) &&
            $d['fecha_estimada_llegada'] < $d['fecha_salida']
        ) {
            $errores[] = 'La fecha estimada de llegada no puede ser anterior a la fecha de salida';
        }

        if (isset($d['hora_salida']) && !$this->horaValida((string) $d['hora_salida'])) {
            $errores[] = 'La hora_salida debe tener formato HH:MM o HH:MM:SS';
        }

        if (isset($d['estado']) && !in_array($d['estado'], self::ESTADOS, true)) {
            $errores[] = 'El estado debe ser: programado, en_transito, retrasado, finalizado o cancelado';
        }

        return $errores;
    }

    // GET /programaciones?estado=...&conductor_id=...&vehiculo_id=...&ruta_id=...
    public function listar(Request $request, Response $response): Response
    {
        $params = $request->getQueryParams();
        $query = ProgramacionViaje::with('ruta');

        if (!empty($params['conductor_id'])) {
            $query->where('conductor_id', (int)$params['conductor_id']);
        }
        if (!empty($params['vehiculo_id'])) {
            $query->where('vehiculo_id', (int)$params['vehiculo_id']);
        }
        if (!empty($params['estado'])) {
            $query->where('estado', trim($params['estado']));
        }
        if (!empty($params['fecha'])) {
            $query->where('fecha_salida', trim($params['fecha']));
        }

        $lista = $query->orderBy('id', 'desc')->get();
        $response->getBody()->write($lista->toJson(JSON_UNESCAPED_UNICODE));
        return $response->withHeader('Content-Type', 'application/json');
    }

    public function reprogramar(Request $request, Response $response, array $args): Response
    {
        $id = (int)$args['id'];
        $viaje = ProgramacionViaje::find($id);

        if (!$viaje) {
            return $this->json($response, ['error' => 'Programación no encontrada'], 404);
        }
        if (in_array($viaje->estado, ['finalizado', 'cancelado'])) {
            return $this->json($response, ['error' => 'No se puede reprogramar un viaje finalizado o cancelado'], 400);
        }

        $data = json_decode($request->getBody()->getContents(), true) ?? [];

        $nuevoConductorId = (int)($data['conductor_id'] ?? $viaje->conductor_id);
        $nuevoVehiculoId  = (int)($data['vehiculo_id'] ?? $viaje->vehiculo_id);
        $fechaSalida      = trim($data['fecha_salida'] ?? $viaje->fecha_salida);
        $horaSalida       = trim($data['hora_salida'] ?? $viaje->hora_salida);
        $fechaLlegada     = trim($data['fecha_estimada_llegada'] ?? $viaje->fecha_estimada_llegada);

        if ($fechaLlegada < $fechaSalida) {
            return $this->json($response, ['error' => 'La fecha estimada de llegada no puede ser anterior a la salida'], 400);
        }

        // Si cambia el conductor, validar que el nuevo esté disponible y liberar el anterior
        if ($nuevoConductorId !== (int)$viaje->conductor_id) {
            $condNuevo = Conductor::find($nuevoConductorId);
            if (!$condNuevo || $condNuevo->estado !== 'disponible') {
                return $this->json($response, ['error' => 'El nuevo conductor no existe o no está disponible'], 400);
            }
            Conductor::where('id', $viaje->conductor_id)->update(['estado' => 'disponible']);
            $condNuevo->estado = 'en_ruta';
            $condNuevo->save();
        }

        // Si cambia el vehículo, validar que el nuevo esté disponible y liberar el anterior
        if ($nuevoVehiculoId !== (int)$viaje->vehiculo_id) {
            $vehNuevo = Vehiculo::find($nuevoVehiculoId);
            if (!$vehNuevo || $vehNuevo->estado !== 'disponible') {
                return $this->json($response, ['error' => 'El nuevo vehículo no existe o no está disponible'], 400);
            }
            Vehiculo::where('id', $viaje->vehiculo_id)->update(['estado' => 'disponible']);
            $vehNuevo->estado = 'en_ruta';
            $vehNuevo->save();
        }

        $viaje->conductor_id           = $nuevoConductorId;
        $viaje->vehiculo_id            = $nuevoVehiculoId;
        $viaje->fecha_salida           = $fechaSalida;
        $viaje->hora_salida            = $horaSalida;
        $viaje->fecha_estimada_llegada = $fechaLlegada;
        if (array_key_exists('observaciones', $data)) {
            $viaje->observaciones = trim((string)$data['observaciones']);
        }
        $viaje->save();

        return $this->json($response, $viaje->load('ruta'), 200);
    }

    // GET /programaciones/{id}
    public function obtener(Request $request, Response $response, array $args): Response
    {
        $programacion = ProgramacionViaje::with('ruta')->find((int) $args['id']);
        if (!$programacion) {
            return $this->json($response, ['error' => 'Programación de viaje no encontrada'], 404);
        }
        return $this->json($response, $programacion);
    }

    // POST /programaciones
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

        $ruta = Ruta::find((int) $datos['ruta_id']);
        if (!$ruta) {
            return $this->json($response, ['error' => 'La ruta indicada no existe'], 404);
        }

        $conductor = Conductor::find((int) $datos['conductor_id']);
        if (!$conductor) {
            return $this->json($response, ['error' => 'El conductor indicado no existe'], 404);
        }
        if ($conductor->estado !== 'disponible') {
            return $this->json($response, ['error' => 'El conductor no está disponible (estado actual: ' . $conductor->estado . ')'], 409);
        }
        if ($conductor->fecha_vencimiento_licencia < date('Y-m-d')) {
            return $this->json($response, ['error' => 'El conductor tiene la licencia vencida'], 400);
        }

        $vehiculo = Vehiculo::find((int) $datos['vehiculo_id']);
        if (!$vehiculo) {
            return $this->json($response, ['error' => 'El vehículo indicado no existe'], 404);
        }
        if ($vehiculo->estado !== 'disponible') {
            return $this->json($response, ['error' => 'El vehículo no está disponible (estado actual: ' . $vehiculo->estado . ')'], 409);
        }

        $datos['estado'] = $datos['estado'] ?? 'programado';
        $programacion = ProgramacionViaje::create($datos);

        // Si el viaje queda activo (no finalizado ni cancelado), ocupar conductor y vehículo
        if (!in_array($programacion->estado, ['finalizado', 'cancelado'], true)) {
            $conductor->estado = 'en_ruta';
            $conductor->save();

            $vehiculo->estado = 'en_ruta';
            $vehiculo->save();
        }

        return $this->json($response, $programacion->fresh(['ruta']), 201);
    }

    // PUT /programaciones/{id}
    public function editar(Request $request, Response $response, array $args): Response
    {
        $id = (int)$args['id'];
        $viaje = ProgramacionViaje::find($id);

        if (!$viaje) {
            return $this->json($response, ['error' => 'Programación no encontrada'], 404);
        }
        if (in_array($viaje->estado, ['finalizado', 'cancelado'])) {
            return $this->json($response, ['error' => 'No se puede reprogramar un viaje finalizado o cancelado'], 400);
        }

        $data = json_decode($request->getBody()->getContents(), true) ?? [];

        $nuevoConductorId = (int)($data['conductor_id'] ?? $viaje->conductor_id);
        $nuevoVehiculoId  = (int)($data['vehiculo_id'] ?? $viaje->vehiculo_id);
        $fechaSalida      = trim($data['fecha_salida'] ?? $viaje->fecha_salida);
        $horaSalida       = trim($data['hora_salida'] ?? $viaje->hora_salida);
        $fechaLlegada     = trim($data['fecha_estimada_llegada'] ?? $viaje->fecha_estimada_llegada);

        if ($fechaLlegada < $fechaSalida) {
            return $this->json($response, ['error' => 'La fecha estimada de llegada no puede ser anterior a la salida'], 400);
        }

        // Si cambia el conductor, libera el anterior y ocupa el nuevo
        if ($nuevoConductorId !== (int)$viaje->conductor_id) {
            $condNuevo = Conductor::find($nuevoConductorId);
            if (!$condNuevo || $condNuevo->estado !== 'disponible') {
                return $this->json($response, ['error' => 'El nuevo conductor no existe o no está disponible'], 400);
            }
            Conductor::where('id', $viaje->conductor_id)->update(['estado' => 'disponible']);
            $condNuevo->estado = 'en_ruta';
            $condNuevo->save();
        }

        // Si cambia el vehículo, libera el anterior y ocupa el nuevo
        if ($nuevoVehiculoId !== (int)$viaje->vehiculo_id) {
            $vehNuevo = Vehiculo::find($nuevoVehiculoId);
            if (!$vehNuevo || $vehNuevo->estado !== 'disponible') {
                return $this->json($response, ['error' => 'El nuevo vehículo no existe o no está disponible'], 400);
            }
            Vehiculo::where('id', $viaje->vehiculo_id)->update(['estado' => 'disponible']);
            $vehNuevo->estado = 'en_ruta';
            $vehNuevo->save();
        }

        $viaje->conductor_id           = $nuevoConductorId;
        $viaje->vehiculo_id            = $nuevoVehiculoId;
        $viaje->fecha_salida           = $fechaSalida;
        $viaje->hora_salida            = $horaSalida;
        $viaje->fecha_estimada_llegada = $fechaLlegada;
        if (array_key_exists('observaciones', $data)) {
            $viaje->observaciones = trim((string)$data['observaciones']);
        }
        $viaje->save();

        return $this->json($response, $viaje->load('ruta'), 200);
    }
    // PATCH /programaciones/{id}/estado  { "estado": "en_transito" }
    public function cambiarEstado(Request $request, Response $response, array $args): Response
    {
        $programacion = ProgramacionViaje::find((int) $args['id']);
        if (!$programacion) {
            return $this->json($response, ['error' => 'Programación de viaje no encontrada'], 404);
        }

        $datos = $this->leerJson($request);
        if ($datos === null || !isset($datos['estado']) || !in_array($datos['estado'], self::ESTADOS, true)) {
            return $this->json($response, ['error' => 'El estado debe ser: programado, en_transito, retrasado, finalizado o cancelado'], 400);
        }

        $programacion->estado = $datos['estado'];
        $programacion->save();

        // Sincronizar disponibilidad de conductor y vehículo
        $nuevoEstadoRecurso = in_array($datos['estado'], ['finalizado', 'cancelado'], true)
            ? 'disponible'
            : 'en_ruta';

        $conductor = Conductor::find($programacion->conductor_id);
        if ($conductor) {
            $conductor->estado = $nuevoEstadoRecurso;
            $conductor->save();
        }

        $vehiculo = Vehiculo::find($programacion->vehiculo_id);
        if ($vehiculo) {
            $vehiculo->estado = $nuevoEstadoRecurso;
            $vehiculo->save();
        }

        return $this->json($response, $programacion->fresh(['ruta']));
    }
}