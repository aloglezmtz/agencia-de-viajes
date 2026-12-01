<?php

require_once __DIR__ . '/../core/configuracion.inc.php';
require_once __DIR__ . '/../afiliados/envio_correo.php';

// Validar que el administrador esté logueado
Helper::validar_admin();

$crud = new Crud();
$id_usuario_logueado = $_SESSION['id_usuario'];



// Procesar acciones de Afiliados vía AJAX (POST)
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

    if ($action === 'obtener_afiliados') {
        $res = $crud->select("id_afiliado", "nombre", "apellidos", "empresa", "telefono", "direccion", "correo", "estatus")
                    ->from("afiliados")
                    ->order("id_afiliado DESC")
                    ->execute();
        $afiliados_list = $crud->listar($res);
            echo json_encode([
                'success' => true,
                'afiliados' => $afiliados_list
            ]);
            exit;
    }
    
    if ($action === 'obtener_afiliado') {
        $id_afiliado = (int)($_POST['id_afiliado'] ?? 0);
            $res = $crud->select("id_afiliado", "nombre", "apellidos", "empresa", "telefono", "direccion", "correo", "estatus")
                        ->from("afiliados")
                        ->where("id_afiliado = '{$id_afiliado}'")
                        ->execute();
        
        $afiliado_data = $crud->listar($res);

        if (empty($afiliado_data)) {
            echo json_encode([
                'success' => false,
                'message' => 'El afiliado no existe.'
            ]);
            exit;
        }

        echo json_encode([
            'success' => true,
            'afiliado' => $afiliado_data[0]
        ]);
        exit;
    }
    
    if ($action === 'guardar_afiliado') {
        $id_afiliado = (int)($_POST['id_afiliado'] ?? 0);
        $nombre = $crud->safe(trim($_POST['nombre'] ?? ''));
        $apellidos = $crud->safe(trim($_POST['apellidos'] ?? ''));
        $empresa = $crud->safe(trim($_POST['empresa'] ?? ''));
        $telefono = $crud->safe(trim($_POST['telefono'] ?? ''));
        $direccion = $crud->safe(trim($_POST['direccion'] ?? ''));
        $correo = $crud->safe(trim($_POST['correo'] ?? ''));
        $password = trim($_POST['password'] ?? '');
        $estatus = $_POST['estatus'] === '0' ? '0' : '1' ;
        
        if (empty($nombre) || empty($apellidos) || empty($empresa) || empty($correo)) {
            echo json_encode(['success' => false, 'message' => 'Nombre, apellidos, empresa y correo son obligatorios.']);
            exit;
        }
        
        // Validar si el correo ya está registrado por otro afiliado
        $check_res = $crud->select("id_afiliado")->from("afiliados")->where("correo = '{$correo}'", "id_afiliado <> '{$id_afiliado}'")->execute();
        $check_data = $crud->listar($check_res);
        if (!empty($check_data)) {
            echo json_encode(['success' => false, 'message' => 'El correo electrónico ya se encuentra registrado por otro afiliado.']);
            exit;
        }
        
        if ($id_afiliado > 0) {
            // Actualizar
            $crud_act = new Crud();
            $set_fields = [
                "nombre = '{$nombre}'",
                "apellidos = '{$apellidos}'",
                "empresa = '{$empresa}'",
                "telefono = '{$telefono}'",
                "direccion = '{$direccion}'",
                "correo = '{$correo}'",
                "estatus = '{$estatus}'"
            ];
            
            if (!empty($password)) {
                if (strlen($password) < 6) {
                    echo json_encode(['success' => false, 'message' => 'La contraseña debe tener al menos 6 caracteres.']);
                    exit;
                }
                $password_hash = password_hash($password, PASSWORD_DEFAULT);
                $set_fields[] = "password = '{$password_hash}'";
            }
            
            $crud_act->update("afiliados")
                     ->set(...$set_fields)
                     ->where("id_afiliado = '{$id_afiliado}'")
                     ->execute();
        } else {
            // Insertar
            if (empty($password)) {
                echo json_encode(['success' => false, 'message' => 'La contraseña es obligatoria para nuevos afiliados.']);
                exit;
            }
            if (strlen($password) < 6) {
                echo json_encode(['success' => false, 'message' => 'La contraseña debe tener al menos 6 caracteres.']);
                exit;
            }
            
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $crud_ins = new Crud();
            $crud_ins->insert("afiliados")
                     ->columns("nombre", "apellidos", "empresa", "telefono", "direccion", "correo", "password", "estatus")
                     ->values("'{$nombre}'", "'{$apellidos}'", "'{$empresa}'", "'{$telefono}'", "'{$direccion}'", "'{$correo}'", "'{$password_hash}'", "'{$estatus}'")
                     ->execute();
        }
        
        echo json_encode(['success' => true, 'message' => 'Afiliado guardado correctamente.']);
        exit;
    }
    require_once __DIR__ . '/../afiliados/envio_correo.php';
    
    if ($action === 'aprobar_afiliado') {

        $id_afiliado = (int)($_POST['id_afiliado'] ?? 0);

        $res = $crud->select("nombre","correo")
                    ->from("afiliados")
                    ->where("id_afiliado = '{$id_afiliado}'")
                    ->limit(1)
                    ->execute();

        $datos = $crud->listar($res);

        if(empty($datos)){
            echo json_encode([
                'success'=>false,
                'message'=>'Afiliado no encontrado.'
            ]);
            exit;
        }

        $crud->update("afiliados")
            ->set("estatus = '1'")
            ->where("id_afiliado = '{$id_afiliado}'")
            ->execute();

        enviarCorreoAprobacion(
            $datos[0]['correo'],
            $datos[0]['nombre']
        );

        echo json_encode([
            'success'=>true,
            'message'=>'El afiliado fue aprobado correctamente.'
        ]);

        exit;
    }
    if ($action === 'rechazar_afiliado') {

        $id_afiliado = (int)($_POST['id_afiliado'] ?? 0);

        $res = $crud->select("nombre","correo")
                    ->from("afiliados")
                    ->where("id_afiliado = '{$id_afiliado}'")
                    ->limit(1)
                    ->execute();

        $datos = $crud->listar($res);

        if(empty($datos)){
            echo json_encode([
                'success'=>false,
                'message'=>'Afiliado no encontrado.'
            ]);
            exit;
        }

        $crud->update("afiliados")
            ->set("estatus = '3'")
            ->where("id_afiliado = '{$id_afiliado}'")
            ->execute();

        enviarCorreoRechazo(
            $datos[0]['correo'],
            $datos[0]['nombre']
        );

        echo json_encode([
            'success'=>true,
            'message'=>'La solicitud fue rechazada correctamente.'
        ]);

        exit;
    }
    
    if ($action === 'eliminar_afiliado') {
        $id_afiliado = (int)($_POST['id_afiliado'] ?? 0);
        
        $crud_del = new Crud();
        $crud_del->delete()->from("afiliados")->where("id_afiliado = '{$id_afiliado}'")->execute();
        echo json_encode(['success' => true, 'message' => 'Afiliado eliminado correctamente.']);
        exit;
    }
}

