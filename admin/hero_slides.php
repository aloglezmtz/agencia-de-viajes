<?php
declare(strict_types=1);

require_once __DIR__ . '/../core/configuracion.inc.php';

Helper::validar_admin();

$crud = new Crud();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');

    $token_post = $_POST['csrf_token'] ?? '';
    $token_session = $_SESSION['csrf_token'] ?? '';
    if (empty($token_post) || $token_post !== $token_session) {
        echo json_encode(['success' => false, 'message' => 'Error de seguridad (CSRF). Recarga la página e intenta de nuevo.']);
        exit;
    }

    $action = $_POST['action'];

    if ($action === 'obtener_slides') {
        $res = $crud->select("*")->from("hero_slides")->order("orden ASC, id ASC")->execute();
        echo json_encode(['success' => true, 'slides' => $crud->listar($res)]);
        exit;
    }

    if ($action === 'obtener_velocidad') {
        $res = $crud->select("contenido")->from("index_config")->where("seccion = 'hero_carrusel'")->execute();
        $data = $crud->listar($res);
        $velocidad = !empty($data) && !empty($data[0]['contenido']) ? (int)$data[0]['contenido'] : 4000;
        echo json_encode(['success' => true, 'velocidad' => $velocidad]);
        exit;
    }

    if ($action === 'guardar_velocidad') {
        $velocidad = (int)($_POST['velocidad'] ?? 4000);
        if ($velocidad < 1500) $velocidad = 1500;
        if ($velocidad > 15000) $velocidad = 15000;

        $res = $crud->select("id_config")->from("index_config")->where("seccion = 'hero_carrusel'")->execute();
        if (!empty($crud->listar($res))) {
            (new Crud())->update("index_config")->set("contenido = '{$velocidad}'")->where("seccion = 'hero_carrusel'")->execute();
        } else {
            (new Crud())->insert("index_config")->columns("seccion", "titulo", "contenido")
                ->values("'hero_carrusel'", "'Carrusel Hero'", "'{$velocidad}'")->execute();
        }
        echo json_encode(['success' => true, 'message' => 'Velocidad del carrusel guardada.']);
        exit;
    }

    if ($action === 'guardar_slide') {
        $id        = (int)($_POST['id'] ?? 0);
        $titulo    = $crud->safe(trim((string)($_POST['titulo'] ?? '')));
        $subtitulo = $crud->safe(trim((string)($_POST['subtitulo'] ?? '')));
        $enlace    = $crud->safe(trim((string)($_POST['enlace'] ?? '')));
        $activo    = (int)($_POST['activo'] ?? 1);
        $orden     = (int)($_POST['orden'] ?? 0);

        $titulo_sql    = $titulo    !== '' ? "'{$titulo}'"    : "NULL";
        $subtitulo_sql = $subtitulo !== '' ? "'{$subtitulo}'" : "NULL";
        $enlace_sql    = $enlace    !== '' ? "'{$enlace}'"    : "NULL";

        // --- Imagen ---
        $imagen_url = null;
        if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] === UPLOAD_ERR_OK) {
            $extension = strtolower(pathinfo($_FILES['imagen']['name'], PATHINFO_EXTENSION));
            if (!in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                echo json_encode(['success' => false, 'message' => 'Formato no permitido. Usa JPG, PNG o WEBP.']);
                exit;
            }
            $new_filename = md5(uniqid((string)rand(), true)) . '.' . $extension;
            $upload_dir = __DIR__ . '/../assets/upload/hero/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0775, true);
            }
            if (move_uploaded_file($_FILES['imagen']['tmp_name'], $upload_dir . $new_filename)) {
                $imagen_url = 'assets/upload/hero/' . $new_filename;

                if ($id > 0) {
                    $res_old = $crud->select("imagen_url")->from("hero_slides")->where("id = '{$id}'")->execute();
                    $old = $crud->listar($res_old);
                    if (!empty($old) && !empty($old[0]['imagen_url'])) {
                        $old_path = __DIR__ . '/../' . $old[0]['imagen_url'];
                        if (file_exists($old_path)) @unlink($old_path);
                    }
                }
            }
        }

        if ($id > 0) {
            $sets = [
                "titulo = {$titulo_sql}", "subtitulo = {$subtitulo_sql}", "enlace = {$enlace_sql}",
                "activo = '{$activo}'", "orden = '{$orden}'",
            ];
            if ($imagen_url !== null) {
                $sets[] = "imagen_url = '{$imagen_url}'";
            }
            (new Crud())->update("hero_slides")->set(...$sets)->where("id = '{$id}'")->execute();
        } else {
            if ($imagen_url === null) {
                echo json_encode(['success' => false, 'message' => 'Debes subir una imagen para el nuevo slide.']);
                exit;
            }
            (new Crud())->insert("hero_slides")
                ->columns("imagen_url", "titulo", "subtitulo", "enlace", "activo", "orden")
                ->values("'{$imagen_url}'", $titulo_sql, $subtitulo_sql, $enlace_sql, "'{$activo}'", "'{$orden}'")
                ->execute();
        }

        echo json_encode(['success' => true, 'message' => 'Slide guardado correctamente.']);
        exit;
    }

    if ($action === 'eliminar_slide') {
        $id = (int)($_POST['id'] ?? 0);
        $res = $crud->select("imagen_url")->from("hero_slides")->where("id = '{$id}'")->execute();
        $data = $crud->listar($res);
        if (!empty($data) && !empty($data[0]['imagen_url'])) {
            $ruta = __DIR__ . '/../' . $data[0]['imagen_url'];
            if (file_exists($ruta)) @unlink($ruta);
        }
        (new Crud())->delete()->from("hero_slides")->where("id = '{$id}'")->execute();
        echo json_encode(['success' => true, 'message' => 'Slide eliminado.']);
        exit;
    }

    if ($action === 'reordenar') {
        $ids = $_POST['ids'] ?? [];
        foreach ($ids as $pos => $id) {
            $id = (int)$id;
            $pos = (int)$pos;
            (new Crud())->update("hero_slides")->set("orden = '{$pos}'")->where("id = '{$id}'")->execute();
        }
        echo json_encode(['success' => true, 'message' => 'Orden actualizado.']);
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
    <title>Carrusel Hero - Todo Viajes</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Outfit:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=block" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style_dashboard_paquete.css">
    <style>
        .slide-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(230px, 1fr)); gap: 18px; }
        .slide-item { border: 1px solid var(--border-color); border-radius: 14px; overflow: hidden; background: #fff; cursor: grab; }
        .slide-item.dragging { opacity: .45; }
        .slide-thumb { width: 100%; height: 130px; object-fit: cover; display: block; background: #eee; }
        .slide-body { padding: 12px 14px; }
        .slide-actions { display: flex; gap: 8px; margin-top: 10px; }
        .select-field { width: 100%; padding: 12px; border: 1px solid var(--border-color); border-radius: 8px; font-family: inherit; font-size: .95rem; }
        .drag-hint { font-size: .78rem; color: var(--text-muted, #888); margin-bottom: 14px; }
        .vel-row { display: flex; align-items: center; gap: 14px; flex-wrap: wrap; }
        .vel-row input[type=range] { flex: 1; min-width: 200px; accent-color: #bb0114; }
    </style>
</head>
<body>

    <?php $menu_activo = 'hero_slides'; include __DIR__ . '/_sidebar.php'; ?>

    <div class="wrapper">
        <header>
            <div class="profile-container" id="profileDropdownTrigger">
                <div class="user-trigger">
                    <div class="avatar-initials"><?php $n = $_SESSION['nombre'] ?? 'A'; echo strtoupper(substr($n, 0, 2)); ?></div>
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
                    <h1 class="section-title">Carrusel Hero</h1>
                    <p class="section-desc">Imágenes de fondo que se muestran detrás del buscador en la página principal.</p>
                </div>
                <button class="btn-add" onclick="openSlideModal()">+ Agregar Imagen</button>
            </div>

            <div class="card" style="padding: 22px; margin-bottom: 24px;">
                <label style="font-weight:600;display:block;margin-bottom:10px;">Velocidad del carrusel</label>
                <div class="vel-row">
                    <input type="range" id="velocidadRange" min="1500" max="15000" step="500" value="4000"
                           oninput="document.getElementById('velocidadVal').textContent = (this.value/1000).toFixed(1) + ' s';">
                    <strong id="velocidadVal" style="min-width:60px;">4.0 s</strong>
                    <button class="btn-submit" style="margin:0;" onclick="guardarVelocidad()">Guardar velocidad</button>
                </div>
            </div>

            <div class="card" style="padding: 22px;">
                <p class="drag-hint">Arrastra las imágenes para cambiar el orden en que aparecen.</p>
                <div class="slide-grid" id="slidesGrid">
                    <p style="color:var(--text-muted);">Cargando imágenes...</p>
                </div>
            </div>
        </main>
    </div>

    <div class="modal" id="slideModal">
        <div class="modal-content" style="max-width: 520px;">
            <div class="modal-header">
                <h3 class="modal-title" id="slideModalTitle">Agregar Imagen</h3>
                <button class="modal-close" onclick="closeSlideModal()">&times;</button>
            </div>
            <div class="modal-body">
                <form id="formSlide" onsubmit="event.preventDefault(); submitSlide();" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                    <input type="hidden" id="slide_id" name="id" value="0">

                    <div class="form-group">
                        <label for="slide_imagen">Imagen (JPG, PNG o WEBP) *</label>
                        <input type="file" id="slide_imagen" name="imagen" accept="image/jpeg,image/png,image/webp">
                        <p style="font-size:.8rem;color:var(--text-muted,#888);margin-top:4px;">Recomendado: 1920×1080 px o mayor. Al editar, déjalo vacío para conservar la imagen actual.</p>
                    </div>
                    <div class="form-group">
                        <label for="slide_titulo">Título (opcional)</label>
                        <input type="text" id="slide_titulo" name="titulo">
                    </div>
                    <div class="form-group">
                        <label for="slide_subtitulo">Subtítulo (opcional)</label>
                        <input type="text" id="slide_subtitulo" name="subtitulo">
                    </div>
                    <div class="form-group">
                        <label for="slide_enlace">Enlace al hacer clic (opcional)</label>
                        <input type="text" id="slide_enlace" name="enlace" placeholder="https://...">
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="slide_activo">Estado</label>
                            <select id="slide_activo" name="activo" class="select-field">
                                <option value="1">Visible</option>
                                <option value="0">Oculto</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="slide_orden">Orden</label>
                            <input type="number" id="slide_orden" name="orden" value="0" min="0">
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button class="btn-secondary" onclick="closeSlideModal()">Cancelar</button>
                <button class="btn-submit" type="submit" form="formSlide" style="margin:0;">Guardar</button>
            </div>
        </div>
    </div>

    <script>
        const profileTrigger = document.getElementById('profileDropdownTrigger');
        const dropdownMenu = document.getElementById('profileDropdownMenu');
        profileTrigger.addEventListener('click', e => { e.stopPropagation(); dropdownMenu.classList.toggle('show'); });
        document.addEventListener('click', () => dropdownMenu.classList.remove('show'));

        const CSRF = '<?php echo $csrf_token; ?>';
        let slidesCache = [];

        function post(action, extra = {}) {
            const fd = new FormData();
            fd.append('action', action);
            fd.append('csrf_token', CSRF);
            for (const k in extra) {
                if (Array.isArray(extra[k])) extra[k].forEach(v => fd.append(k + '[]', v));
                else fd.append(k, extra[k]);
            }
            return fetch('hero_slides', { method: 'POST', body: fd }).then(r => r.json());
        }

        function loadSlides() {
            post('obtener_slides').then(d => { if (d.success) { slidesCache = d.slides; render(d.slides); } });
        }

        function loadVelocidad() {
            post('obtener_velocidad').then(d => {
                if (d.success) {
                    document.getElementById('velocidadRange').value = d.velocidad;
                    document.getElementById('velocidadVal').textContent = (d.velocidad / 1000).toFixed(1) + ' s';
                }
            });
        }

        function guardarVelocidad() {
            post('guardar_velocidad', { velocidad: document.getElementById('velocidadRange').value })
                .then(d => alert(d.message));
        }

        function render(slides) {
            const grid = document.getElementById('slidesGrid');
            if (!slides.length) {
                grid.innerHTML = '<p style="color:var(--text-muted);">Aún no hay imágenes. Agrega la primera con el botón de arriba.</p>';
                return;
            }
            grid.innerHTML = slides.map(s => `
                <div class="slide-item" draggable="true" data-id="${s.id}">
                    <img src="../${s.imagen_url}" class="slide-thumb" alt="">
                    <div class="slide-body">
                        <strong style="font-size:.9rem;">${s.titulo || '<span style="color:#999;">Sin título</span>'}</strong>
                        <div style="margin-top:6px;">
                            ${s.activo == 1 ? '<span class="badge badge-so">Visible</span>' : '<span class="badge" style="color:#6b7280;background:rgba(107,114,128,.08);">Oculto</span>'}
                        </div>
                        <div class="slide-actions">
                            <button class="btn-action-edit" onclick='editSlide(${s.id})'>Editar</button>
                            <button class="btn-action-delete" onclick="deleteSlide(${s.id})">Eliminar</button>
                        </div>
                    </div>
                </div>
            `).join('');
            enableDrag();
        }

        // --- Reordenamiento por arrastre ---
        function enableDrag() {
            const grid = document.getElementById('slidesGrid');
            let dragged = null;

            grid.querySelectorAll('.slide-item').forEach(item => {
                item.addEventListener('dragstart', () => { dragged = item; item.classList.add('dragging'); });
                item.addEventListener('dragend', () => {
                    item.classList.remove('dragging');
                    const ids = [...grid.querySelectorAll('.slide-item')].map(el => el.dataset.id);
                    post('reordenar', { ids }).then(() => loadSlides());
                });
                item.addEventListener('dragover', e => {
                    e.preventDefault();
                    if (!dragged || dragged === item) return;
                    const rect = item.getBoundingClientRect();
                    const after = (e.clientX - rect.left) > rect.width / 2;
                    grid.insertBefore(dragged, after ? item.nextSibling : item);
                });
            });
        }

        const slideModal = document.getElementById('slideModal');
        function openSlideModal() {
            document.getElementById('formSlide').reset();
            document.getElementById('slide_id').value = '0';
            document.getElementById('slideModalTitle').innerText = 'Agregar Imagen';
            slideModal.classList.add('show');
        }
        function closeSlideModal() { slideModal.classList.remove('show'); }

        function editSlide(id) {
            const s = slidesCache.find(x => x.id == id);
            if (!s) return;
            document.getElementById('slide_id').value = s.id;
            document.getElementById('slide_titulo').value = s.titulo || '';
            document.getElementById('slide_subtitulo').value = s.subtitulo || '';
            document.getElementById('slide_enlace').value = s.enlace || '';
            document.getElementById('slide_activo').value = s.activo;
            document.getElementById('slide_orden').value = s.orden || 0;
            document.getElementById('slideModalTitle').innerText = 'Editar Imagen';
            slideModal.classList.add('show');
        }

        function submitSlide() {
            const fd = new FormData(document.getElementById('formSlide'));
            fd.append('action', 'guardar_slide');
            fetch('hero_slides', { method: 'POST', body: fd })
                .then(r => r.json())
                .then(d => { alert(d.message); if (d.success) { closeSlideModal(); loadSlides(); } });
        }

        function deleteSlide(id) {
            if (!confirm('¿Eliminar esta imagen del carrusel?')) return;
            post('eliminar_slide', { id }).then(d => { alert(d.message); loadSlides(); });
        }

        document.addEventListener('DOMContentLoaded', () => { loadSlides(); loadVelocidad(); });
    </script>
</body>
</html>
