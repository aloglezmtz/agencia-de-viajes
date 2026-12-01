<?php
declare(strict_types=1);

// 1. GESTIÓN DE SESIÓN
if (session_status() === PHP_SESSION_NONE) {
    // Configuraciones para máxima compatibilidad en servidores web
    ini_set('session.cookie_path', '/');
    ini_set('session.cookie_lifetime', '0'); 
    ini_set('session.use_cookies', '1'); 
    ini_set('session.use_only_cookies', '1'); 
    ini_set('session.use_strict_mode', '1'); 
    ini_set('session.cookie_httponly', '1'); 
    
    // Detectamos si estamos en HTTPS para ajustar la seguridad de la cookie
    $is_https = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') || 
                (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');
    
    if ($is_https) {
        ini_set('session.cookie_secure', '1');
    }
    
    ini_set('session.cookie_samesite', 'Lax');
    session_start();
}

//? Evitar caché del navegador en el panel administrativo
if (!headers_sent()) {
    header("Cache-Control: no-cache, no-store, must-revalidate"); // HTTP 1.1.
    header("Pragma: no-cache"); // HTTP 1.0.
    header("Expires: 0"); // Proxies.
}

// Función de respaldo manual para leer .env en caso de fallos en Composer / Vendor
if (!function_exists('cargar_env_manual')) {
    function cargar_env_manual(string $path): void {
        if (!file_exists($path)) return;
        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || strpos($line, '#') === 0) continue;
            if (strpos($line, '=') === false) continue;
            
            list($name, $value) = explode('=', $line, 2);
            $name = trim($name);
            $value = trim($value);
            $value = trim($value, '"\''); // Quitar comillas
            
            if (!array_key_exists($name, $_SERVER) && !array_key_exists($name, $_ENV)) {
                putenv("{$name}={$value}");
                $_ENV[$name] = $value;
                $_SERVER[$name] = $value;
            }
        }
    }
}

// CARGA DE VENDOR Y .ENV
// Vamos a buscar la carpeta raíz de forma manual para estar 100% seguros
$rootPath = file_exists(__DIR__ . '/../.env') ? realpath(__DIR__ . '/../') : realpath(__DIR__ . '/../../');

// Cargamos el autoload de Composer
$ruta_vendor = $rootPath . "/core/vendor/autoload.php";

if (file_exists($ruta_vendor)) {
    require_once $ruta_vendor;
    
    try {
        if (class_exists('Dotenv\Dotenv')) {
            if (file_exists($rootPath . "/.env")) {
                $dotenv = Dotenv\Dotenv::createImmutable($rootPath);
                $dotenv->load();
            } else {
                $altPath = realpath($rootPath . '/../');
                if (file_exists($altPath . "/.env")) {
                    $dotenv = Dotenv\Dotenv::createImmutable($altPath);
                    $dotenv->load();
                }
            }
        } else {
            cargar_env_manual($rootPath . "/.env");
        }
    } catch (\Throwable $e) {
        // En caso de clases incompletas de Dotenv en producción, hacemos fallback manual
        cargar_env_manual($rootPath . "/.env");
    }
} else {
    cargar_env_manual($rootPath . "/.env");
}

// 3. CONFIGURACIÓN REGIONAL
setlocale(LC_TIME, 'es_MX.UTF-8', 'es_MX', 'spanish');
date_default_timezone_set('America/Monterrey');

// 4. DEFINICIÓN DE CONSTANTES CON CANDADO (Para evitar los Warnings)
define('num_reg_x_pag', $_ENV['NUM_REG'] ?? 10);

// Aseguramos que el dominio termine en / y manejamos el caso de localhost/subcarpetas
$raw_domain = $_ENV['DOMAIN'] ?? 'localhost';
if ($raw_domain === 'localhost' || $raw_domain === '/') {
    // Calculamos la ruta base real comparando carpetas físicas
    $proyecto_raiz = realpath(__DIR__ . '/../../');
    $servidor_raiz = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
    
    if ($servidor_raiz && strpos($proyecto_raiz, $servidor_raiz) === 0) {
        $base_path = str_replace($servidor_raiz, '', $proyecto_raiz);
        $raw_domain = str_replace('\\', '/', $base_path);
    } else {
        $raw_domain = '/';
    }
}
if ($raw_domain !== '' && substr($raw_domain, -1) !== '/') {
    $raw_domain .= '/';
}
define("dominio", $raw_domain);

define("database", [
    "engine"   => $_ENV['DB_CONNECTION'] ?? 'mysqli',
    "server"   => $_ENV['DB_HOST'] ?? 'localhost',
    "db"       => $_ENV['DB_DATABASE'] ?? '',
    "user"     => $_ENV['DB_USERNAME'] ?? '',
    "password" => $_ENV['DB_PASSWORD'] ?? '',
]);


define("metas", [
    "app_name"         => $_ENV['APP_NAME'] ?? 'Arenia',
    "meta_lang"        => $_ENV['META_LANG'] ?? 'es',
    "meta_descripcion" => $_ENV['META_DESCRIPCION'] ?? '',
    "meta_titulo"      => $_ENV['META_TITULO'] ?? '',
    "meta_favicon"     => $_ENV['META_FAVICON'] ?? '',
    "meta_keywords"    => $_ENV['META_KEYWORD'] ?? '',
    "meta_author"      => $_ENV['META_AUTOR'] ?? '',
]);


define("security", [
    "jwt_key" => $_ENV['JWT_SECRET_KEY'] ?? ''
]);

// Cargar cargador de clases del core
require_once __DIR__ . '/autoload.php';

?>