<?php
declare(strict_types=1);

require_once('core/configuracion.inc.php');

$crud = new Crud();

/**
 * Trae las páginas activas de una edición, ordenadas numéricamente.
 */
function rv_obtener_paginas(Crud $crud, int $id_edicion): array
{
    error_log("====================================");
    error_log("ID EDICION RECIBIDO: " . $id_edicion);

    $res = $crud->select("*")
        ->from("revista_paginas")
        ->where("id_revista = {$id_edicion} AND estatus = '1'")
        ->order("CAST(numero_pagina AS UNSIGNED) ASC")
        ->execute();

    $lista = $crud->listar($res);

    error_log("TOTAL PAGINAS: " . count($lista));
    error_log(print_r($lista, true));

    $paginas = [];

    foreach ($lista as $p) {
        $paginas[] = [
            'id_pagina'     => (int)$p['id_pagina'],
            'numero_pagina' => (int)$p['numero_pagina'],
            'imagen_url'    => $p['imagen_url'] ?? '',
        ];
    }

    return $paginas;
}

/**
 * Resuelve la imagen de portada de una edición: usa portada_imagen si existe,
 * y si no, cae de vuelta a la primera página activa.
 */
function rv_resolver_portada(array $edicion, array $paginas): string
{
    if (!empty($edicion['portada_imagen'])) {
        return $edicion['portada_imagen'];
    }
    return $paginas[0]['imagen_url'] ?? '';
}

// Flujo AJAX Público: obtener páginas + metadata de una edición (usado al cambiar
// de edición en el sidebar/catálogo, sin recargar la página completa).
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'obtener_paginas') {
    header('Content-Type: application/json');
    $id_edicion = (int)($_POST['id_edicion'] ?? 0);

    $resEd = $crud->select("*")
        ->from("revista_ediciones")
        ->where("id_edicion = {$id_edicion} AND estatus = 'publicada'")
        ->execute();
    $listaEd = $crud->listar($resEd);
    $edicion = $listaEd[0] ?? null;

    if (!$edicion) {
        echo json_encode(["success" => false, "message" => "Edición no encontrada."]);
        exit;
    }

    $paginas = rv_obtener_paginas($crud, $id_edicion);

    echo json_encode([
        "success"  => true,
        "edicion"  => [
            'id_edicion'     => (int)$edicion['id_edicion'],
            'titulo'         => $edicion['titulo'],
            'volumen'        => $edicion['volumen'],
            'numero_edicion' => $edicion['numero_edicion'],
            'tagline'        => $edicion['tagline'],
            'portada_imagen' => rv_resolver_portada($edicion, $paginas),
        ],
        "paginas" => $paginas,
    ]);
    exit;
}

// Ediciones publicadas (única fuente de verdad para el front público)
$res_ed = $crud->select("*")
    ->from("revista_ediciones")
    ->where("estatus = 'publicada'")
    ->order("orden ASC, fecha_publicacion DESC, id_edicion DESC")
    ->execute();

$ediciones = $crud->listar($res_ed);
$edicion_destacada = $ediciones[0] ?? null;

// Deep-link opcional (usado por el botón "Compartir"): si la URL trae ?id_edicion=,
// se muestra esa edición como destacada en vez de la más reciente. No altera las
// consultas SQL ni el comportamiento por defecto cuando no viene el parámetro.
if (isset($_GET['id_edicion'])) {
    $id_edicion_solicitada = (int)$_GET['id_edicion'];
    foreach ($ediciones as $ed) {
        if ((int)$ed['id_edicion'] === $id_edicion_solicitada) {
            $edicion_destacada = $ed;
            break;
        }
    }
}

$paginas_destacada = $edicion_destacada
    ? rv_obtener_paginas($crud, (int)$edicion_destacada['id_edicion'])
    : [];

$portada_destacada = $edicion_destacada
    ? rv_resolver_portada($edicion_destacada, $paginas_destacada)
    : '';

