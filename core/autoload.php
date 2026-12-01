<?php
declare(strict_types=1);

spl_autoload_register(function ($className) {
    $basePath = __DIR__ . '/';
    
    // Mapeo simple de nombres de clases a archivos específicos
    $classes = [
        'Conexion'    => $basePath . 'conexion.inc.php',
        'Crud'        => $basePath . 'crud.inc.php',
        'Helper'      => $basePath . 'helpers.inc.php',
        'RevistaRepo' => $basePath . 'RevistaRepo.php',
    ];
    
    if (isset($classes[$className])) {
        if (file_exists($classes[$className])) {
            require_once $classes[$className];
        }
    }
});
