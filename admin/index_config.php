<?php
declare(strict_types=1);

require_once __DIR__ . '/../core/configuracion.inc.php';

Helper::validar_admin();

$crud = new Crud();
$id_usuario = $_SESSION['id_usuario'];

// Secciones editables de index_config
const SECCIONES_INDEX = [
    'hero'               => 'Hero Banner',
    'publicidad_home'     => 'Publicidad (encabezado de la franja de banners)',
    'historia'            => 'Historia (texto principal)',
    'historia_confianza'  => 'Historia (tarjeta "Confianza")',
    'testimonios'         => 'Testimonios (encabezado de la sección)',
    'cta'                 => 'Llamado a la acción (CTA final)',
    'footer'              => 'Pie de página (parte inferior del sitio)',
];

// Valores con los que cada sección se ve en el sitio cuando no hay nada guardado.
// El editor los muestra al abrir, así lo que ves aquí coincide con el index
// (antes todas arrancaban en texto oscuro sobre fondo claro, y al guardar sin
// tocar los colores, el footer o el llamado a la acción quedaban ilegibles).
const DEFAULTS_SECCION = [
    'hero'               => ['font_size_titulo' => '46', 'font_size_texto' => '20', 'color_titulo' => '#ffffff', 'color_texto' => '#ffffff', 'color_fondo' => '#303030'],
    'publicidad_home'    => ['font_size_titulo' => '36', 'font_size_texto' => '18', 'color_titulo' => '#1b1c1c', 'color_texto' => '#5c403c', 'color_fondo' => '#fbf9f8'],
    'historia'           => ['font_size_titulo' => '44', 'font_size_texto' => '18', 'color_titulo' => '#1b1c1c', 'color_texto' => '#5c403c', 'color_fondo' => '#fbf9f8'],
    'historia_confianza' => ['font_size_titulo' => '28', 'font_size_texto' => '18', 'color_titulo' => '#1b1c1c', 'color_texto' => '#5c403c', 'color_fondo' => '#fbf9f8'],
    'testimonios'        => ['font_size_titulo' => '44', 'font_size_texto' => '18', 'color_titulo' => '#1b1c1c', 'color_texto' => '#5c403c', 'color_fondo' => '#e4e2e1'],
    'cta'                => ['font_size_titulo' => '44', 'font_size_texto' => '20', 'color_titulo' => '#ffffff', 'color_texto' => '#ffffff', 'color_fondo' => '#bb0114'],
    'footer'             => ['font_size_titulo' => '32', 'font_size_texto' => '18', 'color_titulo' => '#bb0114', 'color_texto' => '#f3f0f0', 'color_fondo' => '#303030'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');

    $token_post = $_POST['csrf_token'] ?? '';
    $token_session = $_SESSION['csrf_token'] ?? '';
    if (empty($token_post) || $token_post !== $token_session) {
        echo json_encode(['success' => false, 'message' => 'Error de seguridad (CSRF). Por favor recarga la página e intenta de nuevo.']);
        exit;
    }

    $action = $_POST['action'];

    // ---------------- index_config ----------------

    if ($action === 'obtener_configuracion') {
        $res = $crud->select("*")->from("index_config")->execute();
        $filas = $crud->listar($res);

        $config = [];
        foreach ($filas as $fila) {
            $config[$fila['seccion']] = $fila;
        }
        $base = [
            'titulo' => '', 'subtitulo' => '', 'contenido' => '',
            'font_family' => 'Montserrat', 'font_weight' => '700', 'font_size_titulo' => '40', 'font_size_texto' => '18',
            'color_titulo' => '#1b1c1c', 'color_texto' => '#5c403c', 'color_fondo' => '#fbf9f8',
        ];
        $campos_estilo = ['font_family', 'font_weight', 'font_size_titulo', 'font_size_texto', 'color_titulo', 'color_texto', 'color_fondo'];
        foreach (SECCIONES_INDEX as $clave => $etiqueta) {
            $def = array_merge($base, ['seccion' => $clave], DEFAULTS_SECCION[$clave] ?? []);
            if (!isset($config[$clave])) {
                $config[$clave] = $def;
                continue;
            }
            // Si la fila existe pero algún campo de estilo quedó vacío, se completa con el valor real del sitio.
            foreach ($campos_estilo as $campo) {
                if (!isset($config[$clave][$campo]) || $config[$clave][$campo] === '') {
                    $config[$clave][$campo] = $def[$campo];
                }
            }
        }

        echo json_encode(['success' => true, 'config' => $config]);
        exit;
    }

    if ($action === 'guardar_configuracion') {
        $secciones_post = $_POST['secciones'] ?? [];
        if (empty($secciones_post) || !is_array($secciones_post)) {
            echo json_encode(['success' => false, 'message' => 'No se recibió información para guardar.']);
            exit;
        }

        $fuentes_permitidas = ['Montserrat', 'Lato', 'Open Sans', 'Inter'];

        foreach ($secciones_post as $seccion => $datos) {
            if (!array_key_exists($seccion, SECCIONES_INDEX)) {
                continue;
            }

            $seccion_safe = $crud->safe($seccion);
            $titulo       = $crud->safe(trim((string)($datos['titulo'] ?? '')));
            $subtitulo    = $crud->safe(trim((string)($datos['subtitulo'] ?? '')));
            $contenido    = $crud->safe(trim((string)($datos['contenido'] ?? '')));

            $font_family = trim((string)($datos['font_family'] ?? 'Montserrat'));
            if (!in_array($font_family, $fuentes_permitidas, true)) {
                $font_family = 'Montserrat';
            }
            $font_family = $crud->safe($font_family);

            // Los tamaños ahora llegan como número de píxeles desde los deslizadores.
            // Se recortan al rango permitido para que nadie pueda inyectar otra cosa.
            $limitar_px = static function ($valor, int $porDefecto): string {
                $n = (int)preg_replace('/\D+/', '', (string)$valor);
                if ($n < 10 || $n > 72) {
                    $n = $porDefecto;
                }
                return (string)$n;
            };
            $font_size_titulo = $limitar_px($datos['font_size_titulo'] ?? '', 40);
            $font_size_texto  = $limitar_px($datos['font_size_texto'] ?? '', 18);

            $font_weight = (string)($datos['font_weight'] ?? '700');
            if (!in_array($font_weight, ['300', '400', '500', '600', '700', '800'], true)) {
                $font_weight = '700';
            }

            $color_titulo = trim((string)($datos['color_titulo'] ?? '#1b1c1c'));
            $color_texto  = trim((string)($datos['color_texto'] ?? '#5c403c'));
            $color_fondo  = trim((string)($datos['color_fondo'] ?? '#fbf9f8'));
            if (!preg_match('/^#[0-9A-Fa-f]{6}$/', $color_titulo)) $color_titulo = '#1b1c1c';
            if (!preg_match('/^#[0-9A-Fa-f]{6}$/', $color_texto))  $color_texto  = '#5c403c';
            if (!preg_match('/^#[0-9A-Fa-f]{6}$/', $color_fondo))  $color_fondo  = '#fbf9f8';

            $res_existe = $crud->select("id_config")->from("index_config")->where("seccion = '{$seccion_safe}'")->execute();
            $existe = $crud->listar($res_existe);

            if (!empty($existe)) {
                $crud_upd = new Crud();
                $crud_upd->update("index_config")
                    ->set(
                        "titulo = '{$titulo}'", "subtitulo = '{$subtitulo}'", "contenido = '{$contenido}'",
                        "font_family = '{$font_family}'", "font_weight = '{$font_weight}'", "font_size_titulo = '{$font_size_titulo}'",
                        "font_size_texto = '{$font_size_texto}'", "color_titulo = '{$color_titulo}'",
                        "color_texto = '{$color_texto}'", "color_fondo = '{$color_fondo}'"
                    )
                    ->where("seccion = '{$seccion_safe}'")
                    ->execute();
            } else {
                $crud_ins = new Crud();
                $crud_ins->insert("index_config")
                    ->columns("seccion", "titulo", "subtitulo", "contenido", "font_family", "font_weight", "font_size_titulo", "font_size_texto", "color_titulo", "color_texto", "color_fondo")
                    ->values(
                        "'{$seccion_safe}'", "'{$titulo}'", "'{$subtitulo}'", "'{$contenido}'",
                        "'{$font_family}'", "'{$font_weight}'", "'{$font_size_titulo}'", "'{$font_size_texto}'",
                        "'{$color_titulo}'", "'{$color_texto}'", "'{$color_fondo}'"
                    )
                    ->execute();
            }
        }

        echo json_encode(['success' => true, 'message' => 'Configuración guardada correctamente.']);
        exit;
    }

}

$csrf_token = Helper::get_csrf_token();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Configuración de Página Principal - Todo Viajes</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Outfit:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=block" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style_dashboard_paquete.css">
    <style>
        .form-section-title { font-size: 0.8rem; text-transform: uppercase; letter-spacing: .05em; color: var(--text-muted, #888); margin: 18px 0 8px; font-weight: 700; }
        .form-section-title:first-child { margin-top: 0; }
        .select-field { width: 100%; padding: 12px; border: 1px solid var(--border-color); border-radius: 8px; font-family: inherit; font-size: 0.95rem; }
        .color-field { width: 60px; height: 42px; padding: 2px; border: 1px solid var(--border-color); border-radius: 8px; cursor: pointer; }
        .tabs-index { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 20px; }
        .tab-btn { padding: 10px 18px; border-radius: 999px; border: 1px solid var(--border-color); background: #fff; cursor: pointer; font-size: 0.85rem; font-weight: 600; color: var(--text-muted, #666); }
        .tab-btn.active { background: #bb0114; border-color: #bb0114; color: #fff; }
        .tab-panel { display: none; }
        .tab-panel.active { display: block; }
        .color-row { display: flex; align-items: center; gap: 10px; }
        textarea.form-control-index { width: 100%; min-height: 120px; padding: 12px; border: 1px solid var(--border-color); border-radius: 8px; font-family: inherit; font-size: 0.95rem; resize: vertical; }
        input.form-control-index { width: 100%; padding: 12px; border: 1px solid var(--border-color); border-radius: 8px; font-family: inherit; font-size: 0.95rem; }
        .field-hint { font-size: .78rem; color: var(--text-muted, #888); margin-top: 4px; }
        .section-block { margin-top: 40px; padding-top: 30px; border-top: 1px solid var(--border-color); }

        /* Controles de tamaño de fuente */
        .size-control { display: flex; align-items: center; gap: 12px; }
        .size-range { flex: 1; accent-color: #bb0114; cursor: pointer; }
        .size-btn {
            width: 34px; height: 34px; flex-shrink: 0;
            border: 1px solid var(--border-color); background: #fff;
            border-radius: 8px; cursor: pointer; font-size: 1.05rem;
            font-weight: 700; color: #bb0114; line-height: 1;
        }
        .size-btn:hover { background: #bb0114; color: #fff; border-color: #bb0114; }
        .size-val { min-width: 62px; text-align: right; font-weight: 600; font-size: .9rem; color: var(--text-muted, #666); }

        .preset-row { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 10px; }

        /* Paleta rápida de colores */
        .swatch-row { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 8px; }
        .swatch {
            width: 26px; height: 26px; border-radius: 7px; cursor: pointer;
            border: 1px solid rgba(0,0,0,.15); padding: 0;
            transition: transform .15s;
        }
        .swatch:hover { transform: scale(1.18); }
        .color-hex { font-size: .82rem; font-weight: 600; color: var(--text-muted, #666); }
        .preset-btn {
            padding: 6px 14px; border-radius: 999px;
            border: 1px solid var(--border-color); background: #fff;
            font-size: .78rem; font-weight: 600; cursor: pointer;
            color: var(--text-muted, #666);
        }
        .preset-btn:hover { background: #bb0114; color: #fff; border-color: #bb0114; }

        /* Vista previa */
        .preview-box {
            border: 1px dashed var(--border-color);
            border-radius: 12px; padding: 26px 22px; margin-top: 4px;
            background: #fbf9f8; overflow: hidden;
        }
        .preview-box .preview-titulo { margin: 0 0 10px; line-height: 1.15; word-break: break-word; }
        .preview-box .preview-texto  { margin: 0; line-height: 1.5; word-break: break-word; }
    </style>
</head>
<body>

    <?php $menu_activo = 'index_config'; include __DIR__ . '/_sidebar.php'; ?>

    <div class="wrapper">
        <header>
            <div class="profile-container" id="profileDropdownTrigger">
                <div class="user-trigger">
                    <div class="avatar-initials"><?php $nombres = $_SESSION['nombre'] ?? 'A'; echo strtoupper(substr($nombres, 0, 2)); ?></div>
                    <div class="user-meta">
                        <p class="user-name"><?php echo htmlspecialchars($_SESSION['nombre'] ?? 'Administrador', ENT_QUOTES, 'UTF-8'); ?></p>
                        <p class="user-role"><?php echo htmlspecialchars($_SESSION['correo'] ?? '', ENT_QUOTES, 'UTF-8'); ?></p>
                    </div>
                </div>
                <div class="dropdown-menu" id="profileDropdownMenu">
                    <a href="perfil" class="dropdown-item">Mi Perfil</a>
                    <a href="logout" class="dropdown-item logout">Cerrar Sesión</a>
                </div>
            </div>
        </header>

        <main>
            <div class="header-action">
                <div>
                    <h1 class="section-title">Configuración de Página Principal</h1>
                    <p class="section-desc">Edita los textos, tipografías y colores de las secciones del index. Para los botones flotantes de WhatsApp/Teléfono, ve a <a href="contacto_config" style="color:#bb0114;">Contacto</a>.</p>
                </div>
                <button class="btn-add" onclick="guardarTodaLaConfiguracion()">Guardar Textos y Estilos</button>
            </div>

            <div class="card" style="padding: 24px;">
                <form id="formIndexConfig" onsubmit="event.preventDefault();">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                    <div class="tabs-index" id="tabsIndex"></div>
                    <div id="panelsIndex"></div>
                </form>
            </div>

        </main>
    </div>

    <script>
        const SECCIONES = <?php echo json_encode(SECCIONES_INDEX, JSON_UNESCAPED_UNICODE); ?>;
        const FUENTES = ['Montserrat', 'Lato', 'Open Sans', 'Inter'];

        const PESOS = [
            { v: '300', n: 'Ligera (300)' },
            { v: '400', n: 'Normal (400)' },
            { v: '500', n: 'Media (500)' },
            { v: '600', n: 'Semi negrita (600)' },
            { v: '700', n: 'Negrita (700)' },
            { v: '800', n: 'Extra negrita (800)' },
        ];

        // Paleta de la marca, para no obligar al admin a buscar el HEX a mano.
        const PALETA = [
            { n: 'Rojo Todo Viajes', v: '#bb0114' },
            { n: 'Rojo claro',       v: '#e02929' },
            { n: 'Negro texto',      v: '#1b1c1c' },
            { n: 'Café texto',       v: '#5c403c' },
            { n: 'Gris',             v: '#5f5e5e' },
            { n: 'Beige fondo',      v: '#fbf9f8' },
            { n: 'Gris fondo',       v: '#e4e2e1' },
            { n: 'Blanco',           v: '#ffffff' },
        ];

        const PRESETS = [
            { n: 'Pequeño', v: 14 },
            { n: 'Mediano', v: 18 },
            { n: 'Grande',  v: 28 },
            { n: 'Encabezado', v: 44 },
        ];

        // Los valores antiguos se guardaron como clases Tailwind ("text-4xl md:text-6xl").
        // Esta tabla los convierte a píxeles para que el deslizador arranque en el
        // punto correcto en vez de saltar al valor por defecto.
        const TW_A_PX = {
            'text-xs': 12, 'text-sm': 14, 'text-base': 16, 'text-lg': 18, 'text-xl': 20,
            'text-2xl': 24, 'text-3xl': 30, 'text-4xl': 36, 'text-5xl': 48,
            'text-6xl': 60, 'text-7xl': 72,
        };

        function pxDe(valor, porDefecto) {
            if (valor === undefined || valor === null || valor === '') return porDefecto;
            const str = String(valor).trim();

            // Ya es un número puro (formato nuevo)
            if (/^\d+$/.test(str)) return parseInt(str, 10);

            // Formato "36px" o "2.5rem"
            const mPx = str.match(/^(\d+(?:\.\d+)?)px$/);
            if (mPx) return Math.round(parseFloat(mPx[1]));
            const mRem = str.match(/^(\d+(?:\.\d+)?)rem$/);
            if (mRem) return Math.round(parseFloat(mRem[1]) * 16);

            // Clase Tailwind: toma la primera (ignora el prefijo md:)
            const primera = str.split(/\s+/).find(t => TW_A_PX[t] !== undefined);
            if (primera) return TW_A_PX[primera];

            return porDefecto;
        }

        const profileTrigger = document.getElementById('profileDropdownTrigger');
        const dropdownMenu = document.getElementById('profileDropdownMenu');
        profileTrigger.addEventListener('click', (e) => { e.stopPropagation(); dropdownMenu.classList.toggle('show'); });
        document.addEventListener('click', () => dropdownMenu.classList.remove('show'));

        function csrfToken() { return document.querySelector('input[name="csrf_token"]').value; }
        function escapeHtml(str) { const div = document.createElement('div'); div.textContent = str; return div.innerHTML; }
        function escapeAttr(str) { return String(str).replace(/"/g, '&quot;'); }

        // ---------------- index_config ----------------

        function buildTabsAndPanels(config) {
            const tabsWrap = document.getElementById('tabsIndex');
            const panelsWrap = document.getElementById('panelsIndex');
            tabsWrap.innerHTML = '';
            panelsWrap.innerHTML = '';

            let first = true;
            for (const seccion in SECCIONES) {
                const etiqueta = SECCIONES[seccion];
                const data = config[seccion] || {};

                const tab = document.createElement('button');
                tab.type = 'button';
                tab.className = 'tab-btn' + (first ? ' active' : '');
                tab.textContent = etiqueta;
                tab.onclick = () => switchTab(seccion);
                tab.dataset.seccion = seccion;
                tabsWrap.appendChild(tab);

                const panel = document.createElement('div');
                panel.className = 'tab-panel' + (first ? ' active' : '');
                panel.id = 'panel_' + seccion;
                panel.innerHTML = `
                    <p class="form-section-title">${etiqueta}</p>
                    <div class="form-group">
                        <label>Título</label>
                        <input type="text" class="form-control-index" name="secciones[${seccion}][titulo]" value="${escapeAttr(data.titulo || '')}">
                    </div>
                    <div class="form-group">
                        <label>Subtítulo</label>
                        <input type="text" class="form-control-index" name="secciones[${seccion}][subtitulo]" value="${escapeAttr(data.subtitulo || '')}">
                    </div>
                    <div class="form-group">
                        <label>Contenido</label>
                        <textarea class="form-control-index" name="secciones[${seccion}][contenido]">${escapeHtml(data.contenido || '')}</textarea>
                        <p class="field-hint">Para varios párrafos, escribe cada uno en una línea nueva.</p>
                    </div>
                    <p class="form-section-title">Tipografía y estilo</p>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Familia tipográfica</label>
                            <select class="select-field campo-estilo" data-rol="family"
                                    name="secciones[${seccion}][font_family]">
                                ${FUENTES.map(f => `<option value="${f}" ${f === (data.font_family || 'Montserrat') ? 'selected' : ''}>${f}</option>`).join('')}
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Peso de la fuente</label>
                            <select class="select-field campo-estilo" data-rol="weight"
                                    name="secciones[${seccion}][font_weight]">
                                ${PESOS.map(p => `<option value="${p.v}" ${p.v === String(data.font_weight || '700') ? 'selected' : ''}>${p.n}</option>`).join('')}
                            </select>
                        </div>
                    </div>

                    <!-- TAMAÑO DEL TÍTULO -->
                    <div class="form-group">
                        <label>Tamaño del título</label>
                        <div class="size-control">
                            <button type="button" class="size-btn" onclick="ajustarTam('${seccion}','titulo',-1)">&minus;</button>
                            <input type="range" min="10" max="72" step="1"
                                   class="size-range campo-estilo" data-rol="size-titulo"
                                   id="range_titulo_${seccion}"
                                   name="secciones[${seccion}][font_size_titulo]"
                                   value="${pxDe(data.font_size_titulo, 40)}">
                            <button type="button" class="size-btn" onclick="ajustarTam('${seccion}','titulo',1)">+</button>
                            <span class="size-val" id="val_titulo_${seccion}">${pxDe(data.font_size_titulo, 40)} px</span>
                        </div>
                        <div class="preset-row">
                            ${PRESETS.map(p => `<button type="button" class="preset-btn" onclick="setTam('${seccion}','titulo',${p.v})">${p.n}</button>`).join('')}
                        </div>
                    </div>

                    <!-- TAMAÑO DEL TEXTO -->
                    <div class="form-group">
                        <label>Tamaño del texto descriptivo</label>
                        <div class="size-control">
                            <button type="button" class="size-btn" onclick="ajustarTam('${seccion}','texto',-1)">&minus;</button>
                            <input type="range" min="10" max="72" step="1"
                                   class="size-range campo-estilo" data-rol="size-texto"
                                   id="range_texto_${seccion}"
                                   name="secciones[${seccion}][font_size_texto]"
                                   value="${pxDe(data.font_size_texto, 18)}">
                            <button type="button" class="size-btn" onclick="ajustarTam('${seccion}','texto',1)">+</button>
                            <span class="size-val" id="val_texto_${seccion}">${pxDe(data.font_size_texto, 18)} px</span>
                        </div>
                        <div class="preset-row">
                            ${PRESETS.map(p => `<button type="button" class="preset-btn" onclick="setTam('${seccion}','texto',${p.v})">${p.n}</button>`).join('')}
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Color del título</label>
                            <div class="color-row">
                                <input type="color" class="color-field campo-estilo" data-rol="color-titulo"
                                       id="col_titulo_${seccion}"
                                       name="secciones[${seccion}][color_titulo]" value="${data.color_titulo || '#1b1c1c'}">
                                <span class="color-hex" id="hex_titulo_${seccion}">${data.color_titulo || '#1b1c1c'}</span>
                            </div>
                            <div class="swatch-row">
                                ${PALETA.map(p => `<button type="button" class="swatch" title="${p.n}" style="background:${p.v}"
                                    onclick="setColor('${seccion}','titulo','${p.v}')"></button>`).join('')}
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Color del texto</label>
                            <div class="color-row">
                                <input type="color" class="color-field campo-estilo" data-rol="color-texto"
                                       id="col_texto_${seccion}"
                                       name="secciones[${seccion}][color_texto]" value="${data.color_texto || '#5c403c'}">
                                <span class="color-hex" id="hex_texto_${seccion}">${data.color_texto || '#5c403c'}</span>
                            </div>
                            <div class="swatch-row">
                                ${PALETA.map(p => `<button type="button" class="swatch" title="${p.n}" style="background:${p.v}"
                                    onclick="setColor('${seccion}','texto','${p.v}')"></button>`).join('')}
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Color de fondo de la sección</label>
                        <div class="color-row">
                            <input type="color" class="color-field campo-estilo" data-rol="color-fondo"
                                   id="col_fondo_${seccion}"
                                   name="secciones[${seccion}][color_fondo]" value="${data.color_fondo || '#fbf9f8'}">
                            <span class="color-hex" id="hex_fondo_${seccion}">${data.color_fondo || '#fbf9f8'}</span>
                        </div>
                        <div class="swatch-row">
                            ${PALETA.map(p => `<button type="button" class="swatch" title="${p.n}" style="background:${p.v}"
                                onclick="setColor('${seccion}','fondo','${p.v}')"></button>`).join('')}
                        </div>
                    </div>

                    <!-- VISTA PREVIA EN TIEMPO REAL -->
                    <p class="form-section-title">Vista previa</p>
                    <div class="preview-box" id="preview_${seccion}">
                        <p class="preview-titulo">Título de ejemplo</p>
                        <p class="preview-texto">Este es un texto descriptivo de ejemplo para que veas cómo se verá en la página.</p>
                    </div>
                `;
                panelsWrap.appendChild(panel);
                first = false;
            }
        }

        // ---------- Controles de tamaño ----------

        function setTam(seccion, rol, valor) {
            const range = document.getElementById(`range_${rol}_${seccion}`);
            if (!range) return;
            valor = Math.max(10, Math.min(72, valor));
            range.value = valor;
            document.getElementById(`val_${rol}_${seccion}`).textContent = valor + ' px';
            refrescarPreview(seccion);
        }

        function setColor(seccion, rol, hex) {
            const input = document.getElementById(`col_${rol}_${seccion}`);
            if (!input) return;
            input.value = hex;
            const etiqueta = document.getElementById(`hex_${rol}_${seccion}`);
            if (etiqueta) etiqueta.textContent = hex;
            refrescarPreview(seccion);
        }

        function ajustarTam(seccion, rol, delta) {
            const range = document.getElementById(`range_${rol}_${seccion}`);
            if (!range) return;
            setTam(seccion, rol, parseInt(range.value, 10) + delta);
        }

        // ---------- Vista previa en tiempo real ----------

        function refrescarPreview(seccion) {
            const panel = document.getElementById('panel_' + seccion);
            const box = document.getElementById('preview_' + seccion);
            if (!panel || !box) return;

            const leer = rol => panel.querySelector(`[data-rol="${rol}"]`)?.value;

            const familia = leer('family') || 'Montserrat';
            const peso    = leer('weight') || '700';
            const tamT    = leer('size-titulo') || 40;
            const tamX    = leer('size-texto') || 18;

            box.style.backgroundColor = leer('color-fondo') || '#fbf9f8';

            const t = box.querySelector('.preview-titulo');
            t.style.fontFamily = `'${familia}', sans-serif`;
            t.style.fontWeight = peso;
            t.style.fontSize   = tamT + 'px';
            t.style.color      = leer('color-titulo') || '#1b1c1c';

            const x = box.querySelector('.preview-texto');
            x.style.fontFamily = `'${familia}', sans-serif`;
            x.style.fontSize   = tamX + 'px';
            x.style.color      = leer('color-texto') || '#5c403c';
        }

        // Un solo listener delegado cubre todos los paneles, incluso los que
        // se generan después de cargar la configuración.
        document.addEventListener('input', e => {
            if (!e.target.classList.contains('campo-estilo')) return;
            const panel = e.target.closest('.tab-panel');
            if (!panel) return;
            const seccion = panel.id.replace('panel_', '');

            if (e.target.dataset.rol === 'size-titulo') {
                document.getElementById(`val_titulo_${seccion}`).textContent = e.target.value + ' px';
            }
            if (e.target.dataset.rol === 'size-texto') {
                document.getElementById(`val_texto_${seccion}`).textContent = e.target.value + ' px';
            }
            const mapaHex = { 'color-titulo': 'titulo', 'color-texto': 'texto', 'color-fondo': 'fondo' };
            const rolHex = mapaHex[e.target.dataset.rol];
            if (rolHex) {
                const et = document.getElementById(`hex_${rolHex}_${seccion}`);
                if (et) et.textContent = e.target.value;
            }
            refrescarPreview(seccion);
        });
        document.addEventListener('change', e => {
            if (!e.target.classList.contains('campo-estilo')) return;
            const panel = e.target.closest('.tab-panel');
            if (panel) refrescarPreview(panel.id.replace('panel_', ''));
        });

        function switchTab(seccion) {
            document.querySelectorAll('.tab-btn').forEach(b => b.classList.toggle('active', b.dataset.seccion === seccion));
            document.querySelectorAll('.tab-panel').forEach(p => p.classList.toggle('active', p.id === 'panel_' + seccion));
        }

        // Convierte la respuesta a JSON o lanza un error legible si el servidor
        // devolvió otra cosa (HTML de error, die() de PHP, etc). Antes esto
        // fallaba en silencio dentro del .catch sin avisar al usuario.
        async function parseJsonOMostrarError(r) {
            const text = await r.text();
            try {
                return JSON.parse(text);
            } catch (e) {
                throw new Error('El servidor no devolvió una respuesta válida: ' + text.slice(0, 300));
            }
        }

        function cargarConfiguracion() {
            const formData = new FormData();
            formData.append('action', 'obtener_configuracion');
            formData.append('csrf_token', csrfToken());
            fetch('index_config', { method: 'POST', body: formData })
                .then(parseJsonOMostrarError)
                .then(data => {
                    if (data.success) {
                        buildTabsAndPanels(data.config);
                        Object.keys(SECCIONES).forEach(refrescarPreview);
                    } else alert(data.message);
                })
                .catch(err => { console.error(err); alert('No se pudo cargar la configuración: ' + err.message); });
        }

        function guardarTodaLaConfiguracion() {
            const form = document.getElementById('formIndexConfig');
            const formData = new FormData(form);
            formData.append('action', 'guardar_configuracion');
            fetch('index_config', { method: 'POST', body: formData })
                .then(parseJsonOMostrarError)
                .then(data => alert(data.message || (data.success ? 'Guardado.' : 'Ocurrió un error.')))
                .catch(err => { console.error(err); alert('Ocurrió un error al guardar la configuración: ' + err.message); });
        }

        document.addEventListener('DOMContentLoaded', cargarConfiguracion);
    </script>
</body>
</html>