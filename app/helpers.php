<?php

if (!function_exists('has_perm')) {
    function has_perm($submodulo, $accion) {
        $rol = strtoupper(session('rol'));
        if ($rol === 'ADMIN') {
            return true;
        }
        if ($rol === 'DOCENTE') {
            return false;
        }
        // Tickets de soporte: cualquier cuenta (salvo docentes) puede verlos y levantarlos,
        // sin depender de la matriz de permisos. Estatus y prioridad siguen siendo solo de ADMIN.
        if ($submodulo === 'tickets' && in_array($accion, ['ver', 'crear'], true)) {
            return true;
        }
        $modulosValidos = session('modulos', []);
        if (is_string($modulosValidos)) {
            $modulosValidos = array_map('trim', explode(',', $modulosValidos));
        }
        
        // Compatibilidad: si el módulo completo está habilitado sin sufijo de acción
        if (in_array($submodulo, $modulosValidos)) {
            return true;
        }
        
        // Validación granular: submodulo:accion
        return in_array("{$submodulo}:{$accion}", $modulosValidos);
    }
}
