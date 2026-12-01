<?php

require_once __DIR__ . '/../core/configuracion.inc.php';


Helper::validar_admin();

$crud = new Crud();
$id_usuario = $_SESSION['id_usuario'];


$tiene_ficha = false;
try {
    $crud_col = new Crud();
    $res_col = $crud_col->raw("SHOW COLUMNS FROM paquetes LIKE 'ficha_pdf'")->execute();
    $tiene_ficha = (bool)$crud_col->fetch($res_col);
} catch (\Throwable $e) {
    $tiene_ficha = false;
}

$tiene_periodo = false;
$tiene_moneda  = false;
try {
    $crud_col2 = new Crud();
    $tiene_periodo = (bool)$crud_col2->fetch($crud_col2->raw("SHOW COLUMNS FROM paquetes LIKE 'tipo_fechas'")->execute());
    $crud_col3 = new Crud();
    $tiene_moneda  = (bool)$crud_col3->fetch($crud_col3->raw("SHOW COLUMNS FROM paquetes LIKE 'moneda'")->execute());
} catch (\Throwable $e) {
    $tiene_periodo = false;
    $tiene_moneda  = false;
}


function flyers_a_pdf(array $archivos, string $destino): void
{
    if (!function_exists('imagecreatetruecolor') || !function_exists('imagejpeg')) {
        throw new \RuntimeException('El servidor no tiene la extensión GD de PHP activada.');
    }
    if (count($archivos) === 0) {
        throw new \RuntimeException('No se recibió ningún flyer.');
    }
    if (count($archivos) > 20) {
        throw new \RuntimeException('Puedes subir máximo 20 flyers por paquete.');
    }

    $paginas = [];
    foreach ($archivos as $ruta) {
        $info = @getimagesize($ruta);
        if (!$info) {
            throw new \RuntimeException('Uno de los flyers no es una imagen válida.');
        }
        if (filesize($ruta) > 10 * 1024 * 1024) {
            throw new \RuntimeException('Cada flyer debe pesar máximo 10 MB.');
        }

        switch ($info[2]) {
            case IMAGETYPE_PNG:  $img = @imagecreatefrompng($ruta);  break;
            case IMAGETYPE_JPEG: $img = @imagecreatefromjpeg($ruta); break;
            case IMAGETYPE_WEBP: $img = function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($ruta) : false; break;
            default:             $img = false;
        }
        if (!$img) {
            throw new \RuntimeException('Los flyers deben ser imágenes PNG, JPG o WEBP.');
        }

   
        $w = imagesx($img);
        $h = imagesy($img);
        $anchoFinal = min($w, 1600);
        $altoFinal  = (int)round($h * $anchoFinal / $w);

        $lienzo = imagecreatetruecolor($anchoFinal, $altoFinal);
        imagefill($lienzo, 0, 0, imagecolorallocate($lienzo, 255, 255, 255));
        imagecopyresampled($lienzo, $img, 0, 0, 0, 0, $anchoFinal, $altoFinal, $w, $h);
        imagedestroy($img);

        ob_start();
        imagejpeg($lienzo, null, 88);
        $jpg = (string)ob_get_clean();
        imagedestroy($lienzo);

        $paginas[] = ['jpg' => $jpg, 'w' => $anchoFinal, 'h' => $altoFinal];
    }

    // ---- Armado del PDF ----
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
        $pw = '595.28';                                            // ancho A4 en puntos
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
        throw new \RuntimeException('No se pudo guardar el PDF de los flyers.');
    }
}


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) 
{
    header('Content-Type: application/json');
    $action = $_POST['action'] ?? '';
   

    switch ($action){
        case 'listar_paquetes':
            $filtro = $_POST['filter_agencia'] ?? '';

            $sql = $crud
                ->select("
                    paquetes.*,
                    agencias.nombre_comercial AS nombre_agencia,
                    (
                        SELECT nombre FROM categorias_paquetes
                        WHERE categorias_paquetes.id_categoria = paquetes.id_categoria
                    ) AS categoria,
                    (
                        SELECT imagen_url
                        FROM paquetes_imagenes
                        WHERE paquetes_imagenes.id_paquete = paquetes.id_paquete
                        ORDER BY id_imagen ASC
                        LIMIT 1
                    ) AS imagen_preview
                ")
                ->from("paquetes")
                ->leftJoin(
                    "agencias",
                    "agencias.id_agencia",
                    "paquetes.id_agencia"
                );

            if($filtro != ''){

                if($filtro == 'none'){

                    $sql->where("paquetes.id_agencia IS NULL");

                } else{

                    $sql->where(
                        "paquetes.id_agencia='".$crud->safe($filtro)."'"
                    );

                }

            }

            $resultado = $sql
                ->order("paquetes.created_at DESC")
                ->execute();

            echo json_encode([
                "success" => true,
                "paquetes" => $crud->listar($resultado)
            ]);

            exit;
            
        break;  
        case 'obtener_paquete':
            $id_paquete = (int)($_POST['id_paquete'] ?? 0);

            if($id_paquete <= 0){

                echo json_encode([
                    "success" => false,
                    "message" => "Paquete no encontrado."
                ]);

                exit;

            }
            // BUSCAR EL PAQUETE
            $resultado = $crud
                ->select("*")
                ->from("paquetes")
                ->where("id_paquete='{$id_paquete}'")
                ->execute();

            $paquete = $crud->fetch($resultado);
            if(!$paquete){
                echo json_encode([
                    "success" => false,
                    "message" => "El paquete no existe."
                ]);

                exit;
            }
            // BUSCAR LAS IMÁGENES
            $resultadoImagenes = $crud
                ->select("*")
                ->from("paquetes_imagenes")
                ->where("id_paquete='{$id_paquete}'")
                ->execute();
            $imagenes = $crud->listar($resultadoImagenes);
            // RESPUESTA
            echo json_encode([
                "success" => true,
                "paquete" => $paquete,
                "imagenes" => $imagenes
            ]);

            exit;
        break;
        case 'guardar_paquete':

            $id_paquete = (int)($_POST['c_id_paquete'] ?? 0);

            $datos = [
                "id_agencia" => !empty($_POST['c_id_agencia'])
                    ? $_POST['c_id_agencia']
                    : null,
                "id_categoria" => !empty($_POST['c_id_categoria'])
                    ? $_POST['c_id_categoria']
                    : null,
                "destino" => $crud->safe($_POST['c_destino']),
                "titulo" => $crud->safe($_POST['c_titulo']),
                "descripcion_corta" => $crud->safe($_POST['c_descripcion_corta']),
                "descripcion_completa" => $crud->safe($_POST['c_descripcion_completa']),
                "politicas" => $crud->safe($_POST['c_politicas']),
                "precio" => $_POST['c_precio'],
                "precio_oferta" => !empty($_POST['c_precio_oferta'])
                    ? $_POST['c_precio_oferta']
                    : null,
                "duracion_dias" => $_POST['c_duracion_dias'] ?? 0,
                "duracion_noches" => $_POST['c_duracion_noches'] ?? 0,
                "destacado" => $_POST['c_destacado'],
                "orden_destacado" => (int)($_POST['c_orden_destacado'] ?? 0),
                "estatus" => $_POST['c_estado'],

                "fecha_fin_vigencia" => !empty($_POST['c_fecha_fin_vigencia'])
                    ? $_POST['c_fecha_fin_vigencia']
                    : null,
                "fecha_viaje" => !empty($_POST['c_fecha_viaje'])
                    ? $_POST['c_fecha_viaje']
                    : null,
                "tipo_fechas" => (($_POST['c_tipo_fechas'] ?? '') === 'temporada') ? 'temporada' : 'especificas',
                "periodo_texto" => $crud->safe(mb_substr(trim($_POST['c_periodo_texto'] ?? ''), 0, 150)),
                "moneda" => in_array($_POST['c_moneda'] ?? 'MXN', ['MXN', 'USD', 'EUR'], true)
                    ? $_POST['c_moneda']
                    : 'MXN'
            ];

            if ($datos['tipo_fechas'] === 'temporada') {

                $datos['fecha_viaje'] = null;
                $datos['fecha_fin_vigencia'] = null;
            } else {
                $datos['periodo_texto'] = '';
            }
            $datos['fecha_inicio_vigencia'] = $datos['fecha_viaje'];

            $archivosSubidos = [];

            $crud->begin();

            try {

                if ($datos['tipo_fechas'] === 'temporada' && $datos['periodo_texto'] === '') {
                    throw new \RuntimeException('Escribe los meses o la temporada de salida.');
                }
                if ($datos['fecha_viaje'] && $datos['fecha_fin_vigencia'] && $datos['fecha_fin_vigencia'] < $datos['fecha_viaje']) {
                    throw new \RuntimeException('La fecha de regreso no puede ser anterior a la de salida.');
                }

                if ($id_paquete > 0) {

                    // actualizar
                    $crud->update("paquetes")
                        ->set(
                            "id_agencia=" . ($datos['id_agencia'] ? "'{$datos['id_agencia']}'" : "NULL"),
                            "id_categoria=" . ($datos['id_categoria'] ? "'{$datos['id_categoria']}'" : "NULL"),
                            "destino='{$datos['destino']}'",
                            "titulo='{$datos['titulo']}'",
                            "descripcion_corta='{$datos['descripcion_corta']}'",
                            "descripcion_completa='{$datos['descripcion_completa']}'",
                            "politicas='{$datos['politicas']}'",
                            "precio='{$datos['precio']}'",
                            "precio_oferta=" . ($datos['precio_oferta'] ? "'{$datos['precio_oferta']}'" : "NULL"),
                            "destacado='{$datos['destacado']}'",
                            "orden_destacado='{$datos['orden_destacado']}'",
                            "estatus='{$datos['estatus']}'",
                            "duracion_dias='{$datos['duracion_dias']}'",
                            "duracion_noches='{$datos['duracion_noches']}'",
                            "fecha_inicio_vigencia=" . ($datos['fecha_inicio_vigencia'] ? "'{$datos['fecha_inicio_vigencia']}'" : "NULL"),
                            "fecha_fin_vigencia=" . ($datos['fecha_fin_vigencia'] ? "'{$datos['fecha_fin_vigencia']}'" : "NULL"),
                            "fecha_viaje=" . ($datos['fecha_viaje'] ? "'{$datos['fecha_viaje']}'" : "NULL")
                        )
                        ->where("id_paquete='{$id_paquete}'")
                        ->execute(true);

                } else {

                    $crud->insert("paquetes")
                        ->columns(
                            "id_agencia", "id_categoria", "destino", "titulo",
                            "descripcion_corta", "descripcion_completa", "politicas",
                            "precio", "precio_oferta", "destacado", "orden_destacado", "estatus",
                            "fecha_inicio_vigencia", "fecha_fin_vigencia",
                            "fecha_viaje", "duracion_dias", "duracion_noches"
                        )
                        ->values(
                            $datos['id_agencia'] ? "'{$datos['id_agencia']}'" : "NULL",
                            $datos['id_categoria'] ? "'{$datos['id_categoria']}'" : "NULL",
                            "'{$datos['destino']}'",
                            "'{$datos['titulo']}'",
                            "'{$datos['descripcion_corta']}'",
                            "'{$datos['descripcion_completa']}'",
                            "'{$datos['politicas']}'",
                            "'{$datos['precio']}'",
                            $datos['precio_oferta'] ? "'{$datos['precio_oferta']}'" : "NULL",
                            "'{$datos['destacado']}'",
                            "'{$datos['orden_destacado']}'",
                            "'{$datos['estatus']}'",
                            $datos['fecha_inicio_vigencia'] ? "'{$datos['fecha_inicio_vigencia']}'" : "NULL",
                            $datos['fecha_fin_vigencia'] ? "'{$datos['fecha_fin_vigencia']}'" : "NULL",
                            $datos['fecha_viaje'] ? "'{$datos['fecha_viaje']}'" : "NULL",
                            $datos['duracion_dias'] ? "'{$datos['duracion_dias']}'" : "NULL",
                            $datos['duracion_noches'] ? "'{$datos['duracion_noches']}'" : "NULL"
                        )
                        ->execute(true);

                    $id_paquete = Crud::lastId("id_paquete", "paquetes");
                }

                $extras = [];
                if ($tiene_periodo) {
                    $extras[] = "tipo_fechas='{$datos['tipo_fechas']}'";
                    $extras[] = "periodo_texto=" . ($datos['periodo_texto'] !== '' ? "'{$datos['periodo_texto']}'" : "NULL");
                }
                if ($tiene_moneda) {
                    $extras[] = "moneda='{$datos['moneda']}'";
                }
                if ($extras) {
                    $crud->update("paquetes")
                        ->set(...$extras)
                        ->where("id_paquete='{$id_paquete}'")
                        ->execute(true);
                }

                if (isset($_FILES['imagenes']) && !empty($_FILES['imagenes']['name'][0])) {

                    $carpeta = "../assets/upload/paquetes/";
                    if (!is_dir($carpeta)) {
                        mkdir($carpeta, 0777, true);
                    }

                    foreach ($_FILES['imagenes']['tmp_name'] as $i => $tmpName) {

                        if ($_FILES['imagenes']['error'][$i] !== 0) continue;

                        $extension = strtolower(pathinfo($_FILES['imagenes']['name'][$i], PATHINFO_EXTENSION));
                        if (!in_array($extension, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true) || @getimagesize($tmpName) === false) {
                            throw new \RuntimeException('Los carteles deben ser imágenes JPG, PNG, WEBP o GIF.');
                        }
                        $nombreImagen = time() . "_" . rand(1000, 9999) . "_{$i}." . $extension;
                        $rutaDestino = $carpeta . $nombreImagen;

                        if (!move_uploaded_file($tmpName, $rutaDestino)) {
                            continue; 
                        }

                        $archivosSubidos[] = $rutaDestino;

                        $rutaImagen = "assets/upload/paquetes/" . $nombreImagen;

                        $crud->insert("paquetes_imagenes")
                            ->columns("id_paquete", "imagen_url")
                            ->values("'{$id_paquete}'", "'{$rutaImagen}'")
                            ->execute(true);
                    }
                }

                $pdfsAnteriores = [];

                $procesarPdf = function (string $campoFile, string $columna, string $prefijo, string $flagQuitar, string $etiqueta)
                    use ($crud, $id_paquete, &$archivosSubidos, &$pdfsAnteriores) {

                    $resActual = $crud->select($columna)->from("paquetes")
                        ->where("id_paquete='{$id_paquete}'")->execute(true);
                    $filaActual = $crud->listar($resActual);
                    $anterior = $filaActual[0][$columna] ?? null;

                    $quitar = !empty($_POST[$flagQuitar]);
                    $hayNuevo = isset($_FILES[$campoFile]) && $_FILES[$campoFile]['error'] === 0;

                    if ($hayNuevo) {
                        $extensionPdf = strtolower(pathinfo($_FILES[$campoFile]['name'], PATHINFO_EXTENSION));
                        $mime = function_exists('mime_content_type') ? mime_content_type($_FILES[$campoFile]['tmp_name']) : 'application/pdf';
                        if ($extensionPdf !== 'pdf' || $mime !== 'application/pdf') {
                            throw new \RuntimeException("La {$etiqueta} debe subirse en formato PDF.");
                        }

                        $carpetaPdf = "../assets/upload/itinerarios/";
                        if (!is_dir($carpetaPdf)) {
                            mkdir($carpetaPdf, 0777, true);
                        }

                        $nombrePdf = "{$prefijo}_{$id_paquete}_" . time() . "_" . rand(1000, 9999) . ".pdf";
                        $rutaDestinoPdf = $carpetaPdf . $nombrePdf;

                        if (!move_uploaded_file($_FILES[$campoFile]['tmp_name'], $rutaDestinoPdf)) {
                            throw new \RuntimeException("No se pudo guardar el PDF de la {$etiqueta}.");
                        }

                        $archivosSubidos[] = $rutaDestinoPdf;
                        $crud->update("paquetes")
                            ->set("{$columna}='assets/upload/itinerarios/{$nombrePdf}'")
                            ->where("id_paquete='{$id_paquete}'")
                            ->execute(true);
                        if (!empty($anterior)) $pdfsAnteriores[] = $anterior;

                    } elseif ($quitar) {
                        $crud->update("paquetes")->set("{$columna}=NULL")
                            ->where("id_paquete='{$id_paquete}'")->execute(true);
                        if (!empty($anterior)) $pdfsAnteriores[] = $anterior;
                    }
                };

                $procesarPdf('itinerario_pdf', 'itinerario_pdf', 'itinerario', 'c_eliminar_pdf', 'itinerario');

                if ($tiene_ficha) {
                    $resActualF = $crud->select("ficha_pdf")->from("paquetes")
                        ->where("id_paquete='{$id_paquete}'")->execute(true);
                    $filaActualF = $crud->listar($resActualF);
                    $anteriorF = $filaActualF[0]['ficha_pdf'] ?? null;

                    $imgsFlyers = [];
                    if (isset($_FILES['flyers']) && is_array($_FILES['flyers']['tmp_name'])) {
                        foreach ($_FILES['flyers']['tmp_name'] as $i => $tmp) {
                            if (($_FILES['flyers']['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK && is_uploaded_file($tmp)) {
                                $imgsFlyers[] = ['tmp' => $tmp, 'nombre' => $_FILES['flyers']['name'][$i]];
                            }
                        }
                    }

                    if ($imgsFlyers) {

                        usort($imgsFlyers, fn($a, $b) => strnatcasecmp($a['nombre'], $b['nombre']));

                        $carpetaF = "../assets/upload/itinerarios/";
                        if (!is_dir($carpetaF)) {
                            mkdir($carpetaF, 0777, true);
                        }
                        $nombreF  = "flyers_{$id_paquete}_" . time() . "_" . rand(1000, 9999) . ".pdf";
                        $destinoF = $carpetaF . $nombreF;

                        flyers_a_pdf(array_column($imgsFlyers, 'tmp'), $destinoF);

                        $archivosSubidos[] = $destinoF;
                        $crud->update("paquetes")
                            ->set("ficha_pdf='assets/upload/itinerarios/{$nombreF}'")
                            ->where("id_paquete='{$id_paquete}'")
                            ->execute(true);
                        if (!empty($anteriorF)) $pdfsAnteriores[] = $anteriorF;

                    } elseif (!empty($_POST['c_eliminar_ficha'])) {
                        $crud->update("paquetes")->set("ficha_pdf=NULL")
                            ->where("id_paquete='{$id_paquete}'")->execute(true);
                        if (!empty($anteriorF)) $pdfsAnteriores[] = $anteriorF;
                    }
                }

                $crud->commit();

                foreach ($pdfsAnteriores as $rutaVieja) {
                    $archivoViejo = __DIR__ . "/../" . $rutaVieja;
                    if (file_exists($archivoViejo)) {
                        unlink($archivoViejo);
                    }
                }

                echo json_encode([
                    "success" => true,
                    "message" => "Paquete guardado correctamente"
                ]);

                exit;

            } catch (\Throwable $e) {

                $crud->rollback();

                foreach ($archivosSubidos as $archivo) {
                    if (file_exists($archivo)) {
                        unlink($archivo);
                    }
                }

                error_log("guardar_paquete: " . $e->getMessage());

                echo json_encode([
                    "success" => false,
                    "message" => $e instanceof \RuntimeException
                        ? $e->getMessage()
                        : "No se pudo guardar el paquete. Intenta de nuevo o contacta al administrador."
                ]);

                exit;
            }

        break;
        case 'eliminar_paquete':
            $id_paquete = (int)($_POST['id_paquete'] ?? 0);

            if($id_paquete <= 0){
                echo json_encode([
                    "success" => false,
                    "message" => "Paquete inválido."
                ]);
                exit;
            }

            $resultadoImagenes = $crud
                ->select("*")
                ->from("paquetes_imagenes")
                ->where("id_paquete='{$id_paquete}'")
                ->execute();

            $imagenes = $crud->listar($resultadoImagenes);

            $resultadoPaquete = $crud->select($tiene_ficha ? "itinerario_pdf, ficha_pdf" : "itinerario_pdf")->from("paquetes")
                ->where("id_paquete='{$id_paquete}'")->execute();
            $filaPaquete = $crud->listar($resultadoPaquete);
            $pdfAEliminar = $filaPaquete[0]['itinerario_pdf'] ?? null;

            foreach($imagenes as $imagen){
                $archivo = __DIR__ . "/../" . $imagen['imagen_url'];
                if(file_exists($archivo)){
                    unlink($archivo);
                }
            }
            if (!empty($pdfAEliminar)) {
                $archivoPdf = __DIR__ . "/../" . $pdfAEliminar;
                if (file_exists($archivoPdf)) {
                    unlink($archivoPdf);
                }
            }
            $fichaAEliminar = $filaPaquete[0]['ficha_pdf'] ?? null;
            if (!empty($fichaAEliminar) && file_exists(__DIR__ . "/../" . $fichaAEliminar)) {
                unlink(__DIR__ . "/../" . $fichaAEliminar);
            }

            // Eliminar registros de imágenes
            $crud->delete()
                ->from("paquetes_imagenes")
                ->where("id_paquete='{$id_paquete}'")
                ->execute();

            // Eliminar paquete
            $crud->delete()
                ->from("paquetes")
                ->where("id_paquete='{$id_paquete}'")
                ->execute();

            echo json_encode([
                "success" => true,
                "message" => "Paquete eliminado correctamente."
            ]);
            exit;
        break;
        case 'eliminar_imagen_paquete':
            $id_imagen = (int)($_POST['id_imagen'] ?? 0);

            if($id_imagen <= 0){
                echo json_encode([
                    "success" => false,
                    "message" => "Imagen inválida."
                ]);
                exit;
            }
            // Buscar imagen
            $resultado = $crud
                ->select("*")
                ->from("paquetes_imagenes")
                ->where("id_imagen='{$id_imagen}'")
                ->execute();
            
            if(!$resultado){
                echo json_encode([
                    "success"=>false,
                    "message"=>"Falló la consulta SQL"
                ]);
                exit;
            }

            $imagen = $crud->fetch($resultado);
            if(!$imagen){

                echo json_encode([
                    "success" => false,
                    "message" => "No existe la imagen."
                ]);
                exit;
            }
            // borrar archivo 
            $archivo = __DIR__ . "/../" . $imagen['imagen_url'];
            if(file_exists($archivo)){
                unlink($archivo);
            }
            // borrar registro
            $crud->delete()
                ->from("paquetes_imagenes")
                ->where("id_imagen='{$id_imagen}'")
                ->execute();

            echo json_encode([
                "success" => true,
                "message" => "Imagen eliminada correctamente."
            ]);
            exit;
        break;

        case 'eliminar_pdf_paquete':
            $id_paquete_pdf = (int)($_POST['id_paquete'] ?? 0);

            if($id_paquete_pdf <= 0){
                echo json_encode([
                    "success" => false,
                    "message" => "Paquete inválido."
                ]);
                exit;
            }

            $colPdf = (($_POST['tipo'] ?? '') === 'ficha' && $tiene_ficha) ? 'ficha_pdf' : 'itinerario_pdf';

            $resultadoPdf = $crud->select($colPdf)->from("paquetes")
                ->where("id_paquete='{$id_paquete_pdf}'")->execute();
            $filaPdf = $crud->fetch($resultadoPdf);

            if (!$filaPdf || empty($filaPdf[$colPdf])) {
                echo json_encode([
                    "success" => false,
                    "message" => "Este paquete no tiene un PDF cargado."
                ]);
                exit;
            }

            // borrar archivo
            $archivoPdf = __DIR__ . "/../" . $filaPdf[$colPdf];
            if (file_exists($archivoPdf)) {
                unlink($archivoPdf);
            }

            // limpiar la columna
            $crud->update("paquetes")
                ->set("{$colPdf}=NULL")
                ->where("id_paquete='{$id_paquete_pdf}'")
                ->execute();

            echo json_encode([
                "success" => true,
                "message" => "PDF eliminado correctamente."
            ]);
            exit;
        break;

        default:
        
            echo json_encode([
                "success"=> false,
                "message"=> "Accion invalida"
            ]);
            exit;
    }
}

$res_agencias = $crud->select("id_agencia", "nombre_comercial")
->from("agencias")
->where("estado = 1")
->order("nombre_comercial ASC")
->execute();

if(!$res_agencias){
    die("Error SQL agencias: " . mysqli_error(Conexion::conectar()));
}
$agencias_activas = $crud->listar($res_agencias);

$res_categorias = $crud->select("id_categoria", "nombre")
    ->from("categorias_paquetes")
    ->where("estatus = 1")
    ->order("nombre ASC")
    ->execute();

$categorias_activas = $crud->listar($res_categorias);


$csrf_token = Helper::get_csrf_token();
?>
<!DOCTYPE html>
<html lang="es" data-paleta="colonial">
<head>
    <?php
    $page_title = 'Administración de Paquetes - Todo Viajes';
    $head_base = '../';
    $head_tailwind = false;
    $head_fontawesome = false;
    include __DIR__ . '/../elements/head.php';
    ?>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style_dashboard_paquete.css">
    <link rel="stylesheet" href="../assets/css/loading.css">
    <style>

        #packagesGrid.imc-grid { grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); }
        .imc-admin-actions .imc-btn { height: 36px; }
        .imc-state { grid-column: 1 / -1; text-align: center; padding: 48px 16px; color: var(--text-muted); }

        /* Modal  */
        #packageModal .modal-content { max-width: 1120px; width: calc(100% - 32px); }
        .imc-modal-grid { display: grid; grid-template-columns: minmax(0, 1fr); gap: 28px; }
        @media (min-width: 900px) { .imc-modal-grid { grid-template-columns: minmax(0, 1fr) 310px; } }
        .imc-preview-col { display: none; }
        @media (min-width: 900px) { .imc-preview-col { display: block; position: sticky; top: 0; align-self: start; } }
        .imc-prev-label { font: 700 12px 'Montserrat', sans-serif; color: var(--imc-text); margin: 0 0 10px; }
        .imc-prev-note { font-size: 12px; color: var(--text-muted); margin-top: 10px; line-height: 1.5; }
        .imc-form-h { font: 700 14px 'Montserrat', sans-serif; color: var(--imc-text); margin: 26px 0 14px; padding-bottom: 8px; border-bottom: 1px solid var(--imc-line); display: flex; align-items: center; gap: 8px; }
        .imc-form-h::before { content: ''; width: 4px; height: 16px; border-radius: 2px; background: var(--imc-accent); }
        .imc-form-h.first { margin-top: 0; }


        .imc-drop { display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 6px; text-align: center; padding: 26px 16px; border: 2px dashed var(--imc-brand); border-radius: 12px; background: var(--imc-soft); color: var(--imc-text); cursor: pointer; transition: background .15s, border-color .15s; }
        .imc-drop:hover, .imc-drop.is-over { background: var(--imc-brand-soft); border-color: var(--imc-brand); }
        .imc-drop .material-symbols-outlined { font-size: 34px; color: var(--imc-accent); }
        .imc-drop strong { font-size: 14px; } .imc-drop small { color: var(--imc-body); font-size: 12px; line-height: 1.5; }
        .imc-drop input[type=file] { position: absolute; width: 1px; height: 1px; opacity: 0; pointer-events: none; }
        .imc-drop:focus-within { outline: 3px solid rgba(147, 0, 13, .3); outline-offset: 2px; }
        .imc-thumbs { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 12px; }
        .imc-thumbs .image-preview-item, .imc-thumb-new { position: relative; width: 84px; height: 109px; border-radius: 8px; overflow: hidden; border: 1px solid var(--imc-line); }
        .imc-thumbs img, .imc-thumb-new img { width: 100%; height: 100%; object-fit: cover; object-position: top; }
        .imc-cover-tag { position: absolute; left: 4px; bottom: 4px; background: var(--imc-accent-btn); color: #fff; font: 700 9.5px 'Montserrat', sans-serif; padding: 2px 6px; border-radius: 4px; }
        .imc-thumb-new { border-style: dashed; }
        .imc-file-row { display: flex; align-items: center; gap: 10px; margin-bottom: 8px; padding: 10px 12px; background: #f6f3f2; border-radius: 8px; }
    </style>
</head>

<body>

<div id="loadingOverlay" class="loading-overlay">
    <div class="loading-box">
        <div class="loading-spinner"></div>
        <p id="loadingMessage">
            Guardando paquete, por favor espere...
        </p>
    </div>
</div>


    <!-- SIDEBAR -->
    <?php $menu_activo = 'paquetes'; include __DIR__ . '/_sidebar.php'; ?>

    <div class="wrapper">
        <!-- HEADER -->
        <header>
            <div class="profile-container" id="profileDropdownTrigger">
                <div class="user-trigger">
                    <div class="avatar-initials">
                        <?php 
                        $nombres = $_SESSION['nombre'] ?? 'A';
                        echo strtoupper(substr($nombres, 0, 2)); 
                        ?>
                    </div>
                    <div class="user-meta">
                        <p class="user-name"><?php echo htmlspecialchars($_SESSION['nombre'] ?? 'Administrador', ENT_QUOTES, 'UTF-8'); ?></p>
                        <p class="user-role"><?php echo htmlspecialchars($_SESSION['correo'] ?? '', ENT_QUOTES, 'UTF-8'); ?></p>
                    </div>
                </div>
                
                <!-- Dropdown Menu -->
                <div class="dropdown-menu" id="profileDropdownMenu">
                    <a href="perfil" class="dropdown-item">Mi Perfil</a>
                    <a href="logout" class="dropdown-item logout">Cerrar Sesión</a>
                </div>
            </div>
        </header>

        <!-- CONTENIDO PRINCIPAL -->
        <main>
            <div class="header-action">
                <div>
                    <h1 class="section-title">Administración de Paquetes</h1>
                    <p class="section-desc">Crea, edita y administra los paquetes turísticos ofertados.</p>
                </div>
                <button class="btn-add" onclick="openPackageModal()">+ Agregar Paquete</button>
            </div>

            <div class="card">
                <!-- Filtro por Agencia -->
                <div style="display: flex; justify-content: flex-end; align-items: center; gap: 12px; margin-bottom: 20px;">
                    <label for="filter_agencia" style="font-size: 0.88rem; font-weight: 600; color: var(--text-muted);">Filtrar por Agencia:</label>
                    <select id="filter_agencia" onchange="loadPackages()" style="padding: 8px 16px; border: 1px solid var(--border-color); border-radius: 8px; font-family: inherit; font-size: 0.9rem; background: var(--bg-card); color: var(--text-main); min-width: 220px;">
                        <option value="">-- Todas las Agencias --</option>
                        <option value="none">Sin Agencia</option>
                        <?php foreach ($agencias_activas as $ag): ?>
                            <option value="<?php echo $ag['id_agencia']; ?>"><?php echo htmlspecialchars($ag['nombre_comercial'], ENT_QUOTES, 'UTF-8'); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div id="packagesGrid" class="imc-grid">
                    <div class="imc-state">Cargando paquetes turísticos...</div>
                </div>
            </div>
        </main>
    </div>

    <!-- MODAL DE PAQUETES -->
    <div class="modal" id="packageModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title" id="packageModalTitle">Crear Paquete Turístico</h3>
                <button class="modal-close" onclick="closePackageModal()">&times;</button>
            </div>
            <div class="modal-body">
                <div class="imc-modal-grid">
                <div class="imc-form-col">
                <form id="formPackage" onsubmit="event.preventDefault(); submitPackage();" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                    <input type="hidden" id="pkg_id" name="c_id_paquete" value="0">
                    
                    <h4 class="imc-form-h first">Datos de la promoción</h4>
                    <div class="form-group">
                        <label for="pkg_agencia">Agencia Asociada</label>
                        <select id="pkg_agencia" name="c_id_agencia" style="width: 100%; padding: 12px; border: 1px solid var(--border-color); border-radius: 8px; font-family: inherit; font-size: 0.95rem;">
                            <option value="">-- Sin Agencia --</option>
                            <?php foreach ($agencias_activas as $ag): ?>
                                <option value="<?php echo $ag['id_agencia']; ?>"><?php echo htmlspecialchars($ag['nombre_comercial'], ENT_QUOTES, 'UTF-8'); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="pkg_titulo">
                            Título del Paquete 
                        </label>
                        <input type="text" id="pkg_titulo" name="c_titulo" required>
                    </div> 
                    <div class="form-group">
                        <label for="pkg_desc_corta">
                            Descripción Corta 
                        </label>
                        <input type="text" id="pkg_desc_corta" name="c_descripcion_corta" required>
                    </div>
                    <div class="form-group">
                        <label for="pkg_categoria">
                            Categoría del paquete
                        </label>
                        <select id="pkg_categoria" name="c_id_categoria">
                            <option value="">-- Seleccionar categoría --</option>
                            <?php foreach($categorias_activas as $cat): ?>
                                <option value="<?php echo $cat['id_categoria']; ?>">
                            <?php echo htmlspecialchars($cat['nombre'], ENT_QUOTES, 'UTF-8'); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="pkg_destino">Destino</label>
                        <input type="text" id="pkg_destino" name="c_destino" required>
                    </div>

                    <div class="form-group">
                        <label for="pkg_desc_completa">
                            Descripción Completa 
                        </label>
                        <textarea 
                            id="pkg_desc_completa"
                            name="c_descripcion_completa"
                            rows="12"
                            style="min-height:320px;" 
                            required></textarea> 
                    </div>
                    <div class="form-group">
                        <label for="pkg_politicas">
                            Políticas del viaje
                        </label>

                        <textarea
                            id="pkg_politicas"
                            name="c_politicas"
                            rows="8"
                            style="min-height:220px;"></textarea>
                    </div>
                    
                    <h4 class="imc-form-h">Precio y duración</h4>
                    <?php if ($tiene_moneda): ?>
                    <div class="form-group">
                        <label for="pkg_moneda">Moneda</label>
                        <select id="pkg_moneda" name="c_moneda" style="width:100%; padding:12px; border:1px solid var(--border-color); border-radius:8px; font-family:inherit; font-size:0.95rem;">
                            <option value="MXN">MXN — Peso mexicano</option>
                            <option value="USD">USD — Dólar estadounidense</option>
                            <option value="EUR">EUR — Euro</option>
                        </select>
                    </div>
                    <?php else: ?>
                    <p style="font-size:0.82rem; color:var(--text-muted);">La moneda por paquete se activa al ejecutar <code>sql/agregar_periodo_moneda.sql</code>.</p>
                    <?php endif; ?>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="pkg_precio">
                                Precio Base 
                            </label>
                            <input type="number" step="0.01" id="pkg_precio" name="c_precio" required>
                        </div>
                        <div class="form-group">
                            <label for="pkg_precio_oferta">
                                Precio de Oferta
                            </label>
                            <input type="number" step="0.01" id="pkg_precio_oferta" name="c_precio_oferta">
                        </div>
                    </div>
                    <p style="margin:-6px 0 14px; font-size:0.82rem; color:var(--text-muted);">En el sitio, bajo el precio se muestra la leyenda fija «Precios en base doble».</p>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="pkg_duracion_dias">
                                Duración (días)
                            </label>
                            <input type="number" min="0" step="1" id="pkg_duracion_dias" name="c_duracion_dias" value="0">
                        </div>
                        <div class="form-group">
                            <label for="pkg_duracion_noches">
                                Duración (noches)
                            </label>
                            <input type="number" min="0" step="1" id="pkg_duracion_noches" name="c_duracion_noches" value="0">
                        </div>
                    </div>

                    <h4 class="imc-form-h">Periodo</h4>
                    <?php if ($tiene_periodo): ?>
                    <div class="form-group">
                        <label for="pkg_tipo_fechas">Tipo de fechas</label>
                        <select id="pkg_tipo_fechas" name="c_tipo_fechas" onchange="alternarTipoFechas()" style="width:100%; padding:12px; border:1px solid var(--border-color); border-radius:8px; font-family:inherit; font-size:0.95rem;">
                            <option value="especificas">Fechas específicas (salida y regreso)</option>
                            <option value="temporada">Salidas por meses / temporada</option>
                        </select>
                    </div>
                    <?php else: ?>
                    <p style="font-size:0.82rem; color:var(--text-muted);">Las salidas por meses / temporada se activan al ejecutar <code>sql/agregar_periodo_moneda.sql</code>.</p>
                    <?php endif; ?>

                    <div class="form-row" id="boxFechasEspecificas">
                        <div class="form-group">
                            <label for="pkg_fecha_viaje_dia">Salida</label>
                            <div style="display:flex; gap:8px;">
                                <select id="pkg_fecha_viaje_dia" onchange="actualizarFechaOculta('pkg_fecha_viaje')" style="flex:0 0 68px; padding:12px; border:1px solid var(--border-color); border-radius:8px; font-family:inherit; font-size:0.95rem;"></select>
                                <select id="pkg_fecha_viaje_mes" onchange="actualizarFechaOculta('pkg_fecha_viaje')" style="flex:1; padding:12px; border:1px solid var(--border-color); border-radius:8px; font-family:inherit; font-size:0.95rem;"></select>
                                <select id="pkg_fecha_viaje_anio" onchange="actualizarFechaOculta('pkg_fecha_viaje')" style="flex:0 0 85px; padding:12px; border:1px solid var(--border-color); border-radius:8px; font-family:inherit; font-size:0.95rem;"></select>
                            </div>
                            <small id="pkg_fecha_viaje_preview" style="color: var(--text-muted); font-size: 0.8rem;"></small>
                            <input type="hidden" id="pkg_fecha_viaje" name="c_fecha_viaje">
                        </div>
                        <div class="form-group">
                            <label for="pkg_fecha_fin_dia">Regreso (opcional)</label>
                            <div style="display:flex; gap:8px;">
                                <select id="pkg_fecha_fin_dia" onchange="actualizarFechaOculta('pkg_fecha_fin')" style="flex:0 0 68px; padding:12px; border:1px solid var(--border-color); border-radius:8px; font-family:inherit; font-size:0.95rem;"></select>
                                <select id="pkg_fecha_fin_mes" onchange="actualizarFechaOculta('pkg_fecha_fin')" style="flex:1; padding:12px; border:1px solid var(--border-color); border-radius:8px; font-family:inherit; font-size:0.95rem;"></select>
                                <select id="pkg_fecha_fin_anio" onchange="actualizarFechaOculta('pkg_fecha_fin')" style="flex:0 0 85px; padding:12px; border:1px solid var(--border-color); border-radius:8px; font-family:inherit; font-size:0.95rem;"></select>
                            </div>
                            <small id="pkg_fecha_fin_preview" style="color: var(--text-muted); font-size: 0.8rem;"></small>
                            <input type="hidden" id="pkg_fecha_fin" name="c_fecha_fin_vigencia">
                        </div>
                    </div>

                    <div class="form-group" id="boxTemporada" style="display:none;">
                        <label for="pkg_periodo_texto">Salidas</label>
                        <input type="text" id="pkg_periodo_texto" name="c_periodo_texto" maxlength="150" placeholder="Ej. Enero, febrero y marzo / Temporada alta">
                        <small style="color: var(--text-muted); font-size: 0.8rem;">Escríbelo libre: meses, temporada o el periodo que quieras mostrar.</small>
                    </div>

                    <h4 class="imc-form-h">Visibilidad</h4>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="pkg_destacado">Destacado *</label>
                            <select id="pkg_destacado" name="c_destacado" required style="width: 100%; padding: 12px; border: 1px solid var(--border-color); border-radius: 8px; font-family: inherit; font-size: 0.95rem;">
                                <option value="0">No</option>
                                <option value="1">Sí</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="pkg_orden_destacado">Orden en destacados</label>
                            <input type="number" id="pkg_orden_destacado" name="c_orden_destacado" value="0" min="0" step="1"
                                   style="width: 100%; padding: 12px; border: 1px solid var(--border-color); border-radius: 8px; font-family: inherit; font-size: 0.95rem;">
                            <small style="color: var(--text-muted); font-size: 0.8rem;">Solo aplica si es "Destacado". Menor número aparece primero en el index.</small>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="pkg_estatus">Estado *</label>
                            <select id="pkg_estatus" name="c_estado" required style="width: 100%; padding: 12px; border: 1px solid var(--border-color); border-radius: 8px; font-family: inherit; font-size: 0.95rem;">
                                <option value="1">Activo</option>
                                <option value="0">Inactivo</option>
                            </select>
                        </div>
                    </div>

                    <h4 class="imc-form-h">Cartel y archivos</h4>
                    <div class="form-group">
                        <label>Cartel de la promoción</label>
                        <label class="imc-drop" id="imcDrop" for="pkg_imagenes">
                            <span class="material-symbols-outlined">add_photo_alternate</span>
                            <strong>Arrastra el cartel aquí o haz clic para elegirlo</strong>
                            <small>Vertical, 1080 × 1404 px (JPG, PNG o WEBP). La primera imagen es la portada de la tarjeta.</small>
                            <input type="file" id="pkg_imagenes" name="imagenes[]" multiple accept="image/jpeg,image/png,image/webp,image/gif">
                        </label>
                        <div class="imc-thumbs">
                            <div class="image-preview-container" id="formImagePreview" style="display:contents"></div>
                            <div id="newImagePreview" style="display:contents"></div>
                        </div>
                    </div>

<div class="form-group" style="margin-top: 15px;">
                        <label for="pkg_itinerario_pdf">Itinerario en PDF</label>
                        <div id="pdfActualBox" style="display:none; align-items:center; gap:10px; margin-bottom:8px; padding:10px 12px; background:#f6f3f2; border-radius:8px;">
                            <span class="material-symbols-outlined" style="color:#bb0114;">picture_as_pdf</span>
                            <a id="pdfActualLink" href="#" target="_blank" style="font-size:0.85rem; color:#bb0114; font-weight:600; text-decoration:underline; word-break:break-all;"></a>
                            <button type="button" id="btnEliminarPdf" onclick="eliminarPdfActual()"
                                    style="margin-left:auto; font-size:0.8rem; color:#dc2626; font-weight:600; background:none; border:none; cursor:pointer; display:flex; align-items:center; gap:4px;">
                                <span class="material-symbols-outlined" style="font-size:18px;">delete</span> Eliminar PDF
                            </button>
                        </div>
                        <input type="file" id="pkg_itinerario_pdf" name="itinerario_pdf" accept="application/pdf" style="padding: 8px 0;">
                        <small style="color: var(--text-muted); font-size: 0.8rem;">Opcional. Si subes uno nuevo, reemplaza al anterior. Máx. recomendado: 10 MB.</small>
                    </div>

                    <?php if ($tiene_ficha): ?>
                    <div class="form-group" style="margin-top: 15px;">
                        <label for="pkg_flyers">Flyers (imágenes → PDF)</label>
                        <div id="fichaActualBox" style="display:none; align-items:center; gap:10px; margin-bottom:8px; padding:10px 12px; background:#f6f3f2; border-radius:8px;">
                            <span class="material-symbols-outlined" style="color:#bb0114;">photo_library</span>
                            <a id="fichaActualLink" href="#" target="_blank" style="font-size:0.85rem; color:#bb0114; font-weight:600; text-decoration:underline; word-break:break-all;"></a>
                            <button type="button" id="btnEliminarFicha" onclick="eliminarPdfActual('ficha')"
                                    style="margin-left:auto; font-size:0.8rem; color:#dc2626; font-weight:600; background:none; border:none; cursor:pointer; display:flex; align-items:center; gap:4px;">
                                <span class="material-symbols-outlined" style="font-size:18px;">delete</span> Eliminar PDF
                            </button>
                        </div>
                        <input type="file" id="pkg_flyers" name="flyers[]" accept="image/png,image/jpeg,image/webp" multiple style="padding: 8px 0;">
                        <small id="flyersInfo" style="display:block; color: var(--text-muted); font-size: 0.8rem;">Opcional. Selecciona una o varias imágenes (PNG, JPG o WEBP): se unen en un solo PDF, una por página, en orden por nombre de archivo (flyer1, flyer2...). Si subes nuevas, reemplazan las anteriores. Máx. 20 imágenes de 10 MB.</small>
                    </div>
                    <?php else: ?>
                    <p style="margin-top:15px; font-size:0.82rem; color:var(--text-muted);">Los flyers se activan al ejecutar <code>sql/agregar_ficha_pdf.sql</code> en la base de datos.</p>
                    <?php endif; ?>
                </form>
</div>

                <aside class="imc-preview-col" aria-label="Vista previa">
                    <p class="imc-prev-label">Así se verá en el sitio</p>
                    <article class="imc-card" style="pointer-events:none">
                        <div class="imc-poster" style="cursor:default" id="prevPoster"></div>
                        <div class="imc-body">
                            <div class="imc-top">
                                <span class="imc-badge" id="prevBadge">Categoría</span>
                                <span class="imc-fav"><span class="material-symbols-outlined">star</span></span>
                            </div>
                            <h3 class="imc-title" id="prevTitle">Título del paquete</h3>
                            <div class="imc-actions">
                                <span class="imc-btn is-ghost"><span class="material-symbols-outlined">open_in_full</span> Ver</span>
                                <span class="imc-btn is-navy"><span class="material-symbols-outlined">download</span> Descargar</span>
                                <span class="imc-btn is-red"><span class="material-symbols-outlined">share</span> Compartir</span>
                            </div>
                            <div class="imc-docs">
                                <span class="imc-doc" id="prevItin"></span>
                                <span class="imc-doc" id="prevFicha"></span>
                            </div>
                        </div>
                    </article>
                    <p class="imc-prev-note">Sube el cartel en formato vertical (1080 × 1404 px) para que se vea completo, sin recortes.</p>
                </aside>
            </div>
            </div>
            <div class="modal-footer">
                <button class="btn-secondary" onclick="closePackageModal()">Cancelar</button>
                <button class="btn-submit" id= "guardar" type="submit" form="formPackage" style="margin: 0;">Guardar Paquete</button>
            </div>
        </div>
    </div>

    <!-- JAVASCRIPT -->
    <script>
        // Dropdown Perfil
        const profileTrigger = document.getElementById('profileDropdownTrigger');
        const dropdownMenu = document.getElementById('profileDropdownMenu');

        profileTrigger.addEventListener('click', (e) => {
            e.stopPropagation();
            dropdownMenu.classList.toggle('show');
        });

        document.addEventListener('click', () => {
            dropdownMenu.classList.remove('show');
        });

        // AJAX CRUD
        function loadPackages() {
            const csrfToken = document.querySelector('input[name="csrf_token"]').value;
            const filterAgencia = document.getElementById('filter_agencia').value;
            
            const formData = new FormData();
            formData.append('action', 'listar_paquetes');
            formData.append('csrf_token', csrfToken);
            formData.append('filter_agencia', filterAgencia);

            fetch('paquetes', { method: 'POST', body: formData })
            .then(response => response.json())
            .then(data => {

                console.log(data);

                if (data.success) {
                    renderPackagesTable(data.paquetes);
                } else {
                    console.error(data.message);
                }

            })
            .catch(err => console.error(err));
        }

        // fecha frormato
        const MESES_ES = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];

        function formatFechaLarga(fechaStr) {
            if (!fechaStr) return null;
            const soloFecha = String(fechaStr).split(' ')[0].split('T')[0];
            const partes = soloFecha.split('-');
            if (partes.length !== 3) return fechaStr;

            const anio = partes[0];
            const dia = parseInt(partes[2], 10);
            const mesIndex = parseInt(partes[1], 10) - 1;

            if (isNaN(dia) || mesIndex < 0 || mesIndex > 11) return fechaStr;

            return `${dia} de ${MESES_ES[mesIndex]} de ${anio}`;
        }


        const PREFIJOS_FECHA = ['pkg_fecha_viaje', 'pkg_fecha_fin'];

        function poblarSelectoresFecha(prefix) {
            const selDia = document.getElementById(prefix + '_dia');
            const selMes = document.getElementById(prefix + '_mes');
            const selAnio = document.getElementById(prefix + '_anio');
            if (!selDia || !selMes || !selAnio) return;

            selDia.innerHTML = '<option value="">Día</option>' +
                Array.from({ length: 31 }, (_, i) => i + 1)
                    .map(d => `<option value="${d}">${d}</option>`).join('');

            selMes.innerHTML = '<option value="">Mes</option>' +
                MESES_ES.map((m, i) => `<option value="${i + 1}">${m.charAt(0).toUpperCase() + m.slice(1)}</option>`).join('');

            const anioActual = new Date().getFullYear();
            let opcionesAnio = '<option value="">Año</option>';
            for (let a = anioActual - 1; a <= anioActual + 5; a++) {
                opcionesAnio += `<option value="${a}">${a}</option>`;
            }
            selAnio.innerHTML = opcionesAnio;
        }

        function actualizarFechaOculta(prefix) {
            const dia = document.getElementById(prefix + '_dia').value;
            const mes = document.getElementById(prefix + '_mes').value;
            const anio = document.getElementById(prefix + '_anio').value;
            const hidden = document.getElementById(prefix);
            const preview = document.getElementById(prefix + '_preview');

            if (dia && mes && anio) {
                const diaPad = String(dia).padStart(2, '0');
                const mesPad = String(mes).padStart(2, '0');
                const isoFecha = `${anio}-${mesPad}-${diaPad}`;
                hidden.value = isoFecha;
                if (preview) preview.textContent = formatFechaLarga(isoFecha);
            } else {
                hidden.value = '';
                if (preview) preview.textContent = '';
            }
        }

        function setSelectoresFecha(prefix, isoDate) {
            const selDia = document.getElementById(prefix + '_dia');
            const selMes = document.getElementById(prefix + '_mes');
            const selAnio = document.getElementById(prefix + '_anio');
            const hidden = document.getElementById(prefix);
            const preview = document.getElementById(prefix + '_preview');
            if (!selDia || !selMes || !selAnio || !hidden) return;

            if (!isoDate) {
                selDia.value = '';
                selMes.value = '';
                selAnio.value = '';
                hidden.value = '';
                if (preview) preview.textContent = '';
                return;
            }

            const soloFecha = String(isoDate).split(' ')[0].split('T')[0];
            const partes = soloFecha.split('-');
            if (partes.length !== 3) return;

            selAnio.value = partes[0];
            selMes.value = String(parseInt(partes[1], 10));
            selDia.value = String(parseInt(partes[2], 10));
            hidden.value = soloFecha;
            if (preview) preview.textContent = formatFechaLarga(soloFecha);
        }

        function limpiarSelectoresFecha() {
            PREFIJOS_FECHA.forEach(prefix => setSelectoresFecha(prefix, null));
        }


        function alternarTipoFechas() {
            const sel = document.getElementById('pkg_tipo_fechas');
            if (!sel) return;
            const temporada = sel.value === 'temporada';
            document.getElementById('boxFechasEspecificas').style.display = temporada ? 'none' : '';
            document.getElementById('boxTemporada').style.display = temporada ? '' : 'none';
            document.getElementById('pkg_periodo_texto').required = temporada;
        }

        function esc(v) {
            return String(v ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
        }

        function renderPackagesTable(packages) {
            const grid = document.getElementById('packagesGrid');
            if (!grid) return;

            if (packages.length === 0) {
                grid.innerHTML = `<div class="imc-state">No hay paquetes turísticos registrados.</div>`;
                return;
            }

            grid.innerHTML = packages.map(p => {
                const poster = p.imagen_preview
                    ? `<div class="imc-poster" style="cursor:default"><img src="../${esc(p.imagen_preview)}" alt="${esc(p.titulo)}" loading="lazy"></div>`
                    : `<div class="imc-poster" style="cursor:default"><div class="imc-poster-empty"><span class="material-symbols-outlined">image</span>Sin cartel</div></div>`;
                const cat = p.categoria ? `<span class="imc-badge">${esc(p.categoria)}</span>` : `<span class="imc-badge is-muted">Sin categoría</span>`;
                const estado = p.estatus == 1 ? `<span class="imc-chip on">Activo</span>` : `<span class="imc-chip off">Inactivo</span>`;
                const destacado = p.destacado == 1 ? `<span class="imc-chip star">Destacado #${esc(p.orden_destacado ?? 0)}</span>` : '';
                const itin = p.itinerario_pdf
                    ? `<a class="imc-doc" href="../${esc(p.itinerario_pdf)}" target="_blank" rel="noopener"><span class="material-symbols-outlined">map</span> Itinerario</a>`
                    : `<span class="imc-doc"><span class="material-symbols-outlined">map</span> Sin Itinerario</span>`;
                const ficha = p.ficha_pdf
                    ? `<a class="imc-doc" href="../${esc(p.ficha_pdf)}" target="_blank" rel="noopener"><span class="material-symbols-outlined">photo_library</span> Flyers</a>`
                    : `<span class="imc-doc"><span class="material-symbols-outlined">photo_library</span> Sin Flyers</span>`;
                const mon = p.moneda || 'MXN';
                const simbolo = mon === 'EUR' ? '€' : '$';
                const oferta = (p.precio_oferta && parseFloat(p.precio_oferta) > 0) ? ` · <b class="imc-oferta">Oferta ${simbolo}${parseFloat(p.precio_oferta).toFixed(2)}</b>` : '';
                const periodo = p.tipo_fechas === 'temporada'
                    ? esc(p.periodo_texto || '-')
                    : `${esc(formatFechaLarga(p.fecha_viaje || p.fecha_inicio_vigencia) || '-')} al ${esc(formatFechaLarga(p.fecha_fin_vigencia) || '-')}`;

                return `
                <article class="imc-card">
                    ${poster}
                    <div class="imc-body">
                        <div class="imc-top">${cat}<span>${estado}</span></div>
                        <h3 class="imc-title" title="${esc(p.titulo)}">${esc(p.titulo)}</h3>
                        <div style="margin-top:auto">
                            <div class="imc-actions imc-admin-actions">
                                <a class="imc-btn is-ghost" href="../publicidad.php?id_paquete=${p.id_paquete}" target="_blank" rel="noopener"><span class="material-symbols-outlined">open_in_new</span> Ver</a>
                                <button type="button" class="imc-btn is-navy" onclick="editPackage(${p.id_paquete})"><span class="material-symbols-outlined">edit</span> Editar</button>
                                <button type="button" class="imc-btn is-red" onclick="deletePackage(${p.id_paquete})"><span class="material-symbols-outlined">delete</span> Borrar</button>
                            </div>
                            <div class="imc-docs">${itin}${ficha}</div>
                            <div class="imc-admin-meta">
                                ${destacado}
                                <div><b>Agencia:</b> ${p.nombre_agencia ? esc(p.nombre_agencia) : 'Sin agencia'}</div>
                                <div><b>${p.tipo_fechas === 'temporada' ? 'Salidas' : 'Periodo'}:</b> ${periodo}</div>
                                <div><b>Precio:</b> ${simbolo}${parseFloat(p.precio).toFixed(2)} ${esc(mon)}${oferta}</div>
                            </div>
                        </div>
                    </div>
                </article>`;
            }).join('');
        }


        const PDF_CFG = {
            itinerario: { box: 'pdfActualBox', link: 'pdfActualLink', btn: 'btnEliminarPdf', input: 'pkg_itinerario_pdf', texto: 'itinerario', tipo: 'itinerario' },
            ficha:      { box: 'fichaActualBox', link: 'fichaActualLink', btn: 'btnEliminarFicha', input: 'pkg_flyers', texto: 'flyers', tipo: 'ficha' }
        };
        const pdfActual = { itinerario: false, ficha: false };

        function mostrarPdfActual(ruta, tipo = 'itinerario') {
            const c = PDF_CFG[tipo];
            const box = document.getElementById(c.box);
            const link = document.getElementById(c.link);
            pdfActual[tipo] = !!ruta;
            if (box && link) {
                if (ruta) {
                    link.href = '../' + ruta;
                    link.textContent = 'Ver PDF actual';
                    box.style.display = 'flex';
                } else {
                    box.style.display = 'none';
                }
            }
            actualizarPreview();
        }

        function eliminarPdfActual(tipo = 'itinerario') {
            const c = PDF_CFG[tipo];
            const idPaquete = document.getElementById('pkg_id').value;

            if (!idPaquete || idPaquete === '0') {
                mostrarPdfActual(null, tipo);
                document.getElementById(c.input).value = '';
                return;
            }

            if (!confirm(`¿Eliminar el PDF de ${c.texto} de este paquete? El paquete no se verá afectado.`)) return;

            const btn = document.getElementById(c.btn);
            btn.disabled = true;

            const csrfToken = document.querySelector('input[name="csrf_token"]').value;
            const formData = new FormData();
            formData.append('action', 'eliminar_pdf_paquete');
            formData.append('csrf_token', csrfToken);
            formData.append('id_paquete', idPaquete);
            formData.append('tipo', c.tipo);

            fetch('paquetes', { method: 'POST', body: formData })
                .then(response => response.json())
                .then(data => {
                    btn.disabled = false;
                    if (data.success) {
                        mostrarPdfActual(null, tipo);
                        document.getElementById(c.input).value = '';
                        loadPackages();
                    } else {
                        alert(data.message);
                    }
                })
                .catch(err => { btn.disabled = false; console.error(err); });
        }

        // ---- Vista previa
        let posterExistente = '';
        let posterNuevo = '';
        const urlsNuevas = [];

        function pdfListo(tipo) {
            const input = document.getElementById(PDF_CFG[tipo].input);
            return pdfActual[tipo] || (input && input.files && input.files.length > 0);
        }

        function actualizarPreview() {
            const t = document.getElementById('prevTitle');
            if (!t) return;
            const titulo = document.getElementById('pkg_titulo').value.trim();
            const sel = document.getElementById('pkg_categoria');
            const cat = sel.value ? sel.options[sel.selectedIndex].text.trim() : '';

            t.textContent = titulo || 'Título del paquete';
            const badge = document.getElementById('prevBadge');
            badge.textContent = cat || 'Categoría';
            badge.classList.toggle('is-muted', !cat);

            const src = posterExistente || posterNuevo;
            document.getElementById('prevPoster').innerHTML = src
                ? `<img src="${esc(src)}" alt="">`
                : `<div class="imc-poster-empty"><span class="material-symbols-outlined">image</span>Sube el cartel para verlo aquí</div>`;

            const it = pdfListo('itinerario'), fi = pdfListo('ficha');
            const docs = (id, ok, icono, on, off) => {
                const el = document.getElementById(id);
                el.innerHTML = `<span class="material-symbols-outlined">${icono}</span> ${ok ? on : off}`;
                el.style.background = ok ? 'var(--imc-brand-soft)' : '';
                el.style.color = ok ? 'var(--imc-brand-ink)' : '';
            };
            docs('prevItin', it, 'map', 'Itinerario', 'Sin Itinerario');
            docs('prevFicha', fi, 'photo_library', 'Flyers', 'Sin Flyers');
        }

        function resetImagenesNuevas() {
            urlsNuevas.splice(0).forEach(u => URL.revokeObjectURL(u));
            posterNuevo = '';
            const cont = document.getElementById('newImagePreview');
            if (cont) cont.innerHTML = '';
            const inp = document.getElementById('pkg_imagenes');
            if (inp) inp.value = '';
        }

        function mostrarImagenesNuevas(files) {
            const cont = document.getElementById('newImagePreview');
            urlsNuevas.splice(0).forEach(u => URL.revokeObjectURL(u));
            cont.innerHTML = '';
            posterNuevo = '';
            Array.from(files).forEach((f, i) => {
                if (!f.type.startsWith('image/')) return;
                const u = URL.createObjectURL(f);
                urlsNuevas.push(u);
                if (!posterNuevo) posterNuevo = u;
                const d = document.createElement('div');
                d.className = 'imc-thumb-new';
                d.innerHTML = `<img src="${u}" alt="Nueva imagen ${i + 1}">${(i === 0 && !posterExistente) ? '<span class="imc-cover-tag">Portada</span>' : ''}`;
                cont.appendChild(d);
            });
            actualizarPreview();
        }

        function iniciarPreview() {
            ['pkg_titulo'].forEach(id => document.getElementById(id).addEventListener('input', actualizarPreview));
            document.getElementById('pkg_categoria').addEventListener('change', actualizarPreview);
            document.getElementById('pkg_itinerario_pdf').addEventListener('change', actualizarPreview);
            const fi = document.getElementById('pkg_flyers');
            if (fi) fi.addEventListener('change', () => {
                const info = document.getElementById('flyersInfo');
                if (info) info.dataset.n = fi.files.length;
                actualizarPreview();
            });

            const inp = document.getElementById('pkg_imagenes');
            const drop = document.getElementById('imcDrop');
            inp.addEventListener('change', () => mostrarImagenesNuevas(inp.files));
            ['dragenter', 'dragover'].forEach(ev => drop.addEventListener(ev, e => { e.preventDefault(); drop.classList.add('is-over'); }));
            ['dragleave', 'drop'].forEach(ev => drop.addEventListener(ev, e => { e.preventDefault(); drop.classList.remove('is-over'); }));
            drop.addEventListener('drop', e => {
                if (e.dataTransfer && e.dataTransfer.files.length) { inp.files = e.dataTransfer.files; mostrarImagenesNuevas(inp.files); }
            });
            actualizarPreview();
        }

        function recalcularPosterExistente() {
            const img = document.querySelector('#formImagePreview img');
            posterExistente = img ? img.getAttribute('src') : '';
            actualizarPreview();
        }

        const packageModal = document.getElementById('packageModal');

        function openPackageModal() {

            isSubmitting = false;

            const btnGuardar = document.getElementById("guardar");

            btnGuardar.disabled = false;
            btnGuardar.textContent = "Guardar Paquete";

            hideLoading();

            document.getElementById('formPackage').reset();
            document.getElementById('pkg_id').value = '0';
            document.getElementById('pkg_agencia').value = '';
            document.getElementById('packageModalTitle').innerText = 'Crear Paquete Turístico';
            document.getElementById('formImagePreview').innerHTML = '';
            posterExistente = '';
            resetImagenesNuevas();
            mostrarPdfActual(null);
            mostrarPdfActual(null, 'ficha');
            limpiarSelectoresFecha();
            alternarTipoFechas();
            actualizarPreview();

            packageModal.classList.add('show');

        }

        function closePackageModal() {

            hideLoading();

            isSubmitting = false;

            const btnGuardar = document.getElementById("guardar");

            btnGuardar.disabled = false;
            btnGuardar.textContent = "Guardar Paquete";

            packageModal.classList.remove('show');

        }

        function editPackage(id) {
            const csrfToken = document.querySelector('input[name="csrf_token"]').value;
            const formData = new FormData();
            formData.append('action', 'obtener_paquete');
            formData.append('csrf_token', csrfToken);
            formData.append('id_paquete', id);

            fetch('paquetes', { method: 'POST', body: formData })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const p = data.paquete;
                    document.getElementById('pkg_id').value = p.id_paquete;
                    document.getElementById('pkg_agencia').value = p.id_agencia || '';
                    document.getElementById('pkg_categoria').value = p.id_categoria || '';
                    document.getElementById('pkg_destino').value = p.destino;
                    document.getElementById('pkg_titulo').value = p.titulo;
                    document.getElementById('pkg_desc_corta').value = p.descripcion_corta;
                    document.getElementById('pkg_desc_completa').value = p.descripcion_completa;
                    document.getElementById('pkg_politicas').value = p.politicas || '';
                    document.getElementById('pkg_precio').value = p.precio;
                    document.getElementById('pkg_precio_oferta').value = p.precio_oferta || '';
                    document.getElementById('pkg_duracion_dias').value = p.duracion_dias || 0;
                    document.getElementById('pkg_duracion_noches').value = p.duracion_noches || 0;
                    setSelectoresFecha('pkg_fecha_viaje', p.fecha_viaje || p.fecha_inicio_vigencia);
                    setSelectoresFecha('pkg_fecha_fin', p.fecha_fin_vigencia);
                    const selTipo = document.getElementById('pkg_tipo_fechas');
                    if (selTipo) selTipo.value = p.tipo_fechas || 'especificas';
                    const txtPeriodo = document.getElementById('pkg_periodo_texto');
                    if (txtPeriodo) txtPeriodo.value = p.periodo_texto || '';
                    const selMoneda = document.getElementById('pkg_moneda');
                    if (selMoneda) selMoneda.value = p.moneda || 'MXN';
                    alternarTipoFechas();
                    document.getElementById('pkg_destacado').value = p.destacado;
                    document.getElementById('pkg_orden_destacado').value = p.orden_destacado ?? 0;
                    document.getElementById('pkg_estatus').value = p.estatus;
                    document.getElementById('packageModalTitle').innerText = 'Editar Paquete Turístico';
                    renderImagePreviews(data.imagenes);
                    resetImagenesNuevas();
                    mostrarPdfActual(p.itinerario_pdf);
                    mostrarPdfActual(p.ficha_pdf || null, 'ficha');
                    actualizarPreview();
                    packageModal.classList.add('show');
                } else alert(data.message);
            })
            .catch(err => console.error(err));
        }

        function renderImagePreviews(images) {
            const container = document.getElementById('formImagePreview');
            container.innerHTML = '';
            const ordenadas = (images || []).slice().sort((a, b) => a.id_imagen - b.id_imagen);
            ordenadas.forEach((img, i) => {
                const item = document.createElement('div');
                item.className = 'image-preview-item';
                item.innerHTML = `
                    <img src="../${esc(img.imagen_url)}" alt="preview">
                    ${i === 0 ? '<span class="imc-cover-tag">Portada</span>' : ''}
                    <button type="button" class="image-preview-delete" onclick="deletePackageImage(${parseInt(img.id_imagen, 10)}, this)">&times;</button>
                `;
                container.appendChild(item);
            });
            posterExistente = ordenadas.length ? '../' + ordenadas[0].imagen_url : '';
            actualizarPreview();
        }

        
function deletePackageImage(idImage, element) {
            if (!confirm('¿Estás seguro de eliminar esta imagen?')) return;
            const csrfToken = document.querySelector('input[name="csrf_token"]').value;
            const formData = new FormData();
            formData.append('action', 'eliminar_imagen_paquete');
            formData.append('csrf_token', csrfToken);
            formData.append('id_imagen', idImage);

            fetch('paquetes', { method: 'POST', body: formData })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    element.parentElement.remove();
                    recalcularPosterExistente();
                    loadPackages();
                } else alert(data.message);
            })
            .catch(err => console.error(err));
        }
        let isSubmitting = false;

        function showLoading(message = "Guardando paquete, por favor espere...") {

            console.log("showLoading ejecutado");

            const overlay = document.getElementById("loadingOverlay");

            document.getElementById("loadingMessage").textContent = message;

            overlay.classList.add("show");
        }

        function hideLoading() {

            document.getElementById("loadingOverlay")
                .classList.remove("show");

        }


        function submitPackage() {

            // Evita doble envío
            if (isSubmitting) return;

            const form = document.getElementById('formPackage');
            const btnGuardar = document.getElementById('guardar');

            isSubmitting = true;

            btnGuardar.disabled = true;
            btnGuardar.textContent = "Guardando...";

            showLoading();

            const formData = new FormData(form);
            formData.append('action', 'guardar_paquete');

            fetch('paquetes', {

                method: 'POST',
                body: formData

            })

            .then(response => response.json())

            .then(data => {

                if (data.success) {

                    hideLoading();

                    closePackageModal();

                    loadPackages();

                }
                else{

                    hideLoading();

                    isSubmitting = false;

                    btnGuardar.disabled = false;
                    btnGuardar.textContent = "Guardar Paquete";

                    alert(data.message);

                }

            })

            .catch(error => {

                console.error(error);

                hideLoading();

                isSubmitting = false;

                btnGuardar.disabled = false;
                btnGuardar.textContent = "Guardar Paquete";

                alert("Ocurrió un error al guardar el paquete.");

            });

        }

        function deletePackage(id) {
            if (!confirm('¿Estás seguro de eliminar este paquete?')) return;
            const csrfToken = document.querySelector('input[name="csrf_token"]').value;
            const formData = new FormData();
            formData.append('action', 'eliminar_paquete');
            formData.append('csrf_token', csrfToken);
            formData.append('id_paquete', id);

            fetch('paquetes', { method: 'POST', body: formData })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert(data.message);
                    loadPackages();
                } else alert(data.message);
            })
            .catch(err => console.error(err));
        }

        document.addEventListener('DOMContentLoaded', () => {
            PREFIJOS_FECHA.forEach(poblarSelectoresFecha);
            iniciarPreview();
            loadPackages();
        });
    </script>
</body>
</html>