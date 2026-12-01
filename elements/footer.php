<?php


if (!isset($indexConfig) || !is_array($indexConfig)) {
    $__crud_footer = new Crud();
    $__resFooter = $__crud_footer->select("*")->from("index_config")
        ->where("seccion = 'footer'")
        ->execute();
    $__filaFooter = $__crud_footer->listar($__resFooter);
    $indexConfig = ['footer' => $__filaFooter[0] ?? []];
}

if (!function_exists('cfg')) {
    function cfg(array $indexConfig, string $seccion, string $campo, string $default = ''): string
    {
        $valor = $indexConfig[$seccion][$campo] ?? '';
        return $valor !== '' && $valor !== null ? $valor : $default;
    }
}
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
        $px = max(10, min(72, $px));
        return "font-size: clamp(" . max(10, (int)($px * 0.7)) . "px, 4vw, {$px}px);";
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
?>
<footer class="text-[#f3f0f0] py-20 px-6 md:px-16 rounded-t-[40px] md:rounded-t-[60px] pb-32 md:pb-20 relative z-10"
        style="background-color: <?php echo htmlspecialchars(cfg($indexConfig, 'footer', 'color_fondo', '#303030')); ?>;">
    <div class="max-w-[1280px] mx-auto grid grid-cols-1 md:grid-cols-4 gap-12">
        <div class="col-span-1 md:col-span-2">
            <div class="<?php echo htmlspecialchars(cfg_font_class($indexConfig, 'footer', 'font_size_titulo')); ?> mb-6"
                 style="font-family: '<?php echo htmlspecialchars(cfg($indexConfig, 'footer', 'font_family', 'Montserrat')); ?>', sans-serif;
                        font-weight: <?php echo htmlspecialchars(cfg($indexConfig, 'footer', 'font_weight', '700')); ?>;
                        <?php echo cfg_font($indexConfig, 'footer', 'font_size_titulo', 32); ?>
                        color: <?php echo htmlspecialchars(cfg($indexConfig, 'footer', 'color_titulo', '#bb0114')); ?>;">
                <?php echo htmlspecialchars(cfg($indexConfig, 'footer', 'titulo', 'Todo Viajes')); ?>
            </div>
            <p class="<?php echo htmlspecialchars(cfg_font_class($indexConfig, 'footer', 'font_size_texto')); ?> mb-8 max-w-[400px]"
               style="<?php echo cfg_font($indexConfig, 'footer', 'font_size_texto', 18); ?>
                      color: <?php echo htmlspecialchars(cfg($indexConfig, 'footer', 'color_texto', '#f3f0f0b3')); ?>;">
                <?php echo htmlspecialchars(cfg($indexConfig, 'footer', 'subtitulo', 'Tu agencia de confianza para descubrir el mundo con seguridad, confort y estilo.')); ?>
            </p>
            <div class="flex items-start gap-4 mt-8 bg-white/5 p-6 rounded-2xl border border-white/10">
                <span class="material-symbols-outlined text-[#bb0114] mt-1">location_on</span>
                <p class="text-[#f3f0f0]/80" style="white-space: pre-line;"><?php echo htmlspecialchars(cfg(
                    $indexConfig, 'footer', 'contenido',
                    "Av. Rio Nilo No. 1000 Local 9 Lomas del Nilo,\nGuadalajara, Jal. CP 44820"
                )); ?></p>
            </div>
        </div>
        <div>
            <h4 class="font-bold mb-6 uppercase tracking-widest text-sm text-[#bb0114]">Enlaces</h4>
            <ul class="space-y-4">
                <li><a class="text-[#f3f0f0]/70 hover:text-[#bb0114] transition-all inline-block" href="./contacto">Contacto</a></li>
                <li><a class="text-[#f3f0f0]/70 hover:text-[#bb0114] transition-all inline-block" href="https://afiliados.todoviajes.com.mx/" target="_blank" rel="noopener">Afiliados</a></li>
            </ul>
        </div>
        <div>
            <h4 class="font-bold mb-6 uppercase tracking-widest text-sm text-[#bb0114]">Corporativo</h4>
            <p class="text-base text-[#f3f0f0]/70">Operado por:<br/><strong class="text-[#f3f0f0] text-lg mt-1 inline-block">Imacoptour Corp.</strong></p>
        </div>
    </div>
    <div class="max-w-[1280px] mx-auto mt-16 pt-10 border-t border-white/10 text-center">
        <span class="text-sm text-[#f3f0f0]/50">© 2026 Imacoptour Corp. Todos los derechos reservados.</span>
    </div>
</footer>