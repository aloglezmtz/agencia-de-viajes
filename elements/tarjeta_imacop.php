<?php

$mostrarPrecioEnTarjeta = false;  
$leyendaPrecio = 'Precios en base doble';  

$base = $urlBase ?? '';
$rutaPublica = function (?string $ruta) use ($base): string {
    $ruta = trim((string)$ruta);
    if ($ruta === '') return '';
    return (preg_match('#^(https?:)?//|^/#', $ruta)) ? $ruta : $base . $ruta;
};

$idp       = (int)$paquete['id_paquete'];
$titulo    = (string)($paquete['titulo'] ?? '');
$categoria = trim((string)($paquete['categoria'] ?? ''));

$listaImgs = array_values(array_filter(explode('||', (string)($paquete['imagenes_all'] ?? ''))));
if (!$listaImgs && !empty($paquete['imagen'])) $listaImgs = [$paquete['imagen']];
$listaImgs = array_map($rutaPublica, $listaImgs);
$poster    = $listaImgs[0] ?? '';

$urlDetalle = $base . 'publicidad.php?id_paquete=' . $idp;
$slug = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower(iconv('UTF-8', 'ASCII//TRANSLIT', $titulo) ?: 'promocion')), '-');
$ext  = $poster !== '' ? pathinfo(parse_url($poster, PHP_URL_PATH) ?? '', PATHINFO_EXTENSION) : 'jpg';
$nombreDescarga = ($slug ?: 'promocion') . '.' . ($ext ?: 'jpg');

$pdfItinerario = $rutaPublica($paquete['itinerario_pdf'] ?? '');
$pdfFicha      = $rutaPublica($paquete['ficha_pdf'] ?? '');

$precioFinal = (float)($paquete['precio'] ?? 0);
if ((float)($paquete['precio_oferta'] ?? 0) > 0 && (float)$paquete['precio_oferta'] < $precioFinal) {
    $precioFinal = (float)$paquete['precio_oferta'];
}
$moneda  = in_array($paquete['moneda'] ?? 'MXN', ['MXN', 'USD', 'EUR'], true) ? $paquete['moneda'] : 'MXN';
$simbolo = $moneda === 'EUR' ? '€' : '$';
$h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
?>
<article class="imc-card" data-id="<?= $idp ?>">
    <?php if ($poster !== ''): ?>
        <button type="button" class="imc-poster" data-imc-ver="<?= $h(json_encode($listaImgs, JSON_UNESCAPED_SLASHES)) ?>" data-imc-titulo="<?= $h($titulo) ?>" aria-label="Ver <?= $h($titulo) ?> en grande">
            <img src="<?= $h($poster) ?>" alt="<?= $h($titulo) ?>" loading="lazy">
        </button>
    <?php else: ?>
        <div class="imc-poster" style="cursor:default"><div class="imc-poster-empty"><span class="material-symbols-outlined">image</span>Sin cartel</div></div>
    <?php endif; ?>

    <div class="imc-body">
        <div class="imc-top">
            <?php if ($categoria !== ''): ?><span class="imc-badge"><?= $h($categoria) ?></span><?php else: ?><span></span><?php endif; ?>
            <button type="button" class="imc-fav" data-imc-fav="<?= $idp ?>" aria-pressed="false" aria-label="Guardar en favoritos">
                <span class="material-symbols-outlined">star</span>
            </button>
        </div>

        <h3 class="imc-title"><a href="<?= $h($urlDetalle) ?>"><?= $h($titulo) ?></a></h3>

        <?php if ($mostrarPrecioEnTarjeta && $precioFinal > 0): ?>
            <p class="imc-price">Desde <strong><?= $simbolo ?><?= number_format($precioFinal, 0) ?></strong> <?= $h($moneda) ?><span style="display:block; font-size:.75em; opacity:.7;"><?= $h($leyendaPrecio) ?></span></p>
        <?php endif; ?>

        <div style="margin-top:auto">
            <div class="imc-actions">
                <?php if ($poster !== ''): ?>
                    <button type="button" class="imc-btn is-ghost" data-imc-ver="<?= $h(json_encode($listaImgs, JSON_UNESCAPED_SLASHES)) ?>" data-imc-titulo="<?= $h($titulo) ?>">
                        <span class="material-symbols-outlined">open_in_full</span> Ver
                    </button>
                    <a class="imc-btn is-navy" href="<?= $h($poster) ?>" download="<?= $h($nombreDescarga) ?>">
                        <span class="material-symbols-outlined">download</span> Descargar
                    </a>
                <?php else: ?>
                    <a class="imc-btn is-ghost" href="<?= $h($urlDetalle) ?>"><span class="material-symbols-outlined">open_in_full</span> Ver</a>
                <?php endif; ?>
                <button type="button" class="imc-btn is-red" data-imc-share="<?= $h($urlDetalle) ?>" data-imc-titulo="<?= $h($titulo) ?>">
                    <span class="material-symbols-outlined">share</span> Compartir
                </button>
            </div>

            <div class="imc-docs">
                <?php if ($pdfItinerario !== ''): ?>
                    <a class="imc-doc" href="<?= $h($pdfItinerario) ?>" target="_blank" rel="noopener"><span class="material-symbols-outlined">map</span> Itinerario</a>
                <?php else: ?>
                    <span class="imc-doc" aria-disabled="true"><span class="material-symbols-outlined">map</span> Sin Itinerario</span>
                <?php endif; ?>
                <?php if ($pdfFicha !== ''): ?>
                    <a class="imc-doc" href="<?= $h($pdfFicha) ?>" target="_blank" rel="noopener"><span class="material-symbols-outlined">photo_library</span> Flyers</a>
                <?php else: ?>
                    <span class="imc-doc" aria-disabled="true"><span class="material-symbols-outlined">photo_library</span> Sin Flyers</span>
                <?php endif; ?>
            </div>
        </div>
    </div>
</article>