<?php
declare(strict_types=1);

/**
 * ajax/enviar_contacto.php
 *
 * Procesa el formulario de la página contacto-directo.php.
 * Request:  POST nombre, correo, telefono, mensaje, agencia (opcional), sitio_web (honeypot)
 * Response: { success: true } | { success: false, message: "..." }
 */

require_once __DIR__ . '/../core/configuracion.inc.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Método no permitido.']);
    exit;
}

// Honeypot: los bots suelen rellenar todos los campos, incluido este,
// que para una persona real está oculto por CSS.
if (!empty($_POST['sitio_web'] ?? '')) {
    // Respondemos "éxito" para no delatar el mecanismo anti-spam al bot.
    echo json_encode(['success' => true]);
    exit;
}

$nombre   = trim((string)($_POST['nombre'] ?? ''));
$correo   = trim((string)($_POST['correo'] ?? ''));
$telefono = trim((string)($_POST['telefono'] ?? ''));
$mensaje  = trim((string)($_POST['mensaje'] ?? ''));
$id_agencia = (int)($_POST['agencia'] ?? 0);

if ($nombre === '' || mb_strlen($nombre) > 120) {
    echo json_encode(['success' => false, 'message' => 'El nombre es obligatorio.']);
    exit;
}
if ($correo === '' || !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Ingresa un correo válido.']);
    exit;
}
if ($mensaje === '' || mb_strlen($mensaje) > 2000) {
    echo json_encode(['success' => false, 'message' => 'Escribe tu mensaje (máximo 2000 caracteres).']);
    exit;
}
$telefono = preg_replace('/[^\d+\s()-]/', '', $telefono) ?? '';

// ---------- Nombre de la sucursal seleccionada (opcional) ----------
$nombre_agencia = '';
if ($id_agencia > 0) {
    try {
        $crud = new Crud();
        $res = $crud->select("nombre_comercial")->from("agencias")
            ->where("id_agencia = '{$id_agencia}'")
            ->execute();
        $fila = $crud->listar($res);
        $nombre_agencia = $fila[0]['nombre_comercial'] ?? '';
    } catch (\Throwable $e) {
        $nombre_agencia = '';
    }
}

// ---------- Correo destino: mismo canal general usado en contacto.php ----------
$correo_destino = 'correo@example.com';
try {
    $crud_canal = new Crud();
    $res_canal = $crud_canal->select("*")->from("canales_contacto")->where("tipo = 'email'")->order("orden ASC")->execute();
    $canales_email = $crud_canal->listar($res_canal);
    if (!empty($canales_email[0]['url_link'])) {
        $correo_destino = $canales_email[0]['url_link'];
    }
} catch (\Throwable $e) {
    // Si la consulta falla, se usa el correo de respaldo definido arriba.
}

$nombre_html    = htmlspecialchars($nombre, ENT_QUOTES, 'UTF-8');
$correo_html    = htmlspecialchars($correo, ENT_QUOTES, 'UTF-8');
$telefono_html  = htmlspecialchars($telefono !== '' ? $telefono : 'No proporcionado', ENT_QUOTES, 'UTF-8');
$agencia_html   = htmlspecialchars($nombre_agencia !== '' ? $nombre_agencia : 'No especificada', ENT_QUOTES, 'UTF-8');
$mensaje_html   = nl2br(htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8'));

$asunto = 'Nuevo mensaje de Contacto directo - ' . $nombre;

$cuerpo = "
<html>
<body style='font-family: Arial, sans-serif; line-height: 1.6; color: #1b1c1c;'>
    <h2 style='color: #bb0114;'>Nuevo mensaje desde Contacto directo</h2>
    <p><strong>Nombre:</strong> {$nombre_html}</p>
    <p><strong>Correo:</strong> {$correo_html}</p>
    <p><strong>Teléfono:</strong> {$telefono_html}</p>
    <p><strong>Sucursal de interés:</strong> {$agencia_html}</p>
    <hr style='border: none; border-top: 1px solid #eee;'>
    <p><strong>Mensaje:</strong></p>
    <p>{$mensaje_html}</p>
    <hr style='border: none; border-top: 1px solid #eee; margin-top: 20px;'>
    <small style='color: #777;'>Enviado desde el formulario público de contacto-directo.php el " . date('d/m/Y H:i') . "</small>
</body>
</html>
";

$headers  = "MIME-Version: 1.0\r\n";
$headers .= "Content-type:text/html;charset=UTF-8\r\n";
$headers .= "From: Todo Viajes <correo@example.com>\r\n";
$headers .= "Reply-To: {$nombre} <{$correo}>\r\n";

$enviado = @mail($correo_destino, $asunto, $cuerpo, $headers);

if (!$enviado) {
    error_log('[enviar_contacto] Falló mail() hacia ' . $correo_destino);
    echo json_encode(['success' => false, 'message' => 'No se pudo enviar el mensaje en este momento. Intenta por WhatsApp o llámanos.']);
    exit;
}

echo json_encode(['success' => true]);
