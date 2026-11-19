<?php

require_once("conexion.model.php");

class PerfilModel {

    /* ============================================================
       GAMES REPORTADOS DE UN JUGADOR (TODOS LOS TORNEOS)
       Traigo el torneo para fechas, imagen y tamaño del cuadro.
       ============================================================ */
    static public function mdlSacarGamesJugador($idJugador)
    {
        $conexion = Conexion::conectar();
        $sentencia = $conexion->prepare("SELECT p.id, p.id_jugador1, p.id_personaje1,
            p.id_jugador2, p.id_personaje2, p.ganador, p.ronda, p.game, p.pools,
            p.id_torneo, t.nombre, t.img, t.fecha_inicio, t.fecha_fin, r.localidad AS lugar,
            t.max_entrant, t.estado, t.id_region
            FROM partidas p
            INNER JOIN torneo t ON t.id_torneo = p.id_torneo
            INNER JOIN region r ON r.id = t.id_region
            WHERE p.game IS NOT NULL
            AND (p.id_jugador1 = ? OR p.id_jugador2 = ?)
            ORDER BY p.id ASC");
        $sentencia->execute(array((int) $idJugador, (int) $idJugador));

        return $sentencia->fetchAll(PDO::FETCH_ASSOC);
    }

    /* ============================================================
       DATOS BASICOS DE VARIOS JUGADORES
       Para nicks y puntos de rivales en versus / victorias.
       ============================================================ */
    static public function mdlSacarJugadoresPorIds($ids)
    {
        if (!$ids)
        {
            return array();
        }

        $limpios = array();
        foreach ($ids as $id)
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

        $conexion = Conexion::conectar();
        $in = implode(",", $limpios);
        $consulta = $conexion->query("SELECT id, usuario, puntuacion, img
            FROM jugador WHERE id IN (".$in.")");

        return $consulta->fetchAll(PDO::FETCH_ASSOC);
    }

    /* ============================================================
       PERSONAJE MAS USADO (TODOS LOS TIEMPOS) DE VARIOS JUGADORES
       Cuento cada game reportado de cada rival y me quedo con
       el personaje que mas partidas tiene.
       ============================================================ */
    static public function mdlSacarMainCharsPorIds($ids)
    {
        if (!$ids)
        {
            return array();
        }

        $limpios = array();
        foreach ($ids as $id)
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

        $in = implode(",", $limpios);
        $conexion = Conexion::conectar();
        $consulta = $conexion->query("SELECT id_jugador, id_personaje, COUNT(*) AS n FROM (
            SELECT id_jugador1 AS id_jugador, id_personaje1 AS id_personaje
            FROM partidas
            WHERE game IS NOT NULL AND id_jugador1 IN (".$in.")
            UNION ALL
            SELECT id_jugador2 AS id_jugador, id_personaje2 AS id_personaje
            FROM partidas
            WHERE game IS NOT NULL AND id_jugador2 IN (".$in.")
        ) t
        WHERE id_jugador > 0 AND id_personaje > 0
        GROUP BY id_jugador, id_personaje");
        $filas = $consulta->fetchAll(PDO::FETCH_ASSOC);

        /* Por jugador: mas partidas, y si empatan el id mas bajo. */
        $mejor = array();
        $mejorN = array();
        foreach ($filas as $fila)
        {
            $idJ = (int) $fila['id_jugador'];
            $idC = (int) $fila['id_personaje'];
            $n = (int) $fila['n'];
            if (!isset($mejor[$idJ]) || $n > $mejorN[$idJ] || ($n == $mejorN[$idJ] && $idC < $mejor[$idJ]))
            {
                $mejor[$idJ] = $idC;
                $mejorN[$idJ] = $n;
            }
        }

        return $mejor;
    }

}
