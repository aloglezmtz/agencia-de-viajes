<?php
require_once __DIR__ . '/core/configuracion.inc.php';

$crud = new Crud();

/// variables filtros
$buscar = '';

if (isset($_GET['buscar'])) {
    $buscar = trim($crud->safe($_GET['buscar']));
}

$categoria = 0;

if (isset($_GET['categoria'])) {
    $categoria = (int)$_GET['categoria'];
}

$id_paquete = 0;

if (isset($_GET['id_paquete'])) {
    $id_paquete = (int)$_GET['id_paquete'];
}

// filtro visual
$resCategorias = $crud
    ->select("*")
    ->from("categorias_paquetes")
    ->where("estatus = '1'")
    ->order("nombre ASC")
    ->execute();
$categorias = $crud->listar($resCategorias);

///filtros para el listado

$where = [];

$where[] = "paquetes.estatus='1'";

if ($buscar != '') {
    $where[] = "(
        paquetes.titulo LIKE '%{$buscar}%'
        OR paquetes.destino LIKE '%{$buscar}%'
        OR paquetes.descripcion_corta LIKE '%{$buscar}%'
    )";
}

if ($categoria > 0) {
    $where[] = "paquetes.id_categoria='{$categoria}'";
}

$where[] = "(
    paquetes.fecha_inicio_publicacion IS NULL
    OR paquetes.fecha_inicio_publicacion <= CURDATE()
)";

$where[] = "(
    paquetes.fecha_fin_publicacion IS NULL
    OR paquetes.fecha_fin_publicacion >= CURDATE()
)";

$condicion = implode(" AND ", $where);

// consulta principal de paquetes (raw, por JOIN + subconsulta)

$sql = "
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
WHERE {$condicion}
ORDER BY
    paquetes.destacado DESC,
    paquetes.created_at DESC
";

$resultado = $crud
    ->raw($sql)
    ->execute();

$paquetes = [];

while ($fila = $crud->fetch($resultado)) {
    $paquetes[] = $fila;
}

// consulta de detalle (raw, por JOIN + subconsulta)

$detalle = null;

if ($id_paquete > 0) {

    $sqlDetalle = "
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
        ) AS imagen
    FROM paquetes
    LEFT JOIN categorias_paquetes
        ON categorias_paquetes.id_categoria = paquetes.id_categoria
    LEFT JOIN agencias
        ON agencias.id_agencia = paquetes.id_agencia
    WHERE paquetes.id_paquete='{$id_paquete}'
      AND paquetes.estatus='1'
      AND (paquetes.fecha_inicio_publicacion IS NULL OR paquetes.fecha_inicio_publicacion <= CURDATE())
      AND (paquetes.fecha_fin_publicacion IS NULL OR paquetes.fecha_fin_publicacion >= CURDATE())
    LIMIT 1
    ";

    $resDetalle = $crud
        ->raw($sqlDetalle)
        ->execute();

    $detalle = $crud->fetch($resDetalle);

    // extraccion de imagenes
    $imagenesDetalle = [];
    if ($detalle) {
        $sqlImgs = "
        SELECT imagen_url
        FROM paquetes_imagenes
        WHERE id_paquete = '{$id_paquete}'
        ORDER BY id_imagen ASC
        ";
        $resImgs = $crud->raw($sqlImgs)->execute();
        while ($fImg = $crud->fetch($resImgs)) {
            $imagenesDetalle[] = $fImg['imagen_url'];
        }
    }
}

?>
<!DOCTYPE html>

<html class="scroll-smooth" lang="es" data-paleta="colonial">
<head>
    <?php $page_title = 'Todo Viajes - Publicidad'; include __DIR__ . '/elements/head.php'; ?>
</head>
<body class="imc-page font-['Inter'] antialiased overflow-x-hidden">
   

    <?php $nav_activo = 'publicidad'; include __DIR__ . '/elements/nav.php'; ?>
 
<!-- Main Content Canvas -->
<main class="pt-[80px] md:pt-[100px] pb-32 md:pb-40 px-4 md:px-10 max-w-[1280px] mx-auto">

