<?php
declare(strict_types=1);
require_once __DIR__ . '/../core/configuracion.inc.php';
require_once __DIR__ .'/../admin/test_revista.php';


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {

    if (!Helper::validar_csrf($_POST['csrf_token'] ?? '')) {
        echo json_encode([
            'success' => false,
            'message' => 'Token inválido'
        ]);
        exit;
    }

    header('Content-Type: application/json');

    $action = $_POST['action'] ?? '';

    switch ($action) {
        // ...
    }
}

class RevistaEdiciones
{
    private $crud;

    public function __construct()
    {
        $this->crud = new Crud();
    }

    /** Lista ediciones, opcionalmente filtradas por estatus. */
    public function listar($estatus = null)
    {
        $this->crud->select("*")
            ->from("revista_ediciones");

        if ($estatus !== null && $estatus !== '') {
            $this->crud->where("estatus = '" . $estatus . "'");
        }

        $resultado = $this->crud
            ->order("fecha_publicacion DESC", "id_edicion DESC")
            ->execute();

        return $this->crud->listar($resultado);
    }

    public function obtener($id_edicion)
    {
        $resultado = $this->crud
            ->select("*")
            ->from("revista_ediciones")
            ->where("id_edicion = " . (int)$id_edicion)
            ->execute();

        return $this->crud->fetch($resultado);
    }

    public function crear($datos)
    {
        $this->crud->insert("revista_ediciones")
            ->columns(
                "titulo",
                "subtitulo",
                "descripcion",
                "portada",
                "color_principal",
                "tipografia",
                "animacion",
                "fecha_publicacion",
                "estatus"
            )
            ->values(
                $datos['titulo'],
                $datos['subtitulo'],
                $datos['descripcion'],
                $datos['portada'],
                $datos['color_principal'],
                $datos['tipografia'],
                $datos['animacion'],
                $datos['fecha_publicacion'],
                $datos['estatus']
            )
            ->execute();

        return Crud::lastId("id_edicion", "revista_ediciones");
    }

    public function actualizar($id_edicion, $datos)
    {
        $this->crud->update("revista_ediciones")
            ->set(
                "titulo = '" . $datos['titulo'] . "'",
                "subtitulo = '" . $datos['subtitulo'] . "'",
                "descripcion = '" . $datos['descripcion'] . "'",
                "portada = '" . $datos['portada'] . "'",
                "color_principal = '" . $datos['color_principal'] . "'",
                "tipografia = '" . $datos['tipografia'] . "'",
                "animacion = '" . $datos['animacion'] . "'",
                "fecha_publicacion = '" . $datos['fecha_publicacion'] . "'",
                "estatus = '" . $datos['estatus'] . "'"
            )
            ->where("id_edicion = " . (int)$id_edicion)
            ->execute();

        return true;
    }

    /** ON DELETE CASCADE en revista_paginas limpia páginas, galería y puntos. */
    public function eliminar($id_edicion)
    {
        $this->crud->delete()
            ->from("revista_ediciones")
            ->where("id_edicion = " . (int)$id_edicion)
            ->execute();

        return true;
    }

    private function qv($valor): string
    {
        if ($valor === null || $valor === '') return "NULL";
        return "'" . $this->crud->safe((string)$valor) . "'";
    }
}

// ============================================================
// PÁGINAS
// ============================================================
class RevistaPaginas
{
    private Crud $crud;

    public function __construct()
    {
        $this->crud = new Crud();
    }

    /** Columnas del paquete relacionado, reutilizadas sin duplicar datos. */
    private const CAMPOS_PAQUETE = [
        "paquetes.titulo AS paquete_titulo",
        "paquetes.precio AS paquete_precio",
        "paquetes.precio_oferta AS paquete_precio_oferta",
        "paquetes.duracion_dias AS paquete_duracion_dias",
        "paquetes.duracion_noches AS paquete_duracion_noches",
        "paquetes.destino AS paquete_destino",
        "paquetes.imagen_url AS paquete_imagen",
    ];

    /**
     * Páginas de una edición, en orden, con el número de página
     * calculado dinámicamente (1, 2, 3...) — nunca se guarda en BD
     * para que no se desincronice al reordenar.
     */
    public function listarPorEdicion(int $id_edicion, bool $soloActivas = false): array
    {
        $campos = array_merge(["revista_paginas.*"], self::CAMPOS_PAQUETE);
        $this->crud->select(...$campos)
            ->from("revista_paginas")
            ->leftjoin("paquetes", "revista_paginas.id_paquete", "paquetes.id_paquete");

        $condiciones = ["revista_paginas.id_edicion = {$id_edicion}"];
        if ($soloActivas) {
            $condiciones[] = "revista_paginas.estatus = 'Activo'";
        }
        $this->crud->where(...$condiciones);

        $res = $this->crud->order("revista_paginas.orden ASC")->execute();
        $paginas = $this->crud->listar($res);

        foreach ($paginas as $i => &$pagina) {
            $pagina['numero_pagina'] = $i + 1;
        }
        return $paginas;
    }

