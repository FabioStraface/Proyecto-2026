<?php
  
require_once("conexion.model.php");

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
       Humanos, torneos, regiones y sets ya reportados.
       ============================================================ */
    public static function mdlCifrasCircuito()
    {
        $conexion = Conexion::conectar();
        $jugadores = $conexion->query("SELECT COUNT(*) FROM jugador
            WHERE usuario NOT LIKE 'NPC%' AND LOWER(apellidos) <> 'npc' AND usuario <> 'admin'");
        $torneos = $conexion->query("SELECT COUNT(*) FROM torneo");
        $regiones = $conexion->query("SELECT COUNT(*) FROM region");
        $sets = $conexion->query("SELECT COUNT(*) FROM partidas WHERE ganador IS NOT NULL AND ganador > 0");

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
       Solo borra la fila de torneo_jugador (el jugador sigue existiendo).
       ============================================================ */
    public static function mdlQuitarJugadorDeTorneo($idTorneo, $idJugador)
    {
        $conexion = Conexion::conectar();
        $sentencia = $conexion->prepare("DELETE FROM torneo_jugador WHERE id_torneos = ? AND id_jugador = ?");

        return $sentencia->execute(array((int) $idTorneo, (int) $idJugador));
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
    public static function mdlCrearTorneo($nombre, $descripcion, $inicio, $fin, $maxEntrant, $idRegion, $idUsuario, $idRanking, $img)
    {
        $img = trim((string) $img);
        if ($img === "")
        {
            /* Sin foto subida: nombre default y archivo si falta. */
            $img = "torneo_default.png";
            self::mdlAsegurarImgDefaultTorneo();
        }
        $conexion = Conexion::conectar();
        $sql = "INSERT INTO torneo (nombre, descripcion, fecha_inicio, fecha_fin, img, max_entrant, estado, id_ranking, id_region, id_usuario)
            VALUES (?, ?, ?, ?, ?, ?, 0, ?, ?, ?)";
        $sentencia = $conexion->prepare($sql);

        return $sentencia->execute(array(
            $nombre, $descripcion, $inicio, $fin, $img,
            (int) $maxEntrant, (int) $idRanking, (int) $idRegion, (int) $idUsuario
        ));
    }

    /* ============================================================
       EDITAR TORNEO DEL CREADOR (Mis torneos)
       Si $img va vacio, se deja la foto que ya tenia.
       ============================================================ */
    public static function mdlActualizarTorneo($id, $nombre, $descripcion, $inicio, $fin, $maxEntrant, $idRegion, $img = "")
    {
        $conexion = Conexion::conectar();
        $img = trim((string) $img);
        if ($img !== "")
        {
            $sql = "UPDATE torneo SET nombre = ?, descripcion = ?, fecha_inicio = ?, fecha_fin = ?,
                    img = ?, max_entrant = ?, id_region = ?
                WHERE id_torneo = ?";
            $params = array($nombre, $descripcion, $inicio, $fin, $img, (int) $maxEntrant, (int) $idRegion, (int) $id);
        }
        else
        {
            $sql = "UPDATE torneo SET nombre = ?, descripcion = ?, fecha_inicio = ?, fecha_fin = ?,
                    max_entrant = ?, id_region = ?
                WHERE id_torneo = ?";
            $params = array($nombre, $descripcion, $inicio, $fin, (int) $maxEntrant, (int) $idRegion, (int) $id);
        }
        $sentencia = $conexion->prepare($sql);

        return $sentencia->execute($params);
    }

    /* ============================================================
       BORRAR TORNEO
       Quita partidas, inscritos y el rol de organizador.
       No toca ranking ni puntuacion de jugadores.
       ============================================================ */
    public static function mdlBorrarTorneo($id)
    {
        $id = (int) $id;
        $conexion = Conexion::conectar();
        $conexion->beginTransaction();
        try
        {
            $a = $conexion->prepare("DELETE FROM partidas WHERE id_torneo = ?");
            $a->execute(array($id));
            $b = $conexion->prepare("DELETE FROM torneo_jugador WHERE id_torneos = ?");
            $b->execute(array($id));
            UsuariosModel::mdlLimpiarOrganizadoresDeTorneo($id);
            $c = $conexion->prepare("DELETE FROM torneo WHERE id_torneo = ?");
            $c->execute(array($id));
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