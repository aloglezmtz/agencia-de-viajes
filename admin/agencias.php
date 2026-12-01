<?php
declare(strict_types=1);

require_once __DIR__ . '/../core/configuracion.inc.php';

// Validar que el administrador esté logueado
Helper::validar_admin();

$crud = new Crud();
$id_usuario = $_SESSION['id_usuario'];



// Procesar acciones de Agencias vía AJAX (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');

    // Validar token CSRF
    $token_post = $_POST['csrf_token'] ?? '';
    $token_session = $_SESSION['csrf_token'] ?? '';
    if (empty($token_post) || $token_post !== $token_session) {
        echo json_encode(['success' => false, 'message' => 'Error de seguridad (CSRF). Por favor recarga la página e intenta de nuevo.']);
        exit;
    }

    $action = $_POST['action'];

    if ($action === 'obtener_agencias') {
        $res = $crud->select("*")->from("agencias")->order("orden ASC, id_agencia DESC")->execute();
        $agencias_list = $crud->listar($res);
        echo json_encode(['success' => true, 'agencias' => $agencias_list]);
        exit;
    }

    if ($action === 'obtener_redes') {
        $id_a = (int)($_POST['id_agencia'] ?? 0);
        $res = $crud->select("*")->from("agencia_redes")
            ->where("id_agencia = '{$id_a}'")->order("orden ASC, id ASC")->execute();
        echo json_encode(['success' => true, 'redes' => $crud->listar($res)]);
        exit;
    }

    if ($action === 'obtener_agencia') {
        $id_a = (int)($_POST['id_agencia'] ?? 0);
        $res = $crud->select("*")->from("agencias")->where("id_agencia = '{$id_a}'")->execute();
        $agencia_data = $crud->listar($res);

        if (empty($agencia_data)) {
            echo json_encode(['success' => false, 'message' => 'La agencia no existe.']);
            exit;
        }

        echo json_encode(['success' => true, 'agencia' => $agencia_data[0]]);
        exit;
    }

    if ($action === 'guardar_agencia') {
        $id_agencia = (int)($_POST['id_agencia'] ?? 0);

        // --- Campos obligatorios ---
        $nombre_comercial = $crud->safe(trim($_POST['nombre_comercial'] ?? ''));
        $direccion        = $crud->safe(trim($_POST['direccion'] ?? ''));
        $telefono         = $crud->safe(trim($_POST['telefono'] ?? ''));
        $telefono_sql     = $telefono !== '' ? "'{$telefono}'" : "NULL";

        if (empty($nombre_comercial)) {
            echo json_encode(['success' => false, 'message' => 'El nombre comercial es obligatorio.']);
            exit;
        }
        if (empty($direccion)) {
            echo json_encode(['success' => false, 'message' => 'La dirección es obligatoria.']);
            exit;
        }

        // --- Campos opcionales de texto (se guardan como NULL si vienen vacíos) ---
        $campos_opcionales = [
            'razon_social'        => $_POST['razon_social'] ?? '',
            'colonia'             => $_POST['colonia'] ?? '',
            'ciudad'              => $_POST['ciudad'] ?? '',
            'estado_ubicacion'    => $_POST['estado_ubicacion'] ?? '',
            'codigo_postal'       => $_POST['codigo_postal'] ?? '',
            'telefono_secundario' => $_POST['telefono_secundario'] ?? '',
            'whatsapp'            => $_POST['whatsapp'] ?? '',
            'correo'              => $_POST['correo'] ?? '',
            'horario'             => $_POST['horario'] ?? '',
            'dias_atencion'       => $_POST['dias_atencion'] ?? '',
            'google_maps_url'     => $_POST['google_maps_url'] ?? '',
        ];

        $valores_sql = [];
        foreach ($campos_opcionales as $col => $val) {
            $val = trim((string)$val);
            $valores_sql[$col] = $val !== '' ? "'" . $crud->safe($val) . "'" : "NULL";
        }

        // --- Correo: validar formato solo si viene lleno ---
        if (trim((string)$campos_opcionales['correo']) !== '' && !filter_var(trim($campos_opcionales['correo']), FILTER_VALIDATE_EMAIL)) {
            echo json_encode(['success' => false, 'message' => 'El correo electrónico no tiene un formato válido.']);
            exit;
        }

        // --- País (solo MX o US; se usa para el filtro de geolocalización) ---
        $pais = strtoupper(trim((string)($_POST['pais'] ?? 'MX')));
        if (!in_array($pais, ['MX', 'US'], true)) {
            $pais = 'MX';
        }

        // --- Coordenadas ---
        $latitud  = (isset($_POST['latitud']) && $_POST['latitud'] !== '') ? (float)$_POST['latitud'] : null;
        $longitud = (isset($_POST['longitud']) && $_POST['longitud'] !== '') ? (float)$_POST['longitud'] : null;
        $latitud_sql  = $latitud  !== null ? $latitud  : "NULL";
        $longitud_sql = $longitud !== null ? $longitud : "NULL";

        // --- Flags y orden ---
        $estado          = (int)($_POST['estado'] ?? 1);
        $mostrar_contacto = (int)($_POST['mostrar_contacto'] ?? 1);
        $orden           = (int)($_POST['orden'] ?? 0);

        if ($id_agencia > 0) {
            $crud_act = new Crud();
            $crud_act->update("agencias")
                     ->set(
                         "nombre_comercial = '{$nombre_comercial}'",
                         "razon_social = {$valores_sql['razon_social']}",
                         "direccion = '{$direccion}'",
                         "colonia = {$valores_sql['colonia']}",
                         "ciudad = {$valores_sql['ciudad']}",
                         "estado_ubicacion = {$valores_sql['estado_ubicacion']}",
                         "codigo_postal = {$valores_sql['codigo_postal']}",
                         "telefono = {$telefono_sql}",
                         "telefono_secundario = {$valores_sql['telefono_secundario']}",
                         "whatsapp = {$valores_sql['whatsapp']}",
                         "correo = {$valores_sql['correo']}",
                         "horario = {$valores_sql['horario']}",
                         "dias_atencion = {$valores_sql['dias_atencion']}",
                         "google_maps_url = {$valores_sql['google_maps_url']}",
                         "latitud = {$latitud_sql}",
                         "longitud = {$longitud_sql}",
                         "pais = '{$pais}'",
                         "estado = '{$estado}'",
                         "mostrar_contacto = '{$mostrar_contacto}'",
                         "orden = '{$orden}'"
                     )
                     ->where("id_agencia = '{$id_agencia}'")
                     ->execute();
        } else {
            $crud_ins = new Crud();
            $crud_ins->insert("agencias")
                     ->columns(
                         "nombre_comercial", "razon_social", "direccion", "colonia", "ciudad",
                         "estado_ubicacion", "codigo_postal", "telefono", "telefono_secundario",
                         "whatsapp", "correo", "horario", "dias_atencion", "google_maps_url",
                         "latitud", "longitud", "pais", "estado", "mostrar_contacto", "orden"
                     )
                     ->values(
                         "'{$nombre_comercial}'", $valores_sql['razon_social'], "'{$direccion}'",
                         $valores_sql['colonia'], $valores_sql['ciudad'], $valores_sql['estado_ubicacion'],
                         $valores_sql['codigo_postal'], $telefono_sql, $valores_sql['telefono_secundario'],
                         $valores_sql['whatsapp'], $valores_sql['correo'], $valores_sql['horario'],
                         $valores_sql['dias_atencion'], $valores_sql['google_maps_url'],
                         $latitud_sql, $longitud_sql, "'{$pais}'", "'{$estado}'", "'{$mostrar_contacto}'", "'{$orden}'"
                     )
                     ->execute();

            // Recuperar el ID recién generado para poder asociarle sus redes.
            $id_agencia = (int)mysqli_insert_id(Conexion::conectar());
        }

        // --- Redes sociales de la agencia (tabla agencia_redes) ---
        // Llegan como arreglos paralelos: redes_tipo[], redes_link[].
        // Se borran las anteriores y se reinsertan, que es más simple y seguro
        // que intentar reconciliar altas/bajas/ediciones una por una.
        if ($id_agencia > 0) {
            (new Crud())->delete()->from("agencia_redes")->where("id_agencia = '{$id_agencia}'")->execute();

            $tipos  = $_POST['redes_tipo'] ?? [];
            $links  = $_POST['redes_link'] ?? [];
            $permitidas = ['facebook', 'instagram', 'whatsapp', 'telefono', 'tiktok', 'x', 'youtube', 'email'];
            $iconos = [
                'facebook'  => 'fa-brands fa-facebook-f',
                'instagram' => 'fa-brands fa-instagram',
                'whatsapp'  => 'fa-brands fa-whatsapp',
                'telefono'  => 'fa-solid fa-phone',
                'tiktok'    => 'fa-brands fa-tiktok',
                'x'         => 'fa-brands fa-x-twitter',
                'youtube'   => 'fa-brands fa-youtube',
                'email'     => 'fa-solid fa-envelope',
            ];

            foreach ($tipos as $i => $tipo) {
                $tipo = strtolower(trim((string)$tipo));
                $link = trim((string)($links[$i] ?? ''));

                if ($link === '' || !in_array($tipo, $permitidas, true)) {
                    continue;
                }

                $tipo_safe  = $crud->safe($tipo);
                $link_safe  = $crud->safe($link);
                $icono_safe = $crud->safe($iconos[$tipo]);
                $orden_red  = (int)$i;

                (new Crud())->insert("agencia_redes")
                    ->columns("id_agencia", "red_social", "url_link", "icono", "orden")
                    ->values("'{$id_agencia}'", "'{$tipo_safe}'", "'{$link_safe}'", "'{$icono_safe}'", "'{$orden_red}'")
                    ->execute();
            }
        }

        echo json_encode(['success' => true, 'message' => 'Agencia guardada correctamente.']);
        exit;
    }

    if ($action === 'eliminar_agencia') {
        $id_a = (int)($_POST['id_agencia'] ?? 0);

        // Validar si tiene paquetes asociados para evitar dejar huérfanos
        $res_count = $crud->select("COUNT(*) as total")->from("paquetes")->where("id_agencia = '{$id_a}'")->execute();
        $total_pkg = (int)($crud->listar($res_count)[0]['total'] ?? 0);

        if ($total_pkg > 0) {
            echo json_encode(['success' => false, 'message' => "No se puede eliminar la agencia porque tiene {$total_pkg} paquete(s) asociado(s)."]);
            exit;
        }

        // Limpiar primero las redes asociadas para no dejar filas huérfanas.
        (new Crud())->delete()->from("agencia_redes")->where("id_agencia = '{$id_a}'")->execute();

        $crud_del = new Crud();
        $crud_del->delete()->from("agencias")->where("id_agencia = '{$id_a}'")->execute();

        echo json_encode(['success' => true, 'message' => 'Agencia eliminada correctamente.']);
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
    <title>Administración de Agencias - Todo Viajes</title>
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Outfit:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=block" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style_dashboard_paquete.css">
    <style>
        .form-section-title { font-size: 0.8rem; text-transform: uppercase; letter-spacing: .05em; color: var(--text-muted, #888); margin: 18px 0 8px; font-weight: 700; }
        /* Repetidor de redes sociales por agencia */
        .red-fila { display: flex; gap: 8px; align-items: center; margin-bottom: 8px; }
        .select-red { padding: 10px; border: 1px solid var(--border-color); border-radius: 8px; font-family: inherit; font-size: .9rem; min-width: 150px; background: #fff; }
        .input-red { flex: 1; padding: 10px; border: 1px solid var(--border-color); border-radius: 8px; font-family: inherit; font-size: .9rem; }
        .btn-quitar-red { width: 34px; height: 34px; flex-shrink: 0; border: 1px solid var(--border-color); background: #fff; color: #bb0114; border-radius: 8px; cursor: pointer; font-size: 1.2rem; line-height: 1; }
        .btn-quitar-red:hover { background: #bb0114; color: #fff; border-color: #bb0114; }
        .form-section-title:first-child { margin-top: 0; }
        .select-field { width: 100%; padding: 12px; border: 1px solid var(--border-color); border-radius: 8px; font-family: inherit; font-size: 0.95rem; }
    </style>
</head>
<body>

    <!-- SIDEBAR -->
    <?php $menu_activo = 'agencias'; include __DIR__ . '/_sidebar.php'; ?>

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
                    <h1 class="section-title">Administración de Agencias</h1>
                    <p class="section-desc">Localizador de sucursales: administra la información de contacto y ubicación de cada agencia.</p>
                </div>
                <button class="btn-add" onclick="openAgencyModal()">+ Agregar Agencia</button>
            </div>

            <div class="card">
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>Nombre Comercial</th>
                                <th>Ciudad</th>
                                <th>Teléfono</th>
                                <th>WhatsApp</th>
                                <th>Mostrar en Contacto</th>
                                <th>Orden</th>
                                <th>Estado</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="agenciesTableBody">
                            <tr>
                                <td colspan="8" style="text-align: center; color: var(--text-muted);">Cargando agencias...</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <!-- MODAL DE AGENCIAS -->
    <div class="modal" id="agencyModal">
        <div class="modal-content" style="max-width: 640px;">
            <div class="modal-header">
                <h3 class="modal-title" id="agencyModalTitle">Registrar Agencia</h3>
                <button class="modal-close" onclick="closeAgencyModal()">&times;</button>
            </div>
            <div class="modal-body">
                <form id="formAgency" onsubmit="event.preventDefault(); submitAgency();">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                    <input type="hidden" id="agency_id" name="id_agencia" value="0">

                    <p class="form-section-title">Información General</p>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="agency_nombre">Nombre Comercial *</label>
                            <input type="text" id="agency_nombre" name="nombre_comercial" required placeholder="Ej: Todo Viajes Guadalajara Centro">
                        </div>
                        <div class="form-group">
                            <label for="agency_razon">Razón Social</label>
                            <input type="text" id="agency_razon" name="razon_social" placeholder="Nombre fiscal completo">
                        </div>
                    </div>

                    <p class="form-section-title">Dirección</p>
                    <div class="form-group">
                        <label for="agency_direccion">Dirección completa *</label>
                        <input type="text" id="agency_direccion" name="direccion" required placeholder="Calle, número, referencias">
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="agency_colonia">Colonia</label>
                            <input type="text" id="agency_colonia" name="colonia">
                        </div>
                        <div class="form-group">
                            <label for="agency_ciudad">Ciudad</label>
                            <input type="text" id="agency_ciudad" name="ciudad">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="agency_estado_ubicacion">Estado</label>
                            <input type="text" id="agency_estado_ubicacion" name="estado_ubicacion" placeholder="Ej: Jalisco">
                        </div>
                        <div class="form-group">
                            <label for="agency_cp">Código Postal</label>
                            <input type="text" id="agency_cp" name="codigo_postal" maxlength="10">
                        </div>
                    </div>

                    <p class="form-section-title">Contacto</p>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="agency_telefono">Teléfono Principal</label>
                            <input type="tel" id="agency_telefono" name="telefono" placeholder="Ej: 3312345678">
                        </div>
                        <div class="form-group">
                            <label for="agency_telefono_sec">Teléfono Secundario</label>
                            <input type="tel" id="agency_telefono_sec" name="telefono_secundario" placeholder="Opcional">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="agency_whatsapp">WhatsApp</label>
                            <input type="tel" id="agency_whatsapp" name="whatsapp" placeholder="Ej: 523312345678">
                        </div>
                        <div class="form-group">
                            <label for="agency_correo">Correo Electrónico</label>
                            <input type="email" id="agency_correo" name="correo" placeholder="correo@example.com">
                        </div>
                    </div>

                    <p class="form-section-title">Horario de Atención</p>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="agency_horario">Horario</label>
                            <input type="text" id="agency_horario" name="horario" placeholder="Ej: 9:00 am - 6:00 pm">
                        </div>
                        <div class="form-group">
                            <label for="agency_dias">Días de Atención</label>
                            <input type="text" id="agency_dias" name="dias_atencion" placeholder="Ej: Lunes a Sábado">
                        </div>
                    </div>

                    <p class="form-section-title">Ubicación en Mapa</p>
                    <div class="form-group">
                        <label for="agency_maps_url">URL de Google Maps</label>
                        <input type="url" id="agency_maps_url" name="google_maps_url" placeholder="https://maps.google.com/...">
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="agency_lat">Latitud</label>
                            <input type="text" id="agency_lat" name="latitud" placeholder="Ej: 20.659698">
                        </div>
                        <div class="form-group">
                            <label for="agency_lng">Longitud</label>
                            <input type="text" id="agency_lng" name="longitud" placeholder="Ej: -103.349609">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="agency_pais">País *</label>
                            <select id="agency_pais" name="pais" class="select-red">
                                <option value="MX">México</option>
                                <option value="US">Estados Unidos</option>
                            </select>
                            <p style="font-size:.78rem;color:var(--text-muted,#888);margin-top:4px;">
                                Determina si la sucursal aparece en la búsqueda por ubicación del visitante.
                            </p>
                        </div>
                        <div class="form-group">
                            <label>&nbsp;</label>
                            <button type="button" class="btn-secondary" style="width:100%;" onclick="usarMiUbicacion()">
                                Usar mi ubicación actual
                            </button>
                        </div>
                    </div>
                    <p style="font-size:.8rem;color:var(--text-muted,#888);margin-top:-8px;">
                        Tip: abre la sucursal en Google Maps, clic derecho sobre el pin → copia las coordenadas y pégalas aquí.
                    </p>

                    <!-- REDES SOCIALES DE LA AGENCIA -->
                    <p class="form-section-title">Redes Sociales de esta Agencia</p>
                    <p style="font-size:.8rem;color:var(--text-muted,#888);margin:-6px 0 12px;">
                        Cada sucursal puede tener sus propias redes. Para WhatsApp y Teléfono escribe solo el número con lada de país.
                    </p>
                    <div id="redesContenedor"></div>
                    <button type="button" class="btn-secondary" style="margin-top:10px;" onclick="agregarRed()">
                        + Agregar red social
                    </button>

                    <p class="form-section-title">Configuración</p>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="agency_estado">Estado *</label>
                            <select id="agency_estado" name="estado" required class="select-field">
                                <option value="1">Activo</option>
                                <option value="0">Inactivo</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="agency_mostrar_contacto">Mostrar en Contacto</label>
                            <select id="agency_mostrar_contacto" name="mostrar_contacto" class="select-field">
                                <option value="1">Sí</option>
                                <option value="0">No</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="agency_orden">Orden de Visualización</label>
                        <input type="number" id="agency_orden" name="orden" value="0" min="0">
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button class="btn-secondary" onclick="closeAgencyModal()">Cancelar</button>
                <button class="btn-submit" type="submit" form="formAgency" style="margin: 0;">Guardar Agencia</button>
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

        // AJAX CRUD
        function loadAgencies() {
            const csrfToken = document.querySelector('input[name="csrf_token"]').value;
            const formData = new FormData();
            formData.append('action', 'obtener_agencias');
            formData.append('csrf_token', csrfToken);

            fetch('agencias', { method: 'POST', body: formData })
            .then(response => response.json())
            .then(data => {
                if (data.success) renderAgenciesTable(data.agencias);
                else console.error(data.message);
            })
            .catch(err => console.error(err));
        }

        function renderAgenciesTable(agencies) {
            const tbody = document.getElementById('agenciesTableBody');
            if (!tbody) return;

            if (agencies.length === 0) {
                tbody.innerHTML = `<tr><td colspan="8" style="text-align: center; color: var(--text-muted);">No hay agencias registradas.</td></tr>`;
                return;
            }

            let html = '';
            agencies.forEach(a => {
                const estadoText = a.estado == 1 ? '<span class="badge badge-so">Activa</span>' : '<span class="badge" style="color: #dc2626; background: rgba(220, 38, 38, 0.08);">Inactiva</span>';
                const mostrarText = a.mostrar_contacto == 1 ? '<span class="badge badge-so">Sí</span>' : '<span class="badge" style="color:#6b7280;background:rgba(107,114,128,.08);">No</span>';

                html += `
                    <tr>
                        <td><strong>${a.nombre_comercial}</strong></td>
                        <td>${a.ciudad || '<span class="text-muted">N/A</span>'}</td>
                        <td>${a.telefono || '<span class="text-muted">N/A</span>'}</td>
                        <td>${a.whatsapp || '<span class="text-muted">N/A</span>'}</td>
                        <td>${mostrarText}</td>
                        <td>${a.orden ?? 0}</td>
                        <td>${estadoText}</td>
                        <td>
                            <div class="action-buttons">
                                <button class="btn-action-edit" onclick="editAgency(${a.id_agencia})">Editar</button>
                                <button class="btn-action-delete" onclick="deleteAgency(${a.id_agencia})">Eliminar</button>
                            </div>
                        </td>
                    </tr>
                `;
            });
            tbody.innerHTML = html;
        }

        const agencyModal = document.getElementById('agencyModal');

        // ---------- Redes sociales de la agencia ----------

        const REDES_DISPONIBLES = [
            { v: 'facebook',  n: 'Facebook' },
            { v: 'instagram', n: 'Instagram' },
            { v: 'whatsapp',  n: 'WhatsApp' },
            { v: 'telefono',  n: 'Teléfono' },
            { v: 'tiktok',    n: 'TikTok' },
            { v: 'x',         n: 'X (Twitter)' },
            { v: 'youtube',   n: 'YouTube' },
            { v: 'email',     n: 'Correo' },
        ];

        function agregarRed(tipo, link) {
            const cont = document.getElementById('redesContenedor');
            const fila = document.createElement('div');
            fila.className = 'red-fila';
            fila.innerHTML = `
                <select name="redes_tipo[]" class="select-red">
                    ${REDES_DISPONIBLES.map(r =>
                        `<option value="${r.v}" ${r.v === tipo ? 'selected' : ''}>${r.n}</option>`).join('')}
                </select>
                <input type="text" name="redes_link[]" class="input-red"
                       placeholder="URL completa, o número con lada para WhatsApp/Teléfono"
                       value="${(link || '').replace(/"/g, '&quot;')}">
                <button type="button" class="btn-quitar-red" title="Quitar">&times;</button>
            `;
            fila.querySelector('.btn-quitar-red').addEventListener('click', () => fila.remove());
            cont.appendChild(fila);
        }

        function limpiarRedes() {
            document.getElementById('redesContenedor').innerHTML = '';
        }

        function cargarRedes(idAgencia) {
            limpiarRedes();
            const csrfToken = document.querySelector('input[name="csrf_token"]').value;
            const fd = new FormData();
            fd.append('action', 'obtener_redes');
            fd.append('csrf_token', csrfToken);
            fd.append('id_agencia', idAgencia);

            fetch('agencias', { method: 'POST', body: fd })
                .then(r => r.json())
                .then(d => {
                    if (d.success && d.redes.length) {
                        d.redes.forEach(r => agregarRed(r.red_social, r.url_link));
                    }
                })
                .catch(err => console.error(err));
        }

        // Rellena lat/lng con la ubicación del navegador (útil si el admin
        // está físicamente en la sucursal que está dando de alta).
        function usarMiUbicacion() {
            if (!('geolocation' in navigator)) {
                alert('Este navegador no permite obtener la ubicación.');
                return;
            }
            navigator.geolocation.getCurrentPosition(
                pos => {
                    document.getElementById('agency_lat').value = pos.coords.latitude.toFixed(6);
                    document.getElementById('agency_lng').value = pos.coords.longitude.toFixed(6);
                },
                () => alert('No se pudo obtener la ubicación. Revisa los permisos del navegador.'),
                { enableHighAccuracy: true, timeout: 10000 }
            );
        }

        function openAgencyModal() {
            document.getElementById('formAgency').reset();
            document.getElementById('agency_id').value = '0';
            document.getElementById('agency_estado').value = '1';
            document.getElementById('agency_mostrar_contacto').value = '1';
            document.getElementById('agency_pais').value = 'MX';
            limpiarRedes();
            document.getElementById('agencyModalTitle').innerText = 'Registrar Agencia';
            agencyModal.classList.add('show');
        }

        function closeAgencyModal() {
            agencyModal.classList.remove('show');
        }

        function editAgency(id) {
            const csrfToken = document.querySelector('input[name="csrf_token"]').value;
            const formData = new FormData();
            formData.append('action', 'obtener_agencia');
            formData.append('csrf_token', csrfToken);
            formData.append('id_agencia', id);

            fetch('agencias', { method: 'POST', body: formData })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const a = data.agencia;
                    document.getElementById('agency_id').value = a.id_agencia;
                    document.getElementById('agency_nombre').value = a.nombre_comercial || '';
                    document.getElementById('agency_razon').value = a.razon_social || '';
                    document.getElementById('agency_direccion').value = a.direccion || '';
                    document.getElementById('agency_colonia').value = a.colonia || '';
                    document.getElementById('agency_ciudad').value = a.ciudad || '';
                    document.getElementById('agency_estado_ubicacion').value = a.estado_ubicacion || '';
                    document.getElementById('agency_cp').value = a.codigo_postal || '';
                    document.getElementById('agency_telefono').value = a.telefono || '';
                    document.getElementById('agency_telefono_sec').value = a.telefono_secundario || '';
                    document.getElementById('agency_whatsapp').value = a.whatsapp || '';
                    document.getElementById('agency_correo').value = a.correo || '';
                    document.getElementById('agency_horario').value = a.horario || '';
                    document.getElementById('agency_dias').value = a.dias_atencion || '';
                    document.getElementById('agency_maps_url').value = a.google_maps_url || '';
                    document.getElementById('agency_lat').value = a.latitud || '';
                    document.getElementById('agency_lng').value = a.longitud || '';
                    document.getElementById('agency_pais').value = a.pais || 'MX';
                    cargarRedes(a.id_agencia);
                    document.getElementById('agency_estado').value = a.estado;
                    document.getElementById('agency_mostrar_contacto').value = a.mostrar_contacto ?? '1';
                    document.getElementById('agency_orden').value = a.orden || 0;
                    document.getElementById('agencyModalTitle').innerText = 'Editar Agencia';
                    agencyModal.classList.add('show');
                } else alert(data.message);
            })
            .catch(err => console.error(err));
        }

        function submitAgency() {
            const form = document.getElementById('formAgency');
            const formData = new FormData(form);
            formData.append('action', 'guardar_agencia');

            fetch('agencias', { method: 'POST', body: formData })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert(data.message);
                    closeAgencyModal();
                    loadAgencies();
                } else alert(data.message);
            })
            .catch(err => {
                console.error(err);
                alert('Ocurrió un error al guardar la agencia.');
            });
        }

        function deleteAgency(id) {
            if (!confirm('¿Estás seguro de eliminar esta agencia?')) return;
            const csrfToken = document.querySelector('input[name="csrf_token"]').value;
            const formData = new FormData();
            formData.append('action', 'eliminar_agencia');
            formData.append('csrf_token', csrfToken);
            formData.append('id_agencia', id);

            fetch('agencias', { method: 'POST', body: formData })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert(data.message);
                    loadAgencies();
                } else alert(data.message);
            })
            .catch(err => console.error(err));
        }

        document.addEventListener('DOMContentLoaded', () => {
            loadAgencies();
        });
    </script>
</body>
</html>