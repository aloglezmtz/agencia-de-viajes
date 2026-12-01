<?php
  declare(strict_types=1);#modo estricto


  /**
  *Parsing of dates
  */
  trait DateParse
  {

        public static $fecha_actual;
        public static $ultimoDiaMes;
        public static $numero_del_dia;
        public static $hora_actual;
        public static $fecha;
        public static $dia_semana;
        public static $nombre_mes;
        public static $nombre_dia;


        public function __construct()
        {
            self::$fecha_actual="";
            self::$ultimoDiaMes="";
            self::$numero_del_dia=1;
            self::$hora_actual="";
            self::$fecha="";
            self::$dia_semana=0;
            self::$nombre_mes="";
            self::$nombre_dia="";
        }


        /**
        *@return String
        */
        public static function formatear_fecha(string $fecha):string
        {
          return strtoupper(strftime(" %e-%B-%Y ", strtotime($fecha)));
        }


       /**
       *@return INT
   		 * Obtenemos el Ultimo dia del Mes, obtiene el numero del ultimo dia del mes seleccionado
   		 */
   		 public static function obtener_ultimo_dia_mes(int $mes,int $ano):int
   		 {
   			self::$ultimoDiaMes=(int)date("d",(mktime(0,0,0,$mes+1,1,$ano)-1));
   			return (int)self::$ultimoDiaMes;
   		 }


       /**
       *@return String
       */
       #devolver el nombre del dia de fecha dada
       #Ejemplo de llamada -> nombre_del_dia(date('2018-03-22'))
       public static function nombre_del_dia($fecha)
       {
          $fechats = strtotime($fecha);
         //el parametro w en la funcion date indica que queremos el dia de la semana
         //lo devuelve en numero 0 domingo, 1 lunes,....
         switch (date('w', $fechats)){
           case 0: return "Domingo"; break;
           case 1: return "Lunes"; break;
           case 2: return "Martes"; break;
           case 3: return "Miercoles"; break;
           case 4: return "Jueves"; break;
           case 5: return "Viernes"; break;
           case 6: return "Sabado"; break;
         }
       }


      /**
      *@return INT
      */
       #devolver el numero de dias del mes dado
 		   #requiere de numero del mes y el año a tratar
 		   #ejemplo de llamada -> numero_de_dias_del_mes(2,2018)
 		  public static function numero_de_dias_del_mes(int $n_mes,int $ano):int
 		  {
 			  //date('t', $fechats) //otra forma
 			  self::$numero_del_dia=cal_days_in_month(CAL_GREGORIAN, $n_mes, $ano);
 			  return self::$numero_del_dia;
 		  }


      /**
      *@return INT
      */
      #Metodo para regresar la diferencia numerica entre dos fechas
			public static function diferencia_fechas($date1, $date2)
			{
			   $datetime1 = date_create($date1);
			   $datetime2 = date_create($date2);
			   $interval = date_diff($datetime1, $datetime2);
			   return $interval->format('%a');
			}


      /**
      *@return STRING
      */
      #retornar Hora actual formato 24 hrs para Imagen
		  public static function hora_actual_imagen():string
		  {
  			self::$hora_actual=date("H-i-s");
  			return self::$hora_actual;
		  }


     /**
     *@return STRING
     */
      #retornar Hora actual formato 24 hrs
     #--------------------------------------------------------------------------------------------------------------------------------
     public static function hora_actual():string
     {
       self::$hora_actual=date("H:i:s");
       return self::$hora_actual;
     }


     /**
     *@return STRING
     */
     #retornar restarle dias a una fecha
     #Recive como primer parametro la fecha, y segundo parametro el numero de dias a restar
    public static function restar_dias(string $fecha,int $num_dias):String
    {
      self::$fecha=date("Y-m-d", strtotime("{$fecha} - {$num_dias} days"));
      return self::$fecha;
    }


    /**
    *@return STRING
    */
    #retornar sumarle dias a una fecha
    #Recive como primer parametro la fecha, y segundo parametro el numero de dias a sumar
    public static function sumar_dias(string $fecha,int $num_dias):string
    {
    self::$fecha=date("Y-m-d", strtotime("{$fecha} + {$num_dias} days"));
    return self::$fecha;
    }


    /**
    *@return INT
    */
    # Obtenemos el dia de la semana del primer dia
    # Devuelve 0 para domingo, 6 para sabado
    public static function dia_semana(int $mes,int $ano):int
    {
      self::$dia_semana=date("w",mktime(0,0,0,$mes,1,$ano))+7;
      return self::$dia_semana;
    }

    /**
    *@return STRING
    */
    #retornar Nombre del dia seleccionado formato fecha completa";
    public static function obtener_nombre_mes($fecha):string
    {
      $mes = array('01'=>'Enero','02'=>'Febrero','03'=>'Marzo','04'=>'Abril','05'=>'Mayo','06'=>'Junio','07'=>'Julio','08'=>'Agosto','09'=>'Septiembre','10'=>'Octubre','11'=>'Noviembre','12'=>'Diciembre');

      self::$nombre_mes=$mes[$fecha[5].$fecha[6]];
      return self::$nombre_mes;
    }


    /**
    *@return STRING
    */
    #retornar Nombre del dia seleccionado formato texto";
    public static function obtener_nombre_dia($fecha):string
    {
      $dias = array('LUNES','MARTES','MIERCOLES','JUEVES','VIERNES','SABADO','DOMINGO');
      return  $dias[date('N', strtotime($fecha)) - 1];
      //return self::$nombre_dia;
    }


    /**
    *@return STRING
    */
    #retornar Fecha actual
    public static function fecha_actual():String
    {
       return date("Y-m-d");
    }


	/**
     * @return STRING
     * retorna la Nueva fecha 
    */
    public static function sumar_meses(string $fecha,int $meses):string
    {
      $fecha_nueva = date_create($fecha);
      date_add($fecha_nueva, date_interval_create_from_date_string($meses." months"));
      return date_format($fecha_nueva,"Y-m-d");
    }
	
	
    #que dia cae el proximo sabado
    //$d=strtotime("next Saturday");
    //echo date("Y-m-d h:i:sa", $d) . "<br>";


    #que dia cae mañana
    //$d=strtotime("tomorrow");//mañana
    //echo date("Y-m-d h:i:s a", $d) . "<br>";


    #que dia cae dentro de tres meses
    //$d=strtotime("+3 Months");
    //echo date("Y-m-d h:i:sa", $d) . "<br>";


  }
?>
