<?php

require_once __DIR__ . '/../core/configuracion.inc.php';
 

// Validar que el administrador esté logueado
Helper::validar_admin();

$crud = new Crud();
$id_usuario = $_SESSION['id_usuario'];

// Estatus válidos según el ENUM real de la tabla revista_ediciones
const REVISTA_ESTATUS_VALIDOS = ['borrador', 'programada', 'publicada', 'oculta'];

// Procesar acciones de Revista vía AJAX (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']))
{
    header('Content-Type: application/json');
    $action = $_POST['action'] ?? '';

    switch ($action) {

        case 'listar_ediciones':
            $filtro = $_POST['filter_estatus'] ?? '';

            $sql = $crud
                ->select("
                    revista_ediciones.*,
                    (
                        SELECT COUNT(*)
                        FROM revista_paginas
                        WHERE revista_paginas.id_revista = revista_ediciones.id_edicion
                    ) AS total_paginas
                ")
                ->from("revista_ediciones");

            if ($filtro !== '' && in_array($filtro, REVISTA_ESTATUS_VALIDOS, true)) {
                $sql->where("estatus='{$filtro}'");
            }

            $resultado = $sql
                ->order("orden ASC, fecha_publicacion DESC")
                ->execute();

            echo json_encode([
                "success" => true,
                "ediciones" => $crud->listar($resultado)
            ]);

            exit;
        break;

        case 'obtener_edicion':
            $id_edicion = (int)($_POST['id_edicion'] ?? 0);

            if ($id_edicion <= 0) {
                echo json_encode([
                    "success" => false,
                    "message" => "Edición no encontrada."
                ]);
                exit;
            }

            $resultado = $crud
                ->select("*")
                ->from("revista_ediciones")
                ->where("id_edicion='{$id_edicion}'")
                ->execute();

            $edicion = $crud->fetch($resultado);

            if (!$edicion) {
                echo json_encode([
                    "success" => false,
                    "message" => "La edición no existe."
                ]);
                exit;
            }

            echo json_encode([
                "success" => true,
                "edicion" => $edicion
            ]);

            exit;
        break;

        case 'guardar_edicion':
            $id_edicion     = (int)($_POST['c_id_edicion'] ?? 0);
            $titulo         = $crud->safe($_POST['c_titulo'] ?? '');
            $volumen        = $crud->safe($_POST['c_volumen'] ?? '');
            $numero_edicion = (int)($_POST['c_numero_edicion'] ?? 0);
            $tagline        = $crud->safe($_POST['c_tagline'] ?? '');
            $resumen        = $crud->safe($_POST['c_resumen'] ?? '');
            $fecha_pub      = $_POST['c_fecha_publicacion'] ?? '';
            $orden          = (int)($_POST['c_orden'] ?? 0);
            $slug           = $crud->safe($_POST['c_slug'] ?? '');
            $estatus        = $_POST['c_estatus'] ?? 'borrador';

            if (empty($titulo)) {
                echo json_encode([
                    "success" => false,
                    "message" => "El título es obligatorio."
                ]);
                exit;
            }

            if (!in_array($estatus, REVISTA_ESTATUS_VALIDOS, true)) {
                $estatus = 'borrador';
            }

            if (empty($slug)) {
                $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $titulo), '-'));
            }
            $slug = $crud->safe($slug);

            // Validar que el slug no esté en uso por OTRA edición (evita el error
            // SQL crudo "Duplicate entry ... uq_revista_ediciones_slug" y le da
            // al usuario un mensaje claro antes de subir/mover cualquier archivo).
            $resSlugDup = $crud->select("id_edicion")
                ->from("revista_ediciones")
                ->where("slug='{$slug}'" . ($id_edicion > 0 ? " AND id_edicion != '{$id_edicion}'" : ""))
                ->execute();

            if ($crud->fetch($resSlugDup)) {
                echo json_encode([
                    "success" => false,
                    "message" => "Ya existe otra edición con el slug \"{$slug}\". Usa un título o slug distinto."
                ]);
                exit;
            }

            // Guarda las rutas físicas subidas, para poder borrarlas del disco
            // si algo falla y hacemos rollback en la BD.
            $archivosSubidos = [];
            $portadaVieja = ''; // Inicializada siempre: evita el warning/bug de referencia no definida.

            $crud->begin();

            try {
                $nombrePortada = '';
                $portadaUrl = '';

                if (isset($_FILES['portada']) && $_FILES['portada']['error'] === 0) {
                    $carpeta = "../assets/upload/revista/paginas";
                    if (!is_dir($carpeta)) {
                        mkdir($carpeta, 0777, true);
                    }

                    $extension = pathinfo($_FILES['portada']['name'], PATHINFO_EXTENSION);
                    $nombrePortada = time() . "_" . rand(1000, 9999) . "." . $extension;
                    $rutaDestino = $carpeta . $nombrePortada;

                    if (!move_uploaded_file($_FILES['portada']['tmp_name'], $rutaDestino)) {
                        throw new Exception("Error al mover la portada al servidor.");
                    }

                    $archivosSubidos[] = $rutaDestino;
                    $portadaUrl = "assets/upload/revista/" . $nombrePortada;
                }

                if ($id_edicion > 0) {

                    // actualizar
                    $querySet = [
                        "titulo='{$titulo}'",
                        "volumen=" . ($volumen !== '' ? "'{$volumen}'" : "NULL"),
                        "numero_edicion='{$numero_edicion}'",
                        "slug='{$slug}'",
                        "tagline=" . ($tagline !== '' ? "'{$tagline}'" : "NULL"),
                        "resumen=" . ($resumen !== '' ? "'{$resumen}'" : "NULL"),
                        "estatus='{$estatus}'",
                        "fecha_publicacion=" . (!empty($fecha_pub) ? "'{$fecha_pub}'" : "NULL"),
                        "orden='{$orden}'"
                    ];

                    if (!empty($nombrePortada)) {
                        $resActual = $crud->select("portada_imagen")->from("revista_ediciones")->where("id_edicion='{$id_edicion}'")->execute();
                        $actual = $crud->fetch($resActual);
                        $portadaVieja = $actual['portada_imagen'] ?? '';
                        $querySet[] = "portada_imagen='{$portadaUrl}'";
                    }

                    $crud->update("revista_ediciones")
                        ->set(implode(", ", $querySet))
                        ->where("id_edicion='{$id_edicion}'")
                        ->execute(true);

                } else {

                    // insertar
                    $crud->insert("revista_ediciones")
                        ->columns("titulo", "volumen", "numero_edicion", "slug", "portada_imagen", "tagline", "resumen", "estatus", "fecha_publicacion", "orden")
                        ->values(
                            "'{$titulo}'",
                            $volumen !== '' ? "'{$volumen}'" : "NULL",
                            "'{$numero_edicion}'",
                            "'{$slug}'",
                            !empty($portadaUrl) ? "'{$portadaUrl}'" : "NULL",
                            $tagline !== '' ? "'{$tagline}'" : "NULL",
                            $resumen !== '' ? "'{$resumen}'" : "NULL",
                            "'{$estatus}'",
                            !empty($fecha_pub) ? "'{$fecha_pub}'" : "NULL",
                            "'{$orden}'"
                        )
                        ->execute(true);
                }

                $crud->commit();

                if (!empty($portadaVieja)) {
                    $archivoViejo = __DIR__ . "/../" . $portadaVieja;
                    if (file_exists($archivoViejo)) {
                        unlink($archivoViejo);
                    }
                }

                echo json_encode([
                    "success" => true,
                    "message" => "Edición guardada correctamente"
                ]);

                exit;

            } catch (\Throwable $e) {
                $crud->rollback();

                foreach ($archivosSubidos as $archivo) {
                    if (file_exists($archivo)) {
                        unlink($archivo);
                    }
                }

                error_log("guardar_edicion: " . $e->getMessage());

                $mensajeUsuario = (stripos($e->getMessage(), 'Duplicate entry') !== false)
                    ? "Ya existe una edición con ese slug. Usa un título o slug distinto."
                    : "No se pudo guardar la edición. Intenta de nuevo o contacta al administrador.";

                echo json_encode([
                    "success" => false,
                    "message" => $mensajeUsuario
                ]);

                exit;
            }
        break;

        case 'eliminar_edicion':

            try {

                $id_edicion = (int)($_POST['id_edicion'] ?? 0);

                if ($id_edicion <= 0) {
                    throw new Exception("ID de edición inválido.");
                }

                $resPaginas = $crud->select("imagen_url")
                    ->from("revista_paginas")
                    ->where("id_revista='{$id_edicion}'")
                    ->execute();

                $paginas = $crud->listar($resPaginas);

                $resEd = $crud->select("portada_imagen")
                    ->from("revista_ediciones")
                    ->where("id_edicion='{$id_edicion}'")
                    ->execute();

                $edicion = $crud->fetch($resEd);

                $crud->delete()
                    ->from("revista_ediciones")
                    ->where("id_edicion='{$id_edicion}'")
                    ->execute(true);

                foreach ($paginas as $pag) {

                    if (!empty($pag['imagen_url'])) {

                        $archivo = __DIR__ . "/../" . $pag['imagen_url'];

                        if (file_exists($archivo)) {
                            unlink($archivo);
                        }

                    }

                }

                if (!empty($edicion['portada_imagen'])) {

                    $archivo = __DIR__ . "/../" . $edicion['portada_imagen'];

                    if (file_exists($archivo)) {
                        unlink($archivo);
                    }

                }

                echo json_encode([
                    "success"=>true,
                    "message"=>"Edición eliminada correctamente."
                ]);

            } catch(Throwable $e){

                error_log("ELIMINAR_REVISTA: ".$e->getMessage());

                echo json_encode([
                    "success"=>false,
                    "message"=>$e->getMessage()
                ]);

            }

            exit;
        break;

        case 'listar_paginas':
            $id_edicion = (int)($_POST['id_edicion'] ?? 0);

            $resultado = $crud
                ->select("*")
                ->from("revista_paginas")
                ->where("id_revista='{$id_edicion}'")
                ->order("numero_pagina ASC")
                ->execute();

            echo json_encode([
                "success" => true,
                "paginas" => $crud->listar($resultado)
            ]);

            exit;
        break;

        case 'guardar_pagina':
            $id_edicion        = (int)($_POST['c_id_edicion'] ?? 0);
            $numero_pagina_ini = (int)($_POST['c_numero_pagina'] ?? 1);

            if ($id_edicion <= 0 || !isset($_FILES['imagenes_paginas'])) {
                echo json_encode([
                    "success" => false,
                    "message" => "Faltan datos obligatorios para registrar las páginas."
                ]);
                exit;
            }

            $archivosSubidos = [];
            $crud->begin();

            try {
                $carpeta = "../assets/upload/revista/paginas/";
                if (!is_dir($carpeta)) {
                    mkdir($carpeta, 0777, true);
                }

                $totalArchivos = count($_FILES['imagenes_paginas']['tmp_name']);
                $insertados = 0;

                for ($i = 0; $i < $totalArchivos; $i++) {
                    if ($_FILES['imagenes_paginas']['error'][$i] !== 0) continue;

                    $extension = pathinfo($_FILES['imagenes_paginas']['name'][$i], PATHINFO_EXTENSION);
                    $nombreImagen = time() . "_" . rand(1000, 9999) . "_{$i}." . $extension;
                    $rutaDestino = $carpeta . $nombreImagen;

                    if (!move_uploaded_file($_FILES['imagenes_paginas']['tmp_name'][$i], $rutaDestino)) {
                        continue;
                    }

                    $archivosSubidos[] = $rutaDestino;
                    $rutaImagenBD = "assets/upload/revista/paginas/" . $nombreImagen;
                    $numPaginaActual = $numero_pagina_ini + $insertados;

                    $crud->insert("revista_paginas")
                        ->columns(
                            "id_revista",
                            "imagen_url",
                            "numero_pagina",
                            "estatus",
                            "id_agencia"
                        )
                        ->values(
                            "'{$id_edicion}'",
                            "'{$rutaImagenBD}'",
                            "'{$numPaginaActual}'",
                            "1",
                            "0"
                        )
                        ->execute(true);

                    $insertados++;
                }

                if ($insertados === 0) {
                    throw new Exception("No se pudo procesar ninguna imagen.");
                }

                $crud->commit();

                echo json_encode([
                    "success" => true,
                    "message" => "Páginas agregadas exitosamente."
                ]);

                exit;

            } 
            catch (\Throwable $e) {
                $crud->rollback();

                foreach ($archivosSubidos as $archivo) {
                    if (file_exists($archivo)) {
                        unlink($archivo);
                    }
                }

                echo json_encode([
                    "success" => false,
                    "message" => $e->getMessage()
                ]);

                exit;
            }
        break;

        case 'eliminar_pagina':
            $id_pagina = (int)($_POST['id_pagina'] ?? 0);

            if ($id_pagina <= 0) {
                echo json_encode([
                    "success" => false,
                    "message" => "Página inválida."
                ]);
                exit;
            }

            $resultado = $crud->select("*")->from("revista_paginas")->where("id_pagina='{$id_pagina}'")->execute();
            $pagina = $crud->fetch($resultado);

            if (!$pagina) {
                echo json_encode([
                    "success" => false,
                    "message" => "No existe la página."
                ]);
                exit;
            }

            $archivo = __DIR__ . "/../" . $pagina['imagen_url'];
            if (file_exists($archivo)) {
                unlink($archivo);
            }

            $crud->delete()
                ->from("revista_paginas")
                ->where("id_pagina='{$id_pagina}'")
                ->execute();

            echo json_encode([
                "success" => true,
                "message" => "Página eliminada correctamente."
            ]);

            exit;
        break;

        default:
            echo json_encode([
                "success" => false,
                "message" => "Accion invalida"
            ]);
            exit;
    }
}

