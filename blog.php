<?php
declare(strict_types=1);

require_once __DIR__ . '/core/configuracion.inc.php';

$crud = new Crud();

$categoriaSlug = trim($_GET['categoria'] ?? '');
$busqueda = trim($_GET['buscar'] ?? '');
$hayFiltro = ($categoriaSlug !== '' || $busqueda !== '');

// --- Categorías activas, con conteo de artículos publicados ---
$resCategorias = $crud->select("*")->from("blog_categorias")->where("estado = '1'")->order("nombre ASC")->execute();
$categorias = $crud->listar($resCategorias);
foreach ($categorias as &$cat) {
    $resConteo = (new Crud())
        ->select("COUNT(*) AS total")
        ->from("blog_posts")
        ->where("estado = 'publicado'", "id_categoria = '" . (int)$cat['id_categoria'] . "'")
        ->execute();
    $conteo = (new Crud())->fetch($resConteo);
    $cat['total_posts'] = (int)($conteo['total'] ?? 0);
}
unset($cat);

// --- Artículos publicados (con filtro opcional por categoría / búsqueda) ---
$condiciones = ["blog_posts.estado = 'publicado'"];
if ($categoriaSlug !== '') {
    $condiciones[] = "blog_categorias.slug = '" . $crud->safe($categoriaSlug) . "'";
}
if ($busqueda !== '') {
    $like = $crud->safe($busqueda);
    $condiciones[] = "(blog_posts.titulo LIKE '%{$like}%' OR blog_posts.extracto LIKE '%{$like}%')";
}

$resPosts = $crud
    ->select("blog_posts.*, blog_categorias.nombre AS nombre_categoria, blog_categorias.slug AS slug_categoria")
    ->from("blog_posts")
    ->leftjoin("blog_categorias", "blog_categorias.id_categoria", "blog_posts.id_categoria")
    ->where(...$condiciones)
    ->order("blog_posts.fecha_publicacion DESC, blog_posts.id_post DESC")
    ->execute();
$posts = $crud->listar($resPosts);

// Solo se destaca el primer artículo en la vista sin filtros (portada del blog).
$postDestacado = (!$hayFiltro && !empty($posts)) ? array_shift($posts) : null;

// --- Revista Digital: se reutiliza el módulo ya existente, no se duplica su tabla ---
// El admin puede apagarla desde admin/admin_blog.php (tarjeta "Revista Digital en
// el Blog"); si nunca se ha tocado ese interruptor, por defecto se muestra.
$edicionRevista = null;
$resVisibleRevista = $crud->select("titulo")->from("index_config")->where("seccion = 'blog_revista'")->execute();
$filaVisibleRevista = $crud->fetch($resVisibleRevista);
$revistaVisibleEnBlog = $filaVisibleRevista ? ($filaVisibleRevista['titulo'] === '1') : true;

if ($revistaVisibleEnBlog) {
    try {
        $edicionRevista = (new RevistaRepo())->obtenerEdicionPublicaMasReciente();
    } catch (Throwable $e) {
        error_log('[blog.php] No se pudo cargar la edición de la revista: ' . $e->getMessage());
    }
}

function bl_extracto(array $p, int $limite = 140): string
{
    $texto = $p['extracto'] !== null && $p['extracto'] !== '' ? $p['extracto'] : strip_tags($p['contenido']);
    $texto = trim(preg_replace('/\s+/', ' ', $texto));
    return mb_strlen($texto) > $limite ? mb_substr($texto, 0, $limite) . '…' : $texto;
}