    public function obtener(int $id_pagina): ?array
    {
        $campos = array_merge(["revista_paginas.*"], self::CAMPOS_PAQUETE);
        $res = $this->crud->select(...$campos)
            ->from("revista_paginas")
            ->leftjoin("paquetes", "revista_paginas.id_paquete", "paquetes.id_paquete")
            ->where("revista_paginas.id_pagina = {$id_pagina}")
            ->execute();
        $pagina = $this->crud->fetch($res);
        return $pagina ?: null;
    }

    /** Página + su galería + sus puntos interactivos, lista para el lector público. */
    public function obtenerCompleta(int $id_pagina): ?array
    {
        $pagina = $this->obtener($id_pagina);
        if (!$pagina) return null;
        $pagina['galeria']   = (new RevistaImagenes())->listarPorPagina($id_pagina);
        $pagina['hotspots']  = (new RevistaPuntos())->listarPorPagina($id_pagina);
        return $pagina;
    }

    public function siguienteOrden(int $id_edicion): int
    {
        $res = $this->crud->select("MAX(orden) AS maximo")
            ->from("revista_paginas")
            ->where("id_edicion = {$id_edicion}")
            ->execute();
        $fila = $this->crud->fetch($res);
        return (int)($fila['maximo'] ?? 0) + 1;
    }

    public function crear(array $d): int
    {
        $orden = $d['orden'] ?? $this->siguienteOrden((int)$d['id_edicion']);
        $this->crud->insert("revista_paginas")
            ->columns(
                "id_edicion", "id_paquete", "orden", "titulo", "subtitulo", "descripcion",
                "imagen_principal", "tipo_diseno", "destacada", "mostrar_en_indice",
                "mostrar_boton", "mostrar_galeria", "mostrar_hotspots", "estatus"
            )
            ->values(
                (int)$d['id_edicion'],
                $this->qvInt($d['id_paquete'] ?? null),
                (int)$orden,
                $this->qv($d['titulo']),
                $this->qv($d['subtitulo'] ?? null),
                $this->qv($d['descripcion'] ?? null),
                $this->qv($d['imagen_principal'] ?? null),
                $this->qv($d['tipo_diseno'] ?? 'imagen_izquierda'),
                (int)($d['destacada'] ?? 0),
                (int)($d['mostrar_en_indice'] ?? 1),
                (int)($d['mostrar_boton'] ?? 1),
                (int)($d['mostrar_galeria'] ?? 1),
                (int)($d['mostrar_hotspots'] ?? 1),
                $this->qv($d['estatus'] ?? 'Activo')
            )->execute();
        return Crud::lastId("id_pagina", "revista_paginas");
    }

    public function actualizar(int $id_pagina, array $d): bool
    {
        $this->crud->update("revista_paginas")
            ->set(
                "id_paquete = " . $this->qvInt($d['id_paquete'] ?? null),
                "titulo = " . $this->qv($d['titulo']),
                "subtitulo = " . $this->qv($d['subtitulo'] ?? null),
                "descripcion = " . $this->qv($d['descripcion'] ?? null),
                "imagen_principal = " . $this->qv($d['imagen_principal'] ?? null),
                "tipo_diseno = " . $this->qv($d['tipo_diseno'] ?? 'imagen_izquierda'),
                "destacada = " . (int)($d['destacada'] ?? 0),
                "mostrar_en_indice = " . (int)($d['mostrar_en_indice'] ?? 1),
                "mostrar_boton = " . (int)($d['mostrar_boton'] ?? 1),
                "mostrar_galeria = " . (int)($d['mostrar_galeria'] ?? 1),
                "mostrar_hotspots = " . (int)($d['mostrar_hotspots'] ?? 1),
                "estatus = " . $this->qv($d['estatus'] ?? 'Activo')
            )
            ->where("id_pagina = {$id_pagina}")
            ->execute();
        return true;
    }

    public function eliminar(int $id_pagina): bool
    {
        $this->crud->delete()->from("revista_paginas")->where("id_pagina = {$id_pagina}")->execute();
        return true;
    }

    /** Reordena páginas. Recibe [id_pagina => nuevo_orden, ...]. */
    public function reordenar(array $orden_por_id): bool
    {
        foreach ($orden_por_id as $id_pagina => $orden) {
            $this->crud->update("revista_paginas")
                ->set("orden = " . (int)$orden)
                ->where("id_pagina = " . (int)$id_pagina)
                ->execute();
        }
        return true;
    }