// Solo la siguiente edición publicada (1), para el sidebar "Última edición"
$ediciones_recientes = array_slice(
    array_filter($ediciones, fn($ed) => $edicion_destacada && $ed['id_edicion'] !== $edicion_destacada['id_edicion']),
    0,
    1
);
$edicion_reciente = $ediciones_recientes[0] ?? null;
?>
<!DOCTYPE html>
<html class="light" lang="es">
<head>
<meta charset="utf-8"/>
<meta content="width=device-width, initial-scale=1.0" name="viewport"/>
<title>Revista Digital - Todo Viajes</title>
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;700;800&family=Inter:wght@400;500;600&display=swap" rel="stylesheet"/>
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet"/>
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<!-- Motor de renderizado del visor: StPageFlip -->
<script src="https://cdn.jsdelivr.net/npm/page-flip@2.0.7/dist/js/page-flip.browser.js"></script>
<!-- Generación de PDF (descarga/compartir de la revista completa, no imagen por imagen) -->
<script src="https://cdn.jsdelivr.net/npm/jspdf@2.5.2/dist/jspdf.umd.min.js"></script>
<script id="tailwind-config">
      tailwind.config = {
        darkMode: "class",
        theme: {
          extend: {
            "colors": {
                    "outline": "#916f6b",
                    "secondary-fixed-dim": "#c8c6c5",
                    "primary-fixed-dim": "#ffb4ab",
                    "text-secondary": "#A5A5A5",
                    "on-error": "#ffffff",
                    "on-primary-container": "#fffbff",
                    "secondary-container": "#e2dfde",
                    "surface-container": "#f0eded",
                    "surface-container-low": "#f6f3f2",
                    "primary-fixed": "#ffdad6",
                    "on-tertiary-container": "#fbfcff",
                    "background": "#fbf9f8",
                    "inverse-surface": "#303030",
                    "on-error-container": "#93000a",
                    "inverse-primary": "#ffb4ab",
                    "error": "#ba1a1a",
                    "on-secondary-fixed": "#1c1b1b",
                    "on-primary-fixed-variant": "#93000d",
                    "tertiary-fixed-dim": "#79d1ff",
                    "secondary": "#5f5e5e",
                    "surface": "#fbf9f8",
                    "on-surface": "#1b1c1c",
                    "surface-container-lowest": "#ffffff",
                    "on-tertiary-fixed-variant": "#004c68",
                    "outline-variant": "#e6bdb8",
                    "on-tertiary": "#ffffff",
                    "surface-tint": "#bf0616",
                    "surface-container-highest": "#e4e2e1",
                    "error-container": "#ffdad6",
                    "rating-gold": "#FFB800",
                    "on-tertiary-fixed": "#001e2c",
                    "on-secondary-fixed-variant": "#474746",
                    "surface-muted": "#F5F5F5",
                    "on-primary-fixed": "#410002",
                    "surface-container-high": "#eae8e7",
                    "secondary-fixed": "#e5e2e1",
                    "surface-dim": "#dcd9d9",
                    "on-primary": "#ffffff",
                    "on-secondary-container": "#636262",
                    "on-background": "#1b1c1c",
                    "on-secondary": "#ffffff",
                    "surface-variant": "#e4e2e1",
                    "inverse-on-surface": "#f3f0f0",
                    "primary": "#bb0114",
                    "on-surface-variant": "#5c403c",
                    "tertiary": "#006386",
                    "tertiary-container": "#007da8",
                    "border-subtle": "#E5E5E5",
                    "tertiary-fixed": "#c3e8ff",
                    "surface-bright": "#fbf9f8",
                    "primary-container": "#e02929"
            },
            "borderRadius": {
                    "DEFAULT": "0.25rem",
                    "lg": "0.5rem",
                    "xl": "0.75rem",
                    "full": "9999px"
            },
            "spacing": {
                    "margin-desktop": "40px",
                    "gutter": "24px",
                    "container-max": "1280px",
                    "margin-mobile": "16px",
                    "base": "8px"
            },
            "fontFamily": {
                    "body-md": ["Inter"],
                    "price-display": ["Montserrat"],
                    "body-lg": ["Inter"],
                    "label-md": ["Inter"],
                    "headline-lg-mobile": ["Montserrat"],
                    "headline-xl": ["Montserrat"],
                    "headline-lg": ["Montserrat"],
                    "headline-md": ["Montserrat"]
            },
            "fontSize": {
                    "body-md": ["16px", {"lineHeight": "24px", "fontWeight": "400"}],
                    "price-display": ["20px", {"lineHeight": "24px", "fontWeight": "700"}],
                    "body-lg": ["18px", {"lineHeight": "28px", "fontWeight": "400"}],
                    "label-md": ["14px", {"lineHeight": "20px", "fontWeight": "600"}],
                    "headline-lg-mobile": ["28px", {"lineHeight": "34px", "fontWeight": "700"}],
                    "headline-xl": ["48px", {"lineHeight": "56px", "letterSpacing": "-0.02em", "fontWeight": "700"}],
                    "headline-lg": ["32px", {"lineHeight": "40px", "fontWeight": "700"}],
                    "headline-md": ["24px", {"lineHeight": "32px", "fontWeight": "600"}]
            }
          },
        },
      }
    </script>
<style>
        .material-symbols-outlined {
            font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
            display: inline-block;
            vertical-align: middle;
        }
        .flipbook-container {
            perspective: 1500px;
        }
        .glass-ui {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        /* ---------- StPageFlip: hojas del libro ---------- */
        #rv-book-mount {
            touch-action: pan-y;
        }
        #rv-book-mount .page {
            background-color: #ffffff;
            width: 100%;
            height: 100%;
            overflow: hidden;
        }
        #rv-book-mount .page img {
            width: 100%;
            height: 100%;
            object-fit: contain;
            display: block;
            pointer-events: none;
            -webkit-user-drag: none;
        }
        #rv-book-mount .page.page-cover {
            background-color: #f0eded;
        }
        #rv-book-mount .page .page-placeholder {
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: rgba(0,0,0,0.25);
            font-size: 48px;
        }
        .stf__parent {
            margin: 0 auto;
        }
        .stf__wrapper {
            touch-action: pan-y;
        }
    </style>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>
