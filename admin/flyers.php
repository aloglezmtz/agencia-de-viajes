<?php
declare(strict_types=1);

require_once __DIR__ . '/../core/configuracion.inc.php';

Helper::validar_admin();

$crud = new Crud();

function flyers_a_pdf(array $archivos, string $destino): array
{
    if (!function_exists('imagecreatetruecolor') || !function_exists('imagejpeg')) {
        throw new \RuntimeException('El servidor no tiene la extensión GD de PHP activada.');
    }
    if (count($archivos) === 0) {
        throw new \RuntimeException('No se recibió ninguna imagen.');
    }
    if (count($archivos) > 20) {
        throw new \RuntimeException('Puedes subir máximo 20 imágenes por flyer.');
    }

    $paginas = [];
    $portada = '';
    foreach ($archivos as $ruta) {
        $info = @getimagesize($ruta);
        if (!$info) {
            throw new \RuntimeException('Uno de los archivos no es una imagen válida.');
        }
        if (filesize($ruta) > 10 * 1024 * 1024) {
            throw new \RuntimeException('Cada imagen debe pesar máximo 10 MB.');
        }

        switch ($info[2]) {
            case IMAGETYPE_PNG:  $img = @imagecreatefrompng($ruta);  break;
            case IMAGETYPE_JPEG: $img = @imagecreatefromjpeg($ruta); break;
            case IMAGETYPE_WEBP: $img = function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($ruta) : false; break;
            default:             $img = false;
        }
        if (!$img) {
            throw new \RuntimeException('Las imágenes deben ser PNG, JPG o WEBP.');
        }

        $w = imagesx($img);
        $h = imagesy($img);
        $anchoFinal = min($w, 1600);
        $altoFinal  = (int)round($h * $anchoFinal / $w);

        $lienzo = imagecreatetruecolor($anchoFinal, $altoFinal);
        imagefill($lienzo, 0, 0, imagecolorallocate($lienzo, 255, 255, 255));
        imagecopyresampled($lienzo, $img, 0, 0, 0, 0, $anchoFinal, $altoFinal, $w, $h);
        imagedestroy($img);

        if ($portada === '') {
            $anchoP = min($anchoFinal, 640);
            $altoP  = (int)round($altoFinal * $anchoP / $anchoFinal);
            $mini = imagecreatetruecolor($anchoP, $altoP);
            imagecopyresampled($mini, $lienzo, 0, 0, 0, 0, $anchoP, $altoP, $anchoFinal, $altoFinal);
            ob_start();
            imagejpeg($mini, null, 82);
            $portada = (string)ob_get_clean();
            imagedestroy($mini);
        }

        ob_start();
        imagejpeg($lienzo, null, 88);
        $jpg = (string)ob_get_clean();
        imagedestroy($lienzo);

        $paginas[] = ['jpg' => $jpg, 'w' => $anchoFinal, 'h' => $altoFinal];
    }

    $n   = count($paginas);
    $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
    $off = [];
    $obj = function (int $id, string $cuerpo) use (&$pdf, &$off) {
        $off[$id] = strlen($pdf);
        $pdf .= "{$id} 0 obj\n{$cuerpo}\nendobj\n";
    };

    $obj(1, '<< /Type /Catalog /Pages 2 0 R >>');
    $kids = [];
    for ($i = 0; $i < $n; $i++) {
        $kids[] = (5 + 3 * $i) . ' 0 R';
    }
    $obj(2, '<< /Type /Pages /Kids [' . implode(' ', $kids) . "] /Count {$n} >>");

    foreach ($paginas as $i => $p) {
        $imId = 3 + 3 * $i;
        $ctId = 4 + 3 * $i;
        $pgId = 5 + 3 * $i;
        $pw = '595.28';
        $ph = number_format(595.28 * $p['h'] / $p['w'], 2, '.', '');

        $obj($imId, "<< /Type /XObject /Subtype /Image /Width {$p['w']} /Height {$p['h']} "
            . "/ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length " . strlen($p['jpg']) . " >>\n"
            . "stream\n" . $p['jpg'] . "\nendstream");

        $contenido = "q {$pw} 0 0 {$ph} 0 0 cm /Im0 Do Q";
        $obj($ctId, '<< /Length ' . strlen($contenido) . " >>\nstream\n{$contenido}\nendstream");

        $obj($pgId, "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 {$pw} {$ph}] "
            . "/Resources << /XObject << /Im0 {$imId} 0 R >> >> /Contents {$ctId} 0 R >>");
    }

    $total = 2 + 3 * $n;
    $xref  = strlen($pdf);
    $pdf  .= "xref\n0 " . ($total + 1) . "\n0000000000 65535 f \n";
    for ($id = 1; $id <= $total; $id++) {
        $pdf .= sprintf("%010d 00000 n \n", $off[$id]);
    }
    $pdf .= "trailer\n<< /Size " . ($total + 1) . " /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF";

    if (file_put_contents($destino, $pdf) === false) {
        throw new \RuntimeException('No se pudo guardar el PDF del flyer.');
    }

    return ['paginas' => $n, 'portada' => $portada, 'jpgs' => array_column($paginas, 'jpg')];
}

