<?php

declare(strict_types=1);

require_once __DIR__ . '/../core/configuracion.inc.php';
require_once __DIR__ . '/../core/RevistaRepo.php';

Helper::validar_admin();

$crud = new Crud();
$id_usuario = $_SESSION['id_usuario'];

const BLOG_ESTATUS_VALIDOS = ['publicado', 'borrador'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');

    $token_post = $_POST['csrf_token'] ?? '';
    $token_session = $_SESSION['csrf_token'] ?? '';
    if (empty($token_post) || $token_post !== $token_session) {
        echo json_encode(['success' => false, 'message' => 'Error de seguridad (CSRF). Por favor recarga la página e intenta de nuevo.']);
        exit;
    }

    $action = $_POST['action'];

    // ---------------------------------------------------------------
    // CONFIGURACIÓN DEL BLOG (visibilidad de la Revista Digital)
    // ---------------------------------------------------------------

    if ($action === 'obtener_config_blog') {
        $res = $crud->select("titulo")->from("index_config")->where("seccion = 'blog_revista'")->execute();
        $fila = $crud->fetch($res);
        // Si nunca se ha guardado nada, por defecto la revista SÍ se muestra
        // (mismo comportamiento que tenía el blog antes de este interruptor).
        $visible = $fila ? ($fila['titulo'] === '1') : true;
        echo json_encode(['success' => true, 'revista_visible' => $visible]);
        exit;
    }

    if ($action === 'guardar_config_blog') {
        $visible = ((int)($_POST['revista_visible'] ?? 1)) === 1 ? '1' : '0';

        $res = $crud->select("id_config")->from("index_config")->where("seccion = 'blog_revista'")->execute();
        if ($crud->fetch($res)) {
            (new Crud())->update("index_config")->set("titulo = '{$visible}'")->where("seccion = 'blog_revista'")->execute();
        } else {
            (new Crud())->insert("index_config")
                ->columns("seccion", "titulo")
                ->values("'blog_revista'", "'{$visible}'")
                ->execute();
        }

        echo json_encode(['success' => true, 'message' => 'Preferencia guardada correctamente.']);
        exit;
    }

    if ($action === 'listar_categorias') {
        $res = $crud->select("*")->from("blog_categorias")->order("nombre ASC")->execute();
        echo json_encode(['success' => true, 'categorias' => $crud->listar($res)]);
        exit;
    }

    if ($action === 'guardar_categoria') {
        $id_categoria = (int)($_POST['id_categoria'] ?? 0);
        $nombre = $crud->safe(trim($_POST['nombre'] ?? ''));
        $estado = (int)($_POST['estado'] ?? 1);

        if ($nombre === '') {
            echo json_encode(['success' => false, 'message' => 'El nombre de la categoría es obligatorio.']);
            exit;
        }

        $slug = (new RevistaRepo())->generarSlug($nombre, 'blog_categorias', 'slug', $id_categoria > 0 ? $id_categoria : null, 'id_categoria');

        if ($id_categoria > 0) {
            (new Crud())->update("blog_categorias")
                ->set("nombre = '{$nombre}'", "slug = '{$slug}'", "estado = '{$estado}'")
                ->where("id_categoria = '{$id_categoria}'")
                ->execute();
        } else {
            (new Crud())->insert("blog_categorias")
                ->columns("nombre", "slug", "estado")
                ->values("'{$nombre}'", "'{$slug}'", "'{$estado}'")
                ->execute();
        }

        echo json_encode(['success' => true, 'message' => 'Categoría guardada correctamente.']);
        exit;
    }

    if ($action === 'eliminar_categoria') {
        $id_categoria = (int)($_POST['id_categoria'] ?? 0);
        // ON DELETE SET NULL en blog_posts.id_categoria: los artículos no se borran, quedan sin categoría.
        (new Crud())->delete()->from("blog_categorias")->where("id_categoria = '{$id_categoria}'")->execute();
        echo json_encode(['success' => true, 'message' => 'Categoría eliminada. Los artículos que la usaban quedaron sin categoría.']);
        exit;
    }

    // ---------------------------------------------------------------
    // ARTÍCULOS
    // ---------------------------------------------------------------

    if ($action === 'obtener_posts') {
        $res = $crud
            ->select("blog_posts.*, blog_categorias.nombre AS nombre_categoria")
            ->from("blog_posts")
            ->leftjoin("blog_categorias", "blog_categorias.id_categoria", "blog_posts.id_categoria")
            ->order("blog_posts.fecha_publicacion DESC, blog_posts.id_post DESC")
            ->execute();
        echo json_encode(['success' => true, 'posts' => $crud->listar($res)]);
        exit;
    }

    if ($action === 'obtener_post') {
        $id_post = (int)($_POST['id_post'] ?? 0);
        $res = $crud->select("*")->from("blog_posts")->where("id_post = '{$id_post}'")->execute();
        $data = $crud->listar($res);

        if (empty($data)) {
            echo json_encode(['success' => false, 'message' => 'El artículo no existe.']);
            exit;
        }
        echo json_encode(['success' => true, 'post' => $data[0]]);
        exit;
    }

    if ($action === 'guardar_post') {
        $id_post = (int)($_POST['id_post'] ?? 0);

        $titulo = $crud->safe(trim($_POST['titulo'] ?? ''));
        $extracto = $crud->safe(trim($_POST['extracto'] ?? ''));
        $contenido = $crud->safe(trim($_POST['contenido'] ?? ''));
        $autor = $crud->safe(trim($_POST['autor'] ?? '') ?: 'Redacción Todo Viajes');
        $id_categoria = (int)($_POST['id_categoria'] ?? 0);
        $estado = in_array($_POST['estado'] ?? '', BLOG_ESTATUS_VALIDOS, true) ? $_POST['estado'] : 'borrador';

        if ($titulo === '') {
            echo json_encode(['success' => false, 'message' => 'El título es obligatorio.']);
            exit;
        }
        if ($contenido === '') {
            echo json_encode(['success' => false, 'message' => 'El contenido es obligatorio.']);
            exit;
        }

        $id_categoria_sql = $id_categoria > 0 ? "'{$id_categoria}'" : "NULL";
        $extracto_sql = $extracto !== '' ? "'{$extracto}'" : "NULL";


        $slug = (new RevistaRepo())->generarSlug($titulo, 'blog_posts', 'slug', $id_post > 0 ? $id_post : null, 'id_post');

        // --- Imagen destacada (mismo patrón que admin/testimonios.php) ---
        $imagen_url = null;
        if (isset($_FILES['imagen_destacada']) && $_FILES['imagen_destacada']['error'] === UPLOAD_ERR_OK) {
            $tmp_name = $_FILES['imagen_destacada']['tmp_name'];
            $original_name = $_FILES['imagen_destacada']['name'];
            $extension = strtolower(pathinfo($original_name, PATHINFO_EXTENSION));

            $extensiones_validas = ['jpg', 'jpeg', 'png', 'webp'];
            if (!in_array($extension, $extensiones_validas, true)) {
                echo json_encode(['success' => false, 'message' => 'Formato de imagen no permitido. Usa JPG, PNG o WEBP.']);
                exit;
            }

            $new_filename = md5(uniqid((string)rand(), true)) . '.' . $extension;
            $upload_dir = __DIR__ . '/../assets/upload/blog/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0775, true);
            }
            $dest_path = $upload_dir . $new_filename;

            if (move_uploaded_file($tmp_name, $dest_path)) {
                $imagen_url = 'assets/upload/blog/' . $new_filename;

                if ($id_post > 0) {
                    $res_old = $crud->select("imagen_destacada")->from("blog_posts")->where("id_post = '{$id_post}'")->execute();
                    $old_data = $crud->listar($res_old);
                    if (!empty($old_data) && !empty($old_data[0]['imagen_destacada'])) {
                        $old_path = __DIR__ . '/../' . $old_data[0]['imagen_destacada'];
                        if (file_exists($old_path)) {
                            @unlink($old_path);
                        }
                    }
                }
            }
        }

        if ($id_post > 0) {
            $set_clauses = [
                "titulo = '{$titulo}'",
                "slug = '{$slug}'",
                "extracto = {$extracto_sql}",
                "contenido = '{$contenido}'",
                "id_categoria = {$id_categoria_sql}",
                "autor = '{$autor}'",
                "estado = '{$estado}'",
            ];
            if ($imagen_url !== null) {
                $set_clauses[] = "imagen_destacada = '{$imagen_url}'";
            }
            (new Crud())->update("blog_posts")
                ->set(...$set_clauses)
                ->where("id_post = '{$id_post}'")
                ->execute();
        } else {
            (new Crud())->insert("blog_posts")
                ->columns("titulo", "slug", "extracto", "contenido", "imagen_destacada", "id_categoria", "autor", "estado")
                ->values(
                    "'{$titulo}'", "'{$slug}'", $extracto_sql, "'{$contenido}'",
                    $imagen_url !== null ? "'{$imagen_url}'" : "NULL",
                    $id_categoria_sql, "'{$autor}'", "'{$estado}'"
                )
                ->execute();
        }

        echo json_encode(['success' => true, 'message' => 'Artículo guardado correctamente.']);
        exit;
    }

    if ($action === 'eliminar_post') {
        $id_post = (int)($_POST['id_post'] ?? 0);

        $res_img = $crud->select("imagen_destacada")->from("blog_posts")->where("id_post = '{$id_post}'")->execute();
        $data_img = $crud->listar($res_img);
        if (!empty($data_img) && !empty($data_img[0]['imagen_destacada'])) {
            $ruta = __DIR__ . '/../' . $data_img[0]['imagen_destacada'];
            if (file_exists($ruta)) {
                @unlink($ruta);
            }
        }

        (new Crud())->delete()->from("blog_posts")->where("id_post = '{$id_post}'")->execute();
        echo json_encode(['success' => true, 'message' => 'Artículo eliminado correctamente.']);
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
    <title>Administración de Blog - Todo Viajes</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Outfit:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=block" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style_dashboard_paquete.css">
    <!-- Editor visual del contenido del artículo (evita escribir HTML a mano) -->
    <link href="https://cdn.quilljs.com/1.3.7/quill.snow.css" rel="stylesheet">
    <script src="https://cdn.quilljs.com/1.3.7/quill.min.js"></script>
    <style>
        .editor-quill .ql-container { min-height: 260px; border-radius: 0 0 8px 8px; font-size: .95rem; }
        .editor-quill .ql-toolbar { border-radius: 8px 8px 0 0; background: #fafafa; }
    </style>
    <style>
        .form-section-title { font-size: 0.8rem; text-transform: uppercase; letter-spacing: .05em; color: var(--text-muted, #888); margin: 18px 0 8px; font-weight: 700; }
        .form-section-title:first-child { margin-top: 0; }

        /* Interruptor visual (revista visible/oculta en el blog) */
        .switch-toggle { position: relative; display: inline-block; width: 46px; height: 26px; flex-shrink: 0; }
        .switch-toggle input { opacity: 0; width: 0; height: 0; }
        .switch-slider {
            position: absolute; inset: 0; background: #d1d5db; border-radius: 999px;
            transition: background .2s; cursor: pointer;
        }
        .switch-slider::before {
            content: ''; position: absolute; width: 20px; height: 20px; left: 3px; top: 3px;
            background: #fff; border-radius: 50%; transition: transform .2s; box-shadow: 0 1px 3px rgba(0,0,0,.3);
        }
        .switch-toggle input:checked + .switch-slider { background: #bb0114; }
        .switch-toggle input:checked + .switch-slider::before { transform: translateX(20px); }
        .select-field { width: 100%; padding: 12px; border: 1px solid var(--border-color); border-radius: 8px; font-family: inherit; font-size: 0.95rem; }
        .post-thumb { width: 60px; height: 44px; border-radius: 8px; object-fit: cover; background: #eee; }
        .cat-chip { display: inline-flex; align-items: center; gap: 8px; background: #f5f5f5; border: 1px solid var(--border-color); border-radius: 999px; padding: 6px 8px 6px 14px; font-size: .85rem; margin: 0 8px 8px 0; }
        .cat-chip button { background: none; border: none; color: #bb0114; cursor: pointer; font-size: 1rem; line-height: 1; padding: 2px 4px; }
        .cat-chip.inactiva { opacity: .5; }
        .inline-add-form { display: flex; gap: 10px; align-items: center; flex-wrap: wrap; margin-bottom: 16px; }
        .inline-add-form input[type=text] { padding: 10px 14px; border: 1px solid var(--border-color); border-radius: 8px; font-family: inherit; }
    </style>
</head>
<body>

    <?php $menu_activo = 'admin_blog'; include __DIR__ . '/_sidebar.php'; ?>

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
                    <h1 class="section-title">Blog</h1>
                    <p class="section-desc">Artículos del blog de viajes. La Revista Digital se administra aparte, en su propio módulo.</p>
                </div>
                <button class="btn-add" onclick="openPostModal()">+ Agregar Artículo</button>
            </div>

            <div class="card" style="margin-bottom:24px; display:flex; align-items:center; justify-content:space-between; gap:16px; flex-wrap:wrap;">
                <div>
                    <h3 style="margin:0 0 4px;font-size:1rem;">Revista Digital en el Blog</h3>
                    <p style="margin:0;font-size:.85rem;color:var(--text-muted,#888);">
                        Controla si la tarjeta de la última edición de la revista aparece al final del blog público.
                    </p>
                </div>
                <label style="display:flex;align-items:center;gap:10px;cursor:pointer;flex-shrink:0;">
                    <span id="labelRevistaBlog" style="font-size:.85rem;font-weight:600;">Cargando...</span>
                    <span class="switch-toggle">
                        <input type="checkbox" id="toggleRevistaBlog" onchange="guardarConfigBlog()">
                        <span class="switch-slider"></span>
                    </span>
                </label>
            </div>

            <div class="card" style="margin-bottom:24px;">
                <h3 style="margin:0 0 14px;font-size:1rem;">Categorías</h3>
                <form class="inline-add-form" onsubmit="event.preventDefault(); submitCategoria();">
                    <input type="text" id="nueva_categoria_nombre" placeholder="Nombre de la categoría (ej: Destinos, Tips)">
                    <button type="submit" class="btn-add" style="padding:10px 18px;">Agregar</button>
                </form>
                <div id="categoriasChips">Cargando categorías...</div>
            </div>

            <div class="card">
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>Imagen</th>
                                <th>Título</th>
                                <th>Categoría</th>
                                <th>Autor</th>
                                <th>Estado</th>
                                <th>Publicado</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="postsTableBody">
                            <tr><td colspan="7" style="text-align:center;color:var(--text-muted);">Cargando artículos...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <!-- MODAL ARTÍCULO -->
    <div class="modal" id="postModal">
        <div class="modal-content" style="max-width: 720px;">
            <div class="modal-header">
                <h3 class="modal-title" id="postModalTitle">Agregar Artículo</h3>
                <button class="modal-close" onclick="closePostModal()">&times;</button>
            </div>
            <div class="modal-body">
                <form id="formPost" onsubmit="event.preventDefault(); submitPost();" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                    <input type="hidden" id="post_id" name="id_post" value="0">

                    <p class="form-section-title">Contenido</p>
                    <div class="form-group">
                        <label for="post_titulo">Título *</label>
                        <input type="text" id="post_titulo" name="titulo" required placeholder="Ej: Las 10 playas imprescindibles del Caribe Mexicano">
                    </div>
                    <div class="form-group">
                        <label for="post_extracto">Extracto</label>
                        <textarea id="post_extracto" name="extracto" rows="2" style="width:100%;padding:12px;border:1px solid var(--border-color);border-radius:8px;font-family:inherit;" placeholder="Resumen corto que aparece en el listado y en tarjetas."></textarea>
                    </div>
                    <div class="form-group">
                        <label for="post_contenido">Contenido *</label>
                        <div id="editorContenido" class="editor-quill"></div>
                        <textarea id="post_contenido" name="contenido" required style="display:none;"></textarea>
                        <p style="font-size:.78rem;color:var(--text-muted,#888);margin-top:6px;">
                            Usa la barra de herramientas para dar formato: negritas, títulos, listas, citas, enlaces e imágenes.
                        </p>
                    </div>

                    <p class="form-section-title">Clasificación</p>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="post_categoria">Categoría</label>
                            <select id="post_categoria" name="id_categoria" class="select-field">
                                <option value="0">Sin categoría</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="post_autor">Autor</label>
                            <input type="text" id="post_autor" name="autor" placeholder="Redacción Todo Viajes">
                        </div>
                    </div>

                    <p class="form-section-title">Imagen destacada</p>
                    <div class="form-group">
                        <label for="post_imagen">Imagen (JPG, PNG o WEBP)</label>
                        <input type="file" id="post_imagen" name="imagen_destacada" accept="image/jpeg,image/png,image/webp">
                        <p style="font-size:.8rem;color:var(--text-muted,#888);margin-top:4px;">Se usa como portada del artículo en el blog y en las tarjetas.</p>
                    </div>

                    <p class="form-section-title">Publicación</p>
                    <div class="form-group">
                        <label for="post_estado">Estado</label>
                        <select id="post_estado" name="estado" class="select-field">
                            <option value="publicado">Publicado</option>
                            <option value="borrador">Borrador</option>
                        </select>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button class="btn-secondary" onclick="closePostModal()">Cancelar</button>
                <button class="btn-submit" type="submit" form="formPost" style="margin:0;">Guardar Artículo</button>
            </div>
        </div>
    </div>

    <script>
        const profileTrigger = document.getElementById('profileDropdownTrigger');
        const dropdownMenu = document.getElementById('profileDropdownMenu');
        profileTrigger.addEventListener('click', (e) => { e.stopPropagation(); dropdownMenu.classList.toggle('show'); });
        document.addEventListener('click', () => dropdownMenu.classList.remove('show'));

        function csrfToken() { return document.querySelector('input[name="csrf_token"]').value; }

        let categoriasCache = [];

        // ---------- Configuración del blog (revista visible/oculta) ----------

        function loadConfigBlog() {
            const fd = new FormData();
            fd.append('action', 'obtener_config_blog');
            fd.append('csrf_token', csrfToken());
            fetch('admin_blog', { method: 'POST', body: fd })
                .then(r => r.json())
                .then(d => {
                    if (!d.success) return;
                    document.getElementById('toggleRevistaBlog').checked = d.revista_visible;
                    document.getElementById('labelRevistaBlog').textContent =
                        d.revista_visible ? 'Visible en el blog' : 'Oculta en el blog';
                })
                .catch(err => console.error(err));
        }

        function guardarConfigBlog() {
            const activo = document.getElementById('toggleRevistaBlog').checked;
            document.getElementById('labelRevistaBlog').textContent = activo ? 'Visible en el blog' : 'Oculta en el blog';

            const fd = new FormData();
            fd.append('action', 'guardar_config_blog');
            fd.append('csrf_token', csrfToken());
            fd.append('revista_visible', activo ? '1' : '0');
            fetch('admin_blog', { method: 'POST', body: fd })
                .then(r => r.json())
                .catch(err => console.error(err));
        }

        // ---------- Categorías ----------
        function loadCategorias() {
            const formData = new FormData();
            formData.append('action', 'listar_categorias');
            formData.append('csrf_token', csrfToken());

            fetch('admin_blog', { method: 'POST', body: formData })
                .then(r => r.json())
                .then(data => {
                    if (!data.success) return;
                    categoriasCache = data.categorias;
                    renderChips(categoriasCache);
                    renderSelectCategorias(categoriasCache);
                })
                .catch(err => console.error(err));
        }

        function renderChips(lista) {
            const cont = document.getElementById('categoriasChips');
            if (lista.length === 0) {
                cont.innerHTML = '<p style="color:var(--text-muted);font-size:.9rem;">Aún no hay categorías.</p>';
                return;
            }
            cont.innerHTML = lista.map(c => `
                <span class="cat-chip ${c.estado == 1 ? '' : 'inactiva'}">
                    ${c.nombre}
                    <button type="button" onclick="deleteCategoria(${c.id_categoria})" title="Eliminar">&times;</button>
                </span>
            `).join('');
        }

        function renderSelectCategorias(lista) {
            const select = document.getElementById('post_categoria');
            const actual = select.value;
            select.innerHTML = '<option value="0">Sin categoría</option>' +
                lista.map(c => `<option value="${c.id_categoria}">${c.nombre}</option>`).join('');
            select.value = actual;
        }

        function submitCategoria() {
            const nombre = document.getElementById('nueva_categoria_nombre').value.trim();
            if (!nombre) return;

            const formData = new FormData();
            formData.append('action', 'guardar_categoria');
            formData.append('csrf_token', csrfToken());
            formData.append('id_categoria', '0');
            formData.append('nombre', nombre);
            formData.append('estado', '1');

            fetch('admin_blog', { method: 'POST', body: formData })
                .then(r => r.json())
                .then(data => {
                    if (data.success) { document.getElementById('nueva_categoria_nombre').value = ''; loadCategorias(); }
                    else alert(data.message);
                })
                .catch(err => console.error(err));
        }

        function deleteCategoria(id) {
            if (!confirm('¿Eliminar esta categoría? Los artículos que la usan quedarán sin categoría.')) return;
            const formData = new FormData();
            formData.append('action', 'eliminar_categoria');
            formData.append('csrf_token', csrfToken());
            formData.append('id_categoria', id);

            fetch('admin_blog', { method: 'POST', body: formData })
                .then(r => r.json())
                .then(data => { if (data.success) { loadCategorias(); loadPosts(); } else alert(data.message); })
                .catch(err => console.error(err));
        }

        // ---------- Artículos ----------
        function loadPosts() {
            const formData = new FormData();
            formData.append('action', 'obtener_posts');
            formData.append('csrf_token', csrfToken());

            fetch('admin_blog', { method: 'POST', body: formData })
                .then(r => r.json())
                .then(data => { if (data.success) renderTable(data.posts); else console.error(data.message); })
                .catch(err => console.error(err));
        }

        function renderTable(lista) {
            const tbody = document.getElementById('postsTableBody');
            if (lista.length === 0) {
                tbody.innerHTML = `<tr><td colspan="7" style="text-align:center;color:var(--text-muted);">No hay artículos registrados.</td></tr>`;
                return;
            }

            let html = '';
            lista.forEach(p => {
                const foto = p.imagen_destacada
                    ? `<img src="../${p.imagen_destacada}" class="post-thumb">`
                    : `<div class="post-thumb" style="display:flex;align-items:center;justify-content:center;color:#bb0114;background:#fde8e8;font-size:.7rem;">Sin imagen</div>`;
                const estadoText = p.estado === 'publicado'
                    ? '<span class="badge badge-so">Publicado</span>'
                    : '<span class="badge" style="color:#6b7280;background:rgba(107,114,128,.08);">Borrador</span>';
                const fecha = p.fecha_publicacion ? p.fecha_publicacion.substring(0, 10) : '—';

                html += `
                    <tr>
                        <td>${foto}</td>
                        <td><strong>${p.titulo}</strong></td>
                        <td>${p.nombre_categoria || '<span class="text-muted">Sin categoría</span>'}</td>
                        <td>${p.autor || ''}</td>
                        <td>${estadoText}</td>
                        <td>${fecha}</td>
                        <td>
                            <div class="action-buttons">
                                <button class="btn-action-edit" onclick="editPost(${p.id_post})">Editar</button>
                                <button class="btn-action-delete" onclick="deletePost(${p.id_post})">Eliminar</button>
                            </div>
                        </td>
                    </tr>
                `;
            });
            tbody.innerHTML = html;
        }

        const postModal = document.getElementById('postModal');

        // Editor visual (Quill) para el contenido del artículo. El HTML que
        // produce se sincroniza al textarea oculto #post_contenido, que es
        // lo que realmente viaja en el POST hacia el backend.
        const quillBlog = new Quill('#editorContenido', {
            theme: 'snow',
            placeholder: 'Escribe el artículo aquí...',
            modules: {
                toolbar: [
                    [{ header: [2, 3, false] }],
                    ['bold', 'italic', 'underline'],
                    ['blockquote', 'link', 'image'],
                    [{ list: 'ordered' }, { list: 'bullet' }],
                    ['clean']
                ]
            }
        });
        quillBlog.on('text-change', () => {
            document.getElementById('post_contenido').value = quillBlog.root.innerHTML;
        });

        function openPostModal() {
            document.getElementById('formPost').reset();
            quillBlog.root.innerHTML = '';
            document.getElementById('post_id').value = '0';
            document.getElementById('post_estado').value = 'publicado';
            document.getElementById('postModalTitle').innerText = 'Agregar Artículo';
            postModal.classList.add('show');
        }
        function closePostModal() { postModal.classList.remove('show'); }

        function editPost(id) {
            const formData = new FormData();
            formData.append('action', 'obtener_post');
            formData.append('csrf_token', csrfToken());
            formData.append('id_post', id);

            fetch('admin_blog', { method: 'POST', body: formData })
                .then(r => r.json())
                .then(data => {
                    if (data.success) {
                        const p = data.post;
                        document.getElementById('post_id').value = p.id_post;
                        document.getElementById('post_titulo').value = p.titulo || '';
                        document.getElementById('post_extracto').value = p.extracto || '';
                        document.getElementById('post_contenido').value = p.contenido || '';
                        quillBlog.root.innerHTML = p.contenido || '';
                        document.getElementById('post_categoria').value = p.id_categoria || '0';
                        document.getElementById('post_autor').value = p.autor || '';
                        document.getElementById('post_estado').value = p.estado || 'publicado';
                        document.getElementById('postModalTitle').innerText = 'Editar Artículo';
                        postModal.classList.add('show');
                    } else alert(data.message);
                })
                .catch(err => console.error(err));
        }

        function submitPost() {
            const form = document.getElementById('formPost');
            const formData = new FormData(form);
            formData.append('action', 'guardar_post');

            fetch('admin_blog', { method: 'POST', body: formData })
                .then(r => r.json())
                .then(data => {
                    if (data.success) { alert(data.message); closePostModal(); loadPosts(); }
                    else alert(data.message);
                })
                .catch(err => { console.error(err); alert('Ocurrió un error al guardar el artículo.'); });
        }

        function deletePost(id) {
            if (!confirm('¿Estás seguro de eliminar este artículo?')) return;
            const formData = new FormData();
            formData.append('action', 'eliminar_post');
            formData.append('csrf_token', csrfToken());
            formData.append('id_post', id);

            fetch('admin_blog', { method: 'POST', body: formData })
                .then(r => r.json())
                .then(data => { if (data.success) { alert(data.message); loadPosts(); } else alert(data.message); })
                .catch(err => console.error(err));
        }

        document.addEventListener('DOMContentLoaded', () => { loadCategorias(); loadPosts(); loadConfigBlog(); });
    </script>
</body>
</html>