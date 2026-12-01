<!DOCTYPE html><html lang="es" style=""><head>
<meta charset="utf-8">
<meta content="width=device-width, initial-scale=1.0" name="viewport">
<title>Registro de Afiliados - Todo Viajes</title>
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
                        "xl": "0.75rem",
                        "full": "9999px",
                        "extra": "1.5rem"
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
<style>
        .form-input {
            @apply w-full border border-border-subtle rounded-lg py-3 px-4 bg-surface-container-lowest text-on-surface focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent transition-all;
        }
        .form-label {
            @apply block font-label-md text-label-md text-on-surface-variant mb-1;
        }
    </style>
</head>
<body class="bg-background text-on-background min-h-screen flex flex-col font-body-md text-body-md antialiased">
<!-- TopNavBar (Suppressed due to Linear/Transactional intent, but keeping a simplified brand header) -->
<header class="w-full bg-[#fbf9f8] py-4 px-4 md:px-10 shadow-sm z-50 relative">

    <div class="max-w-[1280px] mx-auto flex items-center justify-between">

        <!-- Logo -->
        <a href="/" class="flex items-center">
            <img src="../assets/img/logo/logo.png" 
                alt="Todo Viajes"
                class="h-12 md:h-16 w-auto object-contain">
        </a>

        <!-- Regresar -->
        <a href="/"
           class="flex items-center gap-2 text-[#bb0114] font-semibold text-sm md:text-base hover:underline">

            <span class="material-symbols-outlined">
                arrow_back
            </span>

            <span class="hidden sm:inline">
                Volver al Inicio
            </span>

        </a>

    </div>

</header>
<main class="flex-grow flex items-center justify-center py-12 px-margin-mobile md:px-margin-desktop">
<div class="w-full max-w-5xl flex flex-col lg:flex-row bg-surface-container-lowest rounded-[24px] shadow-[0px_12px_32px_rgba(0,0,0,0.1)] overflow-hidden">
<!-- Visual / Image Side -->
<div class="w-full lg:w-5/12 h-64 lg:h-auto relative hidden md:block">
<div class="absolute inset-0 bg-cover bg-center" data-alt="A luxurious, high-end travel scene set in an autumnal forest landscape. Vibrant crimson and burnt orange leaves frame a pristine, mist-covered mountain lake. The lighting is soft and cinematic, casting a warm, inviting glow over a premium corporate retreat setting. The mood is professional, inspiring, and deeply rooted in the elegant aesthetic of luxury travel." style="background-image: url(&quot;https://lh3.googleusercontent.com/aida-public/AB6AXuCnDqUjXGAkk2f2CUI0ZZCjHoQv8xGPTAd3lqV0M754WPhfn5zwy3kFc08rkepXJWRVbJNZSMU2gY7vP25IOGHhRSa7ROcfMRNq8r9nrRicktnAUemdSbkm9fNkUUSS5hi8iiVYsEsA4zi9lS7_Pv0sl7488Obf_M6C1e-d8KkjvlbPqsQtHjhTc1WmQZ9EO-lVDLP5mMds-x1Bh352D8EXhAYaM2M57QiW0uKFtjTb_pC2ThqvRk3H&quot;);"></div>
<div class="absolute inset-0 bg-gradient-to-t from-inverse-surface/80 to-transparent flex flex-col justify-end p-8 text-on-primary">
<h2 class="font-headline-md text-headline-md font-bold mb-2">Únete a nuestra red</h2>
<p class="font-body-md text-body-md opacity-90">Accede a herramientas exclusivas, tarifas preferenciales y un soporte dedicado para hacer crecer tu agencia.</p>
</div>
</div>
<!-- Form Side -->
<div class="w-full lg:w-7/12 p-8 md:p-12">
<div class="mb-8">
<h1 class="font-headline-lg-mobile md:font-headline-lg text-headline-lg-mobile md:text-headline-lg text-on-background mb-2">Registro de Afiliados</h1>
<p class="font-body-md text-body-md text-secondary">Completa el formulario para solicitar tu acceso corporativo.</p>
</div>
<form class="space-y-6">
<div class="grid grid-cols-1 md:grid-cols-2 gap-6">
<div>
<label class="form-label" for="fullName">Nombre Completo</label>
<input class="form-input" id="fullName" placeholder="Ej. Juan Pérez" type="text">
</div>
<div>
<label class="form-label" for="agencyName">Nombre de la Agencia</label>
<input class="form-input" id="agencyName" placeholder="Ej. Viajes Exclusivos S.A." type="text">
</div>
</div>
<div class="grid grid-cols-1 md:grid-cols-2 gap-6">
<div>
<label class="form-label" for="email">Correo Electrónico Comercial</label>
<input class="form-input" id="email" placeholder="contacto@agencia.com" type="email">
</div>
<div>
<label class="form-label" for="phone">Teléfono de Contacto</label>
<input class="form-input" id="phone" placeholder="+52 (55) 1234 5678" type="tel">
</div>
</div>
<div>
<label class="form-label" for="rfc">RFC (Registro Federal de Contribuyentes)</label>
<input class="form-input" id="rfc" placeholder="AAAA000000XXX" type="text">
</div>
<div class="grid grid-cols-1 md:grid-cols-2 gap-6">
<div>
<label class="form-label" for="password">Contraseña</label>
<input class="form-input" id="password" placeholder="••••••••" type="password">
</div>
<div>
<label class="form-label" for="confirmPassword">Confirmar Contraseña</label>
<input class="form-input" id="confirmPassword" placeholder="••••••••" type="password">
</div>
</div>
<div class="flex items-start gap-3 mt-8 p-4 bg-surface-container rounded-lg border border-border-subtle">
<div class="flex-shrink-0 mt-1">
<input class="h-5 w-5 rounded border-border-subtle text-primary focus:ring-primary bg-surface-container-lowest" id="terms" name="terms" type="checkbox">
</div>
<label class="font-body-md text-body-md text-on-surface-variant cursor-pointer" for="terms">Declaro que la información proporcionada es verídica y acepto los <a class="text-primary font-bold hover:underline" href="#">Términos de Servicio</a> y las <a class="text-primary font-bold hover:underline" href="#">Políticas de Privacidad</a>.</label>
</div>
<div class="pt-4 flex flex-col sm:flex-row gap-4 justify-end items-center">

<button class="w-full sm:w-auto bg-[#E62E2D] hover:bg-[#ff4d4d] text-[#FFFFFF] font-label-md text-label-md py-3 px-8 rounded-full shadow-[0px_12px_32px_rgba(0,0,0,0.1)] transition-all duration-200 hover:-translate-y-0.5" type="submit">Solicitar Acceso</button>
</div>
</form><div class="mt-8 p-6 bg-surface-container-low border border-outline-variant rounded-[24px] flex items-start gap-4 shadow-sm"><div class="flex-shrink-0 bg-primary/10 p-2 rounded-full"><span class="material-symbols-outlined text-primary">check_circle</span></div><div><h3 class="font-headline-md text-headline-md text-on-background mb-1">¡Registro Exitoso!</h3><p class="font-body-md text-body-md text-on-surface-variant">Te hemos enviado un correo de confirmación a tu bandeja de entrada. Por favor, revísalo para activar tu acceso.</p></div></div>
</div>
</div>
</main>
<!-- Footer (Suppressed based on Transactional intent rules, but keeping a minimal legal bar) -->
<footer class="w-full py-6 text-center border-t border-border-subtle bg-surface">
<p class="font-body-md text-body-md text-secondary text-sm">© 2024 Imacoptour Corp. Todos los derechos reservados.</p>
</footer>


</body></html>