function bl_fecha_es(string $fecha): string
{
    static $meses = [1 => 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
    $ts = strtotime($fecha);
    return (int)date('j', $ts) . ' de ' . $meses[(int)date('n', $ts)] . ', ' . date('Y', $ts);
}

/** Estimación simple de tiempo de lectura, a ~200 palabras por minuto. */
function bl_tiempo_lectura(string $contenidoHtml): string
{
    $palabras = str_word_count(strip_tags($contenidoHtml));
    $min = max(1, (int)ceil($palabras / 200));
    return $min . ' min de lectura';
}
?>
<!DOCTYPE html>
<html class="scroll-smooth" lang="es">
<head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
    <title>Blog de Viajes | Todo Viajes</title>
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <link href="https://fonts.googleapis.com/css2?family=Great+Vibes&family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,500&family=Montserrat:wght@400;500;600;700;800&family=Lato:wght@400;700&display=swap" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=block" rel="stylesheet"/>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        body { font-family: 'Lato', sans-serif; }
        h1, h2, h3, h4 { font-family: 'Montserrat', sans-serif; }
        /* Tipografía editorial: la serif solo en el titular grande del blog
           y en el título de cada artículo, para un aire de revista de viaje
           sin perder la identidad tipográfica del resto del sitio. */
        .font-editorial { font-family: 'Playfair Display', serif; }
        .kicker { letter-spacing: .18em; }
        .line-clamp-2 { display: -webkit-box; -webkit-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
        .line-clamp-3 { display: -webkit-box; -webkit-clamp: 3; -webkit-box-orient: vertical; overflow: hidden; }

        /* ---- Portada editorial estilo revista de viaje ----
           Rojo pleno de marca, serif de alto contraste y caligrafía, con un
           collage de polaroids ligeramente rotadas sobre papel con textura. */
        .font-script { font-family: 'Great Vibes', cursive; }

        .portada-blog {
            background-color: #C81B23;
            position: relative;
            overflow: hidden;
        }
        /* Textura sutil de papel impreso, sin imágenes externas. */
        .portada-blog::before {
            content: '';
            position: absolute;
            inset: 0;
            opacity: .16;
            background-image:
                radial-gradient(circle at 18% 22%, rgba(255,255,255,.5) 0 1px, transparent 1px),
                radial-gradient(circle at 72% 64%, rgba(0,0,0,.35) 0 1px, transparent 1px);
            background-size: 13px 13px, 17px 17px;
            pointer-events: none;
        }
        .portada-blog > * { position: relative; z-index: 1; }

        .polaroid {
            background: #fff;
            padding: 12px 12px 42px;
            box-shadow: 0 18px 40px rgba(0,0,0,.28);
            transition: transform .35s ease;
        }
        .polaroid img { display: block; width: 100%; height: 100%; object-fit: cover; }
        .polaroid:hover { transform: rotate(0deg) scale(1.03); }
        .polaroid--izq  { transform: rotate(-5deg); }
        .polaroid--der  { transform: rotate(4deg); }

        /* Cinta adhesiva de papel */
        .cinta {
            position: absolute;
            width: 92px; height: 26px;
            background: rgba(255,255,255,.55);
            box-shadow: 0 2px 6px rgba(0,0,0,.15);
        }
        .cinta--arriba { top: -12px; left: 50%; transform: translateX(-50%) rotate(-3deg); }

        /* Sello tipo pasaporte */
        .sello {
            border: 2px dashed rgba(255,255,255,.75);
            color: #fff;
            border-radius: 10px;
            padding: 10px 16px;
            font-size: .62rem;
            letter-spacing: .22em;
            text-transform: uppercase;
            transform: rotate(-11deg);
            font-weight: 700;
        }

        .nota-recorte {
            background: #fff;
            color: #1b1c1c;
            padding: 20px 24px;
            box-shadow: 0 12px 30px rgba(0,0,0,.2);
            font-family: 'Playfair Display', serif;
            font-style: italic;
            line-height: 1.5;
        }
    </style>
</head>
<body class="bg-[#fbf9f8] text-[#1b1c1c] antialiased overflow-x-hidden"> 

    <?php $nav_activo = 'blog'; require_once __DIR__ . '/elements/nav.php'; ?>

    <main class="pt-[130px] md:pt-[150px] pb-16">

        <!-- ===== Portada editorial del blog ===== -->
        <header class="portada-blog rounded-[32px] md:rounded-[48px] mx-4 md:mx-8 mb-14 px-6 md:px-14 py-14 md:py-20">
            <div class="max-w-[1280px] mx-auto grid grid-cols-1 lg:grid-cols-2 gap-12 items-center">

                <!-- Titular -->
                <div class="text-center lg:text-left">
                    <p class="kicker text-[11px] md:text-xs font-bold uppercase text-white/80 mb-4">
                        Todo Viajes Blog
                    </p>

                    <h1 class="text-white leading-[.92]">
                        <span class="font-editorial block text-6xl md:text-8xl font-semibold tracking-tight">Explora</span>
                        <span class="font-editorial block text-3xl md:text-4xl font-normal mt-1">el</span>
                        <span class="font-script block text-7xl md:text-9xl -mt-3 md:-mt-6">mundo</span>
                    </h1>

                    <div class="nota-recorte mt-9 max-w-sm mx-auto lg:mx-0 -rotate-1">
                        Las mejores guías y consejos de viaje. Acompáñanos en nuestras
                        aventuras mientras recorremos el mundo.
                    </div>

                    <form action="blog.php" method="get" class="mt-9 max-w-md mx-auto lg:mx-0 flex gap-2">
                        <?php if ($categoriaSlug !== ''): ?>
                            <input type="hidden" name="categoria" value="<?php echo htmlspecialchars($categoriaSlug, ENT_QUOTES, 'UTF-8'); ?>">
                        <?php endif; ?>
                        <input type="text" name="buscar" value="<?php echo htmlspecialchars($busqueda, ENT_QUOTES, 'UTF-8'); ?>"
                               placeholder="Buscar artículos..."
                               class="flex-1 px-5 py-3 rounded-full bg-white/95 border-0 focus:outline-none focus:ring-2 focus:ring-white/70 text-[#1b1c1c]">
                        <button type="submit"
                                class="bg-[#1b1c1c] hover:bg-white hover:text-[#C81B23] text-white font-bold px-6 py-3 rounded-full transition-colors">
                            Buscar
                        </button>
                    </form>
                </div>

                <!-- Collage de polaroids -->
                <div class="relative h-[360px] md:h-[440px] hidden sm:block" aria-hidden="true">
                    <?php
                    // El collage usa las portadas de los artículos más recientes:
                    // si aún no hay suficientes, simplemente se muestran menos
                    // polaroids en lugar de dejar huecos vacíos.
                    $collage = [];
                    if (!empty($postDestacado) && !empty($postDestacado['imagen_destacada'])) {
                        $collage[] = $postDestacado['imagen_destacada'];
                    }
                    foreach ($posts as $pCollage) {
                        if (count($collage) >= 2) break;
                        if (!empty($pCollage['imagen_destacada'])) {
                            $collage[] = $pCollage['imagen_destacada'];
                        }
                    }
                    ?>

                    <?php if (!empty($collage[0])): ?>
                        <div class="polaroid polaroid--der absolute right-2 top-2 w-[46%] h-[58%]">
                            <span class="cinta cinta--arriba"></span>
                            <img src="<?php echo htmlspecialchars($collage[0], ENT_QUOTES, 'UTF-8'); ?>" alt="">
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($collage[1])): ?>
                        <div class="polaroid polaroid--izq absolute left-0 bottom-0 w-[50%] h-[62%]">
                            <span class="cinta cinta--arriba"></span>
                            <img src="<?php echo htmlspecialchars($collage[1], ENT_QUOTES, 'UTF-8'); ?>" alt="">
                        </div>
                    <?php endif; ?>

                    <div class="sello absolute right-6 bottom-8">Todo Viajes · MX</div>
                </div>
            </div>

            <?php if (!empty($categorias)): ?>
                <div class="max-w-[1280px] mx-auto flex flex-wrap justify-center lg:justify-start gap-2 mt-12">
                    <a href="blog.php"
                       class="text-sm font-semibold px-4 py-2 rounded-full transition-colors <?php echo $categoriaSlug === '' ? 'bg-white text-[#C81B23]' : 'bg-white/15 text-white hover:bg-white/30'; ?>">
                        Todas
                    </a>
                    <?php foreach ($categorias as $cat): ?>
                        <a href="blog.php?categoria=<?php echo urlencode($cat['slug']); ?>"
                           class="text-sm font-semibold px-4 py-2 rounded-full transition-colors <?php echo $categoriaSlug === $cat['slug'] ? 'bg-white text-[#C81B23]' : 'bg-white/15 text-white hover:bg-white/30'; ?>">
                            <?php echo htmlspecialchars($cat['nombre'], ENT_QUOTES, 'UTF-8'); ?>
                            <span class="opacity-60">(<?php echo $cat['total_posts']; ?>)</span>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </header>

        <div class="max-w-[1280px] mx-auto px-4 md:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10">

                <!-- COLUMNA PRINCIPAL -->
                <section class="lg:col-span-8 space-y-10">

                    <?php if (empty($posts) && empty($postDestacado)): ?>
                        <div class="bg-white rounded-3xl p-12 text-center border border-[#e6bdb8]/30 shadow-sm">
                            <p class="text-[#5f5e5e] text-lg">
                                <?php echo $hayFiltro ? 'No encontramos artículos con ese criterio.' : 'Aún no hay artículos publicados. Vuelve pronto.'; ?>
                            </p>
                        </div>
                    <?php endif; ?>

                    <?php if ($postDestacado): ?>
                        <article class="bg-white rounded-3xl overflow-hidden shadow-lg border border-[#e6bdb8]/20 hover:shadow-xl transition-shadow">
                            <div class="relative h-72 sm:h-96 bg-[#e4e2e1]">
                                <?php if (!empty($postDestacado['imagen_destacada'])): ?>
                                    <img src="<?php echo htmlspecialchars($postDestacado['imagen_destacada'], ENT_QUOTES, 'UTF-8'); ?>"
                                         alt="<?php echo htmlspecialchars($postDestacado['titulo'], ENT_QUOTES, 'UTF-8'); ?>"
                                         class="w-full h-full object-cover">
                                <?php endif; ?>
                                <?php if (!empty($postDestacado['nombre_categoria'])): ?>
                                    <span class="absolute top-4 left-4 bg-[#bb0114] text-white text-xs font-bold px-3 py-1.5 rounded-md shadow">
                                        <?php echo htmlspecialchars($postDestacado['nombre_categoria'], ENT_QUOTES, 'UTF-8'); ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                            <div class="p-6 sm:p-8">
                                <div class="text-xs text-[#5f5e5e]/70 mb-2 uppercase tracking-wide font-semibold">
                                    <?php echo bl_fecha_es($postDestacado['fecha_publicacion']); ?> · Por <?php echo htmlspecialchars($postDestacado['autor'], ENT_QUOTES, 'UTF-8'); ?> · <?php echo bl_tiempo_lectura($postDestacado['contenido']); ?>
                                </div>
                                <h2 class="font-editorial text-3xl sm:text-4xl font-semibold leading-tight hover:text-[#bb0114] transition-colors">
                                    <a href="blog_detalle.php?slug=<?php echo urlencode($postDestacado['slug']); ?>">
                                        <?php echo htmlspecialchars($postDestacado['titulo'], ENT_QUOTES, 'UTF-8'); ?>
                                    </a>
                                </h2>
                                <p class="text-[#5f5e5e] mt-3 line-clamp-3"><?php echo htmlspecialchars(bl_extracto($postDestacado, 220), ENT_QUOTES, 'UTF-8'); ?></p>
                                <a href="blog_detalle.php?slug=<?php echo urlencode($postDestacado['slug']); ?>"
                                   class="mt-6 inline-flex items-center text-[#bb0114] font-bold hover:underline">
                                    Leer artículo completo
                                    <span class="material-symbols-outlined text-[18px] ml-1">arrow_forward</span>
                                </a>
                            </div>
                        </article>
                    <?php endif; ?>

                    <?php if (!empty($posts)): ?>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <?php foreach ($posts as $post): ?>
                                <article class="bg-white rounded-2xl overflow-hidden border border-[#e6bdb8]/20 shadow-sm hover:shadow-md transition-shadow">
                                    <a href="blog_detalle.php?slug=<?php echo urlencode($post['slug']); ?>" class="block h-48 bg-[#e4e2e1]">
                                        <?php if (!empty($post['imagen_destacada'])): ?>
                                            <img src="<?php echo htmlspecialchars($post['imagen_destacada'], ENT_QUOTES, 'UTF-8'); ?>"
                                                 alt="<?php echo htmlspecialchars($post['titulo'], ENT_QUOTES, 'UTF-8'); ?>"
                                                 class="w-full h-full object-cover">
                                        <?php endif; ?>
                                    </a>
                                    <div class="p-5">
                                        <?php if (!empty($post['nombre_categoria'])): ?>
                                            <span class="text-xs font-bold text-[#bb0114] uppercase"><?php echo htmlspecialchars($post['nombre_categoria'], ENT_QUOTES, 'UTF-8'); ?></span>
                                        <?php endif; ?>
                                        <h3 class="font-editorial text-xl font-semibold mt-1.5 leading-snug hover:text-[#bb0114] transition-colors">
                                            <a href="blog_detalle.php?slug=<?php echo urlencode($post['slug']); ?>">
                                                <?php echo htmlspecialchars($post['titulo'], ENT_QUOTES, 'UTF-8'); ?>
                                            </a>
                                        </h3>
                                        <p class="text-[#5f5e5e] text-sm mt-2 line-clamp-2"><?php echo htmlspecialchars(bl_extracto($post), ENT_QUOTES, 'UTF-8'); ?></p>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </section>

                <!-- SIDEBAR -->
                <aside class="lg:col-span-4 space-y-8">

                    <?php if ($edicionRevista): ?>
                        <div class="bg-[#1b1c1c] rounded-3xl p-6 text-white shadow-xl relative overflow-hidden border border-white/10">
                            <div class="absolute -right-10 -bottom-10 w-40 h-40 bg-[#bb0114]/25 rounded-full blur-2xl"></div>

                            <span class="bg-[#bb0114] text-white text-xs font-bold px-2.5 py-1 rounded uppercase tracking-wider">
                                Edición Digital
                            </span>
                            <h3 class="text-2xl font-bold mt-3">Revista Todo Viajes</h3>
                            <p class="text-white/60 text-sm mt-1"><?php echo htmlspecialchars($edicionRevista['titulo'], ENT_QUOTES, 'UTF-8'); ?></p>

                            <?php if (!empty($edicionRevista['portada_imagen'])): ?>
                                <div class="my-6 flex justify-center relative z-10">
                                    <a href="revista_ediciones.php?id_edicion=<?php echo (int)$edicionRevista['id_edicion']; ?>"
                                       class="group block shadow-2xl rounded-lg overflow-hidden border-2 border-white/10 transform hover:-translate-y-1 transition-transform">
                                        <img src="<?php echo htmlspecialchars($edicionRevista['portada_imagen'], ENT_QUOTES, 'UTF-8'); ?>"
                                             alt="Portada revista" class="w-44 h-60 object-cover">
                                    </a>
                                </div>
                            <?php endif; ?>

                            <a href="revista_ediciones.php?id_edicion=<?php echo (int)$edicionRevista['id_edicion']; ?>"
                               class="relative z-10 block w-full text-center bg-[#bb0114] hover:bg-white hover:text-[#bb0114] text-white font-bold py-3 px-4 rounded-xl shadow-lg transition-colors text-sm">
                                 Leer Revista Interactiva
                            </a>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($categorias)): ?>
                        <div class="bg-white rounded-2xl p-6 border border-[#e6bdb8]/30 shadow-sm">
                            <h4 class="font-bold text-lg mb-4 border-b border-[#e6bdb8]/40 pb-3">Explora Categorías</h4>
                            <ul class="space-y-2 text-sm font-medium">
                                <?php foreach ($categorias as $cat): ?>
                                    <li>
                                        <a href="blog.php?categoria=<?php echo urlencode($cat['slug']); ?>"
                                           class="flex justify-between items-center text-[#5f5e5e] hover:text-[#bb0114]">
                                            <span><?php echo htmlspecialchars($cat['nombre'], ENT_QUOTES, 'UTF-8'); ?></span>
                                            <span class="text-[#5f5e5e]/60 bg-[#fbf9f8] px-2 py-0.5 rounded-full text-xs"><?php echo $cat['total_posts']; ?></span>
                                        </a>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <div class="bg-[#fde8e8] border border-[#e6bdb8] rounded-2xl p-6 text-center">
                        <h4 class="font-bold">¿Listo para viajar?</h4>
                        <p class="text-xs text-[#5f5e5e] mt-1 mb-4">Encuentra los mejores paquetes y hoteles al mejor precio.</p>
                        <a href="index.php#motor-reservas" class="inline-block bg-[#1b1c1c] text-white font-bold text-xs py-3 px-6 rounded-xl hover:bg-[#bb0114] transition-colors">
                            Ir al Buscador
                        </a>
                    </div>

                </aside>
            </div>
        </div>
    </main>

    <?php require_once __DIR__ . '/elements/footer.php'; ?>
    <?php include __DIR__ . '/elements/botones_flotantes.php'; ?>

</body>
</html>