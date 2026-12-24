<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;

class GrupoController extends Controller
{
    public function index()
    {
        return view('grupos.index');
    }

    public function busqueda()
    {
        $url = config('services.api.base_url') . '/getNivelAcademico';
        $response = Http::get($url);

        if ($response->failed()) {
            $niveles = [];
        } else {
            // Convertir array asociativo a objetos stdClass para compatibilidad con la vista
            $niveles = array_map(function ($nivel) {
                return (object)$nivel;
            }, $response->json());
        }

        return view('grupos.busqueda', compact('niveles'));
    }

    public function capturaCalificaciones()
    {
        return view('grupos.captura_calificaciones');
    }

    // Estado de la captura de cada grupo (abierta, próxima, cerrada…) para la tabla de Captura de calificaciones
    public function estadoCapturaGrupos()
    {
        // El docente ve el estado según sus asignaturas (un grupo abierto puede estar bloqueado para él)
        $params = [];
        if (session('rol') === 'DOCENTE' && session()->has('id_docente')) {
            $params['id_docente'] = session('id_docente');
        }
        $response = Http::get(config('services.api.base_url') . '/permisos-captura/estado-grupos', $params);
        if ($response->failed()) {
            return response()->json(['error' => 'No se pudo obtener el estado de la captura.'], 500);
        }
        return response()->json($response->json());
    }

    public function getCalificacionesGrupoMateria(Request $request, $id_grupo)
    {
        $rol = session('rol');
        // Un docente solo puede consultar con su propio ID (no el de otro docente vía ?id_docente=)
        $idDocente = $rol === 'DOCENTE'
            ? session('id_docente')
            : ($request->query('id_docente') ?: session('id_docente'));
        $idMateria = $request->id_materia;

        $url = config('services.api.base_url') . '/grupos/' . $id_grupo . '/calificaciones-materia';
        $params = [];
        if ($idMateria) {
            $params['id_materia'] = $idMateria;
        }
        if ($idDocente) {
            $params['id_docente'] = $idDocente;
        }
        if ($rol) {
            $params['rol'] = $rol;
        }

        $response = Http::get($url, $params);
        
        if ($response->failed()) {
            return response()->json($response->json(), $response->status());
        }

        return response()->json($response->json(), $response->status());
    }

        public function getAsistenciasSemestre(Request $request, $id_grupo)
    {
        $idNivel = $request->query('id_nivel_academico');
        $url = config('services.api.base_url') . '/grupos/' . $id_grupo . '/asistencias-semestre';
        $params = [];
        if ($idNivel) {
            $params['id_nivel_academico'] = $idNivel;
        }
        // BTI: asistencias por parcial (1, 2 o 3)
        $parcial = $request->query('parcial');
        if (in_array((string) $parcial, ['1', '2', '3'], true)) {
            $params['parcial'] = (int) $parcial;
        }

        $response = Http::get($url, $params);
        return response()->json($response->json(), $response->status());
    }

