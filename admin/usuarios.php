<?php
declare(strict_types=1);

require_once __DIR__ . '/../core/configuracion.inc.php';

// Validar que el administrador esté logueado
Helper::validar_admin();

$crud = new Crud();
$id_usuario_logueado = $_SESSION['id_usuario'];

// Manejar el acceso por contraseña
if (isset($_POST['password_acceso'])) {
    if ($_POST['password_acceso'] === 'ImacopTour') {
        $_SESSION['usuarios_acceso_permitido'] = true;
        header("Location: usuarios");
        exit;
    } else {
        $error_acceso = "Contraseña incorrecta. Acceso denegado.";
    }
}

// Si no tiene permiso de acceso, mostrar pantalla de bloqueo
$acceso_permitido = $_SESSION['usuarios_acceso_permitido'] ?? false;

// Procesar acciones de Usuarios vía AJAX (POST)
if ($acceso_permitido && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    // Validar token CSRF
    $token_post = $_POST['csrf_token'] ?? '';
    $token_session = $_SESSION['csrf_token'] ?? '';
    if (empty($token_post) || $token_post !== $token_session) {
        echo json_encode(['success' => false, 'message' => 'Error de seguridad (CSRF). Por favor recarga la página e intenta de nuevo.']);
        exit;
    }
    
    $action = $_POST['action'];
    
    if ($action === 'obtener_usuarios') {
        $res = $crud->select("id_usuario", "nombres", "apellidos", "correo", "estatus", "fecha_creacion")
                    ->from("usuarios")
                    ->order("id_usuario DESC")
                    ->execute();
        $usuarios_list = $crud->listar($res);
        echo json_encode(['success' => true, 'usuarios' => $usuarios_list]);
        exit;
    }
    
    if ($action === 'obtener_usuario') {
        $id_u = (int)($_POST['id_usuario'] ?? 0);
        $res = $crud->select("id_usuario", "nombres", "apellidos", "correo", "estatus")
                    ->from("usuarios")
                    ->where("id_usuario = '{$id_u}'")
                    ->execute();
        $usuario_data = $crud->listar($res);
        
        if (empty($usuario_data)) {
            echo json_encode(['success' => false, 'message' => 'El usuario no existe.']);
            exit;
        }
        
        echo json_encode(['success' => true, 'usuario' => $usuario_data[0]]);
        exit;
    }
    
    if ($action === 'guardar_usuario') {
        $id_usuario = (int)($_POST['id_usuario'] ?? 0);
        $nombres = $crud->safe(trim($_POST['nombres'] ?? ''));
        $apellidos = $crud->safe(trim($_POST['apellidos'] ?? ''));
        $correo = $crud->safe(trim($_POST['correo'] ?? ''));
        $password = trim($_POST['password'] ?? '');
        $estatus = $_POST['estatus'] === '0' ? '0' : '1';
        
        if (empty($nombres) || empty($apellidos) || empty($correo)) {
            echo json_encode(['success' => false, 'message' => 'Nombres, apellidos y correo son campos obligatorios.']);
            exit;
        }
        
        // Validar si el correo ya está registrado por otro usuario
        $check_res = $crud->select("id_usuario")->from("usuarios")->where("correo = '{$correo}'", "id_usuario <> '{$id_usuario}'")->execute();
        $check_data = $crud->listar($check_res);
        if (!empty($check_data)) {
            echo json_encode(['success' => false, 'message' => 'El correo electrónico ya se encuentra registrado.']);
            exit;
        }
        
        if ($id_usuario > 0) {
            // Actualizar
            $crud_act = new Crud();
            $set_fields = [
                "nombres = '{$nombres}'",
                "apellidos = '{$apellidos}'",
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
            
            $crud_act->update("usuarios")
                     ->set(...$set_fields)
                     ->where("id_usuario = '{$id_usuario}'")
                     ->execute();
        } else {
            // Insertar
            if (empty($password)) {
                echo json_encode(['success' => false, 'message' => 'La contraseña es obligatoria para nuevos usuarios.']);
                exit;
            }
            if (strlen($password) < 6) {
                echo json_encode(['success' => false, 'message' => 'La contraseña debe tener al menos 6 caracteres.']);
                exit;
            }
            
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $crud_ins = new Crud();
            $crud_ins->insert("usuarios")
                     ->columns("nombres", "apellidos", "correo", "password", "estatus")
                     ->values("'{$nombres}'", "'{$apellidos}'", "'{$correo}'", "'{$password_hash}'", "'{$estatus}'")
                     ->execute();
        }
        
        echo json_encode(['success' => true, 'message' => 'Usuario guardado correctamente.']);
        exit;
    }
    
    if ($action === 'eliminar_usuario') {
        $id_u = (int)($_POST['id_usuario'] ?? 0);
        
        if ($id_u === (int)$id_usuario_logueado) {
            echo json_encode(['success' => false, 'message' => 'No puedes eliminar tu propio usuario activo del sistema.']);
            exit;
        }
        
        $crud_del = new Crud();
        $crud_del->delete()->from("usuarios")->where("id_usuario = '{$id_u}'")->execute();
        echo json_encode(['success' => true, 'message' => 'Usuario eliminado correctamente.']);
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
    <title>Administración de Usuarios - Todo Viajes</title>
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Outfit:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=block" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style_dashboard_paquete.css">
</head>
<body>

    <?php if (!$acceso_permitido): ?>
        <!-- PANTALLA DE ACCESO PROTEGIDO -->
        <div style="display: flex; align-items: center; justify-content: center; min-height: 100vh; width: 100%; background: #f8fafc; padding: 20px;">
            <div class="card" style="width: 100%; max-width: 400px; text-align: center;">
                <h2 style="font-family: 'Outfit', sans-serif; font-size: 1.5rem; font-weight: 800; margin-bottom: 8px;">Área Protegida</h2>
                <p style="color: var(--text-muted); font-size: 0.9rem; margin-bottom: 24px;">Ingresa la contraseña de seguridad para acceder al módulo de creación de usuarios.</p>
                
                <?php if (isset($error_acceso)): ?>
                    <div class="toast-msg toast-error" style="display: block; margin-bottom: 16px;"><?php echo $error_acceso; ?></div>
                <?php endif; ?>
                
                <form method="POST" action="usuarios">
                    <div class="form-group">
                        <label for="password_acceso">Contraseña de Acceso</label>
                        <input type="password" name="password_acceso" id="password_acceso" required placeholder="Contraseña de seguridad" style="text-align: center;">
                    </div>
                    <button type="submit" class="btn-submit" style="width: 100%; margin-top: 8px;">Desbloquear Sección</button>
                </form>
            </div>
        </div>
    <?php else: ?>
        <!-- SIDEBAR -->
    <?php $menu_activo = 'usuarios'; include __DIR__ . '/_sidebar.php'; ?>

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
                        <h1 class="section-title">Administración de Usuarios</h1>
                        <p class="section-desc">Crea y gestiona cuentas de usuarios administradores del sistema.</p>
                    </div>
                    <button class="btn-add" onclick="openUserModal()">+ Agregar Usuario</button>
                </div>

                <div class="card">
                    <div class="table-wrapper">
                        <table>
                            <thead>
                                <tr>
                                    <th>Nombre Completo</th>
                                    <th>Correo Electrónico</th>
                                    <th>Fecha de Creación</th>
                                    <th>Estatus</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody id="usersTableBody">
                                <tr>
                                    <td colspan="5" style="text-align: center; color: var(--text-muted);">Cargando usuarios del sistema...</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </main>
        </div>

        <!-- MODAL DE USUARIOS -->
        <div class="modal" id="userModal">
            <div class="modal-content">
                <div class="modal-header">
                    <h3 class="modal-title" id="userModalTitle">Crear Cuenta de Usuario</h3>
                    <button class="modal-close" onclick="closeUserModal()">&times;</button>
                </div>
                <div class="modal-body">
                    <form id="formUser" onsubmit="event.preventDefault(); submitUser();">
                        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                        <input type="hidden" id="user_id" name="id_usuario" value="0">
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="user_nombres">Nombres *</label>
                                <input type="text" id="user_nombres" name="nombres" required placeholder="Nombres del usuario">
                            </div>
                            <div class="form-group">
                                <label for="user_apellidos">Apellidos *</label>
                                <input type="text" id="user_apellidos" name="apellidos" required placeholder="Apellidos del usuario">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="user_correo">Correo Electrónico *</label>
                            <input type="email" id="user_correo" name="correo" required placeholder="correo@example.com">
                        </div>
                        
                        <div class="form-group">
                            <label for="user_password" id="user_password_label">Contraseña *</label>
                            <input type="password" id="user_password" name="password" placeholder="Mínimo 6 caracteres">
                            <small id="user_password_help" style="color: var(--text-muted); font-size: 0.75rem; margin-top: 4px; display: block;"></small>
                        </div>

                        <div class="form-group">
                            <label for="user_estatus">Estatus *</label>
                            <select id="user_estatus" name="estatus" required style="width: 100%; padding: 12px; border: 1px solid var(--border-color); border-radius: 8px; font-family: inherit; font-size: 0.95rem;">
                                <option value="1">Activo</option>
                                <option value="0">Inactivo</option>
                            </select>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button class="btn-secondary" onclick="closeUserModal()">Cancelar</button>
                    <button class="btn-submit" type="submit" form="formUser" style="margin: 0;">Guardar Usuario</button>
                </div>
            </div>
        </div>

        <!-- JAVASCRIPT -->
        <script>
            // Dropdown Perfil
            const profileTrigger = document.getElementById('profileDropdownTrigger');
            const dropdownMenu = document.getElementById('profileDropdownMenu');

            if (profileTrigger && dropdownMenu) {
                profileTrigger.addEventListener('click', (e) => {
                    e.stopPropagation();
                    dropdownMenu.classList.toggle('show');
                });

                document.addEventListener('click', () => {
                    dropdownMenu.classList.remove('show');
                });
            }

            // AJAX CRUD
            function loadUsers() {
                const csrfToken = document.querySelector('input[name="csrf_token"]').value;
                const formData = new FormData();
                formData.append('action', 'obtener_usuarios');
                formData.append('csrf_token', csrfToken);

                fetch('usuarios', { method: 'POST', body: formData })
                .then(response => response.json())
                .then(data => {
                    if (data.success) renderUsersTable(data.usuarios);
                    else console.error(data.message);
                })
                .catch(err => console.error(err));
            }

            function renderUsersTable(users) {
                const tbody = document.getElementById('usersTableBody');
                if (!tbody) return;
                
                if (users.length === 0) {
                    tbody.innerHTML = `<tr><td colspan="5" style="text-align: center; color: var(--text-muted);">No hay usuarios registrados.</td></tr>`;
                    return;
                }

                let html = '';
                users.forEach(u => {
                    const estatusText = u.estatus == 1 ? '<span class="badge badge-so">Activo</span>' : '<span class="badge" style="color: #dc2626; background: rgba(220, 38, 38, 0.08);">Inactivo</span>';
                    
                    html += `
                        <tr>
                            <td><strong>${u.nombres} ${u.apellidos}</strong></td>
                            <td>${u.correo}</td>
                            <td class="text-muted">${u.fecha_creacion}</td>
                            <td>${estatusText}</td>
                            <td>
                                <div class="action-buttons">
                                    <button class="btn-action-edit" onclick="editUser(${u.id_usuario})">Editar</button>
                                    <button class="btn-action-delete" onclick="deleteUser(${u.id_usuario})">Eliminar</button>
                                </div>
                            </td>
                        </tr>
                    `;
                });
                tbody.innerHTML = html;
            }

            const userModal = document.getElementById('userModal');

            function openUserModal() {
                document.getElementById('formUser').reset();
                document.getElementById('user_id').value = '0';
                document.getElementById('user_password').required = true;
                document.getElementById('user_password_label').innerText = 'Contraseña *';
                document.getElementById('user_password_help').innerText = '';
                document.getElementById('userModalTitle').innerText = 'Crear Cuenta de Usuario';
                userModal.classList.add('show');
            }

            function closeUserModal() {
                userModal.classList.remove('show');
            }

            function editUser(id) {
                const csrfToken = document.querySelector('input[name="csrf_token"]').value;
                const formData = new FormData();
                formData.append('action', 'obtener_usuario');
                formData.append('csrf_token', csrfToken);
                formData.append('id_usuario', id);

                fetch('usuarios', { method: 'POST', body: formData })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const u = data.usuario;
                        document.getElementById('user_id').value = u.id_usuario;
                        document.getElementById('user_nombres').value = u.nombres;
                        document.getElementById('user_apellidos').value = u.apellidos;
                        document.getElementById('user_correo').value = u.correo;
                        document.getElementById('user_estatus').value = u.estatus;
                        
                        document.getElementById('user_password').required = false; // No requerida al editar
                        document.getElementById('user_password_label').innerText = 'Cambiar Contraseña';
                        document.getElementById('user_password_help').innerText = 'Deja este campo vacío si no deseas modificar la contraseña actual.';
                        
                        document.getElementById('userModalTitle').innerText = 'Editar Cuenta de Usuario';
                        userModal.classList.add('show');
                    } else alert(data.message);
                })
                .catch(err => console.error(err));
            }

            function submitUser() {
                const form = document.getElementById('formUser');
                const formData = new FormData(form);
                formData.append('action', 'guardar_usuario');

                fetch('usuarios', { method: 'POST', body: formData })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert(data.message);
                        closeUserModal();
                        loadUsers();
                    } else alert(data.message);
                })
                .catch(err => {
                    console.error(err);
                    alert('Ocurrió un error al guardar el usuario.');
                });
            }

            function deleteUser(id) {
                if (!confirm('¿Estás seguro de eliminar este usuario administrador?')) return;
                const csrfToken = document.querySelector('input[name="csrf_token"]').value;
                const formData = new FormData();
                formData.append('action', 'eliminar_usuario');
                formData.append('csrf_token', csrfToken);
                formData.append('id_usuario', id);

                fetch('usuarios', { method: 'POST', body: formData })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert(data.message);
                        loadUsers();
                    } else alert(data.message);
                })
                .catch(err => console.error(err));
            }

            document.addEventListener('DOMContentLoaded', () => {
                loadUsers();
            });
        </script>
    <?php endif; ?>
</body>
</html>
