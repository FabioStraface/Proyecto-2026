<?php
  
require_once("conexion.model.php");
require_once("pagos.model.php");

class TorneoModel{

    //Creo mi propio array orientado a objetos
    //public $MiSeed = [];

    /* ============================================================
       ULTIMOS TORNEOS
       Los 3 con fecha_inicio mas reciente. Si se edita esa fecha,
       el orden cambia solo: no hay ranking guardado.
       Empate de dia/hora: gana el id mas alto.
       ============================================================ */
    public static function mdlMostrarTorneoRecientesLimit($tabla, $limit)
    {
        $limit = (int) $limit;
        if ($limit < 1)
        {
            $limit = 3;
        }
        /* El listado publico solo usa la tabla torneo. */
        if ($tabla !== "torneo")
        {
            $tabla = "torneo";
        }
        $conexion = Conexion::conectar();
        $sql = "SELECT * FROM $tabla
            ORDER BY fecha_inicio DESC, id_torneo DESC
            LIMIT ".$limit;
        $consulta = $conexion->query($sql);
        return $consulta->fetchAll(PDO::FETCH_ASSOC);
    }

    /* ============================================================
       PROXIMOS TORNEOS (inicio)
       Los que aun no han empezado, el mas cercano primero.
       ============================================================ */
    public static function mdlProximosTorneos($limit)
    {
        $limit = (int) $limit;
        if ($limit < 1)
        {
            $limit = 3;
        }
        $conexion = Conexion::conectar();
        $sql = "SELECT * FROM torneo
            WHERE fecha_inicio >= NOW()
            ORDER BY fecha_inicio ASC, id_torneo ASC
            LIMIT ".$limit;
        $consulta = $conexion->query($sql);

        return $consulta ? $consulta->fetchAll(PDO::FETCH_ASSOC) : array();
    }