<body class="bg-background text-on-surface font-body-md">
<?php $nav_activo = 'revista'; include __DIR__ . '/elements/nav.php'; ?>

<main class="pt-32 pb-20 px-margin-mobile md:px-margin-desktop max-w-container-max mx-auto">
<!-- Section Header -->
<div class="mb-12 text-center md:text-left">
<h1 class="text-headline-xl font-headline-xl text-primary mb-2">Ediciones Todo Viajes</h1>
<p class="text-body-lg font-body-lg text-secondary max-w-2xl">
                Explora el mundo a través de nuestras páginas. Descubre destinos, promociones y experiencias de nuestras agencias afiliadas.
            </p>
</div>

<?php if (!$edicion_destacada): ?>

    <div class="bg-surface-container-low rounded-[40px] p-16 text-center shadow-sm border border-outline-variant/10">
        <span class="material-symbols-outlined text-6xl text-secondary/40 mb-3">auto_stories</span>
        <p class="text-secondary">Por el momento no hay ediciones publicadas de la revista. ¡Vuelve pronto!</p>
    </div>

<?php else: ?>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-gutter items-start">

<!-- Sidebar "Última edición" (4 cols) — order-1 en móvil para que el banner vaya arriba -->
<aside class="order-1 lg:order-2 lg:col-span-4">
<div class="bg-surface-container-low rounded-[40px] p-8 shadow-sm border border-outline-variant/10">
<div class="flex items-center justify-between mb-8">
<h3 class="text-headline-md font-headline-md text-primary">Última Edición</h3>
<span class="material-symbols-outlined text-primary">history</span>
</div>
<?php if (!$edicion_reciente): ?>
<p class="text-secondary text-sm">Por ahora esta es la única edición publicada.</p>
<?php else: ?>
<?php
    $paginas_reciente = rv_obtener_paginas($crud, (int)$edicion_reciente['id_edicion']);
    $portada_reciente = rv_resolver_portada($edicion_reciente, $paginas_reciente);
?>
<div class="group cursor-pointer" onclick="rvCargarEdicion(<?php echo (int)$edicion_reciente['id_edicion']; ?>, true)">
<div class="aspect-[3/4] rounded-2xl overflow-hidden mb-3 shadow-md group-hover:shadow-xl group-hover:-translate-y-2 transition-all duration-300 bg-surface-variant">
<?php if (!empty($portada_reciente)): ?>
<img class="w-full h-full object-cover" src="<?php echo htmlspecialchars($portada_reciente, ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($edicion_reciente['titulo'], ENT_QUOTES, 'UTF-8'); ?>">
<?php else: ?>
<div class="w-full h-full flex items-center justify-center text-secondary/40">
<span class="material-symbols-outlined text-3xl">image_not_supported</span>
</div>
<?php endif; ?>
</div>
<p class="text-label-md font-label-md text-center group-hover:text-primary transition-colors truncate"><?php echo htmlspecialchars($edicion_reciente['titulo'], ENT_QUOTES, 'UTF-8'); ?></p>
</div>
<?php endif; ?>
<button onclick="document.getElementById('catalogo-completo').scrollIntoView({behavior:'smooth'})" class="w-full mt-10 py-4 border-2 border-primary text-primary rounded-full font-bold hover:bg-primary hover:text-white transition-all flex items-center justify-center gap-2">
                        Ver Catálogo Completo
                        <span class="material-symbols-outlined">arrow_forward</span>
</button>
</div>
</aside>

<!-- Main Flipbook Container (8 cols) -->
<div class="order-2 lg:order-1 lg:col-span-8">
<div id="rv-flipbook-container" class="bg-surface-container-highest rounded-[40px] overflow-hidden shadow-2xl relative aspect-[16/10] group">

<!-- Motor StPageFlip: el libro (portada + páginas) se monta aquí; queda debajo de la portada cerrada -->
<div id="rv-book-mount" class="w-full h-full flex items-center justify-center"></div>

<!-- Se muestra únicamente si la edición no tiene páginas -->
<div id="rv-sin-paginas" class="absolute inset-0 flex flex-col items-center justify-center text-secondary/40" style="display:none;">
<span class="material-symbols-outlined text-5xl">image_not_supported</span>
</div>

<!-- Modo Portada (cerrada): se ve primero; al hacer clic se oculta y el libro se abre con el efecto real de StPageFlip -->
<div id="rv-portada-wrap" class="absolute inset-0 z-10 flex items-center justify-center bg-surface-container-highest cursor-pointer group/portada" onclick="rvAbrir()">
<img id="rv-img-portada" class="h-full object-contain shadow-2xl" src="" alt="Portada" style="display:none;">
<div id="rv-placeholder-portada" class="flex flex-col items-center justify-center text-secondary/40">
<span class="material-symbols-outlined text-5xl">image_not_supported</span>
</div>
<div class="absolute inset-0 flex flex-col items-center justify-center gap-3 bg-black/0 group-hover/portada:bg-black/40 transition-all duration-300 opacity-0 group-hover/portada:opacity-100">
<span class="material-symbols-outlined text-white" style="font-size:56px;">menu_book</span>
<span class="text-white font-bold text-label-md">Haz clic para abrir la revista</span>
</div>
</div>

