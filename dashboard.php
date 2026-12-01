<?php
    require_once './core/configuracion.inc.php';
    include __DIR__ . '/elements/tarjeta_paquete.php';

    $date =date("Y-m-d");

$crud = new Crud();
$id_usuario = $_SESSION['id_usuario'];

// Obtener estadísticas rápidas
// 1. Total de usuarios
$res_total_usuarios = $crud->select("COUNT(id_usuario) as total")->from("usuarios")->execute();
$total_usuarios = (int)($crud->listar($res_total_usuarios)[0]['total'] ?? 0);


    $sqlDestacados = "
    SELECT
        paquetes.*,
        categorias_paquetes.nombre AS categoria,
        agencias.nombre_comercial,
        (
            SELECT imagen_url
            FROM paquetes_imagenes
            WHERE paquetes_imagenes.id_paquete = paquetes.id_paquete
            ORDER BY id_imagen ASC
            LIMIT 1
        ) AS imagen
    FROM paquetes
    LEFT JOIN categorias_paquetes
        ON categorias_paquetes.id_categoria = paquetes.id_categoria
    LEFT JOIN agencias
        ON agencias.id_agencia = paquetes.id_agencia
    WHERE
        paquetes.estatus = 1
        AND paquetes.destacado = 1
        AND (
            paquetes.fecha_inicio_publicacion IS NULL
            OR paquetes.fecha_inicio_publicacion <= CURDATE()
        )
        AND (
            paquetes.fecha_fin_publicacion IS NULL
            OR paquetes.fecha_fin_publicacion >= CURDATE()
        )
    ORDER BY paquetes.created_at DESC
    LIMIT 6
    ";

    $resDestacados = $crud->raw($sqlDestacados)->execute();

    $destacados = [];

    while ($fila = $crud->fetch($resDestacados)) {
        $destacados[] = $fila;
    }
?>

<!DOCTYPE html>
<html class="scroll-smooth" lang="es">
<head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
    <title>Dashboard - Todo Viajes</title>
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <link href="https://fonts.googleapis.com" rel="preconnect"/>
    <link crossorigin="" href="https://fonts.gstatic.com" rel="preconnect"/>
    <link href="https://fonts.googleapis.com/css2?family=Epilogue:wght@400;600;700&amp;display=swap" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet"/>
    <style>
        .material-symbols-outlined {
            font-variation-settings: 'FILL' 0;
        }
        .material-symbols-outlined.fill {
            font-variation-settings: 'FILL' 1;
        }
        
        /* Smooth reveal animations */
        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .animate-fade-up {
            animation: fadeUp 0.8s ease-out forwards;
        }
        .delay-100 { animation-delay: 100ms; }
        .delay-200 { animation-delay: 200ms; }
        .delay-300 { animation-delay: 300ms; }
    </style>
    <script id="tailwind-config">
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    "colors": {
                        "primary": "#e62e2d",
                        "on-primary": "#ffffff",
                        "primary-container": "#ffdad7",
                        "on-primary-container": "#410005",
                        "secondary": "#775654",
                        "on-secondary": "#ffffff",
                        "secondary-container": "#ffdad7",
                        "on-secondary-container": "#2c1514",
                        "tertiary": "#725b2e",
                        "on-tertiary": "#ffffff",
                        "tertiary-container": "#ffdea7",
                        "on-tertiary-container": "#271900",
                        "error": "#ba1a1a",
                        "on-error": "#ffffff",
                        "error-container": "#ffdad6",
                        "on-error-container": "#410002",
                        "background": "#fff8f7",
                        "on-background": "#231919",
                        "surface": "#fff8f7",
                        "on-surface": "#231919",
                        "surface-variant": "#f5ddda",
                        "on-surface-variant": "#534342",
                        "outline": "#857371",
                        "outline-variant": "#d8c2c0",
                        "shadow": "#000000",
                        "scrim": "#000000",
                        "inverse-surface": "#392e2d",
                        "inverse-on-surface": "#ffedeb",
                        "inverse-primary": "#ffb3af",
                        "primary-fixed": "#ffdad7",
                        "on-primary-fixed": "#410005",
                        "primary-fixed-dim": "#ffb3af",
                        "on-primary-fixed-variant": "#930012",
                        "secondary-fixed": "#ffdad7",
                        "on-secondary-fixed": "#2c1514",
                        "secondary-fixed-dim": "#e7bdba",
                        "on-secondary-fixed-variant": "#5d3f3d",
                        "tertiary-fixed": "#ffdea7",
                        "on-tertiary-fixed": "#271900",
                        "tertiary-fixed-dim": "#e1c28c",
                        "on-tertiary-fixed-variant": "#584419",
                        "surface-dim": "#e1d8d7",
                        "surface-bright": "#fff8f7",
                        "surface-container-lowest": "#ffffff",
                        "surface-container-low": "#fbf1f1",
                        "surface-container": "#f5ebea",
                        "surface-container-high": "#efe5e4",
                        "surface-container-highest": "#e9dfde",
                        "text-secondary": "#534342"
                    },
                    "borderRadius": {
                        "DEFAULT": "24px",
                        "lg": "32px",
                        "xl": "40px",
                        "full": "9999px"
                    },
                    "spacing": {
                        "margin-mobile": "24px",
                        "margin-desktop": "64px",
                        "container-max": "1280px",
                        "gutter": "32px",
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
                        "headline-xl": ["Epilogue"],
                        "headline-2xl": ["Epilogue"]
                    },
                    "fontSize": {
                        "headline-lg-mobile": ["36px", { "lineHeight": "42px", "fontWeight": "700" }],
                        "body-lg": ["20px", { "lineHeight": "32px", "fontWeight": "400" }],
                        "headline-lg": ["48px", { "lineHeight": "56px", "fontWeight": "700", "letterSpacing": "-0.01em" }],
                        "headline-md": ["32px", { "lineHeight": "40px", "fontWeight": "600", "letterSpacing": "-0.01em" }],
                        "label-md": ["16px", { "lineHeight": "24px", "fontWeight": "600" }],
                        "price-display": ["24px", { "lineHeight": "32px", "fontWeight": "700" }],
                        "body-md": ["18px", { "lineHeight": "28px", "fontWeight": "400" }],
                        "headline-xl": ["64px", { "lineHeight": "72px", "letterSpacing": "-0.03em", "fontWeight": "700" }],
                        "headline-2xl": ["80px", { "lineHeight": "88px", "letterSpacing": "-0.03em", "fontWeight": "700" }]
                    }
                },
            },
        }
    </script>
