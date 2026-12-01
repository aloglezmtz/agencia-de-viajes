<?php
declare(strict_types=1);

require_once __DIR__ . '/../core/configuracion.inc.php';

$crud = new Crud();

//limpiar su token
if (!empty($_SESSION['id_afiliado'])) {

    $crud->update("afiliados")
        ->set("token_sesion = NULL")
        ->where("id_afiliado = '".(int)$_SESSION['id_afiliado']."'")
        ->execute();
}

// Vaciar variables de sesión
$_SESSION = [];

// Destruir sesión
session_unset();
session_destroy();

// Eliminar la cookie 
if (ini_get("session.use_cookies")) {

    $params = session_get_cookie_params();

    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}
?>
<!DOCTYPE html>
<html lang="es"><head>
<meta charset="utf-8">
<meta content="width=device-width, initial-scale=1.0" name="viewport">
<title>Cierre de Sesión Afiliados - Todo Viajes</title>
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@600;700&amp;family=Inter:wght@400;600&amp;display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet">
<script id="tailwind-config">
      tailwind.config = {
        darkMode: "class",
        theme: {
          extend: {
            "colors": {
                    "secondary-fixed-dim": "#c8c6c5",
                    "secondary-container": "#e2dfde",
                    "primary-container": "#e02929",
                    "on-tertiary-fixed-variant": "#004c68",
                    "surface-tint": "#bf0616",
                    "on-primary-fixed": "#410002",
                    "error-container": "#ffdad6",
                    "outline-variant": "#e6bdb8",
                    "on-secondary": "#ffffff",
                    "error": "#ba1a1a",
                    "inverse-surface": "#303030",
                    "text-secondary": "#A5A5A5",
                    "surface-dim": "#dcd9d9",
                    "surface-muted": "#F5F5F5",
                    "on-background": "#1b1c1c",
                    "on-secondary-fixed": "#1c1b1b",
                    "on-primary": "#ffffff",
                    "primary-fixed": "#ffdad6",
                    "on-error-container": "#93000a",
                    "inverse-primary": "#ffb4ab",
                    "on-tertiary-fixed": "#001e2c",
                    "surface-container-high": "#eae8e7",
                    "primary-fixed-dim": "#ffb4ab",
                    "secondary": "#5f5e5e",
                    "on-secondary-container": "#636262",
                    "on-primary-fixed-variant": "#93000d",
                    "tertiary": "#006386",
                    "surface-bright": "#fbf9f8",
                    "on-tertiary-container": "#fbfcff",
                    "tertiary-container": "#007da8",
                    "on-error": "#ffffff",
                    "background": "#fbf9f8",
                    "tertiary-fixed": "#c3e8ff",
                    "on-secondary-fixed-variant": "#474746",
                    "surface-container-highest": "#e4e2e1",
                    "surface": "#fbf9f8",
                    "surface-container": "#f0eded",
                    "primary": "#bb0114",
                    "border-subtle": "#E5E5E5",
                    "surface-container-lowest": "#ffffff",
                    "tertiary-fixed-dim": "#79d1ff",
                    "on-primary-container": "#fffbff",
                    "surface-variant": "#e4e2e1",
                    "on-surface": "#1b1c1c",
                    "secondary-fixed": "#e5e2e1",
                    "inverse-on-surface": "#f3f0f0",
                    "outline": "#916f6b",
                    "on-tertiary": "#ffffff",
                    "on-surface-variant": "#5c403c",
                    "surface-container-low": "#f6f3f2",
                    "rating-gold": "#FFB800"
            },
            "borderRadius": {
                    "DEFAULT": "0.25rem",
                    "lg": "0.5rem",
                    "xl": "0.75rem",
                    "full": "9999px"
            },
            "spacing": {
                    "base": "8px",
                    "margin-mobile": "16px",
                    "container-max": "1280px",
                    "gutter": "24px",
                    "margin-desktop": "40px"
            },
            "fontFamily": {
                    "headline-lg-mobile": [
                            "Montserrat"
                    ],
                    "headline-lg": [
                            "Montserrat"
                    ],
                    "price-display": [
                            "Montserrat"
                    ],
                    "label-md": [
                            "Inter"
                    ],
                    "headline-xl": [
                            "Montserrat"
                    ],
                    "headline-md": [
                            "Montserrat"
                    ],
                    "body-md": [
                            "Inter"
                    ],
                    "body-lg": [
                            "Inter"
                    ]
            },
            "fontSize": {
                    "headline-lg-mobile": [
                            "28px",
                            {
                                    "lineHeight": "34px",
                                    "fontWeight": "700"
                            }
                    ],
                    "headline-lg": [
                            "32px",
                            {
                                    "lineHeight": "40px",
                                    "fontWeight": "700"
                            }
                    ],
                    "price-display": [
                            "20px",
                            {
                                    "lineHeight": "24px",
                                    "fontWeight": "700"
                            }
                    ],
                    "label-md": [
                            "14px",
                            {
                                    "lineHeight": "20px",
                                    "fontWeight": "600"
                            }
                    ],
                    "headline-xl": [
                            "48px",
                            {
                                    "lineHeight": "56px",
                                    "letterSpacing": "-0.02em",
                                    "fontWeight": "700"
                            }
                    ],
                    "headline-md": [
                            "24px",
                            {
                                    "lineHeight": "32px",
                                    "fontWeight": "600"
                            }
                    ],
                    "body-md": [
                            "16px",
                            {
                                    "lineHeight": "24px",
                                    "fontWeight": "400"
                            }
                    ],
                    "body-lg": [
                            "18px",
                            {
                                    "lineHeight": "28px",
                                    "fontWeight": "400"
                            }
                    ]
            }
    },
        },
      }
    </script>
