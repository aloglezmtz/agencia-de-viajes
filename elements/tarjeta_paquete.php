<?php

if (!isset($urlBase)) {
    $urlBase = '';
}

$leyendaPrecio = 'Precios en base doble';


if (!isset($paquete) || !is_array($paquete)) {
    return;
}
?>
<article class="bg-white rounded-3xl overflow-hidden shadow-lg hover:shadow-2xl transition-all duration-300 flex flex-col group hover:-translate-y-2 border border-gray-200">

    <!-- Imagen -->
    <div class="h-[280px] w-full overflow-hidden relative m-3 rounded-2xl">

        <img
            src="<?= htmlspecialchars($paquete['imagen'] ?? 'assets/img/default-travel.jpg'); ?>"
            alt="<?= htmlspecialchars($paquete['titulo']); ?>"
            class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-700">

        <?php
        $tieneOferta = (float)($paquete['precio_oferta'] ?? 0) > 0 && (float)$paquete['precio_oferta'] < (float)$paquete['precio'];
        $precioFinal = $tieneOferta ? $paquete['precio_oferta'] : $paquete['precio'];
        $moneda  = in_array($paquete['moneda'] ?? 'MXN', ['MXN', 'USD', 'EUR'], true) ? $paquete['moneda'] : 'MXN';
        $simbolo = $moneda === 'EUR' ? '€' : '$';
        ?>
        <?php if ($tieneOferta): ?>
            <?php
            $descuento = round(
                (($paquete['precio'] - $paquete['precio_oferta']) / $paquete['precio']) * 100
            );
            ?>
            <div class="absolute top-4 right-4 bg-[#bb0114] text-white px-4 py-2 rounded-full font-bold">
                -<?= $descuento ?>%
            </div>
        <?php endif; ?>

        <?php if ($paquete['destacado'] == 1): ?>
            <div class="absolute top-4 left-4 bg-yellow-400 text-black px-4 py-2 rounded-full text-sm font-bold">
                Destacado
            </div>
        <?php endif; ?>
    </div>

    <!-- Información -->
    <div class="p-6 flex flex-col flex-grow">   

        <div class="flex flex-wrap gap-2 mb-4">
            <?php if (!empty($paquete['categoria'])): ?>
                <span class="bg-red-100 text-red-700 px-3 py-1 rounded-full text-xs font-semibold">
                    <?= htmlspecialchars($paquete['categoria']); ?>
                </span>
            <?php endif; ?>

            <?php if (!empty($paquete['destino'])): ?>
                <span class="bg-gray-100 text-gray-700 px-3 py-1 rounded-full text-xs">
                    <?= htmlspecialchars($paquete['destino']); ?>
                </span>
            <?php endif; ?>
        </div>

        <h2 class="text-2xl font-bold text-gray-900 mb-3">
            <?= htmlspecialchars($paquete['titulo']); ?>
        </h2>

        <p class="text-gray-600 mb-6 flex-grow">
            <?= htmlspecialchars($paquete['descripcion_corta']); ?>
        </p>

        <div class="border-t pt-4 mb-4 space-y-2 text-sm text-gray-500">

            <div>
                <?= (int)$paquete['duracion_dias']; ?> días /
                <?= (int)$paquete['duracion_noches']; ?> noches
            </div>

            <?php if (($paquete['tipo_fechas'] ?? '') === 'temporada' && !empty($paquete['periodo_texto'])): ?>

                <div>
                    <strong>Salidas:</strong>
                    <?= htmlspecialchars($paquete['periodo_texto']); ?>
                </div>

            <?php elseif(!empty($paquete['fecha_viaje'])): ?>

                <div>
                    <strong>Fecha de viaje:</strong>

                    <?php

                    $dias = [
                        'Sunday' => 'Domingo',
                        'Monday' => 'Lunes',
                        'Tuesday' => 'Martes',
                        'Wednesday' => 'Miércoles',
                        'Thursday' => 'Jueves',
                        'Friday' => 'Viernes',
                        'Saturday' => 'Sábado'
                    ];

                    $meses = [
                        1 => 'enero',
                        2 => 'febrero',
                        3 => 'marzo',
                        4 => 'abril',
                        5 => 'mayo',
                        6 => 'junio',
                        7 => 'julio',
                        8 => 'agosto',
                        9 => 'septiembre',
                        10 => 'octubre',
                        11 => 'noviembre',
                        12 => 'diciembre'
                    ];

                    $fecha = strtotime($paquete['fecha_viaje']);

                    echo $dias[date('l', $fecha)] . ' ' .
                        date('d', $fecha) . ' de ' .
                        $meses[(int)date('n', $fecha)] . ' de ' .
                        date('Y', $fecha);

                    ?>

                </div>

            <?php endif; ?>

        </div>
        <div class="flex justify-between items-center">
            <div>
                <?php if ($tieneOferta): ?>
                    <span class="line-through text-gray-400">
                        <?= $simbolo ?><?= number_format($paquete['precio'], 2); ?>
                    </span>
                <?php endif; ?>

                <div class="text-2xl font-bold text-[#bb0114]">
                    <?= $simbolo ?><?= number_format($precioFinal, 2); ?> <span class="text-sm font-semibold text-gray-500"><?= $moneda ?></span>
                </div>
                <p class="text-xs text-gray-500 mt-1"><?= htmlspecialchars($leyendaPrecio); ?></p>
            </div>
        </div>

        <div class="mt-6">
            <a
                href="<?= $urlBase; ?>?id_paquete=<?= (int)$paquete['id_paquete']; ?>"
                class="block text-center bg-[#bb0114] hover:bg-[#e02929] text-white font-semibold py-3 rounded-full transition">
                Ver paquete
            </a>
        </div>
    </div>
</article>