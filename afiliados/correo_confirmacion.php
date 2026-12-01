<!DOCTYPE html><html lang="es"><head>
<meta charset="utf-8">
<meta content="width=device-width, initial-scale=1.0" name="viewport">
<title>Confirmación de Registro - Todo Viajes</title>
<!-- Material Symbols -->
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet">
<style>
        .material-symbols-outlined {
            font-family: 'Material Symbols Outlined';
            font-weight: normal;
            font-style: normal;
            font-size: 24px;
            line-height: 1;
            letter-spacing: normal;
            text-transform: none;
            display: inline-block;
            white-space: nowrap;
            word-wrap: normal;
            direction: ltr;
            -webkit-font-feature-settings: 'liga';
            -webkit-font-smoothing: antialiased;
        }
    </style>
<!-- Google Fonts -->
<link href="https://fonts.googleapis.com" rel="preconnect">
<link crossorigin="" href="https://fonts.gstatic.com" rel="preconnect">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600&amp;family=Montserrat:wght@600;700&amp;display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet">
<!-- Tailwind CSS -->
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<script id="tailwind-config">
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    "colors": {
                        "surface-tint": "#bf0616",
                        "on-surface-variant": "#5c403c",
                        "primary": "#bb0114",
                        "surface-dim": "#dcd9d9",
                        "text-secondary": "#A5A5A5",
                        "surface-container-highest": "#e4e2e1",
                        "surface-bright": "#fbf9f8",
                        "primary-fixed": "#ffdad6",
                        "outline-variant": "#e6bdb8",
                        "surface-container-lowest": "#ffffff",
                        "primary-fixed-dim": "#ffb4ab",
                        "surface-muted": "#F5F5F5",
                        "surface": "#fbf9f8",
                        "border-subtle": "#E5E5E5",
                        "on-tertiary-fixed": "#001e2c",
                        "on-tertiary-container": "#fbfcff",
                        "background": "#fbf9f8",
                        "surface-container-low": "#f6f3f2",
                        "on-primary-fixed-variant": "#93000d",
                        "on-secondary-fixed": "#1c1b1b",
                        "on-primary-container": "#fffbff",
                        "secondary-container": "#e2dfde",
                        "on-secondary-container": "#636262",
                        "tertiary": "#006386",
                        "inverse-primary": "#ffb4ab",
                        "primary-container": "#e02929",
                        "tertiary-container": "#007da8",
                        "surface-container": "#f0eded",
                        "error-container": "#ffdad6",
                        "secondary-fixed": "#e5e2e1",
                        "on-background": "#1b1c1c",
                        "on-tertiary": "#ffffff",
                        "secondary": "#5f5e5e",
                        "error": "#ba1a1a",
                        "on-error": "#ffffff",
                        "surface-container-high": "#eae8e7",
                        "inverse-surface": "#303030",
                        "surface-variant": "#e4e2e1",
                        "on-surface": "#1b1c1c",
                        "on-error-container": "#93000a",
                        "on-secondary-fixed-variant": "#474746",
                        "on-primary": "#ffffff",
                        "rating-gold": "#FFB800",
                        "outline": "#916f6b",
                        "on-secondary": "#ffffff",
                        "tertiary-fixed": "#c3e8ff",
                        "on-primary-fixed": "#410002",
                        "on-tertiary-fixed-variant": "#004c68",
                        "tertiary-fixed-dim": "#79d1ff",
                        "inverse-on-surface": "#f3f0f0",
                        "secondary-fixed-dim": "#c8c6c5"
                    },
                    "borderRadius": {
                        "DEFAULT": "0.25rem",
                        "lg": "0.5rem",
                        "xl": "0.75rem",
                        "2xl": "1.5rem",
                        "full": "9999px"
                    },
                    "spacing": {
                        "margin-mobile": "16px",
                        "base": "8px",
                        "margin-desktop": "40px",
                        "gutter": "24px",
                        "container-max": "1280px"
                    },
                    "fontFamily": {
                        "body-md": ["Inter"],
                        "price-display": ["Montserrat"],
                        "body-lg": ["Inter"],
                        "headline-lg-mobile": ["Montserrat"],
                        "headline-lg": ["Montserrat"],
                        "label-md": ["Inter"],
                        "headline-xl": ["Montserrat"],
                        "headline-md": ["Montserrat"]
                    },
                    "fontSize": {
                        "body-md": ["16px", { "lineHeight": "24px", "fontWeight": "400" }],
                        "price-display": ["20px", { "lineHeight": "24px", "fontWeight": "700" }],
                        "body-lg": ["18px", { "lineHeight": "28px", "fontWeight": "400" }],
                        "headline-lg-mobile": ["28px", { "lineHeight": "34px", "fontWeight": "700" }],
                        "headline-lg": ["32px", { "lineHeight": "40px", "fontWeight": "700" }],
                        "label-md": ["14px", { "lineHeight": "20px", "fontWeight": "600" }],
                        "headline-xl": ["48px", { "lineHeight": "56px", "letterSpacing": "-0.02em", "fontWeight": "700" }],
                        "headline-md": ["24px", { "lineHeight": "32px", "fontWeight": "600" }]
                    }
                }
            }
        }
    </script>