    public function saveAsistenciasSemestre(Request $request, $id_grupo)
    {
        // Los totales del periodo los ajusta solo Administración; el docente registra asistencias con el pase de lista
        if (session('rol') === 'DOCENTE') {
            return response()->json(['message' => 'El docente registra asistencias con el pase de lista del grupo.'], 403);
        }

        // Asistencias: enteros >= 0, nunca más que las clases impartidas
        $request->validate([
            'id_nivel_academico' => 'required|integer|between:1,12',
            'parcial' => 'nullable|integer|between:1,3',
            'asistencias' => 'required|array',
            'asistencias.*.idAlumno' => 'required|integer',
            'asistencias.*.total_asistencias' => 'nullable|integer|min:0|max:999',
            'asistencias.*.asistencias' => 'nullable|integer|min:0|max:999',
        ], [
            'asistencias.*.total_asistencias.integer' => 'Las clases impartidas deben ser un número entero.',
            'asistencias.*.total_asistencias.min' => 'Las clases impartidas no pueden ser negativas.',
            'asistencias.*.total_asistencias.max' => 'Las clases impartidas no pueden ser más de 999.',
            'asistencias.*.asistencias.integer' => 'Las asistencias deben ser un número entero.',
            'asistencias.*.asistencias.min' => 'Las asistencias no pueden ser negativas.',
            'asistencias.*.asistencias.max' => 'Las asistencias no pueden ser más de 999.',
        ]);

        $errores = [];
        foreach ($request->input('asistencias') as $i => $fila) {
            $tot = $fila['total_asistencias'] ?? null;
            $asist = $fila['asistencias'] ?? null;
            if ($asist !== null && $tot === null) {
                $errores["asistencias.$i.asistencias"] = 'Hay asistencias capturadas sin clases impartidas.';
            } elseif ($asist !== null && (int) $asist > (int) $tot) {
                $errores["asistencias.$i.asistencias"] = "Las asistencias ({$asist}) no pueden ser más que las clases impartidas ({$tot}).";
            }
        }
        if ($errores) {
            throw \Illuminate\Validation\ValidationException::withMessages($errores);
        }

        $payload = $request->all();
        $payload['user'] = session('nombre') ?: session('usuario') ?: 'SISTEMA';
        $url = config('services.api.base_url') . '/grupos/' . $id_grupo . '/asistencias-semestre';

        try {
            $response = Http::timeout(30)->withHeaders([
                'Accept' => 'application/json',
                'Content-Type' => 'application/json'
            ])->post($url, $payload);

            return response()->json($response->json(), $response->status());
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error de conexión con el servidor de asistencias: ' . $e->getMessage()
            ], 500);
        }
    }

    /** Lo que capturó el docente en un periodo (conceptos, puntajes y observaciones). Solo consulta. */
    public function getDetallePeriodo(Request $request, $id_grupo, $id_materia)
    {
        try {
            $response = Http::timeout(30)->get(
                config('services.api.base_url') . "/grupos/{$id_grupo}/calificaciones-materia/{$id_materia}/detalle-periodo",
                ['periodo' => (string) $request->query('periodo')]
            );
        } catch (\Exception $e) {
            return response()->json(['error' => 'No hay conexión con el servicio de calificaciones.'], 502);
        }
        if ($response->failed()) {
            return response()->json(
                ['error' => $response->json('error') ?: 'No se pudo consultar el detalle del periodo.'],
                $response->status()
            );
        }
        return response()->json($response->json());
    }

    public function saveCalificacionesGrupoMateria(Request $request, $id_grupo, $id_materia)
    {
        $payload = $request->all();
        $payload['id_docente'] = session('id_docente');
        $payload['rol'] = session('rol');
        $payload['user'] = session('nombre') ?: session('usuario') ?: 'SISTEMA';

        $url = config('services.api.base_url') . '/grupos/' . $id_grupo . '/calificaciones-materia/' . $id_materia;
        
        try {
            $response = Http::timeout(30)->withHeaders([
                'Accept' => 'application/json',
                'Content-Type' => 'application/json'
            ])->post($url, $payload);

            if ($response->failed()) {
                $errorData = $response->json();
                $errorMsg = is_array($errorData) ? ($errorData['error'] ?? $errorData['message'] ?? $response->body()) : $response->body();
                return response()->json([
                    'success' => false,
                    'message' => 'Error al guardar calificaciones.',
                    'error' => $errorMsg
                ], $response->status() ?: 500);
            }

            return response()->json($response->json(), $response->status());
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error de conexión con el servicio de base de datos.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Helper to validate if a docente has grade capturing permissions.
     */
    public function checkCapturaPermission($idGrupo, $idMateria)
    {
        $idDocente = session('id_docente');
        $rol = session('rol');

        $url = config('services.api.base_url') . '/grupos/' . $idGrupo . '/check-captura-permission/' . $idMateria;
        $response = Http::get($url, [
            'id_docente' => $idDocente,
            'rol' => $rol
        ]);

        if ($response->failed()) {
            return [
                'allowed' => false,
                'reason' => 'Error de comunicación con el servidor de autenticación.'
            ];
        }

        return $response->json();
    }

    public function lista(Request $request)
    {
        $url = config('services.api.base_url') . '/grupos';

        $params = [
            'page' => $request->page ?? 1,
            'limit' => $request->limit ?? 50,
            'search' => $request->search ?? ''
        ];

        if (session('rol') === 'DOCENTE' && session()->has('id_docente')) {
            $params['id_docente'] = session('id_docente');
        }

        if ($request->filled('id_centro_trabajo')) {
            $params['id_centro_trabajo'] = $request->id_centro_trabajo;
        }
        if ($request->filled('status_grupo')) {
            $params['status_grupo'] = $request->status_grupo;
        }
        if ($request->filled('modalidad_horario')) {
            $params['modalidadHorario'] = $request->modalidad_horario;
        }
        if ($request->filled('dia')) {
            $params['dia'] = $request->dia;
        }
        if ($request->filled('id_nivel_academico')) {
            $params['idNivelAcademico'] = $request->id_nivel_academico;
        }

        try {
            $response = Http::timeout(10)->get($url, $params);

            if ($response->failed()) {
                return response()->json([
                    'data' => [],
                    'total' => 0,
                    'page' => 1,
                    'total_pages' => 1
                ]);
            }

            return $response->json();
        } catch (\Throwable $e) {
            \Log::error("Error de conexión al obtener grupos desde {$url}: " . $e->getMessage());
            return response()->json([
                'data' => [],
                'total' => 0,
                'page' => 1,
                'total_pages' => 1,
                'error' => 'No se pudo conectar con el servidor API backend.'
            ], 500);
        }
    }


    public function modalAlta()
    {
        $base = config('services.api.base_url');

        // Centros
        $resCentros = Http::get($base . '/centroTrabajo');
        $centros = $resCentros->successful() ? $resCentros->json() : [];

        // Planes
        $resPlanes = Http::get($base . '/getPlanesEstudio');
        $planes = $resPlanes->successful() ? $resPlanes->json() : [];

        // Periodos
        $resPeriodos = Http::get($base . '/tipoPeriodo');
        $periodos = $resPeriodos->successful() ? $resPeriodos->json() : [];

        // Niveles Académicos
        $resNiveles = Http::get($base . '/getNivelAcademico');
        $niveles = $resNiveles->successful() ? $resNiveles->json() : [];

        return view('grupos.modalAlta', compact('centros', 'planes', 'periodos', 'niveles'));
    }

    public function store(Request $request)
    {
        $url = config('services.api.base_url') . '/createGrupos';
        
        $modalidad = strtoupper($request->modalidadHorario);
        $diasClase = [];
        if (str_contains($modalidad, 'SABADO') || str_contains($modalidad, 'SÁBADO')) {
            $diasClase = ['SABADO'];
        } elseif (str_contains($modalidad, 'DOMINGO')) {
            $diasClase = ['DOMINGO'];
        } else {
            $diasClase = ['LUNES-VIERNES'];
        }

        $response = Http::post($url, [
            'clave' => $request->clave,
            'fechaCreacion' => $request->fechaCreacion,
            'fechaInicio' => $request->fechaInicio,
            'fechaFin' => $request->fechaFin,
            'id_centroTrabajo' => $request->id_centroTrabajo,
            'id_planEstudios' => $request->id_planEstudios,
            'id_tipoPeriodo' => $request->id_tipoPeriodo,
            'modalidadHorario' => $request->modalidadHorario,
            'id_nivel_academico' => $request->id_nivel_academico,
            'statusGrupo' => $request->statusGrupo ?? 'ACTIVO',
            'diasClase' => $diasClase,
        ] + ($request->has('modalidad_estudio') ? ['modalidad_estudio' => $request->modalidad_estudio] : []));

        if ($response->failed()) {
            $errData = $response->json();
            $errMsg = $errData['error'] ?? 'Error al guardar el grupo en el servidor backend';
            return response()->json([
                'message' => $errMsg
            ], 500);
        }

        return response()->json([
            'message' => 'Guardado correctamente'
        ]);
    }

    public function show($id)
    {
        $url = config('services.api.base_url') . '/getGrupo/' . $id;

        $response = Http::get($url);

        if ($response->failed()) {
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener los detalles del grupo'
            ], 500);
        }

        return response()->json([
            'success' => true,
            'data' => $response->json()
        ]);
    }

    public function update(Request $request, $id)
    {
        $url = config('services.api.base_url') . '/updateGrupo/' . $id;
        
        $modalidad = strtoupper($request->modalidadHorario);
        $diasClase = [];
        if (str_contains($modalidad, 'SABADO') || str_contains($modalidad, 'SÁBADO')) {
            $diasClase = ['SABADO'];
        } elseif (str_contains($modalidad, 'DOMINGO')) {
            $diasClase = ['DOMINGO'];
        } else {
            $diasClase = ['LUNES-VIERNES'];
        }

        $response = Http::put($url, [
            'clave' => $request->clave,
            'fechaCreacion' => $request->fechaCreacion,
            'fechaInicio' => $request->fechaInicio,
            'fechaFin' => $request->fechaFin,
            'id_centroTrabajo' => $request->id_centroTrabajo,
            'id_planEstudios' => $request->id_planEstudios,
            'id_tipoPeriodo' => $request->id_tipoPeriodo,
            'modalidadHorario' => $request->modalidadHorario,
            'id_nivel_academico' => $request->id_nivel_academico,
            'statusGrupo' => $request->statusGrupo ?? 'ACTIVO',
            'diasClase' => $diasClase,
        ] + ($request->has('modalidad_estudio') ? ['modalidad_estudio' => $request->modalidad_estudio] : []));

        if ($response->failed()) {
            $errData = $response->json();
            $errMsg = $errData['error'] ?? 'Error al actualizar el grupo en el servidor backend';
            return response()->json([
                'success' => false,
                'message' => $errMsg
            ], 500);
        }

        return response()->json([
            'success' => true,
            'message' => 'Grupo actualizado correctamente'
        ]);
    }

    public function destroy($id)
    {
        $url = config('services.api.base_url') . '/deleteGrupo/' . $id;
        $response = Http::delete($url);

        if ($response->failed()) {
            $err = $response->json();
            return response()->json([
                'success' => false,
                'message' => $err['error'] ?? 'Error al eliminar el grupo en el servidor backend'
            ], 500);
        }

        return response()->json([
            'success' => true,
            'message' => 'Grupo eliminado correctamente'
        ]);
    }

    private function isPeriodOpen($enabled, $start, $end)
    {
        if (!$enabled) return false;
        
        $hoy = date('Y-m-d');
        if ($start && $hoy < $start) return false;
        if ($end && $hoy > $end) return false;
        
        return true;
    }
}
