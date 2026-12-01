<?php


if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/sesion_afiliado.php'; // valida $_SESSION['id_afiliado'], redirige a login si no existe
require_once __DIR__ . '/../core/configuracion.inc.php';

$crud = new Crud();

$res = $crud->select("COUNT(*) as total")->from("paquetes")->execute();
$total_paquetes = (int)($crud->listar($res)[0]['total'] ?? 0);

$nombre_afiliado = $_SESSION['nombre_afiliado'] ?? 'Afiliado';
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Panel de Afiliado - Todo Viajes</title>
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600&family=Montserrat:wght@600;700&display=swap" rel="stylesheet">
</head>
<body class="bg-[#fbf9f8] min-h-screen">

<aside class="fixed top-0 left-0 h-full w-64 bg-white border-r border-[#E5E5E5] p-6 hidden md:block">
    <h2 class="text-xl font-bold text-[#bb0114] mb-8">Todo Viajes</h2>
    <nav class="space-y-1">
        <a href="dashboard.php" class="block px-4 py-3 rounded-xl font-medium bg-[#bb0114] text-white">Inicio</a>
        <a href="perfil.php" class="block px-4 py-3 rounded-xl font-medium text-[#5f5e5e] hover:bg-[#f0eded]">Mi Perfil</a>
        <a href="paquetes.php" class="block px-4 py-3 rounded-xl font-medium text-[#5f5e5e] hover:bg-[#f0eded]">Paquetes Disponibles</a>
        <a href="logout.php" class="block px-4 py-3 rounded-xl font-medium text-[#5f5e5e] hover:bg-[#f0eded] mt-8">Cerrar Sesión</a>
    </nav>
</aside>

<div class="md:ml-64 p-6 md:p-10">
    <h1 class="text-2xl font-bold text-[#1b1c1c] mb-2">Hola, <?php echo htmlspecialchars($nombre_afiliado, ENT_QUOTES, 'UTF-8'); ?> 👋</h1>
    <p class="text-[#5f5e5e] mb-8">Este es tu panel de afiliado. Aquí puedes consultar tus datos y los paquetes disponibles.</p>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="bg-white rounded-2xl shadow p-6 border border-[#E5E5E5]">
            <p class="text-sm text-[#5f5e5e] mb-1">Paquetes disponibles</p>
            <p class="text-3xl font-bold text-[#bb0114]"><?php echo $total_paquetes; ?></p>
            <a href="paquetes.php" class="text-sm text-[#bb0114] font-semibold hover:underline mt-2 inline-block">Ver paquetes →</a>
        </div>
        <div class="bg-white rounded-2xl shadow p-6 border border-[#E5E5E5]">
            <p class="text-sm text-[#5f5e5e] mb-1">Tu cuenta</p>
            <p class="text-lg font-semibold text-[#1b1c1c]">Aprobada y activa</p>
            <a href="perfil.php" class="text-sm text-[#bb0114] font-semibold hover:underline mt-2 inline-block">Ver mi perfil →</a>
        </div>
        <div class="bg-white rounded-2xl shadow p-6 border border-[#E5E5E5]">
            <p class="text-sm text-[#5f5e5e] mb-1">Soporte</p>
            <p class="text-lg font-semibold text-[#1b1c1c]">¿Necesitas ayuda?</p>
            <a href="mailto:correo@example.com" class="text-sm text-[#bb0114] font-semibold hover:underline mt-2 inline-block">Contactar soporte →</a>
        </div>
    </div>
</div>

</body>
</html>
