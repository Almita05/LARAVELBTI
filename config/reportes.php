<?php

/*
 * Catálogo del módulo Reportes. La página /reportes se arma con esta lista.
 * - permiso: submódulo de config/permisos.php que da acceso ('solo_admin' = solo Administración).
 * - ruta: nombre de la ruta del reporte cuando ya existe; null = aún no está (se muestra "Próximamente").
 * - nota: aviso corto opcional (por ejemplo, qué plantel ya funciona).
 * Para agregar un reporte: añadirlo aquí, crear su ruta y ponerla en 'ruta'.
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
                    'ruta' => null,
                ],
                'altas_bajas' => [
                    'titulo' => 'Altas y bajas',
                    'descripcion' => 'Inscripciones, bajas temporales y definitivas por periodo.',
                    'permiso' => 'reportes_alumnos',
                    'ruta' => null,
                ],
            ],
        ],
        'grupos' => [
            'titulo' => 'Grupos',
            'reportes' => [
                'calificaciones_grupo' => [
                    'titulo' => 'Calificaciones por grupo',
                    'descripcion' => 'Calificaciones por parcial o trimestre, promedios y reprobados.',
                    'permiso' => 'reportes_grupos',
                    'ruta' => null,
                ],
                'avance_captura' => [
                    'titulo' => 'Avance de captura',
                    'descripcion' => 'Qué materias ya tienen calificaciones capturadas y cuáles faltan.',
                    'permiso' => 'reportes_grupos',
                    'ruta' => null,
                ],
                'matricula' => [
                    'titulo' => 'Matrícula por grupo',
                    'descripcion' => 'Alumnos activos e inactivos por grupo, plantel y generación.',
                    'permiso' => 'reportes_grupos',
                    'ruta' => null,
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
                    'ruta' => null,
                ],
                'pase_lista_docente' => [
                    'titulo' => 'Pase de lista docente',
                    'descripcion' => 'Clases con pase de lista contra las programadas, por docente.',
                    'permiso' => 'reportes_docentes',
                    'ruta' => null,
                ],
                'entrega_calificaciones' => [
                    'titulo' => 'Entrega de calificaciones',
                    'descripcion' => 'Qué docentes entregaron a tiempo, tarde o tienen pendientes.',
                    'permiso' => 'reportes_docentes',
                    'ruta' => null,
                ],
            ],
        ],
        'online' => [
            'titulo' => 'Alumnos online',
            'reportes' => [
                'adeudos_online' => [
                    'titulo' => 'Adeudos y pagos',
                    'descripcion' => 'Alumnos al corriente y con adeudo, semanas pagadas por grupo.',
                    'permiso' => 'reportes_online',
                    'ruta' => null,
                ],
                'avance_online' => [
                    'titulo' => 'Avance por bloque',
                    'descripcion' => 'En qué trimestre y bloque va cada alumno online.',
                    'permiso' => 'reportes_online',
                    'ruta' => null,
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
