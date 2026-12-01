<?php

declare(strict_types=1); #modo estricto

class Crud extends Conexion
{

  private $query = "";
  private $tabla;
  private $cuando;
  private $campos = array();
  private $limite;
  private $ObjetoResultante;


  private function resetQuery()
    {
        $this->query = "";
        $this->tabla = "";
        $this->cuando = "";
        $this->campos = array();
        $this->limite = "";
    }

  /**
   *@return Select
   */
    public function select()
    {
        $this->resetQuery(); // 🔧 Limpia antes de armar la nueva consulta
        $this->campos = func_get_args();
        $this->query .= "SELECT " . join(",", $this->campos) . " ";
        return $this;
    }

    public function from($tabla)
    {
        if (!$this->validarNombre($tabla)) {
            throw new Exception("Nombre de tabla inválido.");
        }
        $this->tabla = $tabla;
        $this->query .= " FROM " . $this->tabla;
        return $this;
    }



  /**
   *@return Where
   */
  public function where()
  {
    $this->cuando = func_get_args();
    $this->cuando = join(" AND ", $this->cuando);
    $this->cuando = trim($this->cuando);

    if ($this->cuando != "") {
      $this->query .= " WHERE " . $this->cuando . "";
    }
    return $this;
  }







    public function safe(string $valor): string
    {
        $conn = Conexion::conectar();
        return mysqli_real_escape_string($conn, $valor);
    }

    
    //!ejemplo de uso en lugar de limpiar comandos 
    //$nombre = $crud->safe("Juan Pérez");




  /**
   *@return Order
   */
    public function order()
    {
        $campos_orden = func_get_args();
        $this->query .= " ORDER BY " . join(",", $campos_orden) . " ";
        return $this;
    }


   /**
   *@return Order
   */
    public function groupBy()
    {
        $grupo_orden = func_get_args();
        $this->query .= " GROUP BY " . join(",", $grupo_orden) . " ";
        return $this;
    }


  /**
   *@return InnerJoin
   */
    public function innerjoin($tabla, $condicion_uno, $condicion_dos)
    {       
        $this->query .= " INNER JOIN " . $tabla . " ON " . $condicion_uno . " = " . $condicion_dos . "";
        return $this;
    }

    /**
   *@return leftJoin
   */
    public function leftjoin($tabla, $condicion_uno, $condicion_dos)
    {       
        $this->query .= " LEFT JOIN " . $tabla . " ON " . $condicion_uno . " = " . $condicion_dos . "";
        return $this;
    }

    /**
   *@return RightJoin
   */
    public function rightjoin($tabla, $condicion_uno, $condicion_dos)
    {      
        $this->query .= " RIGHT JOIN " . $tabla . " ON " . $condicion_uno . " = " . $condicion_dos . "";
        return $this;
    }




  /**
   *@return Limit
   */
    public function limit($start, $end = NULL)
    {
        if ($end === NULL) {
        $this->limite = $start;
        } else {
        $this->limite = $start . "," . $end;
        }
        if ($this->limite != "") {
        $this->query .= " LIMIT " . $this->limite . "";
        }
        return $this;
    }





  /**
   *@return Delete
   */
    public function delete()
    {
        $this->resetQuery(); // 🔧 Aquí también
        $this->query = "DELETE ";
        return $this;
    }


  /**
   *@return Update
   */
    public function update($table)
    {
        $this->resetQuery(); // 🔧 Aquí también
        $this->query = "UPDATE {$table} ";
        return $this;
    }


  /**
   *@return Set
   */
    public function set()
    {
        $this->query = str_replace("FROM", " ", $this->query); //Eliminar el from
        $this->campos = func_get_args();
        $this->query .= " SET " . join(",", $this->campos) . " ";
        return $this;
    }


  /**
   *@return Insert
   */
    public function insert($table)
    {
        $this->resetQuery(); // 🔧 Aquí también
        $this->query = "INSERT INTO {$table}";
        return $this;
    }

  /**
   *@return Set
   */
    public function columns()
    {
        $this->campos = func_get_args();
        $this->query .= " ( " . join(",", $this->campos) . " ) ";
        return $this;
    }

   /**
   *@return Set
   */
    public function values()
    {
        $this->campos = func_get_args();
        $this->query .= " VALUES ( " . join(",", $this->campos) . " )";
        return $this;
    }



    /*//!Evitar iyeccion SQL*/
    private function validarNombre($nombre)
    {
        return preg_match('/^[a-zA-Z0-9_]+$/', $nombre);
    }



	/**
     *@return Set
     requiere que se envie la cadena de valores multiples en el siguiente formato
     ('','','','')
    */
    public function Multivalues($values)
    {
        $this->campos = func_get_args();
        $this->query .= " VALUES  " . $values . " ";
        return $this;
    }



  /**
   *@return String
   */
    public function test()
    {
        echo $this->query;
        die();
    }

  /**
   *@return Object
   */
    public function execute(bool $throwOnError = false)
    {
        $conexion = Conexion::conectar();

        $this->ObjetoResultante = mysqli_query($conexion, $this->query);

        if (!$this->ObjetoResultante) {

            $mensaje = "Error SQL: " . mysqli_error($conexion) . " | Consulta: " . $this->query;

            if ($throwOnError) {
                throw new \RuntimeException($mensaje);
            }

            die(
                "<h3>Error SQL</h3>" .
                "<b>Consulta:</b><br>" . $this->query .
                "<br><br><b>Error:</b><br>" . mysqli_error($conexion)
            );
        }

        return $this->ObjetoResultante;
    }

    




  /**
   *@return Array 
   */
    public function listar($mysqlObject)
    {
        $listado = array();
        while ($row = mysqli_fetch_assoc($mysqlObject)) {
        $listado[] = $row;
        }
        //mysqli_free_result($mysqlObject);
        return $listado ?? array();
    }



     /**
     *@return CLEAN
     */
      public function close($mysqlObject)
      {
        mysqli_free_result($mysqlObject);
      }


  /**
   *@return Int 
   */
    public static function lastId(string $fieldName, string $table)
    {
        $sql = "SELECT MAX($fieldName) AS id FROM $table";
        $resultado = mysqli_query(Conexion::conectar(), $sql);
        $row = mysqli_fetch_row($resultado);
        return (int)trim($row[0]) ?? 0;
    }



    /**
     * Permite ejecutar SQL crudo
     * @return Crud
     */
    public function raw(string $sql)
    {
        $this->resetQuery();                // Limpia cualquier query anterior
        $this->query = trim($sql);          // Asigna el SQL completo
        return $this;                       // Permite encadenar execute()
    }

    /*Transacciones*/
    public function begin()
    {     
        mysqli_begin_transaction(Conexion::conectar());
    }

    public function commit()
    {
        mysqli_commit(Conexion::conectar());
    }

    public function rollback()
    {
        mysqli_rollback(Conexion::conectar());
    }

    public function fetch($resultado)
    {
        return mysqli_fetch_assoc($resultado);
    }

    
    /*
    public function __destruct()
    {
        //?cerrar la conexion
        Conexion::desconectar();
    }
    */
   

 }
?>