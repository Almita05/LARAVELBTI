<script>
    /**
     * Kárdex BTI: solo se muestran calificaciones de semestres terminados. La API marca cada periodo
     * con `terminado`; el semestre en curso (y los siguientes) se pintan sin calificación y no se guardan.
     * Regresa una copia: los datos originales siguen completos para la boleta, que sí usa el semestre en curso.
     */
    window.kardexSoloTerminados = function (data) {
        if (!data || !Array.isArray(data.periodos) || !data.periodos.some(p => p.terminado === false)) {
            return data;
        }
        let suma = 0;
        let n = 0;
        const periodos = data.periodos.map(p => {
            if (p.terminado !== false) {
                (p.materias || []).forEach(m => {
                    if (m.calificacion !== null && m.calificacion !== undefined) {
                        suma += Number(m.calificacion);
                        n++;
                    }
                });
                return p;
            }
            return Object.assign({}, p, {
                promedio: null,
                totalAcreditadas: 0,
                materias: (p.materias || []).map(m => m.es_equivalencia
                    ? m
                    : Object.assign({}, m, { calificacion: null, aprobada: false })),
            });
        });
        return Object.assign({}, data, {
            periodos,
            promedioGeneral: n > 0 ? Math.round((suma / n) * 10) / 10 : null,
        });
    };
</script>
