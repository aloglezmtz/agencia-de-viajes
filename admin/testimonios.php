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

    if ($action === 'obtener_testimonios') {
        $res = $crud->select("*")->from("testimonios")->order("orden ASC, id DESC")->execute();
        $lista = $crud->listar($res);
        echo json_encode(['success' => true, 'testimonios' => $lista]);
        exit;
    }

    if ($action === 'obtener_testimonio') {
        $id = (int)($_POST['id'] ?? 0);
        $res = $crud->select("*")->from("testimonios")->where("id = '{$id}'")->execute();
        $data = $crud->listar($res);

        if (empty($data)) {
            echo json_encode(['success' => false, 'message' => 'El testimonio no existe.']);
            exit;
        }
        echo json_encode(['success' => true, 'testimonio' => $data[0]]);
        exit;
    }

    if ($action === 'guardar_testimonio') {
        $id = (int)($_POST['id'] ?? 0);

        $nombre       = $crud->safe(trim($_POST['nombre'] ?? ''));
        $cargo_ciudad = $crud->safe(trim($_POST['cargo_ciudad'] ?? ''));
        $comentario   = $crud->safe(trim($_POST['comentario'] ?? ''));
        $estrellas    = (int)($_POST['estrellas'] ?? 5);
        $activo       = (int)($_POST['activo'] ?? 1);
        $orden        = (int)($_POST['orden'] ?? 0);

        if (empty($nombre)) {
            echo json_encode(['success' => false, 'message' => 'El nombre es obligatorio.']);
            exit;
        }
        if (empty($comentario)) {
            echo json_encode(['success' => false, 'message' => 'El comentario es obligatorio.']);
            exit;
        }
        if ($estrellas < 1 || $estrellas > 5) {
            $estrellas = 5;
        }

        $cargo_ciudad_sql = $cargo_ciudad !== '' ? "'{$cargo_ciudad}'" : "NULL";

        // --- Manejo de la imagen (mismo patrón que admin/banners.php) ---
        $imagen_url = null;
        if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] === UPLOAD_ERR_OK) {
            $tmp_name = $_FILES['imagen']['tmp_name'];
            $original_name = $_FILES['imagen']['name'];
            $extension = strtolower(pathinfo($original_name, PATHINFO_EXTENSION));

            $extensiones_validas = ['jpg', 'jpeg', 'png', 'webp'];
            if (!in_array($extension, $extensiones_validas, true)) {
                echo json_encode(['success' => false, 'message' => 'Formato de imagen no permitido. Usa JPG, PNG o WEBP.']);
                exit;
            }

            $new_filename = md5(uniqid((string)rand(), true)) . '.' . $extension;
            $upload_dir = __DIR__ . '/../assets/upload/testimonios/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0775, true);
            }
            $dest_path = $upload_dir . $new_filename;

            if (move_uploaded_file($tmp_name, $dest_path)) {
                $imagen_url = 'assets/upload/testimonios/' . $new_filename;

                if ($id > 0) {
                    $res_old = $crud->select("imagen_path")->from("testimonios")->where("id = '{$id}'")->execute();
                    $old_data = $crud->listar($res_old);
                    if (!empty($old_data) && !empty($old_data[0]['imagen_path'])) {
                        $old_path = __DIR__ . '/../' . $old_data[0]['imagen_path'];
                        if (file_exists($old_path)) {
                            @unlink($old_path);
                        }
                    }
                }
            }
        }

        if ($id > 0) {
            $crud_act = new Crud();
            $set_clauses = [
                "nombre = '{$nombre}'",
                "cargo_ciudad = {$cargo_ciudad_sql}",
                "comentario = '{$comentario}'",
                "estrellas = '{$estrellas}'",
                "activo = '{$activo}'",
                "orden = '{$orden}'",
            ];
            if ($imagen_url !== null) {
                $set_clauses[] = "imagen_path = '{$imagen_url}'";
            }
            $crud_act->update("testimonios")
                     ->set(...$set_clauses)
                     ->where("id = '{$id}'")
                     ->execute();
        } else {
            $crud_ins = new Crud();
            $crud_ins->insert("testimonios")
                     ->columns("nombre", "cargo_ciudad", "comentario", "estrellas", "imagen_path", "activo", "orden")
                     ->values(
                         "'{$nombre}'", $cargo_ciudad_sql, "'{$comentario}'", "'{$estrellas}'",
                         $imagen_url !== null ? "'{$imagen_url}'" : "NULL",
                         "'{$activo}'", "'{$orden}'"
                     )
                     ->execute();
        }

        echo json_encode(['success' => true, 'message' => 'Testimonio guardado correctamente.']);
        exit;
    }

    if ($action === 'eliminar_testimonio') {
        $id = (int)($_POST['id'] ?? 0);

        $res_img = $crud->select("imagen_path")->from("testimonios")->where("id = '{$id}'")->execute();
        $data_img = $crud->listar($res_img);
        if (!empty($data_img) && !empty($data_img[0]['imagen_path'])) {
            $ruta = __DIR__ . '/../' . $data_img[0]['imagen_path'];
            if (file_exists($ruta)) {
                @unlink($ruta);
            }
        }

        $crud_del = new Crud();
        $crud_del->delete()->from("testimonios")->where("id = '{$id}'")->execute();

        echo json_encode(['success' => true, 'message' => 'Testimonio eliminado correctamente.']);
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
    <title>Administración de Testimonios - Todo Viajes</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Outfit:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=block" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style_dashboard_paquete.css">
    <style>
        .form-section-title { font-size: 0.8rem; text-transform: uppercase; letter-spacing: .05em; color: var(--text-muted, #888); margin: 18px 0 8px; font-weight: 700; }
        .form-section-title:first-child { margin-top: 0; }
        .select-field { width: 100%; padding: 12px; border: 1px solid var(--border-color); border-radius: 8px; font-family: inherit; font-size: 0.95rem; }
        .stars-preview { color: #f5b301; font-size: 1.1rem; }
        .avatar-thumb { width: 44px; height: 44px; border-radius: 50%; object-fit: cover; background: #eee; }
    </style>
</head>
<body>

    <?php $menu_activo = 'testimonios'; include __DIR__ . '/_sidebar.php'; ?>

    <div class="wrapper">
        <header>
            <div class="profile-container" id="profileDropdownTrigger">
                <div class="user-trigger">
                    <div class="avatar-initials">
                        <?php $nombres = $_SESSION['nombre'] ?? 'A'; echo strtoupper(substr($nombres, 0, 2)); ?>
                    </div>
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
                    <h1 class="section-title">Testimonios</h1>
                    <p class="section-desc">Administra las reseñas que se muestran en la página principal, en lugar de la sección "Propósito".</p>
                </div>
                <button class="btn-add" onclick="openTestimonioModal()">+ Agregar Testimonio</button>
            </div>

            <div class="card">
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>Foto</th>
                                <th>Nombre</th>
                                <th>Ciudad / Cargo</th>
                                <th>Estrellas</th>
                                <th>Orden</th>
                                <th>Estado</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="testimoniosTableBody">
                            <tr><td colspan="7" style="text-align:center;color:var(--text-muted);">Cargando testimonios...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <!-- MODAL -->
    <div class="modal" id="testimonioModal">
        <div class="modal-content" style="max-width: 560px;">
            <div class="modal-header">
                <h3 class="modal-title" id="testimonioModalTitle">Agregar Testimonio</h3>
                <button class="modal-close" onclick="closeTestimonioModal()">&times;</button>
            </div>
            <div class="modal-body">
                <form id="formTestimonio" onsubmit="event.preventDefault(); submitTestimonio();" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                    <input type="hidden" id="testimonio_id" name="id" value="0">

                    <p class="form-section-title">Datos del cliente</p>
                    <div class="form-group">
                        <label for="testimonio_nombre">Nombre *</label>
                        <input type="text" id="testimonio_nombre" name="nombre" required placeholder="Ej: Laura Martínez">
                    </div>
                    <div class="form-group">
                        <label for="testimonio_cargo">Ciudad / Cargo</label>
                        <input type="text" id="testimonio_cargo" name="cargo_ciudad" placeholder="Ej: Guadalajara, Jal.">
                    </div>

                    <p class="form-section-title">Testimonio</p>
                    <div class="form-group">
                        <label for="testimonio_comentario">Comentario *</label>
                        <textarea id="testimonio_comentario" name="comentario" required rows="4" style="width:100%;padding:12px;border:1px solid var(--border-color);border-radius:8px;font-family:inherit;"></textarea>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="testimonio_estrellas">Valoración (estrellas) *</label>
                            <select id="testimonio_estrellas" name="estrellas" class="select-field" required>
                                <option value="5">5 estrellas</option>
                                <option value="4">4 estrellas</option>
                                <option value="3">3 estrellas</option>
                                <option value="2">2 estrellas</option>
                                <option value="1">1 estrella</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="testimonio_orden">Orden</label>
                            <input type="number" id="testimonio_orden" name="orden" value="0" min="0">
                        </div>
                    </div>

                    <p class="form-section-title">Foto / Avatar</p>
                    <div class="form-group">
                        <label for="testimonio_imagen">Imagen (JPG, PNG o WEBP)</label>
                        <input type="file" id="testimonio_imagen" name="imagen" accept="image/jpeg,image/png,image/webp">
                        <p style="font-size:.8rem;color:var(--text-muted,#888);margin-top:4px;">Opcional. Si no subes una, se mostrará un avatar con las iniciales.</p>
                    </div>

                    <p class="form-section-title">Visibilidad</p>
                    <div class="form-group">
                        <label for="testimonio_activo">Estado</label>
                        <select id="testimonio_activo" name="activo" class="select-field">
                            <option value="1">Visible</option>
                            <option value="0">Oculto</option>
                        </select>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button class="btn-secondary" onclick="closeTestimonioModal()">Cancelar</button>
                <button class="btn-submit" type="submit" form="formTestimonio" style="margin:0;">Guardar Testimonio</button>
            </div>
        </div>
    </div>

    <script>
        const profileTrigger = document.getElementById('profileDropdownTrigger');
        const dropdownMenu = document.getElementById('profileDropdownMenu');
        profileTrigger.addEventListener('click', (e) => { e.stopPropagation(); dropdownMenu.classList.toggle('show'); });
        document.addEventListener('click', () => dropdownMenu.classList.remove('show'));

        function csrfToken() { return document.querySelector('input[name="csrf_token"]').value; }

        function loadTestimonios() {
            const formData = new FormData();
            formData.append('action', 'obtener_testimonios');
            formData.append('csrf_token', csrfToken());

            fetch('testimonios', { method: 'POST', body: formData })
                .then(r => r.json())
                .then(data => { if (data.success) renderTable(data.testimonios); else console.error(data.message); })
                .catch(err => console.error(err));
        }

        function renderTable(lista) {
            const tbody = document.getElementById('testimoniosTableBody');
            if (!tbody) return;

            if (lista.length === 0) {
                tbody.innerHTML = `<tr><td colspan="7" style="text-align:center;color:var(--text-muted);">No hay testimonios registrados.</td></tr>`;
                return;
            }

            let html = '';
            lista.forEach(t => {
                const estrellas = '★'.repeat(t.estrellas) + '☆'.repeat(5 - t.estrellas);
                const foto = t.imagen_path
                    ? `<img src="../${t.imagen_path}" class="avatar-thumb">`
                    : `<div class="avatar-thumb" style="display:flex;align-items:center;justify-content:center;font-weight:700;color:#bb0114;background:#fde8e8;">${(t.nombre || '?').charAt(0).toUpperCase()}</div>`;
                const estadoText = t.activo == 1
                    ? '<span class="badge badge-so">Visible</span>'
                    : '<span class="badge" style="color:#6b7280;background:rgba(107,114,128,.08);">Oculto</span>';

                html += `
                    <tr>
                        <td>${foto}</td>
                        <td><strong>${t.nombre}</strong></td>
                        <td>${t.cargo_ciudad || '<span class="text-muted">N/A</span>'}</td>
                        <td class="stars-preview">${estrellas}</td>
                        <td>${t.orden ?? 0}</td>
                        <td>${estadoText}</td>
                        <td>
                            <div class="action-buttons">
                                <button class="btn-action-edit" onclick="editTestimonio(${t.id})">Editar</button>
                                <button class="btn-action-delete" onclick="deleteTestimonio(${t.id})">Eliminar</button>
                            </div>
                        </td>
                    </tr>
                `;
            });
            tbody.innerHTML = html;
        }

        const testimonioModal = document.getElementById('testimonioModal');

        function openTestimonioModal() {
            document.getElementById('formTestimonio').reset();
            document.getElementById('testimonio_id').value = '0';
            document.getElementById('testimonio_activo').value = '1';
            document.getElementById('testimonioModalTitle').innerText = 'Agregar Testimonio';
            testimonioModal.classList.add('show');
        }
        function closeTestimonioModal() { testimonioModal.classList.remove('show'); }

        function editTestimonio(id) {
            const formData = new FormData();
            formData.append('action', 'obtener_testimonio');
            formData.append('csrf_token', csrfToken());
            formData.append('id', id);

            fetch('testimonios', { method: 'POST', body: formData })
                .then(r => r.json())
                .then(data => {
                    if (data.success) {
                        const t = data.testimonio;
                        document.getElementById('testimonio_id').value = t.id;
                        document.getElementById('testimonio_nombre').value = t.nombre || '';
                        document.getElementById('testimonio_cargo').value = t.cargo_ciudad || '';
                        document.getElementById('testimonio_comentario').value = t.comentario || '';
                        document.getElementById('testimonio_estrellas').value = t.estrellas || 5;
                        document.getElementById('testimonio_orden').value = t.orden || 0;
                        document.getElementById('testimonio_activo').value = t.activo ?? '1';
                        document.getElementById('testimonioModalTitle').innerText = 'Editar Testimonio';
                        testimonioModal.classList.add('show');
                    } else alert(data.message);
                })
                .catch(err => console.error(err));
        }

        function submitTestimonio() {
            const form = document.getElementById('formTestimonio');
            const formData = new FormData(form);
            formData.append('action', 'guardar_testimonio');

            fetch('testimonios', { method: 'POST', body: formData })
                .then(r => r.json())
                .then(data => {
                    if (data.success) { alert(data.message); closeTestimonioModal(); loadTestimonios(); }
                    else alert(data.message);
                })
                .catch(err => { console.error(err); alert('Ocurrió un error al guardar el testimonio.'); });
        }

        function deleteTestimonio(id) {
            if (!confirm('¿Estás seguro de eliminar este testimonio?')) return;
            const formData = new FormData();
            formData.append('action', 'eliminar_testimonio');
            formData.append('csrf_token', csrfToken());
            formData.append('id', id);

            fetch('testimonios', { method: 'POST', body: formData })
                .then(r => r.json())
                .then(data => { if (data.success) { alert(data.message); loadTestimonios(); } else alert(data.message); })
                .catch(err => console.error(err));
        }

        document.addEventListener('DOMContentLoaded', loadTestimonios);
    </script>
</body>
</html>