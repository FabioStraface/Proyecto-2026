<?php

class PersonajeController{

    /* Roster en memoria: una consulta por peticion, no por caja del cuadro */
    private static $roster = null;

    /* ============================================================
       ROSTER (emoji + stats base)
       Clave = id. Lo usan el picker JS y los iconos PHP del cuadro.
       ============================================================ */
    public static function ctrSacarRoster()
    {
        if (self::$roster !== null) 
        {
            return self::$roster;
        }

        $filas = PersonajeModel::mdlSacarTodos();
        $roster = array();
        foreach ($filas as $fila) 
        {
            $id = (int) $fila['id'];
            $roster[$id] = array(
                "id" => $id,
                "nombre" => $fila['nombre'],
                "emoji" => $fila['emoji'],
                "fuerza" => (int) $fila['fuerza'],
                "agilidad" => (int) $fila['agilidad'],
                "inteligencia" => (int) $fila['inteligencia']
            );
        }

        self::$roster = $roster;
        return self::$roster;
    }

    /* ============================================================
       JSON PARA EL JS
       Lista plana para pintar el CSS una sola vez.
       ============================================================ */
    public static function ctrSacarRosterJson()
    {
        return json_encode(array_values(self::ctrSacarRoster()), JSON_UNESCAPED_UNICODE);
    }

}