</head>
<body class="bg-surface-container-low min-h-screen py-10 px-4 flex justify-center items-start">
<!-- Email Container Wrapper -->
<div class="w-full max-w-[600px] mx-auto bg-surface rounded-2xl shadow-lg overflow-hidden border border-border-subtle">
<!-- Header -->
<div class="bg-surface-container-lowest py-6 px-8 text-center border-b border-border-subtle flex justify-center items-center">
<span class="font-headline-md text-headline-md font-bold text-primary tracking-tight">Todo Viajes</span>
</div>
<!-- Hero Image -->
<div class="w-full h-64 bg-surface-container relative">
<img alt="Luxury Travel Office" class="w-full h-full object-cover" data-alt="A bright, airy luxury travel agency office featuring sleek modern furniture, subtle crimson red accents, and large windows overlooking a serene tropical beach destination. The lighting is soft and natural, emphasizing a professional, welcoming, and high-end B2B environment. The color palette incorporates creamy whites, warm wood tones, and deep charcoal details to convey trustworthiness and success." src="https://lh3.googleusercontent.com/aida-public/AB6AXuB53lk5QEyI_Yq9Zdjc5vhkNixiazlvG6G1AyeN5i_DBwIvfE-MDf_Ifmz0tDM7U8yjGwNd7ABxtceJ5RnpLp2a6PaSvgSm8pySimsr84Q_lSFmGJFWsgOzRWznJAb5oWgSui7BZcG_6-lB-BpMJRuE4tV4S-sh0FwMhef7lF5PIk4kjrIYx9x7G4vzfK8sQDV60iqAXS2_2U56VRuW2INmGIQdYin3BRb-VX2VjXzJPacAzXpLJPqm">
</div>
<!-- Body Content -->
<div class="p-8 md:p-10 text-center space-y-6">
<h1 class="font-headline-md text-headline-md text-on-surface">
                ¡Bienvenido a nuestra red de afiliados!
            </h1>
<p class="font-body-md text-body-md text-on-surface-variant max-w-md mx-auto">
                Estamos emocionados de tenerte con nosotros, [Nombre]. Tu cuenta ha sido registrada con éxito y ahora tienes acceso a tarifas preferenciales y herramientas exclusivas para hacer crecer tu agencia.
            </p>
<div class="pt-4 pb-2">
<a class="inline-block bg-primary text-on-primary font-label-md text-label-md py-4 px-8 rounded-full shadow-md hover:bg-surface-tint transition-all duration-200 transform hover:-translate-y-0.5" href="#">
                    Acceder a mi Panel
                </a>
</div>
<p class="font-body-md text-[14px] leading-[20px] text-secondary">
                Si tienes alguna pregunta, nuestro equipo de soporte está listo para ayudarte en cada paso del camino.
            </p>
</div>
<!-- Footer (Adapted for Email from JSON) -->
<div class="bg-[#1A1A1A] py-10 px-8 text-center">
<div class="mb-6">
<span class="font-headline-md text-headline-md text-on-primary text-[20px]">Todo Viajes</span>
</div>
<div class="flex flex-wrap justify-center gap-4 mb-8 font-label-md text-label-md text-text-secondary">
<a class="hover:text-surface-bright transition-colors" href="#">Términos y Condiciones</a>
<span class="text-secondary/50 hidden md:inline">•</span>
<a class="hover:text-surface-bright transition-colors" href="#">Políticas de Privacidad</a>
<span class="text-secondary/50 hidden md:inline">•</span>
<a class="hover:text-surface-bright transition-colors" href="#">Contacto</a>
<span class="text-secondary/50 hidden md:inline">•</span>
<a class="hover:text-surface-bright transition-colors" href="#">Sugerencias</a>
</div>
<p class="font-body-md text-[12px] leading-[16px] text-text-secondary/70">
                © 2024 Imacoptour Corp. Todos los derechos reservados.<br>
                Este correo fue enviado a [Email del Afiliado] porque te registraste en nuestra plataforma B2B.
            </p>
</div>
</div>
</body></html>