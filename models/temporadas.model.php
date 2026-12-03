<?php

require_once("conexion.model.php");

class TemporadaModel {

    /* ============================================================
       JUGADORES HUMANOS (sin NPC)
       Una sola fila por nick. Sirve para aplicar el recuento
       de puntos al cerrar la temporada.
       ============================================================ */
    static public function mdlSacarJugadoresHumanos()
    {
        $conexion = Conexion::conectar();
        $consulta = $conexion->query("SELECT * FROM jugador
            WHERE usuario NOT LIKE 'NPC%' AND LOWER(apellidos) <> 'npc'
            ORDER BY id ASC");

        return $consulta->fetchAll(PDO::FETCH_ASSOC);
    }

    /* ============================================================
       ¿YA SE CERRO ESA TEMPORADA EN RANKING?
       Si hay filas, el recuento ya se publico y no se repite.
       ============================================================ */
    static public function mdlExisteTemporada($temporada)
    {
        $conexion = Conexion::conectar();
        $sentencia = $conexion->prepare("SELECT id FROM ranking WHERE temporada = ? LIMIT 1");
        $sentencia->execute(array((int) $temporada));

        return (bool) $sentencia->fetch();
    }

    /* ============================================================
       TEMPORADAS PUBLICADAS EN LA TABLA RANKING
       Para el selector de la pagina de rankings.
       ============================================================ */
    static public function mdlSacarTemporadas()
    {
        $conexion = Conexion::conectar();
        $consulta = $conexion->query("SELECT DISTINCT temporada FROM ranking ORDER BY temporada ASC");

        return $consulta->fetchAll(PDO::FETCH_COLUMN);
    }

    /* ============================================================
       GUARDAR UNA FILA DEL RANKING AL CERRAR EL CICLO
       puntuacion ya lleva el recuento (+/- de las partidas).
       ============================================================ */
    static public function mdlInsertarRanking($idJugador, $puntos, $temporada)
    {
        $conexion = Conexion::conectar();
        $sentencia = $conexion->prepare("INSERT INTO ranking
            (puntuacion, temporada, id_jugador)
            VALUES (?, ?, ?)");
        $sentencia->execute(array(
            (int) $puntos,
            (int) $temporada,
            (int) $idJugador
        ));

        return $conexion->lastInsertId();
    }

    /* ============================================================
       ACTUALIZAR PUNTOS DEL JUGADOR
       Tras el recuento, esa cifra es el arranque de la siguiente
       temporada (la puntuacion sigue congelada durante el ciclo).
       ============================================================ */
    static public function mdlActualizarPuntuacionJugador($idJugador, $puntos)
    {
        $conexion = Conexion::conectar();
        $sentencia = $conexion->prepare("UPDATE jugador SET puntuacion = ? WHERE id = ?");
        $sentencia->execute(array((int) $puntos, (int) $idJugador));
    }

    /* ============================================================
       GAMES DE TORNEOS CUYA FECHA CAE EN UN RANGO
       Asi calculo el delta de puntos al cerrar la temporada
       y el personaje mas usado.
       ============================================================ */
    static public function mdlSacarGamesRangoFechas($fechaInicio, $fechaFin)
    {
        $conexion = Conexion::conectar();
        $sentencia = $conexion->prepare("SELECT p.id, p.id_jugador1, p.id_personaje1,
            p.id_jugador2, p.id_personaje2, p.puntuacion_conseguida, p.ganador,
            t.fecha_inicio
            FROM partidas p
            INNER JOIN torneo t ON t.id_torneo = p.id_torneo
            WHERE p.game IS NOT NULL
            AND t.fecha_inicio >= ?
            AND t.fecha_inicio < ?
            ORDER BY p.id ASC");
        $sentencia->execute(array($fechaInicio, $fechaFin));

        return $sentencia->fetchAll(PDO::FETCH_ASSOC);
    }

    /* ============================================================
       GAMES DE UNA LISTA DE JUGADORES (cualquier fecha)
       Si en esa temporada no hay personaje, uso el historial.
       ============================================================ */
    static public function mdlSacarGamesDeJugadores($ids)
    {
        $limpios = array();
        foreach ((array) $ids as $id)
        {
            $id = (int) $id;
            if ($id > 0)
            {
                $limpios[$id] = $id;
            }
        }
        if (!$limpios)
        {
            return array();
        }

        $marcas = implode(",", array_fill(0, count($limpios), "?"));
        $params = array_values($limpios);
        $conexion = Conexion::conectar();
        $sql = "SELECT p.id, p.id_jugador1, p.id_personaje1,
            p.id_jugador2, p.id_personaje2
            FROM partidas p
            WHERE p.game IS NOT NULL
            AND (p.id_jugador1 IN (".$marcas.") OR p.id_jugador2 IN (".$marcas."))
            ORDER BY p.id ASC";
        $sentencia = $conexion->prepare($sql);
        $sentencia->execute(array_merge($params, $params));

        return $sentencia->fetchAll(PDO::FETCH_ASSOC);
    }

    /* ============================================================
       TOP 50 PUBLICADO DE UNA TEMPORADA
       Sale de la tabla ranking (snapshot al cierre). Solo
       activos: al cerrar no se insertaron inactivos.
       JOIN con jugador/region para nick, bandera y equipo.
       ============================================================ */
    static public function mdlSacarRankingTemporada($temporada, $limite = 50)
    {
        $conexion = Conexion::conectar();
        $sentencia = $conexion->prepare("SELECT j.*, r.localidad, rk.puntuacion AS puntuacion
            FROM ranking rk
            INNER JOIN jugador j ON j.id = rk.id_jugador
            INNER JOIN region r ON r.id = j.id_region
            WHERE rk.temporada = ?
            AND j.usuario NOT LIKE 'NPC%'
            AND j.usuario <> 'admin'
            ORDER BY rk.puntuacion DESC, j.id ASC
            LIMIT ".(int) $limite);
        $sentencia->execute(array((int) $temporada));

        return $sentencia->fetchAll(PDO::FETCH_ASSOC);
    }

    /* ============================================================
       POSICION DE UN NICK EN EL RANKING DE UNA TEMPORADA
       Misma lista que el top (sin inactivos). Null si no entra.
       ============================================================ */
    static public function mdlSacarPosicionUsuario($usuario, $temporada, $limite = 50)
    {
        $filas = self::mdlSacarRankingTemporada($temporada, $limite);
        $puesto = 1;
        foreach ($filas as $fila)
        {
            if ($fila['usuario'] == $usuario)
            {
                return $puesto;
            }
            $puesto++;
        }

        return null;
    }

}
