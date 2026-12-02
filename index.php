<?php
    require_once './core/configuracion.inc.php';
    include __DIR__ . '/elements/tarjeta_paquete.php';


    date_default_timezone_set('America/Mexico_City');
    $crud = new Crud; 
   ///hero banner
    $resHero = $crud->select("*")->from("hero_slides")
        ->where("activo = 1")
        ->order("orden ASC, id ASC")
        ->execute();
    $heroSlides = $crud->listar($resHero);

    // Velocidad del autoplay (ms), configurable desde admin/hero_slides.php
    $resVel = $crud->select("contenido")->from("index_config")->where("seccion = 'hero_carrusel'")->execute();
    $velData = $crud->listar($resVel);
    $heroVelocidad = (!empty($velData) && !empty($velData[0]['contenido'])) ? (int)$velData[0]['contenido'] : 4000;

    $sqlDestacados = "
    SELECT
        paquetes.*,
        categorias_paquetes.nombre AS categoria,
        agencias.nombre_comercial,
        (
            SELECT imagen_url
            FROM paquetes_imagenes
            WHERE paquetes_imagenes.id_paquete = paquetes.id_paquete
            ORDER BY id_imagen ASC
            LIMIT 1
        ) AS imagen,
        (
            SELECT GROUP_CONCAT(imagen_url ORDER BY id_imagen ASC SEPARATOR '||')
            FROM paquetes_imagenes
            WHERE paquetes_imagenes.id_paquete = paquetes.id_paquete
        ) AS imagenes_all
    FROM paquetes
    LEFT JOIN categorias_paquetes
        ON categorias_paquetes.id_categoria = paquetes.id_categoria
    LEFT JOIN agencias
        ON agencias.id_agencia = paquetes.id_agencia
    WHERE
        paquetes.estatus = 1
        AND paquetes.destacado = 1
        AND (
            paquetes.fecha_inicio_publicacion IS NULL
            OR paquetes.fecha_inicio_publicacion <= CURDATE()
        )
        AND (
            paquetes.fecha_fin_publicacion IS NULL
            OR paquetes.fecha_fin_publicacion >= CURDATE()
        )
    ORDER BY paquetes.orden ASC, paquetes.created_at DESC
    LIMIT 6
    ";

    $resDestacados = $crud->raw($sqlDestacados)->execute();

    $destacados = [];

    while ($fila = $crud->fetch($resDestacados)) {
        $destacados[] = $fila;
    }

    // dinamico index
    $resIndexConfig = $crud->select("*")->from("index_config")->execute();
    $filasIndexConfig = $crud->listar($resIndexConfig);

    $indexConfig = [];
    foreach ($filasIndexConfig as $fila) {
        $indexConfig[$fila['seccion']] = $fila;
    }

    function cfg(array $indexConfig, string $seccion, string $campo, string $default = ''): string
    {
        $valor = $indexConfig[$seccion][$campo] ?? '';
        return $valor !== '' && $valor !== null ? $valor : $default;
    }

    /**
     * Devuelve el CSS 
     */
    function cfg_font(array $indexConfig, string $seccion, string $campo, int $porDefecto): string
    {
        $valor = trim((string)($indexConfig[$seccion][$campo] ?? ''));

        if ($valor === '') {
            $px = $porDefecto;
        } elseif (preg_match('/^\d+$/', $valor)) {
            $px = (int)$valor;
        } elseif (preg_match('/^(\d+)px$/', $valor, $m)) {
            $px = (int)$m[1];
        } else {
            // Clase Tailwind heredada
            return '';
        }

        $px  = max(10, min(72, $px));
        $min = max(12, (int)round($px * 0.62));

        return sprintf('font-size: clamp(%dpx, %.2fvw + %dpx, %dpx);', $min, $px * 0.06, $min, $px);
    }


    function cfg_font_class(array $indexConfig, string $seccion, string $campo): string
    {
        $valor = trim((string)($indexConfig[$seccion][$campo] ?? ''));
        if ($valor === '' || preg_match('/^\d+(px)?$/', $valor)) {
            return '';
        }
        return $valor;
    }

    function cfg_lineas(array $indexConfig, string $seccion, array $default = []): array
    {
        $contenido = $indexConfig[$seccion]['contenido'] ?? '';
        if (trim((string)$contenido) === '') {
            return $default;
        }
        $lineas = preg_split('/\r\n|\r|\n/', $contenido);
        return array_values(array_filter(array_map('trim', $lineas), fn($l) => $l !== ''));
    }
?>

<!DOCTYPE html>
<html class="scroll-smooth" lang="es" data-paleta="colonial">
<head>
    <?php $page_title = 'Todo Viajes - Agencia de Viajes'; include __DIR__ . '/elements/head.php'; ?>
    <link href="https://fonts.googleapis.com/css2?family=Lato:wght@300;400;700;900&family=Open+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="preconnect" href="https://reservas.todoviajes.com.mx" crossorigin>
    <link rel="dns-prefetch" href="https://reservas.todoviajes.com.mx">
    <style>
        .carousel-slide { position: absolute; inset: 0; opacity: 0; transition: opacity 1s ease-in-out; background-size: cover; background-position: center; }
        .carousel-slide.active { opacity: 1; }
        .animate-fade-up { animation: fadeUp 0.8s ease-out forwards; }
        @keyframes fadeUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }


    </style>
    
    
