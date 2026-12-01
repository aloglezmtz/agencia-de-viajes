<?php

$nav_activo = $nav_activo ?? basename($_SERVER['SCRIPT_NAME'], '.php');

$NAV_ALIAS = [
    'blog_detalle'      => 'blog',
    'contacto-directo'  => 'contacto',
    'revista_ediciones' => 'revista',
];
if (isset($NAV_ALIAS[$nav_activo])) {
    $nav_activo = $NAV_ALIAS[$nav_activo];
}

$NAV_MENUS = [
    'publicidad' => [
        'publicidad' => ['Publicidad', './publicidad', 'campaign',      false],
        'flyers'     => ['Flyers',     './flyers',     'photo_library', false],
    ],
    'recursos' => [
        'blog'      => ['Blog',      './blog',                              'article',      false],
        'revista'   => ['Revista',   './revista_ediciones',                 'auto_stories', false],
        'afiliados' => ['Afiliados', 'https://afiliados.todoviajes.com.mx/', 'groups',       true],
    ],
];

$NAV_ENLACES = [
    'index'      => ['Home',       './',  'home'],
    'publicidad' => ['Publicidad', '#',   'campaign'],
    'recursos'   => ['Recursos',   '#',   'library_books'],
    'contacto'   => ['Contacto',   './contacto', 'contact_support'],
];

$menu_activo = [];
foreach ($NAV_MENUS as $mslug => $opciones) {
    $menu_activo[$mslug] = isset($opciones[$nav_activo]);
}

$h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
$clase_activa   = 'text-[#bb0114] font-semibold bg-white/40';
$clase_inactiva = 'text-[#5f5e5e] hover:text-[#bb0114] font-semibold hover:bg-white/40';
?>
<style>
    #navPrincipal .nav-dd { position: relative; }
    #navPrincipal .nav-dd-panel {
        position: absolute; top: 100%; left: 50%; padding-top: 14px; min-width: 232px;
        transform: translate(-50%, 6px); opacity: 0; visibility: hidden;
        transition: opacity .18s ease, transform .18s ease, visibility .18s;
    }
    #navPrincipal .nav-dd.is-open .nav-dd-panel { opacity: 1; visibility: visible; transform: translate(-50%, 0); }
    #navPrincipal .nav-dd-card {
        background: rgba(255,255,255,.96); backdrop-filter: blur(18px); -webkit-backdrop-filter: blur(18px);
        border: 1px solid rgba(0,0,0,.06); border-radius: 20px; padding: 8px;
        box-shadow: 0 18px 40px -12px rgba(0,0,0,.28);
    }
    #navPrincipal .nav-dd-item {
        display: flex; align-items: center; gap: 12px; padding: 11px 14px; border-radius: 14px;
        font-weight: 600; font-size: 15px; color: #3b3a3a; transition: background .15s, color .15s;
    }
    #navPrincipal .nav-dd-item:hover, #navPrincipal .nav-dd-item:focus-visible { background: #fdecea; color: #bb0114; outline: none; }
    #navPrincipal .nav-dd-item.is-current { background: #fdecea; color: #bb0114; }
    #navPrincipal .nav-dd-item .ico { width: 34px; height: 34px; border-radius: 10px; background: #f3efef; display: flex; align-items: center; justify-content: center; color: #bb0114; flex-shrink: 0; }
    #navPrincipal .nav-dd-item .ext { margin-left: auto; font-size: 16px; opacity: .55; }
    #navPrincipal .nav-dd-caret { transition: transform .2s; font-size: 20px; margin-left: 2px; }
    #navPrincipal .nav-dd.is-open .nav-dd-caret { transform: rotate(180deg); }

    .nav-sheet { transition: opacity .2s ease, transform .2s ease, visibility .2s; opacity: 0; visibility: hidden; transform: translateY(12px); }
    .nav-sheet.is-open { opacity: 1; visibility: visible; transform: translateY(0); }
    #navSheetFondo { transition: opacity .2s; opacity: 0; visibility: hidden; }
    #navSheetFondo.is-open { opacity: 1; visibility: visible; }
    @media (prefers-reduced-motion: reduce) {
        #navPrincipal .nav-dd-panel, #navPrincipal .nav-dd-caret, .nav-sheet, #navSheetFondo { transition: none; }
    }
</style>

