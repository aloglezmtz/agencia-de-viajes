<?php
declare(strict_types=1);

require_once __DIR__ . '/../core/configuracion.inc.php';

// Validar que el administrador esté logueado
Helper::validar_admin();

$crud = new Crud();
$id_usuario = $_SESSION['id_usuario'];

// Obtener estadísticas rápidas
// 1. Total de usuarios
$res_total_usuarios = $crud->select("COUNT(id_usuario) as total")->from("usuarios")->execute();
$total_usuarios = (int)($crud->listar($res_total_usuarios)[0]['total'] ?? 0);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Todo Viajes</title>
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Outfit:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=block" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style_dashboard_paquete.css">
</head>
<body>

    <!-- SIDEBAR -->
    <?php $menu_activo = 'dashboard'; include __DIR__ . '/_sidebar.php'; ?>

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
            <?php
    // Capturamos qué sección desea ver el usuario (por defecto: dashboard/inicio)
            $vista = $_GET['seccion'] ?? 'inicio';

             switch ($vista) {

                case 'revista':
                     // Cargamos el fragmento limpio sin DOCTYPE
                     include_once 'revista.php'; 
                     break;
                     
                case 'inicio':
                default:
            // Aquí se muestra el contenido por defecto del Panel de Control
            ?>
            <h1 class="section-title">Panel de Control</h1>
            <p class="section-desc">Bienvenido de nuevo al panel administrativo de Todo Viajes.</p>

            <div class="kpi-grid">
                <div class="kpi-card">
                    <p class="kpi-title">Usuarios del Sistema</p>
                    <p class="kpi-value"><?php echo $total_usuarios; ?></p>
               </div
            </div>
            <?php
            break;
}
?>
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
    </script>
</body>
</html>
