<?php
declare(strict_types=1);

require_once __DIR__ . '/core/configuracion.inc.php';

$paginas = [];
$errorCarga = null;

try {
    $crud = new Crud();

    $res_ag = $crud->select("id_agencia", "nombre_comercial")->from("agencias")->execute();
    $agencias_idx = [];
    foreach ($crud->listar($res_ag) as $a) {
        $agencias_idx[(int)$a['id_agencia']] = $a['nombre_comercial'];
    }

    $res_pag = (new Crud())
        ->select("*")
        ->from("revista_paginas")
        ->where("estatus = '1'")
        ->order("CAST(numero_pagina AS UNSIGNED) ASC")
        ->execute();

    foreach ((new Crud())->listar($res_pag) as $p) {
        $paginas[] = [
            'id_pagina'      => (int)$p['id_pagina'],
            'numero_pagina'  => (int)$p['numero_pagina'],
            'imagen_url'     => $p['imagen_url'] ? 'assets/img/revista/' . $p['imagen_url'] : '',
            'nombre_agencia' => $agencias_idx[(int)$p['id_agencia']] ?? '',
        ];
    }
} catch (Throwable $e) {
    // Nunca dejar la página en blanco por un error de BD: lo registramos
    // en el log del servidor y mostramos la vista "sin páginas disponibles".
    error_log('[revista.php] Error cargando la revista: ' . $e->getMessage());
    $paginas = [];
    $errorCarga = $e->getMessage();
}
?>
<!DOCTYPE html>
<html class="scroll-smooth" lang="es">
<head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
    <title>Todo Viajes - Revista Digital</title>
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;700;800&family=Inter:wght@400;500;600&display=swap" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=block" rel="stylesheet"/>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        body { font-family: 'Inter', sans-serif; }
        .rv-page { display: none; }
        .rv-page.rv-activa { display: flex; }
        .rv-thumb.rv-activa { outline: 2px solid #bb0114; outline-offset: 2px; }
    </style>
</head>
<body class="bg-[#fbf9f8] text-[#1b1c1c] overflow-x-hidden">

    <?php require_once __DIR__ . '/elements/nav.php'; ?>

    <main class="max-w-[1100px] mx-auto pt-32 md:pt-40 px-4 md:px-10 pb-24">

        <div class="text-center mb-10">
            <p class="text-xs tracking-[0.35em] uppercase font-bold text-[#bb0114] mb-3">Todo Viajes</p>
            <h1 class="font-['Montserrat'] text-3xl md:text-5xl font-extrabold">Revista Digital</h1>
            <p class="text-[#5f5e5e] mt-3 max-w-xl mx-auto">Descubre destinos, promociones y experiencias de nuestras agencias afiliadas.</p>
        </div>

        <?php if (empty($paginas)): ?>

            <div class="text-center py-20 bg-white rounded-2xl shadow-sm border border-black/5">
                <span class="material-symbols-outlined text-5xl text-[#5f5e5e]/40 mb-2">auto_stories</span>
                <p class="text-[#5f5e5e]">Por el momento no hay páginas publicadas de la revista. ¡Vuelve pronto!</p>
                <?php if ($errorCarga && (($_SESSION['tipo'] ?? '') === 'admin')): ?>
                    <p class="mt-4 text-xs text-left inline-block bg-red-50 text-red-700 px-4 py-2 rounded-lg font-mono">
                        Detalle (solo visible para admin): <?php echo htmlspecialchars($errorCarga, ENT_QUOTES, 'UTF-8'); ?>
                    </p>
                <?php endif; ?>
            </div>

        <?php else: ?>

            <!-- VISOR PRINCIPAL -->
            <div class="relative bg-white rounded-2xl shadow-lg border border-black/5 overflow-hidden">

                <div id="rv-visor" class="relative w-full aspect-[4/5] md:aspect-[16/10] bg-[#eef1f5]">
                    <?php foreach ($paginas as $i => $p): ?>
                        <div class="rv-page absolute inset-0 flex-col items-center justify-center <?php echo $i === 0 ? 'rv-activa' : ''; ?>" data-indice="<?php echo $i; ?>">
                            <?php if ($p['imagen_url']): ?>
                                <img src="<?php echo htmlspecialchars($p['imagen_url'], ENT_QUOTES, 'UTF-8'); ?>"
                                     alt="Página <?php echo $p['numero_pagina']; ?>"
                                     class="w-full h-full object-contain bg-white">
                            <?php else: ?>
                                <div class="w-full h-full flex items-center justify-center text-[#5f5e5e]">
                                    <span class="material-symbols-outlined text-6xl">image_not_supported</span>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>

                    <!-- Controles -->
                    <button id="rv-prev" class="absolute left-3 top-1/2 -translate-y-1/2 w-11 h-11 rounded-full bg-white/90 shadow-md flex items-center justify-center text-[#1b1c1c] hover:bg-[#bb0114] hover:text-white transition-colors">
                        <span class="material-symbols-outlined">chevron_left</span>
                    </button>
                    <button id="rv-next" class="absolute right-3 top-1/2 -translate-y-1/2 w-11 h-11 rounded-full bg-white/90 shadow-md flex items-center justify-center text-[#1b1c1c] hover:bg-[#bb0114] hover:text-white transition-colors">
                        <span class="material-symbols-outlined">chevron_right</span>
                    </button>
                </div>

                <!-- Pie: número de página + agencia -->
                <div class="flex items-center justify-between px-5 py-4 border-t border-black/5">
                    <p class="text-sm text-[#5f5e5e]">
                        Página <span id="rv-num-actual" class="font-bold text-[#1b1c1c]">1</span> de <?php echo count($paginas); ?>
                    </p>
                    <p id="rv-agencia-actual" class="text-sm font-semibold text-[#bb0114] truncate max-w-[60%] text-right"></p>
                </div>
            </div>

            <!-- TIRA DE MINIATURAS -->
            <div class="mt-6 flex gap-3 overflow-x-auto pb-2">
                <?php foreach ($paginas as $i => $p): ?>
                    <button class="rv-thumb flex-shrink-0 w-16 h-20 md:w-20 md:h-24 rounded-lg overflow-hidden border border-black/10 bg-[#eef1f5] <?php echo $i === 0 ? 'rv-activa' : ''; ?>" data-indice="<?php echo $i; ?>">
                        <?php if ($p['imagen_url']): ?>
                            <img src="<?php echo htmlspecialchars($p['imagen_url'], ENT_QUOTES, 'UTF-8'); ?>" alt="Miniatura página <?php echo $p['numero_pagina']; ?>" class="w-full h-full object-cover">
                        <?php endif; ?>
                    </button>
                <?php endforeach; ?>
            </div>

            <script>
                const paginas = <?php echo json_encode(array_map(fn($p) => ['agencia' => $p['nombre_agencia']], $paginas), JSON_UNESCAPED_UNICODE); ?>;
                let indiceActual = 0;

                const vistas = document.querySelectorAll('.rv-page');
                const miniaturas = document.querySelectorAll('.rv-thumb');
                const numActualEl = document.getElementById('rv-num-actual');
                const agenciaActualEl = document.getElementById('rv-agencia-actual');

                function irA(nuevoIndice) {
                    if (nuevoIndice < 0 || nuevoIndice >= paginas.length) return;
                    indiceActual = nuevoIndice;

                    vistas.forEach(v => v.classList.toggle('rv-activa', Number(v.dataset.indice) === indiceActual));
                    miniaturas.forEach(m => m.classList.toggle('rv-activa', Number(m.dataset.indice) === indiceActual));

                    numActualEl.textContent = indiceActual + 1;
                    agenciaActualEl.textContent = paginas[indiceActual].agencia || '';
                }

                document.getElementById('rv-prev').addEventListener('click', () => irA(indiceActual - 1));
                document.getElementById('rv-next').addEventListener('click', () => irA(indiceActual + 1));
                miniaturas.forEach(m => m.addEventListener('click', () => irA(Number(m.dataset.indice))));

                document.addEventListener('keydown', (e) => {
                    if (e.key === 'ArrowLeft') irA(indiceActual - 1);
                    if (e.key === 'ArrowRight') irA(indiceActual + 1);
                });

                irA(0);
            </script>

        <?php endif; ?>

    </main>

    <?php require_once __DIR__ . '/elements/footer.php'; ?>

    <?php include __DIR__ . '/elements/floating_contact.php'; ?>

</body>
</html>