</head>
<body class="bg-background text-on-surface font-body-md antialiased pt-[100px]">

 

<!-- TopNavBar Administrativo Unificado -->
<nav class="bg-surface/90 backdrop-blur-md font-label-md text-label-md top-0 h-[100px] shadow-sm fixed top-0 left-0 w-full z-50 flex justify-between items-center px-4 md:px-margin-desktop max-w-container-max mx-auto left-1/2 -translate-x-1/2 rounded-b-[40px] md:rounded-b-full mt-4 md:mt-6 border border-surface-variant transition-all duration-300 hover:shadow-md">
    <div class="font-headline-md text-headline-md font-bold text-primary pl-4 md:pl-8">
        Todo Viajes
    </div>
    
    <!-- Menú del Sistema de tu Jefe Adaptado a tus Estilos -->
    <div class="hidden md:flex gap-4 items-center pr-4">
        <a class="text-primary font-label-md text-label-md bg-primary-container px-4 py-2 rounded-full transition-all duration-300" href="dashboard">Dashboard</a>
        <a class="text-secondary hover:text-primary transition-colors font-label-md text-label-md hover:bg-surface-container px-4 py-2 rounded-full transition-all duration-300" href="paquetes">Paquetes</a>
        <a class="text-secondary hover:text-primary transition-colors font-label-md text-label-md hover:bg-surface-container px-4 py-2 rounded-full transition-all duration-300" href="agencias">Agencias</a>
        <a class="text-secondary hover:text-primary transition-colors font-label-md text-label-md hover:bg-surface-container px-4 py-2 rounded-full transition-all duration-300" href="banners">Banners</a>
        <a class="text-secondary hover:text-primary transition-colors font-label-md text-label-md hover:bg-surface-container px-4 py-2 rounded-full transition-all duration-300" href="usuarios">Usuarios</a>
    </div>

    <!-- Contenedor del Perfil Dinámico PHP -->
    <div class="relative cursor-pointer pr-4 md:pr-8" id="profileDropdownTrigger">
        <div class="flex items-center gap-3 bg-surface-container-high px-4 py-2 rounded-full border border-outline-variant/30 hover:bg-surface-container-highest transition-all">
            <div class="w-10 h-10 rounded-full bg-primary text-on-primary flex items-center justify-center font-bold text-sm tracking-wider">
                <?php 
                $nombres = $_SESSION['nombre'] ?? 'A';
                echo strtoupper(substr($nombres, 0, 2)); 
                ?>
            </div>
            <div class="hidden lg:block text-left">
                <p class="text-sm font-bold text-on-surface leading-tight"><?php echo htmlspecialchars($_SESSION['nombre'] ?? 'Administrador', ENT_QUOTES, 'UTF-8'); ?></p>
                <p class="text-[11px] text-on-surface-variant leading-none"><?php echo htmlspecialchars($_SESSION['correo'] ?? '', ENT_QUOTES, 'UTF-8'); ?></p>
            </div>
            <span class="material-symbols-outlined text-secondary">arrow_drop_down</span>
        </div>
        
        <!-- Dropdown Menu Flotante con tus Estilos -->
        <div class="absolute right-0 mt-2 w-48 bg-surface rounded-[20px] shadow-xl border border-outline-variant/40 hidden flex-col overflow-hidden z-50" id="profileDropdownMenu">
            <a href="perfil" class="px-4 py-3 text-sm text-on-surface hover:bg-surface-container-high transition-colors flex items-center gap-2">
                <span class="material-symbols-outlined text-[18px]">person</span> Mi Perfil
            </a>
            <hr class="border-outline-variant/20">
            <a href="logout" class="px-4 py-3 text-sm text-error hover:bg-error-container/20 transition-colors flex items-center gap-2 font-bold">
                <span class="material-symbols-outlined text-[18px]">logout</span> Cerrar Sesión
            </a>
        </div>
    </div>