// Generar token CSRF para formularios
$csrf_token = Helper::get_csrf_token();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administración de Revista Digital - Todo Viajes</title>
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Outfit:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=block" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style_dashboard_paquete.css">
    <link rel="stylesheet" href="../assets/css/loading.css">
</head>

<body>

<div id="loadingOverlay" class="loading-overlay">
    <div class="loading-box">
        <div class="loading-spinner"></div>
        <p id="loadingMessage">
            Guardando edición, por favor espere...
        </p>
    </div>
</div>

    <!-- SIDEBAR -->
    <?php $menu_activo = 'revista'; include __DIR__ . '/_sidebar.php'; ?>

    <div class="wrapper">
        <!-- HEADER -->
        <header>
            <div class="profile-container" id="profileDropdownTrigger">
                <div class="user-trigger">
                    <div class="avatar-initials">
                        <?php
                        $nombres = $_SESSION['nombre'] ?? 'A';
                        echo strtoupper(substr($nombres, 0, 2));
                        ?>
                    </div>
                    <div class="user-meta">
                        <p class="user-name"><?php echo htmlspecialchars($_SESSION['nombre'] ?? 'Administrador', ENT_QUOTES, 'UTF-8'); ?></p>
                        <p class="user-role"><?php echo htmlspecialchars($_SESSION['correo'] ?? '', ENT_QUOTES, 'UTF-8'); ?></p>
                    </div>
                </div>

                <!-- Dropdown Menu -->
                <div class="dropdown-menu" id="profileDropdownMenu">
                    <a href="perfil" class="dropdown-item">Mi Perfil</a>
                    <a href="logout" class="dropdown-item logout">Cerrar Sesión</a>
                </div>
            </div>
        </header>

        <!-- CONTENIDO PRINCIPAL -->
        <main>
            <div class="header-action">
                <div>
                    <h1 class="section-title">Administración de Revista Digital</h1>
                    <p class="section-desc">Crea, edita y administra las ediciones de la revista digital.</p>
                </div>
                <button class="btn-add" onclick="openEditionModal()">+ Nueva Edición</button>
            </div>

            <div class="card">
                <!-- Filtro por Estatus -->
                <div style="display: flex; justify-content: flex-end; align-items: center; gap: 12px; margin-bottom: 20px;">
                    <label for="filter_estatus" style="font-size: 0.88rem; font-weight: 600; color: var(--text-muted);">Filtrar por Estatus:</label>
                    <select id="filter_estatus" onchange="loadEditions()" style="padding: 8px 16px; border: 1px solid var(--border-color); border-radius: 8px; font-family: inherit; font-size: 0.9rem; background: var(--bg-card); color: var(--text-main); min-width: 200px;">
                        <option value="">-- Todos los Estatus --</option>
                        <option value="borrador">Borrador</option>
                        <option value="programada">Programada</option>
                        <option value="publicada">Publicada</option>
                        <option value="oculta">Oculta</option>
                    </select>
                </div>

                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>Portada</th>
                                <th>Título</th>
                                <th>Vol. / Ed.</th>
                                <th>Publicación</th>
                                <th>Páginas</th>
                                <th>Estatus</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="editionsTableBody">
                            <tr>
                                <td colspan="7" style="text-align: center; color: var(--text-muted);">Cargando ediciones...</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <!-- MODAL DE EDICIÓN -->
    <div class="modal" id="editionModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title" id="editionModalTitle">Nueva Edición</h3>
                <button class="modal-close" onclick="closeEditionModal()">&times;</button>
            </div>
            <div class="modal-body">
                <form id="formEdition" onsubmit="event.preventDefault(); submitEdition();" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                    <input type="hidden" id="ed_id" name="c_id_edicion" value="0">

                    <div class="form-group">
                        <label for="ed_titulo">Título *</label>
                        <input type="text" id="ed_titulo" name="c_titulo" required>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="ed_volumen">Volumen</label>
                            <input type="text" id="ed_volumen" name="c_volumen">
                        </div>
                        <div class="form-group">
                            <label for="ed_numero_edicion">Número de Edición</label>
                            <input type="number" min="0" step="1" id="ed_numero_edicion" name="c_numero_edicion" value="0">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="ed_slug">Slug (se genera automático si se deja vacío)</label>
                        <input type="text" id="ed_slug" name="c_slug">
                    </div>

                    <div class="form-group">
                        <label for="ed_tagline">Tagline</label>
                        <input type="text" id="ed_tagline" name="c_tagline">
                    </div>

                    <div class="form-group">
                        <label for="ed_resumen">Resumen</label>
                        <textarea id="ed_resumen" name="c_resumen" rows="4" style="min-height:110px;"></textarea>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="ed_fecha_publicacion">Fecha de Publicación</label>
                            <input type="datetime-local" id="ed_fecha_publicacion" name="c_fecha_publicacion">
                        </div>
                        <div class="form-group">
                            <label for="ed_orden">Orden</label>
                            <input type="number" id="ed_orden" name="c_orden" value="0">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="ed_estatus">Estatus *</label>
                        <select id="ed_estatus" name="c_estatus" required style="width: 100%; padding: 12px; border: 1px solid var(--border-color); border-radius: 8px; font-family: inherit; font-size: 0.95rem;">
                            <option value="borrador">Borrador</option>
                            <option value="programada">Programada</option>
                            <option value="publicada">Publicada</option>
                            <option value="oculta">Oculta</option>
                        </select>
                    </div>

                    <div class="form-group" style="margin-top: 15px;">
                        <label for="ed_portada">Portada</label>
                        <input type="file" id="ed_portada" name="portada" accept="image/*" style="padding: 8px 0;" onchange="previewPortada(this)">
                        <div class="image-preview-container" id="formPortadaPreview"></div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button class="btn-secondary" onclick="closeEditionModal()">Cancelar</button>
                <button class="btn-submit" id="guardar" type="submit" form="formEdition" style="margin: 0;">Guardar Edición</button>
            </div>
        </div>
    </div>

    <!-- MODAL DE PÁGINAS -->
    <div class="modal" id="pagesModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Páginas de: <span id="pagesEditionTitle"></span></h3>
                <button class="modal-close" onclick="closePagesModal()">&times;</button>
            </div>
            <div class="modal-body">
                <form id="formPages" onsubmit="event.preventDefault(); submitPages();" enctype="multipart/form-data" style="margin-bottom: 20px;">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                    <input type="hidden" id="pages_id_edicion" name="c_id_edicion" value="0">

                    <div class="form-row">
                        <div class="form-group">
                            <label for="c_numero_pagina">Número de página inicial</label>
                            <input type="number" id="c_numero_pagina" name="c_numero_pagina" value="1" min="1">
                        </div>
                        <div class="form-group">
                            <label for="imagenes_paginas">Imágenes (puedes seleccionar varias)</label>
                            <input type="file" id="imagenes_paginas" name="imagenes_paginas[]" accept="image/*" multiple>
                        </div>
                    </div>
                    <button type="submit" class="btn-submit">Subir Páginas</button>
                </form>

                <div class="image-preview-container" id="pagesList"></div>
            </div>
            <div class="modal-footer">
                <button class="btn-secondary" onclick="closePagesModal()">Cerrar</button>
            </div>
        </div>
    </div>

    <!-- JAVASCRIPT -->
    <script>
        // Dropdown Perfil
        const profileTrigger = document.getElementById('profileDropdownTrigger');
        const dropdownMenu = document.getElementById('profileDropdownMenu');

        profileTrigger.addEventListener('click', (e) => {
            e.stopPropagation();
            dropdownMenu.classList.toggle('show');
        });

        document.addEventListener('click', () => {
            dropdownMenu.classList.remove('show');
        });

        function showLoading(message = "Guardando, por favor espere...") {
            const overlay = document.getElementById("loadingOverlay");
            document.getElementById("loadingMessage").textContent = message;
            overlay.classList.add("show");
        }

        function hideLoading() {
            document.getElementById("loadingOverlay").classList.remove("show");
        }

        // ---------- EDICIONES ----------

        function loadEditions() {
            const csrfToken = document.querySelector('input[name="csrf_token"]').value;
            const filtro = document.getElementById('filter_estatus').value;

            const formData = new FormData();
            formData.append('action', 'listar_ediciones');
            formData.append('csrf_token', csrfToken);
            formData.append('filter_estatus', filtro);

            fetch('revista', { method: 'POST', body: formData })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    renderEditionsTable(data.ediciones);
                } else {
                    document.getElementById('editionsTableBody').innerHTML =
                        `<tr><td colspan="7" style="text-align:center; color:#dc2626;">${data.message}</td></tr>`;
                }
            })
            .catch(err => {
                console.error(err);
                document.getElementById('editionsTableBody').innerHTML =
                    `<tr><td colspan="7" style="text-align:center; color:#dc2626;">Error de conexión al cargar las ediciones.</td></tr>`;
            });
        }

        function escapeHtml(str) {
            const div = document.createElement('div');
            div.textContent = str ?? '';
            return div.innerHTML;
        }

        function renderEditionsTable(ediciones) {
            const tbody = document.getElementById('editionsTableBody');

            if (!ediciones.length) {
                tbody.innerHTML = '<tr><td colspan="7" style="text-align:center; color:var(--text-muted);">No hay ediciones registradas.</td></tr>';
                return;
            }

            const badges = {
                publicada: 'badge-so',
                borrador: 'badge-browser',
                programada: 'badge-browser',
                oculta: ''
            };

            tbody.innerHTML = ediciones.map(ed => {
                const imgTag = ed.portada_imagen
                    ? `<img src="../${ed.portada_imagen}" class="package-thumbnail" alt="portada">`
                    : `<span class="badge" style="padding: 8px 12px; display: inline-block;">Sin Imagen</span>`;

                const claseBadge = badges[ed.estatus] || 'badge-browser';
                const estiloOculta = ed.estatus === 'oculta' ? 'style="color:#dc2626; background:rgba(220,38,38,0.08);"' : '';

                const tituloSeguro = escapeHtml(ed.titulo);
                // Nota: aquí NO usamos tituloSeguro (HTML-escapado), porque este valor
                // se reasigna luego con .textContent en managePages(), que ya es seguro
                // por sí mismo. Si le pasáramos entidades HTML, se verían literalmente
                // (ej. "Tips &amp; Trucos" en vez de "Tips & Trucos").
                const tituloParaJs = String(ed.titulo ?? '').replace(/\\/g, '\\\\').replace(/'/g, "\\'");

                return `
                    <tr>
                        <td>${imgTag}</td>
                        <td><strong>${tituloSeguro}</strong></td>
                        <td>Vol. ${escapeHtml(ed.volumen) || '-'} / #${ed.numero_edicion}</td>
                        <td>${ed.fecha_publicacion || '-'}</td>
                        <td><span class="badge badge-browser">${ed.total_paginas} pág.</span></td>
                        <td><span class="badge ${claseBadge}" ${estiloOculta}>${ed.estatus}</span></td>
                        <td>
                            <div class="action-buttons">
                                <button class="btn-action-edit" onclick="managePages(${ed.id_edicion}, '${tituloParaJs}')">Páginas</button>
                                <button class="btn-action-edit" onclick="editEdition(${ed.id_edicion})">Editar</button>
                                <button class="btn-action-delete" onclick="deleteEdition(${ed.id_edicion})">Eliminar</button>
                            </div>
                        </td>
                    </tr>
                `;
            }).join('');
        }

        const editionModal = document.getElementById('editionModal');

        function openEditionModal() {
            document.getElementById('formEdition').reset();
            document.getElementById('ed_id').value = '0';
            document.getElementById('ed_estatus').value = 'borrador';
            document.getElementById('editionModalTitle').innerText = 'Nueva Edición';
            document.getElementById('formPortadaPreview').innerHTML = '';
            editionModal.classList.add('show');
        }

        function closeEditionModal() {
            editionModal.classList.remove('show');
            isSubmitting = false;
            const btn = document.getElementById('guardar');
            btn.disabled = false;
            btn.textContent = 'Guardar Edición';
        }

        function editEdition(id) {
            const csrfToken = document.querySelector('input[name="csrf_token"]').value;
            const formData = new FormData();
            formData.append('action', 'obtener_edicion');
            formData.append('csrf_token', csrfToken);
            formData.append('id_edicion', id);

            fetch('revista', { method: 'POST', body: formData })
            .then(response => response.json())
            .then(data => {
                if (!data.success) { alert(data.message); return; }
                const ed = data.edicion;

                document.getElementById('formEdition').reset();
                document.getElementById('ed_id').value = ed.id_edicion;
                document.getElementById('ed_titulo').value = ed.titulo || '';
                document.getElementById('ed_volumen').value = ed.volumen || '';
                document.getElementById('ed_numero_edicion').value = ed.numero_edicion || 0;
                document.getElementById('ed_slug').value = ed.slug || '';
                document.getElementById('ed_tagline').value = ed.tagline || '';
                document.getElementById('ed_resumen').value = ed.resumen || '';
                document.getElementById('ed_fecha_publicacion').value = ed.fecha_publicacion ? ed.fecha_publicacion.replace(' ', 'T').substring(0, 16) : '';
                document.getElementById('ed_orden').value = ed.orden || 0;
                document.getElementById('ed_estatus').value = ed.estatus;

                const preview = document.getElementById('formPortadaPreview');
                preview.innerHTML = ed.portada_imagen
                    ? `<div class="image-preview-item"><img src="../${ed.portada_imagen}" alt="portada"></div>`
                    : '';

                document.getElementById('editionModalTitle').innerText = 'Editar Edición';
                editionModal.classList.add('show');
            })
            .catch(err => console.error(err));
        }

        function previewPortada(input) {
            const preview = document.getElementById('formPortadaPreview');
            preview.innerHTML = '';
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = e => {
                    preview.innerHTML = `<div class="image-preview-item"><img src="${e.target.result}" alt="preview"></div>`;
                };
                reader.readAsDataURL(input.files[0]);
            }
        }

        let isSubmitting = false;

        function submitEdition() {
            if (isSubmitting) return;

            const form = document.getElementById('formEdition');
            const btn = document.getElementById('guardar');

            if (!document.getElementById('ed_titulo').value.trim()) {
                alert('El título es obligatorio.');
                return;
            }

            isSubmitting = true;
            btn.disabled = true;
            btn.textContent = 'Guardando...';
            showLoading('Guardando edición, por favor espere...');

            const formData = new FormData(form);
            formData.append('action', 'guardar_edicion');

            fetch('revista', { method: 'POST', body: formData })
            .then(response => response.json())
            .then(data => {
                hideLoading();
                if (data.success) {
                    closeEditionModal();
                    loadEditions();
                } else {
                    isSubmitting = false;
                    btn.disabled = false;
                    btn.textContent = 'Guardar Edición';
                    alert(data.message);
                }
            })
            .catch(error => {
                console.error(error);
                hideLoading();
                isSubmitting = false;
                btn.disabled = false;
                btn.textContent = 'Guardar Edición';
                alert('Ocurrió un error al guardar la edición.');
            });
        }

        function deleteEdition(id) {
            if (!confirm('¿Eliminar esta edición y todas sus páginas? Esta acción no se puede deshacer.')) return;

            const csrfToken = document.querySelector('input[name="csrf_token"]').value;
            const formData = new FormData();
            formData.append('action', 'eliminar_edicion');
            formData.append('csrf_token', csrfToken);
            formData.append('id_edicion', id);

            showLoading('Eliminando edición...');

            fetch('revista', { method: 'POST', body: formData })
            .then(response => response.json())
            .then(data => {
                hideLoading();
                alert(data.message);
                if (data.success) loadEditions();
            })
            .catch(err => {
                console.error(err);
                hideLoading();
                alert('Ocurrió un error al eliminar la edición.');
            });
        }

        // ---------- PÁGINAS ----------

        let currentPagesEdition = 0;
        const pagesModal = document.getElementById('pagesModal');

        function managePages(id_edicion, titulo) {
            currentPagesEdition = id_edicion;
            document.getElementById('pages_id_edicion').value = id_edicion;
            document.getElementById('pagesEditionTitle').textContent = titulo;
            document.getElementById('formPages').reset();
            document.getElementById('pages_id_edicion').value = id_edicion;
            pagesModal.classList.add('show');
            loadPagesList();
        }

        function closePagesModal() {
            pagesModal.classList.remove('show');
            currentPagesEdition = 0;
        }

        function loadPagesList() {
            const list = document.getElementById('pagesList');
            list.innerHTML = '<p style="color:var(--text-muted);">Cargando páginas...</p>';

            const csrfToken = document.querySelector('#formPages input[name="csrf_token"]').value;
            const formData = new FormData();
            formData.append('action', 'listar_paginas');
            formData.append('csrf_token', csrfToken);
            formData.append('id_edicion', currentPagesEdition);

            fetch('revista', { method: 'POST', body: formData })
            .then(response => response.json())
            .then(data => {
                if (!data.success || !data.paginas.length) {
                    list.innerHTML = '<p style="color:var(--text-muted);">Aún no hay páginas subidas.</p>';
                    return;
                }
                list.innerHTML = data.paginas.map(p => `
                    <div class="image-preview-item">
                        <img src="../${p.imagen_url}" alt="Página ${p.numero_pagina}">
                        <button type="button" class="image-preview-delete" onclick="deletePage(${p.id_pagina})">&times;</button>
                    </div>
                `).join('');
            })
            .catch(err => console.error(err));
        }

        function submitPages() {
            const form = document.getElementById('formPages');
            const fileInput = document.getElementById('imagenes_paginas');

            if (!fileInput.files.length) {
                alert('Selecciona al menos una imagen.');
                return;
            }

            showLoading('Subiendo páginas...');
            const formData = new FormData(form);
            formData.append('action', 'guardar_pagina');
            formData.append('c_id_edicion', currentPagesEdition);

            fetch('revista', { method: 'POST', body: formData })
            .then(response => response.json())
            .then(data => {
                hideLoading();
                if (data.success) {
                    form.reset();
                    loadPagesList();
                    loadEditions();
                } else {
                    alert(data.message);
                }
            })
            .catch(err => {
                console.error(err);
                hideLoading();
                alert('Ocurrió un error al subir las páginas.');
            });
        }

        function deletePage(id_pagina) {
            if (!confirm('¿Eliminar esta página?')) return;

            const csrfToken = document.querySelector('#formPages input[name="csrf_token"]').value;
            const formData = new FormData();
            formData.append('action', 'eliminar_pagina');
            formData.append('csrf_token', csrfToken);
            formData.append('id_pagina', id_pagina);

            showLoading('Eliminando página...');

            fetch('revista', { method: 'POST', body: formData })
            .then(response => response.json())
            .then(data => {
                hideLoading();
                if (data.success) {
                    loadPagesList();
                    loadEditions();
                } else {
                    alert(data.message);
                }
            })
            .catch(err => {
                console.error(err);
                hideLoading();
                alert('Ocurrió un error al eliminar la página.');
            });
        }

        document.addEventListener('DOMContentLoaded', () => {
            loadEditions();
        });
    </script>
</body>
</html>