<?php if (!$detalle): ?>

    <!-- Encabezado de sección estilo Imacop -->
    <section class="mt-10 md:mt-16">
        <div class="imc-section-head">
            <h2>Promociones: </h2>
        </div>

        <form method="GET" action="" class="flex flex-col md:flex-row md:items-center gap-3 mb-8">
            <div class="relative flex-1">
                <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-[color:var(--imc-muted-text)]">search</span>
                <input type="text" name="buscar" value="<?= htmlspecialchars($buscar); ?>" placeholder="Buscar destino o promoción..."
                       class="w-full pl-11 pr-4 py-2.5 border border-[color:var(--imc-line)] rounded-xl bg-white focus:outline-none focus:ring-2 focus:ring-[color:var(--imc-brand-soft)] focus:border-[color:var(--imc-brand)]">
            </div>
            <select name="categoria" class="md:w-56 py-2.5 px-3 border border-[color:var(--imc-line)] rounded-xl bg-white cursor-pointer focus:outline-none focus:ring-2 focus:ring-[color:var(--imc-brand-soft)]">
                <option value="0">Todas las categorías</option>
                <?php foreach ($categorias as $cat): ?>
                    <option value="<?= (int)$cat['id_categoria']; ?>" <?= ($categoria === (int)$cat['id_categoria']) ? 'selected' : ''; ?>>
                        <?= htmlspecialchars($cat['nombre']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <label class="inline-flex items-center gap-2 text-sm font-semibold text-[color:var(--imc-text)] cursor-pointer select-none px-1">
                <input type="checkbox" id="imcSoloFavs" class="rounded border-[color:var(--imc-line)] text-[color:var(--imc-accent-btn)] focus:ring-[color:var(--imc-brand-soft)]">
                Solo favoritos
            </label>
            <button type="submit" class="bg-[color:var(--imc-accent-btn)] hover:brightness-110 text-white px-7 py-2.5 rounded-xl font-semibold transition whitespace-nowrap">Filtrar</button>
            <?php if ($buscar != '' || $categoria > 0): ?>
                <a href="publicidad.php" class="flex items-center justify-center px-5 py-2.5 rounded-xl border border-[color:var(--imc-line)] text-[color:var(--imc-body)] hover:bg-[color:var(--imc-soft)] transition whitespace-nowrap">Limpiar</a>
            <?php endif; ?>
        </form>
    </section>

    <section id="banners" class="imc-grid scroll-mt-32">
        <?php foreach ($paquetes as $paquete): ?>
            <?php $urlBase = ''; include __DIR__ . '/elements/tarjeta_imacop.php'; ?>
        <?php endforeach; ?>
    </section>

    <?php if (count($paquetes) == 0): ?>
        <div class="text-center py-20">
            <h2 class="text-2xl font-bold text-[color:var(--imc-text)] mb-2">No encontramos promociones disponibles</h2>
            <p class="text-[color:var(--imc-body)]">Intenta cambiar los filtros de búsqueda.</p>
        </div>
    <?php endif; ?>
    <div id="imcSinFavoritos" class="text-center py-20" style="display:none">
        <h2 class="text-2xl font-bold text-[color:var(--imc-text)] mb-2">Aún no tienes favoritos</h2>
        <p class="text-[color:var(--imc-body)]">Toca la estrella de una promoción para guardarla aquí.</p>
    </div>

<?php else: ?>

    <?php
    $tieneOfertaDetalle = (float)($detalle['precio_oferta'] ?? 0) > 0 && (float)$detalle['precio_oferta'] < (float)$detalle['precio'];
    $precioFinalDetalle = $tieneOfertaDetalle ? $detalle['precio_oferta'] : $detalle['precio'];
    $descuentoDetalle = $tieneOfertaDetalle ? round((($detalle['precio'] - $detalle['precio_oferta']) / $detalle['precio']) * 100) : 0;
    $posterDetalle = $imagenesDetalle[0] ?? ($detalle['imagen'] ?? '');
    $h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
    $fmtFecha = fn($f) => !empty($f) ? date('d/m/Y', strtotime($f)) : null;
    $fechaViaje = $fmtFecha($detalle['fecha_viaje'] ?? null) ?: $fmtFecha($detalle['fecha_inicio_vigencia'] ?? null);
    $vigIni = $fmtFecha($detalle['fecha_inicio_vigencia'] ?? null);
    $vigFin = $fmtFecha($detalle['fecha_fin_vigencia'] ?? null);
    $monedaDet   = in_array($detalle['moneda'] ?? 'MXN', ['MXN', 'USD', 'EUR'], true) ? $detalle['moneda'] : 'MXN';
    $simboloDet  = $monedaDet === 'EUR' ? '€' : '$';
    $leyendaPrecio = 'Precios en base doble';   // leyenda fija bajo el precio
    $esTemporada = ($detalle['tipo_fechas'] ?? '') === 'temporada' && !empty($detalle['periodo_texto']);
    $urlDetalleActual = 'publicidad.php?id_paquete=' . (int)$detalle['id_paquete'];
    $slugDet = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower(iconv('UTF-8', 'ASCII//TRANSLIT', $detalle['titulo']) ?: 'promocion')), '-');
    $extDet = pathinfo(parse_url($posterDetalle, PHP_URL_PATH) ?? '', PATHINFO_EXTENSION) ?: 'jpg';
    ?>

    <section class="max-w-6xl mx-auto mt-8 md:mt-14">
        <a href="publicidad.php" class="inline-flex items-center gap-2 text-[color:var(--imc-text)] font-semibold mb-6 hover:underline">
            <span class="material-symbols-outlined">arrow_back</span> Volver a promociones
        </a>

        <div class="grid lg:grid-cols-[360px_minmax(0,1fr)] gap-8 items-start">

            <!-- Cartel + acciones (misma presentación que la tarjeta) -->
            <aside class="imc-card lg:sticky lg:top-28" data-id="<?= (int)$detalle['id_paquete'] ?>">
                <?php if ($posterDetalle): ?>
                    <button type="button" class="imc-poster" id="posterDetalle" data-imc-ver="<?= $h(json_encode($imagenesDetalle ?: [$posterDetalle], JSON_UNESCAPED_SLASHES)) ?>" data-imc-titulo="<?= $h($detalle['titulo']) ?>" aria-label="Ver cartel en grande">
                        <img id="imagenPrincipalPaquete" src="<?= $h($posterDetalle) ?>" alt="<?= $h($detalle['titulo']) ?>">
                    </button>
                <?php else: ?>
                    <div class="imc-poster" style="cursor:default"><div class="imc-poster-empty"><span class="material-symbols-outlined">image</span>Sin cartel</div></div>
                <?php endif; ?>
                <div class="imc-body" style="padding-top:16px">
                    <div class="imc-actions">
                        <?php if ($posterDetalle): ?>
                            <button type="button" class="imc-btn is-ghost" data-imc-ver="<?= $h(json_encode($imagenesDetalle ?: [$posterDetalle], JSON_UNESCAPED_SLASHES)) ?>" data-imc-titulo="<?= $h($detalle['titulo']) ?>"><span class="material-symbols-outlined">open_in_full</span> Ver</button>
                            <a class="imc-btn is-navy" href="<?= $h($posterDetalle) ?>" download="<?= $h(($slugDet ?: 'promocion') . '.' . $extDet) ?>"><span class="material-symbols-outlined">download</span> Descargar</a>
                        <?php endif; ?>
                        <button type="button" class="imc-btn is-red" data-imc-share="<?= $h($urlDetalleActual) ?>" data-imc-titulo="<?= $h($detalle['titulo']) ?>"><span class="material-symbols-outlined">share</span> Compartir</button>
                    </div>
                    <div class="imc-docs">
                        <?php if (!empty($detalle['itinerario_pdf'])): ?>
                            <a class="imc-doc" href="<?= $h($detalle['itinerario_pdf']) ?>" target="_blank" rel="noopener"><span class="material-symbols-outlined">map</span> Itinerario</a>
                        <?php else: ?>
                            <span class="imc-doc" aria-disabled="true"><span class="material-symbols-outlined">map</span> Sin Itinerario</span>
                        <?php endif; ?>
                        <?php if (!empty($detalle['ficha_pdf'])): ?>
                            <a class="imc-doc" href="<?= $h($detalle['ficha_pdf']) ?>" target="_blank" rel="noopener"><span class="material-symbols-outlined">description</span> Ficha</a>
                        <?php else: ?>
                            <span class="imc-doc" aria-disabled="true"><span class="material-symbols-outlined">description</span> Sin Ficha</span>
                        <?php endif; ?>
                    </div>
                    <?php if (count($imagenesDetalle) > 1): ?>
                        <div class="flex gap-2 mt-4 overflow-x-auto pb-1">
                            <?php foreach ($imagenesDetalle as $idx => $img): ?>
                                <img src="<?= $h($img) ?>" onclick="seleccionarImagenPaquete(this)" alt="Imagen <?= $idx + 1 ?>"
                                     class="thumb-paquete<?= $idx === 0 ? ' is-active' : '' ?>">
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </aside>

            <!-- Información -->
            <article class="bg-white rounded-2xl border border-[color:var(--imc-line)] p-6 md:p-8">
                <div class="flex flex-wrap items-center gap-2 mb-4">
                    <?php if (!empty($detalle['categoria'])): ?><span class="imc-badge"><?= $h($detalle['categoria']) ?></span><?php endif; ?>
                    <?php if ($tieneOfertaDetalle): ?><span class="imc-badge" style="background:var(--imc-accent-btn);color:#fff">-<?= $descuentoDetalle ?>%</span><?php endif; ?>
                    <?php if (!empty($detalle['destacado']) && $detalle['destacado'] == 1): ?><span class="imc-badge" style="background:var(--imc-accent-soft);color:var(--imc-accent-btn)">Destacado</span><?php endif; ?>
                </div>

                <h1 class="text-2xl md:text-3xl font-bold text-[color:var(--imc-text)] uppercase leading-tight mb-6"><?= $h($detalle['titulo']) ?></h1>

                <dl class="grid sm:grid-cols-2 gap-x-6 gap-y-5 border-y border-[color:var(--imc-line)] py-6 mb-6">
                    <?php if (!empty($detalle['destino'])): ?>
                    <div><dt class="text-xs font-semibold text-[color:var(--imc-muted-text)]">Destino</dt><dd class="font-bold text-[color:var(--imc-text)]"><?= $h($detalle['destino']) ?></dd></div>
                    <?php endif; ?>
                    <?php if ((int)$detalle['duracion_dias'] > 0): ?>
                    <div><dt class="text-xs font-semibold text-[color:var(--imc-muted-text)]">Duración</dt><dd class="font-bold text-[color:var(--imc-text)]"><?= (int)$detalle['duracion_dias'] ?> días / <?= (int)$detalle['duracion_noches'] ?> noches</dd></div>
                    <?php endif; ?>
                    <?php if ($esTemporada): ?>
                    <div><dt class="text-xs font-semibold text-[color:var(--imc-muted-text)]">Salidas</dt><dd class="font-bold text-[color:var(--imc-text)]"><?= $h($detalle['periodo_texto']) ?></dd></div>
                    <?php elseif ($fechaViaje && $vigFin): ?>
                    <div><dt class="text-xs font-semibold text-[color:var(--imc-muted-text)]">Periodo</dt><dd class="font-bold text-[color:var(--imc-text)]"><?= $fechaViaje ?> al <?= $vigFin ?></dd></div>
                    <?php elseif ($fechaViaje): ?>
                    <div><dt class="text-xs font-semibold text-[color:var(--imc-muted-text)]">Fecha de viaje</dt><dd class="font-bold text-[color:var(--imc-text)]"><?= $fechaViaje ?></dd></div>
                    <?php endif; ?>
                    <?php if (!empty($detalle['nombre_comercial'])): ?>
                    <div><dt class="text-xs font-semibold text-[color:var(--imc-muted-text)]">Agencia</dt><dd class="font-bold text-[color:var(--imc-text)]"><?= $h($detalle['nombre_comercial']) ?></dd></div>
                    <?php endif; ?>
                </dl>

                <?php if ((float)$precioFinalDetalle > 0): ?>
                <div class="mb-6">
                    <?php if ($tieneOfertaDetalle): ?><span class="line-through text-[color:var(--imc-muted-text)] text-lg"><?= $simboloDet ?><?= number_format($detalle['precio'], 2); ?></span><?php endif; ?>
                    <div class="text-4xl font-bold text-[color:var(--imc-accent-btn)]"><?= $simboloDet ?><?= number_format($precioFinalDetalle, 2); ?> <span class="text-base font-semibold text-[color:var(--imc-muted-text)]"><?= $monedaDet ?></span></div>
                    <p class="text-sm text-[color:var(--imc-muted-text)] mt-1"><?= $h($leyendaPrecio) ?></p>
                </div>
                <?php endif; ?>

                <?php
                $bloques = ['itinerario' => 'Itinerario', 'incluye' => 'Incluye', 'no_incluye' => 'No incluye', 'recomendaciones' => 'Recomendaciones'];
                foreach ($bloques as $campo => $rotulo):
                    if (empty($detalle[$campo])) continue; ?>
                    <div class="mt-8">
                        <h2 class="text-xl font-bold text-[color:var(--imc-text)] mb-2"><?= $rotulo ?></h2>
                        <div class="text-[color:var(--imc-body)] whitespace-pre-line leading-relaxed"><?= $h($detalle[$campo]) ?></div>
                    </div>
                <?php endforeach; ?>

                <?php if (!empty($detalle['descripcion_completa'])): ?>
                <div class="mt-8">
                    <h2 class="text-xl font-bold text-[color:var(--imc-text)] mb-2">Descripción</h2>
                    <div class="text-sm leading-7 text-[color:var(--imc-body)]"><?= nl2br($h($detalle['descripcion_completa'])); ?></div>
                </div>
                <?php endif; ?>

                <?php if (!empty($detalle['politicas'])): ?>
                <div class="mt-8">
                    <h2 class="text-xl font-bold text-[color:var(--imc-text)] mb-2">Políticas</h2>
                    <div class="text-sm leading-7 text-[color:var(--imc-body)] whitespace-pre-line"><?= $h($detalle['politicas']); ?></div>
                </div>
                <?php endif; ?>

                <?php if (!empty($detalle['informacion_importante'])): ?>
                <div class="mt-8">
                    <h2 class="text-xl font-bold text-[color:var(--imc-text)] mb-2">Información importante</h2>
                    <div class="text-[color:var(--imc-body)] whitespace-pre-line leading-relaxed"><?= $h($detalle['informacion_importante']) ?></div>
                </div>
                <?php endif; ?>

                <?php
                $mensaje = "Hola Todo Viajes\n\nQuiero información sobre el siguiente paquete:\n\nPaquete: {$detalle['titulo']}\n";
                if ((float)$precioFinalDetalle > 0) $mensaje .= "Precio: {$simboloDet}" . number_format($precioFinalDetalle, 2) . " {$monedaDet} ({$leyendaPrecio})\n";
                $mensaje .= "\nQuedo atento(a) a su información. ¡Gracias!";

                // Números tomados de canales_contacto (mismo módulo que los botones flotantes).
                $crudContactoPub = new Crud();
                $resWaPub = $crudContactoPub->select("numero")->from("canales_contacto")
                    ->where("tipo = 'whatsapp'", "activo = 1")->order("orden ASC, id ASC")->execute();
                $waPub = $crudContactoPub->fetch($resWaPub);
                $numeroWaPub = $waPub ? preg_replace('/\D+/', '', $waPub['numero']) : '523341140704';

                $resTelPub = $crudContactoPub->select("numero")->from("canales_contacto")
                    ->where("tipo = 'telefono'", "activo = 1")->order("orden ASC, id ASC")->execute();
                $telPub = $crudContactoPub->fetch($resTelPub);
                $numeroTelPub = $telPub ? preg_replace('/\D+/', '', $telPub['numero']) : $numeroWaPub;
                ?>
                <div class="mt-10 flex flex-wrap gap-3">
                    <a href="https://wa.me/<?= $h($numeroWaPub) ?>?text=<?= urlencode($mensaje) ?>" target="_blank" rel="noopener"
                       class="flex items-center gap-3 bg-green-500 hover:bg-green-600 text-white font-bold px-6 py-3.5 rounded-full shadow-lg transition-colors">
                        <i class="fa-brands fa-whatsapp text-2xl"></i><span>Preguntar por WhatsApp</span>
                    </a>
                    <a href="tel:+<?= $h($numeroTelPub) ?>"
                       class="flex items-center gap-3 bg-[color:var(--imc-accent-btn)] hover:brightness-125 text-white font-bold px-6 py-3.5 rounded-full shadow-lg transition">
                        <i class="fa-solid fa-phone text-xl"></i><span>Llamar ahora</span>
                    </a>
                </div>
            </article>
        </div>
    </section>

