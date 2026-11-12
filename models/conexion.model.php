<?php
  
  class Conexion{
    public static function conectar()
    {
        try {
            /* utf8mb4: los emoji de personaje son 4 bytes; utf8 los pintaba como ? */
            $dns = "mysql:host=localhost;dbname=torneos;charset=utf8mb4";
            $conexion = new PDO($dns, "root", "");
            $conexion->exec("SET NAMES utf8mb4");
        } catch (PDOException $e) 
        {
            echo $e->getMessage();
            exit;
        }
        return $conexion;
    }
}