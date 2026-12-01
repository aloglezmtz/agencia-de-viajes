<?php
require_once __DIR__ . '/core/configuracion.inc.php';

date_default_timezone_set('America/Mexico_City');
$hoy = date('Y-m-d');

$crud = new Crud();

$flyers = [];
try {
    $res = $crud->select("*")->from("flyers")
        ->where(
            "estado = 1",
            "(fecha_inicio IS NULL OR fecha_inicio <= '{$hoy}')",
            "(fecha_fin IS NULL OR fecha_fin >= '{$hoy}')"
        )
        ->order("orden ASC, id_flyer DESC")
        ->execute();
    $flyers = $crud->listar($res);
} catch (\Throwable $e) {
    $flyers = [];
}

$h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');

$id_sel = (int)($_GET['id'] ?? 0);
$actual = null;
foreach ($flyers as $f) {
    if ((int)$f['id_flyer'] === $id_sel) {
        $actual = $f;
        break;
    }
}
if (!$actual && $flyers) {
    $actual = $flyers[0];
}

$slug = '';
if ($actual) {
    $slug = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower(iconv('UTF-8', 'ASCII//TRANSLIT', $actual['titulo']) ?: 'flyer')), '-');
}
?>
<!DOCTYPE html>

<html class="scroll-smooth" lang="es" data-paleta="colonial">
<head>
    <?php $page_title = $actual ? 'Todo Viajes - Flyers: ' . $actual['titulo'] : 'Todo Viajes - Flyers'; include __DIR__ . '/elements/head.php'; ?>
    <style>
        .fly-selector { display: flex; gap: 12px; overflow-x: auto; padding: 4px 2px 14px; margin-bottom: 22px; scroll-snap-type: x proximity; }
        .fly-op { flex: 0 0 auto; display: flex; align-items: center; gap: 12px; min-width: 230px; max-width: 300px; padding: 8px 14px 8px 8px; border: 1.5px solid var(--imc-line); border-radius: 14px; background: var(--imc-card); text-decoration: none; color: var(--imc-text); scroll-snap-align: start; transition: border-color .15s, box-shadow .15s; }
        .fly-op:hover { border-color: var(--imc-brand); }
        .fly-op.is-active { border-color: var(--imc-download); box-shadow: 0 0 0 3px #fbdcdf; }
        .fly-op-img { width: 52px; height: 66px; border-radius: 8px; overflow: hidden; background: var(--imc-soft); flex-shrink: 0; display: flex; align-items: center; justify-content: center; color: var(--imc-muted-text); }
        .fly-op-img img { width: 100%; height: 100%; object-fit: cover; object-position: top; }
        .fly-op small { display: block; font-size: 10.5px; font-weight: 700; letter-spacing: .03em; text-transform: uppercase; color: var(--imc-brand-ink); }
        .fly-op b { display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; font: 600 14px/1.3 'Montserrat', sans-serif; }

        .fly-visor { background: var(--imc-card); border: 1px solid var(--imc-line); border-radius: 20px; overflow: hidden; }
        .fly-visor:fullscreen { border-radius: 0; display: flex; flex-direction: column; }
        .fly-visor:fullscreen .fly-stage { max-height: none; flex: 1; }
        .fly-bar { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 14px 20px; padding: 18px 22px; border-bottom: 1px solid var(--imc-line); }
        .fly-info { min-width: 0; }
        .fly-info h1 { margin: 8px 0 0; font: 700 22px/1.25 'Montserrat', sans-serif; color: var(--imc-text); text-transform: uppercase; }
        .fly-info p { margin: 6px 0 0; font-size: 14px; color: var(--imc-body); }
        .fly-tools { display: flex; flex-wrap: wrap; gap: 8px; }
        .fly-tools .imc-btn { flex: 0 0 auto; height: 38px; padding: 0 14px; font-size: 13px; }
        .fly-tools .imc-btn .material-symbols-outlined { font-size: 17px; }
        .fly-tools [hidden] { display: none; }

        .fly-stage { position: relative; background: #2a2626; padding: 22px 14px 30px; overflow: auto; }
        @media (min-width: 768px) { .fly-stage { max-height: 78vh; padding: 28px 24px 36px; } }
        .fly-hoja { width: calc(min(100%, 860px) * var(--fly-zoom, 1)); margin: 0 auto 18px; background: #fff; border-radius: 4px; box-shadow: 0 10px 30px rgba(0, 0, 0, .45); overflow: hidden; position: relative; }
        .fly-hoja canvas { display: block; width: 100%; height: auto; }
        .fly-hoja:not(.is-ready)::after { content: ''; position: absolute; top: 50%; left: 50%; width: 30px; height: 30px; margin: -15px 0 0 -15px; border: 3px solid #e3dede; border-top-color: var(--imc-download); border-radius: 50%; animation: fly-giro .8s linear infinite; }
        @keyframes fly-giro { to { transform: rotate(360deg); } }
        .fly-msg { max-width: 460px; margin: 40px auto; text-align: center; color: #e9e3e3; font-size: 14px; line-height: 1.6; }
        .fly-msg .imc-btn { display: inline-flex; flex: 0 0 auto; margin-top: 14px; padding: 0 18px; background: var(--imc-download); color: #fff; border-color: transparent; }

        .fly-foot { 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            gap: 24px;               
            padding: 14px 22px; 
            border-top: 1px solid #e5e7eb; 
            background: #ffffff;     
        }
        .fly-contador { 
            font: 600 13px 'Montserrat', sans-serif; 
            color: #1f2937;          
        }
        .fly-zoom { 
            display: inline-flex; 
            align-items: center; 
            gap: 8px; 
        }
        .fly-zoom button { 
            width: auto;             
            height: 36px; 
            padding: 0 14px;         
            border-radius: 8px; 
            border: 1.5px solid #dc2626; 
            background: #ffffff;         
            color: #dc2626;              
            cursor: pointer; 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            transition: background 0.15s, color 0.15s;
        }
        .fly-zoom button:hover { 
            background: #dc2626;     
            color: #ffffff;         
        }
        .fly-zoom button .material-symbols-outlined {
            font-family: 'Montserrat', sans-serif; 
            font-size: 13px;
            font-weight: 600;
        }
        .fly-zoom span#flyZoomTxt { 
            min-width: 48px; 
            text-align: center; 
            font: 700 13px 'Montserrat', sans-serif; 
            color: #dc2626;          
        }
        .fly-vacio { text-align: center; padding: 70px 20px; }
        .fly-vacio .material-symbols-outlined { font-size: 54px; color: var(--imc-muted-text); }
    </style>
</head>
<body class="imc-page font-['Inter'] antialiased overflow-x-hidden">

    <?php $nav_activo = 'flyers'; include __DIR__ . '/elements/nav.php'; ?>

<main class="pt-[80px] md:pt-[100px] pb-32 md:pb-40 px-4 md:px-10 max-w-[1280px] mx-auto">

    <section class="mt-10 md:mt-16">
        <div class="imc-section-head">
            <h2>Flyers</h2>
        </div>
        <p class="imc-copy mb-6 max-w-3xl">Los flyers vigentes del mes y de la temporada. Revísalos aquí mismo, ábrelos en otra pestaña, descárgalos en PDF o compártelos.</p>

<?php if (!$actual): ?>

        <div class="fly-vacio">
            <span class="material-symbols-outlined">photo_library</span>
            <h2 class="text-2xl font-bold text-[color:var(--imc-text)] mt-3 mb-2">Por el momento no hay flyers disponibles</h2>
            <p class="text-[color:var(--imc-body)] mb-6">Vuelve pronto, estamos preparando las nuevas promociones.</p>
            <a href="./publicidad" class="imc-filter-btn inline-flex items-center gap-2">Ver promociones</a>
        </div>

<?php else: ?>

    <?php if (count($flyers) > 1): ?>
        <nav class="fly-selector" aria-label="Flyers disponibles">
            <?php foreach ($flyers as $f): ?>
                <a class="fly-op<?php echo (int)$f['id_flyer'] === (int)$actual['id_flyer'] ? ' is-active' : ''; ?>"
                   href="./flyers?id=<?php echo (int)$f['id_flyer']; ?>#visor"
                   <?php echo (int)$f['id_flyer'] === (int)$actual['id_flyer'] ? 'aria-current="page"' : ''; ?>>
                    <span class="fly-op-img">
                        <?php if (!empty($f['portada_url'])): ?>
                            <img src="<?php echo $h($f['portada_url']); ?>" alt="" loading="lazy">
                        <?php else: ?>
                            <span class="material-symbols-outlined">picture_as_pdf</span>
                        <?php endif; ?>
                    </span>
                    <span>
                        <?php if (!empty($f['periodo'])): ?><small><?php echo $h($f['periodo']); ?></small><?php endif; ?>
                        <b><?php echo $h($f['titulo']); ?></b>
                    </span>
                </a>
            <?php endforeach; ?>
        </nav>
    <?php endif; ?>

        <div class="fly-visor scroll-mt-32" id="visor" data-pdf="<?php echo $h($actual['pdf_url']); ?>">
            <div class="fly-bar">
                <div class="fly-info">
                    <?php if (!empty($actual['periodo'])): ?><span class="imc-badge"><?php echo $h($actual['periodo']); ?></span><?php endif; ?>
                    <h1><?php echo $h($actual['titulo']); ?></h1>
                    <?php if (!empty($actual['descripcion'])): ?><p><?php echo $h($actual['descripcion']); ?></p><?php endif; ?>
                </div>
                <div class="fly-tools">
                    <a class="imc-btn is-ghost" href="<?php echo $h($actual['pdf_url']); ?>" target="_blank" rel="noopener">
                        <span class="material-symbols-outlined">open_in_new</span> Abrir PDF
                    </a>
                    <a class="imc-btn is-navy" href="<?php echo $h($actual['pdf_url']); ?>" download="<?php echo $h(($slug ?: 'flyer') . '.pdf'); ?>">
                        <span class="material-symbols-outlined">download</span> Descargar
                    </a>
                    <button type="button" class="imc-btn is-red" data-imc-share="./flyers?id=<?php echo (int)$actual['id_flyer']; ?>" data-imc-titulo="<?php echo $h($actual['titulo']); ?>">
                        <span class="material-symbols-outlined">share</span> Compartir
                    </button>
                    <button type="button" class="imc-btn is-ghost" id="flyPantalla" hidden>
                        <span class="material-symbols-outlined">fullscreen</span> Pantalla completa
                    </button>
                </div>
            </div>

            <div class="fly-stage" id="flyStage">
                <div id="flyPaginas"></div>
                <noscript>
                    <div class="fly-msg">Activa JavaScript para ver el flyer aquí.
                        <a class="imc-btn" href="<?php echo $h($actual['pdf_url']); ?>" target="_blank" rel="noopener">Abrir PDF</a>
                    </div>
                </noscript>
            </div>

            <div class="fly-foot">
                <span class="fly-contador" id="flyContador">Cargando...</span>
                <div class="fly-zoom" role="group" aria-label="Zoom">
                    <button type="button" id="flyMenos" aria-label="Alejar"><span class="material-symbols-outlined">Reduce</span></button>
                    <span id="flyZoomTxt">100%</span>
                    <button type="button" id="flyMas" aria-label="Acercar"><span class="material-symbols-outlined">Aumenta</span></button>
                </div>
            </div>
        </div>

<?php endif; ?>
    </section>
</main>

<?php if ($actual): ?>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
<script>
(function () {
    var visor = document.getElementById('visor');
    var cont = document.getElementById('flyPaginas');
    var stage = document.getElementById('flyStage');
    var contador = document.getElementById('flyContador');
    var urlPdf = visor.getAttribute('data-pdf');
    var ANCHO_RENDER = 1400;

    function mensaje(texto) {
        cont.innerHTML = '';
        var d = document.createElement('div');
        d.className = 'fly-msg';
        d.textContent = texto + ' ';
        var a = document.createElement('a');
        a.className = 'imc-btn';
        a.href = urlPdf;
        a.target = '_blank';
        a.rel = 'noopener';
        a.textContent = 'Abrir PDF';
        d.appendChild(document.createElement('br'));
        d.appendChild(a);
        cont.appendChild(d);
        contador.textContent = '';
    }

    if (!window.pdfjsLib) {
        mensaje('No se pudo cargar el visor.');
        return;
    }
    pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';

    pdfjsLib.getDocument(urlPdf).promise.then(function (pdf) {
        var total = pdf.numPages;
        var cajas = [];
        var visibles = {};

        var pintar = new IntersectionObserver(function (entradas) {
            entradas.forEach(function (e) {
                if (e.isIntersecting) { renderizar(e.target); pintar.unobserve(e.target); }
            });
        }, { rootMargin: '900px 0px' });

        var contar = new IntersectionObserver(function (entradas) {
            entradas.forEach(function (e) { visibles[e.target.dataset.n] = e.intersectionRatio; });
            var mejor = 1, max = -1;
            Object.keys(visibles).forEach(function (n) {
                if (visibles[n] > max) { max = visibles[n]; mejor = n; }
            });
            contador.textContent = 'Página ' + mejor + ' de ' + total;
        }, { threshold: [0, .25, .5, .75, 1] });

        function renderizar(caja) {
            if (caja.dataset.listo) return;
            caja.dataset.listo = '1';
            pdf.getPage(parseInt(caja.dataset.n, 10)).then(function (page) {
                var base = page.getViewport({ scale: 1 });
                var vp = page.getViewport({ scale: ANCHO_RENDER / base.width });
                var canvas = document.createElement('canvas');
                canvas.width = vp.width;
                canvas.height = vp.height;
                return page.render({ canvasContext: canvas.getContext('2d'), viewport: vp }).promise.then(function () {
                    caja.innerHTML = '';
                    caja.appendChild(canvas);
                    caja.classList.add('is-ready');
                });
            }).catch(function () { caja.dataset.listo = ''; });
        }

        var pedidas = [];
        for (var i = 1; i <= total; i++) pedidas.push(pdf.getPage(i));

        Promise.all(pedidas).then(function (paginas) {
            cont.innerHTML = '';
            paginas.forEach(function (page, idx) {
                var v = page.getViewport({ scale: 1 });
                var caja = document.createElement('div');
                caja.className = 'fly-hoja';
                caja.dataset.n = String(idx + 1);
                caja.style.aspectRatio = v.width + ' / ' + v.height;
                cont.appendChild(caja);
                cajas.push(caja);
                pintar.observe(caja);
                contar.observe(caja);
            });
            contador.textContent = 'Página 1 de ' + total;
        });
    }).catch(function () {
        mensaje('No se pudo mostrar el flyer en esta página.');
    });

    var zoom = 1;
    var txt = document.getElementById('flyZoomTxt');
    function aplicarZoom() {
        stage.style.setProperty('--fly-zoom', zoom);
        txt.textContent = Math.round(zoom * 100) + '%';
    }
    document.getElementById('flyMas').addEventListener('click', function () { zoom = Math.min(2, +(zoom + .25).toFixed(2)); aplicarZoom(); });
    document.getElementById('flyMenos').addEventListener('click', function () { zoom = Math.max(.5, +(zoom - .25).toFixed(2)); aplicarZoom(); });

    var btnPantalla = document.getElementById('flyPantalla');
    if (visor.requestFullscreen) {
        btnPantalla.hidden = false;
        btnPantalla.addEventListener('click', function () {
            if (document.fullscreenElement) document.exitFullscreen(); else visor.requestFullscreen();
        });
    }
})();
</script>
<?php endif; ?>

<script src="assets/js/imacop-card.js"></script>

<?php include __DIR__ . '/elements/footer.php'; ?>

<?php include __DIR__ . '/elements/floating_contact.php'; ?>

</body>
</html>
