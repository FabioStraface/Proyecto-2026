<?php

class Conexion {

    /* Una sola conexion por peticion: cada query reutiliza el mismo PDO. */
    private static $pdo = null;

    public static function conectar()
    {
        if (self::$pdo instanceof PDO)
        {
            return self::$pdo;
        }

        try
        {
            /* charset en el DSN: no hace falta SET NAMES en cada connect. */
            $dns = "mysql:host=localhost;dbname=torneos;charset=utf8mb4";
            self::$pdo = new PDO($dns, "root", "");
            self::$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_SILENT);
        }
        catch (PDOException $e)
        {
            echo $e->getMessage();
            exit;
        }

        return self::$pdo;
    }
}
