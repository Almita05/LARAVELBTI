<?php

/*
 * Catálogo del módulo Reportes. La página /reportes se arma con esta lista.
 * - permiso: submódulo de config/permisos.php que da acceso ('solo_admin' = solo Administración).
 * - ruta: nombre de la ruta de un reporte con pantalla propia.
 * - generico: true = se pinta con la pantalla común reportes.ver (datos de la API /reportes/datos/<clave>).
 * - filtros (genéricos): plantel, grupo, fechas, periodo, docente, terminados.
 * - Sin ruta ni generico se muestra "Próximamente".
 * - nota: aviso corto opcional (por ejemplo, qué plantel ya funciona).
 * Para agregar un reporte genérico: crearlo en la API (app/services/reportes_service.py) y añadirlo aquí con generico.
 */
return [
    'secciones' => [
        'alumnos' => [
            'titulo' => 'Alumnos',
            'reportes' => [
                'asistencia_alumnos' => [
                    'titulo' => 'Asistencia de alumnos',
                    'descripcion' => 'Asistencias, retardos, justificantes y faltas por grupo y por alumno.',
                    'permiso' => 'alumnos_reporte_asistencias',
                    'ruta' => 'reportes.asistencias',
                    'nota' => 'BGNE en revisión',
                ],
                'indisciplina' => [
                    'titulo' => 'Indisciplina',
                    'descripcion' => 'Reportes de conducta por alumno, grupo y periodo.',
                    'permiso' => 'alumnos_list',
                    'ruta' => 'reportes_indisciplina.index_view',
                ],
                'riesgo' => [
                    'titulo' => 'Alumnos en riesgo',
                    'descripcion' => 'Alumnos con baja asistencia o materias reprobadas.',
                    'permiso' => 'reportes_alumnos',
                    'generico' => true,
                    'filtros' => ['plantel', 'grupo'],
                ],
                'altas_bajas' => [
                    'titulo' => 'Altas y bajas',
                    'descripcion' => 'Altas, bajas, reingresos y egresos por periodo.',
                    'permiso' => 'reportes_alumnos',
                    'generico' => true,
                    'filtros' => ['plantel', 'fechas'],
                ],
            ],
        ],
        'grupos' => [
            'titulo' => 'Grupos',
            'reportes' => [
                'calificaciones_grupo' => [
                    'titulo' => 'Calificaciones por grupo',
                    'descripcion' => 'Calificaciones por parcial o final, promedios y reprobadas.',
                    'permiso' => 'reportes_grupos',
                    'generico' => true,
                    'filtros' => ['grupo', 'periodo'],
                ],
                'avance_captura' => [
                    'titulo' => 'Avance de captura',
                    'descripcion' => 'Qué materias ya tienen calificaciones capturadas y cuáles faltan.',
                    'permiso' => 'reportes_grupos',
                    'generico' => true,
                    'filtros' => ['plantel', 'periodo'],
                ],
                'matricula' => [
                    'titulo' => 'Matrícula por grupo',
                    'descripcion' => 'Alumnos activos, online, inactivos y certificados por grupo.',
                    'permiso' => 'reportes_grupos',
                    'generico' => true,
                    'filtros' => ['plantel', 'terminados'],
                ],
            ],
        ],
        'docentes' => [
            'titulo' => 'Docentes',
            'reportes' => [
                'asistencia_docente' => [
                    'titulo' => 'Asistencia docente',
                    'descripcion' => 'Entradas, salidas, retardos y faltas del checador.',
                    'permiso' => 'reportes_docentes',
                    'generico' => true,
                    'filtros' => ['fechas', 'docente'],
                ],
                'pase_lista_docente' => [
                    'titulo' => 'Pase de lista docente',
                    'descripcion' => 'Clases con pase de lista contra las programadas, por docente.',
                    'permiso' => 'reportes_docentes',
                    'generico' => true,
                    'filtros' => ['plantel', 'fechas'],
                ],
                'entrega_calificaciones' => [
                    'titulo' => 'Entrega de calificaciones',
                    'descripcion' => 'Materias completas, en proceso y vencidas por docente.',
                    'permiso' => 'reportes_docentes',
                    'generico' => true,
                    'filtros' => ['plantel', 'periodo'],
                ],
            ],
        ],
        'online' => [
            'titulo' => 'Alumnos online',
            'reportes' => [
                'adeudos_online' => [
                    'titulo' => 'Adeudos y pagos',
                    'descripcion' => 'Alumnos al corriente y con adeudo, unidades pagadas y próximo pago.',
                    'permiso' => 'reportes_online',
                    'generico' => true,
                    'filtros' => [],
                ],
                'avance_online' => [
                    'titulo' => 'Avance por bloque',
                    'descripcion' => 'En qué trimestre y bloque va cada alumno online.',
                    'permiso' => 'reportes_online',
                    'generico' => true,
                    'filtros' => [],
                ],
            ],
        ],
        'generales' => [
            'titulo' => 'Generales',
            'reportes' => [
                'metricas' => [
                    'titulo' => 'Métricas del plantel',
                    'descripcion' => 'Asistencia del plantel, grupos y alumnos en riesgo.',
                    'permiso' => 'solo_admin',
                    'ruta' => 'metricas',
                ],
            ],
        ],
    ],
];
