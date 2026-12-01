<?php

$__crud_test = new Crud();
$__resTest = $__crud_test->select("*")->from("testimonios")
    ->where("activo = 1")
    ->order("orden ASC, id DESC")
    ->execute();
$__testimonios = $__crud_test->listar($__resTest);

if (!function_exists('cfg_font')) {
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
            return '';
        }
        $px  = max(10, min(72, $px));
        $min = max(12, (int)round($px * 0.62));
        return sprintf('font-size: clamp(%dpx, %.2fvw + %dpx, %dpx);', $min, $px * 0.06, $min, $px);
    }
}
if (!function_exists('cfg_font_class')) {
    function cfg_font_class(array $indexConfig, string $seccion, string $campo): string
    {
        $valor = trim((string)($indexConfig[$seccion][$campo] ?? ''));
        if ($valor === '' || preg_match('/^\d+(px)?$/', $valor)) {
            return '';
        }
        return $valor;
    }
}

$__cfgTest = $indexConfig['testimonios'] ?? [];
$__tituloTest    = !empty($__cfgTest['titulo'])    ? $__cfgTest['titulo']    : 'Lo que dicen nuestros viajeros';
$__subtituloTest = !empty($__cfgTest['subtitulo']) ? $__cfgTest['subtitulo'] : 'Miles de viajeros ya han confiado en nosotros para vivir grandes experiencias.';
$__fontFamily    = !empty($__cfgTest['font_family'])      ? $__cfgTest['font_family']      : 'Montserrat';
$__fontPeso      = !empty($__cfgTest['font_weight'])       ? $__cfgTest['font_weight']       : '700';
$__claseTitulo   = cfg_font_class($indexConfig, 'testimonios', 'font_size_titulo');
$__claseTexto    = cfg_font_class($indexConfig, 'testimonios', 'font_size_texto');
$__estiloTitulo  = cfg_font($indexConfig, 'testimonios', 'font_size_titulo', 44);
$__estiloTexto   = cfg_font($indexConfig, 'testimonios', 'font_size_texto', 18);
$__colorTitulo   = !empty($__cfgTest['color_titulo'])      ? $__cfgTest['color_titulo']      : '#1b1c1c';
$__colorTexto    = !empty($__cfgTest['color_texto'])       ? $__cfgTest['color_texto']       : '#5c403c';
$__colorFondo    = !empty($__cfgTest['color_fondo'])       ? $__cfgTest['color_fondo']       : '#e4e2e1';
?>

<?php if (!empty($__testimonios)): ?>
<style>
    .testimonios-track {
        display: flex;
        gap: 1.5rem;
        overflow-x: auto;
        scroll-snap-type: x mandatory;
        padding-bottom: 8px;
        -webkit-overflow-scrolling: touch;
        scrollbar-width: none;
    }
    .testimonios-track::-webkit-scrollbar { display: none; }
    .testimonio-card {
        flex: 0 0 85%;
        scroll-snap-align: start;
    }
    @media (min-width: 768px)  { .testimonio-card { flex: 0 0 45%; } }
    @media (min-width: 1024px) { .testimonio-card { flex: 0 0 31%; } }
</style>

<div class="w-full px-4 md:px-8 max-w-[1280px] mx-auto mb-24">
    <section class="py-20 px-6 md:px-12 rounded-[40px] md:rounded-[60px] shadow-inner text-center"
             style="background-color: <?php echo htmlspecialchars($__colorFondo); ?>1A;">

        <div class="mb-14 animate-fade-up">
            <h2 class="<?php echo htmlspecialchars($__claseTitulo); ?>"
                style="font-family: '<?php echo htmlspecialchars($__fontFamily); ?>', sans-serif;
                       font-weight: <?php echo htmlspecialchars($__fontPeso); ?>;
                       <?php echo $__estiloTitulo; ?>
                       color: <?php echo htmlspecialchars($__colorTitulo); ?>;">
                <?php echo htmlspecialchars($__tituloTest); ?>
            </h2>
            <p class="<?php echo htmlspecialchars($__claseTexto); ?> mt-4 max-w-2xl mx-auto"
               style="font-family: '<?php echo htmlspecialchars($__fontFamily); ?>', sans-serif;
                      <?php echo $__estiloTexto; ?>
                      color: <?php echo htmlspecialchars($__colorTexto); ?>;">
                <?php echo htmlspecialchars($__subtituloTest); ?>
            </p>
        </div>

        <div class="testimonios-track">
            <?php foreach ($__testimonios as $__t): ?>
                <div class="testimonio-card bg-white rounded-3xl p-8 shadow-lg border border-[#e6bdb8]/20 text-left">
                    <div class="flex items-center gap-4 mb-4">
                        <?php if (!empty($__t['imagen_path'])): ?>
                            <img src="<?php echo htmlspecialchars($__t['imagen_path'], ENT_QUOTES, 'UTF-8'); ?>"
                                 alt="<?php echo htmlspecialchars($__t['nombre'], ENT_QUOTES, 'UTF-8'); ?>"
                                 class="w-14 h-14 rounded-full object-cover">
                        <?php else: ?>
                            <div class="w-14 h-14 rounded-full bg-[#fde8e8] text-[#bb0114] font-bold flex items-center justify-center text-xl">
                                <?php echo htmlspecialchars(mb_strtoupper(mb_substr($__t['nombre'], 0, 1))); ?>
                            </div>
                        <?php endif; ?>
                        <div>
                            <p class="font-bold text-[#1b1c1c]"><?php echo htmlspecialchars($__t['nombre']); ?></p>
                            <?php if (!empty($__t['cargo_ciudad'])): ?>
                                <p class="text-sm text-[#5f5e5e]"><?php echo htmlspecialchars($__t['cargo_ciudad']); ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="text-[#f5b301] mb-3">
                        <?php
                            $estrellas = max(1, min(5, (int)$__t['estrellas']));
                            echo str_repeat('★', $estrellas) . str_repeat('☆', 5 - $estrellas);
                        ?>
                    </div>
                    <p class="text-[#5c403c] leading-relaxed">
                        “<?php echo htmlspecialchars($__t['comentario']); ?>”
                    </p>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
</div>
<?php endif; ?>