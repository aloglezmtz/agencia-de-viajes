<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Validamos que exista la sesión específica de afiliado
if (!isset($_SESSION['id_afiliado'])) {
    header("Location: login_afiliados.php");
    exit;
}
?>