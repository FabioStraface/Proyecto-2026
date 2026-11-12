<?php

require_once("conexion.model.php");

class PersonajeModel{

    /* ============================================================
       TODOS LOS PERSONAJES
       Un SELECT para el roster del picker (emoji + stats base).
       ============================================================ */
    public static function mdlSacarTodos()
    {
        $conexion = Conexion::conectar();
        $consulta = $conexion->query("SELECT id, nombre, emoji, fuerza, agilidad, inteligencia FROM personaje ORDER BY id ASC");
        $registros = $consulta->fetchAll(PDO::FETCH_ASSOC);

        return $registros;
    }

}
