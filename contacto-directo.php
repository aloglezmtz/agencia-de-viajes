<?php
declare(strict_types=1);

/**
 * contacto-directo.php
 *
 * Vista de contacto enfocada SOLO en comunicación: formulario, teléfonos y
 * redes sociales globales. A diferencia de contacto.php, aquí no hay mapa ni
 * listado de sucursales — es para quien ya sabe que quiere escribir o llamar.
 *
 * El formulario se procesa en ajax/enviar_contacto.php.
 */

require_once __DIR__ . '/core/configuracion.inc.php';

$crud = new Crud();

// --- Canales globales (los mismos que alimentan los botones flotantes) ---
$canales = [];
try {
    $resCanales = $crud->select("*")->from("canales_contacto")
        ->where("activo = 1")
        ->order("orden ASC, id ASC")
        ->execute();
    $canales = $crud->listar($resCanales);
} catch (\Throwable $e) {
    // Si aún no se ejecutó contacto_geo_schema.sql la tabla no existe:
    // la página sigue sirviendo el formulario en lugar de romperse.
    error_log('[contacto-directo] canales_contacto no disponible: ' . $e->getMessage());
}

$telefonos = array_values(array_filter($canales, fn($c) => in_array($c['tipo'], ['telefono', 'whatsapp'], true)));
$redes     = array_values(array_filter($canales, fn($c) => !in_array($c['tipo'], ['telefono', 'whatsapp'], true)));

/** Devuelve el href correcto según el tipo de canal. */
function cd_enlace(array $canal): string
{
    $valor = trim($canal['numero']);
    switch ($canal['tipo']) {
        case 'telefono':
            return 'tel:' . preg_replace('/[^0-9+]/', '', $valor);
        case 'whatsapp':
            return 'https://wa.me/' . preg_replace('/[^0-9]/', '', $valor);
        case 'email':
            return 'mailto:' . $valor;
        default:
            return $valor; // redes: se guarda la URL completa
    }
}

$ICONO_POR_DEFECTO = [
    'telefono'  => 'fa-solid fa-phone',
    'whatsapp'  => 'fa-brands fa-whatsapp',
    'email'     => 'fa-solid fa-envelope',
    'facebook'  => 'fa-brands fa-facebook',
    'instagram' => 'fa-brands fa-instagram',
    'tiktok'    => 'fa-brands fa-tiktok',
    'x'         => 'fa-brands fa-x-twitter',
    'youtube'   => 'fa-brands fa-youtube',
];
?>
<!DOCTYPE html>
<html class="scroll-smooth" lang="es">
<head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
    <title>Contacto directo | Todo Viajes</title>
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&family=Lato:wght@400;700&display=swap" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=block" rel="stylesheet"/>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        body { font-family: 'Lato', sans-serif; }
        h1, h2, h3, h4 { font-family: 'Montserrat', sans-serif; }
        /* Honeypot anti-spam: invisible para personas, tentador para bots. */
        .campo-trampa { position: absolute; left: -9999px; opacity: 0; height: 0; width: 0; }
    </style>
</head>
<body class="bg-[#fbf9f8] text-[#1b1c1c] antialiased overflow-x-hidden">

<?php $nav_activo = 'contacto'; include __DIR__ . '/elements/nav.php'; ?>

