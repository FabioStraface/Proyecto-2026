<?php
/* ============================================================
   MODELO DEL PANEL ADMIN
   Consultas de listados y altas/ediciones. Prepared statements
   para no romper datos de la app publica.
   ============================================================ */
class AdminModel
{
    /* ---------- Conteos del dashboard ---------- */

    public static function mdlContarJugadoresHumanos()
    {
        $conexion = Conexion::conectar();
        $consulta = $conexion->query("SELECT COUNT(*) FROM jugador
            WHERE usuario NOT LIKE 'NPC%' AND usuario <> 'admin'
            AND LOWER(apellidos) <> 'npc'");
        return (int) $consulta->fetchColumn();
    }

    public static function mdlContarNpc()
    {
        $conexion = Conexion::conectar();
        $consulta = $conexion->query("SELECT COUNT(*) FROM jugador WHERE usuario LIKE 'NPC%'");
        return (int) $consulta->fetchColumn();
    }

    public static function mdlContarTorneos()
    {
        $conexion = Conexion::conectar();
        $consulta = $conexion->query("SELECT COUNT(*) FROM torneo");
        return (int) $consulta->fetchColumn();
    }

    public static function mdlContarTorneosAbiertos()
    {
        $conexion = Conexion::conectar();
        $consulta = $conexion->query("SELECT COUNT(*) FROM torneo WHERE estado = 0");
        return (int) $consulta->fetchColumn();
    }

    public static function mdlContarPartidas()
    {
        $conexion = Conexion::conectar();
        $consulta = $conexion->query("SELECT COUNT(*) FROM partidas");
        return (int) $consulta->fetchColumn();
    }

    public static function mdlContarRegiones()
    {
        $conexion = Conexion::conectar();
        $consulta = $conexion->query("SELECT COUNT(*) FROM region");
        return (int) $consulta->fetchColumn();
    }

    /* Jugadores humanos por region (grafico del dashboard). */
    public static function mdlJugadoresPorRegion()
    {
        $conexion = Conexion::conectar();
        $consulta = $conexion->query("SELECT r.id, r.localidad, COUNT(j.id) AS total
            FROM region r
            LEFT JOIN jugador j ON j.id_region = r.id
                AND j.usuario NOT LIKE 'NPC%' AND j.usuario <> 'admin'
                AND LOWER(j.apellidos) <> 'npc'
            GROUP BY r.id, r.localidad
            ORDER BY r.id ASC");
        return $consulta->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function mdlUltimosTorneos($limite)
    {
        $limite = (int) $limite;
        $conexion = Conexion::conectar();
        $consulta = $conexion->query("SELECT t.id_torneo, t.nombre, t.fecha_inicio,
                t.fecha_fin, t.max_entrant, t.estado, r.localidad
            FROM torneo t
            INNER JOIN region r ON r.id = t.id_region
            ORDER BY t.fecha_inicio DESC
            LIMIT ".$limite);
        return $consulta->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function mdlTopJugadores($limite)
    {
        $limite = (int) $limite;
        $conexion = Conexion::conectar();
        $consulta = $conexion->query("SELECT j.id, j.usuario, j.puntuacion, j.img, r.localidad
            FROM jugador j
            INNER JOIN region r ON r.id = j.id_region
            WHERE j.usuario NOT LIKE 'NPC%' AND j.usuario <> 'admin'
            AND LOWER(j.apellidos) <> 'npc'
            ORDER BY j.puntuacion DESC, j.usuario ASC
            LIMIT ".$limite);
        return $consulta->fetchAll(PDO::FETCH_ASSOC);
    }

    /* ---------- Jugadores ---------- */

    public static function mdlListarJugadores($buscar)
    {
        $conexion = Conexion::conectar();
        $sql = "SELECT j.id, j.usuario, j.nombre, j.apellidos, j.puntuacion, j.img, j.id_region, r.localidad
            FROM jugador j
            INNER JOIN region r ON r.id = j.id_region
            WHERE j.usuario NOT LIKE 'NPC%' AND LOWER(j.apellidos) <> 'npc'";
        $params = array();
        if ($buscar !== "")
        {
            $sql .= " AND (j.usuario LIKE ? OR j.nombre LIKE ? OR j.apellidos LIKE ?)";
            $like = "%".$buscar."%";
            $params = array($like, $like, $like);
        }
        $sql .= " ORDER BY j.id ASC";
        $sentencia = $conexion->prepare($sql);
        $sentencia->execute($params);
        return $sentencia->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function mdlSacarJugador($id)
    {
        $conexion = Conexion::conectar();
        $sentencia = $conexion->prepare("SELECT * FROM jugador WHERE id = ? LIMIT 1");
        $sentencia->execute(array((int) $id));
        $fila = $sentencia->fetch(PDO::FETCH_ASSOC);
        return $fila ? $fila : null;
    }

    public static function mdlCrearJugador($usuario, $pass, $nombre, $apellidos, $idRegion, $puntuacion)
    {
        $conexion = Conexion::conectar();
        $sql = "INSERT INTO jugador (usuario, pass, nombre, apellidos, puntuacion, img, img_equipo, id_region)
            VALUES (?, ?, ?, ?, ?, 'default.png', 'equipo_default.svg', ?)";
        $sentencia = $conexion->prepare($sql);
        return $sentencia->execute(array($usuario, $pass, $nombre, $apellidos, (int) $puntuacion, (int) $idRegion));
    }

    /* Cuenta usos que impiden borrar (FK restrict). */
    public static function mdlUsosJugador($id)
    {
        $id = (int) $id;
        $conexion = Conexion::conectar();
        $usos = array();

        $c = $conexion->prepare("SELECT COUNT(*) FROM torneo_jugador WHERE id_jugador = ?");
        $c->execute(array($id));
        $n = (int) $c->fetchColumn();
        if ($n > 0)
        {
            $usos[] = $n." inscripción(es)";
        }

        $c = $conexion->prepare("SELECT COUNT(*) FROM partidas
            WHERE id_jugador1 = ? OR id_jugador2 = ? OR ganador = ?");
        $c->execute(array($id, $id, $id));
        $n = (int) $c->fetchColumn();
        if ($n > 0)
        {
            $usos[] = $n." partida(s)";
        }

        $c = $conexion->prepare("SELECT COUNT(*) FROM ranking WHERE id_jugador = ?");
        $c->execute(array($id));
        $n = (int) $c->fetchColumn();
        if ($n > 0)
        {
            $usos[] = $n." fila(s) de ranking";
        }

        $c = $conexion->prepare("SELECT COUNT(*) FROM torneo WHERE id_usuario = ?");
        $c->execute(array($id));
        $n = (int) $c->fetchColumn();
        if ($n > 0)
        {
            $usos[] = $n." torneo(s) creados";
        }

        $c = $conexion->prepare("SELECT COUNT(*) FROM torneo_organizador WHERE id_jugador = ?");
        $c->execute(array($id));
        $n = (int) $c->fetchColumn();
        if ($n > 0)
        {
            $usos[] = $n." rol(es) de organizador";
        }

        return $usos;
    }

    /* ============================================================
       ¿SE PUEDE BORRAR ESTE JUGADOR EN ADMIN?
       Solo si no tiene inscripciones ni partidas (ni ranking ni
       torneos creados: esas FK tambien impiden el DELETE).
       Ya no se convierte en NPC.
       ============================================================ */
    public static function mdlJugadorSePuedeBorrar($id)
    {
        $id = (int) $id;
        $conexion = Conexion::conectar();

        $c = $conexion->prepare("SELECT COUNT(*) FROM torneo_jugador WHERE id_jugador = ?");
        $c->execute(array($id));
        if ((int) $c->fetchColumn() > 0)
        {
            return false;
        }

        $c = $conexion->prepare("SELECT COUNT(*) FROM partidas
            WHERE id_jugador1 = ? OR id_jugador2 = ? OR ganador = ?");
        $c->execute(array($id, $id, $id));
        if ((int) $c->fetchColumn() > 0)
        {
            return false;
        }

        $c = $conexion->prepare("SELECT COUNT(*) FROM ranking WHERE id_jugador = ?");
        $c->execute(array($id));
        if ((int) $c->fetchColumn() > 0)
        {
            return false;
        }

        $c = $conexion->prepare("SELECT COUNT(*) FROM torneo WHERE id_usuario = ?");
        $c->execute(array($id));
        if ((int) $c->fetchColumn() > 0)
        {
            return false;
        }

        return true;
    }

    /* ============================================================
       INSCRIPCIONES DEL JUGADOR (admin borrar)
       Traigo torneo y fecha para saber si ya empezo.
       ============================================================ */
    public static function mdlInscripcionesJugador($id)
    {
        $conexion = Conexion::conectar();
        $sentencia = $conexion->prepare("SELECT t.id_torneo, t.nombre, t.fecha_inicio, t.estado
            FROM torneo_jugador tj
            INNER JOIN torneo t ON t.id_torneo = tj.id_torneos
            WHERE tj.id_jugador = ?
            ORDER BY t.fecha_inicio ASC");
        $sentencia->execute(array((int) $id));
        $filas = $sentencia->fetchAll(PDO::FETCH_ASSOC);

        return $filas ? $filas : array();
    }

    /* En curso: fecha de inicio ya paso y el torneo sigue abierto (estado 0).
       Los cerrados (estado 1) no cuentan: son historial, no un evento actual. */
    public static function mdlTorneoEnCurso($torneo)
    {
        if (!$torneo || empty($torneo["fecha_inicio"]))
        {
            return false;
        }
        if (!empty($torneo["estado"]))
        {
            return false;
        }

        return (strtotime($torneo["fecha_inicio"]) <= time());
    }

    /* Aun no empieza: fecha_inicio en el futuro (igual que la ficha publica). */
    public static function mdlTorneoSinIniciar($torneo)
    {
        if (!$torneo || empty($torneo["fecha_inicio"]))
        {
            return false;
        }

        return (strtotime($torneo["fecha_inicio"]) > time());
    }

    /* Baja de un torneo que aun no empieza: cobros, inscripcion y rol. */
    public static function mdlQuitarDeTorneoSinIniciar($idTorneo, $idJugador)
    {
        UsuariosModel::mdlQuitarOrganizador((int) $idJugador, (int) $idTorneo);

        return TorneoModel::mdlQuitarJugadorDeTorneo((int) $idTorneo, (int) $idJugador);
    }

    public static function mdlBorrarJugador($id)
    {
        $id = (int) $id;
        $conexion = Conexion::conectar();
        /* Antes del jugador: fk_pago_jugador es RESTRICT. */
        PagoModel::mdlBorrarPagosDeJugador($id, $conexion);
        $rol = $conexion->prepare("DELETE FROM torneo_organizador WHERE id_jugador = ?");
        $rol->execute(array($id));
        $sentencia = $conexion->prepare("DELETE FROM jugador WHERE id = ?");
        return $sentencia->execute(array($id));
    }

    public static function mdlActualizarJugador($id, $usuario, $nombre, $apellidos, $idRegion, $puntuacion, $organizador, $pass)
    {
        $conexion = Conexion::conectar();
        if ($pass !== "")
        {
            $sql = "UPDATE jugador SET usuario = ?, nombre = ?, apellidos = ?, id_region = ?, puntuacion = ?, pass = ?
                WHERE id = ?";
            $params = array($usuario, $nombre, $apellidos, (int) $idRegion, (int) $puntuacion, $pass, (int) $id);
        }
        else
        {
            $sql = "UPDATE jugador SET usuario = ?, nombre = ?, apellidos = ?, id_region = ?, puntuacion = ?
                WHERE id = ?";
            $params = array($usuario, $nombre, $apellidos, (int) $idRegion, (int) $puntuacion, (int) $id);
        }
        $sentencia = $conexion->prepare($sql);
        $ok = $sentencia->execute($params);
        if ($ok)
        {
            /* El desplegable del admin manda un solo torneo a torneo_organizador. */
            UsuariosModel::mdlFijarOrganizadorUnico((int) $id, (int) $organizador);
        }

        return $ok;
    }

    /* ---------- Torneos ---------- */

    public static function mdlListarTorneos()
    {
        $conexion = Conexion::conectar();
        $consulta = $conexion->query("SELECT t.*, r.localidad,
                (SELECT COUNT(*) FROM torneo_jugador tj WHERE tj.id_torneos = t.id_torneo) AS inscritos,
                (SELECT COUNT(*) FROM partidas p WHERE p.id_torneo = t.id_torneo) AS partidas
            FROM torneo t
            INNER JOIN region r ON r.id = t.id_region
            ORDER BY t.fecha_inicio DESC");
        return $consulta->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function mdlSacarTorneo($id)
    {
        $conexion = Conexion::conectar();
        $sentencia = $conexion->prepare("SELECT * FROM torneo WHERE id_torneo = ? LIMIT 1");
        $sentencia->execute(array((int) $id));
        $fila = $sentencia->fetch(PDO::FETCH_ASSOC);
        return $fila ? $fila : null;
    }

    public static function mdlCrearTorneo($nombre, $descripcion, $inicio, $fin, $maxEntrant, $idRegion, $idUsuario, $img, $precio = 5.00)
    {
        $img = trim((string) $img);
        if ($img === "")
        {
            /* Sin foto subida: nombre default y archivo si falta. */
            $img = "torneo_default.png";
            TorneoModel::mdlAsegurarImgDefaultTorneo();
        }
        $conexion = Conexion::conectar();
        $sql = "INSERT INTO torneo (nombre, descripcion, fecha_inicio, fecha_fin, img, max_entrant, estado, id_region, id_usuario, precio)
            VALUES (?, ?, ?, ?, ?, ?, 0, ?, ?, ?)";
        $sentencia = $conexion->prepare($sql);
        return $sentencia->execute(array(
            $nombre, $descripcion, $inicio, $fin, $img,
            (int) $maxEntrant, (int) $idRegion, (int) $idUsuario,
            round((float) $precio, 2)
        ));
    }

    public static function mdlActualizarTorneo($id, $nombre, $descripcion, $inicio, $fin, $maxEntrant, $idRegion, $estado, $img = "", $precio = 5.00)
    {
        $conexion = Conexion::conectar();
        $img = trim((string) $img);
        $precio = round((float) $precio, 2);
        if ($img !== "")
        {
            $sql = "UPDATE torneo SET nombre = ?, descripcion = ?, fecha_inicio = ?, fecha_fin = ?,
                    img = ?, max_entrant = ?, id_region = ?, estado = ?, precio = ?
                WHERE id_torneo = ?";
            $params = array($nombre, $descripcion, $inicio, $fin, $img, (int) $maxEntrant, (int) $idRegion, (int) $estado, $precio, (int) $id);
        }
        else
        {
            $sql = "UPDATE torneo SET nombre = ?, descripcion = ?, fecha_inicio = ?, fecha_fin = ?,
                    max_entrant = ?, id_region = ?, estado = ?, precio = ?
                WHERE id_torneo = ?";
            $params = array($nombre, $descripcion, $inicio, $fin, (int) $maxEntrant, (int) $idRegion, (int) $estado, $precio, (int) $id);
        }
        $sentencia = $conexion->prepare($sql);
        return $sentencia->execute($params);
    }

    /* Misma limpieza que el sitio publico (partidas, inscritos, NPC huerfanos). */
    public static function mdlBorrarTorneo($id)
    {
        return TorneoModel::mdlBorrarTorneo($id);
    }

    /* ---------- Regiones ---------- */

    public static function mdlListarRegionesConConteo()
    {
        $conexion = Conexion::conectar();
        $consulta = $conexion->query("SELECT r.id, r.localidad,
                (SELECT COUNT(*) FROM jugador j WHERE j.id_region = r.id AND j.usuario NOT LIKE 'NPC%') AS jugadores,
                (SELECT COUNT(*) FROM torneo t WHERE t.id_region = r.id) AS torneos
            FROM region r
            ORDER BY r.id ASC");
        return $consulta->fetchAll(PDO::FETCH_ASSOC);
    }

    /* ============================================================
       LOCALIDAD REPETIDA
       Misma localidad (sin distinguir mayusculas) en otra fila.
       Al editar se ignora el id actual para poder guardar el mismo nombre.
       ============================================================ */
    public static function mdlLocalidadYaExiste($localidad, $exceptoId = 0)
    {
        $conexion = Conexion::conectar();
        $sql = "SELECT id FROM region WHERE LOWER(localidad) = LOWER(?)";
        $params = array($localidad);
        $exceptoId = (int) $exceptoId;
        if ($exceptoId > 0)
        {
            $sql .= " AND id <> ?";
            $params[] = $exceptoId;
        }
        $sql .= " LIMIT 1";
        $sentencia = $conexion->prepare($sql);
        $sentencia->execute($params);
        return (bool) $sentencia->fetch(PDO::FETCH_ASSOC);
    }

    public static function mdlCrearRegion($localidad)
    {
        $conexion = Conexion::conectar();
        $sentencia = $conexion->prepare("INSERT INTO region (localidad) VALUES (?)");
        return $sentencia->execute(array($localidad));
    }

    public static function mdlRenombrarRegion($id, $localidad)
    {
        $conexion = Conexion::conectar();
        $sentencia = $conexion->prepare("UPDATE region SET localidad = ? WHERE id = ?");
        return $sentencia->execute(array($localidad, (int) $id));
    }

    public static function mdlSacarRegion($id)
    {
        $conexion = Conexion::conectar();
        $sentencia = $conexion->prepare("SELECT * FROM region WHERE id = ? LIMIT 1");
        $sentencia->execute(array((int) $id));
        $fila = $sentencia->fetch(PDO::FETCH_ASSOC);
        return $fila ? $fila : null;
    }

    public static function mdlUsosRegion($id)
    {
        $id = (int) $id;
        $conexion = Conexion::conectar();
        $c = $conexion->prepare("SELECT COUNT(*) FROM jugador WHERE id_region = ?");
        $c->execute(array($id));
        $jugadores = (int) $c->fetchColumn();
        $c = $conexion->prepare("SELECT COUNT(*) FROM torneo WHERE id_region = ?");
        $c->execute(array($id));
        $torneos = (int) $c->fetchColumn();
        return array("jugadores" => $jugadores, "torneos" => $torneos);
    }

    public static function mdlBorrarRegion($id)
    {
        $conexion = Conexion::conectar();
        $sentencia = $conexion->prepare("DELETE FROM region WHERE id = ?");
        try
        {
            return $sentencia->execute(array((int) $id));
        }
        catch (PDOException $e)
        {
            return false;
        }
    }

    /* ---------- Personajes ---------- */

    public static function mdlListarPersonajesConUso()
    {
        $conexion = Conexion::conectar();
        $consulta = $conexion->query("SELECT p.id, p.nombre, p.emoji, p.fuerza, p.agilidad, p.inteligencia,
                (SELECT COUNT(*) FROM partidas pa
                    WHERE pa.id_personaje1 = p.id OR pa.id_personaje2 = p.id) AS usos
            FROM personaje p
            ORDER BY p.id ASC");
        return $consulta->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function mdlSacarPersonaje($id)
    {
        $conexion = Conexion::conectar();
        $sentencia = $conexion->prepare("SELECT * FROM personaje WHERE id = ? LIMIT 1");
        $sentencia->execute(array((int) $id));
        $fila = $sentencia->fetch(PDO::FETCH_ASSOC);
        return $fila ? $fila : null;
    }

    public static function mdlNombrePersonajeOcupado($nombre, $exceptoId)
    {
        $conexion = Conexion::conectar();
        $sentencia = $conexion->prepare("SELECT COUNT(*) FROM personaje WHERE nombre = ? AND id <> ?");
        $sentencia->execute(array($nombre, (int) $exceptoId));
        return (int) $sentencia->fetchColumn() > 0;
    }

    public static function mdlCrearPersonaje($nombre, $emoji, $fuerza, $agilidad, $inteligencia)
    {
        $conexion = Conexion::conectar();
        $sentencia = $conexion->prepare("INSERT INTO personaje (nombre, emoji, fuerza, agilidad, inteligencia)
            VALUES (?, ?, ?, ?, ?)");
        return $sentencia->execute(array($nombre, $emoji, (int) $fuerza, (int) $agilidad, (int) $inteligencia));
    }

    public static function mdlActualizarPersonaje($id, $nombre, $emoji, $fuerza, $agilidad, $inteligencia)
    {
        $conexion = Conexion::conectar();
        $sentencia = $conexion->prepare("UPDATE personaje
            SET nombre = ?, emoji = ?, fuerza = ?, agilidad = ?, inteligencia = ?
            WHERE id = ?");
        return $sentencia->execute(array($nombre, $emoji, (int) $fuerza, (int) $agilidad, (int) $inteligencia, (int) $id));
    }

    public static function mdlUsosPersonaje($id)
    {
        $conexion = Conexion::conectar();
        $sentencia = $conexion->prepare("SELECT COUNT(*) FROM partidas
            WHERE id_personaje1 = ? OR id_personaje2 = ?");
        $sentencia->execute(array((int) $id, (int) $id));
        return (int) $sentencia->fetchColumn();
    }

    public static function mdlBorrarPersonaje($id)
    {
        $conexion = Conexion::conectar();
        $sentencia = $conexion->prepare("DELETE FROM personaje WHERE id = ?");
        try
        {
            return $sentencia->execute(array((int) $id));
        }
        catch (PDOException $e)
        {
            return false;
        }
    }

    /* ---------- Temporadas ---------- */

    public static function mdlTorneosPorTemporadaFechas($desde, $hasta)
    {
        $conexion = Conexion::conectar();
        $sentencia = $conexion->prepare("SELECT COUNT(*) FROM torneo
            WHERE fecha_inicio >= ? AND fecha_inicio < ?");
        $sentencia->execute(array($desde, $hasta));
        return (int) $sentencia->fetchColumn();
    }
}
