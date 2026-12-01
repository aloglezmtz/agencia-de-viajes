<?php
declare(strict_types=1);

/**
 * ajax/agencia_cercana.php
 *
 * Recibe lat/lng por POST y regresa la agencia activa más cercana,
 * limitando la búsqueda a agencias en México (MX) o Estados Unidos (US).
 *
 * Request:  POST lat=20.6597, lng=-103.3496
 * Response: { success: true, agencia: {...}, distancia_km: 4.2 }
 */

require_once __DIR__ . '/../core/configuracion.inc.php';

header('Content-Type: application/json');

$lat = filter_input(INPUT_POST, 'lat', FILTER_VALIDATE_FLOAT);
$lng = filter_input(INPUT_POST, 'lng', FILTER_VALIDATE_FLOAT);

if ($lat === false || $lat === null || $lng === false || $lng === null) {
    echo json_encode(['success' => false, 'message' => 'Coordenadas inválidas.']);
    exit;
}

// Validación básica de rango geográfico (evita valores absurdos)
if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
    echo json_encode(['success' => false, 'message' => 'Coordenadas fuera de rango.']);
    exit;
}

$crud = new Crud();

// ¿Existe ya la columna `pais`? Si el script SQL de actualización todavía no
// se ha ejecutado, la consulta fallaría y Crud abortaría imprimiendo HTML,
// rompiendo la respuesta JSON. Comprobándolo antes, el endpoint sigue
// funcionando (sin el filtro por país) en lugar de reventar.
$tienePais = false;
try {
    $resCol = $crud->raw("SHOW COLUMNS FROM agencias LIKE 'pais'")->execute(true);
    $tienePais = !empty($crud->listar($resCol));
} catch (\Throwable $e) {
    $tienePais = false;
}

$colPais    = $tienePais ? 'pais,' : "'MX' AS pais,";
$filtroPais = $tienePais ? "AND pais IN ('MX', 'US')" : '';

// Fórmula de Haversine calculada directamente en SQL (radio de la Tierra ~6371 km).
// Se limita a agencias activas, con coordenadas cargadas y país MX o US.
$sql = "
    SELECT
        id_agencia, nombre_comercial, direccion, ciudad, estado_ubicacion, {$colPais}
        telefono, whatsapp, google_maps_url, latitud, longitud,
        (
            6371 * ACOS(
                COS(RADIANS({$lat})) * COS(RADIANS(latitud)) *
                COS(RADIANS(longitud) - RADIANS({$lng})) +
                SIN(RADIANS({$lat})) * SIN(RADIANS(latitud))
            )
        ) AS distancia_km
    FROM agencias
    WHERE
        estado = 1
        AND latitud IS NOT NULL
        AND longitud IS NOT NULL
        {$filtroPais}
    ORDER BY distancia_km ASC
    LIMIT 1
";

try {
    $res = $crud->raw($sql)->execute(true);
    $resultado = $crud->listar($res);
} catch (\Throwable $e) {
    error_log('[agencia_cercana] ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'No se pudo consultar las agencias.']);
    exit;
}

if (empty($resultado)) {
    echo json_encode(['success' => false, 'message' => 'No hay agencias disponibles cerca de tu ubicación.']);
    exit;
}

$agencia = $resultado[0];
$agencia['distancia_km'] = round((float)$agencia['distancia_km'], 1);

echo json_encode(['success' => true, 'agencia' => $agencia]);