    private function qv($valor): string
    {
        if ($valor === null || $valor === '') return "NULL";
        return "'" . $this->crud->safe((string)$valor) . "'";
    }

    private function qvInt($valor): string
    {
        return ($valor === null || $valor === '') ? "NULL" : (string)(int)$valor;
    }
}

// ============================================================
// GALERÍA DE IMÁGENES
// ============================================================
class RevistaImagenes
{
    private Crud $crud;

    public function __construct()
    {
        $this->crud = new Crud();
    }

    public function listarPorPagina(int $id_pagina): array
    {
        $res = $this->crud->select("*")
            ->from("revista_imagenes")
            ->where("id_pagina = {$id_pagina}")
            ->order("orden ASC")
            ->execute();
        return $this->crud->listar($res);
    }

    public function siguienteOrden(int $id_pagina): int
    {
        $res = $this->crud->select("MAX(orden) AS maximo")
            ->from("revista_imagenes")
            ->where("id_pagina = {$id_pagina}")
            ->execute();
        $fila = $this->crud->fetch($res);
        return (int)($fila['maximo'] ?? 0) + 1;
    }

    public function crear(array $d): int
    {
        $orden = $d['orden'] ?? $this->siguienteOrden((int)$d['id_pagina']);
        $this->crud->insert("revista_imagenes")
            ->columns("id_pagina", "imagen_url", "titulo", "descripcion", "orden")
            ->values(
                (int)$d['id_pagina'],
                $this->qv($d['imagen_url']),
                $this->qv($d['titulo'] ?? null),
                $this->qv($d['descripcion'] ?? null),
                (int)$orden
            )->execute();
        return Crud::lastId("id_imagen", "revista_imagenes");
    }

    public function eliminar(int $id_imagen): bool
    {
        $this->crud->delete()->from("revista_imagenes")->where("id_imagen = {$id_imagen}")->execute();
        return true;
    }

    /** Reordena imágenes. Recibe [id_imagen => nuevo_orden, ...]. */
    public function reordenar(array $orden_por_id): bool
    {
        foreach ($orden_por_id as $id_imagen => $orden) {
            $this->crud->update("revista_imagenes")
                ->set("orden = " . (int)$orden)
                ->where("id_imagen = " . (int)$id_imagen)
                ->execute();
        }
        return true;
    }

    private function qv($valor): string
    {
        if ($valor === null || $valor === '') return "NULL";
        return "'" . $this->crud->safe((string)$valor) . "'";
    }
}

// ============================================================
// PUNTOS INTERACTIVOS (hotspots)
// ============================================================
class RevistaPuntos
{
    private Crud $crud;

    public function __construct()
    {
        $this->crud = new Crud();
    }

    public function listarPorPagina(int $id_pagina): array
    {
        $res = $this->crud->select("*")
            ->from("revista_puntos")
            ->where("id_pagina = {$id_pagina}")
            ->order("orden ASC")
            ->execute();
        return $this->crud->listar($res);
    }

    public function crear(array $d): int
    {
        $this->crud->insert("revista_puntos")
            ->columns("id_pagina", "titulo", "descripcion", "tipo", "posicion_x", "posicion_y", "icono", "orden")
            ->values(
                (int)$d['id_pagina'],
                $this->qv($d['titulo'] ?? null),
                $this->qv($d['descripcion'] ?? null),
                $this->qv($d['tipo'] ?? 'otro'),
                (float)$d['posicion_x'],
                (float)$d['posicion_y'],
                $this->qv($d['icono'] ?? null),
                (int)($d['orden'] ?? 1)
            )->execute();
        return Crud::lastId("id_punto", "revista_puntos");
    }

    public function actualizar(int $id_punto, array $d): bool
    {
        $this->crud->update("revista_puntos")
            ->set(
                "titulo = " . $this->qv($d['titulo'] ?? null),
                "descripcion = " . $this->qv($d['descripcion'] ?? null),
                "tipo = " . $this->qv($d['tipo'] ?? 'otro'),
                "posicion_x = " . (float)$d['posicion_x'],
                "posicion_y = " . (float)$d['posicion_y'],
                "icono = " . $this->qv($d['icono'] ?? null)
            )
            ->where("id_punto = {$id_punto}")
            ->execute();
        return true;
    }

    public function eliminar(int $id_punto): bool
    {
        $this->crud->delete()->from("revista_puntos")->where("id_punto = {$id_punto}")->execute();
        return true;
    }

    private function qv($valor): string
    {
        if ($valor === null || $valor === '') return "NULL";
        return "'" . $this->crud->safe((string)$valor) . "'";
    }
}