<style>
        .glass-card {
            background: rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.5);
            box-shadow: 0px 12px 32px rgba(0, 0, 0, 0.1);
        }
        
        .fade-in-up {
            animation: fadeInUp 0.8s ease-out forwards;
            opacity: 0;
            transform: translateY(20px);
        }
        
        @keyframes fadeInUp {
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
    </style>
</head>
<body class="bg-background min-h-screen flex items-center justify-center relative overflow-hidden font-body-md text-on-background">
<!-- Blurred Background Image -->
<div class="absolute inset-0 z-0">
<div class="w-full h-full bg-cover bg-center filter blur-xl scale-110 opacity-70" data-alt="A soft, highly blurred autumn landscape photograph featuring warm, muted tones of burnt orange, deep red, and golden yellow fading into a hazy, atmospheric background. The lighting is gentle and diffused, creating a serene, corporate-friendly, and professional mood that fits a high-end travel agency aesthetic." style="background-image: url('https://lh3.googleusercontent.com/aida-public/AB6AXuD31OJiQnYXCvIe9DCMA6tpUJuQOh0XErvWBj9n9WOQaE0FpaEGUwuesuVap5odrX9rlpnK5Z03IyJSOl1AMen3RboDOheIl_XBJ7MH5a8IwvIskxtxx12M0CjrM4grAKpv76vCbAXbNDACvCceuUcm82mDXBAklGGbKC-IjL1Wc-bt4_qj7UjM1Pxd1n3ZPgahWgwPrYIogGjKpjftoAuTusM-eF6GVbfhIZeM6OOxF-QN4TZOjDwQ')"></div>
<!-- Dark overlay to ensure text readability -->
<div class="absolute inset-0 bg-black/10 mix-blend-multiply"></div>
</div>
<!-- Main Content Canvas -->
<main class="relative z-10 w-full max-w-md px-margin-mobile md:px-0 fade-in-up">
<!-- Logo Area -->
<div class="flex justify-center mb-8">
<span class="font-headline-md text-headline-md font-bold text-primary dark:text-primary">Todo Viajes</span>
</div>
<!-- Glassmorphism Card -->
<div class="glass-card rounded-2xl p-8 md:p-10 flex flex-col items-center text-center">
<!-- Success Icon -->
<div class="w-16 h-16 rounded-full bg-surface-container-high flex items-center justify-center mb-6">
<span class="material-symbols-outlined text-primary text-4xl" data-weight="fill" style="font-variation-settings: 'FILL' 1;">check_circle</span>
</div>
<!-- Headline -->
<h1 class="font-headline-md text-headline-md text-on-surface mb-4">Sesión Cerrada con Éxito</h1>
<!-- Message -->
<p class="font-body-md text-body-md text-on-surface-variant mb-8 max-w-sm">
                Gracias por ser parte de nuestra red de afiliados. Esperamos verte pronto.
            </p>
<!-- Actions -->
<div class="w-full flex flex-col gap-4">
<a class="w-full bg-[#E62E2D] hover:bg-[#ff3b3a] text-[#FFFFFF] py-3 px-6 rounded-DEFAULT font-label-md text-label-md text-center transition-all duration-200 shadow-[0px_12px_32px_rgba(0,0,0,0.1)] hover:shadow-lg" href="login_afiliados">
                    Iniciar Sesión
                </a>
<a class="w-full bg-surface-container hover:bg-surface-container-high text-on-surface py-3 px-6 rounded-DEFAULT font-label-md text-label-md text-center border border-border-subtle transition-all duration-200" href="../">
                    Volver al Inicio
                </a>
</div>
</div>
</main>
</body>
</html>?>