function flyers_contar_paginas_pdf(string $ruta): int
{
    $data = @file_get_contents($ruta);
    if ($data === false) {
        return 0;
    }
    return (int)preg_match_all('/\/Type\s*\/Page(?!s)/', $data);
}

function flyers_borrar_imagenes(?string $lista): void
{
    foreach (array_filter(explode('|', (string)$lista)) as $rel) {
        flyers_borrar_archivo($rel);
    }
}

function flyers_borrar_archivo(?string $rel): void
{
    if (!empty($rel)) {
        $ruta = __DIR__ . '/../' . $rel;
        if (is_file($ruta)) {
            @unlink($ruta);
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');

    $token_post = $_POST['csrf_token'] ?? '';
    $token_session = $_SESSION['csrf_token'] ?? '';
    if (empty($token_post) || $token_post !== $token_session) {
        echo json_encode(['success' => false, 'message' => 'Error de seguridad (CSRF). Recarga la página e intenta de nuevo.']);
        exit;
    }

    $action = $_POST['action'];

    if ($action === 'obtener_flyers') {
        $res = $crud->select("*")->from("flyers")->order("orden ASC, id_flyer DESC")->execute();
        echo json_encode(['success' => true, 'flyers' => $crud->listar($res)]);
        exit;
    }

    if ($action === 'guardar_flyer') {
        $id_flyer     = (int)($_POST['id_flyer'] ?? 0);
        $titulo       = $crud->safe(trim((string)($_POST['titulo'] ?? '')));
        $periodo      = $crud->safe(trim((string)($_POST['periodo'] ?? '')));
        $descripcion  = $crud->safe(trim((string)($_POST['descripcion'] ?? '')));
        $fecha_inicio = $crud->safe(trim((string)($_POST['fecha_inicio'] ?? '')));
        $fecha_fin    = $crud->safe(trim((string)($_POST['fecha_fin'] ?? '')));
        $estado       = (int)($_POST['estado'] ?? 1) === 1 ? 1 : 0;
        $formato_pedido = ($_POST['formato'] ?? 'imagenes') === 'pdf' ? 'pdf' : 'imagenes';

        if ($titulo === '') {
            echo json_encode(['success' => false, 'message' => 'El título es obligatorio.']);
            exit;
        }

        $periodo_sql      = $periodo !== '' ? "'{$periodo}'" : "NULL";
        $descripcion_sql  = $descripcion !== '' ? "'{$descripcion}'" : "NULL";
        $fecha_inicio_sql = $fecha_inicio !== '' ? "'{$fecha_inicio}'" : "NULL";
        $fecha_fin_sql    = $fecha_fin !== '' ? "'{$fecha_fin}'" : "NULL";

        $actual = null;
        if ($id_flyer > 0) {
            $res_act = $crud->select("*")->from("flyers")->where("id_flyer = '{$id_flyer}'")->execute();
            $fila = $crud->listar($res_act);
            $actual = $fila[0] ?? null;
            if (!$actual) {
                echo json_encode(['success' => false, 'message' => 'El flyer ya no existe.']);
                exit;
            }
        }

        $imagenes = [];
        if (isset($_FILES['imagenes']) && is_array($_FILES['imagenes']['tmp_name'])) {
            foreach ($_FILES['imagenes']['tmp_name'] as $i => $tmp) {
                if (($_FILES['imagenes']['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK && is_uploaded_file($tmp)) {
                    $imagenes[] = ['tmp' => $tmp, 'nombre' => $_FILES['imagenes']['name'][$i]];
                }
            }
        }
        $pdf_subido = isset($_FILES['pdf']) && ($_FILES['pdf']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK
            && is_uploaded_file($_FILES['pdf']['tmp_name']);

        if (!$imagenes && !$pdf_subido && !$actual) {
            echo json_encode(['success' => false, 'message' => 'Sube las imágenes del flyer o un PDF.']);
            exit;
        }

        $dir = __DIR__ . '/../assets/upload/flyers/';
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $pdf_url = null;
        $portada_url = null;
        $paginas = null;
        $imagenes_json = null;
        $sufijo = time() . '_' . rand(1000, 9999);

        try {
            if ($imagenes) {
                usort($imagenes, fn($a, $b) => strnatcasecmp($a['nombre'], $b['nombre']));
                $nombre_pdf = "flyer_{$sufijo}.pdf";
                $r = flyers_a_pdf(array_column($imagenes, 'tmp'), $dir . $nombre_pdf);
                $pdf_url = 'assets/upload/flyers/' . $nombre_pdf;
                $paginas = $r['paginas'];
                if ($r['portada'] !== '') {
                    $nombre_portada = "portada_{$sufijo}.jpg";
                    file_put_contents($dir . $nombre_portada, $r['portada']);
                    $portada_url = 'assets/upload/flyers/' . $nombre_portada;
                }
                $rutas_img = [];
                foreach ($r['jpgs'] as $k => $jpg) {
                    $nombre_img = sprintf('pagina_%s_%02d.jpg', $sufijo, $k + 1);
                    file_put_contents($dir . $nombre_img, $jpg);
                    $rutas_img[] = 'assets/upload/flyers/' . $nombre_img;
                }
                $imagenes_json = implode('|', $rutas_img);
            } elseif ($pdf_subido) {
                $tmp = $_FILES['pdf']['tmp_name'];
                $ext = strtolower(pathinfo($_FILES['pdf']['name'], PATHINFO_EXTENSION));
                $cabecera = (string)@file_get_contents($tmp, false, null, 0, 5);
                if ($ext !== 'pdf' || $cabecera !== '%PDF-') {
                    throw new \RuntimeException('El archivo debe ser un PDF válido.');
                }
                if (filesize($tmp) > 16 * 1024 * 1024) {
                    throw new \RuntimeException('El PDF debe pesar máximo 16 MB.');
                }
                $nombre_pdf = "flyer_{$sufijo}.pdf";
                if (!move_uploaded_file($tmp, $dir . $nombre_pdf)) {
                    throw new \RuntimeException('No se pudo guardar el PDF.');
                }
                $pdf_url = 'assets/upload/flyers/' . $nombre_pdf;
                $paginas = flyers_contar_paginas_pdf($dir . $nombre_pdf);
            }
        } catch (\RuntimeException $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
            exit;
        }

        if ($actual && $pdf_url !== null) {
            flyers_borrar_archivo($actual['pdf_url'] ?? null);
            flyers_borrar_archivo($actual['portada_url'] ?? null);
            flyers_borrar_imagenes($actual['imagenes'] ?? null);
        }

        $tiene_imagenes = $imagenes_json !== null
            || ($pdf_url === null && $actual && !empty($actual['imagenes']));
        $formato = ($formato_pedido === 'imagenes' && $tiene_imagenes) ? 'imagenes' : 'pdf';

        if ($actual) {
            $sets = [
                "titulo = '{$titulo}'",
                "periodo = {$periodo_sql}",
                "descripcion = {$descripcion_sql}",
                "fecha_inicio = {$fecha_inicio_sql}",
                "fecha_fin = {$fecha_fin_sql}",
                "estado = '{$estado}'",
                "formato = '{$formato}'",
            ];
            if ($pdf_url !== null) {
                $sets[] = "pdf_url = '{$pdf_url}'";
                $sets[] = "imagenes = " . ($imagenes_json !== null ? "'{$imagenes_json}'" : "NULL");
                $sets[] = "portada_url = " . ($portada_url !== null ? "'{$portada_url}'" : "NULL");
                $sets[] = "paginas = '" . (int)$paginas . "'";
            }
            (new Crud())->update("flyers")->set(...$sets)->where("id_flyer = '{$id_flyer}'")->execute();
        } else {
            $res_orden = $crud->select("COALESCE(MIN(orden), 1) AS min_orden")->from("flyers")->execute();
            $fila_orden = $crud->listar($res_orden);
            $orden = ((int)($fila_orden[0]['min_orden'] ?? 1)) - 1;

            $portada_sql = $portada_url !== null ? "'{$portada_url}'" : "NULL";
            (new Crud())->insert("flyers")
                ->columns("titulo", "periodo", "descripcion", "portada_url", "pdf_url", "formato", "imagenes", "paginas", "fecha_inicio", "fecha_fin", "estado", "orden")
                ->values("'{$titulo}'", $periodo_sql, $descripcion_sql, $portada_sql, "'{$pdf_url}'", "'{$formato}'", $imagenes_json !== null ? "'{$imagenes_json}'" : "NULL", "'" . (int)$paginas . "'", $fecha_inicio_sql, $fecha_fin_sql, "'{$estado}'", "'{$orden}'")
                ->execute();
        }

        echo json_encode(['success' => true, 'message' => 'Flyer guardado correctamente.']);
        exit;
    }

    if ($action === 'eliminar_flyer') {
        $id_f = (int)($_POST['id_flyer'] ?? 0);
        $res = $crud->select("pdf_url", "portada_url", "imagenes")->from("flyers")->where("id_flyer = '{$id_f}'")->execute();
        $data = $crud->listar($res);
        if (!empty($data)) {
            flyers_borrar_archivo($data[0]['pdf_url'] ?? null);
            flyers_borrar_archivo($data[0]['portada_url'] ?? null);
            flyers_borrar_imagenes($data[0]['imagenes'] ?? null);
        }
        (new Crud())->delete()->from("flyers")->where("id_flyer = '{$id_f}'")->execute();
        echo json_encode(['success' => true, 'message' => 'Flyer eliminado.']);
        exit;
    }

    if ($action === 'reordenar') {
        $ids = $_POST['ids'] ?? [];
        foreach ($ids as $pos => $id) {
            $id = (int)$id;
            $pos = (int)$pos;
            (new Crud())->update("flyers")->set("orden = '{$pos}'")->where("id_flyer = '{$id}'")->execute();
        }
        echo json_encode(['success' => true, 'message' => 'Orden actualizado.']);
        exit;
    }
}

$csrf_token = Helper::get_csrf_token();
?>
<!DOCTYPE html>
<html lang="es" data-paleta="colonial">
<head>
    <?php
    $page_title = 'Flyers - Todo Viajes';
    $head_base = '../';
    $head_tailwind = false;
    $head_fontawesome = false;
    include __DIR__ . '/../elements/head.php';
    ?>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style_dashboard_paquete.css">
    <link rel="stylesheet" href="../assets/css/loading.css">
    <style>
        #flyersGrid.imc-grid { grid-template-columns: repeat(auto-fill, minmax(230px, 1fr)); }
        #flyersGrid .imc-card { cursor: grab; }
        #flyersGrid .imc-card.dragging { opacity: .45; }
        #flyersGrid .imc-poster { cursor: inherit; aspect-ratio: 4 / 5; }
        #flyersGrid .imc-title { min-height: 0; font-size: 16px; margin-bottom: 10px; }
        .imc-admin-actions .imc-btn { height: 36px; }
        .imc-state { grid-column: 1 / -1; text-align: center; padding: 48px 16px; color: var(--text-muted); }
        .drag-hint { font-size: .78rem; color: var(--text-muted, #888); margin-bottom: 14px; }
        .select-field { width: 100%; padding: 12px; border: 1px solid var(--border-color); border-radius: 8px; font-family: inherit; font-size: .95rem; }

        #flyerModal .modal-content { max-width: 1060px; width: calc(100% - 32px); }
        .imc-modal-grid { display: grid; grid-template-columns: minmax(0, 1fr); gap: 28px; }
        @media (min-width: 900px) { .imc-modal-grid { grid-template-columns: minmax(0, 1fr) 290px; } }
        .imc-preview-col { display: none; }
        @media (min-width: 900px) { .imc-preview-col { display: block; position: sticky; top: 0; align-self: start; } }
        .imc-prev-label { font: 700 12px 'Montserrat', sans-serif; color: var(--imc-text); margin: 0 0 10px; }
        .imc-prev-note { font-size: 12px; color: var(--text-muted); margin-top: 10px; line-height: 1.5; }
        .imc-form-h { font: 700 14px 'Montserrat', sans-serif; color: var(--imc-text); margin: 26px 0 14px; padding-bottom: 8px; border-bottom: 1px solid var(--imc-line); display: flex; align-items: center; gap: 8px; }
        .imc-form-h::before { content: ''; width: 4px; height: 16px; border-radius: 2px; background: var(--imc-accent); }
        .imc-form-h.first { margin-top: 0; }

        .imc-drop { display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 6px; text-align: center; padding: 26px 16px; border: 2px dashed var(--imc-brand); border-radius: 12px; background: var(--imc-soft); color: var(--imc-text); cursor: pointer; transition: background .15s, border-color .15s; position: relative; }
        .imc-drop:hover, .imc-drop.is-over { background: var(--imc-brand-soft); border-color: var(--imc-brand); }
        .imc-drop .material-symbols-outlined { font-size: 34px; color: var(--imc-accent); }
        .imc-drop strong { font-size: 14px; } .imc-drop small { color: var(--imc-body); font-size: 12px; line-height: 1.5; }
        .imc-drop input[type=file] { position: absolute; width: 1px; height: 1px; opacity: 0; pointer-events: none; }
        .imc-drop:focus-within { outline: 3px solid rgba(147, 0, 13, .3); outline-offset: 2px; }
        .imc-thumbs { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 12px; }
        .imc-thumb-new { position: relative; width: 84px; height: 109px; border-radius: 8px; overflow: hidden; border: 1px solid var(--imc-line); background: var(--imc-soft); }
        .imc-thumb-new img { width: 100%; height: 100%; object-fit: cover; object-position: top; }
        .imc-thumb-n { position: absolute; left: 4px; bottom: 4px; background: var(--imc-accent-btn); color: #fff; font: 700 10px 'Montserrat', sans-serif; padding: 2px 6px; border-radius: 4px; }
        .imc-thumb-x { position: absolute; top: 4px; right: 4px; width: 22px; height: 22px; border: 0; border-radius: 50%; background: rgba(0,0,0,.6); color: #fff; cursor: pointer; font-size: 14px; line-height: 1; display: flex; align-items: center; justify-content: center; }
        .imc-file-row { display: flex; align-items: center; gap: 10px; margin-bottom: 12px; padding: 10px 12px; background: #f6f3f2; border-radius: 8px; }
        .imc-or { display: flex; align-items: center; gap: 12px; margin: 18px 0 12px; font-size: 12px; font-weight: 600; color: var(--text-muted); }
        .imc-or::before, .imc-or::after { content: ''; flex: 1; height: 1px; background: var(--imc-line); }
    </style>
</head>
<body>

<div id="loadingOverlay" class="loading-overlay">
    <div class="loading-box">
        <div class="loading-spinner"></div>
        <p id="loadingMessage">Guardando flyer, por favor espere...</p>
    </div>
</div>

    <?php $menu_activo = 'flyers'; include __DIR__ . '/_sidebar.php'; ?>

    <div class="wrapper">
        <header>
            <div class="profile-container" id="profileDropdownTrigger">
                <div class="user-trigger">
                    <div class="avatar-initials"><?php $n = $_SESSION['nombre'] ?? 'A'; echo strtoupper(substr($n, 0, 2)); ?></div>
                    <div class="user-meta">
                        <p class="user-name"><?php echo htmlspecialchars($_SESSION['nombre'] ?? 'Administrador', ENT_QUOTES, 'UTF-8'); ?></p>
                        <p class="user-role"><?php echo htmlspecialchars($_SESSION['correo'] ?? '', ENT_QUOTES, 'UTF-8'); ?></p>
                    </div>
                </div>
                <div class="dropdown-menu" id="profileDropdownMenu">
                    <a href="perfil" class="dropdown-item">Mi Perfil</a>
                    <a href="logout" class="dropdown-item logout">Cerrar Sesión</a>
                </div>
            </div>
        </header>

        <main>
            <div class="header-action">
                <div>
                    <h1 class="section-title">Flyers</h1>
                    <p class="section-desc">Flyers del mes o de la temporada. Se publican en la página de Flyers y en el botón flotante del sitio. Arrastra para cambiar el orden.</p>
                </div>
                <button class="btn-add" onclick="openFlyerModal()">+ Agregar Flyer</button>
            </div>

            <div class="card" style="padding: 22px;">
                <p class="drag-hint">Arrastra las tarjetas para cambiar el orden. El primero es el que se abre por defecto en el sitio.</p>
                <div class="imc-grid" id="flyersGrid">
                    <div class="imc-state">Cargando flyers...</div>
                </div>
            </div>
        </main>
    </div>

    <div class="modal" id="flyerModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title" id="flyerModalTitle">Agregar Flyer</h3>
                <button class="modal-close" onclick="closeFlyerModal()">&times;</button>
            </div>
            <div class="modal-body">
                <div class="imc-modal-grid">
                    <div>
                        <form id="formFlyer" onsubmit="event.preventDefault(); submitFlyer();" enctype="multipart/form-data">
                            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                            <input type="hidden" id="flyer_id" name="id_flyer" value="0">

                            <h4 class="imc-form-h first">Datos del flyer</h4>
                            <div class="form-group">
                                <label for="flyer_titulo">Título *</label>
                                <input type="text" id="flyer_titulo" name="titulo" maxlength="160" required>
                            </div>
                            <div class="form-group">
                                <label for="flyer_periodo">Mes o temporada</label>
                                <input type="text" id="flyer_periodo" name="periodo" maxlength="120" placeholder="Ej. Diciembre 2026, Temporada de verano">
                            </div>
                            <div class="form-group">
                                <label for="flyer_descripcion">Descripción corta (opcional)</label>
                                <input type="text" id="flyer_descripcion" name="descripcion" maxlength="255">
                            </div>

                            <h4 class="imc-form-h">Visibilidad</h4>
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="flyer_fecha_inicio">Visible desde (opcional)</label>
                                    <input type="date" id="flyer_fecha_inicio" name="fecha_inicio">
                                </div>
                                <div class="form-group">
                                    <label for="flyer_fecha_fin">Visible hasta (opcional)</label>
                                    <input type="date" id="flyer_fecha_fin" name="fecha_fin">
                                </div>
                            </div>
                            <div class="form-group">
                                <label for="flyer_estado">Estado</label>
                                <select id="flyer_estado" name="estado" class="select-field">
                                    <option value="1">Visible</option>
                                    <option value="0">Oculto</option>
                                </select>
                            </div>

                            <h4 class="imc-form-h">Archivos</h4>
                            <div id="flyerActualBox" class="imc-file-row" style="display:none;">
                                <span class="material-symbols-outlined" style="color:#bb0114;">picture_as_pdf</span>
                                <a id="flyerActualLink" href="#" target="_blank" rel="noopener" style="font-size:0.85rem; color:#bb0114; font-weight:600; text-decoration:underline; word-break:break-all;"></a>
                            </div>

                            <label class="imc-drop" id="flyerDrop" for="flyer_imagenes">
                                <span class="material-symbols-outlined">add_photo_alternate</span>
                                <strong>Arrastra las imágenes aquí o haz clic para elegirlas</strong>
                                <small>PNG, JPG o WEBP. Se unen en un solo PDF, una por página, en orden por nombre de archivo (flyer1, flyer2...). Máx. 20 imágenes de 10 MB. Si subes nuevas, reemplazan las anteriores.</small>
                                <input type="file" id="flyer_imagenes" name="imagenes[]" multiple accept="image/png,image/jpeg,image/webp">
                            </label>
                            <div class="imc-thumbs" id="flyerThumbs"></div>

                            <div class="form-group" style="margin-top:16px;">
                                <label for="flyer_formato">Cómo se muestra en el sitio</label>
                                <select id="flyer_formato" name="formato" class="select-field">
                                    <option value="imagenes">Como imágenes (se ven directo en la página)</option>
                                    <option value="pdf">Convertir a PDF automáticamente</option>
                                </select>
                                <small style="color: var(--text-muted); font-size: 0.8rem;">Aplica cuando subes imágenes. En ambos casos el visitante puede abrir o descargar el PDF. Un PDF subido siempre se muestra como PDF.</small>
                            </div>

                            <div class="imc-or">o</div>
                            <div class="form-group">
                                <label for="flyer_pdf">PDF ya armado</label>
                                <input type="file" id="flyer_pdf" name="pdf" accept="application/pdf" style="padding: 8px 0;">
                                <small style="color: var(--text-muted); font-size: 0.8rem;">Opcional. Se usa solo si no eliges imágenes. Máx. 16 MB. Sin imágenes no se genera portada para la tarjeta.</small>
                            </div>
                        </form>
                    </div>

                    <aside class="imc-preview-col" aria-label="Vista previa">
                        <p class="imc-prev-label">Así se verá en el sitio</p>
                        <article class="imc-card" style="pointer-events:none">
                            <div class="imc-poster" id="prevPortada" style="aspect-ratio: 4 / 5;"></div>
                            <div class="imc-body">
                                <div class="imc-top">
                                    <span class="imc-badge" id="prevPeriodo">Mes o temporada</span>
                                    <span class="imc-badge is-muted" id="prevPaginas">0 págs.</span>
                                </div>
                                <h3 class="imc-title" id="prevTitulo" style="min-height:0;font-size:16px;">Título del flyer</h3>
                                <div class="imc-actions">
                                    <span class="imc-btn is-ghost"><span class="material-symbols-outlined">open_in_full</span> Ver</span>
                                    <span class="imc-btn is-navy"><span class="material-symbols-outlined">download</span> PDF</span>
                                    <span class="imc-btn is-red"><span class="material-symbols-outlined">share</span> Compartir</span>
                                </div>
                            </div>
                        </article>
                        <p class="imc-prev-note">La primera imagen es la portada de la tarjeta. El visitante puede ver el PDF dentro de la página, abrirlo en otra pestaña o descargarlo.</p>
                    </aside>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn-secondary" onclick="closeFlyerModal()">Cancelar</button>
                <button class="btn-submit" type="submit" form="formFlyer" style="margin:0;">Guardar</button>
            </div>
        </div>
    </div>

    <script>
        const profileTrigger = document.getElementById('profileDropdownTrigger');
        const dropdownMenu = document.getElementById('profileDropdownMenu');
        profileTrigger.addEventListener('click', e => { e.stopPropagation(); dropdownMenu.classList.toggle('show'); });
        document.addEventListener('click', () => dropdownMenu.classList.remove('show'));

        const CSRF = '<?php echo $csrf_token; ?>';
        let flyersCache = [];
        let seleccion = [];
        let portadaActual = '';
        let paginasActual = 0;

        function esc(t) {
            return String(t ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
        }

        function post(action, extra = {}) {
            const fd = new FormData();
            fd.append('action', action);
            fd.append('csrf_token', CSRF);
            for (const k in extra) {
                if (Array.isArray(extra[k])) extra[k].forEach(v => fd.append(k + '[]', v));
                else fd.append(k, extra[k]);
            }
            return fetch('flyers', { method: 'POST', body: fd }).then(r => r.json());
        }

        function loadFlyers() {
            post('obtener_flyers').then(d => { if (d.success) { flyersCache = d.flyers; render(d.flyers); } });
        }

        function render(flyers) {
            const grid = document.getElementById('flyersGrid');
            if (!flyers.length) {
                grid.innerHTML = '<div class="imc-state">Aún no hay flyers. Agrega el primero con el botón de arriba.</div>';
                return;
            }
            grid.innerHTML = flyers.map(f => {
                const vigencia = (f.fecha_inicio || f.fecha_fin)
                    ? `<div><b>Vigencia:</b> ${esc(f.fecha_inicio || '—')} a ${esc(f.fecha_fin || '—')}</div>` : '';
                return `
                <article class="imc-card" draggable="true" data-id="${f.id_flyer}">
                    <div class="imc-poster" style="cursor:inherit; aspect-ratio: 4 / 5;">
                        ${f.portada_url
                            ? `<img src="../${esc(f.portada_url)}" alt="">`
                            : '<div class="imc-poster-empty"><span class="material-symbols-outlined">picture_as_pdf</span>PDF sin portada</div>'}
                    </div>
                    <div class="imc-body">
                        <div class="imc-top">
                            <span class="imc-badge${f.periodo ? '' : ' is-muted'}">${esc(f.periodo || 'Sin periodo')}</span>
                            ${f.estado == 1 ? '<span class="imc-chip on">Visible</span>' : '<span class="imc-chip off">Oculto</span>'}
                        </div>
                        <h3 class="imc-title" style="min-height:0;font-size:16px;margin-bottom:10px;">${esc(f.titulo)}</h3>
                        <div class="imc-admin-meta" style="margin-top:0;margin-bottom:14px;">
                            ${f.paginas > 0 ? `<div><b>Páginas:</b> ${f.paginas}</div>` : ''}
                            <div><b>Se muestra como:</b> ${f.formato === 'imagenes' ? 'Imágenes' : 'PDF'}</div>
                            ${vigencia}
                            <div><a href="../${esc(f.pdf_url)}" target="_blank" rel="noopener" style="color:var(--imc-brand-ink);font-weight:600;">Abrir PDF</a></div>
                        </div>
                        <div class="imc-actions imc-admin-actions">
                            <button class="imc-btn is-navy" onclick="editFlyer(${f.id_flyer})">Editar</button>
                            <button class="imc-btn is-red" onclick="deleteFlyer(${f.id_flyer})">Eliminar</button>
                        </div>
                    </div>
                </article>`;
            }).join('');
            enableDrag();
        }

        function enableDrag() {
            const grid = document.getElementById('flyersGrid');
            let dragged = null;

            grid.querySelectorAll('.imc-card').forEach(item => {
                item.addEventListener('dragstart', () => { dragged = item; item.classList.add('dragging'); });
                item.addEventListener('dragend', () => {
                    item.classList.remove('dragging');
                    const ids = [...grid.querySelectorAll('.imc-card')].map(el => el.dataset.id);
                    post('reordenar', { ids }).then(() => loadFlyers());
                });
                item.addEventListener('dragover', e => {
                    e.preventDefault();
                    if (!dragged || dragged === item) return;
                    const rect = item.getBoundingClientRect();
                    const after = (e.clientX - rect.left) > rect.width / 2;
                    grid.insertBefore(dragged, after ? item.nextSibling : item);
                });
            });
        }

        const flyerModal = document.getElementById('flyerModal');
        const inputImgs = document.getElementById('flyer_imagenes');
        const drop = document.getElementById('flyerDrop');

        function ordenNatural(a, b) {
            return a.name.localeCompare(b.name, undefined, { numeric: true, sensitivity: 'base' });
        }

        function sincronizarInput() {
            const dt = new DataTransfer();
            seleccion.forEach(f => dt.items.add(f));
            inputImgs.files = dt.files;
        }

        function agregarArchivos(lista) {
            Array.from(lista).forEach(f => {
                if (/^image\/(png|jpeg|webp)$/.test(f.type) && !seleccion.some(s => s.name === f.name && s.size === f.size)) {
                    seleccion.push(f);
                }
            });
            seleccion.sort(ordenNatural);
            seleccion = seleccion.slice(0, 20);
            sincronizarInput();
            pintarSeleccion();
        }

        function quitarArchivo(i) {
            seleccion.splice(i, 1);
            sincronizarInput();
            pintarSeleccion();
        }

        function pintarSeleccion() {
            const cont = document.getElementById('flyerThumbs');
            cont.innerHTML = '';
            seleccion.forEach((f, i) => {
                const div = document.createElement('div');
                div.className = 'imc-thumb-new';
                const img = document.createElement('img');
                img.src = URL.createObjectURL(f);
                img.alt = f.name;
                const n = document.createElement('span');
                n.className = 'imc-thumb-n';
                n.textContent = 'Pág. ' + (i + 1);
                const x = document.createElement('button');
                x.type = 'button';
                x.className = 'imc-thumb-x';
                x.setAttribute('aria-label', 'Quitar');
                x.innerHTML = '&times;';
                x.addEventListener('click', () => quitarArchivo(i));
                div.append(img, n, x);
                cont.appendChild(div);
            });
            actualizarPreview();
        }

        function actualizarPreview() {
            const titulo = document.getElementById('flyer_titulo').value.trim();
            const periodo = document.getElementById('flyer_periodo').value.trim();
            document.getElementById('prevTitulo').textContent = titulo || 'Título del flyer';
            document.getElementById('prevPeriodo').textContent = periodo || 'Mes o temporada';

            const paginas = seleccion.length || paginasActual;
            document.getElementById('prevPaginas').textContent = paginas + (paginas === 1 ? ' pág.' : ' págs.');

            const poster = document.getElementById('prevPortada');
            if (seleccion.length) {
                poster.innerHTML = '<img src="' + URL.createObjectURL(seleccion[0]) + '" alt="">';
            } else if (portadaActual) {
                poster.innerHTML = '<img src="../' + esc(portadaActual) + '" alt="">';
            } else {
                poster.innerHTML = '<div class="imc-poster-empty"><span class="material-symbols-outlined">image</span>Sin portada</div>';
            }
        }

        inputImgs.addEventListener('change', () => { agregarArchivos(inputImgs.files); });
        ['dragenter', 'dragover'].forEach(ev => drop.addEventListener(ev, e => { e.preventDefault(); drop.classList.add('is-over'); }));
        ['dragleave', 'drop'].forEach(ev => drop.addEventListener(ev, e => { e.preventDefault(); drop.classList.remove('is-over'); }));
        drop.addEventListener('drop', e => { agregarArchivos(e.dataTransfer.files); });
        ['flyer_titulo', 'flyer_periodo'].forEach(id => document.getElementById(id).addEventListener('input', actualizarPreview));

        function resetEstado() {
            seleccion = [];
            portadaActual = '';
            paginasActual = 0;
            document.getElementById('flyerThumbs').innerHTML = '';
            document.getElementById('flyerActualBox').style.display = 'none';
        }

        function openFlyerModal() {
            document.getElementById('formFlyer').reset();
            resetEstado();
            document.getElementById('flyer_id').value = '0';
            document.getElementById('flyerModalTitle').innerText = 'Agregar Flyer';
            actualizarPreview();
            flyerModal.classList.add('show');
        }
        function closeFlyerModal() { flyerModal.classList.remove('show'); }

        function editFlyer(id) {
            const f = flyersCache.find(x => x.id_flyer == id);
            if (!f) return;
            document.getElementById('formFlyer').reset();
            resetEstado();
            document.getElementById('flyer_id').value = f.id_flyer;
            document.getElementById('flyer_titulo').value = f.titulo || '';
            document.getElementById('flyer_periodo').value = f.periodo || '';
            document.getElementById('flyer_descripcion').value = f.descripcion || '';
            document.getElementById('flyer_fecha_inicio').value = f.fecha_inicio || '';
            document.getElementById('flyer_fecha_fin').value = f.fecha_fin || '';
            document.getElementById('flyer_estado').value = f.estado;
            document.getElementById('flyer_formato').value = f.formato === 'imagenes' ? 'imagenes' : 'pdf';
            document.getElementById('flyerModalTitle').innerText = 'Editar Flyer';

            portadaActual = f.portada_url || '';
            paginasActual = parseInt(f.paginas, 10) || 0;
            const link = document.getElementById('flyerActualLink');
            link.href = '../' + f.pdf_url;
            link.textContent = 'PDF actual' + (paginasActual ? ' (' + paginasActual + ' páginas)' : '');
            document.getElementById('flyerActualBox').style.display = 'flex';

            actualizarPreview();
            flyerModal.classList.add('show');
        }

        function submitFlyer() {
            const fd = new FormData(document.getElementById('formFlyer'));
            fd.append('action', 'guardar_flyer');
            fd.append('csrf_token', CSRF);
            const overlay = document.getElementById('loadingOverlay');
            overlay.classList.add('show');
            fetch('flyers', { method: 'POST', body: fd })
                .then(r => r.json())
                .then(d => {
                    overlay.classList.remove('show');
                    alert(d.message);
                    if (d.success) { closeFlyerModal(); loadFlyers(); }
                })
                .catch(() => { overlay.classList.remove('show'); alert('No se pudo guardar el flyer. Revisa el tamaño de los archivos e intenta de nuevo.'); });
        }

        function deleteFlyer(id) {
            if (!confirm('¿Eliminar este flyer?')) return;
            post('eliminar_flyer', { id_flyer: id }).then(d => { alert(d.message); loadFlyers(); });
        }

        document.addEventListener('DOMContentLoaded', () => { loadFlyers(); });
    </script>
</body>
</html>