<nav id="navPrincipal" class="bg-white/20 backdrop-blur-2xl backdrop-saturate-150 fixed top-4 md:top-6 left-1/2 -translate-x-1/2 w-[calc(100%-32px)] max-w-[1280px] h-[80px] md:h-[90px] z-[60] flex justify-between items-center px-6 md:px-12 rounded-full border border-white/40 shadow-[0_8px_32px_rgba(0,0,0,0.12)] transition-colors duration-300">

    <div class="flex items-center flex-shrink-0 h-full">
        <a href="./">
            <img src="assets/img/logo/logo.png" alt="Todo Viajes" class="h-14 md:h-16 w-auto object-contain">
        </a>
    </div>

    <div class="hidden md:flex gap-4 items-center">
        <?php foreach ($NAV_ENLACES as $slug => $enlace): ?>

            <?php if (isset($NAV_MENUS[$slug])): ?>
                <div class="nav-dd" id="navDd_<?php echo $h($slug); ?>">
                    <button type="button" id="navDdBtn_<?php echo $h($slug); ?>"
                            aria-haspopup="true" aria-expanded="false" aria-controls="navDdPanel_<?php echo $h($slug); ?>"
                            class="nav-dd-btn <?php echo $menu_activo[$slug] ? $clase_activa : $clase_inactiva; ?> px-6 py-2.5 rounded-full transition-all duration-300 inline-flex items-center gap-0.5 cursor-pointer">
                        <?php echo $h($enlace[0]); ?>
                        <span class="material-symbols-outlined nav-dd-caret" aria-hidden="true">expand_more</span>
                    </button>
                    <div class="nav-dd-panel" id="navDdPanel_<?php echo $h($slug); ?>">
                        <div class="nav-dd-card" role="menu" aria-label="<?php echo $h($enlace[0]); ?>">
                            <?php foreach ($NAV_MENUS[$slug] as $rslug => $r): ?>
                                <a role="menuitem" href="<?php echo $h($r[1]); ?>"
                                   class="nav-dd-item<?php echo $nav_activo === $rslug ? ' is-current' : ''; ?>"
                                   <?php echo $r[3] ? 'target="_blank" rel="noopener"' : ''; ?>>
                                    <span class="ico"><span class="material-symbols-outlined" style="font-size:20px"><?php echo $h($r[2]); ?></span></span>
                                    <?php echo $h($r[0]); ?>
                                    <?php if ($r[3]): ?><span class="material-symbols-outlined ext" aria-label="Abre en otra pestaña">north_east</span><?php endif; ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

            <?php else: ?>
                <a href="<?php echo $h($enlace[1]); ?>"
                   class="<?php echo $nav_activo === $slug ? $clase_activa : $clase_inactiva; ?> px-6 py-2.5 rounded-full transition-all duration-300">
                    <?php echo $h($enlace[0]); ?>
                </a>
            <?php endif; ?>

        <?php endforeach; ?>
    </div>

</nav>

<div id="navSheetFondo" class="md:hidden fixed inset-0 z-[98] bg-black/30" aria-hidden="true"></div>
<?php foreach ($NAV_MENUS as $mslug => $opciones): ?>
<div id="navSheet_<?php echo $h($mslug); ?>" class="nav-sheet md:hidden fixed left-4 right-4 bottom-[calc(96px+env(safe-area-inset-bottom))] z-[99] bg-white rounded-3xl p-2 shadow-[0_20px_50px_rgba(0,0,0,0.35)]" role="menu" aria-label="<?php echo $h($NAV_ENLACES[$mslug][0]); ?>">
    <?php foreach ($opciones as $rslug => $r): ?>
        <a role="menuitem" href="<?php echo $h($r[1]); ?>"
           class="flex items-center gap-3 px-4 py-3.5 rounded-2xl font-semibold <?php echo $nav_activo === $rslug ? 'bg-[#fdecea] text-[#bb0114]' : 'text-[#3b3a3a] active:bg-[#f6f3f2]'; ?>"
           <?php echo $r[3] ? 'target="_blank" rel="noopener"' : ''; ?>>
            <span class="w-10 h-10 rounded-xl bg-[#f3efef] text-[#bb0114] flex items-center justify-center">
                <span class="material-symbols-outlined"><?php echo $h($r[2]); ?></span>
            </span>
            <?php echo $h($r[0]); ?>
            <?php if ($r[3]): ?><span class="material-symbols-outlined ml-auto text-[18px] opacity-50" aria-label="Abre en otra pestaña">north_east</span><?php endif; ?>
        </a>
    <?php endforeach; ?>
</div>
<?php endforeach; ?>