<main class="pt-[120px] md:pt-[140px] pb-20">
    <div class="max-w-[1100px] mx-auto px-4 md:px-8">

        <header class="text-center mb-12">
            <span class="text-xs font-bold uppercase tracking-[.18em] text-[#bb0114]">Estamos para ayudarte</span>
            <h1 class="text-4xl md:text-5xl font-extrabold mt-4">Contacto directo</h1>
            <p class="text-[#5f5e5e] mt-3 max-w-xl mx-auto text-lg">
                Escríbenos y un asesor te responde. Si prefieres ver nuestras sucursales en el mapa,
                visita <a href="contacto.php" class="text-[#bb0114] font-semibold hover:underline">agencias y ubicaciones</a>.
            </p>
        </header>

        <div class="grid grid-cols-1 lg:grid-cols-5 gap-10">

            <!-- Formulario -->
            <section class="lg:col-span-3 bg-white rounded-3xl p-7 md:p-10 shadow-lg border border-[#e6bdb8]/25">
                <h2 class="text-2xl font-bold mb-6">Cuéntanos qué necesitas</h2>

                <form id="formContactoDirecto" onsubmit="event.preventDefault(); enviarContacto();">
                    <div class="campo-trampa" aria-hidden="true">
                        <label>No llenar este campo
                            <input type="text" name="sitio_web" tabindex="-1" autocomplete="off">
                        </label>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div>
                            <label class="block text-sm font-semibold mb-1.5" for="cd_nombre">Nombre*</label>
                            <input required type="text" id="cd_nombre" name="nombre" maxlength="120"
                                   class="w-full px-4 py-2.5 rounded-lg border border-[#e6bdb8] focus:outline-none focus:ring-2 focus:ring-[#bb0114]/25">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold mb-1.5" for="cd_correo">Correo*</label>
                            <input required type="email" id="cd_correo" name="correo" maxlength="150"
                                   class="w-full px-4 py-2.5 rounded-lg border border-[#e6bdb8] focus:outline-none focus:ring-2 focus:ring-[#bb0114]/25">
                        </div>
                    </div>

                    <div class="mt-5">
                        <label class="block text-sm font-semibold mb-1.5" for="cd_telefono">Teléfono</label>
                        <input type="tel" id="cd_telefono" name="telefono" maxlength="30"
                               class="w-full px-4 py-2.5 rounded-lg border border-[#e6bdb8] focus:outline-none focus:ring-2 focus:ring-[#bb0114]/25">
                    </div>

                    <div class="mt-5">
                        <label class="block text-sm font-semibold mb-1.5" for="cd_mensaje">Mensaje*</label>
                        <textarea required id="cd_mensaje" name="mensaje" rows="5" maxlength="2000"
                                  placeholder="Destino, fechas aproximadas, número de personas..."
                                  class="w-full px-4 py-2.5 rounded-lg border border-[#e6bdb8] focus:outline-none focus:ring-2 focus:ring-[#bb0114]/25"></textarea>
                    </div>

                    <button type="submit" id="cd_boton"
                            class="mt-7 w-full bg-[#bb0114] hover:bg-[#1b1c1c] text-white font-bold py-3.5 rounded-full transition-colors">
                        Enviar mensaje
                    </button>

                    <p id="cd_aviso" class="mt-4 text-sm text-center hidden"></p>
                </form>
            </section>

            <!-- Canales directos -->
            <aside class="lg:col-span-2 space-y-6">

                <?php if (!empty($telefonos)): ?>
                    <div class="bg-white rounded-3xl p-7 shadow-lg border border-[#e6bdb8]/25">
                        <h3 class="font-bold text-lg mb-5">Llámanos o escríbenos</h3>
                        <ul class="space-y-3">
                            <?php foreach ($telefonos as $canal): ?>
                                <li>
                                    <a href="<?php echo htmlspecialchars(cd_enlace($canal), ENT_QUOTES, 'UTF-8'); ?>"
                                       <?php echo $canal['tipo'] === 'whatsapp' ? 'target="_blank" rel="noopener"' : ''; ?>
                                       class="flex items-center gap-4 p-3 rounded-xl hover:bg-[#fde8e8] transition-colors group">
                                        <span class="w-11 h-11 rounded-full bg-[#bb0114] text-white flex items-center justify-center flex-shrink-0">
                                            <i class="<?php echo htmlspecialchars($canal['icono'] ?: ($ICONO_POR_DEFECTO[$canal['tipo']] ?? 'fa-solid fa-phone'), ENT_QUOTES, 'UTF-8'); ?>"></i>
                                        </span>
                                        <span>
                                            <span class="block text-xs text-[#5f5e5e] uppercase tracking-wide">
                                                <?php echo htmlspecialchars($canal['etiqueta'] ?: ucfirst($canal['tipo']), ENT_QUOTES, 'UTF-8'); ?>
                                            </span>
                                            <span class="block font-bold group-hover:text-[#bb0114] transition-colors">
                                                <?php echo htmlspecialchars($canal['numero'], ENT_QUOTES, 'UTF-8'); ?>
                                            </span>
                                        </span>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <?php if (!empty($redes)): ?>
                    <div class="bg-white rounded-3xl p-7 shadow-lg border border-[#e6bdb8]/25">
                        <h3 class="font-bold text-lg mb-5">Síguenos</h3>
                        <div class="flex flex-wrap gap-3">
                            <?php foreach ($redes as $canal): ?>
                                <a href="<?php echo htmlspecialchars(cd_enlace($canal), ENT_QUOTES, 'UTF-8'); ?>"
                                   target="_blank" rel="noopener"
                                   title="<?php echo htmlspecialchars($canal['etiqueta'] ?: $canal['tipo'], ENT_QUOTES, 'UTF-8'); ?>"
                                   class="w-12 h-12 rounded-full bg-[#fbf9f8] border border-[#e6bdb8] flex items-center justify-center text-[#5f5e5e] hover:bg-[#bb0114] hover:text-white hover:border-[#bb0114] transition-all">
                                    <i class="<?php echo htmlspecialchars($canal['icono'] ?: ($ICONO_POR_DEFECTO[$canal['tipo']] ?? 'fa-solid fa-link'), ENT_QUOTES, 'UTF-8'); ?>"></i>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if (empty($canales)): ?>
                    <div class="bg-[#fde8e8] border border-[#e6bdb8] rounded-3xl p-7 text-sm text-[#5f5e5e]">
                        Aún no hay canales de contacto configurados. Se administran desde
                        <strong>admin/contacto_config.php</strong>.
                    </div>
                <?php endif; ?>

                <div class="bg-[#1b1c1c] rounded-3xl p-7 text-white">
                    <h3 class="font-bold text-lg mb-2">¿Buscas una sucursal?</h3>
                    <p class="text-white/70 text-sm mb-5">Ubica la agencia Todo Viajes más cercana a ti en el mapa.</p>
                    <a href="contacto.php"
                       class="inline-block bg-[#bb0114] hover:bg-white hover:text-[#bb0114] text-white font-bold text-sm py-3 px-6 rounded-full transition-colors">
                        Ver agencias
                    </a>
                </div>
            </aside>
        </div>
    </div>