$res = $crud->select(
            "id_afiliado",
            "nombre",
            "apellidos",
            "empresa",
            "telefono",
            "direccion",
            "correo",
            "estatus"
        )
        ->from("afiliados")
        ->order("id_afiliado DESC")
        ->execute();

$afiliados = $crud->listar($res);

$csrf_token = Helper::get_csrf_token();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administración de Afiliados - Todo Viajes</title>
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Outfit:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=block" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style_dashboard_paquete.css">
    <style>
        /* Estilos adicionales específicos para el modal y la tabla de afiliados */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            overflow: auto;
            background-color: rgba(0,0,0,0.5);
            backdrop-filter: blur(4px);
        }
        .modal-content {
            background-color: #fff;
            margin: 5% auto;
            padding: 30px;
            border-radius: 20px;
            width: 90%;
            max-width: 600px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.15);
            position: relative;
            animation: modalFadeIn 0.3s ease-out;
        }
        @keyframes modalFadeIn {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .close-modal {
            position: absolute;
            right: 20px;
            top: 20px;
            font-size: 28px;
            font-weight: bold;
            color: #aaa;
            cursor: pointer;
            transition: color 0.2s;
        }
        .close-modal:hover {
            color: #333;
        }
        .modal-title {
            font-family: 'Outfit', sans-serif;
            font-size: 1.5rem;
            margin-bottom: 20px;
            color: var(--text-main);
        }
        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
        }
        @media (max-width: 600px) {
            .form-grid {
                grid-template-columns: 1fr;
            }
        }
        .form-group.full-width {
            grid-column: span 2;
        }
        @media (max-width: 600px) {
            .form-group.full-width {
                grid-column: span 1;
            }
        }
        .badge-status {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 0.8rem;
            font-weight: bold;
        }
        .badge-active {
            background-color: #def7ec;
            color: #03543f;
        }
        .badge-inactive {
            background-color: #fde8e8;
            color: #9b1c1c;
        }
        .form-group select {
            width: 100%;
            padding: 12px 14px;
            background: rgba(0, 0, 0, 0.01);
            border: 1px solid var(--border-color);
            border-radius: 8px;
            color: var(--text-main);
            font-family: inherit;
            font-size: 0.95rem;
            transition: all 0.2s ease;
            cursor: pointer;
            appearance: none;
            -webkit-appearance: none;
            -moz-appearance: none;
            background-image: url("data:image/svg+xml;utf8,<svg fill='%2364748b' height='24' viewBox='0 0 24 24' width='24' xmlns='http://www.w3.org/2000/svg'><path d='M7 10l5 5 5-5z'/><path d='M0 0h24v24H0z' fill='none'/></svg>");
            background-repeat: no-repeat;
            background-position: right 14px center;
            background-size: 20px;
        }
        .form-group select:focus {
            outline: none;
            border-color: rgba(220, 38, 38, 0.4);
            box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.1);
        }
    </style>
