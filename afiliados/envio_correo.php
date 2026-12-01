<?php
function enviarCorreoVerificacion(string $correo, string $nombre, string $token): bool {
    $protocolo = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https://" : "http://";
    $enlace = $protocolo . $_SERVER['HTTP_HOST'] . "/afiliados/verificar.php?token=" . $token;
    
    $asunto = "Confirma tu cuenta de Afiliado - Todo Viajes";
    
    $mensaje = "
    <html>
    <head>
        <title>Confirmación de Correo</title>
    </head>
    <body style='font-family: Arial, sans-serif; line-height: 1.6; color: #333;'>
        <h2 style='color: #007bff;'>¡Hola, $nombre!</h2>
        <p>Gracias por registrarte en el programa de Afiliados de Todo Viajes.</p>
        <p>Para continuar, es necesario verificar que esta dirección de correo electrónico te pertenece:</p>
        <p style='margin: 30px 0;'>
            <a href='$enlace' style='background-color: #007bff; color: white; padding: 12px 20px; text-decoration: none; border-radius: 5px; font-weight: bold;'>Confirmar Correo Electrónico</a>
        </p>
        <p>Si el botón no funciona, copia y pega el siguiente enlace en tu navegador:</p>
        <p><a href='$enlace'>$enlace</a></p>
        <hr style='border: none; border-top: 1px solid #eee; margin-top: 30px;'>
        <small style='color: #777;'>Una vez confirmado, tu registro pasará a revisión de nuestro equipo administrativo para su activación final.</small>
    </body>
    </html>
    ";

    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= "From: Todo Viajes <correo@example.com>" . "\r\n";

    return mail($correo, $asunto, $mensaje, $headers);
}

function enviarCorreoAprobacion(string $correo, string $nombre): bool {
    $protocolo = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https://" : "http://";
    $enlace = $protocolo . $_SERVER['HTTP_HOST'] . "/afiliados/login_afiliados.php";
    
    $asunto = "¡Cuenta de Afiliado Activada! - Todo Viajes";
    
    $mensaje = "
    <html>
    <body style='font-family: Arial, sans-serif; line-height: 1.6; color: #333;'>
        <h2 style='color: #28a745;'>¡Felicidades, $nombre!</h2>
        <p>Tu solicitud de afiliación ha sido revisada y aprobada de manera exitosa por nuestro equipo administrativo.</p>
        <p>Ya puedes acceder a tu panel de control para consultar las tarifas preferenciales y paquetes disponibles.</p>
        <p style='margin: 30px 0;'>
            <a href='$enlace' style='background-color: #28a745; color: white; padding: 12px 20px; text-decoration: none; border-radius: 5px; font-weight: bold;'>Iniciar Sesión</a>
        </p>
        <p>Si tienes alguna duda, ponte en contacto con tu asesor asignado.</p>
    </body>
    </html>
    ";

    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= "From: Todo Viajes <correo@example.com>" . "\r\n";

    return mail($correo, $asunto, $mensaje, $headers);
}
function enviarCorreoSolicitudAfiliado(string $nombre, string $correo): bool {

    // Cambia este correo por el correo real del administrador
    $correo_admin = "correo@example.com";

    $asunto = "Nueva solicitud de afiliado pendiente de revisión - Todo Viajes";

    $mensaje = "
    <html>
    <body style='font-family: Arial, sans-serif; line-height: 1.6; color: #333;'>

        <h2 style='color:#007bff;'>Nueva solicitud de afiliado</h2>

        <p>Un nuevo afiliado ha confirmado su correo electrónico.</p>

        <p><strong>Datos del afiliado:</strong></p>

        <ul>
            <li><strong>Nombre:</strong> $nombre</li>
            <li><strong>Correo:</strong> $correo</li>
        </ul>

        <p>
            La solicitud se encuentra pendiente de revisión 
            desde el panel administrativo.
        </p>

        <p>
            Ingresa al sistema administrativo para aprobar o rechazar la solicitud.
        </p>

        <hr>

        <small>
            Todo Viajes - Sistema de Afiliados
        </small>

    </body>
    </html>
    ";

    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= "From: Todo Viajes <correo@example.com>" . "\r\n";

    return mail($correo_admin, $asunto, $mensaje, $headers);
}
function enviarCorreoRechazo(string $correo, string $nombre): bool {

    $asunto = "Resultado de tu solicitud de afiliado - Todo Viajes";

    $mensaje = "
    <html>
    <body style='font-family: Arial, sans-serif; line-height: 1.6; color: #333;'>

        <h2 style='color:#dc3545;'>Hola, $nombre</h2>

        <p>
            Gracias por tu interés en formar parte del programa de Afiliados de Todo Viajes.
        </p>

        <p>
            Después de revisar tu solicitud, en esta ocasión no ha sido posible aprobar tu registro.
        </p>

        <p>
            Si consideras que existe algún error o deseas obtener más información,
            puedes comunicarte con nuestro equipo de atención.
        </p>

        <hr>

        <small>
            Todo Viajes - Sistema de Afiliados
        </small>

    </body>
    </html>
    ";

    $headers = "MIME-Version: 1.0\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8\r\n";
    $headers .= "From: Todo Viajes <correo@example.com>\r\n";

    return mail($correo, $asunto, $mensaje, $headers);
}
?>