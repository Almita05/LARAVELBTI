<?php

namespace App\Http\Controllers;

use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Certificado de la carrera de Informática (formato DGCFT de la SEP).
 * El nombre sale del expediente; matrícula, calificaciones, fechas y registro se capturan en el
 * módulo de impresión. Cada certificado generado se registra en el histórico (tabla tb_certificados_inf del backend);
 * aquí se guardan la lista de materias de cada curso y el folio asignado a cada alumno y curso.
 */
class CertificadoInformaticaController extends Controller
{
    public const MAX_ASIGNATURAS = 12;   // las que caben en el recuadro del formato

    private const NUMEROS = ['cero', 'uno', 'dos', 'tres', 'cuatro', 'cinco', 'seis', 'siete', 'ocho', 'nueve', 'diez',
        'once', 'doce', 'trece', 'catorce', 'quince', 'dieciséis', 'diecisiete', 'dieciocho', 'diecinueve', 'veinte'];

    private const ARCHIVO_MATERIAS = 'certificado_informatica_materias.json';   // en storage/app/private, fuera de git
    private const ARCHIVO_FOLIOS = 'certificado_informatica_folios.json';       // folios asignados; no se debe borrar

    /** Cursos con sus materias: las guardadas en pantalla o, si no hay, las de config/plantel.php. */
    public static function cursos(): array
    {
        $disco = Storage::disk('local');
        $guardadas = $disco->exists(self::ARCHIVO_MATERIAS)
            ? (json_decode((string) $disco->get(self::ARCHIVO_MATERIAS), true) ?: [])
            : [];

        $cursos = config('plantel.inf.cursos');
        foreach ($cursos as $clave => &$curso) {
            if (!empty($guardadas[$clave])) $curso['materias'] = $guardadas[$clave];
        }
        return $cursos;
    }

