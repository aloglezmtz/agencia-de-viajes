<?php
declare(strict_types=1);

/**
 * RevistaRepo
 * -----------
 * Capa de acceso a datos del módulo Revista. A diferencia de Crud (que arma
 * SQL por concatenación de strings), esta clase usa exclusivamente sentencias
 * preparadas de mysqli, porque el contenido editorial recibe texto libre
 * tanto del admin como del buscador público.
 *
 * Convención de retorno:
 *  - los métodos "listar*"/"obtener*" devuelven arrays asociativos (o null)
 *  - los métodos "crear*" devuelven el id insertado (int) o null en error
 *  - los métodos "actualizar*"/"eliminar*"/"cambiar*" devuelven bool
 */
class RevistaRepo
{
    private mysqli $db;

    public function __construct()
    {
        $this->db = Conexion::conectar();
    }

    // -----------------------------------------------------------------
    // Helpers internos
    // -----------------------------------------------------------------

    /**
     * Ejecuta SELECT con parámetros y devuelve todas las filas.
     *
     * NOTA: no usamos $stmt->get_result() porque ese método requiere el
     * driver mysqlnd en PHP, y el hosting de producción corre mysqli con
     * el driver clásico (libmysqlclient), donde get_result() no existe
     * ("Call to undefined method mysqli_stmt::get_result()"). En su lugar
     * armamos el arreglo de filas a mano con bind_result(), que sí es
     * compatible con cualquier driver de mysqli.
     */
    private function query(string $sql, string $types = '', array $params = []): array
    {
        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            throw new RuntimeException('Error preparando consulta: ' . $this->db->error);
        }
        if ($types !== '') {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();

        $meta = $stmt->result_metadata();
        if ($meta === false) {
            // La consulta no devuelve result set (no debería pasar en query(),
            // pero por seguridad devolvemos vacío en vez de tronar).
            $stmt->close();
            return [];
        }

        $nombresCampos = [];
        while ($campo = $meta->fetch_field()) {
            $nombresCampos[] = $campo->name;
        }
        $meta->free();

        $fila = [];
        $referencias = [];
        foreach ($nombresCampos as $nombre) {
            $fila[$nombre] = null;
            $referencias[] = &$fila[$nombre];
        }
        call_user_func_array([$stmt, 'bind_result'], $referencias);

        $rows = [];
        while ($stmt->fetch()) {
            $rows[] = array_map(
                static fn($v) => $v,
                $fila
            );
        }

        $stmt->close();
        return $rows;
    }

    /** Ejecuta SELECT y devuelve solo la primera fila (o null). */
    private function queryOne(string $sql, string $types = '', array $params = []): ?array
    {
        $rows = $this->query($sql, $types, $params);
        return $rows[0] ?? null;
    }