</head>
<body class="bg-[#fbf9f8] text-[#1b1c1c] font-['Montserrat'] antialiased overflow-x-hidden">

<?php $nav_activo = 'index'; include __DIR__ . '/elements/nav.php'; ?>

    <main class="relative z-10">
        <!--
        <section class="relative min-h-screen w-full flex items-center justify-center overflow-hidden"
            <div class="absolute inset-0 z-0">
                <div class="carousel-slide active" style="background-image: url('./assets/img/banner/fondo2.png');"></div>
                <div class="carousel-slide" style="background-image: url('./assets/img/banner/fondo2.png');"></div>
                <div class="carousel-slide" style="background-image: url('img/fondo3.jpg');"></div>
            
                <div class="absolute inset-0 bg-black/40 z-10"></div>
            </div>

            <div class="relative z-20 text-center px-4 w-full max-w-5xl mx-auto">
            
                <h1 class="text-4xl md:text-6xl font-bold text-white mb-4 animate-fade-up">
                    Tu próxima aventura empieza aquí
                </h1>
            
                <div class="buscador mt-8 w-full">
                </div>
            </div>

        <   !--
          
            <style>
                .buscador > #widget_booking {
                    position: static !important;
                /* o position: relative; */
                    top: auto !important;
                    left: auto !important;
                    width: 100% !important;
                    margin: auto !important;
                }

                 .buscador > #widget_booking > .row > .col-md-12
                 {
                    display:flex;
                    justify-content:center;
                 }

            </style>

            <div style="position: absolute; bottom:-100%; z-index:99;" class="buscador w-full  rounded-3xl shadow-[50_100px_50px_rgba(0,0,0,0.15)]  min-h-[100px]">
                <script>
                    (function(doc, script) {
                        var js, fjs = doc.getElementsByTagName(script)[0],
                            add = function(url, id) {
                                if (doc.getElementById(id)) { return; }
                                js = doc.createElement(script);
                                js.src = url;
                                js.async = true;
                                id && (js.id = id);
                                fjs.parentNode.insertBefore(js, fjs);
                            };
                        add('https://reservas.todoviajes.com.mx/widget/engine?target=.buscador&lang=es', 'js-xpc-widget');
                    }(document, 'script'));
                </script>
            </div>

        
        </section>
        -->

        <style>
            
            .banner-carrusel{
                width:100%;
                height:100%;
                overflow:hidden;
                
                
            }
           .banner-track{
                display:flex;
                width:100%;
                height:100%;
                transition:transform .8s ease-in-out;
            }

            .banner-slide{
                flex:0 0 100%;
                width:100%;
                height:100%;
                background-size:cover;
                background-position:center;
                background-repeat:no-repeat;
                display:block;
                position:relative; 
            }

            /*  carrusel hero */
            .hero-nav{
                position:absolute;
                top:50%;
                transform:translateY(-50%);
                z-index:15;
                width:46px;
                height:46px;
                border:none;
                border-radius:9999px;
                background:rgba(0,0,0,.35);
                color:#fff;
                font-size:20px;
                cursor:pointer;
                transition:background .25s;
            }
            .hero-nav:hover{ background:rgba(187,1,20,.85); }
            .hero-prev{ left:18px; }
            .hero-next{ right:18px; }

            .hero-dots{
                position:absolute;
                bottom:26px;
                left:50%;
                transform:translateX(-50%);
                z-index:15;
                display:flex;
                gap:9px;
            }
            .hero-dot{
                width:10px; height:10px;
                border-radius:9999px;
                border:none;
                background:rgba(255,255,255,.5);
                cursor:pointer;
                padding:0;
                transition:background .25s, width .25s;
            }
            .hero-dot.activo{ background:#fff; width:26px; }

            @media (max-width: 767px){
                .hero-nav{ width:36px; height:36px; font-size:15px; }
                .hero-prev{ left:8px; }
                .hero-next{ right:8px; }
            }

            html, body {
                overflow-x: hidden;
                width: 100%;
            }

            /* Caja del buscador */
            .buscador {
                width: 100%;
                max-width: 100%;
                overflow: visible;
                background: rgba(255, 255, 255, .82);
                -webkit-backdrop-filter: blur(10px);
                backdrop-filter: blur(10px);
                border: 1px solid rgba(255, 255, 255, .55);
                border-radius: 14px;
                box-shadow: 0 18px 45px rgba(0, 0, 0, .22);
                padding: 22px 26px 18px;
            }

            @media (max-width: 768px) {
                .buscador { padding: 16px 14px 12px; border-radius: 12px; }
            }

            .buscador #widget_booking,
            .buscador #widget_booking .row,
            .buscador #widget_booking .panel,
            .buscador #widget_booking .panel-body,
            .buscador #widget_booking .tab-content,
            .buscador #widget_booking .tab-pane {
                background: transparent !important;
                border: none !important;
                box-shadow: none !important;
            }

            .buscador #widget_booking input[type="text"],
            .buscador #widget_booking input[type="date"],
            .buscador #widget_booking select,
            .buscador #widget_booking .form-control {
                background-color: #fff !important;
                border: 1px solid #e2e8f0 !important;
                border-radius: 8px !important;
                color: #1b1c1c !important;
            }

            .buscador #widget_booking label,
            .buscador #widget_booking .control-label {
                color: #1b1c1c !important;
                font-weight: 600 !important;
            }

            .buscador #widget_booking .btn-primary,
            .buscador #widget_booking button[type="submit"],
            .buscador #widget_booking input[type="submit"] {
                background-color: #bb0114 !important;
                border-color: #bb0114 !important;
                color: #fff !important;
                border-radius: 8px !important;
                font-weight: 700 !important;
                letter-spacing: .02em;
            }
            .buscador #widget_booking .btn-primary:hover,
            .buscador #widget_booking button[type="submit"]:hover {
                background-color: #A6131A !important;
                border-color: #A6131A !important;
            }

            .buscador #widget_booking {
                width: 100% !important;
                max-width: 100% !important;
            }

            .buscador #widget_booking .row {
                margin-left: 0 !important;
                margin-right: 0 !important;
            }

            .container_widget {
                position: relative;
                width: 100%;
                padding-top: 12px;
                padding-bottom: 20px;
                margin-top: 16px;
                overflow: visible;
                max-height: none;
            }

            @media (max-width: 768px) {
                .container_widget {
                    width: 100%;
                    padding-top: 8px;
                    padding-bottom: 20px;
                    margin-top: 10px;
                    overflow: visible;
                    max-height: none;
                }
            }

            .hero-altura-fija { min-height: 96vh; }
            @media (max-width: 768px) {
                .hero-altura-fija { min-height: 69vh; }
            }

            /* ===== AJUSTE FINO DEL HERO */
            :root {
                --hero-buscador-colgar: 160px;
                --hero-texto-bajar: 30px;
            }
            @media (max-width: 768px) {
                :root { --hero-buscador-colgar: 36px; --hero-texto-bajar: 10px; }
            }

            #motor-reservas { margin-bottom: var(--hero-buscador-colgar); }
            #motor-reservas .container_widget { margin-bottom: calc(var(--hero-buscador-colgar) * -1); }

            .hero-texto {
                flex: 1 1 auto;
                display: flex; flex-direction: column; justify-content: center;
                width: 100%; max-width: 1100px;
                padding: calc(120px + var(--hero-texto-bajar) * 2) 24px 16px;
            }
            @media (max-width: 768px) {
                .hero-texto { padding-top: calc(104px + var(--hero-texto-bajar) * 2); }
            }

            .destacados-carrusel {
                padding: 0 50px;
            }

            .destacados-viewport {
                overflow: hidden;
                width: 100%;
            }

            .destacados-track {
                display: flex;
                gap: 1.5rem;
                padding: 4px 2px 10px;
                will-change: transform;
                transition: transform .6s cubic-bezier(.4,0,.2,1);
                cursor: grab;
                user-select: none;
            }
            .destacados-track.sin-transicion { transition: none; }
            .destacados-track.arrastrando { cursor: grabbing; }

            .destacado-item {
                flex: 0 0 100%;
            }
            .destacado-item img { pointer-events: none; } 
            .destacado-item > .imc-card { height: 100%; }

            @media (min-width: 768px) {
                .destacado-item { flex: 0 0 calc(50% - .75rem); }
            }
            @media (min-width: 1024px) {
                .destacado-item { flex: 0 0 calc(33.333% - 1rem); }
            }

            .destacados-dots {
                display: flex;
                justify-content: center;
                gap: 10px;
                margin-top: 28px;
            }
            .destacado-dot {
                width: 10px;
                height: 10px;
                border-radius: 999px;
                background: var(--imc-line);
                border: none;
                padding: 0;
                cursor: pointer;
                transition: all .3s ease;
            }
            .destacado-dot:hover { background: var(--imc-brand); }
            .destacado-dot.active {
                width: 28px;
                background: var(--imc-brand);
            }

            .carrusel-flecha {
                position: absolute;
                top: 50%;
                transform: translateY(-50%);
                background: #fff;
                color: var(--imc-text);
                border: 1px solid var(--imc-line);
                width: 44px;
                height: 44px;
                border-radius: 50%;
                display: flex;
                align-items: center;
                justify-content: center;
                cursor: pointer;
                box-shadow: 0 4px 12px rgba(0,0,0,.1);
                z-index: 5;
                transition: background .3s;
            }
            .carrusel-flecha:hover { background: var(--imc-brand); border-color: var(--imc-brand); color: #fff; }
            .flecha-izq { left: 0; }
            .flecha-der { right: 0; }
        </style>

        <section id="motor-reservas" class="relative hero-altura-fija w-full flex flex-col items-center justify-end">
            <div class="banner-carrusel absolute inset-0 z-0" data-velocidad="<?= (int)$heroVelocidad ?>">
                    <div class="banner-track">
                        <?php foreach ($heroSlides as $slide): ?>
                            <?php if (!empty($slide['enlace'])): ?>
                                <a class="banner-slide" href="<?= htmlspecialchars($slide['enlace'], ENT_QUOTES, 'UTF-8') ?>"
                                   style="background-image:url('./<?= htmlspecialchars($slide['imagen_url'], ENT_QUOTES, 'UTF-8') ?>');"></a>
                            <?php else: ?>
                                <div class="banner-slide"
                                     style="background-image:url('./<?= htmlspecialchars($slide['imagen_url'], ENT_QUOTES, 'UTF-8') ?>');"></div>
                            <?php endif; ?>
                        <?php endforeach; ?>

                        <?php if (empty($heroSlides)): ?>
                            <div class="banner-slide" style="background-color:#303030;"></div>
                        <?php endif; ?>
                    </div>

                    <?php if (count($heroSlides) > 1): ?>
                        <button class="hero-nav hero-prev" aria-label="Anterior">&#10094;</button>
                        <button class="hero-nav hero-next" aria-label="Siguiente">&#10095;</button>
                        <div class="hero-dots"></div>
                    <?php endif; ?>
            </div>

            <?php
                // ---------- Texto del hero > Página Principal  ----------
                $heroTitulo    = trim(cfg($indexConfig, 'hero', 'titulo'));
                $heroSubtitulo = trim(cfg($indexConfig, 'hero', 'subtitulo'));
                $heroLineas    = cfg_lineas($indexConfig, 'hero');
                $heroColorTit  = cfg($indexConfig, 'hero', 'color_titulo', '#ffffff');
                $heroColorTxt  = cfg($indexConfig, 'hero', 'color_texto', '#ffffff');
                $heroFuente    = cfg($indexConfig, 'hero', 'font_family', 'Montserrat');
                $heroPeso      = cfg($indexConfig, 'hero', 'font_weight', '700');

                $sombraTexto = static function (string $hex): string {
                    $hex = ltrim($hex, '#');
                    if (strlen($hex) !== 6) return '0 2px 16px rgba(0,0,0,.35)';
                    $lum = (0.299 * hexdec(substr($hex, 0, 2)) + 0.587 * hexdec(substr($hex, 2, 2)) + 0.114 * hexdec(substr($hex, 4, 2))) / 255;
                    return $lum > 0.6 ? '0 2px 16px rgba(0,0,0,.45)' : '0 1px 14px rgba(255,255,255,.75)';
                };
            ?>
            <?php if ($heroTitulo !== '' || $heroSubtitulo !== '' || !empty($heroLineas)): ?>
                <div class="relative z-20 hero-texto text-center animate-fade-up">
                    <?php if ($heroTitulo !== ''): ?>
                        <h1 class="<?php echo htmlspecialchars(cfg_font_class($indexConfig, 'hero', 'font_size_titulo')); ?>"
                            style="font-family: '<?php echo htmlspecialchars($heroFuente); ?>', sans-serif;
                                   font-weight: <?php echo htmlspecialchars($heroPeso); ?>;
                                   <?php echo cfg_font($indexConfig, 'hero', 'font_size_titulo', 46); ?>
                                   color: <?php echo htmlspecialchars($heroColorTit); ?>;
                                   text-shadow: <?php echo $sombraTexto($heroColorTit); ?>;
                                   line-height: 1.1; margin: 0 0 14px;">
                            <?php echo htmlspecialchars($heroTitulo); ?>
                        </h1>
                    <?php endif; ?>
                    <?php if ($heroSubtitulo !== ''): ?>
                        <p class="<?php echo htmlspecialchars(cfg_font_class($indexConfig, 'hero', 'font_size_texto')); ?>"
                           style="font-family: '<?php echo htmlspecialchars($heroFuente); ?>', sans-serif;
                                  <?php echo cfg_font($indexConfig, 'hero', 'font_size_texto', 20); ?>
                                  color: <?php echo htmlspecialchars($heroColorTxt); ?>;
                                  text-shadow: <?php echo $sombraTexto($heroColorTxt); ?>;
                                  margin: 0 auto 10px; max-width: 760px;">
                            <?php echo htmlspecialchars($heroSubtitulo); ?>
                        </p>
                    <?php endif; ?>
                    <?php foreach ($heroLineas as $linea): ?>
                        <p class="<?php echo htmlspecialchars(cfg_font_class($indexConfig, 'hero', 'font_size_texto')); ?>"
                           style="font-family: '<?php echo htmlspecialchars($heroFuente); ?>', sans-serif;
                                  font-weight: 600; letter-spacing: .04em;
                                  <?php echo cfg_font($indexConfig, 'hero', 'font_size_texto', 20); ?>
                                  color: <?php echo htmlspecialchars($heroColorTxt); ?>;
                                  text-shadow: <?php echo $sombraTexto($heroColorTxt); ?>;
                                  margin: 0 auto 6px; max-width: 760px;">
                            <?php echo htmlspecialchars($linea); ?>
                        </p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <div class="relative z-20 flex flex-col items-center px-4 w-full container_widget buscador-container">
                
                <style>
                    .buscador-container {
                        min-height: 220px;
                        padding-top: 25px;
                        padding-bottom: 25px;
                    }

                    .buscador > #widget_booking {
                        position: static !important;
                        top: auto !important;
                        left: auto !important;
                        width: 100% !important;
                        margin: auto !important;
                    }

                    .buscador > #widget_booking > .row > .col-md-12 {
                        display: flex;
                        justify-content: center !important;
                        width: 100%;
                        max-width: 100%;
                    }

                    #widget_booking * {
                        max-width: 100% !important;
                    }

                    @media (max-width: 992px) {
                        .buscador #widget_booking > .row > .col-md-12 {
                            padding-left: 0 !important;
                            padding-right: 0 !important;
                        }
                    }

                    @media (max-width: 768px) {
                        .buscador-container {
                            min-height: 0;
                            padding-top: 10px;
                            padding-bottom: 20px;
                        }
                    }
                </style>

                <div class="buscador w-full max-w-5xl relative">

                    <div id="buscadorSkeleton" class="buscador-skeleton animate-pulse" aria-hidden="true">
                        <div class="buscador-skeleton__tabs">
                            <div class="buscador-skeleton__tab buscador-skeleton__tab--active"></div>
                            <div class="buscador-skeleton__tab"></div>
                            <div class="buscador-skeleton__tab"></div>
                        </div>
                        <div class="buscador-skeleton__fields">
                            <div class="buscador-skeleton__field"></div>
                            <div class="buscador-skeleton__field"></div>
                            <div class="buscador-skeleton__field buscador-skeleton__field--sm"></div>
                            <div class="buscador-skeleton__field buscador-skeleton__field--sm"></div>
                            <div class="buscador-skeleton__btn"></div>
                        </div>
                    </div>

                    <script>
                        (function(doc, script) {
                            var js, fjs = doc.getElementsByTagName(script)[0],
                                add = function(url, id) {
                                    if (doc.getElementById(id)) { return; }
                                    js = doc.createElement(script);
                                    js.src = url;
                                    js.async = true;
                                    js.fetchPriority = 'high';
                                    id && (js.id = id);
                                    fjs.parentNode.insertBefore(js, fjs);
                                };
                            add('https://reservas.todoviajes.com.mx/widget/engine?target=.buscador&lang=es', 'js-xpc-widget');
                        }(document, 'script'));
                    </script>

                    <script>
                        (function () {
                            var contenedor = document.currentScript.closest('.buscador');
                            var skeleton = document.getElementById('buscadorSkeleton');
                            if (!contenedor || !skeleton) return;

                            var retirado = false;
                            function retirarSkeleton() {
                                if (retirado) return;
                                retirado = true;
                                skeleton.style.opacity = '0';
                                setTimeout(function () { skeleton.remove(); }, 250);
                                observer.disconnect();
                                clearTimeout(respaldo);
                            }

                            var observer = new MutationObserver(function () {
                                if (contenedor.querySelector('#widget_booking')) {
                                    retirarSkeleton();
                                }
                            });
                            observer.observe(contenedor, { childList: true, subtree: true });

                            var respaldo = setTimeout(retirarSkeleton, 6000);
                        })();
                    </script>
                </div>
            </div>
        </section>

        <style>
            .buscador-skeleton {
                display: flex;
                flex-direction: column;
                gap: 14px;
                transition: opacity .25s ease-out;
            }
            .buscador-skeleton__tabs { display: flex; gap: 10px; }
            .buscador-skeleton__tab {
                height: 14px; width: 90px; border-radius: 999px;
                background: rgba(27,28,28,.12);
            }
            .buscador-skeleton__tab--active { background: rgba(187,1,20,.28); width: 110px; }
            .buscador-skeleton__fields {
                display: grid;
                grid-template-columns: repeat(4, 1fr) auto;
                gap: 12px;
                align-items: center;
            }
            .buscador-skeleton__field { height: 44px; border-radius: 8px; background: rgba(27,28,28,.08); }
            .buscador-skeleton__btn { height: 44px; width: 120px; border-radius: 8px; background: rgba(187,1,20,.35); }
            @media (max-width: 768px) {
                .buscador-skeleton__fields { grid-template-columns: 1fr 1fr; }
                .buscador-skeleton__field--sm { grid-column: span 1; }
                .buscador-skeleton__btn { width: 100%; grid-column: span 2; }
            }
        </style>

                        <!-- BOTONES FLOTANTES -->
            <?php include __DIR__ . '/elements/floating_contact.php'; ?>

            <?php include __DIR__ . '/elements/boton_flyers.php'; ?>

            <!--(geolocalización) -->
            <div id="bannerAgenciaCercana"
                 class="fixed left-1/2 -translate-x-1/2 bottom-6 z-[998] hidden bg-white rounded-2xl shadow-2xl border border-[#e6bdb8] px-5 py-4 max-w-[92%] md:max-w-md flex items-center gap-4">
                <div class="w-11 h-11 rounded-full bg-[#fde8e8] flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-[#bb0114]">location_on</span>
                </div>
                <div class="text-left flex-1">
                    <p class="text-sm text-[#5f5e5e]">Tu sucursal más cercana:</p>
                    <p id="bannerAgenciaNombre" class="font-bold text-[#1b1c1c]"></p>
                    <a id="bannerAgenciaLink" href="#" class="text-sm text-[#bb0114] font-semibold hover:underline">Ver detalles</a>
                </div>
                <button onclick="document.getElementById('bannerAgenciaCercana').classList.add('hidden')"
                        class="text-[#5f5e5e] hover:text-[#1b1c1c] text-xl leading-none">&times;</button>
            </div>

            <script src="assets/js/geo-location.js"></script>
            <script>

            TodoViajesGeo.sugerirAgencia({
                onAgencia: function (a) {
                    document.getElementById('bannerAgenciaNombre').textContent =
                        a.nombre_comercial + ' — ' + a.distancia_km + ' km';
                    document.getElementById('bannerAgenciaLink').href =
                        'contacto.php?agencia=' + a.id_agencia;
                    document.getElementById('bannerAgenciaCercana').classList.remove('hidden');
                },
                onError: function (msg) {

                    console.debug('[geo]', msg);
                }
            });
            </script>

        <section class="max-w-[1280px] mx-auto px-4 md:px-8 py-16 mt-8">

            <div class="imc-section-head">
                <h2>Promociones destacadas</h2>
            </div>
 
            <div class="destacados-carrusel relative">

                <button class="carrusel-flecha flecha-izq" aria-label="Anterior">
                    <span class="material-symbols-outlined">chevron_left</span>
                </button>

                <div class="destacados-viewport">
                    <div class="destacados-track">
                        <?php foreach ($destacados as $paquete): ?>
                            <div class="destacado-item">
                                <?php
                                    $urlBase = '';
                                    include __DIR__ . '/elements/tarjeta_imacop.php';
                                ?>
                            </div>
                        <?php endforeach; ?>

                        <?php if (count($destacados) == 0): ?>
                            <div class="col-span-full text-center py-10 w-full">
                                <p class="text-gray-500">Por el momento no hay paquetes destacados disponibles.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <button class="carrusel-flecha flecha-der" aria-label="Siguiente">
                    <span class="material-symbols-outlined">chevron_right</span>
                </button>

                <?php if (count($destacados) > 0): ?>
                    <div class="destacados-dots"></div>
                <?php endif; ?>

            </div>

        </section>
        <div class="text-center mt-12">

            <a href="publicidad"
            class="inline-flex items-center bg-[#bb0114] hover:bg-[#e02929] text-white px-8 py-4 rounded-full font-bold transition">

                Ver todos los paquetes

            </a>

        </div>

        <script>
            document.querySelectorAll(".destacados-carrusel").forEach(carrusel => {
                const viewport = carrusel.querySelector(".destacados-viewport");
                const track = carrusel.querySelector(".destacados-track");
                const items = Array.from(carrusel.querySelectorAll(".destacado-item"));
                const btnIzq = carrusel.querySelector(".flecha-izq");
                const btnDer = carrusel.querySelector(".flecha-der");
                const dotsWrap = carrusel.querySelector(".destacados-dots");

                if (!track || items.length === 0) return;

                let visibles = calcularVisibles();
                let indice = 0;
                let autoplayId = null;
                let arrastrando = false;
                let inicioX = 0;
                let desplazamientoInicial = 0;
                let desplazamientoActual = 0;

                function calcularVisibles() {
                    const ancho = window.innerWidth;
                    if (ancho >= 1024) return 3;
                    if (ancho >= 768) return 2;
                    return 1;
                }

                function obtenerPaso() {
                    const gap = parseFloat(getComputedStyle(track).gap) || 0;
                    return items[0].getBoundingClientRect().width + gap;
                }

                function indiceMaximo() {
                    return Math.max(0, items.length - visibles);
                }

                function irA(nuevoIndice, animar = true) {
                    indice = Math.max(0, Math.min(nuevoIndice, indiceMaximo()));
                    track.classList.toggle("sin-transicion", !animar);
                    track.style.transform = `translateX(-${indice * obtenerPaso()}px)`;
                    actualizarPuntos();
                }

                function siguiente() {
                    irA(indice >= indiceMaximo() ? 0 : indice + 1);
                }

                function anterior() {
                    irA(indice <= 0 ? indiceMaximo() : indice - 1);
                }

                function construirPuntos() {
                    if (!dotsWrap) return;
                    dotsWrap.innerHTML = "";
                    const total = indiceMaximo() + 1;
                    if (total <= 1) return;
                    for (let d = 0; d < total; d++) {
                        const punto = document.createElement("button");
                        punto.className = "destacado-dot" + (d === indice ? " active" : "");
                        punto.setAttribute("aria-label", `Ir al paquete ${d + 1}`);
                        punto.addEventListener("click", () => { irA(d); reiniciarAutoplay(); });
                        dotsWrap.appendChild(punto);
                    }
                }

                function actualizarPuntos() {
                    if (!dotsWrap) return;
                    dotsWrap.querySelectorAll(".destacado-dot").forEach((p, i) => {
                        p.classList.toggle("active", i === indice);
                    });
                }

                function iniciarAutoplay() {
                    if (items.length <= visibles) return;
                    autoplayId = setInterval(siguiente, 4500);
                }

                function detenerAutoplay() {
                    if (autoplayId) clearInterval(autoplayId);
                    autoplayId = null;
                }

                function reiniciarAutoplay() {
                    detenerAutoplay();
                    iniciarAutoplay();
                }

                btnDer && btnDer.addEventListener("click", () => { siguiente(); reiniciarAutoplay(); });
                btnIzq && btnIzq.addEventListener("click", () => { anterior(); reiniciarAutoplay(); });

                carrusel.addEventListener("mouseenter", detenerAutoplay);
                carrusel.addEventListener("mouseleave", iniciarAutoplay);

                function inicioArrastre(e) {
                    arrastrando = true;
                    track.classList.add("arrastrando", "sin-transicion");
                    inicioX = e.touches ? e.touches[0].clientX : e.clientX;
                    desplazamientoInicial = -indice * obtenerPaso();
                    desplazamientoActual = desplazamientoInicial;
                    huboArrastre = false;
                    detenerAutoplay();
                }

                function moverArrastre(e) {
                    if (!arrastrando) return;
                    const x = e.touches ? e.touches[0].clientX : e.clientX;
                    desplazamientoActual = desplazamientoInicial + (x - inicioX);
                    track.style.transform = `translateX(${desplazamientoActual}px)`;
                }

                let huboArrastre = false;

                track.addEventListener("click", e => {
                    if (huboArrastre) { e.preventDefault(); e.stopPropagation(); huboArrastre = false; }
                }, true);

                function finArrastre() {
                    if (!arrastrando) return;
                    arrastrando = false;
                    huboArrastre = Math.abs(desplazamientoActual - desplazamientoInicial) > 6;
                    track.classList.remove("arrastrando");
                    const paso = obtenerPaso();
                    const movido = desplazamientoActual - desplazamientoInicial;
                    if (movido < -paso / 3) siguiente();
                    else if (movido > paso / 3) anterior();
                    else irA(indice);
                    reiniciarAutoplay();
                }

                track.addEventListener("mousedown", inicioArrastre);
                track.addEventListener("touchstart", inicioArrastre, { passive: true });
                window.addEventListener("mousemove", moverArrastre);
                window.addEventListener("touchmove", moverArrastre, { passive: true });
                window.addEventListener("mouseup", finArrastre);
                window.addEventListener("touchend", finArrastre);

                window.addEventListener("resize", () => {
                    visibles = calcularVisibles();
                    construirPuntos();
                    irA(Math.min(indice, indiceMaximo()), false);
                });

                construirPuntos();
                irA(0, false);
                iniciarAutoplay();
            });
        </script>

        <script>

            document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll(".banner-carrusel").forEach(carrusel => {
                const track  = carrusel.querySelector(".banner-track");
                const slides = carrusel.querySelectorAll(".banner-slide");

                if (!track || slides.length <= 1) return;

                const velocidad = parseInt(carrusel.dataset.velocidad, 10) || 4000;
                const dotsWrap  = carrusel.querySelector(".hero-dots");
                let index = 0;
                let timer = null;

                // Puntos de navegación
                if (dotsWrap) {
                    slides.forEach((_, i) => {
                        const dot = document.createElement("button");
                        dot.className = "hero-dot" + (i === 0 ? " activo" : "");
                        dot.setAttribute("aria-label", "Ir a la imagen " + (i + 1));
                        dot.addEventListener("click", () => { irA(i); reiniciar(); });
                        dotsWrap.appendChild(dot);
                    });
                }

                function irA(n) {
                    index = (n + slides.length) % slides.length;
                    track.style.transform = `translateX(-${index * 100}%)`;
                    if (dotsWrap) {
                        dotsWrap.querySelectorAll(".hero-dot").forEach((d, i) =>
                            d.classList.toggle("activo", i === index));
                    }
                }

                function iniciar()   { timer = setInterval(() => irA(index + 1), velocidad); }
                function detener()   { clearInterval(timer); }
                function reiniciar() { detener(); iniciar(); }

                const prev = carrusel.querySelector(".hero-prev");
                const next = carrusel.querySelector(".hero-next");
                if (prev) prev.addEventListener("click", () => { irA(index - 1); reiniciar(); });
                if (next) next.addEventListener("click", () => { irA(index + 1); reiniciar(); });

                // Pausa 
                carrusel.addEventListener("mouseenter", detener);
                carrusel.addEventListener("mouseleave", iniciar);
                document.addEventListener("visibilitychange", () =>
                    document.hidden ? detener() : reiniciar());

                iniciar();
            });
            }); // cierre DOMContentLoaded
        </script>

        <?php $parrafosHistoria = cfg_lineas($indexConfig, 'historia', [
            'Desde 2004, en Todo Viajes hemos acompañado a nuestros clientes a descubrir nuevos destinos y disfrutar grandes experiencias.',
            'Comenzamos atendiendo a nuestros viajeros a distancia, después crecimos acercándonos a ellos a través de nuestras sucursales y hoy damos un paso más, poniendo nuestra experiencia también a su alcance en línea.',
            'Nuestro compromiso sigue siendo el mismo: ayudarte a encontrar los servicios turísticos que mejor se adapten a tu viaje, con la atención, experiencia y respaldo que nos han distinguido durante más de 20 años.',
            'Todo Viajes. ¡Más que un viaje, una gran experiencia!',
        ]); ?>

        <section class="mt-16 md:mt-24 py-16 px-4 md:px-8 max-w-[1280px] mx-auto"
                 style="background-color: <?php echo htmlspecialchars(cfg($indexConfig, 'historia', 'color_fondo', '#fbf9f8')); ?>;">
            <div class="text-center mb-16 animate-fade-up">
                <span class="text-[#bb0114] font-bold uppercase tracking-widest text-sm">Historia</span>
                <h2 class="<?php echo htmlspecialchars(cfg_font_class($indexConfig, 'historia', 'font_size_titulo')); ?> mt-4"
                    style="font-family: '<?php echo htmlspecialchars(cfg($indexConfig, 'historia', 'font_family', 'Montserrat')); ?>', sans-serif;
                           font-weight: <?php echo htmlspecialchars(cfg($indexConfig, 'historia', 'font_weight', '700')); ?>;
                           <?php echo cfg_font($indexConfig, 'historia', 'font_size_titulo', 44); ?>
                           color: <?php echo htmlspecialchars(cfg($indexConfig, 'historia', 'color_titulo', '#1b1c1c')); ?>;">
                    <?php echo htmlspecialchars(cfg($indexConfig, 'historia', 'titulo', 'Más de 20 años haciendo realidad tus viajes')); ?>
                </h2>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-10 md:gap-12 items-start">
                <div class="md:col-span-2 space-y-5 animate-fade-up">
                    <?php foreach ($parrafosHistoria as $i => $parrafo): ?>
                        <p class="<?php echo htmlspecialchars(cfg_font_class($indexConfig, 'historia', 'font_size_texto')); ?> leading-relaxed <?php echo ($i === count($parrafosHistoria) - 1) ? 'font-bold pt-2' : ''; ?>"
                           style="<?php echo cfg_font($indexConfig, 'historia', 'font_size_texto', 18); ?>
                                  color: <?php echo htmlspecialchars(($i === count($parrafosHistoria) - 1) ? '#bb0114' : cfg($indexConfig, 'historia', 'color_texto', '#5c403c')); ?>;">
                            <?php echo htmlspecialchars($parrafo); ?>
                        </p>
                    <?php endforeach; ?>
                </div>

                <div class="bg-white rounded-3xl p-8 md:p-10 shadow-lg hover:shadow-xl hover:-translate-y-2 transition-all duration-300 border border-[#e6bdb8]/20 animate-fade-up">
                    <div class="w-16 h-16 bg-[#e02929] rounded-2xl flex items-center justify-center mb-8 text-white">
                        <span class="material-symbols-outlined text-[32px]">verified_user</span>
                    </div>
                    <h3 class="<?php echo htmlspecialchars(cfg_font_class($indexConfig, 'historia_confianza', 'font_size_titulo')); ?> mb-6"
                        style="font-family: '<?php echo htmlspecialchars(cfg($indexConfig, 'historia_confianza', 'font_family', 'Montserrat')); ?>', sans-serif;
                               font-weight: <?php echo htmlspecialchars(cfg($indexConfig, 'historia_confianza', 'font_weight', '700')); ?>;
                               <?php echo cfg_font($indexConfig, 'historia_confianza', 'font_size_titulo', 28); ?>
                               color: <?php echo htmlspecialchars(cfg($indexConfig, 'historia_confianza', 'color_titulo', '#1b1c1c')); ?>;">
                        <?php echo htmlspecialchars(cfg($indexConfig, 'historia_confianza', 'titulo', 'Confianza')); ?>
                    </h3>
                    <p class="<?php echo htmlspecialchars(cfg_font_class($indexConfig, 'historia_confianza', 'font_size_texto')); ?> leading-relaxed"
                       style="<?php echo cfg_font($indexConfig, 'historia_confianza', 'font_size_texto', 18); ?>
                              color: <?php echo htmlspecialchars(cfg($indexConfig, 'historia_confianza', 'color_texto', '#5c403c')); ?>;">
                        <?php echo htmlspecialchars(cfg($indexConfig, 'historia_confianza', 'contenido', 'Actuar con honestidad y responsabilidad en cada relación con nuestros clientes.')); ?>
                    </p>
                </div>
            </div>
        </section>

        <!-- TESTIMONIOS  -->
        <?php include __DIR__ . '/elements/testimonios_slider.php'; ?>

        <section class="max-w-[1280px] mx-auto px-4 md:px-8 mb-24">
            <div class="rounded-[40px] md:rounded-[60px] py-16 px-6 md:px-16 text-center shadow-2xl animate-fade-up"
                 style="background-color: <?php echo htmlspecialchars(cfg($indexConfig, 'cta', 'color_fondo', '#bb0114')); ?>;">
                <h2 class="<?php echo htmlspecialchars(cfg_font_class($indexConfig, 'cta', 'font_size_titulo')); ?> mb-6"
                    style="font-family: '<?php echo htmlspecialchars(cfg($indexConfig, 'cta', 'font_family', 'Montserrat')); ?>', sans-serif;
                           font-weight: <?php echo htmlspecialchars(cfg($indexConfig, 'cta', 'font_weight', '700')); ?>;
                           <?php echo cfg_font($indexConfig, 'cta', 'font_size_titulo', 44); ?>
                           color: <?php echo htmlspecialchars(cfg($indexConfig, 'cta', 'color_titulo', '#ffffff')); ?>;">
                    <?php echo htmlspecialchars(cfg($indexConfig, 'cta', 'titulo', '¿Listo para tu próximo viaje?')); ?>
                </h2>
                <p class="<?php echo htmlspecialchars(cfg_font_class($indexConfig, 'cta', 'font_size_texto')); ?> mb-10 max-w-2xl mx-auto"
                   style="<?php echo cfg_font($indexConfig, 'cta', 'font_size_texto', 20); ?>
                          color: <?php echo htmlspecialchars(cfg($indexConfig, 'cta', 'color_texto', '#ffffff')); ?>; opacity: .85;">
                    <?php echo htmlspecialchars(cfg($indexConfig, 'cta', 'subtitulo', 'Encuentra y reserva el viaje perfecto para ti, con la atención, experiencia y confianza que nos distinguen desde hace más de 20 años.')); ?>
                </p>
                <a href="#motor-reservas"
                    class="inline-flex items-center gap-2 bg-white text-[#bb0114] hover:bg-[#1b1c1c] hover:text-white px-10 py-4 rounded-full font-bold text-lg transition-all duration-300 shadow-lg">
                    <?php echo htmlspecialchars(cfg($indexConfig, 'cta', 'contenido', 'Buscar mi viaje')); ?>
                    <span class="material-symbols-outlined">arrow_forward</span>
                </a>
            </div>
        </section>
    </main>
    <?php require_once __DIR__ . '/elements/footer.php'; ?>



<script src="assets/js/imacop-card.js"></script>
</body>
</html>