    /* ============================================================
       CIFRAS DEL CIRCUITO (inicio / sobre nosotros)
       Humanos, torneos, regiones y sets cerrados (no filas de game).
       Un set = jugador1 vs jugador2 en un torneo + ronda + pool.
       Best of 5: 3-0 (3 games), 3-1 (4) o 3-2 (5). Cada uno cuenta 1.
       ============================================================ */
    public static function mdlCifrasCircuito()
    {
        $conexion = Conexion::conectar();
        $jugadores = $conexion->query("SELECT COUNT(*) FROM jugador
            WHERE usuario NOT LIKE 'NPC%' AND LOWER(apellidos) <> 'npc' AND usuario <> 'admin'");
        $torneos = $conexion->query("SELECT COUNT(*) FROM torneo");
        $regiones = $conexion->query("SELECT COUNT(*) FROM region");
        /* Agrupo games del mismo enfrentamiento. Solo sets con alguien a 3. */
        $sets = $conexion->query("SELECT COUNT(*) FROM (
            SELECT p.id_torneo, p.ronda, p.pools
            FROM partidas p
            WHERE p.ganador IS NOT NULL AND p.ganador > 0 AND p.game IS NOT NULL
            GROUP BY p.id_torneo, p.ronda, p.pools
            HAVING SUM(CASE WHEN p.ganador = p.id_jugador1 THEN 1 ELSE 0 END) >= 3
                OR SUM(CASE WHEN p.ganador = p.id_jugador2 THEN 1 ELSE 0 END) >= 3
        ) AS sets_cerrados");

        return array(
            "jugadores" => $jugadores ? (int) $jugadores->fetchColumn() : 0,
            "torneos" => $torneos ? (int) $torneos->fetchColumn() : 0,
            "regiones" => $regiones ? (int) $regiones->fetchColumn() : 0,
            "sets" => $sets ? (int) $sets->fetchColumn() : 0
        );
    }

    public static function mdlSacarTorneo($tabla, $campo, $id)
    {
        $conexion = Conexion::conectar();
        $consulta = $conexion->query("SELECT * FROM $tabla WHERE $campo LIKE '$id'");
        $registros = $consulta->fetch();
        return $registros;

        $sentencia->close();
        $sentencia = null;
    }

    public static function Total_registros($tabla, $campo, $id)
    {
        $conexion = Conexion::conectar();
        $consulta="SELECT SQL_CALC_FOUND_ROWS * FROM $tabla WHERE $campo LIKE '$id'";
        $registros = $conexion->query($consulta);
        $total = $registros->rowCount();
        return $total;
    }

    public static function mdlSacarRegistrosDelTorneoEspecifico($tabla, $campo, $id)
    {
        $conexion = Conexion::conectar();
        $consulta = $conexion->query("SELECT * FROM $tabla WHERE $campo LIKE '$id' ORDER BY seed DESC");
        $registros = $consulta->fetchAll(PDO::FETCH_ASSOC);
        return $registros;

        $sentencia->close();
        $sentencia = null;
    }

    public static function mdlSacarRegistroEspecifico($tabla, $campo, $id)
    {
        $conexion = Conexion::conectar();
        $consulta = $conexion->query("SELECT * FROM $tabla WHERE $campo LIKE '$id'");
        $registros = $consulta->fetch();
        return $registros;

        $sentencia->close();
        $sentencia = null;
    }

    public static function mdlSacarSeedTorneo($tabla, $campo, $seed, $id)
    {
        $conexion = Conexion::conectar();
        $consulta = $conexion->query("SELECT * FROM $tabla WHERE $campo LIKE '$id' AND seed LIKE '$seed'");
        $registros = $consulta->fetch();
        return $registros;

        $sentencia->close();
        $sentencia = null;
    }

    /* ============================================================
       SACAR LA SEED DE UN JUGADOR DENTRO DE UN TORNEO
       Hace falta en semifinales / losers, cuando ya no recorremos
       el seeding original sino el ganador o perdedor de una ronda.
       ============================================================ */
    public static function mdlSacarSeedJugador($tabla, $idJugador, $idTorneo)
    {
        $conexion = Conexion::conectar();
        $consulta = $conexion->query("SELECT * FROM $tabla WHERE id_torneos LIKE '$idTorneo' AND id_jugador LIKE '$idJugador'");
        $registros = $consulta->fetch();
        return $registros;

        $sentencia->close();
        $sentencia = null;
    }

    /* ============================================================
       CERRAR EL TORNEO
       estado = 1 (true) significa que ya hay campeon:
       o gano el de G en H, o se jugo el reset X.
       ============================================================ */
    public static function mdlCerrarTorneo($tabla, $idTorneo)
    {
        $conexion = Conexion::conectar();
        $sentencia = $conexion->prepare("UPDATE $tabla SET estado = 1 WHERE id_torneo LIKE ?");
        $respuesta = $sentencia->execute(array($idTorneo));
        /* Al cerrar: ya no hay organizadores de este torneo. */
        if ($respuesta)
        {
            self::mdlLimpiarOrganizadoresTorneo((int) $idTorneo);
        }
        return $respuesta;

        $sentencia->close();
        $sentencia = null;
    }

    /* ============================================================
       INSCRIBIR JUGADOR (O NPC) EN UN TORNEO
       ============================================================ */
    public static function mdlInscribirJugador($idTorneo, $idJugador, $seed)
    {
        $conexion = Conexion::conectar();
        /* fecha_inscripcion = ahora; el NPC se apunta al rellenar plazas */
        $sentencia = $conexion->prepare("INSERT INTO torneo_jugador(id_torneos, id_jugador, seed, fecha_inscripcion) VALUES (?, ?, ?, NOW())");
        $respuesta = $sentencia->execute(array($idTorneo, $idJugador, $seed));

        return $respuesta;

        $sentencia->close();
        $sentencia = null;
    }

    /* ============================================================
       CAMBIAR LA SEED DE UN INSCRITO
       Tras meter NPCs reordeno a todos por puntuacion.
       ============================================================ */
    public static function mdlActualizarSeed($idTorneo, $idJugador, $seed)
    {
        $conexion = Conexion::conectar();
        $sentencia = $conexion->prepare("UPDATE torneo_jugador SET seed = ? WHERE id_torneos LIKE ? AND id_jugador LIKE ?");
        $respuesta = $sentencia->execute(array($seed, $idTorneo, $idJugador));

        return $respuesta;

        $sentencia->close();
        $sentencia = null;
    }

    /* ============================================================
       INSCRITOS CON SU PUNTUACION (PARA REHACER EL SEED)
       ============================================================ */
    public static function mdlSacarInscritosConPuntos($idTorneo)
    {
        $conexion = Conexion::conectar();
        /* fecha_inscripcion sale con el inscrito para ordenar Participantes */
        $consulta = $conexion->query("SELECT tj.id_jugador, tj.seed, tj.fecha_inscripcion, j.usuario, j.img, j.id_region, COALESCE(j.puntuacion, 0) AS pts FROM torneo_jugador tj
        INNER JOIN jugador j ON j.id = tj.id_jugador
        WHERE tj.id_torneos LIKE '$idTorneo'");
        $registros = $consulta->fetchAll(PDO::FETCH_ASSOC);

        return $registros;

        $sentencia->close();
        $sentencia = null;
    }

    /* ============================================================
       TORNEOS QUE PISAN UN RANGO DE FECHAS
       Un solo SELECT con region. Sirve al calendario.
       ============================================================ */
    public static function mdlSacarTorneosEnRango($desde, $hasta, $idRegion = 0)
    {
        $conexion = Conexion::conectar();
        $sql = "SELECT t.id_torneo, t.nombre, t.fecha_inicio, t.fecha_fin, t.id_region, r.localidad
            FROM torneo t
            INNER JOIN region r ON r.id = t.id_region
            WHERE DATE(t.fecha_fin) >= ? AND DATE(t.fecha_inicio) <= ?";
        $params = array($desde, $hasta);
        $idRegion = (int) $idRegion;
        if ($idRegion > 0)
        {
            $sql .= " AND t.id_region = ?";
            $params[] = $idRegion;
        }
        $sql .= " ORDER BY t.fecha_inicio ASC, t.id_torneo ASC";
        $sentencia = $conexion->prepare($sql);
        $sentencia->execute($params);

        return $sentencia->fetchAll(PDO::FETCH_ASSOC);
    }

    /* ============================================================
       TORNEOS CREADOS POR UN JUGADOR (Mis torneos)
       ============================================================ */
    public static function mdlSacarTorneosDeCreador($idUsuario)
    {
        $conexion = Conexion::conectar();
        $sentencia = $conexion->prepare("SELECT * FROM torneo WHERE id_usuario = ? ORDER BY fecha_inicio DESC, id_torneo DESC");
        $sentencia->execute(array((int) $idUsuario));

        return $sentencia->fetchAll(PDO::FETCH_ASSOC);
    }

    /* ============================================================
       AL TERMINAR UN TORNEO
       Quito el rol en torneo_organizador (sin borrar jugadores).
       ============================================================ */
    public static function mdlLimpiarOrganizadoresTorneo($idTorneo)
    {
        return UsuariosModel::mdlLimpiarOrganizadoresDeTorneo((int) $idTorneo);
    }

    /* ============================================================
       QUITAR A UN INSCRITO DE ESTE TORNEO
       Borra cobros de ese par torneo-jugador y la fila de torneo_jugador.
       El jugador sigue existiendo.
       ============================================================ */
    public static function mdlQuitarJugadorDeTorneo($idTorneo, $idJugador)
    {
        $idTorneo = (int) $idTorneo;
        $idJugador = (int) $idJugador;
        /* Primero pagos: si queda el cobro, el FK no molesta al borrar inscripcion,
           pero el historial no coincidiria con asistentes. */
        PagoModel::mdlBorrarPagosDeInscripcion($idTorneo, $idJugador);
        $conexion = Conexion::conectar();
        $sentencia = $conexion->prepare("DELETE FROM torneo_jugador WHERE id_torneos = ? AND id_jugador = ?");

        return $sentencia->execute(array($idTorneo, $idJugador));
    }

    /* True si ya hay filas en partidas: el cuadro no se puede desmontar. */
    public static function mdlHayPartidasTorneo($idTorneo)
    {
        $conexion = Conexion::conectar();
        $sentencia = $conexion->prepare("SELECT id FROM partidas WHERE id_torneo = ? LIMIT 1");
        $sentencia->execute(array((int) $idTorneo));

        return (bool) $sentencia->fetch();
    }

    /* Primer ranking (FK obligatorio al insertar). */
    public static function mdlPrimerIdRanking()
    {
        $conexion = Conexion::conectar();
        $consulta = $conexion->query("SELECT id FROM ranking ORDER BY id ASC LIMIT 1");
        $id = $consulta->fetchColumn();

        return $id ? (int) $id : 1;
    }

    /* ============================================================
       ALTA PUBLICA DE TORNEO (Mis torneos)
       Creador = jugador logueado. Img por defecto. Abierto.
       ============================================================ */
    public static function mdlCrearTorneo($nombre, $descripcion, $inicio, $fin, $maxEntrant, $idRegion, $idUsuario, $idRanking, $img, $precio = 5.00)
    {
        $img = trim((string) $img);
        if ($img === "")
        {
            /* Sin foto subida: nombre default y archivo si falta. */
            $img = "torneo_default.png";
            self::mdlAsegurarImgDefaultTorneo();
        }
        $conexion = Conexion::conectar();
        $sql = "INSERT INTO torneo (nombre, descripcion, fecha_inicio, fecha_fin, img, max_entrant, estado, id_ranking, id_region, id_usuario, precio)
            VALUES (?, ?, ?, ?, ?, ?, 0, ?, ?, ?, ?)";
        $sentencia = $conexion->prepare($sql);

        return $sentencia->execute(array(
            $nombre, $descripcion, $inicio, $fin, $img,
            (int) $maxEntrant, (int) $idRanking, (int) $idRegion, (int) $idUsuario,
            round((float) $precio, 2)
        ));
    }

    /* ============================================================
       EDITAR TORNEO DEL CREADOR (Mis torneos)
       Si $img va vacio, se deja la foto que ya tenia.
       ============================================================ */
    public static function mdlActualizarTorneo($id, $nombre, $descripcion, $inicio, $fin, $maxEntrant, $idRegion, $img = "", $precio = 5.00)
    {
        $conexion = Conexion::conectar();
        $img = trim((string) $img);
        $precio = round((float) $precio, 2);
        if ($img !== "")
        {
            $sql = "UPDATE torneo SET nombre = ?, descripcion = ?, fecha_inicio = ?, fecha_fin = ?,
                    img = ?, max_entrant = ?, id_region = ?, precio = ?
                WHERE id_torneo = ?";
            $params = array($nombre, $descripcion, $inicio, $fin, $img, (int) $maxEntrant, (int) $idRegion, $precio, (int) $id);
        }
        else
        {
            $sql = "UPDATE torneo SET nombre = ?, descripcion = ?, fecha_inicio = ?, fecha_fin = ?,
                    max_entrant = ?, id_region = ?, precio = ?
                WHERE id_torneo = ?";
            $params = array($nombre, $descripcion, $inicio, $fin, (int) $maxEntrant, (int) $idRegion, $precio, (int) $id);
        }
        $sentencia = $conexion->prepare($sql);

        return $sentencia->execute($params);
    }

    /* ============================================================
       CONTEOS PARA BORRAR (inscritos y games del cuadro)
       ============================================================ */
    public static function mdlContarInscritos($idTorneo)
    {
        $conexion = Conexion::conectar();
        $sentencia = $conexion->prepare("SELECT COUNT(*) FROM torneo_jugador WHERE id_torneos = ?");
        $sentencia->execute(array((int) $idTorneo));

        return (int) $sentencia->fetchColumn();
    }

    public static function mdlContarPartidasTorneo($idTorneo)
    {
        $conexion = Conexion::conectar();
        $sentencia = $conexion->prepare("SELECT COUNT(*) FROM partidas WHERE id_torneo = ?");
        $sentencia->execute(array((int) $idTorneo));

        return (int) $sentencia->fetchColumn();
    }

    /* ============================================================
       ¿SE PUEDE BORRAR ESTE TORNEO?
       Temporada actual: no, salvo que aun no empiece y no tenga
       ningun inscrito. Temporadas anteriores: si.
       inicioTemp / finTemp = rango de la temporada de hoy
       (fin exclusivo, igual que el cierre de ciclo).
       ============================================================ */
    public static function mdlPuedeBorrarTorneo($torneo, $inscritos, $inicioTempActual, $finTempActual)
    {
        $ok = array("ok" => true, "motivo" => "");
        if (!$torneo || empty($torneo["fecha_inicio"]))
        {
            return array("ok" => false, "motivo" => "No se ha encontrado el torneo.");
        }

        $marca = strtotime($torneo["fecha_inicio"]);
        $iniT = strtotime($inicioTempActual);
        $finT = strtotime($finTempActual);
        $deEstaTemporada = ($marca !== false && $marca >= $iniT && $marca < $finT);
        if (!$deEstaTemporada)
        {
            return $ok;
        }

        $inscritos = (int) $inscritos;
        $sinIniciar = ($marca > time());
        if ($sinIniciar && $inscritos === 0)
        {
            return $ok;
        }

        if ($sinIniciar)
        {
            return array(
                "ok" => false,
                "motivo" => "No se puede borrar: el torneo es de la temporada actual y ya tiene jugadores inscritos."
            );
        }
        if (!empty($torneo["estado"]))
        {
            return array(
                "ok" => false,
                "motivo" => "No se puede borrar: el torneo es de la temporada actual y ya ha finalizado."
            );
        }

        return array(
            "ok" => false,
            "motivo" => "No se puede borrar: el torneo es de la temporada actual y está en curso."
        );
    }

    /* ============================================================
       NPC CONVERTIDOS DE ESTE TORNEO (apellidos = npc, nick humano)
       Los NPC1, NPC2... de relleno no entran: se reutilizan.
       ============================================================ */
    public static function mdlIdsNpcConvertidosDelTorneo($idTorneo, $conexion = null)
    {
        $idTorneo = (int) $idTorneo;
        if ($conexion === null)
        {
            $conexion = Conexion::conectar();
        }
        $sql = "SELECT DISTINCT j.id, j.usuario
            FROM jugador j
            WHERE LOWER(j.apellidos) = 'npc'
            AND j.usuario NOT LIKE 'NPC%'
            AND j.usuario <> 'admin'
            AND (
                EXISTS (SELECT 1 FROM torneo_jugador tj
                    WHERE tj.id_jugador = j.id AND tj.id_torneos = ?)
                OR EXISTS (SELECT 1 FROM partidas p
                    WHERE p.id_torneo = ?
                    AND (p.id_jugador1 = j.id OR p.id_jugador2 = j.id OR p.ganador = j.id))
            )";
        $sentencia = $conexion->prepare($sql);
        $sentencia->execute(array($idTorneo, $idTorneo));
        $filas = $sentencia->fetchAll(PDO::FETCH_ASSOC);

        return $filas ? $filas : array();
    }

    /* Nicks de NPC que, si se borra este torneo, se quedan sin
       partidas ni inscripciones (y no son creadores de otro evento). */
    public static function mdlNicksNpcHuerfanosDelTorneo($idTorneo)
    {
        $idTorneo = (int) $idTorneo;
        $filas = self::mdlIdsNpcConvertidosDelTorneo($idTorneo);
        $nicks = array();
        $conexion = Conexion::conectar();
        foreach ($filas as $fila)
        {
            if (self::mdlNpcQuedariaHuerfano((int) $fila["id"], $idTorneo, $conexion))
            {
                $nicks[] = (string) $fila["usuario"];
            }
        }

        return $nicks;
    }

    /* Sin contar el torneo que se va a borrar: 0 partidas, 0 altas, 0 creados. */
    public static function mdlNpcQuedariaHuerfano($idJugador, $idTorneoExcluir, $conexion = null)
    {
        $idJugador = (int) $idJugador;
        $idTorneoExcluir = (int) $idTorneoExcluir;
        if ($conexion === null)
        {
            $conexion = Conexion::conectar();
        }

        $c = $conexion->prepare("SELECT COUNT(*) FROM partidas
            WHERE (id_jugador1 = ? OR id_jugador2 = ? OR ganador = ?)
            AND id_torneo <> ?");
        $c->execute(array($idJugador, $idJugador, $idJugador, $idTorneoExcluir));
        if ((int) $c->fetchColumn() > 0)
        {
            return false;
        }

        $c = $conexion->prepare("SELECT COUNT(*) FROM torneo_jugador
            WHERE id_jugador = ? AND id_torneos <> ?");
        $c->execute(array($idJugador, $idTorneoExcluir));
        if ((int) $c->fetchColumn() > 0)
        {
            return false;
        }

        $c = $conexion->prepare("SELECT COUNT(*) FROM torneo
            WHERE id_usuario = ? AND id_torneo <> ?");
        $c->execute(array($idJugador, $idTorneoExcluir));
        if ((int) $c->fetchColumn() > 0)
        {
            return false;
        }

        return true;
    }

    /* Tras borrar el evento: si el NPC convertido no tiene nada,
       se quita organizador, ranking suelto y la fila de jugador. */
    public static function mdlBorrarNpcConvertidoSiHuerfano($idJugador, $conexion)
    {
        $idJugador = (int) $idJugador;
        $fila = $conexion->prepare("SELECT id, usuario, apellidos FROM jugador WHERE id = ? LIMIT 1");
        $fila->execute(array($idJugador));
        $jug = $fila->fetch(PDO::FETCH_ASSOC);
        if (!$jug)
        {
            return false;
        }
        if (strtolower((string) $jug["apellidos"]) !== "npc")
        {
            return false;
        }
        if (strpos((string) $jug["usuario"], "NPC") === 0 || (string) $jug["usuario"] === "admin")
        {
            return false;
        }

        $c = $conexion->prepare("SELECT COUNT(*) FROM partidas
            WHERE id_jugador1 = ? OR id_jugador2 = ? OR ganador = ?");
        $c->execute(array($idJugador, $idJugador, $idJugador));
        if ((int) $c->fetchColumn() > 0)
        {
            return false;
        }
        $c = $conexion->prepare("SELECT COUNT(*) FROM torneo_jugador WHERE id_jugador = ?");
        $c->execute(array($idJugador));
        if ((int) $c->fetchColumn() > 0)
        {
            return false;
        }
        $c = $conexion->prepare("SELECT COUNT(*) FROM torneo WHERE id_usuario = ?");
        $c->execute(array($idJugador));
        if ((int) $c->fetchColumn() > 0)
        {
            return false;
        }

        $rol = $conexion->prepare("DELETE FROM torneo_organizador WHERE id_jugador = ?");
        $rol->execute(array($idJugador));
        /* El NPC se borra del todo: no pueden quedar cobros con su id. */
        PagoModel::mdlBorrarPagosDeJugador($idJugador, $conexion);

        /* Ranking: solo filas que ningun torneo usa como id_ranking. */
        $idsRk = $conexion->prepare("SELECT r.id FROM ranking r
            WHERE r.id_jugador = ?
            AND NOT EXISTS (SELECT 1 FROM torneo t WHERE t.id_ranking = r.id)");
        $idsRk->execute(array($idJugador));
        $filasRk = $idsRk->fetchAll(PDO::FETCH_COLUMN);
        if ($filasRk)
        {
            foreach ($filasRk as $idRk)
            {
                $delRk = $conexion->prepare("DELETE FROM ranking WHERE id = ?");
                $delRk->execute(array((int) $idRk));
            }
        }

        $del = $conexion->prepare("DELETE FROM jugador WHERE id = ?");
        try
        {
            $del->execute(array($idJugador));
            return $del->rowCount() > 0;
        }
        catch (PDOException $e)
        {
            return false;
        }
    }

    /* ============================================================
       BORRAR TORNEO
       Quita cobros, partidas, inscritos y el rol de organizador.
       No recalcula ranking ni puntuacion de humanos.
       Si un NPC convertido se queda sin partidas ni torneos, se borra.
       ============================================================ */
    public static function mdlBorrarTorneo($id)
    {
        $id = (int) $id;
        $conexion = Conexion::conectar();
        $conexion->beginTransaction();
        try
        {
            $npcs = self::mdlIdsNpcConvertidosDelTorneo($id, $conexion);

            /* Antes del torneo: fk_pago_torneo es RESTRICT. */
            PagoModel::mdlBorrarPagosDeTorneo($id, $conexion);
            $a = $conexion->prepare("DELETE FROM partidas WHERE id_torneo = ?");
            $a->execute(array($id));
            $b = $conexion->prepare("DELETE FROM torneo_jugador WHERE id_torneos = ?");
            $b->execute(array($id));
            $org = $conexion->prepare("DELETE FROM torneo_organizador WHERE id_torneo = ?");
            $org->execute(array($id));
            $c = $conexion->prepare("DELETE FROM torneo WHERE id_torneo = ?");
            $c->execute(array($id));

            foreach ($npcs as $npc)
            {
                self::mdlBorrarNpcConvertidoSiHuerfano((int) $npc["id"], $conexion);
            }

            $conexion->commit();

            return $c->rowCount() > 0;
        }
        catch (PDOException $e)
        {
            $conexion->rollBack();
            return false;
        }
    }

    /* ============================================================
       IMAGEN POR DEFECTO DEL TORNEO
       Si no hay torneo_default.png, se copia default.png (misma
       carpeta blog). No pisa el archivo si ya existe.
       ============================================================ */
    public static function mdlAsegurarImgDefaultTorneo()
    {
        $dir = dirname(__DIR__).DIRECTORY_SEPARATOR."views".DIRECTORY_SEPARATOR."assets".DIRECTORY_SEPARATOR."img".DIRECTORY_SEPARATOR."blog".DIRECTORY_SEPARATOR;
        $destino = $dir."torneo_default.png";
        $origen = $dir."default.png";
        if (is_file($destino))
        {
            return true;
        }
        if (!is_file($origen))
        {
            return false;
        }

        return @copy($origen, $destino);
    }

    /* ============================================================
       FOTO DEL TORNEO
       JPG/PNG/GIF/WEBP, max 2 MB. Carpeta blog, igual que las
       tarjetas de Mis torneos / Blog Feo.
       ============================================================ */
    public static function mdlGuardarImgTorneo($archivo, &$error)
    {
        $error = "";
        if (!is_array($archivo) || !isset($archivo["error"]))
        {
            return "";
        }
        if ((int) $archivo["error"] === UPLOAD_ERR_NO_FILE)
        {
            return "";
        }
        if ((int) $archivo["error"] !== UPLOAD_ERR_OK)
        {
            $error = "No se ha podido subir la imagen.";
            return "";
        }
        if ((int) $archivo["size"] > 2 * 1024 * 1024)
        {
            $error = "La imagen no puede superar 2 MB.";
            return "";
        }
        $tmp = $archivo["tmp_name"];
        $info = @getimagesize($tmp);
        if ($info === false)
        {
            $error = "El archivo no es una imagen valida.";
            return "";
        }
        $tipos = array(IMAGETYPE_JPEG => "jpg", IMAGETYPE_PNG => "png", IMAGETYPE_GIF => "gif");
        if (defined("IMAGETYPE_WEBP"))
        {
            $tipos[IMAGETYPE_WEBP] = "webp";
        }
        $tipo = isset($info[2]) ? $info[2] : 0;
        if (!isset($tipos[$tipo]))
        {
            $error = "Usa una imagen JPG, PNG, GIF o WEBP.";
            return "";
        }
        $nombre = "tor_".bin2hex(random_bytes(4)).".".$tipos[$tipo];
        $dir = dirname(__DIR__).DIRECTORY_SEPARATOR."views".DIRECTORY_SEPARATOR."assets".DIRECTORY_SEPARATOR."img".DIRECTORY_SEPARATOR."blog".DIRECTORY_SEPARATOR;
        if (!is_dir($dir))
        {
            $error = "No se ha podido guardar la imagen.";
            return "";
        }
        if (!move_uploaded_file($tmp, $dir.$nombre))
        {
            $error = "No se ha podido guardar la imagen.";
            return "";
        }

        return $nombre;
    }

}