<script>
    (function () {
        var nav = document.getElementById('navPrincipal');
        if (!nav) return;

        function actualizarNav() {
            if (window.scrollY > 40) { nav.classList.remove('bg-white/20'); nav.classList.add('bg-white/45'); }
            else { nav.classList.add('bg-white/20'); nav.classList.remove('bg-white/45'); }
        }
        actualizarNav();
        window.addEventListener('scroll', actualizarNav, { passive: true });

        var desplegables = [];
        document.querySelectorAll('#navPrincipal .nav-dd').forEach(function (dd) {
            var btn = dd.querySelector('.nav-dd-btn');
            var cerrarT = null;
            function abrir() {
                desplegables.forEach(function (o) { if (o.dd !== dd) o.cerrar(); });
                clearTimeout(cerrarT);
                dd.classList.add('is-open');
                btn.setAttribute('aria-expanded', 'true');
            }
            function cerrar() { dd.classList.remove('is-open'); btn.setAttribute('aria-expanded', 'false'); }
            desplegables.push({ dd: dd, cerrar: cerrar });
            dd.addEventListener('mouseenter', function () { if (window.matchMedia('(hover: hover)').matches) abrir(); });
            dd.addEventListener('mouseleave', function () { cerrarT = setTimeout(cerrar, 140); });
            btn.addEventListener('click', function () { dd.classList.contains('is-open') ? cerrar() : abrir(); });
            dd.addEventListener('focusout', function (e) { if (!dd.contains(e.relatedTarget)) cerrar(); });
            document.addEventListener('click', function (e) { if (!dd.contains(e.target)) cerrar(); });
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && dd.classList.contains('is-open')) { cerrar(); btn.focus(); }
            });
        });

        function setSheet(id) {
            document.querySelectorAll('.nav-sheet').forEach(function (h) { h.classList.toggle('is-open', h.id === id); });
            var f = document.getElementById('navSheetFondo');
            if (f) f.classList.toggle('is-open', !!id);
            document.querySelectorAll('[data-nav-sheet]').forEach(function (b) {
                b.setAttribute('aria-expanded', b.getAttribute('data-nav-sheet') === id ? 'true' : 'false');
            });
        }
        document.addEventListener('click', function (e) {
            var b = e.target.closest('[data-nav-sheet]');
            if (b) {
                e.preventDefault();
                var id = b.getAttribute('data-nav-sheet');
                var h = document.getElementById(id);
                setSheet(h && h.classList.contains('is-open') ? null : id);
                return;
            }
            var abierta = document.querySelector('.nav-sheet.is-open');
            if (abierta && !abierta.contains(e.target)) setSheet(null);
        });
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape') setSheet(null); });
        window.addEventListener('resize', function () { if (window.innerWidth >= 768) setSheet(null); });
    })();
</script>

<nav class="md:hidden fixed bottom-0 w-full bg-gradient-to-t from-[#93000d] to-[#bb0114] flex justify-around items-end py-2.5 z-[100] pb-[calc(10px+env(safe-area-inset-bottom))] rounded-t-[28px] shadow-[0_-12px_36px_rgba(0,0,0,0.28)]">
    <?php foreach ($NAV_ENLACES as $slug => $enlace): ?>
        <?php
            $activo = isset($NAV_MENUS[$slug]) ? $menu_activo[$slug] : ($nav_activo === $slug);
            $claseTxt = 'flex flex-col items-center justify-center gap-0.5 flex-1 py-1.5 transition-all duration-300 ' . ($activo ? 'text-white' : 'text-white/60');
            $claseIco = 'flex items-center justify-center w-11 h-11 rounded-full transition-all duration-300 ' . ($activo ? 'bg-white text-[#bb0114] shadow-[0_4px_14px_rgba(0,0,0,0.25)] -translate-y-1.5' : '');
        ?>
        <?php if (isset($NAV_MENUS[$slug])): ?>
            <button type="button" data-nav-sheet="navSheet_<?php echo $h($slug); ?>" aria-haspopup="true" aria-expanded="false" class="<?php echo $claseTxt; ?>">
                <span class="<?php echo $claseIco; ?>">
                    <span class="material-symbols-outlined<?php echo $activo ? ' fill' : ''; ?> text-[22px]"><?php echo $h($enlace[2]); ?></span>
                </span>
                <span class="text-[10px] <?php echo $activo ? 'font-bold' : 'font-medium'; ?>"><?php echo $h($enlace[0]); ?></span>
            </button>
        <?php else: ?>
            <a href="<?php echo $h($enlace[1]); ?>" class="<?php echo $claseTxt; ?>">
                <span class="<?php echo $claseIco; ?>">
                    <span class="material-symbols-outlined<?php echo $activo ? ' fill' : ''; ?> text-[22px]"><?php echo $h($enlace[2]); ?></span>
                </span>
                <span class="text-[10px] <?php echo $activo ? 'font-bold' : 'font-medium'; ?>"><?php echo $h($enlace[0]); ?></span>
            </a>
        <?php endif; ?>
    <?php endforeach; ?>
</nav>