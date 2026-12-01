<?php

declare(strict_types=1);

trait Auth
{

    /**
     *@return array
     */
    public function obtener_privilegios(int $id_rol): array
    {
        $crud = new Crud();
        $resultado = $crud->select(" id_modulo,permisos ")->from("privilegios")->where(" id_rol='{$id_rol}' ")->execute();
        return $crud->listar($resultado);
    }


    /**
     * Login de usuario y registro de acceso
     * @return int 1 = Éxito, 0 = Credenciales incorrectas, 2 = Usuario inactivo
     */
    public function login(string $user, string $password): int
    {
        $crud = new Crud();
        $user_safe = $crud->safe($user);
        
        $resultado = $crud->select("*")
                          ->from("usuarios")
                          ->where("correo = '{$user_safe}'")
                          ->execute();
                          
        $lista = $crud->listar($resultado);
        
        if (empty($lista)) {
            return 0; // Usuario no encontrado
        }
        
        $usuario = $lista[0];
        
       
        // Verificar contraseña usando hash seguro
        $password_correcta = password_verify($password, $usuario['password']);
        
        if (!$password_correcta) {
            return 0; // Contraseña incorrecta
        }
        
        // Verificar estatus del usuario 
        if ($usuario['estatus'] !== '1') {
            return 2; // Usuario inactivo
        }
        
        // Registrar el acceso en la base de datos
        $ip = Helper::getIp();
        $browser = Helper::getBrowser();
        $so = Helper::getSo();
        $id_usuario = (int)$usuario['id_usuario'];
        
        $crud_insert = new Crud();
        $crud_insert->insert("registro_de_accesos")
                    ->columns("id_usuario", "ip", "navegador", "so")
                    ->values("'{$id_usuario}'", "'{$ip}'", "'{$browser}'", "'{$so}'")
                    ->execute();
        
        // Iniciar variables de sesión
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        $_SESSION['seguro'] = 'permitido';
        $_SESSION['id_usuario'] = $id_usuario;
        $_SESSION['nombre'] = $usuario['nombres'] . ' ' . $usuario['apellidos'];
        $_SESSION['correo'] = $usuario['correo'];
        $_SESSION['tipo'] = 'admin'; // Valor requerido por el trait de seguridad
        
        return 1; // Éxito
    }


    /**
     *@return array
     */
    public function obtener_usuarios(): array
    {
        $crud = new Crud();
        $resultado = $crud->select(" id_usuario_xpc,CONCAT(nombres,' ',apellidos) as nombre ")
            ->from("usuarios")
            ->where("tipo = 'Admin'", "correo <> 'correo@example.com' && correo <> 'correo@example.com' && correo <> 'correo@example.com' AND id_usuario_xpc <> ''")
            ->execute();
        return $crud->listar($resultado);
    }
}
