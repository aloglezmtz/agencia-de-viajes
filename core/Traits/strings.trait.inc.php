<?php



  trait Strings
  {

    public static $cadena_mayuscula;
    public static $cadena_cortada;
    public static $cadena;
    public static $numero_limpio;

    public function __construct()
    {
      self::$cadena_mayuscula="";
      self::$cadena_cortada="";
      self::$cadena="";
      self::$numero_limpio=0;
    }

      /**
      *@return Strind //quitar los espacios entre caracteres
      */
      public static function Quitar_Espacios($cadena)
      {
        return preg_replace(['/\s+/','/^\s|\s$/'],[' ',''], $cadena);
      }



      public static function remplazar_numeros($cadena)
      {
          // Borra todos los números del 0 al 9 y los guiones en una sola línea
          return preg_replace('/[0-9\-]+/', '', $cadena);
      }



      public static function convertirAbase64($direccion_archivo)
      {       
          // ruta del archivo que quieres convertir
          $ruta_archivo = $direccion_archivo;//'ruta/de/tu/archivo/archivo.pdf';          
          // lee el archivo en un string
          $archivo = file_get_contents($ruta_archivo);          
          // convierte el archivo en base64
          $archivo_en_base64 = base64_encode($archivo);          
          // muestra el archivo en base64
          return $archivo_en_base64;
        
      }



      /**
      * @return STRING
      */
      public static function limpiar_cadena(string $cadena):string
      {
        // 1. Limpiamos espacios, evitamos XSS y etiquetas
        self::$cadena = htmlspecialchars(strip_tags(trim($cadena)), ENT_QUOTES, 'UTF-8');
        
        // 2. Escapamos seguro para la BD (mandando la variable que sí tiene el texto)
        return mysqli_real_escape_string(Conexion::conectar(), self::$cadena);       
      }

      /**
      * @return string
      */
      public static function limpiar_nombre_propio(string $cadena): string
      {
        // 1. Limpiamos etiquetas, a minúsculas y capitalizamos la primera letra
        self::$cadena = trim(ucwords(mb_strtolower(htmlentities(strip_tags($cadena))))); 
        
        // 2. Escapamos seguro para la BD (Sin addslashes para evitar dobles barras)
        return mysqli_real_escape_string(Conexion::conectar(), self::$cadena);     
      }




      /**
      *@return STRING
      */
      public static function limpiar_pass(string $cadena):string
      {       
        // Le pasamos directamente la variable $cadena que viene en la función
        return mysqli_real_escape_string(Conexion::conectar(), $cadena);     
      }



          /**
     * @return String
     */
    public static function limpiar_url(string $cadena): string
    {      
        self::$cadena = trim(addslashes(htmlentities(filter_var($cadena, FILTER_SANITIZE_URL))));
        return self::$cadena = mysqli_real_escape_string(Conexion::conectar(), self::$cadena);     
    }

    /**
     * @return String
     */
    public static function limpiar_flotante(float $numero): float
    {    
      self::$numero_limpio = trim(filter_var($numero, FILTER_VALIDATE_FLOAT));
      return (float)self::$numero_limpio;
    }

    /**
     * @return String
     */
    public static function limpiar_entero(int $numero): int
    {
      self::$numero_limpio = trim(filter_var($numero, FILTER_SANITIZE_NUMBER_INT));	
      return (int)self::$numero_limpio;
    }


    

    /**
     * @return String
     */
    public static function limpiar_comandos(string $cadena): string
    {     
        //! Eliminar etiquetas HTML y scripts  strip_tags       
        //! Convertir entidades HTML (evita XSS)  htmlentities
        $cadena = str_ireplace(";", "", $cadena); //Eliminar ;
        $cadena = str_ireplace("`", "", $cadena); //Eliminar Comillas Invertidas
        $cadena = str_ireplace("SELECT", "", $cadena); //Eliminar Palabras Peligrosas
        $cadena = str_ireplace("DELETE", "", $cadena); //Eliminar Palabras Peligrosas
        $cadena = str_ireplace("DROP", "", $cadena); //Eliminar Palabras Peligrosas
        $cadena = str_ireplace("SHOW", "", $cadena); //Eliminar Palabras Peligrosas
        $cadena = str_ireplace("TABLE", "", $cadena); //Eliminar Palabras Peligrosas
        $cadena = str_ireplace("FROM", "", $cadena); //Eliminar Palabras Peligrosas
        $cadena = str_ireplace("TRUNCATE", "", $cadena); //Eliminar Palabras Peligrosas   
        $cadena = str_ireplace("EVAL()", "", $cadena); //Eliminar Palabras Peligrosas     
        self::$cadena = trim(htmlentities($cadena)); 
        return self::$cadena;
    }



    /**
     * @return String
     */
    public static function validar_ip(string $ip): string
    {
      $ip=trim($ip);
      //si es ip valida
      if(filter_var($ip, FILTER_VALIDATE_IP)){
        self::$cadena = $ip;
      }
      else{
        self::$cadena = "no-ip";
      }    
      return self::$cadena;
    }



    /**
    * @return String
    */
    public static function validar_mail(string $mail): string
    {
      $mail=trim($mail);
      //si es ip valida
      if(filter_var($mail, FILTER_VALIDATE_EMAIL)){
        self::$cadena = $mail;
      }
      else{
        self::$cadena = "no-mail";
      }    
      return self::$cadena;
    }
     

    /**
    *@return STRING
    */
    #retornar una cadena convertida a mayusculas;
    public static function converir_a_mayusculas(string $cadena):string
    {
     self::$cadena_mayuscula=strtoupper($cadena);
     return self::$cadena_mayuscula;
    }



		/**
		*@return STRING
    *Comvierte cadenba a minusculas sin que afecten las acentuaciones
		*/
		public function convertir_a_minusculas(string $cadena){
	     return mb_strtolower($cadena);
		}



    /**
    *@return STRING
    *contar numero de palabras
    */
    function contarPalabras(string $cadena)
    {
      return str_word_count($cadena);
    }



    /**
    *@return STRING
    *comprimir el tamaño de las cadenas de texto
    */
    public function comprimirCadena(string $cadena)
    {
      return gzcompress($cadena);
    }


    /**
    *@return STRING
    *comprimir el tamaño de las cadenas de texto
    */
    public function descomprimirCadena(string $cadena)
    {
      return gzuncompress($cadena);
    }


    /**
    *@return STRING
    */
    #cortar cadena hasta la cantidad dada
    #Requiere dos parametros
    #$cadena=texto que se va recortar
    #$cantidad = limite de caracteres que mostrara
    public static function cortar_cadena($cadena,$cantidad)
    {
      self::$cadena_cortada = substr($cadena,0,$cantidad);
      return self::$cadena_cortada;
    }


    /**
    *@return STRING
    */
    #consultar los ultimos caracteres de tarjeta de credito
    #$cadena=texto que se va recortar
    #$cantidad = el numero de digitos a mostrar apartir de del ultimo caracter #negativo Obligatorio
    #Ejemplo para tarjetas de credfito -> :mostrar_los_ultimos_caracteres("1745 8819 3321 7580",-4)
    public static function mostrar_los_ultimos_caracteres(string $cadena,int $cantidad):string
    {
      if($cantidad<0)
      {
        return substr($cadena,$cantidad);
      }
      else
      {
        return "La Cantidad tiene que ser De Valor Negativo";
      }
    }



    /**
    *@return STRING
    *OBTENER LA EXTENSION DE UNA IMAGEN
    */
    public static function obtener_extension_image(string $nombre_imagen):string
    {
      $cadena=self::mostrar_los_ultimos_caracteres($nombre_imagen,-5);
      $ext="";

      $pos = strpos($cadena, "jpg");
      if ($pos !== false) {
        $ext=".jpg";
      }
      $pos = strpos($cadena, "JPG");
      if ($pos !== false) {
        $ext=".JPG";
      }
      $pos = strpos($cadena, "jpeg");
      if ($pos !== false) {
        $ext=".jpeg";
      }
      $pos = strpos($cadena, "JPEG");
      if ($pos !== false) {
        $ext=".JPEG";
      }
      $pos = strpos($cadena, "png");
      if ($pos !== false) {
        $ext=".png";
      }
      $pos = strpos($cadena, "PNG");
      if ($pos !== false) {
        $ext=".PNG";
      }
      $pos = strpos($cadena, "gif");
      if ($pos !== false) {
        $ext=".gif";
      }
      $pos = strpos($cadena, "GIF");
      if ($pos !== false) {
        $ext=".GIF";
      }
      $pos = strpos($cadena, "PDF");
      if ($pos !== false) {
        $ext=".pdf";
      }
      $pos = strpos($cadena, "pdf");
      if ($pos !== false) {
        $ext=".pdf";
      }

      return $ext;
    }


    
    public static function basico($numero) {
        $valor = array ('un','dos','tres','cuatro','cinco','seis','siete','ocho',
        'nueve','diez','once','doce','trece','catorce','quince','dieciseis','diecisiete','dieciocho','diecinueve','veinte','veintiuno ','vientidos ','veintitrés ', 'veinticuatro','veinticinco',
        'veintiséis','veintisiete','veintiocho','veintinueve');
        return $valor[$numero - 1];
    }
      
    public static function decenas($n) {
        $decenas = array (30=>'treinta',40=>'cuarenta',50=>'cincuenta',60=>'sesenta',
        70=>'setenta',80=>'ochenta',90=>'noventa');

        if( $n <= 29) return self::basico($n);
        $x = $n % 10;
        if ( $x == 0 ) {
        return $decenas[$n];
        } else return $decenas[$n - $x].' y '. self::basico($x);
    }
      
    public static function centenas($n) {
        $cientos = array (100 =>'cien',200 =>'doscientos',300=>'trecientos',
        400=>'cuatrocientos', 500=>'quinientos',600=>'seiscientos',
        700=>'setecientos',800=>'ochocientos', 900 =>'novecientos');

        if( $n >= 100) 
        {
            if ( $n % 100 == 0 ) {
                return $cientos[$n];
            } 
            else 
            {
                $u = (int) substr($n,0,1);
                $d = (int) substr($n,1,2);
                return (($u == 1)?'ciento':$cientos[$u*100]).' '.self::decenas($d);
            }
        } 
        else 
        return self::decenas($n);
    }
      
    public static function miles($n) 
    {
        if($n > 999) 
        {
            if( $n == 1000) { return 'mil';}
            else 
            {
                $l = strlen($n);
                $c = (int)substr($n,0,$l-3);
                $x = (int)substr($n,-3);
                if($c == 1) {$cadena = 'mil '.self::centenas($x);}
                else if($x != 0) {$cadena = self::centenas($c).' mil '.self::centenas($x);}
                else $cadena = self::centenas($c). ' mil';
                return $cadena;
            }
        } 
        else 
        {
            return self::centenas($n);
        }
    }
      
    public static function millones($n) 
    {
        if($n == 1000000) {return 'un millón';}
        else 
        {
            $l = strlen($n);
            $c = (int)substr($n,0,$l-6);
            $x = (int)substr($n,-6);
            if($c == 1) 
            {
                $cadena = ' millón ';
            } 
            else 
            {
                $cadena = ' millones ';
            }
            return self::miles($c).$cadena.(($x > 0)?self::miles($x):'');
        }
    }
          
    public static function convertir_numeros_letras($n)
    {
        $n=number_format($n,2,".","");
        //$n=str_replace(",",".",$n);
        
        $long=strlen($n);
        $decimales="";
        $cantidad_sin_decimales="";

        $puntos=0;
        for($i=0;$i<$long;$i++)
        {
            if($n[$i]!="." && $puntos<=0)
            {
                $cantidad_sin_decimales.=$n[$i];
            }
            
            if($n[$i]==".")
            {
                $puntos++;
            }
                if($n[$i]!="." && $puntos>0)
                {
                    $decimales.=$n[$i];;
                }
            
            
        }

            $texto=0;
            $n=$cantidad_sin_decimales;//entera
            switch (true) 
            {
                case ( $n >= 1 && $n <= 29) : $texto= self::basico($n); break;
                case ( $n >= 30 && $n < 100) : $texto= self::decenas($n); break;
                case ( $n >= 100 && $n < 1000) : $texto= self::centenas($n); break;
                case ($n >= 1000 && $n <= 999999): $texto= self::miles($n); break;
                case ($n >= 1000000): $texto= self::millones($n);
            }
            echo mb_strtoupper($texto."  ".self::decimales($decimales));
    }
      
      
    public static function decimales($decimales)
    {
        $decimales=round($decimales);
                    
        //unidades
        $unidad_centavos = array (1 =>'un ',2 =>'dos ',3=>'tres ',
        4=>'cuatro ', 5=>'cinco ',6=>'seis ',
        7=>'siete ',8=>'ocho ', 9 =>'nueve ');

        $centenas_centavos = array (1 =>'diez ',2 =>'veinte ',3=>'treinta ',
        4=>'cuarenta ', 5=>'cincuenta ',6=>'sesenta ',
        7=>'setenta ',8=>'ochenta ', 9 =>'noventa ', 10 =>'cien ');

        $con="";
        if($decimales>0)
        {
          $con="con ";
        }

        if($decimales<9){
            return $unidad_centavos[$decimales];
        }   
        else if($decimales>10)
        {
            $dec=floor($decimales/10);

            $rest=$decimales-($dec*10);
            if($rest>0)
            {
                $rest= "y ".$unidad_centavos[$rest];
            }

            return "{$con}".$centenas_centavos[$dec]." ".$rest." centavos ";
        }   
    }

    
    /*Funcion mejorada*/
    public static function convertir_pesos_a_letras($cantidad) 
    {
      $unidades = array('', 'UN ', 'DOS ', 'TRES ', 'CUATRO ', 'CINCO ', 'SEIS ', 'SIETE ', 'OCHO ', 'NUEVE ', 'DIEZ ', 'ONCE ', 'DOCE ', 'TRECE ', 'CATORCE ', 'QUINCE ', 'DIECISEIS ', 'DIECISIETE ', 'DIECIOCHO ', 'DIECINUEVE ');
      $decenas = array('', 'VEINTI', 'TREINTA Y ', 'CUARENTA Y ', 'CINCUENTA Y ', 'SESENTA Y ', 'SETENTA Y ', 'OCHENTA Y ', 'NOVENTA Y ');
      $centenas = array('', 'CIENTO ', 'DOSCIENTOS ', 'TRESCIENTOS ', 'CUATROCIENTOS ', 'QUINIENTOS ', 'SEISCIENTOS ', 'SETECIENTOS ', 'OCHOCIENTOS ', 'NOVECIENTOS ');
    
      $cantidad_entera = intval($cantidad);
      $centavos = intval(($cantidad - $cantidad_entera) * 100);
    
      $resultado = "";
    
      if ($cantidad_entera == 0) {
      $resultado .= "CERO ";
      }
    
      if ($cantidad_entera >= 1000000) {
      $millones = intval($cantidad_entera / 1000000);
      $cantidad_entera -= $millones * 1000000;
      $resultado .= self::convertir_pesos_a_letras($millones) . "MILLONES ";
      }
    
      if ($cantidad_entera >= 1000) {
      $miles = intval($cantidad_entera / 1000);
      $cantidad_entera -= $miles * 1000;      
      $resultado .= ($miles == 1) ? "MIL " : self::convertir_pesos_a_letras($miles) . "MIL ";
      }
    
      if ($cantidad_entera >= 100) {
      $cientos = intval($cantidad_entera / 100);
      $cantidad_entera -= $cientos * 100;
      $resultado .= $centenas[$cientos];
      }
    
      if ($cantidad_entera >= 20) {
      $decena = intval($cantidad_entera / 10);
      $cantidad_entera -= $decena * 10;
      $resultado .= $decenas[$decena];
      }
    
      if ($cantidad_entera > 0) {
      $resultado .= $unidades[$cantidad_entera];
      }
    
      if ($centavos > 0) {
      $resultado .= "CON " . $centavos . "/100";
      }
    
      return trim($resultado);
    }
      
    

		public static function identificar_tipo_archivo_de_un_blob_y_rerornar_elemento($ruta_Archivo)
	    {
			$imageType = exif_imagetype($ruta_Archivo);
			switch ($imageType) 
			{
				case IMAGETYPE_JPEG:
					$base64="data:image/jpg;base64,".Helper::convertirAbase64($ruta_Archivo);                    
					return '<img class="img-thumbnail" src='.$base64.'>';
				break;
				case IMAGETYPE_PNG:
					$base64="data:image/png;base64,".Helper::convertirAbase64($ruta_Archivo);
					return '<img class="img-thumbnail" src='.$base64.'>';
				break;
				case IMAGETYPE_GIF:
					$base64="data:image/gif;base64,".Helper::convertirAbase64($ruta_Archivo);
					return '<img class="img-thumbnail" src='.$base64.'>';
				break;
				case 'application/pdf':
					$base64="data:application/pdf;base64,".Helper::convertirAbase64($ruta_Archivo);                    
					?>
																																	
					<?php
					return '<embed src="'.$base64.'" type="application/pdf" width="400px" height="600px" />    ';
				break;
				default:
				 return '';
				break;
			}
	    }


  }
 ?>
