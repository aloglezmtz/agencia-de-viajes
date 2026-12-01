<?php

session_start();

require_once __DIR__ . '/../core/configuracion.inc.php';

// inicia sesion enviarlo al dashboard
if (!empty($_SESSION['id_afiliado'])) {
    header("Location: dashboard.php");
    exit;
}

$crud = new Crud();

$error = '';

//Login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Validar CSRF
    $token_post = $_POST['csrf_token'] ?? '';
    $token_session = $_SESSION['csrf_token'] ?? '';

    if (empty($token_post) || $token_post !== $token_session) {

        $error = "Error de seguridad. Recarga la página.";

    } else {

        $correo = $crud->safe(trim($_POST['email'] ?? ''));
        $password = $_POST['password'] ?? '';

        // Buscar afiliado
        $res = $crud
            ->select("*")
            ->from("afiliados")
            ->where("correo = '{$correo}'")
            ->limit(1)
            ->execute();

        $afiliado = $crud->listar($res);

        // Existe
        if (empty($afiliado)) {

            $error = "No encontramos una cuenta de afiliado. Si aún no eres afiliado, regístrate.";

        } else {

            $afiliado = $afiliado[0];

            // Validar estatus primero (no se revela si la cuenta existe/estatus antes de validar password)
            switch ((int)$afiliado['estatus']) {

                case 0:
                    $error = "Aún no has verificado tu correo electrónico. Revisa tu bandeja de entrada.";
                    break;

                case 2:
                    $error = "Tu correo ya fue verificado. Tu solicitud está en proceso de validación por el administrador.";
                    break;

                case 3:
                    $error = "Tu solicitud fue rechazada por el administrador. Comunícate con Todo Viajes para más información.";
                    break;

                case 1:

                    // Validar contraseña (hash generado con password_hash en el registro)
                    if (!password_verify($password, $afiliado['password'])) {

                        $error = "Correo o contraseña incorrectos.";

                    } else {

                        $_SESSION['id_afiliado']     = $afiliado['id_afiliado'];
                        $_SESSION['nombre_afiliado'] = $afiliado['nombre'];
                        $_SESSION['correo_afiliado'] = $afiliado['correo'];
                        $_SESSION['id_agencia']      = $afiliado['id_agencia'];

                        $crud->update("afiliados")
                            ->set("ultima_sesion = NOW()")
                            ->set("token_sesion = '".session_id()."'")
                            ->where("id_afiliado = '{$afiliado['id_afiliado']}'")
                            ->execute();

                        header("Location: dashboard.php");
                        exit;
                    }

                    break;

                default:
                    $error = "No fue posible validar tu cuenta.";
                    break;
            }
        }
    }
}

$csrf_token = Helper::get_csrf_token();
?>


<!DOCTYPE html><html class="h-full" lang="es"><head>
<meta charset="utf-8">
<meta content="width=device-width, initial-scale=1.0" name="viewport">
<title>Login Afiliados - Todo Viajes</title>
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com" rel="preconnect">
<link crossorigin="" href="https://fonts.gstatic.com" rel="preconnect">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600&amp;family=Montserrat:wght@600;700&amp;display=swap" rel="stylesheet">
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
                        "xl": "1.5rem",
                        "full": "9999px",
                        "2xl": "2rem"
                    },
                    "spacing": {
                        "base": "8px",
                        "margin-mobile": "16px",
                        "container-max": "1280px",
                        "gutter": "24px",
                        "margin-desktop": "40px"
                    },
                    "fontFamily": {
                        "headline-lg-mobile": ["Montserrat"],
                        "headline-lg": ["Montserrat"],
                        "price-display": ["Montserrat"],
                        "label-md": ["Inter"],
                        "headline-xl": ["Montserrat"],
                        "headline-md": ["Montserrat"],
                        "body-md": ["Inter"],
                        "body-lg": ["Inter"]
                    },
                    "fontSize": {
                        "headline-lg-mobile": ["28px", { "lineHeight": "34px", "fontWeight": "700" }],
                        "headline-lg": ["32px", { "lineHeight": "40px", "fontWeight": "700" }],
                        "price-display": ["20px", { "lineHeight": "24px", "fontWeight": "700" }],
                        "label-md": ["14px", { "lineHeight": "20px", "fontWeight": "600" }],
                        "headline-xl": ["48px", { "lineHeight": "56px", "letterSpacing": "-0.02em", "fontWeight": "700" }],
                        "headline-md": ["24px", { "lineHeight": "32px", "fontWeight": "600" }],
                        "body-md": ["16px", { "lineHeight": "24px", "fontWeight": "400" }],
                        "body-lg": ["18px", { "lineHeight": "28px", "fontWeight": "400" }]
                    }
                }
            }
        }
    </script>
</head>
<body class="h-full bg-background flex flex-col justify-center items-center p-margin-mobile md:p-margin-desktop antialiased text-on-background relative overflow-x-hidden">
<!-- Ambient Background Elements -->
<div class="absolute top-[-20%] left-[-10%] w-[60vw] h-[60vw] rounded-full bg-primary-fixed opacity-30 blur-[100px] pointer-events-none"></div>
<div class="absolute bottom-[-20%] right-[-10%] w-[50vw] h-[50vw] rounded-full bg-tertiary-fixed opacity-30 blur-[100px] pointer-events-none"></div>
<main class="w-full max-w-md relative z-10">
<!-- Logo Header -->
<div class="text-center mb-6  px-4">
    <h1 class="text-3xl md:text-headline-xl font-headline-xl text-primary mb-2 tracking-tight break-words">
        Todo Viajes
    </h1>

    <p class="text-base md:text-body-lg text-secondary">
        Portal de Afiliados
    </p>