<?php endif; ?>

</main>

<script>
function seleccionarImagenPaquete(imgThumb) {
    const principal = document.getElementById('imagenPrincipalPaquete');
    if (principal) principal.src = imgThumb.src;

    document.querySelectorAll('.thumb-paquete').forEach(function (t) {
        t.classList.remove('is-active');
    });
    imgThumb.classList.add('is-active');
}

(function () {
    const btnAbrir = document.getElementById('btnMenuMovil');
    const btnCerrar = document.getElementById('btnCerrarMenuMovil');
    const overlay = document.getElementById('overlayMenuMovil');
    const menu = document.getElementById('menuMovil');

    function abrirMenu() {
        overlay.classList.remove('hidden');
        menu.classList.remove('translate-x-full');
        document.body.style.overflow = 'hidden';
    }

    function cerrarMenu() {
        overlay.classList.add('hidden');
        menu.classList.add('translate-x-full'); 
        document.body.style.overflow = '';
    }

    if (btnAbrir) btnAbrir.addEventListener('click', abrirMenu);
    if (btnCerrar) btnCerrar.addEventListener('click', cerrarMenu);
    if (overlay) overlay.addEventListener('click', cerrarMenu);
})();
</script>

<script src="assets/js/imacop-card.js"></script>

<?php include __DIR__ . '/elements/footer.php'; ?>

<?php include __DIR__ . '/elements/floating_contact.php'; ?>

<?php include __DIR__ . '/elements/boton_flyers.php'; ?>

</body>
</html>