<!-- Navigation Controls Overlay (solo visible con el libro abierto) -->
<div id="rv-nav-btns" class="absolute inset-0 pointer-events-none flex items-center justify-between px-6" style="display:none;">
<button id="rv-btn-prev" class="pointer-events-auto w-12 h-12 rounded-full bg-white/90 shadow-lg flex items-center justify-center hover:bg-primary hover:text-white transition-all group/btn">
<span class="material-symbols-outlined">chevron_left</span>
</button>
<button id="rv-btn-next" class="pointer-events-auto w-12 h-12 rounded-full bg-white/90 shadow-lg flex items-center justify-center hover:bg-primary hover:text-white transition-all group/btn">
<span class="material-symbols-outlined">chevron_right</span>
</button>
</div>

<!-- Flipbook Footer UI (solo visible con el libro abierto) -->
<div id="rv-footer-bar" class="absolute bottom-0 left-0 w-full bg-black/70 backdrop-blur-md p-4 flex items-center justify-between text-white text-xs" style="display:none;">
<div class="flex items-center gap-4">
<span id="rv-contador">- / -</span>
<div class="w-48 h-1.5 bg-white/20 rounded-full overflow-hidden">
<div id="rv-progreso" class="h-full bg-primary" style="width:0%"></div>
</div>
</div>
<div class="flex items-center gap-4">
<span id="rv-btn-zoom" class="material-symbols-outlined cursor-pointer hover:text-primary transition-colors" title="Zoom">zoom_in</span>
<span id="rv-btn-download" class="material-symbols-outlined cursor-pointer hover:text-primary transition-colors" title="Descargar">download</span>
<span id="rv-btn-share" class="material-symbols-outlined cursor-pointer hover:text-primary transition-colors" title="Compartir">share</span>
<span id="rv-btn-fullscreen" class="material-symbols-outlined cursor-pointer hover:text-primary transition-colors" title="Pantalla completa">fullscreen</span>
</div>
</div>

</div>
<!-- CTA Below Flipbook -->
<div class="mt-8 flex flex-col md:flex-row items-center justify-between bg-surface-container rounded-[24px] p-8 gap-6 shadow-sm border border-outline-variant/20">
<div class="flex-1">
<h4 class="text-headline-md font-headline-md text-on-surface mb-2">¿Te gusta lo que ves?</h4>
<p class="text-secondary">Obtén acceso exclusivo a reportajes extendidos y fotografía de alta resolución.</p>
</div>
</div>
</div>

</div>

<!-- Catálogo completo: todas las ediciones publicadas -->
<section id="catalogo-completo" class="mt-20">
<div class="flex flex-col gap-2 border-l-4 border-primary pl-4 mb-8">
<h3 class="text-headline-md font-headline-md text-on-surface">Hemeroteca completa</h3>
<p class="text-secondary">Todas nuestras ediciones publicadas.</p>
</div>
<div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6">
<?php foreach ($ediciones as $ed): ?>
<?php
    $paginas_ed = rv_obtener_paginas($crud, (int)$ed['id_edicion']);
    $portada_ed = rv_resolver_portada($ed, $paginas_ed);
?>
<div class="group flex flex-col gap-3 cursor-pointer" onclick="rvCargarEdicion(<?php echo (int)$ed['id_edicion']; ?>, true)">
<div class="w-full aspect-[3/4] rounded-2xl overflow-hidden shadow-md group-hover:shadow-xl transition-all duration-300 bg-surface-variant">
<?php if (!empty($portada_ed)): ?>
<img src="<?php echo htmlspecialchars($portada_ed, ENT_QUOTES, 'UTF-8'); ?>" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700">
<?php else: ?>
<div class="w-full h-full flex items-center justify-center text-secondary/40">
<span class="material-symbols-outlined text-3xl">image_not_supported</span>
</div>
<?php endif; ?>
</div>
<div>
<div class="flex justify-between items-center text-xs text-secondary font-semibold uppercase mb-1">
<span>Vol. <?php echo htmlspecialchars((string)($ed['volumen'] ?? '-'), ENT_QUOTES, 'UTF-8'); ?></span>
<span>#<?php echo htmlspecialchars((string)($ed['numero_edicion'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></span>
</div>
<h4 class="font-bold text-on-surface group-hover:text-primary transition-colors leading-tight">
<?php echo htmlspecialchars($ed['titulo'], ENT_QUOTES, 'UTF-8'); ?>
</h4>
<p class="text-xs text-secondary mt-1"><?php echo !empty($ed['fecha_publicacion']) ? date('M Y', strtotime($ed['fecha_publicacion'])) : ''; ?></p>
</div>
</div>
<?php endforeach; ?>
</div>
</section>

