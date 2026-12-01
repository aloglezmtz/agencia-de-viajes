<?php
declare(strict_types=1);

require_once __DIR__ . '/../core/configuracion.inc.php';

$crud = new Crud();

$mensaje = "";
$tipo = "";

$token = trim($_GET['token'] ?? '');

if (empty($token)) {

    $mensaje = "Enlace de verificación inválido.";
    $tipo = "danger";

} else {

    $token_safe = $crud->safe($token);

    // Solo afiliados en estatus 0 (pendiente de verificar correo) pueden usar este token
    $res = $crud->select("id_afiliado")
        ->from("afiliados")
        ->where("codigo = '{$token_safe}'", "estatus = '0'")
        ->limit(1)
        ->execute();

    $afiliado = $crud->listar($res);

    if (empty($afiliado)) {

        $mensaje = "El enlace ya fue usado, expiró, o no es válido. Si ya verificaste tu correo, inicia sesión para ver el estado de tu solicitud.";
        $tipo = "danger";

    } else {

        $id_afiliado = (int)$afiliado[0]['id_afiliado'];

        // Pasa a estatus 2: correo verificado, pendiente de aprobación del administrador
        $crud->update("afiliados")
            ->set("estatus = '2'", "codigo = NULL")
            ->where("id_afiliado = '{$id_afiliado}'")
            ->execute();

        $mensaje = "Tu correo fue verificado correctamente. Tu solicitud ahora está en revisión por el administrador; te avisaremos por correo cuando sea aprobada.";
        $tipo = "success";
    }
}
?>
<!DOCTYPE html>

<html class="h-full" lang="es"><head>
<meta charset="utf-8"/>
<meta content="width=device-width, initial-scale=1.0" name="viewport"/>
<title>Verificación de Correo - Todo Viajes</title>
<!-- Tailwind CSS -->
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<!-- Google Fonts -->
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700&amp;family=Be+Vietnam+Pro:wght@400;600&amp;display=swap" rel="stylesheet"/>
<!-- Material Symbols -->
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet"/>
<script id="tailwind-config">
        tailwind.config = {
          darkMode: "class",
          theme: {
            extend: {
              "colors": {
                      "on-background": "#1a1c1c",
                      "tertiary-fixed": "#ffdbcb",
                      "tertiary": "#853603",
                      "error": "#ba1a1a",
                      "on-surface-variant": "#58413e",
                      "inverse-on-surface": "#f1f0f0",
                      "secondary-fixed-dim": "#ffb77d",
                      "error-container": "#ffdad6",
                      "on-primary-fixed-variant": "#872012",
                      "on-error-container": "#93000a",
                      "on-primary": "#ffffff",
                      "on-tertiary": "#ffffff",
                      "tertiary-fixed-dim": "#ffb693",
                      "on-secondary": "#ffffff",
                      "on-error": "#ffffff",
                      "secondary": "#904d00",
                      "surface-container-lowest": "#ffffff",
                      "primary-fixed": "#ffdad4",
                      "secondary-container": "#fe932c",
                      "on-surface": "#1a1c1c",
                      "primary-fixed-dim": "#ffb4a7",
                      "inverse-primary": "#ffb4a7",
                      "on-primary-container": "#ffded8",
                      "tertiary-container": "#a44d1c",
                      "surface-container-high": "#e9e8e7",
                      "on-secondary-container": "#663500",
                      "surface-tint": "#a83727",
                      "secondary-fixed": "#ffdcc3",
                      "on-tertiary-fixed-variant": "#7a3000",
                      "outline-variant": "#dfbfba",
                      "surface-dim": "#dadad9",
                      "surface-container": "#eeeeed",
                      "background": "#ffffff",
                      "on-primary-fixed": "#400200",
                      "outline": "#8b716c",
                      "on-tertiary-container": "#ffded0",
                      "on-secondary-fixed": "#2f1500",
                      "surface-bright": "#faf9f8",
                      "on-secondary-fixed-variant": "#6e3900",
                      "on-tertiary-fixed": "#341000",
                      "surface": "#faf9f8",
                      "inverse-surface": "#2f3130",
                      "surface-container-low": "#f4f3f2",
                      "primary-container": "#b33f2e",
                      "primary": "#922719",
                      "surface-variant": "#e3e2e1",
                      "surface-container-highest": "#e3e2e1"
              },
              "borderRadius": {
                      "DEFAULT": "0.5rem",
                      "lg": "0.5rem",
                      "xl": "0.75rem",
                      "full": "9999px"
              },
              "fontFamily": {
                      "headline": ["Plus Jakarta Sans", "sans-serif"],
                      "body": ["Be Vietnam Pro", "sans-serif"]
              }
            }
          }
        }
    </script>
<style>
        body { font-family: 'Be Vietnam Pro', sans-serif; }
        h1, h2, h3, h4 { font-family: 'Plus Jakarta Sans', sans-serif; }
    </style>
</head>
<body class="bg-background text-on-surface h-full flex flex-col items-center justify-center p-4">
<main class="w-full max-w-md mx-auto text-center">
<!-- Icon/Visual Element -->
<div class="mb-8 inline-flex items-center justify-center w-20 h-20 rounded-full bg-primary-fixed">
<span class="material-symbols-outlined text-primary text-4xl">mark_email_read</span>
</div>
<!-- Header -->
<h1 class="text-3xl font-bold text-on-surface mb-4 tracking-tight">
            Verificación de Correo
        </h1>
<!-- Alert/Message Section -->
<div class="mb-10 px-6">
<!-- Simulated PHP Message Logic with Autumnal Colors -->
<div class="p-4 rounded-xl bg-tertiary-fixed text-on-tertiary-fixed border border-tertiary-fixed-dim">
<p class="text-body-md font-medium">
                    ¡Tu correo ha sido verificado con éxito! Ya puedes acceder a tu panel de afiliado y comenzar a planificar tus próximos viajes.
                </p>
</div>
</div>
<!-- Action Button -->
<div class="space-y-4">
<a class="inline-flex items-center justify-center w-full px-8 py-4 bg-primary text-on-primary font-semibold rounded-lg shadow-lg shadow-primary/20 hover:bg-primary-container transition-all duration-200 active:scale-95" href="login_afiliados.php">
                Ir a Iniciar Sesión
            </a>
<p class="text-sm text-on-surface-variant">
                ¿Necesitas ayuda? <a class="text-secondary font-semibold hover:underline" href="#">Contacta con soporte</a>
</p>
</div>
</main>
<!-- Footer Decoration (Optional/Subtle) -->
<footer class="mt-auto py-8 text-caption text-outline">
        © 2024 Todo Viajes. Explorando el mundo juntos.
    </footer>
</body></html>