<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Registra y consulta el historial de cambios de un alumno.
 * Nunca interrumpe la operación principal: cualquier fallo se registra en el log y se ignora.
 */
class HistorialAlumnoService
{
    /** Campos vigilados → etiqueta legible. El grupo y la generación se comparan por su nombre. */
    private const CAMPOS_PERFIL = [
        'nombre' => 'Nombre',
        'apPaterno' => 'Apellido paterno',
        'apMaterno' => 'Apellido materno',
        'fechaNacimiento' => 'Fecha de nacimiento',
        'curp' => 'CURP',
        'numeroControl' => 'Matrícula',
        'nombreGeneracionTexto' => 'Generación',
        'tutor' => 'Tutor',
        'parentesco' => 'Parentesco',
        'telefonoTutor' => 'Teléfono del tutor',
        'celularAlumno' => 'Celular',
        'correoAlumno' => 'Correo',
        'calle' => 'Calle',
        'colonia' => 'Colonia',
        'localidad' => 'Localidad',
        'municipio' => 'Municipio',
        'escuelaProcedencia' => 'Escuela de procedencia',
        'observaciones' => 'Observaciones',
        'equivalencia' => 'Equivalencia',
        'certificado_incompleto' => 'Certificado incompleto',
        'trae_boleta' => 'Trae boleta',
        'estado_pago_equivalencia' => 'Pago de equivalencia',
        'folioCertificado' => 'Folio de certificado',
        'recogioCertificado' => 'Recogió certificado',
        'dia_pago' => 'Día de pago',
    ];

    private const DOCUMENTOS = [
        'ACTA_NACIMIENTO' => 'Acta de nacimiento',
        'CURP' => 'CURP',
        'CERTIFICADO_SECUNDARIA' => 'Certificado de secundaria',
        'INE_TUTOR' => 'INE del tutor',
        'EQUIVALENCIA' => 'Equivalencia',
        'CERTIFICADO_PARCIAL' => 'Certificado parcial',
        'CERTIFICADO_ORIGINAL' => 'Certificado original',
        'FOTOGRAFIAS' => 'Fotografías',
    ];

    /** Snapshot del alumno tal como lo devuelve la API (incluye nombres de grupo/generación). */
    public function snapshot($idAlumno): ?array
    {
        try {
            $res = Http::timeout(5)->get(config('services.api.base_url') . '/alumno/' . $idAlumno);
            return $res->successful() ? ($res->json()['data'] ?? null) : null;
        } catch (\Throwable $e) {
            Log::warning("Historial: no se pudo leer el alumno {$idAlumno}: " . $e->getMessage());
            return null;
        }
    }

    /** Compara dos snapshots y guarda un evento por cada tipo de cambio. */
    public function registrarDiferencias($idAlumno, ?array $antes, ?array $despues): void
    {
        if (!$antes || !$despues) return;

        $grupo = $this->cambio('Grupo', $antes['nombreGrupoTexto'] ?? null, $despues['nombreGrupoTexto'] ?? null, 'Sin grupo');
        if ($grupo) $this->registrar($idAlumno, 'GRUPO', 'Cambio de grupo', [$grupo]);

        // En pantalla, BAJA_DEFINITIVA se llama «BAJA»
        $texto = fn ($s) => str_replace(['BAJA_DEFINITIVA', 'BAJA_TEMPORAL'], ['BAJA', 'BAJA TEMPORAL'], (string) $s);
        $estatus = $this->cambio('Estatus', $texto($antes['statusAlumno'] ?? null), $texto($despues['statusAlumno'] ?? null));
        if ($estatus) $this->registrar($idAlumno, 'ESTATUS', 'Cambio de estatus', [$estatus]);

        $modalidad = $this->cambio('Modalidad', $antes['modalidad_estudio'] ?? null, $despues['modalidad_estudio'] ?? null);
        if ($modalidad) $this->registrar($idAlumno, 'MODALIDAD', 'Cambio de modalidad', [$modalidad]);

        $perfil = [];
        foreach (self::CAMPOS_PERFIL as $campo => $etiqueta) {
            $c = $this->cambio($etiqueta, $antes[$campo] ?? null, $despues[$campo] ?? null);
            if ($c) $perfil[] = $c;
        }
        if ($perfil) $this->registrar($idAlumno, 'PERFIL', 'Edición de perfil', $perfil);

        // Documentos entregados (null = la API no los pudo leer: no hay con qué comparar)
        if (is_array($antes['documentos'] ?? null) && is_array($despues['documentos'] ?? null)) {
            $docs = [];
            foreach (self::DOCUMENTOS as $tipo => $etiqueta) {
                $c = $this->cambio(
                    $etiqueta,
                    $this->textoDocumento($tipo, $antes['documentos'][$tipo] ?? []),
                    $this->textoDocumento($tipo, $despues['documentos'][$tipo] ?? []),
                    'No entregado'
                );
                if ($c) $docs[] = $c;
            }
            if ($docs) $this->registrar($idAlumno, 'PERFIL', 'Documentos entregados', $docs);
        }
    }

    public function registrar($idAlumno, string $tipo, string $titulo, array $cambios = []): void
    {
        try {
            $res = Http::timeout(5)->post(config('services.api.base_url') . "/alumnos/{$idAlumno}/historial", [
                'tipo'       => $tipo,
                'titulo'     => $titulo,
                'cambios'    => $cambios,
                'usuario'    => session('nombre') ?: (session('usuario') ?: null),
                'usuario_id' => session('usuario_id') ?: (session('usuario') ?: null),
            ]);
            if (!$res->successful()) {
                Log::error("Historial: la API rechazó '{$titulo}' del alumno {$idAlumno}: HTTP {$res->status()}");
            }
        } catch (\Throwable $e) {
            Log::error("Historial: no se pudo registrar '{$titulo}' del alumno {$idAlumno}: " . $e->getMessage());
        }
    }

    /** Eventos del alumno (vía API), más recientes primero. La API arma el alta con createAt/createBy si falta. */
    public function listar($idAlumno): array
    {
        $res = Http::timeout(8)->get(config('services.api.base_url') . '/alumnos/' . (int) $idAlumno . '/historial');
        $res->throw();
        return $res->json('data') ?? [];
    }

    private function textoDocumento(string $tipo, array $d): string
    {
        $n = (int) ($d['copias'] ?? 0);
        if ($tipo === 'FOTOGRAFIAS') return $n ? "{$n} " . ($n === 1 ? 'foto' : 'fotos') : '';

        return implode(' y ', array_filter([
            !empty($d['original']) ? 'Original' : '',
            $n ? "{$n} " . ($n === 1 ? 'copia' : 'copias') : '',
        ]));
    }

    private function cambio(string $campo, $antes, $despues, string $vacio = '—'): ?array
    {
        $a = $this->normalizar($antes);
        $d = $this->normalizar($despues);
        if ($a === $d) return null;
        return ['campo' => $campo, 'antes' => $a === '' ? $vacio : $a, 'despues' => $d === '' ? $vacio : $d];
    }

    private function normalizar($v): string
    {
        if ($v === null) return '';
        $v = trim((string) $v);
        return in_array(strtoupper($v), ['N/A', 'NONE', 'NULL'], true) ? '' : $v;
    }
}