<?php endif; ?>

</main>

<!-- Footer -->
<footer id="footer-contacto" class="bg-[#1A1A1A] text-[#A5A5A5] mt-20">
<div class="max-w-container-max mx-auto px-margin-desktop py-12">
<div class="grid grid-cols-1 md:grid-cols-4 gap-gutter">
<div class="col-span-1 md:col-span-1">
<div class="text-headline-md font-headline-md text-on-primary mb-4">Todo Viajes</div>
<p class="text-body-md">Inspirando tus próximas aventuras con el respaldo de la red de expertos más confiable.</p>
</div>
<div>
<h5 class="text-white font-bold mb-4">Empresa</h5>
<ul class="space-y-2 text-label-md">
<li><a class="hover:text-on-primary transition-colors" href="#">Sobre Nosotros</a></li>
<li><a class="hover:text-on-primary transition-colors" href="./publicidad.php">Publicidad</a></li>
<li><a class="hover:text-on-primary transition-colors" href="#">Trabaja con nosotros</a></li>
</ul>
</div>
<div>
<h5 class="text-white font-bold mb-4">Soporte</h5>
<ul class="space-y-2 text-label-md">
<li><a class="hover:text-on-primary transition-colors" href="#">Contacto</a></li>
<li><a class="hover:text-on-primary transition-colors" href="#">Suscripciones</a></li>
<li><a class="hover:text-on-primary transition-colors" href="#">Preguntas Frecuentes</a></li>
</ul>
</div>
<div>
<h5 class="text-white font-bold mb-4">Síguenos</h5>
<div class="flex gap-4">
<a class="w-10 h-10 rounded-full bg-white/10 flex items-center justify-center hover:bg-primary transition-all" href="#">
<span class="material-symbols-outlined text-sm">public</span>
</a>
<a class="w-10 h-10 rounded-full bg-white/10 flex items-center justify-center hover:bg-primary transition-all" href="#">
<span class="material-symbols-outlined text-sm">favorite</span>
</a>
<a class="w-10 h-10 rounded-full bg-white/10 flex items-center justify-center hover:bg-primary transition-all" href="#">
<span class="material-symbols-outlined text-sm">alternate_email</span>
</a>
</div>
</div>
</div>
<div class="mt-12 pt-8 border-t border-secondary/30 flex flex-col md:flex-row justify-between items-center gap-4 text-xs">
<p>© <?php echo date('Y'); ?> Imacoptour Corp. Todo Viajes es una marca registrada.</p>
<div class="flex gap-6">
<a class="hover:text-white" href="#">Privacidad</a>
<a class="hover:text-white" href="#">Términos</a>
<a class="hover:text-white" href="#">Cookies</a>
</div>
</div>
</div>
</footer>

