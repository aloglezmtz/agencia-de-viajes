<?php
declare(strict_types=1);

require_once __DIR__ . '/core/configuracion.inc.php';

$crud = new Crud();

$slug = trim($_GET['slug'] ?? '');
if ($slug === '') {
    header('Location: blog.php');
    exit;
}

$resPost = $crud
    ->select("blog_posts.*, blog_categorias.nombre AS nombre_categoria, blog_categorias.slug AS slug_categoria")
    ->from("blog_posts")
    ->leftjoin("blog_categorias", "blog_categorias.id_categoria", "blog_posts.id_categoria")
    ->where("blog_posts.slug = '" . $crud->safe($slug) . "'", "blog_posts.estado = 'publicado'")
    ->execute();
$post = $crud->fetch($resPost);

if (!$post) {
    http_response_code(404);
    $nav_activo = 'blog';
    require_once __DIR__ . '/elements/nav.php';
    echo '<main class="pt-[160px] pb-24 text-center px-4">';
    echo '<p class="text-xs font-bold uppercase tracking-widest text-[#bb0114] kicker">Artículo no encontrado</p>';
    echo '<h1 class="font-editorial text-4xl mt-3">Este artículo ya no está disponible</h1>';
    echo '<a href="blog.php" class="inline-block mt-8 text-[#bb0114] font-bold hover:underline">&larr; Volver al blog</a>';
    echo '</main>';
    require_once __DIR__ . '/elements/footer.php';
    exit;
}

// Suma una vista, sin bloquear la carga de la página si falla.
try {
    (new Crud())->update("blog_posts")->set("vistas = vistas + 1")->where("id_post = '" . (int)$post['id_post'] . "'")->execute();
} catch (\Throwable $e) {
    error_log('[blog_detalle] No se pudo incrementar vistas: ' . $e->getMessage());
}

// Artículos relacionados: misma categoría, excluyendo el actual.
$relacionados = [];
if (!empty($post['id_categoria'])) {
    $resRel = $crud->select("id_post, titulo, slug, imagen_destacada, fecha_publicacion")
        ->from("blog_posts")
        ->where("estado = 'publicado'", "id_categoria = '" . (int)$post['id_categoria'] . "'", "id_post != '" . (int)$post['id_post'] . "'")
        ->order("fecha_publicacion DESC")
        ->limit(3)
        ->execute();
    $relacionados = $crud->listar($resRel);
}

// Revista digital (mismo módulo que usa blog.php, se reutiliza el repo existente).
$edicionRevista = null;
try {
    $edicionRevista = (new RevistaRepo())->obtenerEdicionPublicaMasReciente();
} catch (\Throwable $e) {
    error_log('[blog_detalle] No se pudo cargar la edición de la revista: ' . $e->getMessage());
}

