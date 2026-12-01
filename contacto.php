<?php
declare(strict_types=1);
session_start();

require_once __DIR__ . '/core/configuracion.inc.php';
// Ajusta esta ruta si tu configuracion.inc.php vive en otra carpeta.

$crud = new Crud();

// ---------- Agencias activas y visibles en Contacto ----------
$cond_activas = "estado = '1' AND mostrar_contacto = '1'";
$res_agencias = $crud->select("*")->from("agencias")->where($cond_activas)->order("orden ASC, id_agencia DESC")->execute();
$agencias = $crud->listar($res_agencias);

// Ciudades únicas presentes en las agencias, para los chips de filtro por zona.
$ciudades_disponibles = [];
foreach ($agencias as $a) {
    $ciudad = trim($a['ciudad'] ?? '');
    if ($ciudad !== '' && !in_array($ciudad, $ciudades_disponibles, true)) {
        $ciudades_disponibles[] = $ciudad;
    }
}
sort($ciudades_disponibles, SORT_STRING | SORT_FLAG_CASE);

// Canales de contacto (WhatsApp / Teléfono) administrados desde
// admin/contacto_config.php — alimentan los botones flotantes.
$crud_canales = new Crud();
$res_canales = $crud_canales->select("*")->from("canales_contacto")
    ->where("es_flotante = 1")
    ->order("orden ASC, id ASC")
    ->execute();
$canales_contacto = $crud_canales->listar($res_canales);

$whatsapp_general = '523341140704'; // respaldo
$telefono_general = '523341140704'; // respaldo
foreach ($canales_contacto as $canal) {
    if ($canal['tipo'] === 'whatsapp') $whatsapp_general = $canal['numero'];
    if ($canal['tipo'] === 'telefono') $telefono_general = $canal['numero'];
}

// ---------- Todos los canales (para correo y redes en el bloque de contacto rápido) ----------
$crud_canales_todos = new Crud();
$res_canales_todos = $crud_canales_todos->select("*")->from("canales_contacto")->order("orden ASC, id ASC")->execute();
$canales_todos = $crud_canales_todos->listar($res_canales_todos);

$correo_general = 'correo@example.com';
$redes_sociales = [];
foreach ($canales_todos as $canal) {
    if ($canal['tipo'] === 'email') $correo_general = $canal['url_link'] ?: $correo_general;
    if (in_array($canal['tipo'], ['facebook', 'instagram', 'tiktok', 'x', 'youtube'], true)) {
        $redes_sociales[] = $canal;
    }
}
$iconos_redes = [
    'facebook'  => 'fa-brands fa-facebook-f',
    'instagram' => 'fa-brands fa-instagram',
    'tiktok'    => 'fa-brands fa-tiktok',
    'x'         => 'fa-brands fa-x-twitter',
    'youtube'   => 'fa-brands fa-youtube',
];

// ---------- Datos mínimos para el mapa (solo lo necesario, sin exponer el resto de columnas) ----------
$agencias_js = [];
foreach ($agencias as $a) {
    $lat = is_numeric($a['latitud'] ?? null) ? (float)$a['latitud'] : null;
    $lng = is_numeric($a['longitud'] ?? null) ? (float)$a['longitud'] : null;
    if ($lat !== null && $lng !== null) {
        $waze = 'https://waze.com/ul?ll=' . $lat . '%2C' . $lng . '&navigate=yes';
    } else {
        $waze = !empty($a['direccion']) ? 'https://waze.com/ul?q=' . rawurlencode($a['direccion']) . '&navigate=yes' : '';
    }
    if (!empty($a['google_maps_url'])) {
        $google = $a['google_maps_url'];
    } elseif ($lat !== null && $lng !== null) {
        $google = 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode($lat . ',' . $lng);
    } elseif (!empty($a['direccion'])) {
        $google = 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode($a['direccion']);
    } else {
        $google = '';
    }
    $agencias_js[] = [
        'id'               => (int)$a['id_agencia'],
        'nombre'           => (string)$a['nombre_comercial'],
        'direccion'        => (string)($a['direccion'] ?? ''),
        'horario'          => (string)($a['horario'] ?? ''),
        'telefono'         => (string)($a['telefono'] ?? ''),
        'telefono_digitos' => preg_replace('/\D+/', '', (string)($a['telefono'] ?? '')),
        'whatsapp'         => preg_replace('/\D+/', '', (string)($a['whatsapp'] ?? '')),
        'lat'              => $lat,
        'lng'              => $lng,
        'google'           => $google,
        'waze'             => $waze,
    ];
}

?>
<!DOCTYPE html>
<html class="light" lang="es">
<head>
<?php $page_title = 'Todo Viajes - Contacto'; $head_imacop = false; include __DIR__ . '/elements/head.php'; ?>
<?php include __DIR__ . '/elements/tailwind-tokens.php'; ?>
<script id="tailwind-config">
  tailwind.config = {
    darkMode: "class",
    theme: {
      extend: {
        "colors": {
                "surface-dim": "#dcd9d9", "on-tertiary-fixed-variant": "#004c68", "primary": "#bb0114",
                "tertiary-fixed-dim": "#79d1ff", "on-tertiary": "#ffffff", "on-surface": "#1b1c1c",
                "on-secondary-fixed": "#1c1b1b", "on-secondary-container": "#636262", "error": "#ba1a1a",
                "on-primary-fixed-variant": "#93000d", "tertiary-fixed": "#c3e8ff", "border-subtle": "#E5E5E5",
                "rating-gold": "#FFB800", "secondary-fixed-dim": "#c8c6c5", "on-background": "#1b1c1c",
                "surface-container-highest": "#e4e2e1", "surface-muted": "#F5F5F5", "tertiary-container": "#007da8",
                "secondary-container": "#e2dfde", "outline": "#916f6b", "tertiary": "#006386",
                "primary-container": "#e02929", "on-tertiary-container": "#fbfcff", "on-secondary-fixed-variant": "#474746",
                "on-tertiary-fixed": "#001e2c", "secondary-fixed": "#e5e2e1", "on-secondary": "#ffffff",
                "background": "#fbf9f8", "surface-container-high": "#eae8e7", "surface-bright": "#fbf9f8",
                "text-secondary": "#A5A5A5", "outline-variant": "#e6bdb8", "surface": "#fbf9f8",
                "primary-fixed": "#ffdad6", "on-surface-variant": "#5c403c", "inverse-surface": "#303030",
                "error-container": "#ffdad6", "on-error": "#ffffff", "surface-container-low": "#f6f3f2",
                "surface-container": "#f0eded", "surface-tint": "#bf0616", "on-primary-container": "#fffbff",
                "primary-fixed-dim": "#ffb4ab", "on-primary": "#ffffff", "surface-variant": "#e4e2e1",
                "inverse-on-surface": "#f3f0f0", "on-error-container": "#93000a", "inverse-primary": "#ffb4ab",
                "surface-container-lowest": "#ffffff", "secondary": "#5f5e5e", "on-primary-fixed": "#410002"
        },
        "borderRadius": { "DEFAULT": "0.25rem", "lg": "0.5rem", "xl": "1.5rem", "2xl": "2rem", "full": "9999px" },
        "spacing": { "margin-desktop": "40px", "gutter": "24px", "margin-mobile": "16px", "base": "8px", "container-max": "1280px" },
        "fontFamily": {
                "headline-lg-mobile": ["Montserrat"], "body-lg": ["Inter"], "body-md": ["Inter"],
                "headline-md": ["Montserrat"], "headline-xl": ["Montserrat"], "price-display": ["Montserrat"],
                "label-md": ["Inter"], "headline-lg": ["Montserrat"]
        },
        "fontSize": {
                "headline-lg-mobile": ["28px", { "lineHeight": "34px", "fontWeight": "700" }],
                "body-lg": ["18px", { "lineHeight": "28px", "fontWeight": "400" }],
                "body-md": ["16px", { "lineHeight": "24px", "fontWeight": "400" }],
                "headline-md": ["24px", { "lineHeight": "32px", "fontWeight": "600" }],
                "headline-xl": ["48px", { "lineHeight": "56px", "letterSpacing": "-0.02em", "fontWeight": "700" }],
                "price-display": ["20px", { "lineHeight": "24px", "fontWeight": "700" }],
                "label-md": ["14px", { "lineHeight": "20px", "fontWeight": "600" }],
                "headline-lg": ["32px", { "lineHeight": "40px", "fontWeight": "700" }]
        }
      },
    },
  }
