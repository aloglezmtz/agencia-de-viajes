<?php
declare(strict_types=1);

class Conexion
{
    private static $conexion = null;

    public static function conectar()
    {
        if (self::$conexion === null) {
            // database está definida en configuracion.inc.php
            $db = database;
            self::$conexion = mysqli_connect(
                $db['server'],
                $db['user'],
                $db['password'],
                $db['db']
            );

            if (!self::$conexion) {
                die("Error de conexión a la base de datos: " . mysqli_connect_error());
            }

            mysqli_set_charset(self::$conexion, "utf8");
        }
        return self::$conexion;
    }

    public static function desconectar()
    {
        if (self::$conexion !== null) {
            mysqli_close(self::$conexion);
            self::$conexion = null;
        }
    }
}
