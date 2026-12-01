<?php

  /**
  *security
  */
  Trait Security
  {


      public static $token;
      public static $cadena;
      public static $ids_oficinas;

      public function __construct()
      {
          //security
          self::$token="";
          self::$cadena="";
          self::$ids_oficinas="";
      }

      /**
      *@return string //generar un token
      */
      public static function generate_token(int $longitud):string
      {
         $hash=uniqid("tk_");
         $cadena_de_seleccion = "@ABCDEFGHIJKLMNOPQRSTUVWXYZ@1234567890@abcdefghijklmnopqrstuvwxyz$";
         for($i=0;$i<$longitud;$i++)
         {
            self::$token.=substr($cadena_de_seleccion,rand(0,66),1);//obtenemos un caracter aleatorio DE LA POSICION 0 A LA 66 durante un for lONGITUD de veces
         }
         self::$token=$hash.self::$token;
         return self::$token;
      }

	
		

      /**
      *@return string
      */
      public static function encode_jwt(string $correo,string $nombre,string $rol,string $id_usuario):string
      {
        // base64 codifica el encabezado json
        $arr = array('alg' => 'HS256', 'typ' => 'JWT');
        $arr2 = json_encode($arr);
        $encoded_header = base64_encode($arr2);

        // base64 codifica la carga útil json
        $arr3 = array('name' => $nombre, 'email' => $correo,'userId'=>$id_usuario,'roleId'=>$rol);
        $arr33 = json_encode($arr3);
        $encoded_payload = base64_encode($arr33);

        $header_payload = $encoded_header . '.' . $encoded_payload;

        // ✅ Vinculado a configuracion.inc.php
        $secret_key = security['jwt_key'];

        // Creando la firma
        $signature = base64_encode(hash_hmac('sha256', $header_payload, $secret_key, true));

        // Creando el token JWT
        $jwt_token = $header_payload . '.' . $signature;

        return $jwt_token;   
      }


      /**
      *@return mixed
      */
      public static function decode_jwt(string $token)
      {
       $recievedJwt = $token;

       // ✅ Vinculado a configuracion.inc.php
       $secret_key = security['jwt_key'];

       $jwt_values = explode('.', $recievedJwt);
       
       if(count($jwt_values) !== 3) return null; // Prevenir errores si mandan un token roto

       $recieved_signature = $jwt_values[2];
       $recievedHeaderAndPayload = $jwt_values[0] . '.' . $jwt_values[1];
       $datos_codificados=$jwt_values[1];

       $resultedsignature = base64_encode(hash_hmac('sha256', $recievedHeaderAndPayload, $secret_key, true));

       if($resultedsignature === $recieved_signature)
       {
           return base64_decode($datos_codificados);
       }
       else
       {
           return null;
       }
      }



     /**
      * @return string limpiar cadena usando el driver de MySQLi
      */
      public static function escapar_cadena(string $cadena){
        self::$cadena = trim($cadena);
        
     
        // 2. Escapas de forma 100% segura
        self::$cadena = mysqli_real_escape_string(Conexion::conectar(), self::$cadena);
        
        return self::$cadena;
      }


      /**
      *@return string //retorna la Ip del Visitante
      */
      public static function getIp()
      {
        $ipaddress = '';
        if (getenv('HTTP_CLIENT_IP'))
            $ipaddress = getenv('HTTP_CLIENT_IP');
        else if(getenv('HTTP_X_FORWARDED_FOR'))
            $ipaddress = getenv('HTTP_X_FORWARDED_FOR');
        else if(getenv('HTTP_X_FORWARDED'))
            $ipaddress = getenv('HTTP_X_FORWARDED');
        else if(getenv('HTTP_FORWARDED_FOR'))
            $ipaddress = getenv('HTTP_FORWARDED_FOR');
        else if(getenv('HTTP_FORWARDED'))
           $ipaddress = getenv('HTTP_FORWARDED');
        else if(getenv('REMOTE_ADDR'))
            $ipaddress = getenv('REMOTE_ADDR');
        else
            $ipaddress = 'UNKNOWN';
        return $ipaddress;
      }



      /**
      *@return string //return operate system
      */
      public static function getSo()
      {
        if ( isset( $_SERVER ) ) {
            $user_agent = $_SERVER['HTTP_USER_AGENT']??"undefined";
        } else {
            global $HTTP_SERVER_VARS;
            if ( isset( $HTTP_SERVER_VARS ) ) {
                $user_agent = $HTTP_SERVER_VARS['HTTP_USER_AGENT'];
            } else {
                global $HTTP_USER_AGENT;
                $user_agent = $HTTP_USER_AGENT;
            }
        }
        //echo $user_agent;
        $os_array =  array(
                    '/windows nt 10/i'      =>  'Windows 10',
                    '/windows nt 6.3/i'     =>  'Windows 8.1',
                    '/windows nt 6.2/i'     =>  'Windows 8',
                    '/windows nt 6.1/i'     =>  'Windows 7',
                    '/windows nt 6.0/i'     =>  'Windows Vista',
                    '/windows nt 5.2/i'     =>  'Windows Server 2003/XP x64',
                    '/windows nt 5.1/i'     =>  'Windows XP',
                    '/windows xp/i'         =>  'Windows XP',
                    '/windows nt 5.0/i'     =>  'Windows 2000',
                    '/windows me/i'         =>  'Windows ME',
                    '/win98/i'              =>  'Windows 98',
                    '/win95/i'              =>  'Windows 95',
                    '/win16/i'              =>  'Windows 3.11',
                    '/macintosh|mac os x/i' =>  'Mac OS X',
                    '/mac_powerpc/i'        =>  'Mac OS 9',
                    '/linux/i'              =>  'Linux',
                    '/ubuntu/i'             =>  'Ubuntu',
                    '/iphone/i'             =>  'iPhone',
                    '/ipod/i'               =>  'iPod',
                    '/ipad/i'               =>  'iPad',
                    '/android/i'            =>  'Android',
                    '/blackberry/i'         =>  'BlackBerry',
                    '/webos/i'              =>  'Mobile'
                  );
                  $os_platform = "Unknown OS Platform";
                  foreach ($os_array as $regex => $value) {
                      if (preg_match($regex, $user_agent)) {
                          $os_platform = $value;
                      }
                  }
                  return $os_platform;
      }//get so



      /**
      *@return string Return Navegator
      */
      public static function getBrowser()
      {
        if ( isset( $_SERVER ) ) {
            $user_agent = $_SERVER['HTTP_USER_AGENT'];
        } else {
            global $HTTP_SERVER_VARS;
            if ( isset( $HTTP_SERVER_VARS ) ) {
                $user_agent = $HTTP_SERVER_VARS['HTTP_USER_AGENT']??"undefined";
            } else {
                global $HTTP_USER_AGENT;
                $user_agent = $HTTP_USER_AGENT;
            }
        }
        $browser_array = array(
                            '/msie/i'       =>  'Internet Explorer',
                            '/firefox/i'    =>  'Firefox',
                            '/safari/i'     =>  'Safari',
                            '/chrome/i'     =>  'Chrome',
                            '/edge/i'       =>  'Edge',
                            '/opera/i'      =>  'Opera',
                            '/netscape/i'   =>  'Netscape',
                            '/maxthon/i'    =>  'Maxthon',
                            '/konqueror/i'  =>  'Konqueror',
                            '/mobile/i'     =>  'Handheld Browser'
                          );
        $browser = "Unknown Browser";
        foreach ($browser_array as $regex => $value) {
            if (preg_match($regex, $user_agent)) {
                $browser = $value;
            }
        }
        return $browser;
      }



	   public static function validar_session()
      {
        if($_SESSION['seguro']!="permitido")
        {
            session_destroy();
            echo "<script>javascript:history.back(1)</script>";exit;
        } 
      }


      
    public static function validar_admin() {
        if(($_SESSION['seguro'] ?? '') != "permitido" || !in_array($_SESSION['tipo'] ?? '', ['admin', 'admin_ecosistema'])) {
            // DEBUG TEMPORAL: Borrar después de probar
            // echo "Fallo de seguridad. Seguro: ".($_SESSION['seguro']??'N/A')." Tipo: ".($_SESSION['tipo']??'N/A'); exit;

            session_destroy();
            header("HTTP/1.1 403 Forbidden");
            header("Location: login"); 
            exit;
        }
    }

      
	  
	  
	  /**
     * Genera o recupera un token CSRF único para la sesión
     */
    public static function get_csrf_token() {
        if (session_status() === PHP_SESSION_NONE) { session_start(); }
        
        if (empty($_SESSION['csrf_token'])) {
            // Generamos un token aleatorio seguro de 32 bytes
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    /**
     * Cifrado Simétrico AES-256-CBC
     * Útil para guardar API Keys u otros datos sensibles en BD
     */
    public static function encrypt_data(string $data): string {
        $key = security['jwt_key'];
        $iv_length = openssl_cipher_iv_length('aes-256-cbc');
        $iv = openssl_random_pseudo_bytes($iv_length);
        $encrypted = openssl_encrypt($data, 'aes-256-cbc', $key, 0, $iv);
        return base64_encode($iv . $encrypted);
    }

    /**
     * Descifrado Simétrico AES-256-CBC
     */
    public static function decrypt_data(string $data): ?string {
        $key = security['jwt_key'];
        $decoded = base64_decode($data);
        $iv_length = openssl_cipher_iv_length('aes-256-cbc');
        $iv = substr($decoded, 0, $iv_length);
        $encrypted = substr($decoded, $iv_length);
        $decrypted = openssl_decrypt($encrypted, 'aes-256-cbc', $key, 0, $iv);
        return $decrypted !== false ? $decrypted : null;
    }
	  
	  
	  
	  
	  
	  

  }



	



  #addslashes escapa caracteres maliciosos
  #strip_tags() Retira las etiquetas HTML y PHP de un string
  #trim() Elimina los espacios en blanco
  #mb_strtolower — Convierte una cadena de caracteres a minúsculas
  #ucwords — Convierte a mayúsculas el primer caracter de cada palabra de una cadena

 ?>
