<?php
declare(strict_types=1);

require_once __DIR__ . '/../core/configuracion.inc.php';

Helper::validar_admin();

$crud = new Crud();
$id_usuario = $_SESSION['id_usuario'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');

    $token_post = $_POST['csrf_token'] ?? '';
    $token_session = $_SESSION['csrf_token'] ?? '';
    if (empty($token_post) || $token_post !== $token_session) {
        echo json_encode(['success' => false, 'message' => 'Error de seguridad (CSRF). Por favor recarga la página e intenta de nuevo.']);
        exit;
    }

    $action = $_POST['action'];

    if ($action === 'obtener_canales') {
        $res = $crud->select("*")->from("canales_contacto")->order("orden ASC, id ASC")->execute();
        $canales = $crud->listar($res);
        echo json_encode(['success' => true, 'canales' => $canales]);
        exit;
    }

    if ($action === 'guardar_canal') {
        $id = (int)($_POST['id'] ?? 0);
        $permitidos = ['telefono', 'whatsapp', 'facebook', 'instagram', 'tiktok', 'x', 'youtube', 'email'];
        $tipo = strtolower(trim((string)($_POST['tipo'] ?? 'telefono')));
        if (!in_array($tipo, $permitidos, true)) {
            $tipo = 'telefono';
        }

        $iconos = [
            'telefono'  => 'fa-solid fa-phone',
            'whatsapp'  => 'fa-brands fa-whatsapp',
            'facebook'  => 'fa-brands fa-facebook-f',
            'instagram' => 'fa-brands fa-instagram',
            'tiktok'    => 'fa-brands fa-tiktok',
            'x'         => 'fa-brands fa-x-twitter',
            'youtube'   => 'fa-brands fa-youtube',
            'email'     => 'fa-solid fa-envelope',
        ];

        // Teléfono y WhatsApp guardan número; el resto guarda una URL (o correo).
        $esNumerico = in_array($tipo, ['telefono', 'whatsapp'], true);
        $numero   = $esNumerico ? preg_replace('/\D+/', '', (string)($_POST['numero'] ?? '')) : '';
        $url_link = !$esNumerico ? $crud->safe(trim((string)($_POST['url_link'] ?? ''))) : '';

        $etiqueta = $crud->safe(trim((string)($_POST['etiqueta'] ?? '')));
        $es_flotante = (int)($_POST['es_flotante'] ?? 1);
        $orden = (int)($_POST['orden'] ?? 0);

        // El número solo es obligatorio para WhatsApp; para Teléfono es opcional.
        if ($tipo === 'whatsapp' && $numero === '') {
            echo json_encode(['success' => false, 'message' => 'El número es obligatorio (solo dígitos, con lada de país).']);
            exit;
        }
        if (!$esNumerico && $url_link === '') {
            echo json_encode(['success' => false, 'message' => 'El enlace es obligatorio para esta red social.']);
            exit;
        }

        $etiqueta_sql = $etiqueta !== '' ? "'{$etiqueta}'" : "NULL";
        $url_sql      = $url_link !== '' ? "'{$url_link}'" : "NULL";
        $icono_sql    = "'" . $crud->safe($iconos[$tipo]) . "'";

        if ($id > 0) {
            $crud_upd = new Crud();
            $crud_upd->update("canales_contacto")
                ->set("tipo = '{$tipo}'", "numero = '{$numero}'", "url_link = {$url_sql}", "etiqueta = {$etiqueta_sql}", "icono = {$icono_sql}", "es_flotante = '{$es_flotante}'", "orden = '{$orden}'")
                ->where("id = '{$id}'")
                ->execute();
        } else {
            $crud_ins = new Crud();
            $crud_ins->insert("canales_contacto")
                ->columns("tipo", "numero", "url_link", "etiqueta", "icono", "es_flotante", "orden")
                ->values("'{$tipo}'", "'{$numero}'", $url_sql, $etiqueta_sql, $icono_sql, "'{$es_flotante}'", "'{$orden}'")
                ->execute();
        }

        echo json_encode(['success' => true, 'message' => 'Canal de contacto guardado correctamente.']);
        exit;
    }

    if ($action === 'eliminar_canal') {
        $id = (int)($_POST['id'] ?? 0);
        $crud_del = new Crud();
        $crud_del->delete()->from("canales_contacto")->where("id = '{$id}'")->execute();
        echo json_encode(['success' => true, 'message' => 'Canal eliminado correctamente.']);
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
    <title>Contacto y Botones Flotantes - Todo Viajes</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Outfit:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=block" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style_dashboard_paquete.css">
    <style>
        .select-field { width: 100%; padding: 12px; border: 1px solid var(--border-color); border-radius: 8px; font-family: inherit; font-size: 0.95rem; }
    </style>
</head>
<body>

    <?php $menu_activo = 'contacto_config'; include __DIR__ . '/_sidebar.php'; ?>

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
                    <h1 class="section-title">Contacto y Botones Flotantes</h1>
                    <p class="section-desc">Números de WhatsApp y teléfono que alimentan los botones flotantes en <strong>todas</strong> las páginas del sitio (index, contacto, paquetes, etc.). Para editar sucursales físicas, ve a <a href="agencias" style="color:#bb0114;">Agencias</a>.</p>
                </div>
                <button class="btn-add" onclick="openCanalModal()">+ Agregar Canal</button>
            </div>

            <div class="card">
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>Tipo</th>
                                <th>Número</th>
                                <th>Etiqueta</th>
                                <th>¿Flotante?</th>
                                <th>Orden</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="canalesTableBody">
                            <tr><td colspan="6" style="text-align:center;color:var(--text-muted);">Cargando canales...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <div class="modal" id="canalModal">
        <div class="modal-content" style="max-width: 480px;">
            <div class="modal-header">
                <h3 class="modal-title" id="canalModalTitle">Agregar Canal</h3>
                <button class="modal-close" onclick="closeCanalModal()">&times;</button>
            </div>
            <div class="modal-body">
                <form id="formCanal" onsubmit="event.preventDefault(); submitCanal();">
                    <input type="hidden" id="canal_id" name="id" value="0">
                    <div class="form-group">
                        <label for="canal_tipo">Tipo *</label>
                        <select id="canal_tipo" name="tipo" class="select-field" required onchange="alternarCampoCanal()">
                            <option value="whatsapp">WhatsApp</option>
                            <option value="telefono">Teléfono</option>
                            <option value="facebook">Facebook</option>
                            <option value="instagram">Instagram</option>
                            <option value="tiktok">TikTok</option>
                            <option value="x">X (Twitter)</option>
                            <option value="youtube">YouTube</option>
                            <option value="email">Correo</option>
                        </select>
                    </div>
                    <div class="form-group" id="grupoNumero">
                        <label for="canal_numero" id="lblCanalNumero">Número (con lada de país) *</label>
                        <input type="text" id="canal_numero" name="numero" placeholder="Ej: 523341140704">
                    </div>
                    <div class="form-group" id="grupoUrl" style="display:none;">
                        <label for="canal_url">Enlace *</label>
                        <input type="text" id="canal_url" name="url_link" placeholder="https://facebook.com/todoviajes">
                    </div>
                    <div class="form-group">
                        <label for="canal_etiqueta">Etiqueta</label>
                        <input type="text" id="canal_etiqueta" name="etiqueta" placeholder="Ej: Línea de ventas">
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="canal_flotante">¿Mostrar como botón flotante?</label>
                            <select id="canal_flotante" name="es_flotante" class="select-field">
                                <option value="1">Sí</option>
                                <option value="0">No</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="canal_orden">Orden</label>
                            <input type="number" id="canal_orden" name="orden" value="0" min="0">
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button class="btn-secondary" onclick="closeCanalModal()">Cancelar</button>
                <button class="btn-submit" type="submit" form="formCanal" style="margin:0;">Guardar Canal</button>
            </div>
        </div>
    </div>

    <script>
        const profileTrigger = document.getElementById('profileDropdownTrigger');
        const dropdownMenu = document.getElementById('profileDropdownMenu');
        profileTrigger.addEventListener('click', (e) => { e.stopPropagation(); dropdownMenu.classList.toggle('show'); });
        document.addEventListener('click', () => dropdownMenu.classList.remove('show'));

        function csrfToken() {
            return '<?php echo $csrf_token; ?>';
        }

        const NOMBRES_RED = {
            whatsapp: 'WhatsApp', telefono: 'Teléfono', facebook: 'Facebook',
            instagram: 'Instagram', tiktok: 'TikTok', x: 'X (Twitter)',
            youtube: 'YouTube', email: 'Correo'
        };

        // Teléfono y WhatsApp piden número; las demás redes piden un enlace.
        // Para WhatsApp el número es obligatorio; para Teléfono es opcional.
        function alternarCampoCanal() {
            const tipo = document.getElementById('canal_tipo').value;
            const esNum = (tipo === 'whatsapp' || tipo === 'telefono');
            document.getElementById('grupoNumero').style.display = esNum ? '' : 'none';
            document.getElementById('grupoUrl').style.display    = esNum ? 'none' : '';
            document.getElementById('canal_url').placeholder =
                tipo === 'email' ? 'correo@example.com' : 'https://...';

            const lblNumero = document.getElementById('lblCanalNumero');
            lblNumero.textContent = tipo === 'whatsapp'
                ? 'Número (con lada de país) *'
                : 'Número (con lada de país) - opcional';
        }

        function loadCanales() {
            const formData = new FormData();
            formData.append('action', 'obtener_canales');
            formData.append('csrf_token', csrfToken());
            fetch('contacto_config', { method: 'POST', body: formData })
                .then(r => r.json())
                .then(data => { if (data.success) renderCanales(data.canales); else console.error(data.message); })
                .catch(err => console.error(err));
        }

        function renderCanales(canales) {
            const tbody = document.getElementById('canalesTableBody');
            if (!tbody) return;
            if (canales.length === 0) {
                tbody.innerHTML = `<tr><td colspan="6" style="text-align:center;color:var(--text-muted);">No hay canales registrados.</td></tr>`;
                return;
            }
            let html = '';
            canales.forEach(c => {
                html += `
                    <tr>
                        <td>${NOMBRES_RED[c.tipo] || c.tipo}</td>
                        <td>${c.numero || c.url_link || ''}</td>
                        <td>${c.etiqueta || '<span class="text-muted">N/A</span>'}</td>
                        <td>${c.es_flotante == 1 ? '<span class="badge badge-so">Sí</span>' : 'No'}</td>
                        <td>${c.orden ?? 0}</td>
                        <td>
                            <div class="action-buttons">
                                <button class="btn-action-edit" onclick='editCanal(${JSON.stringify(c)})'>Editar</button>
                                <button class="btn-action-delete" onclick="deleteCanal(${c.id})">Eliminar</button>
                            </div>
                        </td>
                    </tr>
                `;
            });
            tbody.innerHTML = html;
        }

        const canalModal = document.getElementById('canalModal');
        function openCanalModal() {
            document.getElementById('formCanal').reset();
            document.getElementById('canal_id').value = '0';
            document.getElementById('canalModalTitle').innerText = 'Agregar Canal';
            alternarCampoCanal();
            canalModal.classList.add('show');
        }
        function closeCanalModal() { canalModal.classList.remove('show'); }

        function editCanal(c) {
            document.getElementById('canal_id').value = c.id;
            document.getElementById('canal_tipo').value = c.tipo;
            document.getElementById('canal_numero').value = c.numero || '';
            document.getElementById('canal_url').value = c.url_link || '';
            alternarCampoCanal();
            document.getElementById('canal_etiqueta').value = c.etiqueta || '';
            document.getElementById('canal_flotante').value = c.es_flotante;
            document.getElementById('canal_orden').value = c.orden || 0;
            document.getElementById('canalModalTitle').innerText = 'Editar Canal';
            canalModal.classList.add('show');
        }

        function submitCanal() {
            const form = document.getElementById('formCanal');
            const formData = new FormData(form);
            formData.append('action', 'guardar_canal');
            formData.append('csrf_token', csrfToken());
            fetch('contacto_config', { method: 'POST', body: formData })
                .then(r => r.json())
                .then(data => { if (data.success) { alert(data.message); closeCanalModal(); loadCanales(); } else alert(data.message); })
                .catch(err => { console.error(err); alert('Ocurrió un error al guardar el canal.'); });
        }

        function deleteCanal(id) {
            if (!confirm('¿Eliminar este canal de contacto?')) return;
            const formData = new FormData();
            formData.append('action', 'eliminar_canal');
            formData.append('csrf_token', csrfToken());
            formData.append('id', id);
            fetch('contacto_config', { method: 'POST', body: formData })
                .then(r => r.json())
                .then(data => { if (data.success) { alert(data.message); loadCanales(); } else alert(data.message); })
                .catch(err => console.error(err));
        }

        document.addEventListener('DOMContentLoaded', loadCanales);
    </script>
</body>
</html>