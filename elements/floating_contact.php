<?php
/**
 * elements/floating-contact.php
 *
 * Componente global de botones flotantes. Se puede incluir en CUALQUIER
 * página pública, exista o no ya la clase Crud:
 *
 *     include __DIR__ . '/elements/floating-contact.php';
 *
 * Antes asumía que la clase Crud ya estaba cargada; si una página nueva
 * (como paquetes.php) se olvidaba de requerir core/configuracion.inc.php
 * primero, el include tronaba con "Class Crud not found". Ahora se
 * autocarga si hace falta, así este componente nunca rompe una página
 * por un olvido de ese tipo.
 */
if (!class_exists('Crud')) {
    require_once __DIR__ . '/../core/configuracion.inc.php';
}

/**
 * Lee de `canales_contacto` los registros con es_flotante = 1. Soporta
 * teléfono, WhatsApp y redes sociales (Facebook, Instagram, TikTok, X, etc.).
 * Si la tabla está vacía usa un respaldo para que el sitio nunca quede sin
 * vía de contacto.
 *
 * Sustituye a elements/botones_flotantes.php, que se mantiene como alias.
 */

$__crudFlot = new Crud();
$__resFlot = $__crudFlot->select("*")->from("canales_contacto")
    ->where("es_flotante = 1")
    ->order("orden ASC, id ASC")
    ->execute();
$__canales = $__crudFlot->listar($__resFlot);

if (empty($__canales)) {
    $__canales = [
        ['tipo' => 'whatsapp', 'numero' => '523341140704', 'url_link' => null, 'etiqueta' => 'WhatsApp', 'icono' => null],
        ['tipo' => 'telefono', 'numero' => '523341140704', 'url_link' => null, 'etiqueta' => 'Llamar',   'icono' => null],
    ];
}

/** Icono y color por defecto de cada red, si el admin no especificó uno. */
$__estilos = [
    'whatsapp'  => ['icono' => 'fa-brands fa-whatsapp',  'bg' => '#25D366'],
    'telefono'  => ['icono' => 'fa-solid fa-phone',      'bg' => '#bb0114'],
    'facebook'  => ['icono' => 'fa-brands fa-facebook-f','bg' => '#1877F2'],
    'instagram' => ['icono' => 'fa-brands fa-instagram', 'bg' => '#E4405F'],
    'tiktok'    => ['icono' => 'fa-brands fa-tiktok',    'bg' => '#010101'],
    'x'         => ['icono' => 'fa-brands fa-x-twitter', 'bg' => '#000000'],
    'youtube'   => ['icono' => 'fa-brands fa-youtube',   'bg' => '#FF0000'],
    'email'     => ['icono' => 'fa-solid fa-envelope',   'bg' => '#5c403c'],
];

/** Construye el href correcto según el tipo de canal. */
function __flot_href(array $canal): string
{
    $tipo   = $canal['tipo'] ?? '';
    $numero = preg_replace('/\D+/', '', (string)($canal['numero'] ?? ''));
    $link   = trim((string)($canal['url_link'] ?? ''));

    if ($tipo === 'whatsapp') {
        return 'https://wa.me/' . $numero . '?text=Hola%20Todo%20Viajes,%20quiero%20información';
    }
    if ($tipo === 'telefono') {
        return 'tel:+' . $numero;
    }
    if ($tipo === 'email') {
        return 'mailto:' . $link;
    }
    return $link !== '' ? $link : '#';
}
?>
<div class="fixed right-5 top-1/2 -translate-y-1/2 z-[999] flex flex-col gap-3">
    <?php foreach ($__canales as $__c): ?>
        <?php
            $__tipo   = $__c['tipo'] ?? 'telefono';
            $__estilo = $__estilos[$__tipo] ?? ['icono' => 'fa-solid fa-link', 'bg' => '#5c403c'];
            $__icono  = !empty($__c['icono']) ? $__c['icono'] : $__estilo['icono'];
            $__href   = __flot_href($__c);
            $__externo = !in_array($__tipo, ['telefono', 'email'], true);
        ?>
        <a href="<?php echo htmlspecialchars($__href, ENT_QUOTES, 'UTF-8'); ?>"
           <?php if ($__externo): ?>target="_blank" rel="noopener"<?php endif; ?>
           title="<?php echo htmlspecialchars($__c['etiqueta'] ?? ucfirst($__tipo), ENT_QUOTES, 'UTF-8'); ?>"
           aria-label="<?php echo htmlspecialchars($__c['etiqueta'] ?? ucfirst($__tipo), ENT_QUOTES, 'UTF-8'); ?>"
           class="w-13 h-13 md:w-14 md:h-14 rounded-full flex items-center justify-center shadow-xl hover:scale-110 transition"
           style="background-color: <?php echo htmlspecialchars($__estilo['bg'], ENT_QUOTES, 'UTF-8'); ?>; width:3.25rem; height:3.25rem;">
            <i class="<?php echo htmlspecialchars($__icono, ENT_QUOTES, 'UTF-8'); ?> text-white text-2xl"></i>
        </a>
    <?php endforeach; ?>
</div>