    /** Ejecuta INSERT/UPDATE/DELETE. Devuelve el insert_id en INSERT, o true/false. */
    private function exec(string $sql, string $types = '', array $params = [])
    {
        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            throw new RuntimeException('Error preparando consulta: ' . $this->db->error);
        }
        if ($types !== '') {
            $stmt->bind_param($types, ...$params);
        }
        $ok = $stmt->execute();
        $insertId = $stmt->insert_id;
        $stmt->close();
        if (!$ok) {
            return false;
        }
        return $insertId > 0 ? $insertId : true;
    }

    public function generarSlug(string $texto, string $tabla, string $columnaSlug, ?int $ignorarId = null, string $columnaId = 'id'): string
    {
        $base = strtolower(trim($texto));
        $base = preg_replace('/[áàäâ]/u', 'a', $base);
        $base = preg_replace('/[éèëê]/u', 'e', $base);
        $base = preg_replace('/[íìïî]/u', 'i', $base);
        $base = preg_replace('/[óòöô]/u', 'o', $base);
        $base = preg_replace('/[úùüû]/u', 'u', $base);
        $base = preg_replace('/ñ/u', 'n', $base);
        $base = preg_replace('/[^a-z0-9]+/', '-', $base);
        $base = trim($base, '-');
        $base = $base !== '' ? $base : 'item';

        $slug = $base;
        $intento = 1;
        while ($this->slugExiste($slug, $tabla, $columnaSlug, $ignorarId, $columnaId)) {
            $intento++;
            $slug = $base . '-' . $intento;
        }
        return $slug;
    }

    private function slugExiste(string $slug, string $tabla, string $columnaSlug, ?int $ignorarId, string $columnaId): bool
    {
        if (!preg_match('/^[a-z0-9_]+$/', $tabla) || !preg_match('/^[a-z0-9_]+$/', $columnaSlug) || !preg_match('/^[a-z0-9_]+$/', $columnaId)) {
            throw new InvalidArgumentException('Nombre de tabla/columna inválido.');
        }
        $sql = "SELECT 1 FROM `{$tabla}` WHERE `{$columnaSlug}` = ?" . ($ignorarId ? " AND `{$columnaId}` <> ?" : "") . " LIMIT 1";
        if ($ignorarId) {
            $row = $this->queryOne($sql, 'si', [$slug, $ignorarId]);
        } else {
            $row = $this->queryOne($sql, 's', [$slug]);
        }
        return $row !== null;
    }

    // -----------------------------------------------------------------
    // Catálogos (continentes / países / categorías)
    // -----------------------------------------------------------------

    public function listarContinentes(): array
    {
        return $this->query("SELECT * FROM continentes ORDER BY orden ASC, nombre ASC");
    }

    public function listarPaises(): array
    {
        return $this->query(
            "SELECT p.*, c.nombre AS nombre_continente
             FROM paises p
             JOIN continentes c ON c.id_continente = p.id_continente
             ORDER BY c.orden ASC, p.orden ASC, p.nombre ASC"
        );
    }

    public function listarCategorias(): array
    {
        return $this->query("SELECT * FROM revista_categorias ORDER BY orden ASC, nombre ASC");
    }

    // -----------------------------------------------------------------
    // Ediciones
    // -----------------------------------------------------------------

    public function listarEdiciones(): array
    {
        return $this->query(
            "SELECT e.*,
                    (SELECT COUNT(*) FROM revista_articulos a WHERE a.id_edicion = e.id_edicion) AS total_articulos
             FROM revista_ediciones e
             ORDER BY e.numero_edicion DESC"
        );
    }

    public function obtenerEdicion(int $idEdicion): ?array
    {
        return $this->queryOne("SELECT * FROM revista_ediciones WHERE id_edicion = ?", 'i', [$idEdicion]);
    }

    public function obtenerEdicionPorSlug(string $slug): ?array
    {
        return $this->queryOne("SELECT * FROM revista_ediciones WHERE slug = ?", 's', [$slug]);
    }

    /** La edición "activa" para el público: la publicada más reciente, salvo que se pida otra por slug. */
    public function obtenerEdicionPublicaMasReciente(): ?array
    {
        // Auto-promociona ediciones programadas cuya fecha ya llegó.
        $this->exec(
            "UPDATE revista_ediciones SET estatus = 'publicada'
             WHERE estatus = 'programada' AND fecha_publicacion IS NOT NULL AND fecha_publicacion <= NOW()"
        );
        return $this->queryOne(
            "SELECT * FROM revista_ediciones WHERE estatus = 'publicada' ORDER BY numero_edicion DESC LIMIT 1"
        );
    }

    public function crearEdicion(array $d): ?int
    {
        $slug = $this->generarSlug($d['titulo'], 'revista_ediciones', 'slug', null, 'id_edicion');
        $id = $this->exec(
            "INSERT INTO revista_ediciones
                (titulo, volumen, numero_edicion, slug, portada_imagen, tagline, resumen, estatus, fecha_publicacion, orden)
             VALUES (?,?,?,?,?,?,?,?,?,?)",
            'ssissssssi',
            [
                $d['titulo'], $d['volumen'] ?? null, (int)$d['numero_edicion'], $slug,
                $d['portada_imagen'] ?? null, $d['tagline'] ?? null, $d['resumen'] ?? null,
                $d['estatus'] ?? 'borrador', $d['fecha_publicacion'] ?? null, (int)($d['orden'] ?? 0),
            ]
        );
        return is_int($id) ? $id : null;
    }

    public function actualizarEdicion(int $id, array $d): bool
    {
        $slug = $this->generarSlug($d['titulo'], 'revista_ediciones', 'slug', $id, 'id_edicion');
        return (bool)$this->exec(
            "UPDATE revista_ediciones SET
                titulo=?, volumen=?, numero_edicion=?, slug=?, portada_imagen=?,
                tagline=?, resumen=?, estatus=?, fecha_publicacion=?, orden=?
             WHERE id_edicion=?",
            'ssissssssii',
            [
                $d['titulo'], $d['volumen'] ?? null, (int)$d['numero_edicion'], $slug,
                $d['portada_imagen'] ?? null, $d['tagline'] ?? null, $d['resumen'] ?? null,
                $d['estatus'] ?? 'borrador', $d['fecha_publicacion'] ?? null, (int)($d['orden'] ?? 0), $id,
            ]
        );
    }

    public function cambiarEstatusEdicion(int $id, string $estatus): bool
    {
        if (!in_array($estatus, ['borrador', 'programada', 'publicada', 'oculta'], true)) {
            throw new InvalidArgumentException('Estatus inválido.');
        }
        return (bool)$this->exec("UPDATE revista_ediciones SET estatus=? WHERE id_edicion=?", 'si', [$estatus, $id]);
    }

    public function duplicarEdicion(int $idOrigen): ?int
    {
        $original = $this->obtenerEdicion($idOrigen);
        if (!$original) {
            return null;
        }
        $maxRow = $this->queryOne("SELECT MAX(numero_edicion) AS m FROM revista_ediciones");
        $nuevoNumero = (int)($maxRow['m'] ?? 0) + 1;

        $nuevoId = $this->crearEdicion([
            'titulo' => $original['titulo'] . ' (copia)',
            'volumen' => $original['volumen'],
            'numero_edicion' => $nuevoNumero,
            'portada_imagen' => $original['portada_imagen'],
            'tagline' => $original['tagline'],
            'resumen' => $original['resumen'],
            'estatus' => 'borrador',
            'fecha_publicacion' => null,
            'orden' => (int)$original['orden'],
        ]);
        if (!$nuevoId) {
            return null;
        }

        $articulos = $this->listarArticulosPorEdicion($idOrigen, true);
        foreach ($articulos as $art) {
            $nuevoArticuloId = $this->crearArticulo(array_merge($art, [
                'id_edicion' => $nuevoId,
                'estatus' => 'borrador',
            ]));
            if (!$nuevoArticuloId) {
                continue;
            }
            foreach ($this->listarMarcadoresPorArticulo((int)$art['id_articulo']) as $m) {
                $this->crearMarcador(array_merge($m, ['id_articulo' => $nuevoArticuloId]));
            }
            foreach ($this->listarPaquetesDeArticulo((int)$art['id_articulo']) as $p) {
                $this->relacionarPaquete($nuevoArticuloId, (int)$p['id_paquete']);
            }
        }
        return $nuevoId;
    }

    public function eliminarEdicion(int $id): bool
    {
        // ON DELETE CASCADE en revista_articulos se encarga de artículos/marcadores/imágenes.
        return (bool)$this->exec("DELETE FROM revista_ediciones WHERE id_edicion=?", 'i', [$id]);
    }

    // -----------------------------------------------------------------
    // Artículos
    // -----------------------------------------------------------------

    public function listarArticulosPorEdicion(int $idEdicion, bool $incluirOcultos = false): array
    {
        $sql = "SELECT a.*, p.nombre AS nombre_pais, cat.nombre AS nombre_categoria
                FROM revista_articulos a
                LEFT JOIN paises p ON p.id_pais = a.id_pais
                LEFT JOIN revista_categorias cat ON cat.id_categoria = a.id_categoria
                WHERE a.id_edicion = ?";
        if (!$incluirOcultos) {
            $sql .= " AND a.estatus = 'publicado'";
        }
        $sql .= " ORDER BY a.numero_pagina ASC, a.id_articulo ASC";
        return $this->query($sql, 'i', [$idEdicion]);
    }

    public function obtenerArticulo(int $id): ?array
    {
        return $this->queryOne(
            "SELECT a.*, p.nombre AS nombre_pais, c.nombre AS nombre_continente, cat.nombre AS nombre_categoria
             FROM revista_articulos a
             LEFT JOIN paises p ON p.id_pais = a.id_pais
             LEFT JOIN continentes c ON c.id_continente = p.id_continente
             LEFT JOIN revista_categorias cat ON cat.id_categoria = a.id_categoria
             WHERE a.id_articulo = ?",
            'i', [$id]
        );
    }

    /** Artículo completo (para el público): datos + imágenes + marcadores + paquetes. */
    public function obtenerArticuloCompletoPorSlug(string $slug): ?array
    {
        $art = $this->queryOne(
            "SELECT a.*, p.nombre AS nombre_pais, c.nombre AS nombre_continente, c.slug AS slug_continente, cat.nombre AS nombre_categoria
             FROM revista_articulos a
             LEFT JOIN paises p ON p.id_pais = a.id_pais
             LEFT JOIN continentes c ON c.id_continente = p.id_continente
             LEFT JOIN revista_categorias cat ON cat.id_categoria = a.id_categoria
             WHERE a.slug = ? AND a.estatus = 'publicado'",
            's', [$slug]
        );
        if (!$art) {
            return null;
        }
        $idArticulo = (int)$art['id_articulo'];
        $art['imagenes'] = $this->query("SELECT * FROM revista_imagenes WHERE id_articulo=? ORDER BY orden ASC", 'i', [$idArticulo]);
        $art['marcadores'] = $this->listarMarcadoresPorArticulo($idArticulo);
        $art['paquetes'] = $this->listarPaquetesDeArticulo($idArticulo);

        // Navegación anterior/siguiente dentro de la misma edición.
        $art['anterior'] = $this->queryOne(
            "SELECT slug, titulo FROM revista_articulos
             WHERE id_edicion=? AND estatus='publicado' AND numero_pagina < ?
             ORDER BY numero_pagina DESC LIMIT 1",
            'ii', [(int)$art['id_edicion'], (int)$art['numero_pagina']]
        );
        $art['siguiente'] = $this->queryOne(
            "SELECT slug, titulo FROM revista_articulos
             WHERE id_edicion=? AND estatus='publicado' AND numero_pagina > ?
             ORDER BY numero_pagina ASC LIMIT 1",
            'ii', [(int)$art['id_edicion'], (int)$art['numero_pagina']]
        );
        return $art;
    }

    public function crearArticulo(array $d): ?int
    {
        $slug = $this->generarSlug($d['titulo'], 'revista_articulos', 'slug', null, 'id_articulo');
        $id = $this->exec(
            "INSERT INTO revista_articulos
                (id_edicion, id_pais, id_categoria, kicker, titulo, subtitulo, slug, coordenadas,
                 imagen_principal, contenido, pie_editorial, autor, numero_pagina, destacado, estatus)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)",
            'iiisssssssssiis',
            [
                $d['id_edicion'], $d['id_pais'] ?? null, $d['id_categoria'] ?? null,
                $d['kicker'] ?? null, $d['titulo'], $d['subtitulo'] ?? null, $slug,
                $d['coordenadas'] ?? null, $d['imagen_principal'], $d['contenido'],
                $d['pie_editorial'] ?? null, $d['autor'] ?? null,
                (int)($d['numero_pagina'] ?? 0), (int)($d['destacado'] ?? 0), $d['estatus'] ?? 'borrador',
            ]
        );
        return is_int($id) ? $id : null;
    }

    public function actualizarArticulo(int $id, array $d): bool
    {
        $slug = $this->generarSlug($d['titulo'], 'revista_articulos', 'slug', $id, 'id_articulo');
        return (bool)$this->exec(
            "UPDATE revista_articulos SET
                id_pais=?, id_categoria=?, kicker=?, titulo=?, subtitulo=?, slug=?, coordenadas=?,
                imagen_principal=?, contenido=?, pie_editorial=?, autor=?, numero_pagina=?, destacado=?, estatus=?
             WHERE id_articulo=?",
            'iisssssssssiisi',
            [
                $d['id_pais'] ?? null, $d['id_categoria'] ?? null, $d['kicker'] ?? null,
                $d['titulo'], $d['subtitulo'] ?? null, $slug, $d['coordenadas'] ?? null,
                $d['imagen_principal'], $d['contenido'], $d['pie_editorial'] ?? null, $d['autor'] ?? null,
                (int)($d['numero_pagina'] ?? 0), (int)($d['destacado'] ?? 0), $d['estatus'] ?? 'borrador', $id,
            ]
        );
    }

    public function eliminarArticulo(int $id): bool
    {
        return (bool)$this->exec("DELETE FROM revista_articulos WHERE id_articulo=?", 'i', [$id]);
    }

    /** Reordena páginas en lote: $orden = [id_articulo => numero_pagina, ...] */
    public function reordenarPaginas(array $orden): bool
    {
        foreach ($orden as $idArticulo => $numeroPagina) {
            $this->exec("UPDATE revista_articulos SET numero_pagina=? WHERE id_articulo=?", 'ii', [(int)$numeroPagina, (int)$idArticulo]);
        }
        return true;
    }

    // -----------------------------------------------------------------
    // Imágenes de galería
    // -----------------------------------------------------------------

    public function agregarImagen(int $idArticulo, string $url, ?string $alt = null, int $orden = 0): ?int
    {
        $id = $this->exec(
            "INSERT INTO revista_imagenes (id_articulo, url, alt_text, orden) VALUES (?,?,?,?)",
            'issi', [$idArticulo, $url, $alt, $orden]
        );
        return is_int($id) ? $id : null;
    }

    public function eliminarImagen(int $idImagen): bool
    {
        return (bool)$this->exec("DELETE FROM revista_imagenes WHERE id_imagen=?", 'i', [$idImagen]);
    }

    // -----------------------------------------------------------------
    // Marcadores
    // -----------------------------------------------------------------

    public function listarMarcadoresPorArticulo(int $idArticulo): array
    {
        return $this->query(
            "SELECT m.*, pq.nombre_paquete
             FROM revista_marcadores m
             LEFT JOIN paquetes pq ON pq.id_paquete = m.id_paquete
             WHERE m.id_articulo = ? ORDER BY m.orden ASC, m.id_marcador ASC",
            'i', [$idArticulo]
        );
    }

    public function crearMarcador(array $d): ?int
    {
        $id = $this->exec(
            "INSERT INTO revista_marcadores
                (id_articulo, id_imagen, pos_x, pos_y, tipo, titulo, subtitulo, descripcion, id_paquete, orden)
             VALUES (?,?,?,?,?,?,?,?,?,?)",
            'iiddsssssi',
            [
                $d['id_articulo'], $d['id_imagen'] ?? null, (float)$d['pos_x'], (float)$d['pos_y'],
                $d['tipo'] ?? 'experiencia', $d['titulo'], $d['subtitulo'] ?? null,
                $d['descripcion'] ?? null, $d['id_paquete'] ?? null, (int)($d['orden'] ?? 0),
            ]
        );
        return is_int($id) ? $id : null;
    }

    public function actualizarMarcador(int $id, array $d): bool
    {
        return (bool)$this->exec(
            "UPDATE revista_marcadores SET
                pos_x=?, pos_y=?, tipo=?, titulo=?, subtitulo=?, descripcion=?, id_paquete=?, orden=?
             WHERE id_marcador=?",
            'ddssssiii',
            [
                (float)$d['pos_x'], (float)$d['pos_y'], $d['tipo'] ?? 'experiencia', $d['titulo'],
                $d['subtitulo'] ?? null, $d['descripcion'] ?? null, $d['id_paquete'] ?? null,
                (int)($d['orden'] ?? 0), $id,
            ]
        );
    }

    public function eliminarMarcador(int $id): bool
    {
        return (bool)$this->exec("DELETE FROM revista_marcadores WHERE id_marcador=?", 'i', [$id]);
    }

    // -----------------------------------------------------------------
    // Relación con paquetes existentes
    // -----------------------------------------------------------------

    public function listarPaquetesDeArticulo(int $idArticulo): array
    {
        return $this->query(
            "SELECT pq.id_paquete, pq.nombre_paquete, pq.precio, rap.orden,
                    (SELECT imagen_url FROM paquetes_imagenes WHERE id_paquete = pq.id_paquete ORDER BY id_imagen ASC LIMIT 1) AS imagen_preview
             FROM revista_articulo_paquetes rap
             JOIN paquetes pq ON pq.id_paquete = rap.id_paquete
             WHERE rap.id_articulo = ? ORDER BY rap.orden ASC",
            'i', [$idArticulo]
        );
    }

    public function relacionarPaquete(int $idArticulo, int $idPaquete, int $orden = 0): bool
    {
        return (bool)$this->exec(
            "INSERT INTO revista_articulo_paquetes (id_articulo, id_paquete, orden) VALUES (?,?,?)
             ON DUPLICATE KEY UPDATE orden = VALUES(orden)",
            'iii', [$idArticulo, $idPaquete, $orden]
        );
    }

    public function quitarPaquete(int $idArticulo, int $idPaquete): bool
    {
        return (bool)$this->exec(
            "DELETE FROM revista_articulo_paquetes WHERE id_articulo=? AND id_paquete=?",
            'ii', [$idArticulo, $idPaquete]
        );
    }

    /** Buscador de paquetes existentes para el selector del admin (por nombre). */
    public function buscarPaquetesDisponibles(string $termino, int $limite = 15): array
    {
        $like = '%' . $termino . '%';
        return $this->query(
            "SELECT id_paquete, nombre_paquete FROM paquetes WHERE nombre_paquete LIKE ? ORDER BY nombre_paquete ASC LIMIT ?",
            'si', [$like, $limite]
        );
    }

    // -----------------------------------------------------------------
    // Índice público (continentes → países → artículos publicados)
    // -----------------------------------------------------------------

    public function obtenerIndicePublico(int $idEdicion): array
    {
        $filas = $this->query(
            "SELECT c.id_continente, c.nombre AS continente, c.slug AS slug_continente,
                    p.id_pais, p.nombre AS pais,
                    a.slug AS slug_articulo, a.titulo, a.numero_pagina
             FROM revista_articulos a
             JOIN paises p ON p.id_pais = a.id_pais
             JOIN continentes c ON c.id_continente = p.id_continente
             WHERE a.id_edicion = ? AND a.estatus = 'publicado'
             ORDER BY c.orden ASC, p.orden ASC, a.numero_pagina ASC",
            'i', [$idEdicion]
        );

        $arbol = [];
        foreach ($filas as $f) {
            $cId = $f['id_continente'];
            if (!isset($arbol[$cId])) {
                $arbol[$cId] = ['nombre' => $f['continente'], 'slug' => $f['slug_continente'], 'articulos' => []];
            }
            $arbol[$cId]['articulos'][] = [
                'pais' => $f['pais'],
                'titulo' => $f['titulo'],
                'slug' => $f['slug_articulo'],
                'numero_pagina' => (int)$f['numero_pagina'],
            ];
        }
        return array_values($arbol);
    }

    // -----------------------------------------------------------------
    // Búsqueda
    // -----------------------------------------------------------------

    public function buscarArticulos(string $termino, int $idEdicion, int $limite = 20): array
    {
        $like = '%' . $termino . '%';
        return $this->query(
            "SELECT slug, titulo, subtitulo, kicker, imagen_principal
             FROM revista_articulos
             WHERE id_edicion = ? AND estatus = 'publicado'
               AND (titulo LIKE ? OR subtitulo LIKE ? OR contenido LIKE ?)
             ORDER BY numero_pagina ASC LIMIT ?",
            'isssi', [$idEdicion, $like, $like, $like, $limite]
        );
    }
}