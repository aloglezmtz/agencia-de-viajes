<?php require_once __DIR__ . '/core/configuracion.inc.php'; ?>
<!DOCTYPE html>
<html class="light" lang="es" style=" color: #e62e2d;"> <head>
<meta charset="utf-8"/>
<meta content="width=device-width, initial-scale=1.0" name="viewport"/>
<title>Sugerencias - Todo Viajes</title>
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet"/>
<link href="https://fonts.googleapis.com/css2?family=Epilogue:wght@400;600;700&amp;display=swap" rel="stylesheet"/>
<script id="tailwind-config">
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    "colors": {
                        "primary": "#e62e2d",
                        "on-primary": "#ffffff",
                        "primary-container": "#ffdad6",
                        "on-primary-container": "#410002",
                        "background": "#fff8f7",
                        "on-background": "#231919",
                        "surface": "#ffffff",
                        "on-surface": "#231919",
                        "surface-container": "#fbf1f1",
                        "surface-container-low": "#fff8f7",
                        "secondary": "#775654",
                        "on-secondary": "#ffffff",
                        "border-subtle": "#e1d8d7",
                        "text-secondary": "#775654"
                    },
                    "borderRadius": {
                        "DEFAULT": "0.5rem",
                        "lg": "0.5rem",
                        "xl": "1rem",
                        "full": "9999px"
                    },
                    "spacing": {
                        "margin-mobile": "16px",
                        "margin-desktop": "40px",
                        "container-max": "1280px",
                        "gutter": "24px",
                        "base": "8px"
                    },
                    "fontFamily": {
                        "headline-lg-mobile": ["Epilogue"],
                        "body-lg": ["Epilogue"],
                        "headline-lg": ["Epilogue"],
                        "headline-md": ["Epilogue"],
                        "label-md": ["Epilogue"],
                        "price-display": ["Epilogue"],
                        "body-md": ["Epilogue"],
                        "headline-xl": ["Epilogue"]
                    },
                    "fontSize": {
                        "headline-lg-mobile": ["28px", { "lineHeight": "34px", "fontWeight": "700" }],
                        "body-lg": ["18px", { "lineHeight": "28px", "fontWeight": "400" }],
                        "headline-lg": ["32px", { "lineHeight": "40px", "fontWeight": "700" }],
                        "headline-md": ["24px", { "lineHeight": "32px", "fontWeight": "600" }],
                        "label-md": ["14px", { "lineHeight": "20px", "fontWeight": "600" }],
                        "price-display": ["20px", { "lineHeight": "24px", "fontWeight": "700" }],
                        "body-md": ["16px", { "lineHeight": "24px", "fontWeight": "400" }],
                        "headline-xl": ["48px", { "lineHeight": "56px", "letterSpacing": "-0.02em", "fontWeight": "700" }]
                    }
                }
            }
        }
    </script>
<style>
        .material-symbols-outlined {
            font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
        }
        .ambient-shadow-1 { box-shadow: 0px 4px 12px rgba(230, 46, 45, 0.05), 0px 1px 3px rgba(0, 0, 0, 0.05); }
        .ambient-shadow-2 { box-shadow: 0px 12px 24px rgba(230, 46, 45, 0.1), 0px 4px 8px rgba(0, 0, 0, 0.05); }
    </style>
</head>
<body class="bg-background text-on-background font-body-md min-h-screen flex flex-col pt-[80px]">
<!-- TopNavBar (Web) -->
<?php $nav_activo = 'publicidad'; include __DIR__ . '/elements/nav.php'; ?>

<!-- Main Content -->
<main class="flex-grow pt-16 md:pt-10 pb-24 md:pb-32 px-margin-mobile md:px-margin-desktop max-w-container-max mx-auto w-full">


<!-- Form Section -->
<section class="max-w-3xl mx-auto bg-surface p-8 md:p-12 ambient-shadow-2 border border-border-subtle/50 rounded-xl">
<form class="space-y-6">
<!-- Name Field -->
<div>
<label class="block font-label-md text-label-md font-bold mb-[8px] text-on-background" for="name">Nombre Completo</label>
<input class="w-full bg-background border border-border-subtle px-4 py-[14px] focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition-all text-on-background placeholder:text-text-secondary/60 rounded-full" id="name" name="name" placeholder="Ej. Juan Pérez" type="text"/>
</div>
<div class="grid grid-cols-1 md:grid-cols-2 gap-6">
<!-- Phone Field -->
<div>
<label class="block font-label-md text-label-md font-bold mb-[8px] text-on-background" for="phone">Teléfono</label>
<input class="w-full bg-background border border-border-subtle px-4 py-[14px] focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition-all text-on-background placeholder:text-text-secondary/60 rounded-full" id="phone" name="phone" placeholder="+52 123 456 7890" type="tel"/>
</div>
<!-- Email Field -->
<div>
<label class="block font-label-md text-label-md font-bold mb-[8px] text-on-background" for="email">Correo Electrónico</label>
<input class="w-full bg-background border border-border-subtle px-4 py-[14px] focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition-all text-on-background placeholder:text-text-secondary/60 rounded-full" id="email" name="email" placeholder="juan@ejemplo.com" type="email"/>
</div>
</div>
<!-- Destination Details -->
<div>
<label class="block font-label-md text-label-md font-bold mb-[8px] text-on-background" for="destination">Destino y Detalles del Viaje / Sugerencia</label>
<textarea class="w-full bg-background border border-border-subtle px-4 py-[14px] focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition-all text-on-background resize-none placeholder:text-text-secondary/60 rounded-xl" id="destination" name="destination" placeholder="Cuéntanos a dónde quieres ir, fechas estimadas, número de personas o deja tu sugerencia aquí..." rows="5"></textarea>
</div>
<!-- Submit Button -->
<div class="pt-6">
<button class="w-full md:w-auto bg-primary hover:bg-[#c92424] text-on-primary font-label-md text-label-md px-[32px] py-[16px] transition-all duration-200 ambient-shadow-1 hover:ambient-shadow-2 shadow-primary/30 rounded-full" type="button">
                        Enviar Información
                    </button>