</script>
<link href="https://fonts.googleapis.com/css2?family=Epilogue:wght@400;600;700&amp;display=swap" rel="stylesheet"/>
<!-- MapLibre GL (mapa vectorial, sin API key) se carga bajo demanda desde cargarMapa(),
     solo cuando la sección del mapa está por entrar en pantalla. -->
<style>
    .material-symbols-outlined { font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24; }
    .icon-fill { font-variation-settings: 'FILL' 1; }

    .interactive-card { transition: all .3s cubic-bezier(.175,.885,.32,1.275); }
    .interactive-card:hover { transform: translateY(-6px); box-shadow: 0 20px 25px -5px rgba(187,1,20,.15), 0 8px 10px -6px rgba(187,1,20,.1); border-color: #bb0114; }

    .line-clamp-2 { display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }


    /* Honeypot anti-spam del formulario: oculto para personas, visible para bots que autocompletan todo */
    .hp-field { position: absolute; left: -9999px; top: -9999px; }

    /* ============ MAPA PROFESIONAL (MapLibre) ============ */
    .tv-split { display: grid; border: 1px solid #E5E5E5; border-radius: 1.5rem; overflow: hidden; background: #fff; box-shadow: 0 18px 40px -20px rgba(27,28,28,.25); }
    @media (min-width: 1024px) { .tv-split { grid-template-columns: 400px minmax(0,1fr); height: 680px; } }
    .tv-mapwrap { order: 1; position: relative; height: 400px; background: #e9eef3; }
    .tv-panel { order: 2; min-height: 0; overflow-y: auto; background: #fbf9f8; padding: 12px; display: flex; flex-direction: column; gap: 10px; }
    @media (min-width: 1024px) {
        .tv-mapwrap { order: 2; height: auto; }
        .tv-panel { order: 1; border-right: 1px solid #E5E5E5; }
    }
    #mapaPrincipal { position: absolute; inset: 0; }
    #mapaPlaceholder { position: absolute; inset: 0; z-index: 2; transition: opacity .35s; }
    #mapaPlaceholder.oculto { opacity: 0; pointer-events: none; }
    .tv-skeleton { background: linear-gradient(110deg,#eef1f4 30%,#f8fafc 45%,#eef1f4 60%); background-size: 200% 100%; animation: tvShimmer 1.4s linear infinite; }
    @keyframes tvShimmer { to { background-position-x: -200%; } }

    .ag-item { background: #fff; border: 1px solid #E5E5E5; border-radius: 1rem; padding: 14px; cursor: pointer; transition: border-color .2s, box-shadow .2s; outline: none; }
    .ag-item:hover { border-color: #e6bdb8; }
    .ag-item:focus-visible { box-shadow: 0 0 0 3px rgba(187,1,20,.25); }
    .ag-item.is-active { border-color: #bb0114; box-shadow: 0 0 0 1px #bb0114, 0 8px 20px -10px rgba(187,1,20,.4); }
    .ag-item.es-cercana { background: linear-gradient(180deg,#fff5f4,#fff); }
    .ag-icon { width: 38px; height: 38px; flex-shrink: 0; border-radius: 12px; background: #ffdad6; color: #bb0114; display: flex; align-items: center; justify-content: center; }
    .ag-badge-cercana { display: inline-flex; align-items: center; gap: 4px; font-size: 10.5px; font-weight: 700; color: #fff; background: #bb0114; padding: 2px 8px; border-radius: 999px; margin-bottom: 4px; }
    .ag-actions { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 12px; }
    .ag-btn { display: inline-flex; align-items: center; gap: 6px; font-size: 12px; font-weight: 600; padding: 6px 12px; border-radius: 999px; border: 1px solid #E5E5E5; color: #1b1c1c; background: #fff; transition: all .15s; }
    .ag-btn:hover { border-color: #bb0114; color: #bb0114; }
    .ag-btn.solid { background: #bb0114; border-color: #bb0114; color: #fff; }
    .ag-btn.solid:hover { background: #93000d; color: #fff; }
    .ag-btn.wa { background: #22c55e; border-color: #22c55e; color: #fff; }
    .ag-btn.wa:hover { background: #16a34a; color: #fff; }
    .chip-distancia { font-size: 11px; font-weight: 700; padding: 3px 9px; border-radius: 999px; background: #f0eded; color: #5c403c; white-space: nowrap; }
    .ag-item.es-cercana .chip-distancia { background: #bb0114; color: #fff; }

    .tv-pin-wrap { width: 44px; height: 49px; cursor: pointer; }
    .tv-pin { width: 40px; height: 40px; margin: 0 2px; border-radius: 50% 50% 50% 0; background: #bb0114; border: 3px solid #fff; transform: rotate(-45deg); box-shadow: 0 6px 14px rgba(0,0,0,.35); display: flex; align-items: center; justify-content: center; transition: transform .18s, background .18s; }
    .tv-pin i { transform: rotate(45deg); color: #fff; font-size: 15px; }
    .tv-pin-wrap:hover .tv-pin, .tv-pin-wrap.is-active .tv-pin { transform: rotate(-45deg) scale(1.14); background: #93000d; }
    .tv-pin-wrap.es-cercana::after { content: 'Más cercana'; position: absolute; top: -24px; left: 50%; transform: translateX(-50%); background: #1b1c1c; color: #fff; font: 700 11px Montserrat, sans-serif; padding: 3px 9px; border-radius: 999px; white-space: nowrap; }
    .tv-user { width: 20px; height: 20px; border-radius: 50%; background: #1a73e8; border: 3px solid #fff; box-shadow: 0 2px 8px rgba(26,115,232,.6); position: relative; }
    .tv-user::before { content: ''; position: absolute; inset: -16px; border-radius: 50%; background: rgba(26,115,232,.25); animation: tvPulse 2s ease-out infinite; }
    @keyframes tvPulse { 0% { transform: scale(.4); opacity: 1; } 100% { transform: scale(1.3); opacity: 0; } }
    @media (prefers-reduced-motion: reduce) { .tv-user::before, .tv-skeleton { animation: none; } }

    .tv-popup .maplibregl-popup-content { padding: 0; border-radius: 16px; box-shadow: 0 16px 36px -10px rgba(0,0,0,.4); font-family: Montserrat, Inter, sans-serif; }
    .tv-popup .maplibregl-popup-tip { display: none; }
    .maplibregl-ctrl-group { border-radius: 12px !important; overflow: hidden; }
    .tv-mapchip { position: absolute; z-index: 3; left: 12px; top: 12px; background: #fff; border-radius: 999px; padding: 8px 14px; font-size: 12px; font-weight: 600; box-shadow: 0 6px 18px -6px rgba(0,0,0,.35); display: flex; align-items: center; gap: 8px; max-width: calc(100% - 70px); }

    #bannerUbicacion { border: 1px solid #E5E5E5; border-radius: 1.5rem; background: #fff; box-shadow: 0 10px 30px -18px rgba(27,28,28,.3); }
    .ubic-input { border: 1px solid #E5E5E5; border-radius: 999px; padding: 10px 16px; font-size: 14px; min-width: 0; flex: 1; background: #fff; }
    .ubic-input:focus { outline: none; border-color: #bb0114; box-shadow: 0 0 0 3px rgba(187,1,20,.15); }

</style>
</head>

<body class="bg-[#fbf9f8] text-[#1b1c1c] font-['Montserrat'] antialiased overflow-x-hidden">
<!-- Nota: antes aquí se incluía elements/nav.php ADEMÁS del nav propio de abajo,
     lo que pintaba dos barras de navegación superpuestas. Se dejó solo la de
     abajo (con el dropdown de Contacto ya actualizado) para evitar el duplicado. -->

<?php $nav_activo = 'contacto'; include __DIR__ . '/elements/nav.php'; ?>

<!-- Botones flotantes: usa el mismo componente global (admin/contacto_config.php,
     canales con es_flotante=1) que el resto del sitio, en vez de un par fijo de
     WhatsApp/Llamar hardcodeado aquí — así se administran desde un solo lugar. -->
<?php include __DIR__ . '/elements/floating_contact.php'; ?>

<main>

<section><div class="h-16 md:h-20"></div></section>

<!-- HERO — encabezado de marca, sin imagen prestada del módulo de Publicidad -->
<section class="px-margin-mobile md:px-margin-desktop max-w-container-max mx-auto mb-14 text-center">
    <span class="text-xs font-bold uppercase tracking-[.18em] text-primary">Estamos para ayudarte</span>
    <h1 class="font-headline-lg-mobile md:font-headline-lg text-headline-lg-mobile md:text-headline-lg text-on-surface mt-3 mb-4">
        Contáctanos
    </h1>
    <p class="text-on-surface-variant max-w-xl mx-auto mb-8 text-sm md:text-base">
        Encuentra la sucursal más cercana a ti, escríbenos directo por WhatsApp o pregúntanos
        por promociones y paquetes. Estamos para ayudarte a planear tu próxima gran aventura.
    </p>
    <div class="flex flex-wrap items-center justify-center gap-3">
        <a href="#agenciasContacto" class="inline-flex items-center gap-2 bg-primary text-white font-semibold px-6 py-3 rounded-full hover:bg-[#93000d] transition-colors text-sm">
            <span class="material-symbols-outlined text-lg">storefront</span>
            Ver agencias y ubicaciones
        </a>
        <a href="#formContacto" class="inline-flex items-center gap-2 border border-primary text-primary font-semibold px-6 py-3 rounded-full hover:bg-primary hover:text-white transition-colors text-sm">
            <span class="material-symbols-outlined text-lg">mail</span>
            Enviar un mensaje
        </a>
    </div>
</section>


<!-- BUSCADOR + MAPA -->
<section id="agenciasContacto" class="px-margin-mobile md:px-margin-desktop max-w-container-max mx-auto scroll-mt-28">
    <div class="text-center mb-8">
        <h2 class="font-headline-lg-mobile md:font-headline-lg text-headline-lg-mobile md:text-headline-lg text-on-surface mb-4">Nuestras Oficinas</h2>
        <div class="w-24 h-1.5 bg-primary mx-auto rounded-full"></div>
    </div>

    <!-- Asignación de sucursal por ubicación -->
    <div id="bannerUbicacion" class="p-5 md:p-6 mb-6" aria-live="polite">

        <!-- Estado: sin ubicación -->
        <div id="ubicIdle" class="flex flex-col lg:flex-row lg:items-center gap-5">
            <div class="flex items-start gap-4 flex-1">
                <span class="w-12 h-12 flex-shrink-0 rounded-2xl bg-primary-fixed text-primary flex items-center justify-center">
                    <span class="material-symbols-outlined icon-fill">my_location</span>
                </span>
                <div>
                    <h3 class="text-lg font-bold text-on-surface">Encuentra tu sucursal más cercana</h3>
                    <p class="text-sm text-on-surface-variant mt-1">Comparte tu ubicación y te asignamos la agencia que te queda mejor, con la ruta para llegar. No guardamos tu ubicación.</p>
                </div>
            </div>
            <div class="flex flex-col sm:flex-row gap-3 lg:w-[520px]">
                <button id="btnUsarUbicacion" type="button" class="inline-flex items-center justify-center gap-2 bg-primary text-white font-semibold px-6 py-3 rounded-full hover:bg-[#93000d] transition-colors text-sm whitespace-nowrap">
                    <span class="material-symbols-outlined text-lg">near_me</span> Usar mi ubicación
                </button>
                <form id="formBuscarUbicacion" class="flex gap-2 flex-1 min-w-0" role="search">
                    <input id="inputUbicacion" class="ubic-input" type="text" placeholder="O escribe tu colonia, ciudad o C.P." autocomplete="off" aria-label="Escribe tu colonia, ciudad o código postal">
                    <button type="submit" class="w-11 h-11 flex-shrink-0 rounded-full border border-border-subtle hover:border-primary hover:text-primary flex items-center justify-center transition-colors" aria-label="Buscar">
                        <span class="material-symbols-outlined">search</span>
                    </button>
                </form>
            </div>
        </div>

        <!-- Estado: buscando -->
        <div id="ubicCargando" class="hidden flex items-center gap-4">
            <span class="w-6 h-6 rounded-full border-[3px] border-primary/25 border-t-primary animate-spin"></span>
            <p class="text-sm font-semibold text-on-surface" id="ubicCargandoTxt">Buscando tu ubicación...</p>
        </div>

        <!-- Estado: sucursal asignada (lo llena el JS) -->
        <div id="ubicResultado" class="hidden"></div>

        <p id="mensajeUbicacion" class="hidden text-sm mt-4 px-4 py-3 rounded-xl bg-amber-50 text-amber-800 border border-amber-200"></p>
    </div>

    <!-- Buscador y filtros por ciudad -->
    <div class="text-center mb-6">
        <div class="max-w-xl mx-auto relative mb-4">
            <span class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-on-surface-variant">search</span>
            <input id="inputBuscador" type="text" placeholder="Busca por nombre, ciudad o estado..."
                   class="w-full pl-12 pr-4 py-3 rounded-full border border-border-subtle bg-surface-container-lowest focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition-all">
        </div>
        <div id="chipsFiltroZona" class="flex flex-wrap items-center justify-center gap-2 max-w-2xl mx-auto">
            <button type="button" data-zona="" class="chip-zona active px-4 py-1.5 rounded-full text-xs font-semibold border border-primary bg-primary text-white transition-colors">Todas</button>
            <?php foreach ($ciudades_disponibles as $ciudad): ?>
                <button type="button" data-zona="<?php echo strtolower(htmlspecialchars($ciudad, ENT_QUOTES, 'UTF-8')); ?>"
                        class="chip-zona px-4 py-1.5 rounded-full text-xs font-semibold border border-border-subtle text-on-surface-variant hover:border-primary hover:text-primary transition-colors">
                    <?php echo htmlspecialchars($ciudad, ENT_QUOTES, 'UTF-8'); ?>
                </button>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- LISTA + MAPA -->
    <div class="tv-split">
        <div class="tv-mapwrap" id="mapaContenedor">
            <div id="mapaPrincipal" role="region" aria-label="Mapa de sucursales"></div>
            <div id="mapaPlaceholder" class="tv-skeleton flex flex-col items-center justify-center gap-3 text-center p-6">
                <span class="material-symbols-outlined text-4xl text-primary">map</span>
                <p class="text-sm font-semibold text-on-surface-variant" id="mapaPlaceholderTxt">Cargando mapa...</p>
                <button id="btnVerMapa" type="button" class="hidden px-6 py-2.5 rounded-full bg-primary text-white text-sm font-semibold hover:bg-[#93000d] transition-colors">Reintentar</button>
            </div>
            <div id="mapaChip" class="tv-mapchip hidden"></div>
        </div>

        <div class="tv-panel" id="stripAgencias">
            <?php foreach ($agencias as $a): ?>
                <?php
                    $lat = is_numeric($a['latitud'] ?? null) ? (float)$a['latitud'] : null;
                    $lng = is_numeric($a['longitud'] ?? null) ? (float)$a['longitud'] : null;
                    $waDigitos = preg_replace('/\D+/', '', (string)($a['whatsapp'] ?? ''));
                    $telDigitos = preg_replace('/\D+/', '', (string)($a['telefono'] ?? ''));
                    if ($lat !== null && $lng !== null) {
                        $urlWaze = 'https://waze.com/ul?ll=' . $lat . '%2C' . $lng . '&navigate=yes';
                    } else {
                        $urlWaze = !empty($a['direccion']) ? 'https://waze.com/ul?q=' . rawurlencode($a['direccion']) . '&navigate=yes' : '';
                    }
                    if (!empty($a['google_maps_url'])) {
                        $urlGoogle = $a['google_maps_url'];
                    } elseif ($lat !== null && $lng !== null) {
                        $urlGoogle = 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode($lat . ',' . $lng);
                    } elseif (!empty($a['direccion'])) {
                        $urlGoogle = 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode($a['direccion']);
                    } else {
                        $urlGoogle = '';
                    }
                ?>
                <article class="agencia-card ag-item" tabindex="0" role="button"
                         data-id="<?php echo (int)$a['id_agencia']; ?>"
                         data-nombre="<?php echo strtolower(htmlspecialchars($a['nombre_comercial'], ENT_QUOTES, 'UTF-8')); ?>"
                         data-ciudad="<?php echo strtolower(htmlspecialchars($a['ciudad'] ?? '', ENT_QUOTES, 'UTF-8')); ?>"
                         data-estado="<?php echo strtolower(htmlspecialchars($a['estado_ubicacion'] ?? '', ENT_QUOTES, 'UTF-8')); ?>"
                         data-lat="<?php echo $lat !== null ? $lat : ''; ?>"
                         data-lng="<?php echo $lng !== null ? $lng : ''; ?>"
                         aria-label="Ver <?php echo htmlspecialchars($a['nombre_comercial'], ENT_QUOTES, 'UTF-8'); ?> en el mapa">
                    <div class="flex items-start gap-3">
                        <span class="ag-icon"><span class="material-symbols-outlined">storefront</span></span>
                        <div class="min-w-0 flex-1">
                            <span class="ag-badge-cercana hidden"><span class="material-symbols-outlined" style="font-size:13px">near_me</span> Más cercana a ti</span>
                            <h3 class="text-[15px] font-bold text-on-surface leading-snug">
                                <?php echo htmlspecialchars($a['nombre_comercial'], ENT_QUOTES, 'UTF-8'); ?>
                                <?php if (!empty($a['pais']) && $a['pais'] !== 'MX'): ?>
                                    <span class="ml-1 text-[10px] font-bold px-2 py-0.5 rounded-full bg-primary/10 text-primary align-middle"><?php echo htmlspecialchars($a['pais'], ENT_QUOTES, 'UTF-8'); ?></span>
                                <?php endif; ?>
                            </h3>
                            <?php if (!empty($a['direccion'])): ?>
                                <p class="text-[13px] text-on-surface-variant mt-1 line-clamp-2"><?php echo htmlspecialchars($a['direccion'], ENT_QUOTES, 'UTF-8'); ?></p>
                            <?php endif; ?>
                            <?php if (!empty($a['horario'])): ?>
                                <p class="text-xs text-on-surface-variant mt-1 flex items-center gap-1"><span class="material-symbols-outlined" style="font-size:14px">schedule</span><?php echo htmlspecialchars($a['horario'], ENT_QUOTES, 'UTF-8'); ?></p>
                            <?php endif; ?>
                        </div>
                        <span class="chip-distancia hidden"></span>
                    </div>
                    <div class="ag-actions">
                        <?php if ($urlGoogle !== ''): ?>
                            <a class="ag-btn solid" href="<?php echo htmlspecialchars($urlGoogle, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener"><span class="material-symbols-outlined" style="font-size:16px">directions</span> Cómo llegar</a>
                        <?php endif; ?>
                        <?php if ($urlWaze !== ''): ?>
                            <a class="ag-btn" href="<?php echo htmlspecialchars($urlWaze, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener"><i class="fa-brands fa-waze"></i> Waze</a>
                        <?php endif; ?>
                        <?php if ($waDigitos !== ''): ?>
                            <a class="ag-btn wa" href="https://wa.me/<?php echo $waDigitos; ?>?text=Hola%20Todo%20Viajes,%20quiero%20informaci%C3%B3n" target="_blank" rel="noopener" aria-label="WhatsApp"><i class="fa-brands fa-whatsapp"></i></a>
                        <?php endif; ?>
                        <?php if ($telDigitos !== ''): ?>
                            <a class="ag-btn" href="tel:+<?php echo $telDigitos; ?>" aria-label="Llamar"><i class="fa-solid fa-phone"></i></a>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
            <p id="mensajeSinResultados" class="hidden text-center text-on-surface-variant py-12 text-sm">No se encontraron agencias con esos criterios.</p>
        </div>
    </div>
</section>

<!-- Separador visual: cierra el bloque de sucursales y abre el de contacto directo -->
<section class="mt-16 mb-16">
    <div class="px-margin-mobile md:px-margin-desktop max-w-container-max mx-auto">
        <div class="border-t border-border-subtle"></div>
    </div>
</section>

<div class="bg-surface-container-lowest/60 py-16">
<section id="formContacto" class="px-margin-mobile md:px-margin-desktop max-w-container-max mx-auto grid grid-cols-1 lg:grid-cols-5 gap-8 scroll-mt-28">
    <div class="lg:col-span-5 text-center mb-2">
        <span class="text-xs font-bold uppercase tracking-[.18em] text-primary">¿Prefieres escribirnos?</span>
        <h2 class="font-headline-lg-mobile md:font-headline-lg text-headline-lg-mobile md:text-headline-lg text-on-surface mt-2">Contacto directo</h2>
    </div>

    <div class="lg:col-span-3 bg-surface-container-lowest border border-border-subtle rounded-2xl p-6 md:p-8 shadow-sm">
        <h2 class="text-lg font-bold mb-1">Envíanos un mensaje</h2>
        <p class="text-sm text-on-surface-variant mb-6">Respondemos normalmente el mismo día hábil.</p>

        <div id="mensajeExitoContacto" class="hidden mb-6 p-4 rounded-xl bg-green-50 border border-green-200 text-green-700 text-sm flex items-center gap-2">
            <span class="material-symbols-outlined">check_circle</span>
            ¡Gracias! Tu mensaje se envió correctamente, te contactaremos pronto.
        </div>
        <div id="mensajeErrorContacto" class="hidden mb-6 p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 text-sm flex items-center gap-2">
            <span class="material-symbols-outlined">error</span>
            <span id="mensajeErrorContactoTexto">Ocurrió un problema al enviar tu mensaje. Intenta de nuevo.</span>
        </div>

        <form id="formContactoMensaje" class="space-y-4" novalidate>
            <div class="hp-field" aria-hidden="true">
                <label for="sitio_web">No llenar este campo</label>
                <input type="text" id="sitio_web" name="sitio_web" tabindex="-1" autocomplete="off">
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-semibold mb-1.5" for="nombre">Nombre*</label>
                    <input required type="text" id="nombre" name="nombre" maxlength="120"
                           class="w-full px-4 py-2.5 rounded-lg border border-border-subtle bg-white focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition-all">
                </div>
                <div>
                    <label class="block text-sm font-semibold mb-1.5" for="telefono_form">Teléfono</label>
                    <input type="tel" id="telefono_form" name="telefono" maxlength="20"
                           class="w-full px-4 py-2.5 rounded-lg border border-border-subtle bg-white focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition-all">
                </div>
            </div>

            <div>
                <label class="block text-sm font-semibold mb-1.5" for="correo_form">Correo*</label>
                <input required type="email" id="correo_form" name="correo" maxlength="150"
                       class="w-full px-4 py-2.5 rounded-lg border border-border-subtle bg-white focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition-all">
            </div>

            <?php if (!empty($agencias)): ?>
            <div>
                <label class="block text-sm font-semibold mb-1.5" for="agencia_form">Sucursal de tu interés (opcional)</label>
                <select id="agencia_form" name="agencia" class="w-full px-4 py-2.5 rounded-lg border border-border-subtle bg-white focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition-all">
                    <option value="">Cualquiera / no estoy seguro</option>
                    <?php foreach ($agencias as $a): ?>
                        <option value="<?php echo (int)$a['id_agencia']; ?>">
                            <?php echo htmlspecialchars($a['nombre_comercial'], ENT_QUOTES, 'UTF-8'); ?><?php echo !empty($a['ciudad']) ? ' — ' . htmlspecialchars($a['ciudad'], ENT_QUOTES, 'UTF-8') : ''; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>

            <div>
                <label class="block text-sm font-semibold mb-1.5" for="mensaje_form">Mensaje*</label>
                <textarea required id="mensaje_form" name="mensaje" rows="4" maxlength="2000"
                          class="w-full px-4 py-2.5 rounded-lg border border-border-subtle bg-white focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition-all resize-none"></textarea>
            </div>

            <button type="submit" id="btnEnviarContactoMensaje"
                    class="w-full md:w-auto px-8 py-3 rounded-full bg-primary text-white font-bold hover:bg-[#93000d] transition-colors disabled:opacity-60 disabled:cursor-not-allowed">
                <span id="btnEnviarContactoMensajeTexto">Enviar mensaje</span>
            </button>
        </form>
    </div>

    <div class="lg:col-span-2 bg-surface-container-lowest border border-border-subtle rounded-2xl p-6 shadow-sm h-fit">
        <h2 class="text-lg font-bold mb-4">Comunicación rápida</h2>
        <div class="space-y-3">
            <a id="btnCanalWhatsapp" href="#" target="_blank"
               class="flex items-center gap-3 p-3 rounded-xl border border-border-subtle hover:border-primary transition-colors">
                <span class="w-10 h-10 flex-shrink-0 rounded-full bg-green-500 text-white flex items-center justify-center"><i class="fa-brands fa-whatsapp"></i></span>
                <div><p class="text-sm font-semibold">WhatsApp</p><p class="text-xs text-on-surface-variant">Respuesta más rápida</p></div>
            </a>
            <a id="btnCanalLlamar" href="#"
               class="flex items-center gap-3 p-3 rounded-xl border border-border-subtle hover:border-primary transition-colors">
                <span class="w-10 h-10 flex-shrink-0 rounded-full bg-primary text-white flex items-center justify-center"><i class="fa-solid fa-phone"></i></span>
                <div><p class="text-sm font-semibold">Llamar</p><p class="text-xs text-on-surface-variant"><?php echo htmlspecialchars($telefono_general, ENT_QUOTES, 'UTF-8'); ?></p></div>
            </a>
            <a href="mailto:<?php echo htmlspecialchars($correo_general, ENT_QUOTES, 'UTF-8'); ?>"
               class="flex items-center gap-3 p-3 rounded-xl border border-border-subtle hover:border-primary transition-colors">
                <span class="w-10 h-10 flex-shrink-0 rounded-full bg-[#5c403c] text-white flex items-center justify-center"><i class="fa-solid fa-envelope"></i></span>
                <div><p class="text-sm font-semibold">Correo</p><p class="text-xs text-on-surface-variant break-all"><?php echo htmlspecialchars($correo_general, ENT_QUOTES, 'UTF-8'); ?></p></div>
            </a>
        </div>
        <?php if (!empty($redes_sociales)): ?>
        <div class="flex gap-3 mt-5 pt-5 border-t border-border-subtle">
            <?php foreach ($redes_sociales as $red): ?>
                <a href="<?php echo htmlspecialchars($red['url_link'], ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener"
                   class="w-10 h-10 rounded-full bg-secondary-container flex items-center justify-center text-on-surface hover:bg-primary hover:text-white transition-colors">
                    <i class="<?php echo htmlspecialchars($iconos_redes[$red['tipo']] ?? 'fa-solid fa-link', ENT_QUOTES, 'UTF-8'); ?>"></i>
                </a>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</section>
</div>

<section><div class="h-24 md:h-32"></div></section>

</main>

<?php require_once __DIR__ . '/elements/footer.php'; ?>

<script>
(function () {
'use strict';

/* ============================================================
   Datos (solo los campos necesarios, ya escapados por json_encode)
   ============================================================ */
const AGENCIAS = <?php echo json_encode($agencias_js, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
const WA_GENERAL = <?php echo json_encode(preg_replace('/\D+/', '', (string)$whatsapp_general)); ?>;
const TEL_GENERAL = <?php echo json_encode(preg_replace('/\D+/', '', (string)$telefono_general)); ?>;

const MAPLIBRE_JS  = 'https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.js';
const MAPLIBRE_CSS = 'https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.css';
// Estilo vectorial gratuito, sin API key (look tipo Google Maps / Waze).
const ESTILO_VECTORIAL = 'https://tiles.openfreemap.org/styles/liberty';
// Respaldo si el estilo vectorial no responde: mosaicos CARTO Voyager.
const ESTILO_RESPALDO = {
    version: 8,
    sources: { carto: { type: 'raster', tileSize: 256, maxzoom: 19,
        tiles: ['a', 'b', 'c'].map(s => `https://${s}.basemaps.cartocdn.com/rastertiles/voyager/{z}/{x}/{y}.png`),
        attribution: '&copy; OpenStreetMap contributors &copy; CARTO' } },
    layers: [{ id: 'carto', type: 'raster', source: 'carto' }]
};
const KM_MUY_LEJOS = 200;      // más lejos que esto: sugerimos WhatsApp / llamada
const CLAVE_ASIGNACION = 'tv_agencia_asignada';

const $  = (s, r = document) => r.querySelector(s);
const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));
const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
const porId = new Map(AGENCIAS.map(a => [a.id, a]));
const conCoords = AGENCIAS.filter(a => a.lat !== null && a.lng !== null);

let map = null, mapaListo = false, mapaCargando = false;
const colaMapa = [];
const pines = new Map();               // id -> { marker, el }
let popupActivo = null, marcadorUsuario = null;
let usuario = null;                    // { lat, lng }
let asignada = null;                   // { agencia, km }
let rutaGeo = null, rutaAprox = false;
let zonaActiva = '', idSeleccionada = null, estiloOk = false, usoRespaldo = false;

/* ============================================================
   Utilidades
   ============================================================ */
function distanciaKm(lat1, lon1, lat2, lon2) {
    const R = 6371, rad = Math.PI / 180;
    const dLat = (lat2 - lat1) * rad, dLon = (lon2 - lon1) * rad;
    const a = Math.sin(dLat / 2) ** 2 + Math.cos(lat1 * rad) * Math.cos(lat2 * rad) * Math.sin(dLon / 2) ** 2;
    return R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
}
const fmtKm = km => km < 1 ? 'a menos de 1 km' : `${km < 10 ? km.toFixed(1) : Math.round(km)} km`;
function fmtMin(min) {
    if (min < 60) return `${Math.max(1, Math.round(min))} min`;
    const h = Math.floor(min / 60), m = Math.round(min % 60);
    return m ? `${h} h ${m} min` : `${h} h`;
}
function cuandoMapa(fn) { mapaListo ? fn() : colaMapa.push(fn); }
function visible(a) { const el = itemDe(a.id); return el && el.style.display !== 'none'; }
function itemDe(id) { return $(`.ag-item[data-id="${id}"]`); }

/* ============================================================
   Mapa (carga perezosa: solo cuando la sección se acerca a pantalla)
   ============================================================ */
function cargarMapa() {
    if (mapaListo || mapaCargando) return;
    if (!conCoords.length) {
        $('#mapaPlaceholderTxt').textContent = 'Aún no hay ubicaciones registradas en el mapa.';
        $('#mapaPlaceholder').classList.remove('tv-skeleton');
        return;
    }
    mapaCargando = true;
    $('#btnVerMapa').classList.add('hidden');
    $('#mapaPlaceholderTxt').textContent = 'Cargando mapa...';

    if (window.maplibregl) { iniciarMapa(); return; }

    const css = document.createElement('link');
    css.rel = 'stylesheet'; css.href = MAPLIBRE_CSS;
    document.head.appendChild(css);

    const js = document.createElement('script');
    js.src = MAPLIBRE_JS;
    js.onload = iniciarMapa;
    js.onerror = function () {
        mapaCargando = false;
        $('#mapaPlaceholder').classList.remove('tv-skeleton');
        $('#mapaPlaceholderTxt').textContent = 'No se pudo cargar el mapa.';
        $('#btnVerMapa').classList.remove('hidden');
    };
    document.body.appendChild(js);
}

function iniciarMapa() {
    const c = conCoords[0];
    map = new maplibregl.Map({
        container: 'mapaPrincipal',
        style: ESTILO_VECTORIAL,
        center: [c.lng, c.lat],
        zoom: 11,
        attributionControl: { compact: true },
        cooperativeGestures: window.matchMedia('(max-width: 1023px)').matches   // en móvil no atrapa el scroll de la página
    });
    map.addControl(new maplibregl.NavigationControl({ showCompass: false }), 'top-right');
    map.addControl(new maplibregl.FullscreenControl({ container: $('#mapaContenedor') }), 'top-right');
    map.addControl(new maplibregl.ScaleControl({ unit: 'metric' }), 'bottom-left');

    map.on('style.load', function () { estiloOk = true; pintarRuta(); });
    map.on('error', function () {
        // Si el estilo vectorial ni siquiera cargó, cambia al respaldo raster.
        if (!estiloOk && !usoRespaldo) { usoRespaldo = true; map.setStyle(ESTILO_RESPALDO); }
    });
    map.once('load', function () {
        mapaListo = true; mapaCargando = false;
        $('#mapaPlaceholder').classList.add('oculto');
        conCoords.forEach(crearPin);
        aplicarFiltros(false);
        ajustarVista(false);
        colaMapa.splice(0).forEach(fn => fn());
    });
}

function crearPin(a) {
    const wrap = document.createElement('div');
    wrap.className = 'tv-pin-wrap';
    wrap.setAttribute('role', 'button');
    wrap.setAttribute('aria-label', a.nombre);
    wrap.innerHTML = '<div class="tv-pin"><i class="fa-solid fa-store"></i></div>';
    wrap.addEventListener('click', e => { e.stopPropagation(); seleccionar(a.id, { desdeMapa: true }); });
    const marker = new maplibregl.Marker({ element: wrap, anchor: 'bottom' }).setLngLat([a.lng, a.lat]).addTo(map);
    pines.set(a.id, { marker, el: wrap });
}

function popupHTML(a) {
    const acciones = [];
    if (a.google) acciones.push(`<a href="${esc(a.google)}" target="_blank" rel="noopener" style="flex:1;text-align:center;background:#bb0114;color:#fff;font-weight:700;font-size:12px;padding:9px 10px;border-radius:999px;">Cómo llegar</a>`);
    if (a.waze) acciones.push(`<a href="${esc(a.waze)}" target="_blank" rel="noopener" style="text-align:center;border:1px solid #E5E5E5;color:#1b1c1c;font-weight:700;font-size:12px;padding:9px 14px;border-radius:999px;">Waze</a>`);
    return `<div style="padding:16px 16px 14px;min-width:230px">
        <div style="font-weight:700;font-size:15px;color:#1b1c1c;line-height:1.3;margin-bottom:6px">${esc(a.nombre)}</div>
        ${a.direccion ? `<div style="font-size:12.5px;color:#5c403c;margin-bottom:6px;line-height:1.45">${esc(a.direccion)}</div>` : ''}
        ${a.horario ? `<div style="font-size:12px;color:#5c403c;margin-bottom:4px">🕒 ${esc(a.horario)}</div>` : ''}
        ${a.telefono ? `<div style="font-size:12px;color:#5c403c;margin-bottom:4px">📞 ${esc(a.telefono)}</div>` : ''}
        <div style="display:flex;gap:8px;margin-top:12px">${acciones.join('')}</div>
    </div>`;
}

function abrirPopup(a) {
    if (popupActivo) popupActivo.remove();
    popupActivo = new maplibregl.Popup({ offset: [0, -50], closeButton: false, maxWidth: '300px', className: 'tv-popup' })
        .setLngLat([a.lng, a.lat]).setHTML(popupHTML(a)).addTo(map);
}

function seleccionar(id, opts = {}) {
    const a = porId.get(id);
    if (!a) return;
    idSeleccionada = id;
    $$('.ag-item').forEach(el => el.classList.toggle('is-active', +el.dataset.id === id));
    pines.forEach((p, k) => p.el.classList.toggle('is-active', k === id));

    const item = itemDe(id), panel = $('#stripAgencias');
    if (item && panel.scrollHeight > panel.clientHeight + 4 && opts.desdeMapa) {
        panel.scrollTo({ top: Math.max(0, item.offsetTop - panel.offsetTop - 12), behavior: 'smooth' });
    }
    if (!opts.desdeMapa && window.innerWidth < 1024) {
        $('#mapaContenedor').scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
    if (a.lat === null) return;

    cargarMapa();
    cuandoMapa(() => {
        map.flyTo({ center: [a.lng, a.lat], zoom: Math.max(map.getZoom(), 15), speed: 1.5, essential: true });
        abrirPopup(a);
    });
}
window.centrarAgencia = id => seleccionar(parseInt(id, 10));

function ajustarVista(animar = true) {
    if (!map) return;
    const b = new maplibregl.LngLatBounds();
    let n = 0;
    conCoords.filter(visible).forEach(a => { b.extend([a.lng, a.lat]); n++; });
    if (usuario) { b.extend([usuario.lng, usuario.lat]); n++; }
    if (!n) return;
    if (n === 1) { const c = b.getCenter(); map.easeTo({ center: c, zoom: 14, duration: animar ? 800 : 0 }); return; }
    map.fitBounds(b, { padding: { top: 70, bottom: 60, left: 60, right: 60 }, maxZoom: 14, duration: animar ? 900 : 0 });
}

/* ============================================================
   Ruta (línea azul estilo Google Maps)
   ============================================================ */
function pintarRuta() {
    if (!map || !rutaGeo) return;
    if (map.getSource('ruta')) { map.getSource('ruta').setData(rutaGeo); return; }
    map.addSource('ruta', { type: 'geojson', data: rutaGeo });
    map.addLayer({ id: 'ruta-casing', type: 'line', source: 'ruta', layout: { 'line-cap': 'round', 'line-join': 'round' },
        paint: { 'line-color': '#0b3d91', 'line-width': 9, 'line-opacity': rutaAprox ? 0 : 0.35 } });
    map.addLayer({ id: 'ruta-linea', type: 'line', source: 'ruta', layout: { 'line-cap': rutaAprox ? 'butt' : 'round', 'line-join': 'round' },
        paint: Object.assign({ 'line-color': '#1a73e8', 'line-width': 5.5 }, rutaAprox ? { 'line-dasharray': [1.6, 1.4] } : {}) });
}
function quitarRuta() {
    rutaGeo = null;
    if (map && map.getSource('ruta')) { map.removeLayer('ruta-linea'); map.removeLayer('ruta-casing'); map.removeSource('ruta'); }
}

async function obtenerRuta(origen, destino) {
    const ctl = new AbortController();
    const t = setTimeout(() => ctl.abort(), 7000);
    try {
        const url = `https://router.project-osrm.org/route/v1/driving/${origen.lng},${origen.lat};${destino.lng},${destino.lat}?overview=full&geometries=geojson`;
        const r = await fetch(url, { signal: ctl.signal });
        const j = await r.json();
        if (j.code !== 'Ok' || !j.routes || !j.routes[0]) return null;
        return { km: j.routes[0].distance / 1000, min: j.routes[0].duration / 60, geometry: j.routes[0].geometry };
    } catch (e) { return null; } finally { clearTimeout(t); }
}

/* ============================================================
   Ubicación del usuario -> sucursal más cercana
   ============================================================ */
function estadoBanner(estado) {
    $('#ubicIdle').classList.toggle('hidden', estado !== 'idle');
    $('#ubicCargando').classList.toggle('hidden', estado !== 'cargando');
    $('#ubicResultado').classList.toggle('hidden', estado !== 'ok');
    if (estado !== 'idle') $('#mensajeUbicacion').classList.add('hidden');
}
function avisoUbicacion(texto) {
    const m = $('#mensajeUbicacion');
    m.textContent = texto; m.classList.remove('hidden');
}

function solicitarUbicacion() {
    if (!navigator.geolocation) {
        estadoBanner('idle');
        avisoUbicacion('Tu navegador no permite compartir ubicación. Escribe tu colonia, ciudad o C.P. para buscar.');
        return;
    }
    $('#ubicCargandoTxt').textContent = 'Buscando tu ubicación...';
    estadoBanner('cargando');
    navigator.geolocation.getCurrentPosition(
        pos => procesarUbicacion(pos.coords.latitude, pos.coords.longitude),
        err => {
            estadoBanner('idle');
            const msgs = {
                1: 'No tenemos permiso para ver tu ubicación. Actívalo en tu navegador o escribe tu colonia, ciudad o C.P.',
                2: 'No pudimos determinar tu ubicación. Escribe tu colonia, ciudad o C.P. para buscar.',
                3: 'Tardó demasiado en responder. Inténtalo de nuevo o escribe tu colonia, ciudad o C.P.'
            };
            let m = msgs[err.code] || msgs[2];
            if (!window.isSecureContext) m = 'Para usar tu ubicación el sitio debe abrirse con HTTPS. Mientras tanto, escribe tu colonia, ciudad o C.P.';
            avisoUbicacion(m);
        },
        { enableHighAccuracy: false, timeout: 12000, maximumAge: 300000 }
    );
}

async function buscarDireccion(texto) {
    texto = texto.trim();
    if (!texto) return;
    $('#ubicCargandoTxt').textContent = 'Buscando esa ubicación...';
    estadoBanner('cargando');
    try {
        const r = await fetch('https://nominatim.openstreetmap.org/search?format=jsonv2&limit=1&accept-language=es&q=' + encodeURIComponent(texto));
        const j = await r.json();
        if (!j.length) throw new Error('sin resultados');
        procesarUbicacion(parseFloat(j[0].lat), parseFloat(j[0].lon));
    } catch (e) {
        estadoBanner('idle');
        avisoUbicacion('No encontramos esa ubicación. Prueba con la colonia y ciudad, o con tu código postal.');
    }
}

async function procesarUbicacion(lat, lng) {
    usuario = { lat, lng };
    const candidatas = conCoords
        .map(a => ({ a, km: distanciaKm(lat, lng, a.lat, a.lng) }))
        .sort((x, y) => x.km - y.km);
    if (!candidatas.length) {
        estadoBanner('idle');
        avisoUbicacion('Ninguna sucursal tiene ubicación registrada todavía.');
        return;
    }
    const { a: cercana, km: kmRecto } = candidatas[0];

    // Distancia en línea recta a cada tarjeta y reorden: más cercanas primero.
    const panel = $('#stripAgencias');
    candidatas.forEach(({ a, km }, i) => {
        const el = itemDe(a.id);
        if (!el) return;
        const chip = $('.chip-distancia', el);
        chip.textContent = km < 1 ? '< 1 km' : `${km < 10 ? km.toFixed(1) : Math.round(km)} km`;
        chip.classList.remove('hidden');
        el.classList.toggle('es-cercana', i === 0);
        $('.ag-badge-cercana', el).classList.toggle('hidden', i !== 0);
        panel.insertBefore(el, $('#mensajeSinResultados'));
    });
    panel.scrollTo({ top: 0, behavior: 'smooth' });

    // Ruta real por calles (si el servicio responde). Si no, línea punteada aproximada.
    let ruta = null, kmMostrar = kmRecto, minMostrar = (kmRecto * 1.35) / 35 * 60, aprox = true;
    if (kmRecto <= KM_MUY_LEJOS) {
        ruta = await obtenerRuta(usuario, cercana);
        if (ruta) { kmMostrar = ruta.km; minMostrar = ruta.min; aprox = false; }
    }
    asignada = { agencia: cercana, km: kmMostrar, min: minMostrar, aprox, lejos: kmRecto > KM_MUY_LEJOS };

    guardarAsignacion(cercana);
    asignarEnFormulario(cercana);
    renderResultado();

    cuandoMapa(() => {
        quitarRuta();
        if (!asignada.lejos) {
            rutaGeo = ruta
                ? { type: 'Feature', properties: {}, geometry: ruta.geometry }
                : { type: 'Feature', properties: {}, geometry: { type: 'LineString', coordinates: [[usuario.lng, usuario.lat], [cercana.lng, cercana.lat]] } };
            rutaAprox = !ruta;
            pintarRuta();
        }
        if (marcadorUsuario) marcadorUsuario.remove();
        const el = document.createElement('div');
        el.className = 'tv-user'; el.setAttribute('aria-label', 'Tu ubicación');
        marcadorUsuario = new maplibregl.Marker({ element: el }).setLngLat([usuario.lng, usuario.lat]).addTo(map);
        pines.forEach((p, id) => p.el.classList.toggle('es-cercana', id === cercana.id));

        const b = new maplibregl.LngLatBounds([usuario.lng, usuario.lat], [usuario.lng, usuario.lat]);
        b.extend([cercana.lng, cercana.lat]);
        if (rutaGeo && ruta) ruta.geometry.coordinates.forEach(c => b.extend(c));
        map.fitBounds(b, { padding: { top: 90, bottom: 70, left: 70, right: 70 }, maxZoom: 15, duration: 1100 });
        setTimeout(() => { idSeleccionada = cercana.id; $$('.ag-item').forEach(el => el.classList.toggle('is-active', +el.dataset.id === cercana.id)); }, 0);

        const chip = $('#mapaChip');
        chip.innerHTML = `<span class="material-symbols-outlined text-primary" style="font-size:18px">directions_car</span><span>${esc(fmtMin(asignada.min))} · ${esc(fmtKm(asignada.km))}${asignada.aprox ? ' aprox.' : ''}</span>`;
        chip.classList.toggle('hidden', asignada.lejos);
    });
    cargarMapa();
}

function renderResultado() {
    const { agencia: a, km, min, aprox, lejos } = asignada;
    const wa = a.whatsapp || WA_GENERAL;
    const tel = a.telefono_digitos || TEL_GENERAL;
    const botones = [
        a.google ? `<a class="ag-btn solid" href="${esc(a.google)}" target="_blank" rel="noopener"><span class="material-symbols-outlined" style="font-size:16px">directions</span> Cómo llegar</a>` : '',
        a.waze ? `<a class="ag-btn" href="${esc(a.waze)}" target="_blank" rel="noopener"><i class="fa-brands fa-waze"></i> Waze</a>` : '',
        wa ? `<a class="ag-btn wa" href="https://wa.me/${esc(wa)}?text=${encodeURIComponent('Hola Todo Viajes, quiero información. Me atiende la sucursal ' + a.nombre + '.')}" target="_blank" rel="noopener"><i class="fa-brands fa-whatsapp"></i> WhatsApp</a>` : '',
        tel ? `<a class="ag-btn" href="tel:+${esc(tel)}"><i class="fa-solid fa-phone"></i> Llamar</a>` : '',
        `<button type="button" class="ag-btn" id="btnCambiarUbicacion"><span class="material-symbols-outlined" style="font-size:16px">edit_location_alt</span> Cambiar ubicación</button>`
    ].join('');
    const detalle = lejos
        ? `Estás a ${esc(fmtKm(km))} de esta sucursal. Para agilizar, escríbenos por WhatsApp o llámanos.`
        : `${esc(fmtMin(min))} en auto · ${esc(fmtKm(km))}${aprox ? ' (aprox.)' : ''}`;
    $('#ubicResultado').innerHTML = `
        <div class="flex flex-col lg:flex-row lg:items-center gap-5">
            <div class="flex items-start gap-4 flex-1 min-w-0">
                <span class="w-12 h-12 flex-shrink-0 rounded-2xl bg-primary text-white flex items-center justify-center"><span class="material-symbols-outlined icon-fill">storefront</span></span>
                <div class="min-w-0">
                    <p class="text-xs font-bold text-primary mb-0.5">Tu sucursal más cercana</p>
                    <h3 class="text-lg font-bold text-on-surface leading-snug">${esc(a.nombre)}</h3>
                    ${a.direccion ? `<p class="text-sm text-on-surface-variant mt-0.5">${esc(a.direccion)}</p>` : ''}
                    <p class="text-sm font-semibold text-on-surface mt-2">${detalle}</p>
                    <p class="text-xs text-on-surface-variant mt-1">Ya la seleccionamos en el formulario de contacto.</p>
                </div>
            </div>
            <div class="flex flex-wrap gap-2 lg:max-w-[420px] lg:justify-end">${botones}</div>
        </div>`;
    estadoBanner('ok');
    $('#btnCambiarUbicacion').addEventListener('click', () => { estadoBanner('idle'); $('#inputUbicacion').focus(); });
}

/* Guardamos solo la sucursal asignada (no las coordenadas) por 7 días. */
function guardarAsignacion(a) {
    try { localStorage.setItem(CLAVE_ASIGNACION, JSON.stringify({ id: a.id, t: Date.now() })); } catch (e) {}
}
function leerAsignacion() {
    try {
        const d = JSON.parse(localStorage.getItem(CLAVE_ASIGNACION) || 'null');
        if (d && Date.now() - d.t < 7 * 864e5 && porId.has(d.id)) return d.id;
    } catch (e) {}
    return null;
}
function asignarEnFormulario(a) {
    const sel = $('#agencia_form');
    if (!sel) return;
    sel.value = String(a.id);
    let nota = $('#notaAgenciaAsignada');
    if (!nota) {
        nota = document.createElement('p');
        nota.id = 'notaAgenciaAsignada';
        nota.className = 'text-xs text-primary font-semibold mt-1.5';
        sel.insertAdjacentElement('afterend', nota);
    }
    nota.textContent = 'Seleccionada según tu ubicación.';
}

/* ============================================================
   Buscador + chips de ciudad
   ============================================================ */
function aplicarFiltros(reajustar = true) {
    const q = $('#inputBuscador').value.trim().toLowerCase();
    let visibles = 0;
    $$('.ag-item').forEach(card => {
        const okTexto = card.dataset.nombre.includes(q) || card.dataset.ciudad.includes(q) || card.dataset.estado.includes(q);
        const okZona = zonaActiva === '' || card.dataset.ciudad === zonaActiva;
        const ok = okTexto && okZona;
        card.style.display = ok ? '' : 'none';
        if (ok) visibles++;
        const p = pines.get(+card.dataset.id);
        if (p) p.el.style.display = ok ? '' : 'none';
    });
    $('#mensajeSinResultados').classList.toggle('hidden', visibles !== 0);
    if (reajustar) ajustarVista(true);
}
$('#inputBuscador').addEventListener('input', () => aplicarFiltros());
$$('.chip-zona').forEach(chip => chip.addEventListener('click', function () {
    zonaActiva = this.dataset.zona;
    $$('.chip-zona').forEach(c => {
        c.classList.remove('active', 'bg-primary', 'text-white', 'border-primary');
        c.classList.add('border-border-subtle', 'text-on-surface-variant');
    });
    this.classList.add('active', 'bg-primary', 'text-white', 'border-primary');
    this.classList.remove('border-border-subtle', 'text-on-surface-variant');
    aplicarFiltros();
}));

/* ============================================================
   Eventos de la lista y del banner
   ============================================================ */
$$('.ag-item').forEach(card => {
    const abrir = () => seleccionar(+card.dataset.id);
    card.addEventListener('click', e => { if (!e.target.closest('a,button')) abrir(); });
    card.addEventListener('keydown', e => { if ((e.key === 'Enter' || e.key === ' ') && e.target === card) { e.preventDefault(); abrir(); } });
});
$('#btnUsarUbicacion').addEventListener('click', solicitarUbicacion);
$('#formBuscarUbicacion').addEventListener('submit', e => { e.preventDefault(); buscarDireccion($('#inputUbicacion').value); });
$('#btnVerMapa').addEventListener('click', cargarMapa);

/* ============================================================
   Formulario de contacto y enlaces rápidos
   ============================================================ */
function actualizarBotonesFlotantes() {
    const btnWa = $('#btnCanalWhatsapp'), btnTel = $('#btnCanalLlamar');
    if (btnWa) btnWa.href = `https://wa.me/${WA_GENERAL}?text=Hola%20Todo%20Viajes,%20quiero%20informaci%C3%B3n`;
    if (btnTel) btnTel.href = `tel:+${TEL_GENERAL}`;
}

$('#formContactoMensaje').addEventListener('submit', function (e) {
    e.preventDefault();
    const form = e.target;
    const boton = $('#btnEnviarContactoMensaje'), botonTexto = $('#btnEnviarContactoMensajeTexto');
    const cajaExito = $('#mensajeExitoContacto'), cajaError = $('#mensajeErrorContacto'), cajaErrorTexto = $('#mensajeErrorContactoTexto');

    cajaError.classList.add('hidden'); cajaExito.classList.add('hidden');
    boton.disabled = true; botonTexto.textContent = 'Enviando...';

    fetch('ajax/enviar_contacto.php', { method: 'POST', body: new FormData(form) })
        .then(r => r.json())
        .then(data => {
            boton.disabled = false; botonTexto.textContent = 'Enviar mensaje';
            if (data.success) {
                form.reset();
                const nota = $('#notaAgenciaAsignada'); if (nota) nota.remove();
                cajaExito.classList.remove('hidden');
                cajaExito.scrollIntoView({ behavior: 'smooth', block: 'center' });
            } else {
                cajaErrorTexto.textContent = data.message || 'Ocurrió un problema al enviar tu mensaje. Intenta de nuevo.';
                cajaError.classList.remove('hidden');
            }
        })
        .catch(() => {
            boton.disabled = false; botonTexto.textContent = 'Enviar mensaje';
            cajaErrorTexto.textContent = 'No se pudo conectar con el servidor. Verifica tu conexión e intenta de nuevo.';
            cajaError.classList.remove('hidden');
        });
});

/* ============================================================
   Inicialización
   ============================================================ */
document.addEventListener('DOMContentLoaded', function () {
    actualizarBotonesFlotantes();

    // Carga el mapa cuando la sección está por entrar en pantalla.
    const cont = $('#mapaContenedor');
    if ('IntersectionObserver' in window) {
        const io = new IntersectionObserver(es => { if (es.some(e => e.isIntersecting)) { io.disconnect(); cargarMapa(); } }, { rootMargin: '500px 0px' });
        io.observe(cont);
    } else { cargarMapa(); }

    // ?agencia=ID (viene del banner del index): abre esa sucursal.
    const idUrl = parseInt(new URLSearchParams(window.location.search).get('agencia'), 10);
    if (idUrl && porId.has(idUrl)) setTimeout(() => seleccionar(idUrl), 300);

    // Si el usuario ya dio permiso antes, calcula la sucursal sin pedirlo otra vez.
    if (navigator.permissions && navigator.permissions.query) {
        navigator.permissions.query({ name: 'geolocation' }).then(p => {
            if (p.state === 'granted' && !idUrl) solicitarUbicacion();
            else if (p.state === 'denied') avisoUbicacion('El permiso de ubicación está bloqueado en tu navegador. Puedes escribir tu colonia, ciudad o C.P. para buscar tu sucursal.');
        }).catch(() => {});
    }

    // Recordatorio de la última sucursal asignada (sin repetir el permiso).
    const idPrevio = leerAsignacion();
    if (idPrevio && !idUrl) asignarEnFormulario(porId.get(idPrevio));
});
})();
</script>
</body>
</html>