function bd_fecha_es(string $fecha): string
{
    static $meses = [1 => 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
    $ts = strtotime($fecha);
    return (int)date('j', $ts) . ' de ' . $meses[(int)date('n', $ts)] . ', ' . date('Y', $ts);
}

function bd_tiempo_lectura(string $contenidoHtml): string
{
    $palabras = str_word_count(strip_tags($contenidoHtml));
    $min = max(1, (int)ceil($palabras / 200));
    return $min . ' min de lectura';
}

$urlActual = 'https://' . ($_SERVER['HTTP_HOST'] ?? 'todoviajes.com.mx') . $_SERVER['REQUEST_URI'];
?>
<!DOCTYPE html>
<html class="scroll-smooth" lang="es">
<head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
    <title><?php echo htmlspecialchars($post['titulo'], ENT_QUOTES, 'UTF-8'); ?> | Blog Todo Viajes</title>
    <meta name="description" content="<?php echo htmlspecialchars(mb_substr(strip_tags($post['extracto'] ?: $post['contenido']), 0, 160), ENT_QUOTES, 'UTF-8'); ?>">
    <meta property="og:title" content="<?php echo htmlspecialchars($post['titulo'], ENT_QUOTES, 'UTF-8'); ?>">
    <?php if (!empty($post['imagen_destacada'])): ?>
        <meta property="og:image" content="<?php echo htmlspecialchars($post['imagen_destacada'], ENT_QUOTES, 'UTF-8'); ?>">
    <?php endif; ?>
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,500&family=Montserrat:wght@400;500;600;700;800&family=Lato:wght@400;700&display=swap" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=block" rel="stylesheet"/>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        body { font-family: 'Lato', sans-serif; }
        h1, h2, h3, h4 { font-family: 'Montserrat', sans-serif; }
        .font-editorial { font-family: 'Playfair Display', serif; }
        .kicker { letter-spacing: .18em; }

        .contenido-articulo { font-size: 1.125rem; line-height: 1.85; color: #33302f; }
        .contenido-articulo p { margin-bottom: 1.4em; }
        .contenido-articulo h2 { font-family: 'Playfair Display', serif; font-size: 1.85rem; font-weight: 600; margin: 2em 0 .6em; color: #1b1c1c; }
        .contenido-articulo h3 { font-family: 'Montserrat', sans-serif; font-size: 1.3rem; font-weight: 700; margin: 1.8em 0 .5em; color: #1b1c1c; }
        .contenido-articulo a { color: #bb0114; text-decoration: underline; text-underline-offset: 2px; }
        .contenido-articulo img { border-radius: 16px; margin: 1.8em 0; width: 100%; height: auto; }
        .contenido-articulo blockquote {
            border-left: 3px solid #bb0114; padding: .3em 0 .3em 1.4em; margin: 1.8em 0;
            font-family: 'Playfair Display', serif; font-style: italic; font-size: 1.3rem; color: #1b1c1c;
        }
        .contenido-articulo ul, .contenido-articulo ol { margin: 0 0 1.4em 1.4em; }
        .contenido-articulo li { margin-bottom: .5em; }
    </style>
</head>
<body class="bg-[#fbf9f8] text-[#1b1c1c] antialiased overflow-x-hidden">

    <?php $nav_activo = 'blog'; require_once __DIR__ . '/elements/nav.php'; ?>

    <main class="pt-[130px] md:pt-[150px] pb-20">

        <div class="max-w-[820px] mx-auto px-4 md:px-8 mb-6">
            <nav class="text-xs text-[#5f5e5e] flex items-center gap-2 flex-wrap">
                <a href="blog.php" class="hover:text-[#bb0114]">Blog</a>
                <span>/</span>
                <?php if (!empty($post['nombre_categoria'])): ?>
                    <a href="blog.php?categoria=<?php echo urlencode($post['slug_categoria']); ?>" class="hover:text-[#bb0114]">
                        <?php echo htmlspecialchars($post['nombre_categoria'], ENT_QUOTES, 'UTF-8'); ?>
                    </a>
                <?php else: ?>
                    <span>Artículo</span>
                <?php endif; ?>
            </nav>
        </div>

        <header class="max-w-[820px] mx-auto px-4 md:px-8 text-center mb-10">
            <?php if (!empty($post['nombre_categoria'])): ?>
                <span class="kicker text-xs font-bold uppercase text-[#bb0114]">
                    — <?php echo htmlspecialchars($post['nombre_categoria'], ENT_QUOTES, 'UTF-8'); ?> —
                </span>
            <?php endif; ?>
            <h1 class="font-editorial text-4xl md:text-5xl font-semibold leading-tight mt-4">
                <?php echo htmlspecialchars($post['titulo'], ENT_QUOTES, 'UTF-8'); ?>
            </h1>
            <div class="flex items-center justify-center gap-2 text-sm text-[#5f5e5e] mt-6">
                <span class="w-8 h-8 rounded-full bg-[#fde8e8] text-[#bb0114] flex items-center justify-center font-bold text-xs">
                    <?php echo htmlspecialchars(mb_strtoupper(mb_substr($post['autor'], 0, 1)), ENT_QUOTES, 'UTF-8'); ?>
                </span>
                <span class="font-semibold"><?php echo htmlspecialchars($post['autor'], ENT_QUOTES, 'UTF-8'); ?></span>
                <span>·</span>
                <span><?php echo bd_fecha_es($post['fecha_publicacion']); ?></span>
                <span>·</span>
                <span><?php echo bd_tiempo_lectura($post['contenido']); ?></span>
            </div>
        </header>

        <?php if (!empty($post['imagen_destacada'])): ?>
            <div class="max-w-[1100px] mx-auto px-4 md:px-8 mb-12">
                <img src="<?php echo htmlspecialchars($post['imagen_destacada'], ENT_QUOTES, 'UTF-8'); ?>"
                     alt="<?php echo htmlspecialchars($post['titulo'], ENT_QUOTES, 'UTF-8'); ?>"
                     class="w-full h-[320px] md:h-[480px] object-cover rounded-3xl shadow-lg">
            </div>
        <?php endif; ?>

        <div class="max-w-[820px] mx-auto px-4 md:px-8 grid grid-cols-1 md:grid-cols-[56px_1fr] gap-8">

            <aside class="hidden md:flex flex-col items-center gap-3 sticky top-[150px] h-fit">
                <span class="text-[10px] uppercase tracking-widest text-[#5f5e5e] mb-1">Compartir</span>
                <a href="https://api.whatsapp.com/send?text=<?php echo urlencode($post['titulo'] . ' ' . $urlActual); ?>"
                   target="_blank" rel="noopener"
                   class="w-10 h-10 rounded-full bg-[#f4f1f0] flex items-center justify-center text-[#5c403c] hover:bg-[#25D366] hover:text-white transition-colors">
                    <i class="fa-brands fa-whatsapp"></i>
                </a>
                <a href="https://www.facebook.com/sharer/sharer.php?u=<?php echo urlencode($urlActual); ?>"
                   target="_blank" rel="noopener"
                   class="w-10 h-10 rounded-full bg-[#f4f1f0] flex items-center justify-center text-[#5c403c] hover:bg-[#1877F2] hover:text-white transition-colors">
                    <i class="fa-brands fa-facebook-f"></i>
                </a>
                <button onclick="copiarEnlace()"
                        class="w-10 h-10 rounded-full bg-[#f4f1f0] flex items-center justify-center text-[#5c403c] hover:bg-[#bb0114] hover:text-white transition-colors"
                        title="Copiar enlace">
                    <i class="fa-solid fa-link"></i>
                </button>
            </aside>

            <article class="contenido-articulo">
                <?php echo $post['contenido']; ?>
            </article>
        </div>

        <div class="md:hidden max-w-[820px] mx-auto px-4 mt-10 flex items-center justify-center gap-3">
            <span class="text-xs uppercase tracking-widest text-[#5f5e5e]">Compartir:</span>
            <a href="https://api.whatsapp.com/send?text=<?php echo urlencode($post['titulo'] . ' ' . $urlActual); ?>" target="_blank" rel="noopener"
               class="w-9 h-9 rounded-full bg-[#f4f1f0] flex items-center justify-center text-[#5c403c]"><i class="fa-brands fa-whatsapp"></i></a>
            <a href="https://www.facebook.com/sharer/sharer.php?u=<?php echo urlencode($urlActual); ?>" target="_blank" rel="noopener"
               class="w-9 h-9 rounded-full bg-[#f4f1f0] flex items-center justify-center text-[#5c403c]"><i class="fa-brands fa-facebook-f"></i></a>
        </div>

        <div class="max-w-[820px] mx-auto px-4 md:px-8 mt-16">
            <div class="bg-[#bb0114] rounded-3xl px-8 py-10 text-center shadow-xl">
                <h3 class="font-editorial text-2xl md:text-3xl text-white font-semibold">¿Este destino te inspiró?</h3>
                <p class="text-white/85 mt-2 mb-6 max-w-md mx-auto text-sm">Encuentra los mejores paquetes y hoteles con la atención de siempre.</p>
                <a href="index.php#motor-reservas"
                   class="inline-flex items-center gap-2 bg-white text-[#bb0114] hover:bg-[#1b1c1c] hover:text-white font-bold px-8 py-3.5 rounded-full transition-colors">
                    Buscar mi viaje
                    <span class="material-symbols-outlined text-lg">arrow_forward</span>
                </a>
            </div>
        </div>

        <?php if (!empty($relacionados)): ?>
            <div class="max-w-[1100px] mx-auto px-4 md:px-8 mt-20">
                <h3 class="kicker text-xs font-bold uppercase text-[#bb0114] text-center mb-2">— También te puede interesar —</h3>
                <h2 class="font-editorial text-3xl text-center mb-10">Sigue explorando</h2>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <?php foreach ($relacionados as $rel): ?>
                        <a href="blog_detalle.php?slug=<?php echo urlencode($rel['slug']); ?>"
                           class="group block bg-white rounded-2xl overflow-hidden border border-[#e6bdb8]/20 shadow-sm hover:shadow-lg transition-shadow">
                            <div class="h-40 bg-[#e4e2e1] overflow-hidden">
                                <?php if (!empty($rel['imagen_destacada'])): ?>
                                    <img src="<?php echo htmlspecialchars($rel['imagen_destacada'], ENT_QUOTES, 'UTF-8'); ?>"
                                         alt="<?php echo htmlspecialchars($rel['titulo'], ENT_QUOTES, 'UTF-8'); ?>"
                                         class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                                <?php endif; ?>
                            </div>
                            <div class="p-5">
                                <p class="text-xs text-[#5f5e5e]/70 mb-1"><?php echo bd_fecha_es($rel['fecha_publicacion']); ?></p>
                                <h4 class="font-editorial text-lg font-semibold leading-snug group-hover:text-[#bb0114] transition-colors">
                                    <?php echo htmlspecialchars($rel['titulo'], ENT_QUOTES, 'UTF-8'); ?>
                                </h4>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($edicionRevista): ?>
            <div class="max-w-[820px] mx-auto px-4 md:px-8 mt-16">
                <div class="bg-[#1b1c1c] rounded-3xl p-8 text-white shadow-xl relative overflow-hidden border border-white/10 flex flex-col sm:flex-row items-center gap-6">
                    <div class="absolute -right-10 -bottom-10 w-40 h-40 bg-[#bb0114]/25 rounded-full blur-2xl"></div>
                    <?php if (!empty($edicionRevista['portada_imagen'])): ?>
                        <img src="<?php echo htmlspecialchars($edicionRevista['portada_imagen'], ENT_QUOTES, 'UTF-8'); ?>"
                             alt="Portada revista" class="w-28 h-36 object-cover rounded-lg shadow-xl relative z-10 shrink-0">
                    <?php endif; ?>
                    <div class="relative z-10 text-center sm:text-left">
                        <span class="bg-[#bb0114] text-white text-xs font-bold px-2.5 py-1 rounded uppercase tracking-wider">Edición Digital</span>
                        <h3 class="font-editorial text-2xl font-semibold mt-3"><?php echo htmlspecialchars($edicionRevista['titulo'], ENT_QUOTES, 'UTF-8'); ?></h3>
                        <a href="revista_ediciones.php?id_edicion=<?php echo (int)$edicionRevista['id_edicion']; ?>"
                           class="inline-block mt-4 bg-[#bb0114] hover:bg-white hover:text-[#bb0114] text-white font-bold py-2.5 px-6 rounded-xl transition-colors text-sm">
                            Leer Revista Interactiva
                        </a>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <div class="max-w-[820px] mx-auto px-4 md:px-8 mt-14 text-center">
            <a href="blog.php" class="inline-flex items-center gap-2 text-[#bb0114] font-bold hover:underline">
                <span class="material-symbols-outlined text-lg">arrow_back</span>
                Volver al blog
            </a>
        </div>
    </main>

    <?php require_once __DIR__ . '/elements/footer.php'; ?>

    <script>
        function copiarEnlace() {
            navigator.clipboard.writeText(window.location.href).then(() => {
                alert('Enlace copiado al portapapeles.');
            });
        }
    </script>
    <?php include __DIR__ . '/elements/floating_contact.php'; ?>
</body>
</html>