</div>
</form>
</section>
<!-- Decorative Image Context -->
</main>
<!-- Floating Action Button (Mobile Only as per design intent) -->
<div class="md:hidden fixed bottom-6 right-6 z-40">
<button class="bg-primary hover:bg-[#c92424] text-on-primary rounded-full p-4 ambient-shadow-2 flex items-center justify-center transition-transform hover:scale-105 shadow-primary/30">
<span class="material-symbols-outlined" data-icon="flight_takeoff">flight_takeoff</span>
</button>
</div>
<!-- Footer -->
<footer class="bg-[#110c0c] w-full py-12 px-margin-desktop grid grid-cols-1 md:grid-cols-4 gap-gutter max-w-container-max mx-auto flat no shadows text-body-md font-body-md font-label-md mt-auto">
<!-- Corporate Info -->
<div class="col-span-1">
<h3 class="font-headline-md text-headline-md text-on-primary mb-4 font-bold">Todo Viajes</h3>
<p class="text-[#c7baba] mb-4">Tu agencia de confianza para crear recuerdos inolvidables alrededor del mundo.</p>
</div>
<!-- Links -->
<div class="col-span-1">
<h4 class="font-label-md text-label-md text-on-primary mb-4 font-bold">Enlaces Rápidos</h4>
<ul class="space-y-2">
<li class=""><a class="text-[#c7baba] hover:text-white transition-colors" href="#">Términos y Condiciones</a></li>
<li class=""><a class="text-[#c7baba] hover:text-white transition-colors" href="aviso-privacidad.html">Políticas de Privacidad</a></li>
<li class=""><a class="text-[#c7baba] hover:text-white transition-colors" href="contacto.html">Contacto</a></li>
<li class=""><a class="text-on-primary font-bold" href="cotizaciones.html">Cotizaciones</a></li>
</ul>
</div>
<!-- Contact Info -->
<div class="col-span-1">
<h4 class="font-label-md text-label-md text-on-primary mb-4 font-bold">Atención</h4>
<ul class="space-y-2">
<li class="text-[#c7baba] flex items-center space-x-2">
<span class="material-symbols-outlined text-sm" data-icon="mail">mail</span>
<span class="">correo@example.com</span>
</li>
<li class="text-[#c7baba] flex items-center space-x-2">
<span class="material-symbols-outlined text-sm" data-icon="call">call</span>
<span class="">+1 234 567 8900</span>
</li>
</ul>
</div>
<!-- Social & Copyright -->
<div class="col-span-1 flex flex-col justify-between">
<div>
<h4 class="font-label-md text-label-md text-on-primary mb-4 font-bold">Síguenos</h4>
<div class="flex space-x-4">
<a class="text-[#c7baba] hover:text-white transition-colors" href="#"><span class="material-symbols-outlined" data-icon="share">share</span></a>
</div>
</div>
<div class="mt-8 md:mt-0 pt-4 border-t border-[#332525]">
<p class="text-[#c7baba] text-sm">© 2024 Imacoptour Corp. Todos los derechos reservados.</p>
</div>
</div>
</footer>
<script>
        // Simple script for mobile menu toggle
        const mobileMenuBtn = document.getElementById('mobile-menu-btn');
        const mobileNavOverlay = document.getElementById('mobile-nav-overlay');
        const mobileNavPanel = document.getElementById('mobile-nav-panel');

        mobileMenuBtn.addEventListener('click', () => {
            mobileNavOverlay.classList.remove('hidden');
            // Small delay to allow display:block to apply before animating transform
            setTimeout(() => {
                mobileNavPanel.classList.remove('-translate-x-full');
            }, 10);
        });

        mobileNavOverlay.addEventListener('click', (e) => {
            if (e.target === mobileNavOverlay) {
                mobileNavPanel.classList.add('-translate-x-full');
                setTimeout(() => {
                    mobileNavOverlay.classList.add('hidden');
                }, 300); // match transition duration
            }
        });

        // Add scroll effect for top nav
        const topNav = document.getElementById('top-nav');
        window.addEventListener('scroll', () => {
            if (window.scrollY > 10) {
                topNav.classList.add('ambient-shadow-2');
                topNav.classList.remove('shadow-sm');
            } else {
                topNav.classList.add('shadow-sm');
                topNav.classList.remove('ambient-shadow-2');
            }
        });
    </script>
<?php include __DIR__ . '/elements/botones_flotantes.php'; ?>
</body></html>