@extends('layouts.app')

@section('content')
<link rel="stylesheet" href="{{ asset('css/estilosAlumnosOnline.css') }}">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<style>
    .swal2-container { z-index: 99999 !important; }
    .online-main-card { overflow: visible !important; }
    .table-responsive-online { overflow: visible !important; min-height: 280px; }
    .dropdown-menu { z-index: 1060 !important; }

    /* Estado de pago: sin cajas de color. Solo el atraso va en rojo (el número de semanas dice qué tan grave es) */
    .sem { display: inline-flex; align-items: center; gap: 6px; font-size: 0.8125rem; font-weight: 600; white-space: nowrap; color: #475569; }
    .sem-AMARILLO, .sem-NARANJA, .sem-ROJO { color: #B91C1C; }
    .sem-AMARILLO::before, .sem-NARANJA::before, .sem-ROJO::before { content: ""; width: 7px; height: 7px; background: currentColor; }
    .sem-VERDE { color: #475569; font-weight: 500; }
    .sem-GRIS { color: #94A3B8; font-weight: 500; }

    .filtros-sem { display: flex; flex-wrap: wrap; gap: 6px; }
    .filtro-sem { border: 1px solid #E2E8F0; background: #FFFFFF; color: #334155; font-size: 0.78rem; font-weight: 600; padding: 6px 10px; cursor: pointer; }
    .filtro-sem b { margin-left: 4px; font-variant-numeric: tabular-nums; }
    .filtro-sem.activo { border-color: var(--color-brand-700); background: var(--color-brand-50); color: var(--color-brand-700); }
    .filtro-grupo { border: 1px solid #E2E8F0; background: #FFFFFF; color: #334155; font-size: 0.78rem; font-weight: 600; padding: 6px 28px 6px 10px; height: 32px; min-width: 170px; }
    .filtro-grupo.activo { border-color: var(--color-brand-700); background-color: var(--color-brand-50); color: var(--color-brand-700); }
    .filtro-grupo:focus-visible { outline: 2px solid var(--color-brand-700); outline-offset: 1px; }

    .celda-sub { display: block; font-size: 0.72rem; color: #64748B; margin-top: 2px; }
    /* Avance del trimestre, igual que en Grupos */
    .avance-trim { display: flex; align-items: center; justify-content: center; gap: 6px; }
    .avance-trim-track { width: 70px; height: 6px; background: #F1F5F9; }
    .avance-trim-bar { height: 100%; background: var(--color-brand-700); }
    .avance-trim-val { font-family: 'JetBrains Mono', monospace; font-size: 0.72rem; color: #64748B; min-width: 32px; text-align: left; }

    /* Bloques de datos */
    .datos-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); border: 1px solid #E2E8F0; background: #F8FAFC; }
    .datos-grid > div { padding: 8px 12px; border-left: 1px solid #E2E8F0; border-top: 1px solid #E2E8F0; margin: -1px 0 0 -1px; }
    .datos-grid span { display: block; font-size: 0.6875rem; font-weight: 600; text-transform: uppercase; color: #64748B; }
    .datos-grid b { font-size: 0.875rem; color: #0F172A; }

    .campo-label { font-size: 0.75rem; font-weight: 600; color: #334155; margin-bottom: 4px; display: block; }
    .campo { width: 100%; height: 38px; border: 1px solid #CBD5E1; border-radius: 0; padding: 0 10px; font-size: 0.875rem; color: #0F172A; background: #FFFFFF; }
    .campo:focus { outline: 2px solid var(--color-brand-700); outline-offset: -1px; border-color: var(--color-brand-700); }
    .ayuda { font-size: 0.72rem; color: #64748B; margin-top: 4px; }
    .aviso { border: 1px solid #FCD34D; background: #FFFBEB; color: #92400E; font-size: 0.8rem; padding: 8px 12px; }
    .aviso-error { border-color: #FECACA; background: #FEF2F2; color: #991B1B; }
    .aviso-info { border-color: var(--color-brand-200); border-left: 3px solid var(--color-brand-700); background: var(--color-brand-50); color: var(--color-brand-800); }

    .tabla-mini { width: 100%; border-collapse: collapse; font-size: 0.8rem; }
    .tabla-mini th { background: #F8FAFC; color: #475569; font-size: 0.6875rem; text-transform: uppercase; font-weight: 700; text-align: left; padding: 6px 8px; border-bottom: 1px solid #E2E8F0; }
    .tabla-mini td { padding: 6px 8px; border-bottom: 1px solid #F1F5F9; vertical-align: top; }
    .tabla-mini .num { text-align: center; font-variant-numeric: tabular-nums; }

    /* Mapa de 78 semanas */
    .mapa-trim { margin-bottom: 14px; }
    .mapa-trim-tit { font-size: 0.75rem; font-weight: 700; text-transform: uppercase; color: #334155; margin-bottom: 4px; }
    .mapa-bloque { display: grid; grid-template-columns: 200px 1fr; gap: 8px; align-items: center; padding: 4px 0; border-top: 1px solid #F1F5F9; }
    .mapa-bloque-nom { font-size: 0.72rem; color: #475569; line-height: 1.25; }
    .mapa-bloque-nom b { display: block; color: #0F172A; }
    .mapa-celdas { display: flex; flex-wrap: wrap; gap: 4px; }
    .celda-semana { width: 38px; height: 30px; display: flex; align-items: center; justify-content: center; font-size: 0.72rem; font-weight: 700; border: 1px solid; font-variant-numeric: tabular-nums; }
    .st-HABILITADA { background: var(--color-brand-700); border-color: var(--color-brand-700); color: #FFFFFF; }
    .st-EN_ESPERA { background: var(--color-brand-50); border-color: var(--color-brand-700); color: var(--color-brand-700); }
    .st-ADEUDO { background: #FEF2F2; border-color: #FCA5A5; color: #B91C1C; }
    .st-PENDIENTE { background: #FFFFFF; border-color: #CBD5E1; color: #64748B; }
    .st-NO_APLICA { background: #F1F5F9; border-color: #E2E8F0; color: #CBD5E1; }
    .celda-semana.hoy { outline: 2px solid #0F172A; outline-offset: 1px; }
    .celda-semana.err::after { content: "!"; margin-left: 1px; color: #FDE047; }
    .leyenda { display: flex; flex-wrap: wrap; gap: 12px; font-size: 0.72rem; color: #475569; margin-bottom: 12px; }
    .leyenda span { display: inline-flex; align-items: center; gap: 6px; }
    .leyenda i { width: 14px; height: 14px; border: 1px solid; display: inline-block; }

    .tabs-plano { display: flex; gap: 0; border-bottom: 1px solid #E2E8F0; margin-bottom: 12px; flex-wrap: wrap; }
    .tabs-plano button { border: none; background: none; padding: 8px 14px; font-size: 0.8125rem; font-weight: 600; color: #64748B; border-bottom: 2px solid transparent; margin-bottom: -1px; }
    .tabs-plano button.activo { color: var(--color-brand-700); border-bottom-color: var(--color-brand-700); }

    .bloque-conf { border: 1px solid #E2E8F0; margin-bottom: 10px; }
    .bloque-conf-head { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 8px 12px; background: #F8FAFC; border-bottom: 1px solid #E2E8F0; }
    .curso-conf { display: grid; grid-template-columns: 1fr 120px 200px; gap: 10px; align-items: center; padding: 8px 12px; border-top: 1px solid #F1F5F9; }
    .curso-estado { font-size: 0.78rem; font-weight: 600; display: inline-flex; align-items: flex-start; gap: 4px; line-height: 1.25; }
    .curso-estado.ok { color: #15803D; }
    .curso-estado.falta { color: #B91C1C; }
    .curso-estado.error { color: #B45309; }
    .curso-conf:first-of-type { border-top: none; }
    .btn-lite { height: 32px; padding: 0 10px; border: 1px solid #CBD5E1; background: #FFFFFF; color: #334155; font-size: 0.78rem; font-weight: 600; border-radius: 0; white-space: nowrap; }
    .btn-lite:hover { border-color: var(--color-brand-700); color: var(--color-brand-700); }
    .btn-prim { height: 36px; padding: 0 14px; border: none; background: var(--color-brand-700); color: #FFFFFF; font-size: 0.8125rem; font-weight: 600; border-radius: 0; display: inline-flex; align-items: center; gap: 6px; }
    .btn-prim:hover { background: var(--color-brand-800); }
    .btn-prim:disabled { opacity: .6; }
    .btn-sec { height: 36px; padding: 0 14px; border: 1px solid #E2E8F0; background: #FFFFFF; color: #475569; font-size: 0.8125rem; font-weight: 500; border-radius: 0; }

    /* Registrar pago */
    .pago-situacion { border: 1px solid #E2E8F0; background: #F8FAFC; }
    .pago-situacion-top { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; padding: 10px 14px; border-bottom: 1px solid #E2E8F0; }
    .pago-debe { font-size: 1.05rem; font-weight: 700; color: #0F172A; }
    .pago-fin { font-size: 0.75rem; color: #475569; }
    .pago-fila { display: grid; grid-template-columns: 150px 1fr; gap: 8px; padding: 7px 14px; font-size: 0.8125rem; border-top: 1px solid #F1F5F9; }
    .pago-fila:first-of-type { border-top: none; }
    .pago-fila > span { font-size: 0.6875rem; font-weight: 600; text-transform: uppercase; color: #64748B; padding-top: 2px; }
    .pago-fila b { color: #0F172A; }
    .stepper { display: flex; }
    .stepper button { width: 38px; height: 38px; border: 1px solid #CBD5E1; background: #FFFFFF; color: #334155; }
    .stepper button:hover { border-color: var(--color-brand-700); color: var(--color-brand-700); }
    .stepper input { text-align: center; border-left: none; border-right: none; -moz-appearance: textfield; }
    .stepper input::-webkit-outer-spin-button, .stepper input::-webkit-inner-spin-button { -webkit-appearance: none; margin: 0; }
    .atajos { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 6px; }
    .atajos button { border: 1px solid var(--color-brand-200); background: var(--color-brand-50); color: var(--color-brand-800); font-size: 0.72rem; font-weight: 600; padding: 3px 8px; }
    .mas-datos summary { font-size: 0.78rem; font-weight: 600; color: var(--color-brand-700); cursor: pointer; }
    .abre-lista { border: 1px solid #E2E8F0; }
    .abre-trim { font-size: 0.6875rem; font-weight: 700; text-transform: uppercase; color: #475569; background: #F8FAFC; padding: 5px 12px; border-top: 1px solid #E2E8F0; }
    .abre-trim:first-child { border-top: none; }
    .abre-item { display: grid; grid-template-columns: 120px 1fr auto; gap: 10px; align-items: center; padding: 7px 12px; border-top: 1px solid #F1F5F9; font-size: 0.8125rem; color: #0F172A; }
    .abre-cuando { font-weight: 700; display: inline-flex; align-items: center; gap: 5px; }
    .abre-cuando.hoy { color: #15803D; }
    .abre-cuando.despues { color: var(--color-brand-700); }
    .abre-unidad { font-size: 0.75rem; font-weight: 700; color: #334155; white-space: nowrap; font-variant-numeric: tabular-nums; }
    .pago-despues { margin-top: 8px; font-size: 0.8125rem; color: #334155; }
    /* Registrar pago: resumen, datos y barra de unidades */
    .pg-resumen { border: 1px solid #E2E8F0; background: #F8FAFC; margin-bottom: 18px; }
    .pg-resumen-top { display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; padding: 12px 14px; border-bottom: 1px solid #E2E8F0; }
    .pg-eyebrow { display: block; font-size: 0.6875rem; font-weight: 700; text-transform: uppercase; letter-spacing: .02em; color: var(--color-brand-700); margin-bottom: 2px; }
    .pg-cursos { font-size: 0.875rem; color: #0F172A; line-height: 1.35; }
    .pg-kpis { display: grid; grid-template-columns: repeat(4, 1fr); }
    .pg-adelanto { padding: 8px 14px; border-top: 1px solid #E2E8F0; background: var(--color-brand-50); color: #1E4E5C; font-size: 0.75rem; }
    .celda-sub.adelanto { color: var(--color-brand-700); font-weight: 600; }
    .pg-kpis > div { padding: 10px 14px; border-left: 1px solid #E2E8F0; }
    .pg-kpis > div:first-child { border-left: none; }
    .pg-kpis span { display: block; font-size: 0.6875rem; font-weight: 600; text-transform: uppercase; color: #64748B; }
    .pg-kpis b { font-size: 0.9375rem; color: #0F172A; font-variant-numeric: tabular-nums; }
    .pg-kpis small { display: block; font-size: 0.7rem; color: #64748B; }
    .pg-seccion { margin-bottom: 18px; }
    .pg-titulo { font-size: 0.75rem; font-weight: 700; text-transform: uppercase; letter-spacing: .02em; color: #334155; margin-bottom: 10px; padding-bottom: 6px; border-bottom: 1px solid #F1F5F9; }
    .pg-monto { position: relative; }
    .pg-monto > span { position: absolute; left: 11px; top: 50%; transform: translateY(-50%); color: #64748B; font-weight: 700; font-size: 0.875rem; pointer-events: none; }
    .pg-monto input { padding-left: 24px; }
    .pg-bloque + .pg-bloque { margin-top: 12px; }
    .pg-bloque-tit { font-size: 0.75rem; color: #475569; margin-bottom: 6px; }
    .pg-bloque-tit b { color: #0F172A; }
    .pg-track { display: grid; grid-template-columns: repeat(var(--n), minmax(0, 1fr)); gap: 6px; padding-top: 9px; }
    .pg-u { position: relative; border: 1px solid #E2E8F0; background: #FFFFFF; padding: 8px 4px 6px; text-align: center; min-height: 58px; }
    .pg-u b { display: block; font-size: 0.75rem; color: #64748B; }
    .pg-u small { display: block; font-size: 0.6875rem; color: #94A3B8; margin-top: 2px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .pg-u.pagada { background: #E2EEF0; border-color: var(--color-brand-200); }
    .pg-u.pagada b, .pg-u.pagada small { color: var(--color-brand-800); }
    .pg-u.nueva { background: var(--color-brand-700); border-color: var(--color-brand-700); }
    .pg-u.nueva b, .pg-u.nueva small { color: #FFFFFF; }
    .mig-op { display: grid; grid-template-columns: 18px 1fr auto; gap: 8px; align-items: center; padding: 8px 12px; border: 1px solid #E2E8F0; border-top: none; font-size: 0.8125rem; color: #0F172A; cursor: pointer; margin: 0; }
    .mig-op:first-child { border-top: 1px solid #E2E8F0; }
    .mig-op:has(input:checked) { background: var(--color-brand-50); border-color: var(--color-brand-200); }
    .mig-op small { font-size: 0.72rem; color: #64748B; white-space: nowrap; }
    .mig-tabla { width: 100%; border-collapse: collapse; font-size: 0.8rem; border: 1px solid #E2E8F0; }
    .mig-tabla th { background: #F8FAFC; color: #475569; font-size: 0.6875rem; text-transform: uppercase; font-weight: 700; text-align: left; padding: 6px 10px; border-bottom: 1px solid #E2E8F0; }
    .mig-tabla td { padding: 7px 10px; border-top: 1px solid #F1F5F9; vertical-align: middle; color: #0F172A; }
    .mig-tabla tr.bloque-ini td { border-top: 1px solid #E2E8F0; }
    .mig-tabla tr.ahora td { background: var(--color-brand-50); }
    .mig-tabla .mig-est { font-weight: 700; }
    .mig-est.hecha { color: #15803D; }
    .mig-est.ahora { color: var(--color-brand-700); }
    .mig-est.despues { color: #94A3B8; font-weight: 600; }
    .etiqueta-especial { display: inline-block; font-size: 0.625rem; font-weight: 700; color: #475569; background: #F1F5F9; border: 1px solid #E2E8F0; padding: 0 5px; margin-left: 4px; }
    .especial .pg-u.grupo::before, .especial .det-col.grupo::before { content: "Le toca"; }
    .pg-u.grupo::before { content: "Su grupo"; position: absolute; top: -9px; left: 50%; transform: translateX(-50%); background: #0F172A; color: #FFFFFF; font-size: 0.6rem; font-weight: 700; padding: 1px 5px; white-space: nowrap; }
    .pg-u.pagada.error { background: #FFFBEB; border-color: #FCD34D; }
    .pg-u.pagada.error b, .pg-u.pagada.error small { color: #92400E; }
    .pg-u.debe { background: #FEF2F2; border-color: #FECACA; }
    .pg-u.debe b, .pg-u.debe small { color: #B91C1C; }
    .pg-u.na { background: #F8FAFC; border-style: dashed; }
    .pg-u.na b { color: #CBD5E1; }
    .det-trim { margin-bottom: 18px; }
    .act-curso { border: 1px solid #E2E8F0; margin-bottom: 14px; }
    .act-cab { display: flex; justify-content: space-between; align-items: center; gap: 8px; flex-wrap: wrap; background: #F8FAFC; padding: 8px 12px; border-bottom: 1px solid #E2E8F0; }
    .act-cab b { font-size: 0.85rem; color: #0F172A; }
    .act-cab span { font-size: 0.75rem; color: #475569; }
    .act-tabla { width: 100%; border-collapse: collapse; font-size: 0.8rem; table-layout: fixed; }
    .act-tabla th:nth-child(1) { width: 92px; }
    .act-tabla th:nth-child(3) { width: 190px; }
    .act-tabla th:nth-child(4) { width: 120px; }
    .act-tabla th { color: #475569; font-size: 0.6875rem; text-transform: uppercase; font-weight: 700; text-align: left; padding: 6px 12px; border-bottom: 1px solid #E2E8F0; }
    .act-tabla td { padding: 6px 12px; border-top: 1px solid #F1F5F9; vertical-align: middle; }
    .act-tabla td.u { font-weight: 700; color: #475569; white-space: nowrap; }
    .act-tabla tr.cerrada td { color: #94A3B8; }
    .act-tabla a { color: inherit; }
    .act-chip { display: inline-block; font-size: 0.72rem; font-weight: 700; padding: 1px 8px; white-space: nowrap; }
    .act-chip.ok { background: #DCFCE7; color: #15803D; }
    .act-chip.entregada { background: #E0F2FE; color: #0369A1; }
    .act-chip.borrador { background: #FEF3C7; color: #92400E; }
    .act-chip.falta { background: #FEE2E2; color: #B91C1C; }
    .act-chip.gris { background: #F1F5F9; color: #64748B; }
    .act-nota { font-weight: 700; font-variant-numeric: tabular-nums; white-space: nowrap; }
    .det-bloque { max-width: 900px; }
    .det-tabla { display: grid; grid-template-columns: minmax(170px, 260px) repeat(var(--n), minmax(0, 1fr)); gap: 6px; align-items: stretch; }
    .det-cab { font-size: 0.75rem; font-weight: 700; color: #334155; align-self: end; padding-bottom: 2px; }
    .det-col { position: relative; font-size: 0.72rem; font-weight: 700; color: #475569; text-align: center; align-self: end; padding: 12px 0 2px; }
    .det-col.grupo::before { content: "Su grupo"; position: absolute; top: -4px; left: 50%; transform: translateX(-50%); background: #0F172A; color: #FFFFFF; font-size: 0.6rem; font-weight: 700; padding: 1px 5px; white-space: nowrap; }
    .det-materia { font-size: 0.75rem; font-weight: 600; color: #0F172A; display: flex; align-items: center; line-height: 1.25; }
    .pg-u.det-u { min-height: 38px; padding: 0 4px; display: flex; align-items: center; justify-content: center; }
    .pg-u.det-u small { margin: 0; font-size: 0.72rem; font-weight: 600; }
    .det-bloque + .det-bloque { margin-top: 12px; }
    .det-compacto { display: flex; justify-content: space-between; gap: 12px; font-size: 0.75rem; color: #475569; padding: 8px 10px; border: 1px solid #F1F5F9; }
    .det-compacto b { color: #0F172A; }
    .det-compacto span { color: #64748B; white-space: nowrap; }
    .det-compacto + .det-compacto { margin-top: 4px; }

    /* Avance: un bloque por tarjeta, siempre 5 columnas de unidad para que todo quede alineado */
    .av-bloque { border: 1px solid #E2E8F0; background: #FFFFFF; max-width: 900px; }
    .av-bloque + .av-bloque { margin-top: 10px; }
    .av-bloque.actual { border-color: var(--color-brand-700); box-shadow: inset 3px 0 0 var(--color-brand-700); }
    .av-cab { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; padding: 10px 14px; border-bottom: 1px solid #F1F5F9; }
    .av-num { font-size: 0.6875rem; font-weight: 700; color: #64748B; text-transform: uppercase; letter-spacing: .03em; white-space: nowrap; }
    .av-titulo { font-size: 0.8rem; font-weight: 700; color: #0F172A; flex: 1; min-width: 200px; }
    .av-prog { display: flex; align-items: center; gap: 8px; font-size: 0.72rem; color: #475569; white-space: nowrap; }
    .av-barra { width: 90px; height: 6px; background: #E2E8F0; overflow: hidden; }
    .av-barra i { display: block; height: 100%; background: var(--color-brand-700); }
    .av-chip { font-size: 0.6875rem; font-weight: 700; padding: 2px 8px; white-space: nowrap; }
    .av-chip.fin { background: #DCFCE7; color: #15803D; }
    .av-chip.curso { background: #E2EEF0; color: var(--color-brand-800); }
    .av-chip.debe { background: #FEE2E2; color: #B91C1C; }
    .av-chip.espera { background: #F1F5F9; color: #475569; }
    .av-grid { display: grid; grid-template-columns: minmax(160px, 1.6fr) repeat(5, minmax(0, 1fr)); gap: 6px; padding: 10px 14px 12px; align-items: stretch; }
    .av-h { font-size: 0.6875rem; font-weight: 700; color: #64748B; text-align: center; text-transform: uppercase; letter-spacing: .02em; padding: 3px 0; }
    .av-h.toca { background: #0F172A; color: #FFFFFF; }
    .av-mat { font-size: 0.75rem; font-weight: 600; color: #0F172A; display: flex; align-items: center; line-height: 1.25; }
    .av-u { min-height: 36px; display: flex; align-items: center; justify-content: center; gap: 5px; font-size: 0.72rem; font-weight: 600; border: 1px solid transparent; }
    .av-u.abierta { background: #E8F3F5; color: var(--color-brand-800); }
    .av-u.abierta.toca { background: var(--color-brand-700); color: #FFFFFF; }
    .av-u.error { background: #FFFBEB; border-color: #FCD34D; color: #92400E; }
    .av-u.espera { background: #FFFFFF; border: 1px solid var(--color-brand-700); color: var(--color-brand-700); }
    .av-u.debe { background: #FEF2F2; border-color: #FECACA; color: #B91C1C; }
    .av-u.pagar { background: #FFFFFF; border: 1px dashed #CBD5E1; color: #94A3B8; font-weight: 500; }
    .av-u.na { background: repeating-linear-gradient(135deg, #F8FAFC 0 6px, #F1F5F9 6px 12px); color: #CBD5E1; }
    .av-u.vacia { visibility: hidden; }
    .pg-despues { display: flex; align-items: center; flex-wrap: wrap; gap: 8px; margin-top: 12px; padding: 10px 12px; background: #F8FAFC; border: 1px solid #E2E8F0; font-size: 0.8125rem; color: #334155; }
    .btn-pagar-fila { height: 28px; padding: 0 10px; border: 1px solid var(--color-brand-700); background: #FFFFFF; color: var(--color-brand-700); font-size: 0.75rem; font-weight: 600; display: inline-flex; align-items: center; gap: 4px; white-space: nowrap; }
    .btn-pagar-fila:hover { background: var(--color-brand-700); color: #FFFFFF; }

    @media (max-width: 640px) {
        .pago-fila { grid-template-columns: 1fr; gap: 2px; }
        .pg-kpis { grid-template-columns: 1fr; }
        .pg-kpis > div { border-left: none; border-top: 1px solid #E2E8F0; }
        .pg-kpis > div:first-child { border-top: none; }
        .pg-resumen-top { flex-direction: column; }
        .abre-item { grid-template-columns: 1fr; gap: 2px; }
        .mapa-bloque { grid-template-columns: 1fr; }
        .curso-conf { grid-template-columns: 1fr; }
    }
</style>

<div class="online-page-container">

    <div class="online-header">
        <div class="online-header-left">
            <div class="online-header-icon"><i class="ti ti-device-desktop"></i></div>
            <div>
                <h1 class="online-header-title">Alumnos online</h1>
                <p class="online-header-subtitle">BGNE: 78 semanas según las fechas de su grupo. Cada pago habilita la semana pendiente más antigua.</p>
            </div>
        </div>
        <div class="online-header-actions">
            <button type="button" class="btn-header-secondary" onclick="abrirConfiguracion()">
                <i class="ti ti-settings" style="color: var(--color-brand-700);"></i><span>Grupos y bloques</span>
            </button>
            <button type="button" class="btn-header-primary" onclick="abrirModalIntegrarAlumno()">
                <i class="ti ti-user-plus"></i><span>Integrar alumno</span>
            </button>
        </div>
    </div>

    <div class="online-main-card">
        <div class="online-card-header">
            <div class="search-box-wrapper">
                <i class="ti ti-search"></i>
                <input type="text" id="inputBuscarOnline" class="search-input" placeholder="Buscar por nombre o matrícula..." oninput="renderTabla()">
            </div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <select id="filtroGrupoOnline" class="filtro-grupo" onchange="filtrarGrupo(this.value)" aria-label="Filtrar por grupo">
                    <option value="">Todos los grupos</option>
                </select>
                <div class="filtros-sem" id="filtrosSemaforo"></div>
                <button type="button" class="btn-filter-refresh" onclick="cargarAlumnos()" title="Actualizar lista"><i class="ti ti-refresh"></i></button>
            </div>
        </div>

        <div class="table-responsive table-responsive-online">
            <table class="table-alumnos-online">
                <thead>
                    <tr>
                        <th style="width: 150px;">Matrícula</th>
                        <th>Estudiante</th>
                        <th style="width: 150px;">Grupo</th>
                        <th style="width: 170px; text-align: center;">Avance del trimestre</th>
                        <th style="width: 150px; text-align: center;">Pagado hasta</th>
                        <th style="width: 170px; text-align: center;">Atraso</th>
                        <th style="width: 140px; text-align: center;">Acciones</th>
                    </tr>
                </thead>
                <tbody id="tbodyAlumnosOnline">
                    <tr><td colspan="7" class="text-center py-4 text-muted">Cargando alumnos online...</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- ================= MODAL: REGISTRAR PAGO ================= --}}
<div class="modal fade" id="modalPago" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content" style="border-radius: 0; border: 1px solid #E2E8F0;">
            <div class="modal-header-executive">
                <div class="modal-header-executive-left">
                    <div class="modal-icon-box"><i class="ti ti-receipt"></i></div>
                    <div>
                        <h5 class="modal-title-text">Registrar pago</h5>
                        <p class="modal-subtitle-text" id="pagoNombre">-</p>
                    </div>
                </div>
                <button type="button" class="btn-modal-close" data-bs-dismiss="modal" aria-label="Cerrar"><i class="ti ti-x"></i></button>
            </div>
            <form id="formPago" onsubmit="guardarPago(event)" novalidate>
                <div class="modal-body-executive">
                    {{-- 1. Dónde va el alumno: materias del bloque una sola vez y tres datos cortos --}}
                    <div class="pg-resumen" id="pagoEstado"></div>

                    {{-- 2. Datos del pago: todos visibles --}}
                    <div class="pg-seccion">
                        <div class="pg-titulo">Datos del pago</div>
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="campo-label" for="pagoUnidades">Unidades que paga <span class="text-danger">*</span></label>
                                <div class="stepper">
                                    <button type="button" onclick="pasoUnidades(-1)" aria-label="Una unidad menos"><i class="ti ti-minus"></i></button>
                                    <input type="number" class="campo font-monospace fw-bold" id="pagoUnidades" min="1" value="1" oninput="programarVistaPrevia()">
                                    <button type="button" onclick="pasoUnidades(1)" aria-label="Una unidad más"><i class="ti ti-plus"></i></button>
                                </div>
                                <div class="atajos" id="pagoAtajos"></div>
                            </div>
                            <div class="col-md-4">
                                <label class="campo-label" for="pagoMonto">Monto recibido <span class="text-danger">*</span></label>
                                <div class="pg-monto">
                                    <span>$</span>
                                    <input type="number" class="campo font-monospace fw-bold" id="pagoMonto" min="0.01" step="0.01" placeholder="0.00" oninput="actualizarBotonPago()">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <label class="campo-label" for="pagoMetodo">Método de pago</label>
                                <select class="campo" id="pagoMetodo">
                                    <option value="EFECTIVO">Efectivo</option>
                                    <option value="TRANSFERENCIA">Transferencia</option>
                                    <option value="DEPOSITO">Depósito</option>
                                    <option value="TARJETA">Tarjeta</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="campo-label" for="pagoFolio">Folio del ticket <span class="text-danger">*</span></label>
                                <input type="text" class="campo font-monospace" id="pagoFolio" maxlength="60" placeholder="Ej. 004512" autocomplete="off" required>
                                <div class="ayuda">El folio del ticket o recibo del pago.</div>
                            </div>
                            <div class="col-md-4">
                                <label class="campo-label" for="pagoFecha">Fecha del pago</label>
                                <input type="date" class="campo" id="pagoFecha" onchange="programarVistaPrevia()">
                                <div class="ayuda">Cámbiala solo si pagó otro día.</div>
                            </div>
                            <div class="col-md-4">
                                <label class="campo-label" for="pagoObs">Observaciones</label>
                                <input type="text" class="campo" id="pagoObs" placeholder="Opcional">
                            </div>
                        </div>
                    </div>

                    {{-- 3. Qué abre el pago, sobre la barra de unidades del bloque --}}
                    <div class="pg-seccion mb-0">
                        <div class="pg-titulo">Qué se abre en Moodle</div>
                        <div id="pagoVistaPrevia" class="ayuda">Calculando…</div>
                    </div>
                </div>
                <div class="modal-footer-executive">
                    <button type="button" class="btn-sec" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn-prim" id="btnGuardarPago"><i class="ti ti-check"></i> Registrar pago</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- ================= MODAL: DETALLE (AVANCE Y PAGOS) ================= --}}
<div class="modal fade" id="modalDetalle" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content" style="border-radius: 0; border: 1px solid #E2E8F0;">
            <div class="modal-header-executive">
                <div class="modal-header-executive-left">
                    <div class="modal-icon-box"><i class="ti ti-calendar-week"></i></div>
                    <div>
                        <h5 class="modal-title-text" id="detNombre">-</h5>
                        <p class="modal-subtitle-text" id="detSub">-</p>
                    </div>
                </div>
                <button type="button" class="btn-modal-close" data-bs-dismiss="modal" aria-label="Cerrar"><i class="ti ti-x"></i></button>
            </div>
            <div class="modal-body-executive">
                <div class="mb-3" id="detEstado"></div>
                <div class="tabs-plano" role="tablist">
                    <button type="button" class="activo" data-tab="detTabSemanas" onclick="cambiarTab(this)">Avance</button>
                    <button type="button" data-tab="detTabPagos" onclick="cambiarTab(this)">Pagos</button>
                    <button type="button" data-tab="detTabActividades" onclick="cambiarTab(this); cargarActividades()">Actividades</button>
                </div>
                <div id="detTabSemanas"></div>
                <div id="detTabPagos" hidden></div>
                <div id="detTabActividades" hidden></div>
            </div>
            <div class="modal-footer-executive">
                <button type="button" class="btn-sec" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>

{{-- ================= MODAL: INTEGRAR ALUMNO ================= --}}
<div class="modal fade" id="modalIntegrar" aria-hidden="true">
    <div class="modal-dialog modal-md modal-dialog-centered">
        <div class="modal-content" style="border-radius: 0; border: 1px solid #E2E8F0;">
            <div class="modal-header-executive">
                <div class="modal-header-executive-left">
                    <div class="modal-icon-box"><i class="ti ti-device-laptop"></i></div>
                    <div>
                        <h5 class="modal-title-text">Integrar alumno a online</h5>
                        <p class="modal-subtitle-text" id="intSubtitulo">Se queda en su mismo grupo BGNE</p>
                    </div>
                </div>
                <button type="button" class="btn-modal-close" data-bs-dismiss="modal" aria-label="Cerrar"><i class="ti ti-x"></i></button>
            </div>
            <form id="formIntegrar" onsubmit="guardarIntegracion(event)" novalidate>
                <div class="modal-body-executive">
                    <div id="intTipoBox" class="mb-3">
                        <label class="campo-label">¿El alumno ya estaba cursando en online?</label>
                        <div class="filtros-sem">
                            <button type="button" class="filtro-sem activo" data-tipo="nuevo" onclick="tipoIntegracion('nuevo')">No, es nuevo en online</button>
                            <button type="button" class="filtro-sem" data-tipo="migrar" onclick="tipoIntegracion('migrar')">Sí, ya cursaba</button>
                        </div>
                        <div class="ayuda" id="intTipoAyuda"></div>
                    </div>

                    <div class="mb-3" id="intBuscarBox">
                        <label class="campo-label" for="intBuscar">Alumno <span class="text-danger">*</span></label>
                        <input type="text" class="campo" id="intBuscar" placeholder="Escribe nombre o matrícula..." oninput="buscarAlumnos(this.value)" autocomplete="off">
                        <div id="intResultados" class="list-group mt-1" style="display: none; max-height: 200px; overflow-y: auto; border-radius: 0;"></div>
                    </div>
                    <div id="intSeleccionado" class="mb-3" style="display: none; border: 1px solid #E2E8F0; background: #F8FAFC; padding: 10px 12px;">
                        <div class="d-flex justify-content-between align-items-start gap-2">
                            <div>
                                <b id="intNombre" style="font-size: 0.875rem;">-</b>
                                <span class="celda-sub" id="intInfo">-</span>
                            </div>
                            <button type="button" class="btn-lite" onclick="cambiarAlumno()">Cambiar</button>
                        </div>
                    </div>
                    <input type="hidden" id="intIdAlumno">

                    <div id="intVentana" class="mb-3"></div>

                    <div id="intMigrar" style="display: none;">
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="campo-label" for="migTrim">¿En qué trimestre empezó en online?</label>
                                <select class="campo" id="migTrim" onchange="renderMigracion()">
                                    <option value="1">1° trimestre</option><option value="2">2° trimestre</option><option value="3">3° trimestre</option>
                                    <option value="4">4° trimestre</option><option value="5">5° trimestre</option><option value="6">6° trimestre</option>
                                </select>
                            </div>
                            <div class="col-6">
                                <label class="campo-label" for="migUnidades">¿Cuántos pagos lleva en total?</label>
                                <div class="stepper">
                                    <button type="button" onclick="pasoMigracion(-1)" aria-label="Menos">−</button>
                                    <input type="number" class="campo" id="migUnidades" min="0" max="78" value="0" oninput="renderMigracion()">
                                    <button type="button" onclick="pasoMigracion(1)" aria-label="Más">+</button>
                                </div>
                                <div class="ayuda">Todas sus colegiaturas del bachillerato, también las de presencial. Cada pago es una unidad.</div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="campo-label">¿Con qué materias empezó ese trimestre?</label>
                            <div id="migBloques"></div>
                        </div>
                        <div id="migResumen" class="mb-3"></div>
                        <div class="mb-3">
                            <label class="campo-label">¿Ya tiene cuenta de Moodle?</label>
                            <div class="filtros-sem mb-2">
                                <button type="button" class="filtro-sem activo" data-cuenta="si" onclick="cuentaMoodle('si')">Sí, ya tiene</button>
                                <button type="button" class="filtro-sem" data-cuenta="no" onclick="cuentaMoodle('no')">No, hay que crearla</button>
                            </div>
                            <div id="migCuentaSi">
                                <label class="campo-label" for="migUsuario">Usuario con el que entra a Moodle</label>
                                <div class="d-flex gap-2">
                                    <input type="text" class="campo font-monospace" id="migUsuario" autocomplete="off" oninput="cambioUsuarioMoodle()">
                                    <button type="button" class="btn-lite" style="height: 38px;" onclick="verificarUsuarioMoodle()">Verificar</button>
                                </div>
                                <div id="migUsuarioRes" class="ayuda"></div>
                            </div>
                            <div id="migCuentaNo" style="display: none;">
                                <div class="ayuda mt-0" id="migCrear"></div>
                            </div>
                        </div>
                    </div>

                    <div class="row g-2 mb-3" id="intCampos">
                        <div class="col-6">
                            <label class="campo-label" for="intDiaPago">Día de cobro</label>
                            <select class="campo" id="intDiaPago">
                                <option value="SABADO">Sábado</option>
                                <option value="DOMINGO">Domingo</option>
                            </select>
                        </div>
                        <div class="col-6" id="intPassBox">
                            <label class="campo-label" for="intPassword">Contraseña de Moodle</label>
                            <input type="text" class="campo font-monospace" id="intPassword" placeholder="Bti.matrícula*">
                        </div>
                    </div>
                    <div class="aviso aviso-info" id="intAvisoNuevo">
                        Solo grupos BGNE. El cambio se permite cuando el trimestre en curso del grupo ya concluyó (o en la
                        primera semana del siguiente). El usuario de Moodle es la matrícula en minúsculas
                        (o <code>alu</code> + ID si aún no tiene matrícula).
                    </div>
                </div>
                <div class="modal-footer-executive">
                    <button type="button" class="btn-sec" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn-prim" id="btnIntegrar"><i class="ti ti-check"></i> Integrar a online</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- ================= MODAL: CONFIGURACIÓN ================= --}}
<div class="modal fade" id="modalConfig" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content" style="border-radius: 0; border: 1px solid #E2E8F0;">
            <div class="modal-header-executive">
                <div class="modal-header-executive-left">
                    <div class="modal-icon-box"><i class="ti ti-settings"></i></div>
                    <div>
                        <h5 class="modal-title-text">Grupos y bloques</h5>
                        <p class="modal-subtitle-text">Calendario de los grupos BGNE y cursos de Moodle</p>
                    </div>
                </div>
                <button type="button" class="btn-modal-close" data-bs-dismiss="modal" aria-label="Cerrar"><i class="ti ti-x"></i></button>
            </div>
            <div class="modal-body-executive">
                <div class="tabs-plano">
                    <button type="button" class="activo" data-tab="cfgTabGrupos" onclick="cambiarTab(this)">Grupos BGNE</button>
                    <button type="button" data-tab="cfgTabBloques" onclick="cambiarTab(this)">Cursos de Moodle</button>
                    <button type="button" data-tab="cfgTabProceso" onclick="cambiarTab(this)">Habilitación semanal</button>
                </div>

                <div id="cfgTabGrupos">
                    <p class="ayuda mb-3">Un alumno puede pasar a online cuando su grupo termina un trimestre: empieza con el grupo el trimestre que sigue.</p>
                    <div id="cfgGruposLista" style="overflow-x: auto;"></div>
                </div>

                <div id="cfgTabBloques" hidden>
                    <p class="ayuda mb-3">Captura el número de curso de Moodle de cada materia.</p>
                    <div class="d-flex flex-wrap gap-2 align-items-center justify-content-between mb-3">
                        <div class="d-flex flex-wrap gap-2 align-items-center">
                            {{-- Solo se muestra si hay más de un plan --}}
                            <select class="campo" id="cfgPlan" style="width: auto;" onchange="renderBloques()" hidden></select>
                            <div class="tabs-plano mb-0" id="cfgTrimTabs" style="border-bottom: none;"></div>
                        </div>
                        <span class="ayuda" id="cfgAvance"></span>
                    </div>
                    <div id="cfgBloques"></div>
                    <div class="d-flex justify-content-end mt-2">
                        <button type="button" class="btn-prim" id="btnGuardarTrim" onclick="guardarTrimestre()"><i class="ti ti-device-floppy"></i> Guardar trimestre</button>
                    </div>
                </div>

                <div id="cfgTabProceso" hidden>
                    <p style="font-size: 0.8125rem; color: #334155;">
                        Todos los días a las 07:00 (y al iniciar la API) se abren las semanas pagadas por adelantado cuyo día de
                        cobro ya llegó (sábado o domingo, según el alumno) y se reintentan las que no se pudieron aplicar en Moodle.
                        Si necesitas forzarlo ahora, usa el botón.
                    </p>
                    <button type="button" class="btn-prim" id="btnHabilitar" onclick="habilitarAhora()"><i class="ti ti-player-play"></i> Ejecutar ahora</button>
                    <div id="cfgProcesoRes" class="mt-3"></div>
                </div>
            </div>
            <div class="modal-footer-executive">
                <button type="button" class="btn-sec" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    const CSRF = '{{ csrf_token() }}';
    // Filtros de la lista: el nivel de alerta (amarillo, naranja, rojo) se ve en cada fila; aquí basta con "debe o no debe"
    const SEMAFOROS = [
        { clave: 'TODOS', texto: 'Todos', colores: null },
        { clave: 'VERDE', texto: 'Al corriente', colores: ['VERDE'] },
        { clave: 'ADEUDO', texto: 'Con adeudo', colores: ['AMARILLO', 'NARANJA', 'ROJO'] },
        { clave: 'GRIS', texto: 'Sin calendario', colores: ['GRIS'] },
    ];
    const enFiltro = (a, clave) => {
        const f = SEMAFOROS.find(s => s.clave === clave);
        return !f || !f.colores || f.colores.includes(colorSem(a.estado));
    };
    const ESTADOS = {
        HABILITADA: 'Pagada y habilitada', EN_ESPERA: 'Pagada, se habilita en su fecha',
        ADEUDO: 'Vencida sin pago', PENDIENTE: 'Por pagar', NO_APLICA: 'Antes de su ingreso',
    };

    let alumnos = [];
    let filtroSem = 'TODOS';
    let filtroGrupo = '';   // '' = todos; SIN_GRUPO = alumnos sin grupo
    const SIN_GRUPO = '__sin_grupo__';
    const enGrupo = a => !filtroGrupo || (filtroGrupo === SIN_GRUPO ? !a.grupo : a.grupo === filtroGrupo);
    let config = null;
    let pagoActual = null;
    let trimCfg = 1;

    // ---------------------------------------------------------------- utilidades
    const $ = id => document.getElementById(id);
    const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const dmy = iso => { if (!iso) return ''; const [y, m, d] = String(iso).slice(0, 10).split('-'); return `${d}/${m}/${y}`; };
    const dmyh = iso => iso ? `${dmy(iso)} ${String(iso).slice(11, 16)}` : '';
    const hoyISO = () => { const d = new Date(); return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`; };
    const colorSem = e => (e && e.configurado) ? e.semaforo.color : 'GRIS';
    const modal = id => bootstrap.Modal.getOrCreateInstance($(id));

    async function api(url, opciones = {}) {
        const op = { headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF }, ...opciones };
        if (op.body && typeof op.body !== 'string') {
            op.headers['Content-Type'] = 'application/json';
            op.body = JSON.stringify(op.body);
        }
        try {
            const res = await fetch(url, op);
            const data = await res.json().catch(() => ({}));
            return { ok: res.ok && data.success !== false, data, status: res.status };
        } catch (e) {
            return { ok: false, data: { message: 'No hubo conexión con el servidor.' }, status: 0 };
        }
    }
    const msgError = (r, def) => (r.data && (r.data.message || r.data.error)) || def;

    window.cambiarTab = function (btn) {
        const cont = btn.parentElement;
        cont.querySelectorAll('button').forEach(b => {
            b.classList.toggle('activo', b === btn);
            if (b.dataset.tab) $(b.dataset.tab).hidden = b !== btn;
        });
    };

    function semaforoHtml(e) {
        if (!e || !e.configurado) return `<span class="sem sem-GRIS" style="white-space: normal; text-align: left;">${esc(e && e.aviso || 'Sin calendario')}</span>`;
        const n = e.atraso;
        return `<span class="sem sem-${e.semaforo.color}">${n === 0 ? 'Al corriente' : `${n} sem. de atraso`}</span>`;
    }
    const ubicacionTxt = u => u ? `${u.trimestre}° trim. · bloque ${u.bloque}` : '';
    // Avance del trimestre por fecha, con el mismo periodo que muestra Grupos:
    // del inicio de su semana 1 al fin del trimestre (84 días).
    const avanceTrimestre = e => {
        if (!e || !e.fin_trimestre) return '';
        const [y, m, d] = String(e.fin_trimestre).slice(0, 10).split('-').map(Number);
        const fin = Date.UTC(y, m - 1, d), ini = Date.UTC(y, m - 1, d - 84);
        const h = new Date(), hoy = Date.UTC(h.getFullYear(), h.getMonth(), h.getDate());
        const pct = hoy <= ini ? 0 : hoy >= fin ? 100 : Math.round((hoy - ini) / (fin - ini) * 100);
        const f = t => { const x = new Date(t); return `${String(x.getUTCDate()).padStart(2, '0')}/${String(x.getUTCMonth() + 1).padStart(2, '0')}/${x.getUTCFullYear()}`; };
        return `<span class="avance-trim" title="Trimestre: ${f(ini)} - ${f(fin)}"><span class="avance-trim-track"><span class="avance-trim-bar" style="display:block;width:${pct}%"></span></span><span class="avance-trim-val">${pct}%</span></span>`;
    };

    // ---------------------------------------------------------------- listado
    window.cargarAlumnos = async function () {
        const tbody = $('tbodyAlumnosOnline');
        tbody.innerHTML = `<tr><td colspan="7" class="text-center py-4 text-muted">Cargando alumnos online...</td></tr>`;
        const r = await api('/alumnos/online/data');
        if (!r.ok) {
            tbody.innerHTML = `<tr><td colspan="7" class="text-center py-4 text-danger">${esc(msgError(r, 'No se pudieron cargar los alumnos.'))}</td></tr>`;
            return;
        }
        alumnos = r.data.alumnos || [];
        renderGruposFiltro();
        renderFiltros();
        renderTabla();
    };

    // Grupos de los alumnos de la lista, con cuántos alumnos tiene cada uno
    function renderGruposFiltro() {
        const cuenta = {};
        alumnos.forEach(a => { const g = a.grupo || SIN_GRUPO; cuenta[g] = (cuenta[g] || 0) + 1; });
        if (filtroGrupo && !cuenta[filtroGrupo]) filtroGrupo = '';
        const claves = Object.keys(cuenta).filter(g => g !== SIN_GRUPO).sort((x, y) => x.localeCompare(y, 'es'));
        if (cuenta[SIN_GRUPO]) claves.push(SIN_GRUPO);
        const sel = $('filtroGrupoOnline');
        sel.innerHTML = `<option value="">Todos los grupos</option>` + claves.map(g =>
            `<option value="${esc(g)}" ${g === filtroGrupo ? 'selected' : ''}>${g === SIN_GRUPO ? 'Sin grupo' : esc(g)} (${cuenta[g]})</option>`).join('');
        sel.classList.toggle('activo', !!filtroGrupo);
    }
    window.filtrarGrupo = function (g) {
        filtroGrupo = g;
        $('filtroGrupoOnline').classList.toggle('activo', !!g);
        renderFiltros(); renderTabla();
    };

    function renderFiltros() {
        $('filtrosSemaforo').innerHTML = SEMAFOROS.map(s => {
            const n = alumnos.filter(a => enGrupo(a) && enFiltro(a, s.clave)).length;
            if (s.clave === 'GRIS' && !n) return '';
            return `<button type="button" class="filtro-sem ${filtroSem === s.clave ? 'activo' : ''}" onclick="filtrarSemaforo('${s.clave}')">${s.texto}<b>${n}</b></button>`;
        }).join('');
    }
    window.filtrarSemaforo = function (c) { filtroSem = c; renderFiltros(); renderTabla(); };

    window.renderTabla = function () {
        const q = ($('inputBuscarOnline').value || '').toLowerCase().trim();
        const lista = alumnos.filter(a =>
            enGrupo(a) && enFiltro(a, filtroSem) &&
            (!q || (a.nombreCompleto || '').toLowerCase().includes(q) || (a.numeroControl || '').toLowerCase().includes(q)));
        const tbody = $('tbodyAlumnosOnline');
        if (!lista.length) {
            tbody.innerHTML = `<tr><td colspan="7" class="text-center py-5 text-muted">No hay alumnos online con estos filtros.</td></tr>`;
            return;
        }
        tbody.innerHTML = lista.map(a => {
            const e = a.estado || {};
            const semCal = e.configurado
                ? (e.semana_calendario < 1 ? `<span class="text-muted">Inicia ${esc(dmy(a.grupo_inicio))}</span>`
                    : `${avanceTrimestre(e)}<span class="celda-sub">${esc(ubicacionTxt(e.ubicacion))}</span>`)
                : '<span class="text-muted">-</span>';
            const tipPago = e.ultima_semana_pagada
                ? `${e.semanas_pagadas} semanas pagadas` + (e.semanas_adelantadas ? `. La siguiente adelantada abre el ${dmy(e.proxima_liberacion)}` : '')
                : `Empieza en la semana ${e.semana_inicio || '-'}`;
            const pagado = e.ultima_semana_pagada
                ? `<span title="${esc(tipPago)}">Semana <b>${e.ultima_semana_pagada}</b> de 78</span>`
                  + (e.semanas_adelantadas ? `<span class="celda-sub adelanto" title="${esc(tipPago)}">+${e.semanas_adelantadas} por adelantado</span>` : '')
                : `<span class="text-muted" title="${esc(tipPago)}">Sin pagos</span>`;
            const alertaMoodle = e.sin_sincronizar ? `<span class="celda-sub text-danger"><i class="ti ti-alert-triangle"></i> ${e.sin_sincronizar} sem. sin aplicar en Moodle</span>` : '';
            let whatsapp = '';
            const tel = String(a.celularAlumno || '').replace(/\D/g, '');
            if (tel.length >= 10 && e.atraso > 0) {
                const msg = encodeURIComponent(`Hola ${(a.nombre || '').split(' ')[0]}, te contactamos de Control Escolar del Bachillerato Tecnológico Interamericano. Tu colegiatura online tiene ${e.atraso} semana(s) pendiente(s) de pago. Al pagar se habilitan tus actividades en Moodle. ¿Te podemos apoyar?`);
                whatsapp = `<li><a class="dropdown-item d-flex align-items-center gap-2 py-2" href="https://wa.me/${tel.length === 10 ? '52' + tel : tel}?text=${msg}" target="_blank" rel="noopener"><i class="ti ti-brand-whatsapp text-success"></i> Recordatorio por WhatsApp</a></li>`;
            }
            return `<tr>
                <td><span class="font-monospace fw-semibold text-muted" style="font-size: 0.75rem;">${esc(a.numeroControl || 'ID-' + a.idAlumno)}</span></td>
                <td><span style="text-transform: uppercase; font-weight: 600; color: #0F172A; font-size: 0.8125rem;">${esc(a.nombreCompleto)}</span>
                    ${!a.moodle_username ? '<span class="celda-sub text-danger"><i class="ti ti-brand-moodle"></i> Sin cuenta de Moodle</span>'
                        : a.moodle_username !== a.numeroControl ? `<span class="celda-sub"><i class="ti ti-brand-moodle"></i> ${esc(a.moodle_username)}</span>` : ''}${alertaMoodle}</td>
                <td style="font-size: 0.8125rem;"><b>${esc(a.grupo || 'Sin grupo')}</b><span class="celda-sub">Cobro: ${e.dia_pago === 'DOMINGO' ? 'domingo' : 'sábado'}${a.orden_especial ? ' <span class="etiqueta-especial" title="Cursa los bloques en otro orden o con otro calendario que su grupo">Orden especial</span>' : ''}</span></td>
                <td class="text-center" style="font-size: 0.8125rem;">${semCal}</td>
                <td class="text-center" style="font-size: 0.8125rem;">${pagado}</td>
                <td class="text-center">${semaforoHtml(e)}</td>
                <td class="text-center" style="white-space: nowrap;">
                    <button type="button" class="btn-pagar-fila" onclick="abrirPago(${a.idAlumno})"><i class="ti ti-currency-dollar"></i> Pagar</button>
                    <div class="dropdown d-inline-block">
                        <button type="button" class="btn-ghost-action" data-bs-toggle="dropdown" data-bs-display="static" aria-expanded="false" aria-label="Más acciones"><i class="ti ti-dots-vertical"></i></button>
                        <ul class="dropdown-menu dropdown-menu-end shadow border" style="border-radius: 0; font-size: 0.8125rem; min-width: 240px;">
                            <li><a class="dropdown-item d-flex align-items-center gap-2 py-2" href="javascript:void(0)" onclick="abrirDetalle(${a.idAlumno})"><i class="ti ti-calendar-week"></i> Ver semanas y pagos</a></li>
                            ${whatsapp}
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item d-flex align-items-center gap-2 py-2" href="javascript:void(0)" onclick="sincronizarMoodle(${a.idAlumno})"><i class="ti ti-refresh"></i> Sincronizar con Moodle</a></li>
                            <li><a class="dropdown-item d-flex align-items-center gap-2 py-2" href="javascript:void(0)" onclick="suspensionMoodle(${a.idAlumno}, 'suspender')"><i class="ti ti-lock"></i> Suspender cuenta de Moodle</a></li>
                            <li><a class="dropdown-item d-flex align-items-center gap-2 py-2" href="javascript:void(0)" onclick="suspensionMoodle(${a.idAlumno}, 'reactivar')"><i class="ti ti-lock-open"></i> Reactivar cuenta de Moodle</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item d-flex align-items-center gap-2 py-2 text-danger" href="javascript:void(0)" onclick="quitarDeOnline(${a.idAlumno})"><i class="ti ti-user-minus"></i> Quitar de online</a></li>
                        </ul>
                    </div>
                </td>
            </tr>`;
        }).join('');
    };

    // ---------------------------------------------------------------- pago
    // Cada semana del calendario del grupo es una unidad de los cursos del bloque en curso.
    const DIAS = ['Dom', 'Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb'];
    const diaCorto = iso => { if (!iso) return ''; const [y, m, d] = String(iso).slice(0, 10).split('-').map(Number); return `${DIAS[new Date(y, m - 1, d).getDay()]} ${dmy(iso)}`; };
    const pesos = n => Number(n || 0).toLocaleString('es-MX', { style: 'currency', currency: 'MXN' });
    const lista = arr => { const a = (arr || []).filter(Boolean); return a.length > 1 ? `${a.slice(0, -1).join(', ')} y ${a[a.length - 1]}` : (a[0] || 'Sin cursos configurados'); };
    const unidadesTxt = n => `${n} unidad${n === 1 ? '' : 'es'}`;
    const posTxt = u => u ? `<b>${esc(lista(u.cursos))}</b> · Unidad ${u.semana_bloque} de ${u.unidades} <span class="celda-sub">${u.trimestre}° trimestre, bloque ${u.bloque}</span>` : '';
    let restantesPago = 1;
    let previaActual = null;

    window.abrirPago = function (id) {
        const a = alumnos.find(x => x.idAlumno == id);
        if (!a) return;
        const e = a.estado || {};
        if (!e.configurado) {
            Swal.fire('Sin calendario', (e.aviso || 'El alumno no tiene calendario online') + '.', 'warning');
            return;
        }
        if (!e.siguiente_semana) { Swal.fire('Sin unidades por pagar', 'El alumno ya pagó todas las unidades de sus 6 trimestres.', 'info'); return; }
        pagoActual = a;
        restantesPago = 78 - e.siguiente_semana + 1;
        $('pagoNombre').textContent = `${a.nombreCompleto} · ${a.numeroControl || 'ID ' + a.idAlumno} · Grupo ${a.grupo || '-'}`;
        $('pagoEstado').innerHTML = resumenPagoHtml(a, e);
        $('modalPago').classList.toggle('especial', !!a.orden_especial);

        // Atajos solo cuando hay adeudo: si está al corriente, el valor inicial (1) ya es "la siguiente"
        const atajos = [];
        if (e.atraso > 0) {
            atajos.push([Math.min(restantesPago, e.atraso), `Lo que debe (${e.atraso})`]);
            if (e.atraso + 1 <= restantesPago) atajos.push([e.atraso + 1, `Lo que debe + 1`]);
        }
        $('pagoAtajos').innerHTML = atajos.map(([n, t]) => `<button type="button" onclick="fijarUnidades(${n})">${t}</button>`).join('');

        $('pagoUnidades').value = Math.max(1, Math.min(restantesPago, e.atraso || 1));
        $('pagoUnidades').max = restantesPago;
        $('pagoMonto').value = '';
        $('pagoFecha').value = hoyISO();
        $('pagoFecha').max = hoyISO();
        $('pagoMetodo').value = 'EFECTIVO';
        $('pagoFolio').value = '';
        $('pagoObs').value = '';
        previaActual = null;
        actualizarBotonPago();
        vistaPrevia();
        modal('modalPago').show();
        setTimeout(() => $('pagoMonto').focus(), 350);
    };

    // Resumen: materias del bloque una sola vez y tres datos cortos
    function resumenPagoHtml(a, e) {
        const ub = e.ubicacion, pa = e.ubicacion_pagada;
        const ref = ub || pa;
        const estado = e.atraso > 0
            ? `<span class="sem sem-${e.semaforo.color}">Debe ${unidadesTxt(e.atraso)}</span>`
            : `<span class="sem sem-VERDE">Al corriente</span>`;
        const mismoBloque = (x, y) => x && y && x.trimestre == y.trimestre && x.bloque == y.bloque;
        const grupoVa = e.semana_calendario < 1
            ? `<b>Aún no inicia</b><small>inicia el ${esc(dmy(a.grupo_inicio))}</small>`
            : ub ? `<b>Unidad ${ub.semana_bloque} de ${ub.unidades}</b>` : '<b>Concluyó</b>';
        const pagado = !pa ? '<b>Sin pagos</b>'
            : `<b>Semana ${e.ultima_semana_pagada} de 78</b><small>${mismoBloque(pa, ub) ? '' : `${pa.trimestre}° trim. · bloque ${pa.bloque} · `}Unidad ${pa.semana_bloque} de ${pa.unidades}</small>`;
        // Por adelantado a la fecha de hoy: semanas pagadas cuyo día de cobro aún no llega (se abren solas ese día)
        const nAdel = e.semanas_adelantadas;
        const porAdelantado = nAdel === undefined || nAdel === null ? '<b>-</b>'
            : nAdel > 0 ? `<b>${nAdel} semana${nAdel === 1 ? '' : 's'}</b><small>la siguiente se abre el ${esc(diaCorto(e.proxima_liberacion))}</small>`
            : `<b>Ninguna</b><small>${pa ? 'lo pagado ya está abierto' : 'sin pagos'}</small>`;
        // Hasta qué materias llega lo adelantado
        const adelanto = e.semanas_adelantadas && pa
            ? `<div class="pg-adelanto"><i class="ti ti-clock"></i> <b>${e.semanas_adelantadas} semana${e.semanas_adelantadas === 1 ? '' : 's'} por adelantado</b>:
                llegan hasta ${esc(lista(pa.cursos))} (${pa.trimestre}° trim. · bloque ${pa.bloque} · Unidad ${pa.semana_bloque} de ${pa.unidades}).</div>`
            : '';
        return `
            <div class="pg-resumen-top">
                <div>
                    ${ref ? `<span class="pg-eyebrow">${ref.trimestre}° trimestre · bloque ${ref.bloque}</span>
                    <div class="pg-cursos">${esc(lista(ref.cursos))}</div>` : ''}
                </div>
                ${estado}
            </div>
            <div class="pg-kpis">
                <div><span>${a.orden_especial ? 'Le toca' : 'Su grupo va en'}</span>${grupoVa}</div>
                <div><span>Cubierto hasta</span>${pagado}</div>
                <div><span>Por adelantado hoy</span>${porAdelantado}</div>
                <div><span>Fin del trimestre</span><b>${e.fin_trimestre ? esc(dmy(e.fin_trimestre)) : '-'}</b></div>
            </div>${adelanto}`;
    }

    window.fijarUnidades = function (n) { $('pagoUnidades').value = n; vistaPrevia(); };
    window.pasoUnidades = function (d) {
        const n = (parseInt($('pagoUnidades').value) || 0) + d;
        fijarUnidades(Math.max(1, Math.min(restantesPago, n)));
    };

    window.actualizarBotonPago = function () {
        const n = parseInt($('pagoUnidades').value), monto = parseFloat($('pagoMonto').value);
        $('btnGuardarPago').innerHTML = `<i class="ti ti-check"></i> Registrar ${n >= 1 ? unidadesTxt(n) : 'pago'}${monto > 0 ? ' · ' + pesos(monto) : ''}`;
    };

    let tVista = null;
    window.programarVistaPrevia = function () { clearTimeout(tVista); actualizarBotonPago(); tVista = setTimeout(vistaPrevia, 250); };

    // Lista de unidades que abre el pago, agrupada por trimestre (se usa en el aviso de "Pago registrado")
    function unidadesHtml(unidades) {
        let html = '', trim = null;
        unidades.forEach(s => {
            if (s.trimestre !== trim) { trim = s.trimestre; html += `<div class="abre-trim">${s.trimestre}° trimestre · bloque ${s.bloque}</div>`; }
            const cuando = s.inmediata
                ? `<span class="abre-cuando hoy"><i class="ti ti-lock-open"></i> Hoy</span>`
                : `<span class="abre-cuando despues"><i class="ti ti-calendar-event"></i> ${esc(diaCorto(s.se_habilita))}</span>`;
            html += `<div class="abre-item">${cuando}<span>${esc(lista(s.cursos))}</span><span class="abre-unidad">Unidad ${s.semana_bloque} de ${s.unidades}</span></div>`;
        });
        return `<div class="abre-lista">${html}</div>`;
    }

    // Barra de unidades por bloque: pagadas, las que abre este pago (hoy o en su fecha), pendientes y dónde va el grupo
    function barraUnidadesHtml(unidades, e) {
        const orden = p => p.trimestre * 10 + p.bloque;
        const pa = e.ubicacion_pagada, ub = e.ubicacion;
        const bloques = [];
        unidades.forEach(s => {
            let b = bloques.find(x => x.trimestre == s.trimestre && x.bloque == s.bloque);
            if (!b) { b = { trimestre: s.trimestre, bloque: s.bloque, unidades: s.unidades, cursos: s.cursos, nuevas: {} }; bloques.push(b); }
            b.nuevas[s.semana_bloque] = s;
        });
        const titulo = b => (ub && b.trimestre == ub.trimestre && b.bloque == ub.bloque)
            ? `${b.trimestre}° trimestre · bloque ${b.bloque}`
            : `${b.trimestre}° trimestre · bloque ${b.bloque} — <b>${esc(lista(b.cursos))}</b>`;
        return bloques.map(b => {
            const celdas = [];
            for (let k = 1; k <= b.unidades; k++) {
                const nueva = b.nuevas[k];
                const pagada = pa && (orden(b) < orden(pa) || (orden(b) === orden(pa) && k <= pa.semana_bloque));
                const grupo = ub && ub.trimestre == b.trimestre && ub.bloque == b.bloque && ub.semana_bloque == k ? ' grupo' : '';
                let cls = '', txt = '';
                if (nueva) { cls = 'nueva'; txt = nueva.inmediata ? 'Hoy' : diaCorto(nueva.se_habilita).replace(/\/\d{4}$/, ''); }
                else if (pagada) { cls = 'pagada'; txt = 'Pagada'; }
                celdas.push(`<div class="pg-u ${cls}${grupo}" title="Unidad ${k}${txt ? ': ' + esc(txt) : ''}"><b>Unidad ${k}</b><small>${esc(txt) || '&nbsp;'}</small></div>`);
            }
            return `<div class="pg-bloque"><div class="pg-bloque-tit">${titulo(b)}</div>
                <div class="pg-track" style="--n: ${b.unidades};">${celdas.join('')}</div></div>`;
        }).join('');
    }

    async function vistaPrevia() {
        if (!pagoActual) return;
        actualizarBotonPago();
        const n = parseInt($('pagoUnidades').value);
        const cont = $('pagoVistaPrevia');
        previaActual = null;
        if (!(n >= 1)) { cont.innerHTML = '<div class="aviso">Indica cuántas unidades paga.</div>'; return; }
        if (n > restantesPago) { cont.innerHTML = `<div class="aviso">Solo le quedan ${unidadesTxt(restantesPago)} por pagar.</div>`; return; }
        cont.innerHTML = 'Calculando…';
        const r = await api(`/alumnos/${pagoActual.idAlumno}/pago-online/vista-previa?semanas=${n}&fecha_pago=${encodeURIComponent($('pagoFecha').value)}`);
        if (parseInt($('pagoUnidades').value) !== n) return; // el usuario cambió el número mientras se calculaba
        if (!r.ok) { cont.innerHTML = `<div class="aviso aviso-error">${esc(msgError(r, 'No se pudo calcular.'))}</div>`; return; }
        const unidades = r.data.semanas;
        previaActual = unidades;
        const e = pagoActual.estado || {};
        const atraso = e.atraso || 0;
        const adelantadas = unidades.filter(s => !s.inmediata);
        let despues;
        if (atraso > n) despues = `<span class="sem sem-NARANJA">Seguirá debiendo ${unidadesTxt(atraso - n)}</span>`;
        else despues = `<span class="sem sem-VERDE">Al corriente</span>`;
        if (adelantadas.length) {
            despues += ` <span>${unidadesTxt(adelantadas.length)} por adelantado: se abre${adelantadas.length === 1 ? '' : 'n'} sola${adelantadas.length === 1 ? '' : 's'} desde el ${esc(diaCorto(adelantadas[0].se_habilita))}.</span>`;
        }
        cont.innerHTML = barraUnidadesHtml(unidades, e) + `<div class="pg-despues"><b>Después del pago:</b> ${despues}</div>`;
    }

    window.guardarPago = async function (ev) {
        ev.preventDefault();
        const n = parseInt($('pagoUnidades').value), monto = parseFloat($('pagoMonto').value);
        if (!(n >= 1)) return Swal.fire('Faltan datos', 'Indica cuántas unidades paga.', 'warning');
        if (!(monto > 0)) { $('pagoMonto').focus(); return Swal.fire('Faltan datos', 'Escribe el monto recibido.', 'warning'); }
        if (!$('pagoFolio').value.trim()) { $('pagoFolio').focus(); return Swal.fire('Faltan datos', 'Escribe el folio del ticket del pago.', 'warning'); }
        if (!previaActual || previaActual.length !== n) return Swal.fire('Un momento', 'Espera a que se calcule qué abre el pago.', 'info');

        const hoy = previaActual.filter(s => s.inmediata).length;
        const fechaOtra = $('pagoFecha').value !== hoyISO();
        const conf = await Swal.fire({
            icon: 'question', title: '¿Registrar este pago?', showCancelButton: true,
            confirmButtonText: 'Sí, registrar', cancelButtonText: 'Revisar', confirmButtonColor: 'var(--color-brand-700)', reverseButtons: true,
            html: `<div class="text-start" style="font-size: 0.875rem;">
                <div><b>${esc(pagoActual.nombreCompleto)}</b></div>
                <div>${unidadesTxt(n)} · <b>${pesos(monto)}</b> · ${esc($('pagoMetodo').selectedOptions[0].text)}</div>
                ${fechaOtra ? `<div>Fecha del pago: <b>${esc(dmy($('pagoFecha').value))}</b></div>` : ''}
                <div>Folio del ticket: <b class="font-monospace">${esc($('pagoFolio').value.trim())}</b></div>
                <div class="mt-2">${hoy ? `Se ${hoy === 1 ? 'abre' : 'abren'} hoy ${unidadesTxt(hoy)} en Moodle.` : 'Hoy no se abre nada: todo es por adelantado.'}</div>
                <div class="ayuda mt-2">Un pago registrado no se puede borrar desde esta pantalla.</div>
            </div>`,
        });
        if (!conf.isConfirmed) return;

        const btn = $('btnGuardarPago'), txt = btn.innerHTML;
        btn.disabled = true; btn.innerHTML = '<i class="ti ti-loader"></i> Registrando y abriendo en Moodle…';
        const r = await api(`/alumnos/${pagoActual.idAlumno}/registrar-pago-online`, { method: 'POST', body: {
            semanas: n, monto, metodo_pago: $('pagoMetodo').value, fecha_pago: $('pagoFecha').value,
            folio_ticket: $('pagoFolio').value.trim(), observaciones: $('pagoObs').value.trim(),
        } });
        btn.disabled = false; btn.innerHTML = txt;
        if (!r.ok) return Swal.fire('No se registró el pago', msgError(r, 'Intenta de nuevo.'), 'error');
        modal('modalPago').hide();

        const d = r.data, p = d.pago, est = d.estado || {};
        const habilitadas = new Set(d.habilitadas_hoy || []);
        const abiertas = (d.semanas || []).map(s => ({ ...s, inmediata: habilitadas.has(s.semana) }));
        const errores = (d.errores_moodle || []).map(e => `<li>${esc(e)}</li>`).join('');
        Swal.fire({
            icon: errores ? 'warning' : 'success',
            title: 'Pago registrado',
            confirmButtonColor: 'var(--color-brand-700)',
            width: 640,
            html: `<div class="text-start" style="font-size: 0.875rem;">
                <div class="mb-2">Folio <b class="font-monospace">${esc(p.folio_ticket)}</b> · ${unidadesTxt(p.semanas)} · <b>${pesos(p.monto)}</b></div>
                ${unidadesHtml(abiertas)}
                <div class="pago-despues"><b>Ahora:</b> ${est.atraso > 0 ? `<span class="sem sem-${est.semaforo.color}">Debe ${unidadesTxt(est.atraso)}</span>` : '<span class="sem sem-VERDE">Al corriente</span>'}</div>
                ${errores ? `<div class="aviso aviso-error mt-2">El pago quedó guardado, pero Moodle no abrió todo:<ul class="mb-0">${errores}</ul>El sistema lo reintenta solo. Si urge, usa "Sincronizar con Moodle" en el menú del alumno.</div>` : ''}
            </div>`,
        });
        cargarAlumnos();
    };

    // ---------------------------------------------------------------- detalle
    window.abrirDetalle = async function (id) {
        $('detNombre').textContent = 'Cargando…';
        $('detSub').textContent = '';
        $('detEstado').innerHTML = '';
        $('detTabSemanas').innerHTML = $('detTabPagos').innerHTML = $('detTabActividades').innerHTML = '';
        detalleId = id; actividadesDe = null; actividadesData = null;
        cambiarTab(document.querySelector('#modalDetalle .tabs-plano button'));
        modal('modalDetalle').show();
        const r = await api(`/alumnos/${id}/detalle-online`);
        if (!r.ok) { $('detNombre').textContent = 'Error'; $('detTabSemanas').innerHTML = `<div class="aviso aviso-error">${esc(msgError(r, 'No se pudo cargar.'))}</div>`; return; }
        const d = r.data, e = d.estado, al = d.alumno;
        $('detNombre').textContent = al.nombreCompleto;
        $('detSub').textContent = `${al.numeroControl || 'ID ' + al.idAlumno} · Grupo ${d.grupo ? d.grupo.clave : 'sin asignar'} · Moodle: ${al.moodle_username || 'sin cuenta'}`;

        // Mismo resumen que el formulario de pago; si algo no se aplicó en Moodle, un solo aviso con la acción
        const conError = d.semanas.filter(s => s.estado === 'HABILITADA' && !s.moodle_sincronizado);
        $('modalDetalle').classList.toggle('especial', !!d.orden_especial);
        $('detEstado').innerHTML = (e.configurado ? `<div class="pg-resumen mb-0">${resumenPagoHtml({ grupo_inicio: d.grupo && d.grupo.fecha_inicio, orden_especial: d.orden_especial }, e)}</div>` : '')
            + (conError.length ? `<div class="aviso aviso-error mt-2 d-flex justify-content-between align-items-center gap-2 flex-wrap">
                <span>${unidadesTxt(conError.length)} pagada${conError.length === 1 ? '' : 's'} sin abrir en Moodle${conError[0].moodle_error ? `: ${esc(conError[0].moodle_error)}` : '.'}</span>
                <button type="button" class="btn-lite" onclick="sincronizarMoodle(${al.idAlumno})"><i class="ti ti-refresh"></i> Sincronizar con Moodle</button></div>` : '');

        if (!d.semanas.length) {
            $('detTabSemanas').innerHTML = `<div class="aviso">${esc(e.aviso || 'Sin calendario')}</div>`;
        } else {
            $('detTabSemanas').innerHTML = avanceHtml(d, e);
        }

        // "T1 · bloque 1 · Unidad 3" a partir de la semana interna (1-78)
        const pos = g => { const s = d.semanas.find(x => x.semana == g); return s ? `T${s.trimestre} · bloque ${s.bloque} · Unidad ${s.semana_bloque}` : ''; };
        $('detTabPagos').innerHTML = d.pagos.length ? `<table class="tabla-mini"><thead><tr><th>Fecha</th><th>Folio del ticket</th><th>Unidades</th><th class="num">Monto</th><th>Método</th><th>Registró</th></tr></thead><tbody>
            ${d.pagos.map(p => {
                const n = p.semana_desde ? p.semana_hasta - p.semana_desde + 1 : p.semanas_pagadas;
                const rango = p.semana_desde ? (n > 1 ? `${pos(p.semana_desde)} a ${pos(p.semana_hasta)}` : pos(p.semana_desde)) : 'Formato anterior';
                return `<tr><td>${esc(dmy(p.fecha_pago))}</td><td class="font-monospace">${esc(p.folio_ticket)}</td>
                    <td><b>${unidadesTxt(n || 0)}</b><span class="celda-sub">${esc(rango)}</span>${p.observaciones ? `<span class="celda-sub">${esc(p.observaciones)}</span>` : ''}</td>
                    <td class="num">${pesos(p.monto)}</td><td>${esc(METODOS[p.metodo_pago] || p.metodo_pago)}</td><td>${esc(p.registrado_por || '')}</td></tr>`;
            }).join('')}
            </tbody></table>` : '<div class="ayuda">Sin pagos registrados.</div>';
    };

    // ---------------------------------------------------------------- actividades en Moodle
    // Se consulta a Moodle solo al abrir la pestaña (tarda unos segundos); no se guarda en el sistema.
    let detalleId = null, actividadesDe = null, actividadesData = null;
    window.cargarActividades = async function (forzar) {
        if (!detalleId || (actividadesDe === detalleId && !forzar)) return;
        const id = detalleId;
        actividadesDe = id;
        const cont = $('detTabActividades');
        cont.innerHTML = '<div class="ayuda py-3"><span class="spinner-border spinner-border-sm me-2"></span>Consultando entregas y calificaciones en Moodle…</div>';
        const r = await api(`/alumnos/${id}/actividades-online`);
        if (detalleId !== id) return;
        if (!r.ok) {
            actividadesDe = null;
            cont.innerHTML = `<div class="aviso aviso-error">${esc(msgError(r, 'No se pudo consultar Moodle.'))}</div>`;
            return;
        }
        actividadesData = r.data;
        cont.innerHTML = actividadesHtml(r.data);
    };

    // Calificación baja: menos de 60 sobre 100 (o su equivalente si la actividad se califica sobre otro máximo)
    const CALIF_MINIMA = 60;
    const reprobada = a => a.calificacion != null && a.calificacion * 100 / (Number(a.calificacion_max) || 100) < CALIF_MINIMA;
    const notaCorta = a => `${Number(a.calificacion)}/${Number(a.calificacion_max) || 100}`;

    // Por materia, en unidades abiertas: lo que le falta entregar (tareas sin entregar o en borrador, cuestionarios
    // sin calificación) y en qué salió con calificación baja
    function faltantes(d) {
        return d.cursos.map(c => {
            const abiertas = c.unidades.filter(u => u.abierta);
            return {
                curso: c.curso,
                items: abiertas.flatMap(u => u.actividades.filter(a => a.calificacion == null
                    && (a.entrega === 'SIN_ENTREGAR' || a.entrega === 'BORRADOR' || (a.entrega == null && a.tipo === 'Cuestionario')))
                    .map(a => ({ unidad: u.unidad, nombre: a.nombre, borrador: a.entrega === 'BORRADOR' }))),
                bajas: abiertas.flatMap(u => u.actividades.filter(reprobada).map(a => ({ unidad: u.unidad, nombre: a.nombre, nota: notaCorta(a) }))),
            };
        }).filter(c => c.items.length || c.bajas.length);
    }

    window.mensajeFaltantes = async function () {
        const d = actividadesData;
        if (!d) return;
        const al = alumnos.find(x => x.idAlumno == detalleId) || {};
        const pend = faltantes(d);
        if (!pend.length) {
            Swal.fire({ icon: 'success', title: 'Sin pendientes', text: 'En sus unidades abiertas no le falta ninguna entrega ni tiene calificaciones bajas.', confirmButtonColor: 'var(--color-brand-700)' });
            return;
        }
        const pila = ((al.nombre || '').trim().split(/\s+/)[0] || '').toLowerCase();
        const nombre = pila.charAt(0).toUpperCase() + pila.slice(1);
        const total = pend.reduce((s, c) => s + c.items.length, 0);
        const totalBajas = pend.reduce((s, c) => s + c.bajas.length, 0);
        const borradores = pend.some(c => c.items.some(i => i.borrador));
        const intro = [total ? `te ${total === 1 ? 'falta 1 actividad' : `faltan ${total} actividades`} por entregar` : '',
            totalBajas ? `${totalBajas === 1 ? 'tienes 1 actividad' : `tienes ${totalBajas} actividades`} con calificación menor a ${CALIF_MINIMA}` : ''].filter(Boolean).join(' y ');
        const texto = [
            `Hola ${nombre}, te escribimos de Control Escolar del Bachillerato Tecnológico Interamericano.`,
            `Revisamos tu avance en Moodle y ${intro}:`,
            '',
            ...pend.flatMap(c => [`*${c.curso}*`,
                ...(c.items.length && c.bajas.length ? ['Te falta entregar:'] : []),
                ...c.items.map(i => `• Unidad ${i.unidad}: ${i.nombre}${i.borrador ? ' (la subiste pero falta darle *Enviar*)' : ''}`),
                ...(c.bajas.length ? [`Calificación menor a ${CALIF_MINIMA}:`] : []),
                ...c.bajas.map(i => `• Unidad ${i.unidad}: ${i.nombre} — ${i.nota}`), '']),
            borradores ? 'Las que dicen "falta darle Enviar" ya tienen tu archivo; solo entra a la actividad y presiona el botón Enviar para que tu profesor la pueda calificar.' : null,
            borradores ? '' : null,
            totalBajas ? 'En las de calificación baja revisa los comentarios de tu profesor en Moodle y pregúntale si puedes mejorarlas.' : null,
            totalBajas ? '' : null,
            total ? 'Te recomendamos entregar lo pendiente lo antes posible. Si tienes alguna duda o problema, con gusto te apoyamos.'
                : 'Si tienes alguna duda o problema, con gusto te apoyamos.',
        ].filter(l => l !== null).filter((l, i, arr) => !(l === '' && arr[i - 1] === '')).join('\n');

        const tel = String(al.celularAlumno || '').replace(/\D/g, '');
        const r = await Swal.fire({
            title: 'Resumen de actividades',
            width: 640,
            html: `<div class="text-start" style="font-size: 0.85rem;">
                <div class="mb-2">${tel.length >= 10 ? `Se enviará a <b>${esc(al.celularAlumno)}</b>. Puedes editar el mensaje antes de abrir WhatsApp.` : '<span class="text-danger">El alumno no tiene celular capturado: copia el mensaje y envíalo tú.</span>'}</div>
                <textarea id="waTexto" class="campo w-100" rows="14" style="height: auto; font-size: 0.82rem; line-height: 1.4;">${esc(texto)}</textarea></div>`,
            showCancelButton: true, showDenyButton: true,
            confirmButtonText: '<i class="ti ti-brand-whatsapp"></i> Abrir WhatsApp', denyButtonText: '<i class="ti ti-copy"></i> Copiar',
            cancelButtonText: 'Cerrar', confirmButtonColor: '#16A34A', denyButtonColor: '#475569', reverseButtons: true,
            didOpen: () => { if (tel.length < 10) Swal.getConfirmButton().style.display = 'none'; },
            preConfirm: () => $('waTexto').value, preDeny: () => $('waTexto').value,
        });
        if (r.isConfirmed) {
            window.open(`https://wa.me/${tel.length === 10 ? '52' + tel : tel}?text=${encodeURIComponent(r.value)}`, '_blank', 'noopener');
        } else if (r.isDenied) {
            try { await navigator.clipboard.writeText(r.value); Swal.fire({ icon: 'success', title: 'Mensaje copiado', timer: 1400, showConfirmButton: false }); }
            catch (e) { Swal.fire('No se pudo copiar', 'Selecciona el texto y cópialo manualmente.', 'warning'); }
        }
    };

    function actividadesHtml(d) {
        const pend = faltantes(d).reduce((s, c) => s + c.items.length + c.bajas.length, 0);
        const recargar = `<div class="d-flex gap-2">${pend ? `<button type="button" class="btn-lite" style="border-color: #16A34A; color: #15803D;" onclick="mensajeFaltantes()" title="Actividades sin entregar y con calificación menor a ${CALIF_MINIMA}"><i class="ti ti-brand-whatsapp"></i> Enviar pendientes (${pend})</button>` : ''}
            <button type="button" class="btn-lite" onclick="cargarActividades(true)"><i class="ti ti-refresh"></i> Actualizar</button></div>`;
        if (!d.cursos.length) return `<div class="d-flex justify-content-between align-items-center gap-2 mb-2"><div class="ayuda">Todavía no tiene unidades abiertas.</div>${recargar}</div>`;
        const nota = a => a.calificacion == null ? '' : `<span${reprobada(a) ? ' class="text-danger"' : ''}>${esc(a.calificacion_txt || a.calificacion)}</span>` + (a.calificacion_max ? ` <span class="text-muted fw-normal">/ ${Number(a.calificacion_max)}</span>` : '');
        // Estado de una actividad: calificada (o con calificación baja), entregada sin calificar, borrador o sin entregar
        const estado = (a, abierta) => {
            if (reprobada(a)) return ['falta', `Menor a ${CALIF_MINIMA}`];
            if (a.calificacion != null) return ['ok', 'Calificada'];
            if (a.entrega === 'ENTREGADA') return ['entregada', 'Entregada, sin calificar'];
            if (a.entrega === 'BORRADOR') return ['borrador', 'Borrador (no la envió)'];
            if (a.entrega === 'SIN_ENTREGAR') return abierta ? ['falta', 'Sin entregar'] : ['gris', 'Sin abrir'];
            return abierta ? ['gris', 'Sin calificar'] : ['gris', 'Sin abrir'];
        };
        let html = `<div class="d-flex justify-content-between align-items-center gap-2 mb-2"><div class="ayuda">Consultado en Moodle ahora (cuenta ${esc(d.moodle_username || '')}). Solo materias con unidades abiertas.</div>${recargar}</div>`;
        let trim = null;
        d.cursos.forEach(c => {
            if (c.trimestre !== trim) { trim = c.trimestre; html += `<div class="pg-titulo mt-2">${trim}° trimestre</div>`; }
            const acts = c.unidades.filter(u => u.abierta).flatMap(u => u.actividades);
            const entregadas = acts.filter(a => a.calificacion != null || a.entrega === 'ENTREGADA').length;
            const bajas = acts.filter(reprobada).length;
            html += `<div class="act-curso"><div class="act-cab"><b>${esc(c.curso)}</b>
                <span>${c.unidades_abiertas} de ${c.total_unidades} unidades abiertas${acts.length ? ` · ${entregadas} de ${acts.length} actividades entregadas` : ''}${bajas ? ` · <b class="text-danger">${bajas} menor${bajas === 1 ? '' : 'es'} a ${CALIF_MINIMA}</b>` : ''}</span></div>`;
            if (c.error) { html += `<div class="aviso aviso-error m-2">${esc(c.error)}</div></div>`; return; }
            let filas = '';
            c.unidades.forEach(u => {
                if (!u.abierta) {
                    filas += `<tr class="cerrada"><td class="u">Unidad ${u.unidad}</td><td colspan="3">Sin abrir${u.actividades.length ? ` · ${u.actividades.length} actividad${u.actividades.length === 1 ? '' : 'es'}` : ''}</td></tr>`;
                    return;
                }
                if (!u.actividades.length) {
                    filas += `<tr><td class="u">Unidad ${u.unidad}</td><td colspan="3" class="text-muted">No se encontraron actividades de esta unidad en Moodle.</td></tr>`;
                    return;
                }
                u.actividades.forEach((a, i) => {
                    const [cls, txt] = estado(a, true);
                    const tip = [a.fecha_entrega ? `Enviada el ${dmyh(a.fecha_entrega)}` : '', a.fecha_calificacion ? `Calificada el ${dmyh(a.fecha_calificacion)}` : ''].filter(Boolean).join('\n');
                    filas += `<tr>${i === 0 ? `<td class="u" rowspan="${u.actividades.length}">Unidad ${u.unidad}</td>` : ''}
                        <td>${a.url ? `<a href="${esc(a.url)}" target="_blank" rel="noopener">${esc(a.nombre)}</a>` : esc(a.nombre)} <span class="celda-sub d-inline">${esc(a.tipo || '')}</span></td>
                        <td><span class="act-chip ${cls}" title="${esc(tip)}">${txt}</span></td>
                        <td class="act-nota">${nota(a) || '<span class="text-muted fw-normal">—</span>'}</td></tr>`;
                });
            });
            html += `<table class="act-tabla"><thead><tr><th>Unidad</th><th>Actividad</th><th>Entrega</th><th>Calificación</th></tr></thead><tbody>${filas}</tbody></table>`;
            if (c.sin_unidad && c.sin_unidad.length) {
                html += `<div class="ayuda px-3 py-2">Fuera de las unidades: ${c.sin_unidad.map(a => esc(a.nombre) + (a.calificacion != null ? ` (${esc(String(a.calificacion_txt || a.calificacion))})` : '')).join(', ')}</div>`;
            }
            if (c.avisos && c.avisos.length) html += `<div class="aviso m-2">${c.avisos.map(esc).join('<br>')}</div>`;
            html += '</div>';
        });
        return html;
    }

    const METODOS = { EFECTIVO: 'Efectivo', TRANSFERENCIA: 'Transferencia', DEPOSITO: 'Depósito', TARJETA: 'Tarjeta', MIGRACION: 'Antes del sistema' };

    // Avance como tabla por bloque: una fila por materia (curso de Moodle) y una columna por unidad.
    // Cada cuadro dice su estado; no hace falta leyenda.
    function avanceHtml(d, e) {
        const ub = e.ubicacion;
        const desde = e.trimestre_inicio || 1;
        // Estado de una unidad en un curso. El error de Moodle trae el nombre de cada curso que falló.
        const celda = (s, curso, cursos) => {
            if (s.estado === 'HABILITADA') {
                if (s.moodle_sincronizado) return ['abierta', '<i class="ti ti-check"></i> Abierta'];
                const err = s.moodle_error || '';
                const nombra = cursos.some(c => err.includes(c));
                return (!nombra || err.includes(curso)) ? ['error', '<i class="ti ti-alert-triangle"></i> Falta Moodle'] : ['abierta', '<i class="ti ti-check"></i> Abierta'];
            }
            if (s.estado === 'EN_ESPERA') return ['espera', '<i class="ti ti-clock"></i> Se abre ' + dmy(s.se_abre || s.inicio).slice(0, 5)];
            if (s.estado === 'ADEUDO') return ['debe', '<i class="ti ti-alert-circle"></i> Debe'];
            if (s.estado === 'NO_APLICA') return ['na', '—'];
            return ['pagar', 'Por pagar'];
        };
        const especial = !!d.orden_especial;
        let html = '';
        for (let t = desde; t <= 6; t++) {
            html += `<div class="det-trim"><div class="pg-titulo">${t}° trimestre</div>`;
            (d.plan_bloques || []).filter(b => b.trimestre == t).forEach(b => {
                const del = d.semanas.filter(s => s.trimestre == t && s.bloque == b.bloque);
                const enGrupo = ub && ub.trimestre == t && ub.bloque == b.bloque;
                // Bloque sin nada que mostrar: una sola línea en lugar de cuadros vacíos
                if (!enGrupo && del.every(s => s.estado === 'PENDIENTE' || s.estado === 'NO_APLICA')) {
                    const n = del.filter(s => s.estado === 'PENDIENTE').length;
                    html += `<div class="det-bloque det-compacto"><div>Bloque ${b.bloque} — <b>${esc(lista(b.cursos))}</b></div><span>${n ? unidadesTxt(n) + ' por pagar' : 'Antes de su ingreso'}</span></div>`;
                    return;
                }
                const cursos = b.cursos.length ? b.cursos : ['Sin cursos configurados'];
                const toca = enGrupo ? Number(ub.semana_bloque) : 0;
                // Progreso y estado del bloque
                const abiertas = del.filter(s => s.estado === 'HABILITADA').length;
                const aplica = del.filter(s => s.estado !== 'NO_APLICA').length;
                const debe = del.some(s => s.estado === 'ADEUDO');
                const espera = del.some(s => s.estado === 'EN_ESPERA');
                const chip = debe ? '<span class="av-chip debe">Con adeudo</span>'
                    : aplica && abiertas === aplica ? '<span class="av-chip fin"><i class="ti ti-check"></i> Terminado</span>'
                    : abiertas || espera ? '<span class="av-chip curso">En curso</span>'
                    : '<span class="av-chip espera">Por pagar</span>';
                const pct = aplica ? Math.round(abiertas * 100 / aplica) : 0;

                // Siempre 5 columnas: los bloques de 4 unidades dejan la quinta vacía y todo queda alineado
                const cols = Array.from({ length: 5 }, (_, i) => del.find(s => s.semana_bloque == i + 1) || null);
                let grid = '<div></div>' + cols.map((s, i) => s
                    ? `<div class="av-h${toca === i + 1 ? ' toca' : ''}" title="${toca === i + 1 ? (especial ? 'La unidad que le toca' : 'La unidad en la que va su grupo') : ''}">Unidad ${i + 1}${toca === i + 1 ? (especial ? ' · le toca' : ' · su grupo') : ''}</div>`
                    : '<div></div>').join('');
                cursos.forEach(curso => {
                    grid += `<div class="av-mat">${esc(curso)}</div>` + cols.map((s, i) => {
                        if (!s) return '<div class="av-u vacia"></div>';
                        const [cls, txt] = celda(s, curso, b.cursos);
                        const tip = [`${curso} · Unidad ${s.semana_bloque}`, s.fecha_pago ? `Pagada el ${dmy(s.fecha_pago)}` : '',
                            s.fecha_limite ? `Entrega hasta ${dmyh(s.fecha_limite)}` : '', cls === 'error' && s.moodle_error ? `Moodle: ${s.moodle_error}` : ''].filter(Boolean).join('\n');
                        return `<div class="av-u ${cls}${toca === i + 1 ? ' toca' : ''}" title="${esc(tip)}">${txt}</div>`;
                    }).join('');
                });
                html += `<div class="av-bloque${enGrupo ? ' actual' : ''}">
                    <div class="av-cab"><span class="av-num">Bloque ${b.bloque}</span><span class="av-titulo">${esc(lista(b.cursos))}</span>
                        <span class="av-prog">${abiertas} de ${aplica} abiertas<span class="av-barra"><i style="width: ${pct}%;"></i></span></span>${chip}</div>
                    <div class="av-grid">${grid}</div></div>`;
            });
            html += '</div>';
        }
        return html;
    }

    // ---------------------------------------------------------------- Moodle manual
    window.sincronizarMoodle = async function (id) {
        Swal.fire({ title: 'Sincronizando con Moodle…', allowOutsideClick: false, didOpen: () => Swal.showLoading() });
        const r = await api(`/alumnos/${id}/sincronizar-moodle`, { method: 'POST' });
        Swal.fire(r.ok ? 'Listo' : 'No se completó', r.ok ? `Cuenta ${r.data.moodle_username || ''} y semanas habilitadas aplicadas en Moodle.` : msgError(r, 'Error en Moodle.'), r.ok ? 'success' : 'error');
        cargarAlumnos();
    };

    window.suspensionMoodle = async function (id, accion) {
        const a = alumnos.find(x => x.idAlumno == id);
        const c = await Swal.fire({
            title: accion === 'suspender' ? '¿Suspender la cuenta de Moodle?' : '¿Reactivar la cuenta de Moodle?',
            text: accion === 'suspender' ? `${a ? a.nombreCompleto : ''} no podrá entrar a Moodle hasta que la reactives. No es automático por adeudo.` : '',
            icon: 'question', showCancelButton: true, confirmButtonText: accion === 'suspender' ? 'Suspender' : 'Reactivar',
            cancelButtonText: 'Cancelar', confirmButtonColor: 'var(--color-brand-700)',
        });
        if (!c.isConfirmed) return;
        const r = await api(`/alumnos/${id}/toggle-suspension-moodle`, { method: 'POST', body: { accion } });
        Swal.fire(r.ok ? 'Listo' : 'No se completó', r.ok ? r.data.message : msgError(r, 'Error en Moodle.'), r.ok ? 'success' : 'error');
    };

    // Regresa al alumno a presencial en su mismo grupo y suspende su cuenta de Moodle; pagos e historial se conservan
    window.quitarDeOnline = async function (id) {
        const a = alumnos.find(x => x.idAlumno == id);
        const c = await Swal.fire({
            title: '¿Quitar de online?',
            html: `<div class="text-start" style="font-size: 0.875rem;">
                <b>${esc(a ? a.nombreCompleto : '')}</b> regresa a presencial en su grupo${a && a.grupo ? ` <b>${esc(a.grupo)}</b>` : ''}
                y se suspende su cuenta de Moodle.<br><br>
                Sus pagos e historial se conservan. Deja de aparecer en esta lista.</div>`,
            icon: 'warning', showCancelButton: true, confirmButtonText: 'Sí, quitar de online',
            cancelButtonText: 'Cancelar', confirmButtonColor: '#DC2626', reverseButtons: true, focusCancel: true,
        });
        if (!c.isConfirmed) return;
        const r = await api(`/alumnos/${id}/modalidad-presencial`, { method: 'POST' });
        if (!r.ok) return Swal.fire('No se completó', msgError(r, 'No se pudo quitar de online.'), 'error');
        const aviso = r.data.aviso_moodle ? `<br><br><span class="text-danger">No se pudo suspender la cuenta de Moodle: ${esc(String(r.data.aviso_moodle))}. Suspéndela desde Moodle.</span>` : '';
        Swal.fire({ title: 'Listo', html: `Regresó a presencial.${aviso}`, icon: r.data.aviso_moodle ? 'warning' : 'success' });
        cargarAlumnos();
    };

    // ---------------------------------------------------------------- configuración
    async function cargarConfig() {
        const r = await api('/online/configuracion');
        if (!r.ok) throw new Error(msgError(r, 'No se pudo cargar la configuración.'));
        config = r.data;
        return config;
    }

    window.abrirConfiguracion = async function () {
        modal('modalConfig').show();
        $('cfgGruposLista').innerHTML = 'Cargando…';
        try { await cargarConfig(); } catch (e) { $('cfgGruposLista').innerHTML = `<div class="aviso aviso-error">${esc(e.message)}</div>`; return; }
        $('cfgPlan').innerHTML = config.planes.map(p => `<option value="${p.id}">${esc(p.nombre)}</option>`).join('');
        $('cfgPlan').hidden = config.planes.length < 2;
        renderGrupos();
        renderBloques();
    };

    function renderGrupos() {
        const g = config.grupos || [];
        const variosPlanes = config.planes.length > 1;
        const planTxt = id => (config.planes.find(p => p.id == id) || {}).nombre || '-';
        // Primero los grupos con ingreso abierto, luego por la fecha en que abren; al final los que ya no admiten.
        const orden = x => x.ventana.permitido ? '0' : x.ventana.abre ? '1' + x.ventana.abre : '2';
        const filas = [...g].sort((a, b) => orden(a).localeCompare(orden(b)));
        const vaEn = x => {
            if (x.semana_actual == null) return '<span class="text-muted">Sin fecha de inicio</span>';
            if (x.semana_actual < 1) return `Aún no inicia<span class="celda-sub">inicia el ${esc(dmy(x.fecha_inicio))}</span>`;
            if (!x.trimestre_actual) return '<span class="text-muted">Concluido</span>';
            return `<b>${x.trimestre_actual}° trimestre</b><span class="celda-sub">termina el ${esc(dmy(x.fin_trimestre))}</span>`;
        };
        const ingreso = x => {
            const v = x.ventana;
            if (v.permitido) return `<span style="color:#15803D; font-weight:700;">Abierto ahora</span>
                <span class="celda-sub">empieza el ${v.trimestre}° trimestre el ${esc(dmy(v.inicio))}</span>`;
            if (v.abre) return `<b>Desde el ${esc(dmy(v.abre))}</b>
                <span class="celda-sub">empieza el ${v.trimestre}° trimestre el ${esc(dmy(v.inicio))}</span>`;
            return `<span class="text-muted" title="${esc(v.mensaje)}">No admite ingreso</span>`;
        };
        $('cfgGruposLista').innerHTML = g.length ? `<table class="tabla-mini"><thead><tr>
                <th>Grupo</th><th>Va en</th><th>Alumnos</th><th>Ingreso a online</th>${variosPlanes ? '<th>Plan de bloques</th>' : ''}</tr></thead><tbody>
            ${filas.map(x => `<tr>
                <td><b>${esc(x.clave)}</b></td>
                <td>${vaEn(x)}</td>
                <td>${x.alumnos_presencial} presenciales<span class="celda-sub">${x.alumnos_online} online</span></td>
                <td>${ingreso(x)}</td>
                ${variosPlanes ? `<td><select class="campo" style="height:32px; min-width:150px;" onchange="cambiarPlanGrupo(${x.id}, this)">
                        <option value="">Plan base (${esc(planTxt(config.planes[0].id))})</option>
                        ${config.planes.map(p => `<option value="${p.id}" ${x.id_plan_online == p.id ? 'selected' : ''}>${esc(p.nombre)}</option>`).join('')}</select></td>` : ''}
            </tr>`).join('')}
            </tbody></table>` : '<div class="aviso">No hay grupos BGNE activos.</div>';
    }

    window.cambiarPlanGrupo = async function (id, sel) {
        const r = await api(`/online/grupos/${id}/plan`, { method: 'PUT', body: { id_plan: sel.value } });
        if (!r.ok) { Swal.fire('No se cambió', msgError(r, 'Error.'), 'error'); await cargarConfig(); renderGrupos(); return; }
        Swal.fire({ icon: 'success', title: 'Plan del grupo actualizado', timer: 1300, showConfirmButton: false });
    };

    // Cursos de Moodle por trimestre. Las unidades por bloque (5 + 4 + 4) son fijas y solo se muestran.
    // borradores: lo escrito y aún no guardado; erroresCurso: error del último guardado (validación o Moodle).
    const borradores = {};
    const erroresCurso = {};

    function planCfg() {
        return config.planes.find(p => p.id == $('cfgPlan').value) || config.planes[0];
    }

    function valorCurso(c) {
        return c.id in borradores ? borradores[c.id] : String(c.moodle_course_id || '');
    }

    function estadoCurso(c) {
        if (valorCurso(c) !== String(c.moodle_course_id || '')) return { cls: '', icono: 'ti-pencil', txt: 'Sin guardar' };
        if (erroresCurso[c.id]) return { cls: 'error', icono: 'ti-alert-triangle', txt: erroresCurso[c.id] };
        if (!c.moodle_course_id) return { cls: 'falta', icono: 'ti-circle-x', txt: 'Sin curso de Moodle' };
        return { cls: 'ok', icono: 'ti-circle-check', txt: 'Listo' };
    }

    window.renderBloques = function () {
        const plan = planCfg();
        if (!plan) { $('cfgBloques').innerHTML = '<div class="aviso">No hay planes.</div>'; return; }
        $('cfgTrimTabs').innerHTML = [1, 2, 3, 4, 5, 6].map(t => `<button type="button" class="${t === trimCfg ? 'activo' : ''}" onclick="verTrimestreCfg(${t})">${t}° trim.</button>`).join('');
        const bloques = plan.bloques.filter(b => b.trimestre == trimCfg);
        $('cfgBloques').innerHTML = bloques.map(b => `
            <div class="bloque-conf">
                <div class="bloque-conf-head">
                    <b style="font-size: 0.8125rem;">Bloque ${b.bloque} · ${b.semanas} unidades</b>
                </div>
                ${b.cursos.map(c => `
                    <div class="curso-conf">
                        <div style="font-size: 0.8rem;"><b>${esc(c.nombre)}</b>
                            ${c.materias.length > 1 ? `<span class="celda-sub">Un solo curso para: ${esc(c.materias.map(m => m.nombre).join(' y '))}</span>` : ''}</div>
                        <input type="number" min="2" class="campo font-monospace" style="height: 32px;" id="curso${c.id}" value="${esc(valorCurso(c))}"
                               placeholder="Nº de curso" aria-label="Número del curso en Moodle" oninput="editarCurso(${c.id}, this.value)">
                        <span id="estado${c.id}"></span>
                    </div>`).join('') || '<div class="curso-conf"><span class="ayuda">Este bloque no tiene cursos.</span></div>'}
            </div>`).join('');
        pintarEstados();
    };

    function pintarEstados() {
        const cursos = planCfg().bloques.filter(b => b.trimestre == trimCfg).flatMap(b => b.cursos);
        cursos.forEach(c => {
            const e = estadoCurso(c);
            $('estado' + c.id).innerHTML = `<span class="curso-estado ${e.cls}"><i class="ti ${e.icono}"></i><span>${esc(e.txt)}</span></span>`;
        });
        const listos = cursos.filter(c => estadoCurso(c).cls === 'ok').length;
        $('cfgAvance').textContent = cursos.length ? `${listos} de ${cursos.length} cursos listos` : '';
    }

    window.editarCurso = function (id, valor) {
        borradores[id] = valor.trim();
        pintarEstados();
    };

    window.verTrimestreCfg = function (t) { trimCfg = t; renderBloques(); };

    // Guarda los cursos del trimestre: los que cambiaron y los que ya tienen número (así se crean
    // en Moodle los grupos Unidad_1..N que falten). Los vacíos que nunca se capturaron se saltan.
    window.guardarTrimestre = async function () {
        const cursos = planCfg().bloques.filter(b => b.trimestre == trimCfg).flatMap(b => b.cursos);
        const aGuardar = cursos.filter(c => valorCurso(c) !== String(c.moodle_course_id || '') || c.moodle_course_id);
        if (!aGuardar.length) return Swal.fire('Nada que guardar', 'Captura el número de curso de Moodle de al menos una materia.', 'info');

        const btn = $('btnGuardarTrim');
        btn.disabled = true;
        btn.innerHTML = '<i class="ti ti-loader-2"></i> Guardando…';
        let conError = 0;
        for (const c of aGuardar) {
            const valor = valorCurso(c);
            const r = await api(`/online/cursos/${c.id}`, { method: 'PUT', body: { moodle_course_id: valor } });
            if (!r.ok) {
                erroresCurso[c.id] = msgError(r, 'No se guardó.');
                conError++;
                continue;
            }
            c.moodle_course_id = valor ? parseInt(valor) : null;
            delete borradores[c.id];
            erroresCurso[c.id] = r.data.moodle_error || null;
            if (r.data.moodle_error) conError++;
        }
        btn.disabled = false;
        btn.innerHTML = '<i class="ti ti-device-floppy"></i> Guardar trimestre';
        renderBloques();
        if (conError) Swal.fire('Guardado con avisos', `${conError} curso(s) tienen un aviso. Revísalo junto a cada materia.`, 'warning');
        else Swal.fire({ icon: 'success', title: 'Trimestre guardado', timer: 1300, showConfirmButton: false });
    };

    window.habilitarAhora = async function () {
        const btn = $('btnHabilitar');
        btn.disabled = true;
        $('cfgProcesoRes').innerHTML = 'Ejecutando…';
        const r = await api('/online/habilitar-semanas', { method: 'POST' });
        btn.disabled = false;
        if (!r.ok) { $('cfgProcesoRes').innerHTML = `<div class="aviso aviso-error">${esc(msgError(r, 'Error.'))}</div>`; return; }
        const d = r.data;
        $('cfgProcesoRes').innerHTML = `<div class="aviso aviso-info">Alumnos revisados: <b>${d.alumnos}</b>. Semanas habilitadas: <b>${d.semanas_habilitadas}</b>.
            ${d.con_error.length ? `<br>Con error en Moodle: ${d.con_error.map(x => `ID ${x.idAlumno} (${esc(x.errores.join(' '))})`).join('; ')}` : ''}</div>`;
        cargarAlumnos();
    };

    // ---------------------------------------------------------------- integrar alumno
    let integracionPermitida = false;

    window.abrirModalIntegrarAlumno = async function () {
        $('formIntegrar').reset();
        tipoInt = 'nuevo';
        cambiarAlumno();
        modal('modalIntegrar').show();
    };

    // Consulta a la API si el grupo del alumno permite hoy el cambio y en qué trimestre iniciaría
    async function revisarIntegracion(id) {
        integracionPermitida = false;
        $('btnIntegrar').disabled = true;
        $('intVentana').innerHTML = '<div class="ayuda">Revisando las fechas de su grupo…</div>';
        const r = await api(`/alumnos/${encodeURIComponent(id)}/integracion-online`);
        if (!r.ok) { $('intVentana').innerHTML = `<div class="aviso aviso-error">${esc(msgError(r, 'No se pudo revisar.'))}</div>`; return; }
        const d = r.data, v = d.ventana;
        if (d.grupo) $('intDiaPago').value = d.grupo.dia_clase === 'DOMINGO' ? 'DOMINGO' : 'SABADO';
        $('intInfo').textContent = `${d.alumno.numeroControl || 'Sin matrícula'}, grupo ${d.grupo ? d.grupo.clave : 'sin asignar'}. Usuario de Moodle: ${d.alumno.moodle_username}`;
        integracionPermitida = !!v.permitido;
        // Alumno que ya cursaba online antes del sistema: se migra con lo que ya lleva
        migData = d.migracion || null;
        usuarioPropuesto = d.alumno.moodle_username || '';
        $('migUsuario').value = '';
        $('migUsuarioRes').innerHTML = '';
        usuarioVerificado = null;
        cuentaMoodle('si');
        $('migTrim').value = '1';
        $('migUnidades').value = 0;
        $('migBloques').innerHTML = '';
        tipoIntegracion(d.alumno.modalidad_estudio === 'ONLINE' ? 'migrar' : tipoInt);
        $('intVentana').innerHTML = v.permitido
            ? `<div class="aviso aviso-info"><b>Inicia en online el ${v.trimestre}° trimestre (semana ${v.semana_inicio} de 78) el ${esc(dmy(v.inicio))}.</b><br>${esc(v.mensaje)}</div>`
            : `<div class="aviso aviso-error"><b>Todavía no se puede pasar a online.</b><br>${esc(v.mensaje)}</div>`;
    }

    let tBusca = null;
    window.buscarAlumnos = function (val) {
        clearTimeout(tBusca);
        const lista = $('intResultados');
        if ((val || '').trim().length < 2) { lista.style.display = 'none'; return; }
        tBusca = setTimeout(async () => {
            const r = await api(`/online/buscar-presenciales?search=${encodeURIComponent(val.trim())}`);
            const al = (r.data && r.data.alumnos) || [];
            lista.style.display = 'block';
            lista.innerHTML = al.length ? al.map((a, i) => `<button type="button" class="list-group-item list-group-item-action" style="border-radius:0; font-size:0.8125rem;" data-i="${i}">
                <b>${esc([a.nombre, a.apPaterno, a.apMaterno].join(' '))}</b>
                <span class="celda-sub">${esc(a.numeroControl || 'Sin matrícula')}, ${esc(a.grupo || 'sin grupo')}, ${a.modalidad_estudio === 'ONLINE' ? 'ya está en online' : 'presencial'}</span></button>`).join('')
                : '<div class="list-group-item text-muted" style="font-size:0.8125rem;">Sin resultados</div>';
            lista.querySelectorAll('button[data-i]').forEach(b => b.onclick = () => seleccionarAlumno(al[b.dataset.i]));
        }, 300);
    };

    function seleccionarAlumno(a) {
        $('intIdAlumno').value = a.idAlumno;
        $('intNombre').textContent = [a.nombre, a.apPaterno, a.apMaterno].join(' ');
        $('intInfo').textContent = `${a.numeroControl || 'Sin matrícula'}, grupo ${a.grupo || '-'}`;
        $('intBuscarBox').style.display = 'none';
        $('intSeleccionado').style.display = 'block';
        $('intResultados').style.display = 'none';
        revisarIntegracion(a.idAlumno);
    }
    window.cambiarAlumno = function () {
        $('intIdAlumno').value = '';
        $('intBuscar').value = '';
        $('intBuscarBox').style.display = 'block';
        $('intSeleccionado').style.display = 'none';
        $('intResultados').style.display = 'none';
        $('intVentana').innerHTML = '';
        integracionPermitida = false;
        migData = null;
        tipoIntegracion(tipoInt);
    };

    // ---------------------------------------------------------------- migración (ya cursaba online)
    let tipoInt = 'nuevo', migData = null, migOnline = 0, tieneCuenta = 'si', usuarioVerificado = null, usuarioPropuesto = '';

    function actualizarBotonIntegrar() {
        // Si ya tiene cuenta, primero hay que verificar que su usuario existe en Moodle
        const cuentaOk = tieneCuenta === 'no' || (usuarioVerificado && usuarioVerificado.existe);
        $('btnIntegrar').disabled = tipoInt === 'migrar' ? !(migData && migData.permitido && cuentaOk && migOnline !== null) : !integracionPermitida;
    }

    window.cuentaMoodle = function (v) {
        tieneCuenta = v;
        document.querySelectorAll('[data-cuenta]').forEach(b => b.classList.toggle('activo', b.dataset.cuenta === v));
        $('migCuentaSi').style.display = v === 'si' ? '' : 'none';
        $('migCuentaNo').style.display = v === 'no' ? '' : 'none';
        $('migCrear').innerHTML = `Se crea su cuenta con el usuario <code>${esc(usuarioPropuesto || '-')}</code> y contraseña <code>Bti.${esc(usuarioPropuesto || '')}*</code>.`;
        actualizarBotonIntegrar();
    };

    window.cambioUsuarioMoodle = function () {
        usuarioVerificado = null;
        $('migUsuarioRes').innerHTML = '';
        actualizarBotonIntegrar();
    };

    window.verificarUsuarioMoodle = async function () {
        const u = $('migUsuario').value.trim();
        if (!u) { $('migUsuarioRes').innerHTML = '<span class="text-danger">Escribe su usuario.</span>'; return; }
        $('migUsuarioRes').textContent = 'Buscando en Moodle…';
        const r = await api(`/online/moodle/usuario?username=${encodeURIComponent(u)}`);
        if (!r.ok) { usuarioVerificado = null; $('migUsuarioRes').innerHTML = `<span class="text-danger">${esc(msgError(r, 'No se pudo consultar Moodle.'))}</span>`; actualizarBotonIntegrar(); return; }
        usuarioVerificado = r.data;
        $('migUsuarioRes').innerHTML = r.data.existe
            ? `<span class="text-success fw-semibold"><i class="ti ti-circle-check"></i> Existe: ${esc(r.data.nombre || u)}${r.data.correo ? ` · ${esc(r.data.correo)}` : ''}</span>${r.data.suspendido ? ' <span class="text-danger">(cuenta suspendida; se usará igual)</span>' : ''}`
            : '<span class="text-danger"><i class="ti ti-alert-circle"></i> No existe ese usuario en Moodle. Revisa cómo entra el alumno.</span>';
        actualizarBotonIntegrar();
    };

    window.tipoIntegracion = function (t) {
        tipoInt = t;
        const m = t === 'migrar';
        document.querySelectorAll('#intTipoBox .filtro-sem').forEach(b => b.classList.toggle('activo', b.dataset.tipo === t));
        const conAlumno = !!$('intIdAlumno').value;
        // Si su grupo no tiene calendario, en ambos casos se ve el motivo (intVentana)
        $('intVentana').style.display = !m || (conAlumno && !migData) ? '' : 'none';
        $('intMigrar').style.display = m && migData ? '' : 'none';
        $('intSubtitulo').textContent = m ? 'Se queda en su mismo grupo BGNE y se homologa lo que ya lleva cursado y pagado'
            : 'Se queda en su mismo grupo BGNE e inicia el siguiente trimestre desde la unidad 1';
        $('intTipoAyuda').textContent = m ? 'Para alumnos a los que se les abrían las unidades a mano antes del sistema.' : '';
        $('intPassBox').style.display = m ? 'none' : '';
        $('intAvisoNuevo').style.display = m ? 'none' : '';
        $('btnIntegrar').innerHTML = m ? '<i class="ti ti-check"></i> Migrar alumno' : '<i class="ti ti-check"></i> Integrar a online';
        if (m) renderMigracion(); else actualizarBotonIntegrar();
    };

    window.pasoMigracion = function (d) {
        const inp = $('migUnidades');
        inp.value = Math.max(0, Math.min(Number(inp.max) || 13, (parseInt(inp.value, 10) || 0) + d));
        renderMigracion();
    };

    // El alumno dice en qué trimestre empezó en online, con qué materias empezó ese trimestre y cuántos pagos lleva
    // en total. Los pagos se reparten en el orden en que cursa: su trimestre de inicio con su orden, los siguientes normal.
    window.renderMigracion = function () {
        if (!migData) return;
        const t = Number($('migTrim').value);
        const delTrim = tr => migData.bloques.filter(b => b.trimestre == tr).sort((x, y) => x.bloque - y.bloque);
        const bloques = delTrim(t);
        const marcado = document.querySelector('input[name="migBloque"]:checked');
        const inicio = marcado && bloques.some(b => b.bloque == marcado.value) ? Number(marcado.value) : 1;
        $('migBloques').innerHTML = bloques.map(b => `<label class="mig-op"><input type="radio" name="migBloque" value="${b.bloque}" ${b.bloque == inicio ? 'checked' : ''} onchange="renderMigracion()">
            <span><b>${esc(lista(b.cursos))}</b></span><small>${unidadesTxt(b.semanas)}</small></label>`).join('');

        // Orden en que cursa todo desde su trimestre de inicio
        const secuencia = [];
        for (let tr = t; tr <= 6; tr++) {
            const bs = delTrim(tr);
            const ord = tr === t ? [0, 1, 2].map(i => bs.find(b => b.bloque == (inicio - 1 + i) % 3 + 1)).filter(Boolean) : bs;
            secuencia.push(...ord);
        }
        // El total incluye los trimestres que cursó en presencial antes de pasar a online: esos se descuentan
        const previos = migData.bloques.filter(b => b.trimestre < t).reduce((s, b) => s + b.semanas, 0);
        const total = previos + (secuencia.reduce((s, b) => s + b.semanas, 0) || 13);
        const inp = $('migUnidades');
        inp.max = total;
        const nTotal = Math.max(0, Math.min(total, parseInt(inp.value, 10) || 0));
        if (inp.value !== '' && String(nTotal) !== inp.value) inp.value = nTotal;
        const n = Math.max(0, nTotal - previos);
        migOnline = nTotal >= previos ? n : null;

        let resto = n;
        const reparto = secuencia.map(b => { const abiertas = Math.min(resto, b.semanas); resto -= abiertas; return { b, abiertas }; });
        // Donde sube actividades ahora: el bloque de su último pago (sin pagos, el primero que cursa)
        const actual = n ? reparto.filter(x => x.abiertas > 0).pop() : null;
        const trimActual = actual ? actual.b.trimestre : t;
        const siguiente = reparto.find(x => x.abiertas < x.b.semanas);

        // Trimestres anteriores ya terminados: una línea cada uno. El trimestre en que va: una fila por materia.
        let filas = '';
        for (let tr = 1; tr < t; tr++) {
            const u = migData.bloques.filter(b => b.trimestre == tr).reduce((s, b) => s + b.semanas, 0);
            filas += `<tr class="bloque-ini"><td><b>${tr}° trimestre</b><span class="celda-sub">En presencial</span></td>
                <td class="text-muted">—</td><td style="white-space: nowrap;"><b>${u}</b> pagos</td><td class="mig-est hecha">Terminado en presencial</td></tr>`;
        }
        for (let tr = t; tr < trimActual; tr++) {
            const del = reparto.filter(x => x.b.trimestre === tr);
            const u = del.reduce((s, x) => s + x.b.semanas, 0);
            filas += `<tr class="bloque-ini"><td><b>${tr}° trimestre</b><span class="celda-sub">${del.reduce((s, x) => s + x.b.cursos.length, 0)} materias</span></td>
                <td>Sí</td><td style="white-space: nowrap;"><b>${u}</b> de ${u}</td><td class="mig-est hecha">Terminado</td></tr>`;
        }
        filas += reparto.filter(x => x.b.trimestre === trimActual).map(x => {
            const { b, abiertas } = x;
            let est, cls;
            if (x === actual && abiertas < b.semanas) { est = `Va en la Unidad ${abiertas} (le falta${b.semanas - abiertas > 1 ? 'n' : ''} ${b.semanas - abiertas})`; cls = 'ahora'; }
            else if (abiertas === b.semanas) { est = x === actual ? `Termina con la Unidad ${abiertas}` : 'Terminada'; cls = x === actual ? 'ahora' : 'hecha'; }
            else { est = 'Todavía no'; cls = 'despues'; }
            return b.cursos.map((c, i) => `<tr class="${i === 0 ? 'bloque-ini' : ''} ${cls === 'ahora' ? 'ahora' : ''}">
                <td>${esc(c)}</td>
                <td>${abiertas ? 'Sí' : '<span class="text-muted">No</span>'}</td>
                <td style="white-space: nowrap;">${abiertas ? `<b>${abiertas}</b> de ${b.semanas}` : `<span class="text-muted">0 de ${b.semanas}</span>`}</td>
                <td class="mig-est ${cls}">${est}</td></tr>`).join('');
        }).join('');
        const sig = siguiente
            ? `${siguiente.b.trimestre !== trimActual ? `el ${siguiente.b.trimestre}° trimestre: ` : ''}${lista(siguiente.b.cursos)} · Unidad ${siguiente.abiertas + 1}`
            : 'nada, ya terminó el bachillerato';
        $('migResumen').innerHTML = !migData.permitido ? `<div class="aviso aviso-error">${esc(migData.mensaje)}</div>`
            : migOnline === null ? `<div class="aviso aviso-error">Con ${nTotal} pagos no alcanza a cubrir ${t - 1 === 1 ? 'el 1° trimestre' : `los trimestres 1 a ${t - 1}`} (${previos} pagos) que cursó en presencial. Revisa el total o el trimestre en que empezó en online.</div>`
            : `<div class="mb-2" style="font-size: 0.85rem;">Con <b>${nTotal} ${nTotal === 1 ? 'pago' : 'pagos'}</b>${previos ? ` (${previos} en presencial y <b>${n} en online</b>)` : ''} va en el <b>${trimActual}° trimestre</b>.</div>
               <table class="mig-tabla"><thead><tr><th>Materia</th><th>Inscrita</th><th>Unidades abiertas</th><th>Ahora</th></tr></thead><tbody>${filas}</tbody></table>
               <div class="aviso aviso-info mt-2"><b>Su siguiente pago abre:</b> ${esc(sig)}.<br>Queda al corriente: no se marca atraso ni pagos adelantados.</div>`;
        actualizarBotonIntegrar();
    };

    async function guardarMigracion(id) {
        if (!migData || !migData.permitido) return;
        const t = Number($('migTrim').value), nTotal = parseInt($('migUnidades').value, 10) || 0, n = migOnline;
        if (n === null) return Swal.fire('Revisa los pagos', 'El total no alcanza a cubrir los trimestres que cursó en presencial.', 'warning');
        const bloque = Number((document.querySelector('input[name="migBloque"]:checked') || {}).value || 1);
        const c = await Swal.fire({
            icon: 'question', title: '¿Migrar al alumno?', showCancelButton: true,
            confirmButtonText: 'Sí, migrar', cancelButtonText: 'Revisar', confirmButtonColor: 'var(--color-brand-700)', reverseButtons: true,
            html: `<div class="text-start" style="font-size: 0.875rem;">
                <div><b>${esc($('intNombre').textContent)}</b> · empezó en online en el ${t}° trimestre · ${nTotal} pago${nTotal === 1 ? '' : 's'} en total${nTotal !== n ? ` (${n} en online)` : ''}</div>
                <div class="mt-2">${$('migResumen').innerHTML}</div></div>`,
        });
        if (!c.isConfirmed) return;
        const btn = $('btnIntegrar'), txt = btn.innerHTML;
        btn.disabled = true; btn.innerHTML = '<i class="ti ti-loader"></i> Migrando y abriendo sus unidades en Moodle…';
        const r = await api(`/alumnos/${id}/migrar-online`, { method: 'POST', body: {
            trimestre: t, bloque_inicio: bloque, unidades_pagadas: n,
            dia_pago: $('intDiaPago').value, tiene_cuenta_moodle: tieneCuenta === 'si' ? 1 : 0,
            moodle_username: tieneCuenta === 'si' ? $('migUsuario').value.trim() : '',
        } });
        btn.disabled = false; btn.innerHTML = txt;
        if (!r.ok) return Swal.fire('No se migró', msgError(r, 'Revisa los datos.'), 'error');
        modal('modalIntegrar').hide();
        const d = r.data, m = d.moodle || {}, errores = d.errores_moodle || [];
        Swal.fire({
            icon: errores.length ? 'warning' : 'success', title: 'Alumno migrado a online', confirmButtonColor: 'var(--color-brand-700)',
            html: `<div class="text-start" style="font-size:0.875rem;">
                <div><b>Grupo:</b> ${esc(d.grupo)} · ${d.trimestre}° trimestre</div>
                <div><b>Situación:</b> ${esc(d.estado && d.estado.semaforo ? d.estado.semaforo.texto : '-')}</div>
                <div><b>Usuario de Moodle:</b> <code>${esc(m.username || '-')}</code></div>
                ${m.password ? `<div><b>Contraseña:</b> <code>${esc(m.password)}</code></div>` : ''}
                ${errores.length ? `<div class="aviso aviso-error mt-2">Moodle no abrió todo: ${esc(errores.join(' '))}<br>Cuando se corrija, usa "Sincronizar con Moodle".</div>` : ''}
            </div>`,
        });
        cargarAlumnos();
    }

    window.guardarIntegracion = async function (ev) {
        ev.preventDefault();
        const id = $('intIdAlumno').value;
        if (!id) return Swal.fire('Falta el alumno', 'Busca y selecciona al alumno.', 'warning');
        if (tipoInt === 'migrar') return guardarMigracion(id);
        if (!integracionPermitida) return;
        const btn = $('btnIntegrar'), txt = btn.innerHTML;
        btn.disabled = true; btn.innerHTML = '<i class="ti ti-loader"></i> Integrando y creando cuenta de Moodle…';
        const r = await api(`/alumnos/${id}/activar-online`, { method: 'POST', body: {
            dia_pago: $('intDiaPago').value, moodle_password: $('intPassword').value.trim(),
        } });
        btn.disabled = false; btn.innerHTML = txt;
        if (!r.ok) return Swal.fire('No se integró', msgError(r, 'Revisa los datos.'), 'error');
        modal('modalIntegrar').hide();
        const m = r.data.moodle || {};
        Swal.fire({
            icon: 'success', title: 'Alumno integrado a online exitosamente', confirmButtonColor: 'var(--color-brand-700)',
            html: `<div class="text-start" style="font-size:0.875rem;">
                <div><b>Grupo:</b> ${esc(r.data.grupo)}</div>
                <div><b>Inicia:</b> ${r.data.trimestre}° trimestre el ${esc(dmy(r.data.inicio_trimestre))} (semana ${r.data.estado.semana_inicio})</div>
                <div><b>Usuario de Moodle:</b> <code>${esc(m.username || '-')}</code></div>
                ${m.password ? `<div><b>Contraseña:</b> <code>${esc(m.password)}</code></div>` : ''}
            </div>`,
        });
        cargarAlumnos();
    };

    // Llegada desde la pantalla de alumnos: ?integrar=ID abre la integración, ?pagar=ID abre el pago
    async function abrirDesdeUrl() {
        const qs = new URLSearchParams(location.search);
        const integrar = qs.get('integrar'), pagar = qs.get('pagar');
        if (integrar || pagar) history.replaceState(null, '', location.pathname);
        if (pagar) {
            if (alumnos.some(a => a.idAlumno == pagar)) abrirPago(pagar);
            else Swal.fire('No está en online', 'Primero integra al alumno a modalidad online.', 'info');
        } else if (integrar) {
            await abrirModalIntegrarAlumno();
            const r = await api(`/alumnos/${encodeURIComponent(integrar)}/integracion-online`);
            const d = r.data || {};
            if (d.alumno) seleccionarAlumno({ idAlumno: d.alumno.idAlumno, nombre: d.alumno.nombreCompleto, apPaterno: '', apMaterno: '',
                numeroControl: d.alumno.numeroControl || '', grupo: d.grupo ? d.grupo.clave : '' });
        }
    }

    document.addEventListener('DOMContentLoaded', async () => { await cargarAlumnos(); abrirDesdeUrl(); });
})();
</script>
@endsection