    /** Guarda la lista de materias de un curso para los siguientes certificados. */
    public function guardarMaterias(Request $request)
    {
        $v = Validator::make($request->all(), [
            'curso'      => ['required', Rule::in(array_keys(config('plantel.inf.cursos')))],
            'materias'   => 'required|array|min:1|max:' . self::MAX_ASIGNATURAS,
            'materias.*' => 'required|string|max:60',
        ], [
            'curso.*'             => 'Elige el curso.',
            'materias.required'   => 'Agrega al menos una materia.',
            'materias.max'        => 'En el formato caben ' . self::MAX_ASIGNATURAS . ' materias como máximo.',
            'materias.*.required' => 'Hay una materia sin nombre.',
            'materias.*.max'      => 'El nombre de una materia es muy largo (máximo 60 caracteres).',
        ]);
        if ($v->fails()) {
            return $this->error($request, $v->errors()->first(), 422);
        }

        $materias = collect($request->input('materias'))
            ->map(fn ($m) => mb_strtoupper(trim($m), 'UTF-8'))->values();
        if ($materias->unique()->count() !== $materias->count()) {
            return $this->error($request, 'Hay una materia repetida.', 422);
        }

        $listas = array_map(fn ($c) => $c['materias'], self::cursos());
        $listas[$request->input('curso')] = $materias->all();
        $ok = Storage::disk('local')->put(
            self::ARCHIVO_MATERIAS,
            json_encode($listas, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
            ['lock' => true]
        );
        return $ok
            ? response()->json(['success' => true, 'materias' => $materias])
            : $this->error($request, 'No se pudo guardar la lista de materias.', 500);
    }

    public function pdf(Request $request)
    {
        $v = Validator::make($request->all(), [
            'id_alumno'                  => 'required|integer',
            'curso'                      => ['required', Rule::in(array_keys(config('plantel.inf.cursos')))],
            'matricula'                  => 'nullable|string|max:30',
            'asignaturas'                => 'required|array|min:1|max:' . self::MAX_ASIGNATURAS,
            'asignaturas.*.nombre'       => 'required|string|max:60',
            // El certificado dice «cursó y aprobó»: solo calificaciones aprobatorias
            'asignaturas.*.calificacion' => 'nullable|integer|between:6,10',
            'total_asignaturas'          => 'nullable|integer|between:1,20',
            'fecha_inicio'               => 'nullable|date',
            'fecha_fin'                  => 'nullable|date|after_or_equal:fecha_inicio',
            'fecha_expedicion'           => 'nullable|date',
            'libro'                      => 'nullable|string|max:8',
            'generar'                    => 'nullable|boolean',
        ], [
            'curso.*'                       => 'Elige el curso.',
            'asignaturas.required'          => 'Agrega al menos una asignatura.',
            'asignaturas.max'               => 'En el formato caben ' . self::MAX_ASIGNATURAS . ' asignaturas como máximo.',
            'asignaturas.*.nombre.required' => 'Hay una asignatura sin nombre.',
            'asignaturas.*.nombre.max'      => 'El nombre de una asignatura es muy largo (máximo 60 caracteres).',
            'asignaturas.*.calificacion.*'  => 'Las calificaciones van de 6 a 10, sin decimales.',
            'total_asignaturas.*'           => 'El total de asignaturas del plan debe ir de 1 a 20.',
            'fecha_fin.after_or_equal'      => 'La conclusión de los estudios no puede ser anterior al inicio.',
            'libro.max'                     => 'El número de libro es muy largo.',
        ]);
        if ($v->fails()) {
            return $this->error($request, $v->errors()->first(), 422);
        }

        $asignaturas = collect($request->input('asignaturas'))->values();
        $total = (int) ($request->input('total_asignaturas') ?: $asignaturas->count());
        if ($total < $asignaturas->count()) {
            return $this->error($request, 'El total del plan no puede ser menor que las asignaturas del certificado.', 422);
        }

        $nombre = $this->nombreAlumno($request->input('id_alumno'));
        if (!$nombre) {
            return $this->error($request, 'No se pudo obtener la información del alumno.', 404);
        }

        $fecha = fn ($campo) => $request->filled($campo) ? Carbon::parse($request->input($campo))->locale('es') : null;
        $inicio = $fecha('fecha_inicio');
        $fin = $fecha('fecha_fin');
        $expedicion = $fecha('fecha_expedicion');
        $matricula = trim((string) $request->input('matricula'));
        $califs = $asignaturas->pluck('calificacion')->filter(fn ($c) => $c !== null && $c !== '');
        $completas = $califs->count() === $asignaturas->count();
        $borrador = !$completas || !$inicio || !$fin || !$expedicion || $matricula === '';

        // El folio se asigna al generar el certificado completo; la vista previa muestra el que le tocaría
        $generar = $request->boolean('generar');
        if ($generar && $borrador) {
            return $this->error($request, 'Faltan datos del certificado: no se asignó folio.', 422);
        }
        try {
            [$folio, $asignado] = $this->folio((int) $request->input('id_alumno'), $request->input('curso'), $generar);
        } catch (\Throwable $e) {
            report($e);
            return $this->error($request, 'No se pudo obtener el folio del certificado.', 500);
        }

        $datos = [
            'nombre'      => $nombre,
            'carrera'     => config('plantel.inf.cursos.' . $request->input('curso') . '.carrera'),
            'matricula'   => $matricula,
            'asignaturas' => $asignaturas->map(fn ($a) => [
                'nombre'       => mb_strtoupper(trim($a['nombre']), 'UTF-8'),
                'calificacion' => ($a['calificacion'] ?? '') === '' ? null : (int) $a['calificacion'],
            ])->all(),
            'promedio'    => $completas ? (int) round($califs->avg()) : null,
            'total'       => $total,
            'inicio'      => $inicio,
            'fin'         => $fin,
            'expedicion'  => $expedicion,
            'libro'       => trim((string) $request->input('libro')),
            'folio'       => $folio,
            // Con datos pendientes sale marcado para que no se use como definitivo
            'borrador'    => $borrador,
        ];

        // Cada emisión queda en el histórico; si no se puede registrar, no se entrega el certificado
        if ($generar) {
            $error = $this->registrar($request, $datos);
            if ($error) return $this->error($request, $error, 503);
        }

        return $this->renderPdf($datos)->withHeaders([
            'X-Folio'          => $folio,
            'X-Folio-Asignado' => $asignado ? '1' : '0',
        ]);
    }

    /** Histórico de certificados emitidos (búsqueda por folio, nombre o matrícula). */
    public function historial(Request $request)
    {
        try {
            $res = Http::timeout(10)->get(config('services.api.base_url') . '/certificados-inf', [
                'search' => mb_substr(trim((string) $request->query('search')), 0, 80),
                'limit'  => 15,
                'offset' => max(0, (int) $request->query('offset')),
            ]);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => 'No se pudo consultar el histórico.'], 503);
        }
        if (!$res->successful()) {
            return response()->json(['success' => false, 'message' => $res->json('message') ?: 'No se pudo consultar el histórico.'], $res->status() ?: 503);
        }
        $cursos = config('plantel.inf.cursos');
        $data = collect($res->json('data') ?: [])->map(fn ($c) => $c + ['cursoNombre' => $cursos[$c['curso']]['nombre'] ?? $c['curso']]);
        return response()->json(['success' => true, 'data' => $data, 'total' => (int) $res->json('total')]);
    }

    /** Vuelve a mostrar un certificado del histórico, con los datos con que se emitió. */
    public function pdfHistorial(Request $request, int $id)
    {
        try {
            $res = Http::timeout(10)->get(config('services.api.base_url') . '/certificados-inf/' . $id);
        } catch (\Throwable $e) {
            return $this->error($request, 'No se pudo consultar el histórico.', 503);
        }
        $c = $res->successful() ? $res->json('data') : null;
        if (!$c) {
            return $this->error($request, $res->json('message') ?: 'No se encontró el certificado.', $res->status() === 404 ? 404 : 503);
        }
        $fecha = fn ($f) => $f ? Carbon::parse($f)->locale('es') : null;
        return $this->renderPdf([
            'nombre'      => $c['nombreAlumno'],
            'carrera'     => $c['carrera'],
            'matricula'   => $c['matricula'],
            'asignaturas' => $c['asignaturas'],
            'promedio'    => $c['promedio'],
            'total'       => (int) $c['totalAsignaturas'],
            'inicio'      => $fecha($c['fechaInicio']),
            'fin'         => $fecha($c['fechaFin']),
            'expedicion'  => $fecha($c['fechaExpedicion']),
            'libro'       => (string) ($c['libro'] ?? ''),
            'folio'       => $c['folio'],
            'borrador'    => false,
        ]);
    }

    private function registrar(Request $request, array $d): ?string
    {
        try {
            $res = Http::timeout(10)->post(config('services.api.base_url') . '/certificados-inf', [
                'folio'             => $d['folio'],
                'id_alumno'         => (int) $request->input('id_alumno'),
                'curso'             => $request->input('curso'),
                'carrera'           => $d['carrera'],
                'nombre_alumno'     => $d['nombre'],
                'matricula'         => $d['matricula'],
                'asignaturas'       => $d['asignaturas'],
                'total_asignaturas' => $d['total'],
                'promedio'          => $d['promedio'],
                'fecha_inicio'      => $d['inicio']->toDateString(),
                'fecha_fin'         => $d['fin']->toDateString(),
                'fecha_expedicion'  => $d['expedicion']->toDateString(),
                'libro'             => $d['libro'],
                'emitido_por'       => session('nombre') ?: session('usuario'),
            ]);
        } catch (\Throwable $e) {
            report($e);
            return 'No se pudo registrar el certificado en el histórico; no se generó. Intenta de nuevo.';
        }
        return $res->successful() ? null
            : ($res->json('message') ?: 'No se pudo registrar el certificado en el histórico; no se generó.');
    }

    private function renderPdf(array $d)
    {
        $asignaturas = collect($d['asignaturas']);
        $pdf = Pdf::loadView('certificados.pdf_informatica', [
            'plantel'     => config('plantel.inf'),
            'nombre'      => $d['nombre'],
            'carrera'     => $d['carrera'],
            'matricula'   => $d['matricula'],
            'asignaturas' => $asignaturas->map(fn ($a) => [
                'nombre' => $a['nombre'],
                'calif'  => $a['calificacion'] ?? '',
                'letra'  => isset($a['calificacion']) ? ucfirst(self::NUMEROS[(int) $a['calificacion']]) : '',
            ]),
            'promedio'    => $d['promedio'] ?? '',
            'inicio'      => $d['inicio'],
            'fin'         => $d['fin'],
            'expedicion'  => $d['expedicion'],
            'amparadas'   => $this->cantidad($asignaturas->count()),
            'singular'    => $asignaturas->count() === 1,
            'total'       => $this->cantidad($d['total']),
            'libro'       => $d['libro'],
            'folio'       => $d['folio'],
            'borrador'    => $d['borrador'],
        ])->setPaper('letter', 'portrait');

        $archivo = 'certificado_informatica_' . preg_replace('/[^A-Za-z0-9_-]+/', '_', $d['folio'] ?: $d['matricula']) . '.pdf';
        return $pdf->stream($archivo);
    }

    /**
     * Folio del certificado: MMAA del mes en que se asigna + consecutivo de 3 dígitos que nunca se reinicia
     * (1226001, 1226002… 0127003). El mismo alumno y curso conserva su folio al reimprimir.
     * Con $asignar = false solo consulta: devuelve el folio ya asignado o el que le tocaría.
     * Devuelve [folio, ya_asignado].
     */
    private function folio(int $idAlumno, string $curso, bool $asignar): array
    {
        $ruta = Storage::disk('local')->path(self::ARCHIVO_FOLIOS);
        if (!is_dir(dirname($ruta))) mkdir(dirname($ruta), 0775, true);
        $h = fopen($ruta, 'c+');   // crea el archivo si no existe, sin vaciarlo nunca
        if (!$h) throw new \RuntimeException('No se pudo abrir el archivo de folios.');
        try {
            // Bloqueo exclusivo: dos certificados generados a la vez no reciben el mismo número
            flock($h, $asignar ? LOCK_EX : LOCK_SH);
            $contenido = stream_get_contents($h);
            $datos = trim($contenido) === '' ? ['ultimo' => 0, 'asignados' => []] : json_decode($contenido, true);
            if (!is_array($datos) || !isset($datos['ultimo'], $datos['asignados'])) {
                // Nunca se reinicia el contador por un archivo dañado: se repetirían folios
                throw new \RuntimeException('El archivo de folios está dañado.');
            }

            $clave = "{$idAlumno}|{$curso}";
            if (isset($datos['asignados'][$clave])) {
                return [$datos['asignados'][$clave]['folio'], true];
            }
            $folio = now()->format('my') . sprintf('%03d', $datos['ultimo'] + 1);
            if (!$asignar) return [$folio, false];

            $datos['ultimo']++;
            $datos['asignados'][$clave] = [
                'folio'   => $folio,
                'fecha'   => now()->toDateTimeString(),
                'usuario' => session('usuario'),
            ];
            ftruncate($h, 0);
            rewind($h);
            fwrite($h, json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
            fflush($h);
            return [$folio, true];
        } finally {
            flock($h, LOCK_UN);
            fclose($h);
        }
    }

    private function cantidad(int $n): string
    {
        return $n === 1 ? 'una' : (self::NUMEROS[$n] ?? (string) $n);
    }

    private function error(Request $request, string $mensaje, int $codigo)
    {
        return $request->expectsJson()
            ? response()->json(['success' => false, 'message' => $mensaje], $codigo)
            : response($mensaje, $codigo)->header('Content-Type', 'text/plain; charset=UTF-8');
    }

    /** Nombre oficial del expediente, apellidos primero. */
    private function nombreAlumno($id): ?string
    {
        try {
            $res = Http::timeout(8)->get(config('services.api.base_url') . '/alumno/' . (int) $id);
        } catch (\Throwable $e) {
            return null;
        }
        $al = $res->successful() ? $res->json('data') : null;
        if (!$al) return null;

        $nombre = ($al['apPaterno'] ?? '') . ' ' . ($al['apMaterno'] ?? '') . ' ' . ($al['nombre'] ?? '');
        return mb_strtoupper(trim(preg_replace('/\s+/u', ' ', $nombre)), 'UTF-8');
    }
}