</main>

<?php include __DIR__ . '/elements/footer.php'; ?>
<?php include __DIR__ . '/elements/botones_flotantes.php'; ?>

<script>
    function enviarContacto() {
        const form   = document.getElementById('formContactoDirecto');
        const boton  = document.getElementById('cd_boton');
        const aviso  = document.getElementById('cd_aviso');

        boton.disabled = true;
        boton.textContent = 'Enviando...';
        aviso.classList.add('hidden');

        fetch('ajax/enviar_contacto.php', { method: 'POST', body: new FormData(form) })
            .then(r => r.json())
            .then(data => {
                aviso.classList.remove('hidden');
                if (data.success) {
                    aviso.className = 'mt-4 text-sm text-center text-green-700 font-semibold';
                    aviso.textContent = '¡Gracias! Tu mensaje fue enviado, te contactaremos pronto.';
                    form.reset();
                } else {
                    aviso.className = 'mt-4 text-sm text-center text-[#bb0114] font-semibold';
                    aviso.textContent = data.message || 'No se pudo enviar el mensaje. Intenta de nuevo.';
                }
            })
            .catch(() => {
                aviso.classList.remove('hidden');
                aviso.className = 'mt-4 text-sm text-center text-[#bb0114] font-semibold';
                aviso.textContent = 'Ocurrió un error de conexión. Intenta de nuevo.';
            })
            .finally(() => {
                boton.disabled = false;
                boton.textContent = 'Enviar mensaje';
            });
    }
</script>

</body>
</html>