</head>
<body>

    <!-- SIDEBAR -->
    <?php $menu_activo = 'afiliados'; include __DIR__ . '/_sidebar.php'; ?>

    <div class="wrapper">
        <!-- HEADER -->
        <header>
            <div class="profile-container" id="profileDropdownTrigger">
                <div class="user-trigger">
                    <div class="avatar-initials">
                        <?php 
                        $nombre = $_SESSION['nombre'] ?? 'A';
                        echo strtoupper(substr($nombre, 0, 2)); 
                        ?>
                    </div>
                    <div class="user-meta">
                        <p class="user-name"><?php echo htmlspecialchars($_SESSION['nombre'] ?? 'Administrador', ENT_QUOTES, 'UTF-8'); ?></p>
                        <p class="user-role"><?php echo htmlspecialchars($_SESSION['correo'] ?? '', ENT_QUOTES, 'UTF-8'); ?></p>
                    </div>
                </div>
                
                <!-- Dropdown Menu -->
                <div class="dropdown-menu" id="profileDropdownMenu">
                    <a href="perfil.php" class="dropdown-item">Mi Perfil</a>
                    <a href="logout.php" class="dropdown-item logout">Cerrar Sesión</a>
                </div>
            </div>
        </header>

        <!-- CONTENIDO PRINCIPAL -->
        <main>
            <div class="header-action">
                <div>
                    <h1 class="section-title">Administración de Afiliados</h1>
                    <p class="section-desc">Crea, edita y gestiona las cuentas de afiliados para el acceso especializado.</p>
                </div>
                <button class="btn-add" id="btnNuevoAfiliado">
                    + Nuevo Afiliado
                </button>
            </div>

            <!-- TABLA DE AFILIADOS -->
            <div class="card" style="padding: 0; overflow-x: auto;">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Nombre Completo</th>
                            <th>Empresa</th>
                            <th>Correo Electrónico</th>
                            <th>Teléfono</th>
                            <th>Dirección</th>
                            <th>Estatus</th>
                            <th style="text-align: right;">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php
                    $num_afiliados = count($afiliados);

                    for($i=0;$i<$num_afiliados;$i++) {
                    ?>
                        <tr>
                            <td><?= htmlspecialchars($afiliados[$i]['nombre'] . ' ' . $afiliados[$i]['apellidos']) ?></td>

                            <td><?= htmlspecialchars($afiliados[$i]['empresa']) ?></td>

                            <td><?= htmlspecialchars($afiliados[$i]['correo']) ?></td>

                            <td><?= htmlspecialchars($afiliados[$i]['telefono']) ?></td>

                            <td><?= htmlspecialchars($afiliados[$i]['direccion']) ?></td>

                            <td>
                                <?php
                                switch ((int)$afiliados[$i]['estatus']) {

                                    case 0:
                                        echo "Pendiente correo";
                                        break;

                                    case 1:
                                        echo "Activo";
                                        break;

                                    case 2:
                                        echo "Pendiente revisión";
                                        break;

                                    case 3:
                                        echo "Rechazado";
                                        break;
                                }
                                ?>
                            </td>

                            <td>
                                <div class="action-buttons">

                                    <?php if ((int)$afiliados[$i]['estatus'] === 2): ?>

                                        <button
                                            class="btn-action-edit"
                                            onclick="aprobarAfiliado(<?= $afiliados[$i]['id_afiliado'] ?>)">
                                            Aprobar
                                        </button>

                                        <button
                                            class="btn-action-delete"
                                            onclick="rechazarAfiliado(<?= $afiliados[$i]['id_afiliado'] ?>)">
                                            Rechazar
                                        </button>

                                    <?php else: ?>

                                        <button
                                            class="btn-action-edit"
                                            onclick="editarAfiliado(<?= $afiliados[$i]['id_afiliado'] ?>)">
                                            Editar
                                        </button>

                                        <button
                                            class="btn-action-delete"
                                            onclick="eliminarAfiliado(<?= $afiliados[$i]['id_afiliado'] ?>)">
                                            Eliminar
                                        </button>

                                    <?php endif; ?>

                                </div>
                            </td>
                        </tr>

                    <?php
                    }
                    ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>

    <!-- MODAL DE FORMULARIO -->
    <div id="afiliadoModal" class="modal">
        <div class="modal-content">
            <span class="close-modal" id="closeModalBtn">&times;</span>
            <h3 class="modal-title" id="modalTitle">Nuevo Afiliado</h3>
            
            <form id="afiliadoForm">
                <input type="hidden" name="action" value="guardar_afiliado">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                <input type="hidden" name="id_afiliado" id="c_afiliado" value="0">
                
                <div class="form-grid">
                    <div class="form-group">
                        <label for="nombre">Nombre *</label>
                        <input type="text" name="nombre" id="c_nombre_afiliado">
                    </div>
                    
                    <div class="form-group">
                        <label for="apellidos">Apellidos *</label>
                        <input type="text" name="apellidos" id="c_apellidos_afiliado">
                    </div>
                    
                    <div class="form-group">
                        <label for="empresa">Empresa *</label>
                        <input type="text" name="empresa" id="c_empresa_afiliado">
                    </div>
                    
                    <div class="form-group">
                        <label for="telefono">Teléfono</label>
                        <input type="text" name="telefono" id="c_telefono_afiliado">
                    </div>
                    
                    <div class="form-group full-width">
                        <label for="direccion">Dirección</label>
                        <input type="text" name="direccion" id="c_direccion_afiliado">
                    </div>
                    
                    <div class="form-group">
                        <label for="correo">Correo Electrónico *</label>
                        <input type="email" name="correo" id="c_correo_afiliado">
                    </div>
                    
                    <div class="form-group">
                        <label for="password">Contraseña <span id="pwdRequiredMark">*</span></label>
                        <input type="password" name="password" id="c_password_afiliado">
                        <small style="color: var(--text-muted); font-size: 0.75rem; display: block; margin-top: 4px;" id="pwdHelpText"></small>
                    </div>
                    
                    <div class="form-group full-width">
                        <label for="estatus">Estatus *</label>
                        <select name="estatus" id="c_estatus_afiliado">
                            <option value="1">Activo</option>
                            <option value="0">Inactivo</option>
                            
                        </select>
                    </div>
                </div>
                
                <div style="display: flex; justify-content: flex-end; gap: 12px; margin-top: 24px;">
                    <button type="button" class="btn-secondary" id="btnCancelar" style="background: #f1f5f9; color: #475569; border: 1px solid #cbd5e1; border-radius: 12px; padding: 10px 20px; font-weight: 500; cursor: pointer;">Cancelar</button>
                    <button type="submit" class="btn-submit" style="margin-top: 0; padding: 10px 25px;">Guardar Afiliado</button>
                </div>
            </form>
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

        // Modales y CRUD
        const modal = document.getElementById('afiliadoModal');
        const btnNuevo = document.getElementById('btnNuevoAfiliado');
        const btnClose = document.getElementById('closeModalBtn');
        const btnCancelar = document.getElementById('btnCancelar');
        const form = document.getElementById('afiliadoForm');
        
        const c_id_afiliado = document.getElementById('c_afiliado');
        const c_nombre_afiliado = document.getElementById('c_nombre_afiliado');
        const c_apellidos_afiliado = document.getElementById('c_apellidos_afiliado');
        const c_empresa_afiliado = document.getElementById('c_empresa_afiliado');
        const c_telefono_afiliado = document.getElementById('c_telefono_afiliado');
        const c_direccion_afiliado = document.getElementById('c_direccion_afiliado');
        const c_correo_afiliado = document.getElementById('c_correo_afiliado');
        const c_password_afiliado = document.getElementById('c_password_afiliado');
        const c_estatus_afiliado = document.getElementById('c_estatus_afiliado');
        
        const modalTitle = document.getElementById('modalTitle');
        const pwdRequiredMark = document.getElementById('pwdRequiredMark');
        const pwdHelpText = document.getElementById('pwdHelpText');

        // Abrir modal para Nuevo Afiliado
        btnNuevo.addEventListener('click', () => {
            form.reset();
            c_id_afiliado.value = '0';
            modalTitle.textContent = 'Nuevo Afiliado';
            pwdRequiredMark.style.display = 'inline';
            c_password_afiliado.required = true;
            pwdHelpText.textContent = '';
            modal.style.display = 'block';
        });

        // Cerrar modal
        function closeModal() {
            modal.style.display = 'none';
        }
        btnClose.addEventListener('click', closeModal);
        btnCancelar.addEventListener('click', closeModal);
        window.addEventListener('click', (e) => {
            if (e.target === modal) {
                closeModal();
            }
        });

        // Guardar Afiliado
        form.addEventListener('submit', (e) => { 
            e.preventDefault();
            const formData = new FormData(form);

            fetch('afiliados', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    alert(data.message);
                    closeModal();
                    location.reload();
                } else {
                    alert(data.message);
                }
            })
            .catch(err => {
                console.error(err);
                alert('Error al guardar el afiliado.');
            });
        });

        // Editar Afiliado
        window.editarAfiliado = function(id_afiliado) {

            const formData = new FormData();
            formData.append('action', 'obtener_afiliado');
            formData.append('id_afiliado', id_afiliado);
            formData.append('csrf_token', '<?php echo $csrf_token; ?>');

            console.log([...formData.entries()]);

            fetch('afiliados', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {

                if(data.success){

                    const af = data.afiliado;

                    c_id_afiliado.value = af.id_afiliado;
                    c_nombre_afiliado.value = af.nombre;
                    c_apellidos_afiliado.value = af.apellidos;
                    c_empresa_afiliado.value = af.empresa;
                    c_telefono_afiliado.value = af.telefono;
                    c_direccion_afiliado.value = af.direccion;
                    c_correo_afiliado.value = af.correo;
                    c_estatus_afiliado.value = af.estatus;

                    modalTitle.textContent = "Editar Afiliado";

                    pwdRequiredMark.style.display = "none";
                    c_password_afiliado.required = false;
                    c_password_afiliado.value = "";

                    pwdHelpText.textContent = "Deja la contraseña vacía si no deseas cambiarla.";

                    modal.style.display = "block";

                }else{
                    alert(data.message);
                }

            })
            .catch(err=>{
                console.error(err);
                alert("Error al obtener los datos del afiliado.");
            });

        }
        // Eliminar Afiliado
        window.eliminarAfiliado = function(id_afiliado) {
            if (confirm('¿Estás seguro de que deseas eliminar este afiliado? Esta acción no se puede deshacer.')) {
                const formData = new FormData();
                formData.append('action', 'eliminar_afiliado');
                formData.append('id_afiliado', id_afiliado);
                formData.append('csrf_token', '<?php echo $csrf_token; ?>');

                fetch('afiliados', {
                    method: 'POST',
                    body: formData
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        alert(data.message);
                        location.reload();
                    } else {
                        alert(data.message);
                    }
                })
                .catch(err => {
                    console.error(err);
                    alert('Error al intentar eliminar al afiliado.');
                });
            }
        }
        

                // Aprobar Afiliado
        window.aprobarAfiliado = function(id_afiliado){

            if(!confirm("¿Deseas aprobar esta solicitud de afiliado?")){
                return;
            }

            const formData = new FormData();
            formData.append("action","aprobar_afiliado");
            formData.append("id_afiliado",id_afiliado);
            formData.append("csrf_token","<?php echo $csrf_token; ?>");

            fetch("afiliados",{
                method:"POST",
                body:formData
            })
            .then(res=>res.json())
            .then(data=>{

                if(data.success){
                    alert(data.message);
                    location.reload();
                }else{
                    alert(data.message);
                }

            })
            .catch(err=>{
                console.error(err);
                alert("Error al aprobar el afiliado.");
            });

        }

        // Rechazar Afiliado
        window.rechazarAfiliado = function(id_afiliado){

            if(!confirm("¿Deseas rechazar esta solicitud de afiliado?")){
                return;
            }

            const formData = new FormData();
            formData.append("action","rechazar_afiliado");
            formData.append("id_afiliado",id_afiliado);
            formData.append("csrf_token","<?php echo $csrf_token; ?>");

            fetch("afiliados",{
                method:"POST",
                body:formData
            })
            .then(res=>res.json())
            .then(data=>{

                if(data.success){
                    alert(data.message);
                    location.reload();
                }else{
                    alert(data.message);
                }

            })
            .catch(err=>{
                console.error(err);
                alert("Error al rechazar el afiliado.");
            });

        }

        // Auxiliar para escapar HTML
        function escapeHtml(str) {
            if (!str) return '';
            return str
                .replace(/&/g, "&amp;")
                .replace(/</g, "&lt;")
                .replace(/>/g, "&gt;")
                .replace(/"/g, "&quot;")
                .replace(/'/g, "&#039;");
        }
    </script>
</body>
</html>