</div>
<!-- Login Card -->
<?php if (!empty($error)): ?>
<div class="bg-red-50 border border-red-300 text-red-700 rounded-xl px-4 py-3 text-sm">
    <?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
</div>
<?php endif; ?>
<div class="bg-surface-container-lowest rounded-2xl shadow-[0_12px_32px_rgba(0,0,0,0.1)] p-8 md:p-10 border border-surface-container-high relative overflow-hidden backdrop-blur-sm">
<form class="space-y-6" method="POST">
    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
<!-- Email Input -->
<div class="relative group">
<label class="font-label-md text-label-md text-on-surface-variant block mb-1 ml-1 group-focus-within:text-primary transition-colors" for="email">Correo Electrónico</label>
<div class="relative">
<span class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-secondary group-focus-within:text-primary transition-colors" data-icon="mail">mail</span>
<input class="w-full bg-surface border border-border-subtle rounded-xl py-3 pl-12 pr-4 font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent transition-all duration-200" id="email" name="email" placeholder="ejemplo@agencia.com" required="" type="email">
</div>
</div>
<!-- Password Input -->
<div class="relative group">
<label class="font-label-md text-label-md text-on-surface-variant block mb-1 ml-1 group-focus-within:text-primary transition-colors" for="password">Contraseña</label>
<div class="relative">
<span class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-secondary group-focus-within:text-primary transition-colors" data-icon="lock">lock</span>
<input class="w-full bg-surface border border-border-subtle rounded-xl py-3 pl-12 pr-4 font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent transition-all duration-200" id="password" name="password" placeholder="••••••••" required="" type="password">
</div>
</div>
<!-- Forgot Password Link -->
<div class="flex justify-end">
<a class="font-label-md text-label-md text-primary hover:text-surface-tint transition-colors" href="#">¿Olvidaste tu contraseña?</a>
</div>
<!-- Submit Button -->
<button class="w-full bg-primary hover:bg-surface-tint text-on-primary font-label-md text-label-md rounded-xl py-4 px-6 shadow-[0_4px_20px_rgba(187,1,20,0.3)] hover:shadow-[0_12px_32px_rgba(187,1,20,0.4)] transition-all duration-300 active:scale-[0.98] flex items-center justify-center gap-2 mt-4" type="submit">
<span>Iniciar Sesión</span>
<span class="material-symbols-outlined text-lg" data-icon="arrow_forward">arrow_forward</span>
</button>
<!-- Registro -->
<div class="mt-6 text-center">
    <p class="text-sm text-secondary">
        ¿Aún no eres afiliado?
        <a href="registro.php"
           class="text-primary font-semibold hover:underline">
            Regístrate aquí
        </a>
    </p>
</div>
</form>
<!-- Support Footer -->
<div class="mt-8 pt-6 border-t border-border-subtle text-center">
<p class="font-body-md text-body-md text-secondary">
                    ¿Problemas de acceso? <br class="hidden sm:block">
<a class="text-primary font-medium hover:underline" href="mailto:correo@example.com">Contactar a Soporte B2B</a>
</p>
</div>
</div>
<!-- Environment Indicator -->
<div class="mt-8 text-center">
<span class="inline-flex items-center gap-1 bg-surface-container py-1 px-3 rounded-full border border-border-subtle font-label-md text-label-md text-secondary text-xs">
<span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                Sistema Seguro
             </span>
</div>
</main>
<!-- Decorative Travel Graphic Placeholder for Visual Balance -->
<div class="hidden lg:block absolute right-0 top-1/2 -translate-y-1/2 w-[45vw] h-[819px] rounded-l-[3rem] overflow-hidden shadow-2xl opacity-90 z-0">
<div class="bg-cover bg-center w-full h-full" data-alt="A professional and inspiring travel agency desk setup bathed in warm, natural morning light. High-end modern aesthetic with autumn color accents. Deep mahogany desk surface, a glowing tablet displaying charts, and a vintage brass compass. Cinematic lighting, soft shadows, pristine corporate travel vibe." style="background-image: url('https://lh3.googleusercontent.com/aida-public/AB6AXuBXTUUoDZAHcorhjc8sRur0a1wr29VfAetPefoqDYzDAzY6RJ-9Jf6DSgXLGHTnvUQSMe97YhHGDCKmycK7iUJTu3pJD7D1lF-JKy3aNunSB2IxkK7bExE1yjlbzwOg4YO1_CuUbAjAE233pJ-oG64Yfcd-YjA1qCRRpFVztBZwr21fQvumG506rJxn8f1FEpIZ0gilo5dwGW1cXup5892W1YsEXTF5ZzqT15UH9t8vVku_i3bpkUpa')"></div>
<div class="absolute inset-0 bg-gradient-to-r from-background via-background/20 to-transparent pointer-events-none"></div>
</div>
</body></html>