<script>
    // Micro-interaction para los botones de navegación del flipbook
    document.querySelectorAll('.group\\/btn').forEach(btn => {
        btn.addEventListener('mousedown', () => btn.style.transform = 'scale(0.9)');
        btn.addEventListener('mouseup', () => btn.style.transform = 'scale(1)');
    });

    // ---------- Flipbook (StPageFlip: motor real de pasar hoja) ----------
    let rvPaginas = <?php echo json_encode($paginas_destacada, JSON_UNESCAPED_UNICODE); ?>;
    let rvPortada = <?php echo json_encode($portada_destacada, JSON_UNESCAPED_UNICODE); ?>;
    let rvIdEdicionActual = <?php echo (int)($edicion_destacada['id_edicion'] ?? 0); ?>;
    let rvTituloEdicionActual = <?php echo json_encode($edicion_destacada['titulo'] ?? '', JSON_UNESCAPED_UNICODE); ?>;

    const rvBookMount = document.getElementById('rv-book-mount');
    const rvSinPaginas = document.getElementById('rv-sin-paginas');
    const rvFlipbookContainer = document.getElementById('rv-flipbook-container');
    const rvContador = document.getElementById('rv-contador');
    const rvProgreso = document.getElementById('rv-progreso');

    // Refs del modo portada (cerrada), independiente del motor StPageFlip
    const rvPortadaWrap = document.getElementById('rv-portada-wrap');
    const rvImgPortada = document.getElementById('rv-img-portada');
    const rvPhPortada = document.getElementById('rv-placeholder-portada');
    const rvNavBtns = document.getElementById('rv-nav-btns');
    const rvFooterBar = document.getElementById('rv-footer-bar');

    let rvPageFlip = null; // instancia activa de St.PageFlip

    // Pinta la imagen de portada (o su placeholder) en la vista cerrada
    function rvPintarPortada() {
        if (rvPortada) {
            rvImgPortada.src = rvPortada;
            rvImgPortada.style.display = '';
            rvPhPortada.style.display = 'none';
        } else {
            rvImgPortada.removeAttribute('src');
            rvImgPortada.style.display = 'none';
            rvPhPortada.style.display = 'flex';
        }
    }

    // Vuelve al estado inicial: portada cerrada visible, libro y controles ocultos
    function rvMostrarPortadaCerrada() {
        rvPintarPortada();
        rvPortadaWrap.style.display = 'flex';
        rvNavBtns.style.display = 'none';
        rvFooterBar.style.display = 'none';
    }

    // Abre la revista: oculta la portada y dispara la animación real de StPageFlip
    function rvAbrir() {
        if (!rvPageFlip) return;
        rvPortadaWrap.style.display = 'none';
        rvNavBtns.style.display = 'flex';
        rvFooterBar.style.display = 'flex';
        rvPageFlip.flipNext(); // anima la apertura de la portada (página 0) con el efecto real de StPageFlip
    }

    // Arma la lista completa de páginas a renderizar: portada (independiente) + páginas internas
    function rvArmarListaPaginas() {
        const lista = [];
        if (rvPortada) {
            lista.push({ imagen_url: rvPortada, esPortada: true });
        }
        (rvPaginas || []).forEach(p => lista.push(p));
        return lista;
    }

    // Convierte cada página en el <div class="page"><img ...></div> que exige StPageFlip
    function rvCrearNodoPagina(pagina) {
        const div = document.createElement('div');
        div.className = 'page' + (pagina.esPortada ? ' page-cover' : '');
        if (pagina.esPortada) {
            div.setAttribute('data-density', 'hard');
        }
        if (pagina.imagen_url) {
            const img = document.createElement('img');
            img.src = pagina.imagen_url;
            img.alt = pagina.esPortada ? 'Portada' : ('Página ' + (pagina.numero_pagina || ''));
            img.draggable = false;
            div.appendChild(img);
        } else {
            const ph = document.createElement('div');
            ph.className = 'page-placeholder';
            ph.innerHTML = '<span class="material-symbols-outlined">image_not_supported</span>';
            div.appendChild(ph);
        }
        return div;
    }

    // Link que apunta específicamente a esta edición (no a la página genérica del visor)
    function rvUrlEdicionActual() {
        const url = new URL(window.location.href);
        if (rvIdEdicionActual) {
            url.searchParams.set('id_edicion', rvIdEdicionActual);
        }
        return url.toString();
    }

    // Descarga una imagen y la convierte a data URL (necesario para incrustarla en el PDF)
    function rvImagenADataUrl(url) {
        return fetch(url)
            .then(res => {
                if (!res.ok) throw new Error('No se pudo obtener la imagen: ' + url);
                return res.blob();
            })
            .then(blob => new Promise((resolve, reject) => {
                const reader = new FileReader();
                reader.onload = () => resolve(reader.result);
                reader.onerror = reject;
                reader.readAsDataURL(blob);
            }));
    }

    // Dimensiones reales de una imagen (para que cada hoja del PDF respete su proporción)
    function rvDimensionesImagen(dataUrl) {
        return new Promise((resolve, reject) => {
            const img = new Image();
            img.onload = () => resolve({ w: img.naturalWidth, h: img.naturalHeight });
            img.onerror = reject;
            img.src = dataUrl;
        });
    }

    function rvFormatoDesdeDataUrl(dataUrl) {
        const m = /^data:image\/(\w+);/.exec(dataUrl);
        const tipo = m ? m[1].toUpperCase() : 'JPEG';
        return tipo === 'JPG' ? 'JPEG' : tipo;
    }

    // Nombre de archivo seguro a partir del título de la edición actual
    function rvNombreArchivoPdf() {
        const base = (rvTituloEdicionActual || 'revista')
            .trim().toLowerCase()
            .normalize('NFD').replace(/[\u0300-\u036f]/g, '')
            .replace(/[^a-z0-9]+/g, '_')
            .replace(/^_+|_+$/g, '');
        return (base || 'revista') + '.pdf';
    }

    // Construye un único PDF con la portada + todas las páginas de la edición actual
    async function rvConstruirPdf() {
        const listaPaginas = rvArmarListaPaginas().filter(p => p.imagen_url);
        if (!listaPaginas.length) return null;

        const { jsPDF } = window.jspdf;
        let pdf = null;

        for (let i = 0; i < listaPaginas.length; i++) {
            const dataUrl = await rvImagenADataUrl(listaPaginas[i].imagen_url);
            const { w, h } = await rvDimensionesImagen(dataUrl);
            const formatoImg = rvFormatoDesdeDataUrl(dataUrl);
            const orientacion = w >= h ? 'l' : 'p';

            if (!pdf) {
                pdf = new jsPDF({ orientation: orientacion, unit: 'px', format: [w, h], compress: true });
            } else {
                pdf.addPage([w, h], orientacion);
            }
            pdf.addImage(dataUrl, formatoImg, 0, 0, w, h, undefined, 'FAST');
        }

        return pdf;
    }


    async function rvInitBook(autoAbrir = false) {
        const listaPaginas = rvArmarListaPaginas();

        if (!listaPaginas.length) {
            if (rvPageFlip) {
                try { rvPageFlip.destroy(); } catch (e) {}
                rvPageFlip = null;
            }
            rvBookMount.innerHTML = '';
            rvSinPaginas.style.display = 'flex';
            rvPortadaWrap.style.display = 'none';
            rvNavBtns.style.display = 'none';
            rvFooterBar.style.display = 'none';
            rvContador.textContent = '0 / 0';
            rvProgreso.style.width = '0%';
            return;
        }
        rvSinPaginas.style.display = 'none';

        // 1. Nodos <div class="page"> que StPageFlip leerá
        const nodos = listaPaginas.map(p => rvCrearNodoPagina(p));

        // 2. Precargar imágenes antes de pasárselas a StPageFlip
        const promesas = nodos.map(n => {
            const img = n.querySelector('img');
            if (!img || img.complete) return Promise.resolve();
            return new Promise(resolve => {
                img.onload = resolve;
                img.onerror = resolve;
            });
        });
        await Promise.all(promesas);

        rvPintarPortada();

        if (!rvPageFlip) {
            // Primera vez: rvBookMount está vacío, se insertan los nodos y se crea StPageFlip
            rvBookMount.innerHTML = '';
            nodos.forEach(n => rvBookMount.appendChild(n));

            rvPageFlip = new St.PageFlip(rvBookMount, {
                width: 550,
                height: 733,
                size: 'stretch',
                minWidth: 250,
                maxWidth: 1400,
                minHeight: 350,
                maxHeight: 1800,
                maxShadowOpacity: 0.5,
                showCover: true,
                usePortrait: true,
                mobileScrollSupport: false,
                useMouseEvents: true,
                swipeDistance: 30,
                clickEventForward: true,
                drawShadow: true,
                flippingTime: 700
            });

            rvPageFlip.on('flip', () => rvActualizarUI());
            rvPageFlip.on('init', () => {
                rvActualizarUI();
                if (autoAbrir) {
                    rvPortadaWrap.style.display = 'none';
                    rvNavBtns.style.display = 'flex';
                    rvFooterBar.style.display = 'flex';
                    if (listaPaginas.length > 1) {
                        setTimeout(() => {
                            if (rvPageFlip) {
                                try { rvPageFlip.turnToPage(1); } catch (e) {}
                            }
                        }, 100);
                    }
                } else {
                    rvMostrarPortadaCerrada();
                }
            });

            rvPageFlip.loadFromHTML(rvBookMount.querySelectorAll('.page'));
        } else {
            // Ediciones siguientes: REUTILIZAMOS la misma instancia de StPageFlip con updateFromHtml()
            rvPageFlip.updateFromHtml(nodos);

            // Resetear la edición recién cargada a la primera página (índice 0)
            try {
                rvPageFlip.turnToPage(0);
            } catch (e) {
                console.error("Error al resetear la página a 0:", e);
            }

            rvActualizarUI();

            if (autoAbrir) {
                rvPortadaWrap.style.display = 'none';
                rvNavBtns.style.display = 'flex';
                rvFooterBar.style.display = 'flex';
                if (listaPaginas.length > 1) {
                    setTimeout(() => {
                        if (rvPageFlip) {
                            try { rvPageFlip.flipNext(); } catch (e) {}
                        }
                    }, 100);
                }
            } else {
                rvMostrarPortadaCerrada();
            }
        }
    }

    // Conserva el contador y la barra de progreso, ahora alimentados por la API de StPageFlip
    function rvActualizarUI() {
        if (!rvPageFlip) return;
        const total = rvPageFlip.getPageCount();
        const actual = rvPageFlip.getCurrentPageIndex();
        rvContador.textContent = `${Math.min(actual + 1, total)} / ${total}`;
        rvProgreso.style.width = Math.min(100, ((actual + 1) / total) * 100) + '%';
    }

    // Imagen de la página actualmente visible (para zoom/descarga)
    function rvImagenActual() {
        if (!rvPageFlip) return null;
        const pages = rvBookMount.querySelectorAll('.page');
        const idx = rvPageFlip.getCurrentPageIndex();
        const pagina = pages[idx] || pages[pages.length - 1];
        return pagina ? pagina.querySelector('img') : null;
    }

    document.getElementById('rv-btn-prev').addEventListener('click', () => rvPageFlip && rvPageFlip.flipPrev());
    document.getElementById('rv-btn-next').addEventListener('click', () => rvPageFlip && rvPageFlip.flipNext());

    // Navegación con teclado
    document.addEventListener('keydown', (e) => {
        if (!rvPageFlip || rvPortadaWrap.style.display !== 'none') return; // solo con el libro ya abierto
        if (e.key === 'ArrowLeft') rvPageFlip.flipPrev();
        if (e.key === 'ArrowRight') rvPageFlip.flipNext();
    });

    // Zoom: abre la página visible a tamaño completo (mismo comportamiento que antes)
    document.getElementById('rv-btn-zoom').addEventListener('click', () => {
        const img = rvImagenActual();
        if (img && img.src) window.open(img.src, '_blank');
    });

    // Descarga la revista COMPLETA como un único PDF (portada + todas las páginas),
    // no imagen por imagen.
    document.getElementById('rv-btn-download').addEventListener('click', async () => {
        const btn = document.getElementById('rv-btn-download');
        const iconoOriginal = btn.textContent;
        btn.textContent = 'hourglass_top';
        btn.style.pointerEvents = 'none';
        try {
            const pdf = await rvConstruirPdf();
            if (!pdf) {
                alert('Esta edición no tiene páginas para descargar.');
                return;
            }
            pdf.save(rvNombreArchivoPdf());
        } catch (e) {
            console.error(e);
            alert('No se pudo generar el PDF de la revista. Intenta nuevamente.');
        } finally {
            btn.textContent = iconoOriginal;
            btn.style.pointerEvents = '';
        }
    });

    // Comparte la REVISTA (no la página del visor): primero intenta enviar el PDF
    // completo como archivo si el navegador lo soporta; si no, comparte el enlace
    // directo a esta edición específica (?id_edicion=...).
    document.getElementById('rv-btn-share').addEventListener('click', async () => {
        const btn = document.getElementById('rv-btn-share');
        const url = rvUrlEdicionActual();
        const titulo = rvTituloEdicionActual ? `Revista Todo Viajes - ${rvTituloEdicionActual}` : 'Revista Todo Viajes';

        if (navigator.share && navigator.canShare) {
            const iconoOriginal = btn.textContent;
            try {
                btn.textContent = 'hourglass_top';
                btn.style.pointerEvents = 'none';
                const pdf = await rvConstruirPdf();
                if (pdf) {
                    const archivo = new File([pdf.output('blob')], rvNombreArchivoPdf(), { type: 'application/pdf' });
                    if (navigator.canShare({ files: [archivo] })) {
                        await navigator.share({ title: titulo, text: titulo, files: [archivo] });
                        return;
                    }
                }
            } catch (e) {
                if (e && e.name === 'AbortError') return; // el usuario cerró el diálogo de compartir
                // cualquier otro error: se continúa abajo y se comparte el enlace de la edición
            } finally {
                btn.textContent = iconoOriginal;
                btn.style.pointerEvents = '';
            }
        }

        if (navigator.share) {
            try {
                await navigator.share({ title: titulo, text: titulo, url });
                return;
            } catch (e) {}
        }

        try {
            await navigator.clipboard.writeText(url);
            alert('Enlace de esta edición copiado al portapapeles.');
        } catch (e) {
            alert(url);
        }
    });

    // Pantalla completa del visor (sin cambios)
    document.getElementById('rv-btn-fullscreen').addEventListener('click', () => {
        const el = rvFlipbookContainer;
        if (document.fullscreenElement) {
            document.exitFullscreen();
        } else if (el.requestFullscreen) {
            el.requestFullscreen();
        }
    });

    // Responsive: reajusta el libro (doble/una página) al cambiar tamaño de ventana
    let rvResizeTimeout = null;
    window.addEventListener('resize', () => {
        clearTimeout(rvResizeTimeout);
        rvResizeTimeout = setTimeout(() => {
            if (rvPageFlip) rvPageFlip.updateFromHtml(rvBookMount.querySelectorAll('.page'));
        }, 250);
    });

    // Cambiar de edición (sidebar / catálogo completo) sin recargar la página.
    // Misma firma y mismo endpoint AJAX que antes; solo cambia el mecanismo de renderizado.
    async function rvCargarEdicion(id_edicion, hacerScroll) {
        const fd = new FormData();
        fd.append('action', 'obtener_paginas');
        fd.append('id_edicion', id_edicion);

        try {
            const res = await fetch(window.location.pathname, {
                method: 'POST',
                body: fd
            });

            console.log("Status:", res.status);

            const texto = await res.text();
            console.log("Respuesta del servidor:");
            console.log(texto);

            const data = JSON.parse(texto);

            if (!data.success) {
                alert(data.message || 'No se pudo cargar la edición.');
                return;
            }

            rvPaginas = data.paginas;
            rvPortada = data.edicion.portada_imagen || (data.paginas[0] ? data.paginas[0].imagen_url : '');
            rvIdEdicionActual = data.edicion.id_edicion;
            rvTituloEdicionActual = data.edicion.titulo || '';
            await rvInitBook(true);

            // Refleja la edición actual en la URL para que "Compartir" siempre
            // apunte a esta edición específica (no rompe la carga vía AJAX).
            try {
                history.pushState({ id_edicion: rvIdEdicionActual }, '', rvUrlEdicionActual());
            } catch (e) {}

            if (hacerScroll) {
                rvFlipbookContainer.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        } catch (e) {
            console.error(e);
            alert('Ocurrió un error al cargar la edición.');
        }
    }

    rvInitBook();
</script>
<?php include __DIR__ . '/elements/floating_contact.php'; ?>
</body>
</html>