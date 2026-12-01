<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
//declare(strict_types=1);

echo "hola";exit;   
require_once __DIR__ . '/../core/configuracion.inc.php';

// Validar que el administrador esté logueado
//Helper::validar_admin();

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
        $res = $crud->select("*")->from("agencias")->order("id_agencia DESC")->execute();
        $agencias_list = $crud->listar($res);
        echo json_encode(['success' => true, 'agencias' => $agencias_list]);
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
        $nombre_comercial = $crud->safe(trim($_POST['nombre_comercial'] ?? ''));
        $razon_social = !empty($_POST['razon_social']) ? $crud->safe(trim($_POST['razon_social'] ?? '')) : null;
        $rfc = !empty($_POST['rfc']) ? $crud->safe(trim($_POST['rfc'] ?? '')) : null;
        $telefono = !empty($_POST['telefono']) ? $crud->safe(trim($_POST['telefono'] ?? '')) : null;
        $estado = (int)($_POST['estado'] ?? 1);
        
        if (empty($nombre_comercial)) {
            echo json_encode(['success' => false, 'message' => 'El nombre comercial es obligatorio.']);
            exit;
        }
        
        $razon_social_sql = ($razon_social !== null) ? "'{$razon_social}'" : "NULL";
        $rfc_sql = ($rfc !== null) ? "'{$rfc}'" : "NULL";
        $telefono_sql = ($telefono !== null) ? "'{$telefono}'" : "NULL";
        
        if ($id_agencia > 0) {
            $crud->update("agencias")
                 ->set(
                     "nombre_comercial = '{$nombre_comercial}'",
                     "razon_social = {$razon_social_sql}",
                     "rfc = {$rfc_sql}",
                     "telefono = {$telefono_sql}",
                     "estado = '{$estado}'"
                 )
                 ->where("id_agencia = '{$id_agencia}'")
                 ->execute();
        } else {
            $crud->insert("agencias")
                 ->columns("nombre_comercial", "razon_social", "rfc", "telefono", "estado")
                 ->values("'{$nombre_comercial}'", $razon_social_sql, $rfc_sql, $telefono_sql, "'{$estado}'")
                 ->execute();
        }
        
        echo json_encode(['success' => true, 'message' => 'Agencia guardada correctamente.']);
        exit;
    }
    
    if ($action === 'eliminar_agencia') {
        $id_a = (int)($_POST['id_agencia'] ?? 0);
        
        $res_count = $crud->select("COUNT(*) as total")->from("paquetes")->where("id_agencia = '{$id_a}'")->execute();
        $total_pkg = (int)($crud->listar($res_count)[0]['total'] ?? 0);
        
        if ($total_pkg > 0) {
            echo json_encode(['success' => false, 'message' => "No se puede eliminar la agencia porque tiene {$total_pkg} paquete(s) asociado(s)."]);
            exit;
        }
        
        $crud->delete()->from("agencias")->where("id_agencia = '{$id_a}'")->execute();
        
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
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Outfit:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style_dashboard_paquete.css">
</head>
<body>

    <aside>
        <div class="sidebar-header">
            <h2>Todo Viajes</h2>
        </div>
        <ul class="sidebar-menu">
            <li><a class="menu-item" href="dashboard.php">Dashboard</a></li>
            <li><a class="menu-item" href="paquetes.php">Paquetes</a></li>
            <li><a class="menu-item active" href="agencias.php">Agencias</a></li>
            <li><a class="menu-item" href="banners.php">Banners</a></li>
            <li><a class="menu-item" href="usuarios.php">Usuarios</a></li>
        </ul>
    </aside>

    <div class="wrapper">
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
                    <a href="perfil.php" class="dropdown-item">Mi Perfil</a>
                    <a href="logout.php" class="dropdown-item logout">Cerrar Sesión</a>
                </div>
            </div>
        </header>

        <main>
            <div class="header-action">
                <div>
                    <h1 class="section-title">Administración de Agencias</h1>
                    <p class="section-desc">Registra y administra las agencias afiliadas a la plataforma.</p>
                </div>
                <button class="btn-add" onclick="openAgencyModal()">+ Agregar Agencia</button>
            </div>

            <div class="card">
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>Nombre Comercial</th>
                                <th>Razón Social</th>
                                <th>RFC</th>
                                <th>Teléfono</th>
                                <th>Estado</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="agenciesTableBody">
                            <tr>
                                <td colspan="6" style="text-align: center; color: var(--text-muted);">Cargando agencias...</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <div class="modal" id="agencyModal">
        <div class="modal-content">
            <div class="modal-header">
                <h