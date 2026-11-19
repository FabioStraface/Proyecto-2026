<?php
  
require_once("conexion.model.php");

class RegionModel {

    /* Cache de la peticion: hay pocas regiones y se piden muchas veces. */
    private static $todas = null;
    private static $porId = null;

    /* Carga el listado una vez y arma el mapa por id. */
    private static function mdlCargarRegiones($tabla)
    {
        if (self::$todas !== null)
        {
            return;
        }
        if ($tabla !== "region")
        {
            $tabla = "region";
        }
        $conexion = Conexion::conectar();
        $consulta = $conexion->query("SELECT * FROM ".$tabla);
        self::$todas = $consulta ? $consulta->fetchAll(PDO::FETCH_ASSOC) : array();
        self::$porId = array();
        foreach (self::$todas as $fila)
        {
            self::$porId[(int) $fila["id"]] = $fila;
        }
    }

    public static function mdlSacarRegion($tabla, $id)/*Sacar registros mediante el id*/
    {
        self::mdlCargarRegiones($tabla);
        $id = (int) $id;
        if (!isset(self::$porId[$id]))
        {
            return false;
        }

        return self::$porId[$id];
    }

    public static function mdlSacarRegiones($tabla)
    {
        self::mdlCargarRegiones($tabla);

        return self::$todas;
    }

}