</nav>

<!-- Mobile BottomNav Fallback -->
<nav class="md:hidden fixed bottom-0 w-full bg-surface/90 backdrop-blur-md border-t border-outline-variant flex justify-around py-4 z-40 pb-[env(safe-area-inset-bottom)] rounded-t-[32px] shadow-[0_-10px_40px_rgba(0,0,0,0.05)]">
    <a class="flex flex-col items-center text-primary" href="dashboard">
        <div class="bg-primary-container p-2 rounded-full mb-1">
            <span class="material-symbols-outlined fill text-primary">dashboard</span>
        </div>
        <span class="text-[12px] font-bold">Panel</span>
    </a>
    <a class="flex flex-col items-center text-secondary hover:text-primary transition-colors p-2" href="paquetes">
        <span class="material-symbols-outlined mb-1">package</span>
        <span class="text-[12px]">Paquetes</span>
    </a>
    <a class="flex flex-col items-center text-secondary hover:text-primary transition-colors p-2" href="agencias">
        <span class="material-symbols-outlined mb-1">corporate_fare</span>
        <span class="text-[12px]">Agencias</span>
    </a>
    <a class="flex flex-col items-center text-secondary hover:text-primary transition-colors p-2" href="banners">
        <span class="material-symbols-outlined mb-1">campaign</span>
        <span class="text-[12px]">Banners</span>
    </a>
</nav>

