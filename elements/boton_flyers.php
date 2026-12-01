<?php

if (!class_exists('Crud')) {
    require_once __DIR__ . '/../core/configuracion.inc.php';
}

$__flyersFlot = [];
try {
    $__hoyFlot = date('Y-m-d');
    $__crudFlyFlot = new Crud();
    $__resFlyFlot = $__crudFlyFlot->select("titulo", "periodo")->from("flyers")
        ->where(
            "estado = 1",
            "(fecha_inicio IS NULL OR fecha_inicio <= '{$__hoyFlot}')",
            "(fecha_fin IS NULL OR fecha_fin >= '{$__hoyFlot}')"
        )
        ->order("orden ASC, id_flyer DESC")
        ->execute();
    $__flyersFlot = $__crudFlyFlot->listar($__resFlyFlot);
} catch (\Throwable $e) {
    $__flyersFlot = [];
}

$__subFlot = !empty($__flyersFlot) ? trim((string)($__flyersFlot[0]['periodo'] ?? '')) : '';
?>
<style>
    .btn-flyers-flot {
        position: fixed; left: 20px; bottom: 24px; z-index: 997;
        display: inline-flex; align-items: center; gap: 10px;
        padding: 10px 18px 10px 10px; border-radius: 999px;
        background: #bb0114; color: #fff; text-decoration: none;
        box-shadow: 0 12px 28px -8px rgba(147, 0, 13, .55), 0 2px 6px rgba(0, 0, 0, .18);
        font-family: 'Montserrat', 'Inter', sans-serif;
        transition: transform .2s ease, box-shadow .2s ease, background .2s ease;
    }
    .btn-flyers-flot:hover { transform: translateY(-3px); background: #a30012; box-shadow: 0 16px 32px -8px rgba(147, 0, 13, .6), 0 2px 6px rgba(0, 0, 0, .2); }
    .btn-flyers-flot:focus-visible { outline: 3px solid #fff; outline-offset: 2px; box-shadow: 0 0 0 6px #bb0114; }
    .btn-flyers-flot .ico { position: relative; width: 40px; height: 40px; border-radius: 50%; background: #fff; color: #bb0114; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
    .btn-flyers-flot .ico::after { content: ''; position: absolute; top: 1px; right: 1px; width: 10px; height: 10px; border-radius: 50%; background: #f5a623; border: 2px solid #fff; }
    .btn-flyers-flot .txt { display: flex; flex-direction: column; line-height: 1.15; text-align: left; }
    .btn-flyers-flot .txt strong { font-size: 14px; font-weight: 700; }
    .btn-flyers-flot .txt small { font-size: 11px; font-weight: 500; opacity: .85; max-width: 150px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    @media (max-width: 767px) {
        .btn-flyers-flot { left: 14px; bottom: calc(96px + env(safe-area-inset-bottom)); padding: 8px 14px 8px 8px; }
        .btn-flyers-flot .ico { width: 36px; height: 36px; }
    }
    @media (prefers-reduced-motion: reduce) { .btn-flyers-flot { transition: none; } }
</style>
<a href="./flyers" class="btn-flyers-flot" aria-label="Ver flyers<?php echo $__subFlot !== '' ? ' de ' . htmlspecialchars($__subFlot, ENT_QUOTES, 'UTF-8') : ''; ?>">
    <span class="ico"><span class="material-symbols-outlined" style="font-size:22px">photo_library</span></span>
    <span class="txt">
        <strong>Flyers</strong>
        <?php if ($__subFlot !== ''): ?><small><?php echo htmlspecialchars($__subFlot, ENT_QUOTES, 'UTF-8'); ?></small><?php endif; ?>
    </span>
</a>
