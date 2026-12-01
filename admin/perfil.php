 <?php
declare(strict_types=1);

require_once __DIR__ . '/../core/configuracion.inc.php';

// Validar que el administrador esté logueado
Helper::validar_admin();

$crud = new Crud();
$id_usuario = $_SESSION['id_usuario'];

// Procesar el cambio de contraseña vía AJAX (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'cambiar_password') {
    header('Content-Type: application/json');
    
    // Validar token CSRF manual
    $token_post = $_POST['csrf_token'] ?? '';
    $token_session = $_SESSION['csrf_token'] ?? '';
    if (empty($token_post) || $token_post !== $token_session) {
        echo json_encode(['success' => false, 'message' => 'Error de seguridad (CSRF). Por favor recarga la página e intenta de nuevo.']);
        exit;
    }
    
    $pass_actual = trim($_POST['pass_actual'] ?? '');
    $pass_nueva = trim($_POST['pass_nueva'] ?? '');
    $pass_confirm = trim($_POST['pass_confirm'] ?? '');
    
    if (empty($pass_actual) || empty($pass_nueva) || empty($pass_confirm)) {
        echo json_encode(['success' => false, 'message' => 'Todos los campos son obligatorios.']);
        exit;
    }
    
    if ($pass_nueva !== $pass_confirm) {
        echo json_encode(['success' => false, 'message' => 'Las nuevas contraseñas no coinciden.']);
        exit;
    }
    
    if (strlen($pass_nueva) < 6) {
        echo json_encode(['success' => false, 'message' => 'La nueva contraseña debe tener al menos 6 caracteres.']);
        exit;
    }
    
    // Obtener la contraseña actual guardada en BD
    $res_user = $crud->select("password")->from("usuarios")->where("id_usuario = '{$id_usuario}'")->execute();
    $user_data = $crud->listar($res_user);
    
    if (empty($user_data) || !password_verify($pass_actual, $user_data[0]['password'])) {
        echo json_encode(['success' => false, 'message' => 'La contraseña actual es incorrecta.']);
        exit;
    }
    
    // Encriptar y guardar nueva contraseña
    $new_hash = password_hash($pass_nueva, PASSWORD_DEFAULT);
    $crud_update = new Crud();
    $crud_update->update("usuarios")
                ->set("password = '{$new_hash}'")
                ->where("id_usuario = '{$id_usuario}'")
                ->execute();
                
    echo json_encode(['success' => true, 'message' => 'Tu contraseña ha sido actualizada con éxito.']);
    exit;
}

// Obtener últimos 10 accesos del usuario logueado actualmente
$res_mis_accesos = $crud->select("fecha_acceso", "ip", "navegador", "so")
                        ->from("registro_de_accesos")
                        ->where("id_usuario = '{$id_usuario}'")
                        ->order("fecha_acceso DESC")
                        ->limit(0, 10)
                        ->execute();
$mis_accesos = $crud->listar($res_mis_accesos);

// Generar token CSRF para formularios
$csrf_token = Helper::get_csrf_token();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi Perfil - Todo Viajes</title>
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Outfit:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=block" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style_dashboard_paquete.css">
</head>
<body>

    <!-- SIDEBAR -->
    <?php $menu_activo = 'perfil'; include __DIR__ . '/_sidebar.php'; ?>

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
            <h1 class="section-title">Mi Perfil</h1>
            <p class="section-desc">Gestiona tu información personal, seguridad y auditoría de accesos.</p>
            
            <div class="profile-grid">
                <!-- Cambiar Contraseña -->
                <div class="card">
                    <h3 class="card-title">Seguridad y Acceso</h3>
                    
                    <div class="toast-msg toast-success" id="pwdSuccessToast">Contraseña actualizada correctamente.</div>
                    <div class="toast-msg toast-error" id="pwdErrorToast"></div>

                    <form id="formChangePassword" onsubmit="event.preventDefault(); submitPasswordChange();">
                        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                        
                        <div class="form-group">
                            <label for="pass_actual">Contraseña Actual</label>
                            <input type="password" id="pass_actual" required placeholder="Ingresa tu contraseña actual">
                        </div>
                        
                        <div class="form-group">
                            <label for="pass_nueva">Nueva Contraseña</label>
                            <input type="password" id="pass_nueva" required placeholder="Mínimo 6 caracteres">
                        </div>
                        
                        <div class="form-group">
                            <label for="pass_confirm">Confirmar Nueva Contraseña</label>
                            <input type="password" id="pass_confirm" required placeholder="Repite la nueva contraseña">
                        </div>

                        <button type="submit" class="btn-submit">Actualizar Contraseña</button>
                    </form>
                </div>

                <!-- Últimos Accesos de este Usuario -->
                <div class="card">
                    <h3 class="card-title">Mis Últimos 10 Accesos</h3>
                    <div class="table-wrapper">
                        <table>
                            <thead>
                                <tr>
                                    <th>IP</th>
                                    <th>Navegador</th>
                                    <th>SO</th>
                                    <th>Fecha y Hora</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($mis_accesos)): ?>
                                    <tr>
                                        <td colspan="4" style="text-align: center; color: var(--text-muted);">No tienes accesos registrados.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($mis_accesos as $acceso): ?>
                                        <tr>
                                            <td><span style="color: var(--accent-red); font-weight: 500;"><?php echo htmlspecialchars($acceso['ip'] ?? 'N/A', ENT_QUOTES, 'UTF-8'); ?></span></td>
                                            <td><span class="badge badge-browser"><?php echo htmlspecialchars($acceso['navegador'] ?? 'N/A', ENT_QUOTES, 'UTF-8'); ?></span></td>
                                            <td><span class="badge badge-so"><?php echo htmlspecialchars($acceso['so'] ?? 'N/A', ENT_QUOTES, 'UTF-8'); ?></span></td>
                                            <td class="text-muted"><?php echo htmlspecialchars($acceso['fecha_acceso'] ?? 'N/A', ENT_QUOTES, 'UTF-8'); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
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

        // Cambio de Contraseña vía AJAX
        function submitPasswordChange() {
            const passActual = document.getElementById('pass_actual').value;
            const passNueva = document.getElementById('pass_nueva').value;
            const passConfirm = document.getElementById('pass_confirm').value;
            const csrfToken = document.querySelector('input[name="csrf_token"]').value;

            const successToast = document.getElementById('pwdSuccessToast');
            const errorToast = document.getElementById('pwdErrorToast');

            successToast.style.display = 'none';
            errorToast.style.display = 'none';

            const formData = new FormData();
            formData.append('action', 'cambiar_password');
            formData.append('csrf_token', csrfToken);
            formData.append('pass_actual', passActual);
            formData.append('pass_nueva', passNueva);
            formData.append('pass_confirm', passConfirm);

            fetch('perfil', { method: 'POST', body: formData })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    successToast.innerText = data.message;
                    successToast.style.display = 'block';
                    document.getElementById('formChangePassword').reset();
                } else {
                    errorToast.innerText = data.message;
                    errorToast.style.display = 'block';
                }
            })
            .catch(error => {
                errorToast.innerText = 'Ocurrió un error inesperado al procesar la solicitud.';
                errorToast.style.display = 'block';
            });
        }
    </script>
</body>
</html>