<main class="mb-24">
    <!-- Hero Section de Bienvenida (Tu Diseño Visual index.html) -->
    <section class="relative w-full min-h-[50vh] sm:min-h-[60vh] md:h-[70vh] flex items-center justify-center overflow-hidden px-4 md:px-8 mt-4">
      <div class="absolute inset-0 mx-2 sm:mx-4 md:mx-8 rounded-[24px] sm:rounded-[40px] md:rounded-[60px] overflow-hidden shadow-2xl">
        <div class="absolute inset-0 bg-cover bg-center transition-transform duration-[20s] hover:scale-110" style='background-image: url("https://lh3.googleusercontent.com/aida-public/AB6AXuCzeag06jX7BjwJRMKTzLE79Xkn55xTr9UbjH1RpTCnKC3H4J1D0swPlQ1GYikIR1SmJx9phw-0FtqQywl9go4cZuMs3sj4ogz48fJZAHOZFfejxrKeVzAerzDlp2ZMwy3xBLZt4C7KcLl9kSsDgEDd8l-RilhY_jEfnsLND_cA7cXtcs4Gop2PtXo78YkFPE_O-RV4wED2mDCyuiqzOQBskO10Pgo2Y4t-tsHBsE5vUa26tllafUClTrJ3whrFN9w15qXcHTYJYR0");'></div>
        <div class="absolute inset-0 bg-gradient-to-b from-black/60 via-black/30 to-black/70"></div>
      </div>
      <div class="relative z-10 text-center text-on-primary max-w-[1000px] px-4 sm:px-6 md:px-margin-desktop mx-auto flex flex-col items-center py-12 md:py-0">
        <h1 class="font-headline-2xl text-[28px] sm:text-[40px] md:text-headline-xl lg:text-headline-2xl text-white mb-4 drop-shadow-lg opacity-0 animate-fade-up leading-tight">
            Panel Administrativo <br class="hidden sm:block"/> Todo Viajes
        </h1>
        <p class="font-body-lg text-[15px] sm:text-[18px] md:text-body-lg text-white/90 mb-8 drop-shadow-md opacity-0 animate-fade-up delay-100 max-w-[90%] sm:max-w-[700px]">
          Bienvenido de nuevo, <?php echo htmlspecialchars($_SESSION['nombre'] ?? 'Administrador', ENT_QUOTES, 'UTF-8'); ?>. Gestiona tus leads, paquetes y configuraciones de forma ágil.
        </p>
      </div>
    </section>

    <!-- Tarjeta de KPI Dinámica (Lógica de tu jefe insertada en tu hermosa sección) -->
    <section class="py-12 px-4 md:px-margin-desktop max-w-container-max mx-auto">
        <div class="max-w-xl mx-auto bg-surface rounded-[32px] p-8 shadow-xl border border-outline-variant/30 text-center opacity-0 animate-fade-up delay-100">
            <div class="w-16 h-16 bg-primary-container rounded-full flex items-center justify-center mb-4 text-primary mx-auto">
                <span class="material-symbols-outlined text-[32px]">group</span>
            </div>
            <h3 class="font-headline-md text-2xl text-on-surface mb-2">Usuarios en el Sistema</h3>
            <p class="text-5xl font-extrabold text-primary tracking-tight my-4"><?php echo $total_usuarios; ?></p>
            <p class="font-body-md text-sm text-on-surface-variant">Registrados en la plataforma global de Todo Viajes</p>
        </div>
    </section>

    <!-- Tu Sección de Propósito Centrada (Misión, Visión, Valores) -->
    <section class="py-[80px] px-margin-mobile md:px-margin-desktop bg-surface-container-low rounded-[40px] md:rounded-[80px] mx-4 md:mx-8 shadow-xl flex flex-col items-center justify-center">
        <div class="text-center mb-[40px] opacity-0 animate-fade-up max-w-[700px] mx-auto">
            <h2 class="font-headline-lg text-3xl md:text-headline-lg text-on-surface">Nuestro Propósito</h2>
            <p class="font-body-lg text-base md:text-body-lg text-on-surface-variant mt-2">
                Los cimientos que construyen cada una de nuestras experiencias extraordinarias.
            </p>
        </div>

        <div class="max-w-6xl w-full mx-auto px-4 md:px-8">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8 justify-center items-stretch">
                <!-- Misión -->
                <div class="bg-surface rounded-[40px] p-[40px] shadow-lg hover:shadow-2xl hover:-translate-y-2 transition-all duration-500 opacity-0 animate-fade-up delay-100 group border border-outline-variant/30 flex flex-col h-full">
                    <div class="w-[70px] h-[70px] bg-primary-container rounded-full flex items-center justify-center mb-6 text-primary group-hover:scale-110 group-hover:bg-primary group-hover:text-white transition-all duration-300 mx-auto md:mx-0">
                        <span class="material-symbols-outlined text-[36px]">public</span>
                    </div>
                    <h3 class="font-headline-md text-headline-md text-on-surface mb-4 text-center md:text-left">Misión</h3>
                    <p class="font-body-md text-on-surface-variant leading-relaxed text-center md:text-left flex-grow">
                        Diseñar y facilitar experiencias de viaje extraordinarias, proporcionando un servicio personalizado y experto que supere las expectativas de nuestros clientes en cada etapa de su travesía.
                    </p>
                </div>

                <!-- Visión -->
                <div class="bg-surface rounded-[40px] p-[40px] shadow-lg hover:shadow-2xl hover:-translate-y-2 transition-all duration-500 opacity-0 animate-fade-up delay-200 group border border-outline-variant/30 flex flex-col h-full">
                    <div class="w-[70px] h-[70px] bg-primary-container rounded-full flex items-center justify-center mb-6 text-primary group-hover:scale-110 group-hover:bg-primary group-hover:text-white transition-all duration-300 mx-auto md:mx-0">
                        <span class="material-symbols-outlined text-[36px]">visibility</span>
                    </div>
                    <h3 class="font-headline-md text-headline-md text-on-surface mb-4 text-center md:text-left">Visión</h3>
                    <p class="font-body-md text-on-surface-variant leading-relaxed text-center md:text-left flex-grow">
                        Ser reconocidos internacionalmente como la agencia de viajes de referencia para el turismo de calidad, innovando constantemente en la forma en que el mundo descubre nuevos destinos.
                    </p>
                </div>

                <!-- Valores -->
                <div class="bg-surface rounded-[40px] p-[40px] shadow-lg hover:shadow-2xl hover:-translate-y-2 transition-all duration-500 opacity-0 animate-fade-up delay-300 group border border-outline-variant/30 flex flex-col h-full">
                    <div class="w-[70px] h-[70px] bg-primary-container rounded-full flex items-center justify-center mb-6 text-primary group-hover:scale-110 group-hover:bg-primary group-hover:text-white transition-all duration-300 mx-auto md:mx-0">
                        <span class="material-symbols-outlined text-[36px]">diamond</span>
                    </div>
                    <h3 class="font-headline-md text-headline-md text-on-surface mb-4 text-center md:text-left">Valores</h3>
                    <ul class="font-body-md text-on-surface-variant space-y-3 flex-grow flex flex-col justify-center">
                        <li class="flex items-center gap-3 justify-center md:justify-start"><span class="material-symbols-outlined text-primary text-[22px]">check_circle</span> Excelencia en el servicio</li>
                        <li class="flex items-center gap-3 justify-center md:justify-start"><span class="material-symbols-outlined text-primary text-[22px]">check_circle</span> Integridad y transparencia</li>
                        <li class="flex items-center gap-3 justify-center md:justify-start"><span class="material-symbols-outlined text-primary text-[22px]">check_circle</span> Pasión por descubrir</li>
                        <li class="flex items-center gap-3 justify-center md:justify-start"><span class="material-symbols-outlined text-primary text-[22px]">check_circle</span> Sostenibilidad turística</li>
                    </ul>
                </div>
            </div>
        </div>
    </section>
