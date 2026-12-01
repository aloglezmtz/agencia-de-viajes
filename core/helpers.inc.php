<?php
    // 1. Autoloader de Traits a velocidad luz y a prueba de fallos
    function autoload_traits($traitName)
    {
        // Metemos __DIR__ directo aquí para que nunca se pierda la ruta
        $ruta_base = __DIR__ . '/Traits/';
        
        // Opción A: Buscar en minúsculas (ej: auth.trait.inc.php)
        $ruta_minusculas = $ruta_base . strtolower($traitName) . '.trait.inc.php';
        
        // Opción B: Buscar tal cual viene el nombre (ej: Auth.trait.inc.php)
        $ruta_normal = $ruta_base . $traitName . '.trait.inc.php';

        // Validamos cuál de los dos existe y lo cargamos
        if(file_exists($ruta_minusculas)){
            require_once $ruta_minusculas;
        } else if (file_exists($ruta_normal)) {
            require_once $ruta_normal;
        }
    }
    spl_autoload_register('autoload_traits');

    // 2. Incluir clase de manipulación de Imagen con ruta absoluta
    $ruta_upload = __DIR__ . '/class.upload.php';
    if(file_exists($ruta_upload)){
        require_once $ruta_upload;
    }

    class Helper
    {
         use Auth;
         use Security;
         use DateParse;
         use Strings;
         use matriz;
    

        public function __construct(){}


        public function __destruct(){}

        /**
        * subir una Imagen Redimensionada
        */
        public static function subir_imagen($file)
        {
            $handle = new \Verot\Upload\Upload($file);//$_FILES['image_field']
            if ($handle->uploaded) 
            {     
              /**NOMBRE QUE SE DARA A LA IMAGEN */  
              $handle->file_new_name_body   =  uniqid("img_").date("Ymdis"); //'image_resized';
    
              $handle->image_resize         = true;
              $handle->image_x              = 500;
              $handle->image_ratio_y        = true;
              $handle->image_convert         = 'png';//opcional para conversiòn
              $handle->no_script = false; //convierte los script en archivos de texto
    
    
              $handle->process('./assets/upload/');
              if ($handle->processed) 
              {
                echo 'Imagen redimensionada';                     
    
                $handle->clean();
              }
              else
              {
                echo 'error : ' . $handle->error;
              }
            }
        }


        /**
         *@return int
        */
        public static function verificar_recuperacion($correo): int
        {
            $crud = new Crud();
            $resultado = $crud->select("codigo_recuperacion ")->from(" usuarios")->where("correo='{$correo}'")->execute();
            $lista = $crud->listar($resultado);
            $codigo = $lista[0]['codigo_recuperacion'] ?? "";
            if ($codigo != "") //si contiene un codigo de recuperacion validar
            {
                return 1;
            } 
            else 
            {
                return 0;
            }
        }

        /**
         * Valida que el token CSRF sea correcto
         */
        public static function validar_csrf() {
            if (session_status() === PHP_SESSION_NONE) { session_start(); }
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $token_post = $_POST['csrf_token'] ?? '';
                $token_session = $_SESSION['csrf_token'] ?? '';
                
                if (empty($token_post) || $token_post !== $token_session) {
                    header('HTTP/1.1 403 Forbidden');
                    $isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';
                    
                    if ($isAjax) {
                        die(json_encode(['error' => true, 'mensaje' => 'Error de seguridad (CSRF).']));
                    } else {
                        // Debugging info inside the alert
                        $debug_info = "Post: " . ($token_post ? "YES" : "NO") . ", Session: " . ($token_session ? "YES" : "NO") . ", Match: " . ($token_post === $token_session ? "YES" : "NO");
                        echo '<script>
                            alert("Error de seguridad: Tu sesión caducó o el token es inválido. Por favor, intenta de nuevo. (' . $debug_info . ')");
                            window.location.href = window.location.pathname;
                        </script>';
                        die();
                    }
                }
            }
        }

        /**
         * Retorna la ruta correcta de una imagen, sea de Cloudflare R2 (URL absoluta) o local (ruta relativa)
         *
         * @param string $path Ruta de la imagen guardada en BD
         * @param string $relativePrefix Prefijo para rutas relativas locales (ej: '..')
         * @return string
         */
        public static function obtener_ruta_imagen($path, $relativePrefix = '..')
        {
            if (empty($path)) {
                return '';
            }
            if (strpos($path, 'http') === 0) {
                return $path;
            }
            return rtrim($relativePrefix, '/') . '/' . ltrim($path, '/');
        }
        
        public static function tiene_acceso_modulo(string $modulo_solicitado): bool
        {
            if (session_status() === PHP_SESSION_NONE) { session_start(); }
            if (($_SESSION['tipo'] ?? '') !== 'cliente') {
                return true;
            }
            if ($_SESSION['es_dueno_agencia'] ?? false) {
                return true;
            }
            
            $permitidos = explode(',', $_SESSION['modulos_permitidos'] ?? '');
            return in_array($modulo_solicitado, $permitidos);
        }

        public static function validar_acceso_modulo(string $modulo_solicitado)
        {
            if (!self::tiene_acceso_modulo($modulo_solicitado)) {
                echo "<script>
                alert('Acceso Denegado: No tienes privilegios para ingresar a este módulo.');
                window.location='./dashboard_client';
                </script>";
                exit();
            }
        }

    }
?>