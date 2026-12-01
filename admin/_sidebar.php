<?php
/**
 * admin/_sidebar.php
 *
 * Menú lateral ÚNICO para todo el panel de administración.
 *
 * Antes cada módulo tenía su propia copia del <aside>, por eso unos mostraban
 * "Blog", otros no, y el orden cambiaba de pantalla en pantalla. Ahora todos
 * incluyen este archivo, así que agregar o quitar una entrada se hace en un
 * solo lugar.
 *
 * Uso dentro de cada módulo, justo después de <body>:
 *
 *     <?php $menu_activo = 'agencias'; include __DIR__ . '/_sidebar.php'; ?>
 *
 * Si $menu_activo no se define, se deduce del nombre del archivo actual.
 */

if (!isset($menu_activo)) {
    $menu_activo = basename($_SERVER['SCRIPT_NAME'], '.php');
}

/** slug => [etiqueta, icono Material Symbols] */
$MENU_ADMIN = [
    'dashboard'      => ['Dashboard',       'dashboard'],
    'paquetes'       => ['Paquetes',        'luggage'],
    'agencias'       => ['Agencias',        'storefront'],
    'flyers'         => ['Flyers',          'photo_library'],
    'hero_slides'    => ['Carrusel Hero',   'view_carousel'],
    'index_config'   => ['Página Principal','home'],
    'testimonios'    => ['Testimonios',     'reviews'],
    'contacto_config'=> ['Contacto',        'call'],
    'admin_blog'     => ['Blog',            'article'],
    'revista'        => ['Revista Digital', 'menu_book'],
    'usuarios'       => ['Usuarios',        'group'],
    // 'afiliados' desactivado del panel a petición del cliente: el módulo y su
    // código siguen intactos (admin/afiliados.php, tabla, etc.), solo se oculta
    // del menú. Para reactivarlo basta con descomentar esta línea.
    // 'afiliados'   => ['Afiliados',       'handshake'],
];

/** Módulos que deben resaltar a un padre distinto del archivo actual. */
$ALIAS_MENU = [
    'revista_ediciones' => 'revista',
    'banners'           => 'flyers',
    'blog'              => 'admin_blog',
    'contacto'          => 'contacto_config',
    'perfil'            => '',
];

if (isset($ALIAS_MENU[$menu_activo])) {
    $menu_activo = $ALIAS_MENU[$menu_activo];
}
?>
<aside>
    <div class="sidebar-header">
        <h2>Todo Viajes</h2>
    </div>
    <ul class="sidebar-menu">
        <?php foreach ($MENU_ADMIN as $slug => $item): ?>
            <li>
                <a class="menu-item<?php echo $menu_activo === $slug ? ' active' : ''; ?>"
                   href="<?php echo htmlspecialchars($slug, ENT_QUOTES, 'UTF-8'); ?>">
                    <span class="material-symbols-outlined"><?php echo htmlspecialchars($item[1], ENT_QUOTES, 'UTF-8'); ?></span>
                    <span><?php echo htmlspecialchars($item[0], ENT_QUOTES, 'UTF-8'); ?></span>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>
</aside>