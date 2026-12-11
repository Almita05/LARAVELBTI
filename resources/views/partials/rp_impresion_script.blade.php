<!-- ESTILO COMPARTIDO DE DOCUMENTOS IMPRESOS (mismo lenguaje visual que la lista de asistencia PDF) -->
<script>
    window.RP = (function () {
        const css = `
            .rp, .rp * { box-sizing: border-box; -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
            .rp { font-family: Helvetica, Arial, sans-serif; color: #1f2a2c; font-size: 8pt; line-height: 1.3; text-align: left; }
            .rp table { border-collapse: collapse; }

            /* Encabezado */
            .rp-head { width: 100%; display: flex; align-items: center; gap: 4mm; }
            .rp-logo { width: 16mm; height: 16mm; object-fit: contain; flex-shrink: 0; }
            .rp-head-main { flex: 1; min-width: 0; }
            .rp-inst { font-size: 12.5pt; font-weight: bold; letter-spacing: .5px; text-transform: uppercase; color: #12393f; margin: 0; line-height: 1.15; }
            .rp-title { font-size: 9pt; font-weight: bold; letter-spacing: 2px; text-transform: uppercase; color: #26687B; margin-top: 1.2mm; }
            .rp-sub { font-size: 6.8pt; color: #5b6b6e; margin-top: .8mm; }
            .rp-head-side { text-align: right; flex-shrink: 0; }
            .rp-tag { display: inline-block; background: #26687B; color: #fff; font-size: 6.8pt; font-weight: bold; letter-spacing: 1px; text-transform: uppercase; padding: 1.2mm 3mm; border-radius: 2px; white-space: nowrap; }
            .rp-tag-sub { margin-top: 1.2mm; font-size: 6.6pt; color: #5b6b6e; text-transform: uppercase; letter-spacing: .5px; }
            .rp-folio { font-size: 6.2pt; font-weight: bold; letter-spacing: 1.2px; color: #5b6b6e; text-transform: uppercase; }
            .rp-folio-val { font-size: 10pt; font-weight: bold; color: #9a2a1f; letter-spacing: .4px; }
            .rp-rule { height: .9mm; background: #26687B; margin-top: 2.2mm; }
            .rp-rule-thin { height: .3mm; background: #c9a24b; margin-top: .5mm; margin-bottom: 3mm; }

            /* Tarjetas de datos */
            .rp-meta { display: flex; gap: 2.5mm; margin-bottom: 3mm; }
            .rp-card { flex: 1; min-width: 0; border: .6pt solid #b9c9cc; border-left: 1.4mm solid #26687B; background: #f4f8f8; padding: 1.3mm 2.5mm 1.5mm; }
            .rp-label { display: block; font-size: 5.8pt; font-weight: bold; letter-spacing: 1.1px; text-transform: uppercase; color: #5b6b6e; }
            .rp-value { display: block; margin-top: .6mm; font-size: 8.4pt; font-weight: bold; text-transform: uppercase; color: #12393f; }
            .rp-value.lg { font-size: 10pt; }

            /* Títulos de sección */
            .rp-section { display: flex; align-items: center; gap: 2mm; font-size: 7pt; font-weight: bold; letter-spacing: 1.4px; text-transform: uppercase; color: #12393f; margin: 0 0 1.4mm; }
            .rp-section::before { content: ""; width: 1.2mm; height: 3.2mm; background: #c9a24b; display: inline-block; }

            /* Tablas */
            .rp-table { width: 100%; border: 1pt solid #26687B; }
            .rp-table th, .rp-table td { border: .5pt solid #a9bcc0; padding: 1.2mm 1.8mm; vertical-align: middle; }
            .rp-table thead th { background: #26687B; color: #fff; font-size: 6.6pt; font-weight: bold; letter-spacing: 1px; text-transform: uppercase; text-align: center; border-color: #26687B; line-height: 1.2; }
            .rp-table thead tr.sub th { background: #dceaec; color: #12393f; border-color: #a9bcc0; font-size: 6.3pt; }
            .rp-table thead th.l { text-align: left; }
            .rp-table tbody tr:nth-child(even) td { background: #f5f9f9; }
            .rp-table td.c { text-align: center; }
            .rp-table td.r { text-align: right; }
            .rp-table td.mat { text-transform: uppercase; font-size: 7.2pt; }
            .rp-table td.n { text-align: center; font-weight: bold; font-size: 8pt; }
            .rp-table td.fin { background: #fbf3df !important; }
            .rp-table tr.tot td { background: #dceaec !important; font-weight: bold; color: #12393f; border-top: 1pt solid #26687B; }
            .rp-table tr.tot td.lbl { text-align: right; font-size: 6.6pt; letter-spacing: 1.1px; text-transform: uppercase; }
            .rp-table tr.gran td { background: #26687B !important; color: #fff; font-weight: bold; border-color: #26687B; }
            .rp-table tr.gran td.lbl { text-align: right; font-size: 6.8pt; letter-spacing: 1.2px; text-transform: uppercase; }
            .rp-fail { color: #b42318 !important; font-weight: bold; }
            .rp-equiv { color: #8a6514 !important; font-weight: bold; font-size: 6.6pt; letter-spacing: .8px; }
            .rp-gran .rp-fail { color: #ffd2cc !important; }

            /* Paneles e indicadores */
            .rp-box { border: .6pt solid #b9c9cc; background: #fff; }
            .rp-box-h { background: #26687B; color: #fff; font-size: 6.5pt; font-weight: bold; letter-spacing: 1.1px; text-transform: uppercase; text-align: center; padding: 1.2mm 2mm; }
            .rp-box-b { padding: 2mm 2.5mm; }
            .rp-stat { text-align: center; }
            .rp-stat .v { font-size: 15pt; font-weight: bold; color: #12393f; line-height: 1.1; }
            .rp-stat .v.sm { font-size: 11pt; }
            .rp-stat .s { font-size: 6.4pt; font-weight: bold; color: #26687B; letter-spacing: .6px; text-transform: uppercase; margin-top: .6mm; }
            .rp-stat .h { font-size: 6pt; color: #7a8a8d; margin-top: .4mm; }
            .rp-chip { display: inline-block; background: #dceaec; color: #12393f; font-weight: bold; padding: .3mm 2mm; border-radius: 2px; font-size: 7pt; }
            .rp-chip.alert { background: #fbe3df; color: #9a2a1f; }

            .rp-note { font-size: 7pt; color: #4c5d60; text-align: justify; line-height: 1.45; }
            .rp-fill { border-bottom: .8pt solid #12393f; padding: 0 2mm; font-weight: bold; text-transform: uppercase; color: #12393f; }

            /* Firmas */
            .rp-firmas { display: flex; justify-content: space-between; align-items: flex-end; gap: 6mm; }
            .rp-firma { flex: 1; text-align: center; }
            .rp-firma .ln { border-top: .8pt solid #12393f; margin: 0 6% 1.2mm; padding-top: 0; }
            .rp-firma .nm { font-size: 7.2pt; font-weight: bold; text-transform: uppercase; color: #12393f; margin-bottom: .8mm; }
            .rp-firma .rl { font-size: 6.6pt; font-weight: bold; letter-spacing: .9px; text-transform: uppercase; color: #26687B; }
            .rp-firma .dt { font-size: 6.4pt; color: #5b6b6e; margin-top: .3mm; }
            .rp-sello { width: 26mm; height: 20mm; flex: 0 0 26mm; border: .8pt dashed #9fb3b7; border-radius: 2mm; display: flex; align-items: center; justify-content: center; font-size: 6.2pt; font-weight: bold; letter-spacing: 1.2px; color: #9fb3b7; text-transform: uppercase; }

            /* Pie */
            .rp-foot { margin-top: 4mm; border-top: .3mm solid #c9a24b; padding-top: 1.4mm; display: flex; justify-content: space-between; font-size: 6.4pt; color: #5b6b6e; letter-spacing: .6px; text-transform: uppercase; }
            .rp-foot b { color: #26687B; }
            .rp-cut { display: flex; align-items: center; gap: 3mm; margin: 4mm 0; font-size: 6.2pt; font-weight: bold; letter-spacing: 1.2px; color: #7a8a8d; text-transform: uppercase; }
            .rp-cut::before, .rp-cut::after { content: ""; flex: 1; border-top: .8pt dashed #9fb3b7; }
            .rp-page-break { page-break-before: always; break-before: page; height: 0; }
        `;

        const esc = (v) => String(v ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');

        /** Encabezado: { titulo, subtitulo?, lineas?: [], tag?, tagSub?, folio? } */
        function head(o) {
            const lineas = (o.lineas || []).filter(Boolean).map(l => `<div class="rp-sub">${l}</div>`).join('');
            let side = '';
            if (o.folio) {
                side = `<div class="rp-folio">Folio</div><div class="rp-folio-val">${o.folio}</div>${o.tagSub ? `<div class="rp-tag-sub">${o.tagSub}</div>` : ''}`;
            } else if (o.tag) {
                side = `<span class="rp-tag">${o.tag}</span>${o.tagSub ? `<div class="rp-tag-sub">${o.tagSub}</div>` : ''}`;
            }
            return `
                <div class="rp-head">
                    <img class="rp-logo" src="/img/logo.png" alt="Logo">
                    <div class="rp-head-main">
                        <div class="rp-inst">${o.institucion || 'Bachillerato Tecnológico Interamericano'}</div>
                        ${o.titulo ? `<div class="rp-title">${o.titulo}</div>` : ''}
                        ${lineas}
                    </div>
                    ${side ? `<div class="rp-head-side">${side}</div>` : ''}
                </div>
                <div class="rp-rule"></div><div class="rp-rule-thin"></div>`;
        }

        /** Tarjetas: [{ label, value, flex?, lg? }] */
        function meta(items) {
            return `<div class="rp-meta">${items.map(i => `
                <div class="rp-card" style="flex: ${i.flex || 1};">
                    <span class="rp-label">${i.label}</span>
                    <span class="rp-value${i.lg ? ' lg' : ''}">${i.value ?? '—'}</span>
                </div>`).join('')}</div>`;
        }

        /** Firmas: [{ nombre?, rol, detalle? } | 'sello'] */
        function firmas(items, alto = '12mm') {
            return `<div class="rp-firmas">${items.map(i => (typeof i === 'string' && i.startsWith('sello'))
                ? `<div class="rp-sello">${i.split(':')[1] || 'Sello'}</div>`
                : `<div class="rp-firma">
                        <div style="height: ${alto};"></div>
                        ${i.nombre ? `<div class="nm">${i.nombre}</div>` : ''}
                        <div class="ln"></div>
                        <div class="rl">${i.rol}</div>
                        ${i.detalle ? `<div class="dt">${i.detalle}</div>` : ''}
                   </div>`).join('')}</div>`;
        }

        function foot(izq, der) {
            if (!der) return `<div class="rp-foot" style="justify-content: center;"><b>${izq || ''}</b></div>`;
            return `<div class="rp-foot"><span>${izq || ''}</span><span>${der}</span></div>`;
        }

        /** Documento completo para window.open */
        function documento(titulo, cuerpo, opts = {}) {
            return `<!DOCTYPE html>
                <html lang="es">
                <head>
                    <meta charset="UTF-8">
                    <title>${titulo}</title>
                    <style>
                        @page { size: ${opts.size || 'letter portrait'}; margin: ${opts.margin || '10mm 11mm'}; }
                        html, body { margin: 0; padding: 0; background: #fff; }
                        ${css}
                    </style>
                </head>
                <body><div class="rp">${cuerpo}</div></body>
                </html>`;
        }

        return { css, esc, head, meta, firmas, foot, documento };
    })();
</script>