</main>

<!-- Footer Unificado -->
<footer class="bg-inverse-surface text-inverse-on-surface font-body-md text-body-md w-full py-12 px-4 md:px-margin-desktop rounded-t-[64px] text-center pb-32 md:pb-12">
  <div class="max-w-container-max mx-auto text-center text-base text-inverse-on-surface/60">
    © 2026 Imacoptour Corp. Todos los derechos reservados.
  </div>
</footer>

<script>
    // Interactivity scripts para el Menú Desplegable de Perfil
    const profileTrigger = document.getElementById('profileDropdownTrigger');
    const dropdownMenu = document.getElementById('profileDropdownMenu');

    profileTrigger.addEventListener('click', (e) => {
        e.stopPropagation();
        dropdownMenu.classList.toggle('hidden');
        dropdownMenu.classList.toggle('flex');
    });

    document.addEventListener('click', () => {
        dropdownMenu.classList.add('hidden');
        dropdownMenu.classList.remove('flex');
    });

    // Observer de animaciones scroll
    document.addEventListener("DOMContentLoaded", () => {
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.animationPlayState = 'running';
                }
            });
        }, { threshold: 0.1 });

        document.querySelectorAll('.animate-fade-up').forEach(el => {
            el.style.animationPlayState = 'paused';
            observer.observe(el);
        });
    });
</script>
</body>
</html>