<?php
  
require_once("conexion.model.php");

class UsuariosModel {

    public static function mdlSacarUsu($tabla, $id)/*Sacar registros del usuario mediante el id*/
    {
        $conexion = Conexion::conectar();
        $consulta = $conexion->query("SELECT * FROM $tabla WHERE id LIKE '$id'");
        $registros = $consulta->fetch();
        return $registros;

        $sentencia->close();
        $sentencia = null;
    }

    static public function mdlsacar_num_usuario($usuario,$password)
    {
        $conexion = Conexion::conectar();
        $consulta = $conexion->query("SELECT usuario FROM jugador WHERE usuario='$usuario' AND pass='$password'
            AND LOWER(apellidos) <> 'npc'");
        $contador = $consulta->rowCount();

        return $contador;
    }

    /* ============================================================
       ¿EXISTE YA ESTE NICK?
       Una sola fila por usuario; no se clona por temporada.
       ============================================================ */
    static public function mdlExisteUsuario($usuario)
    {
        $conexion = Conexion::conectar();
        $sentencia = $conexion->prepare("SELECT id FROM jugador WHERE usuario = ? LIMIT 1");
        $sentencia->execute(array($usuario));

        return (bool) $sentencia->fetch();
    }

    static public function mdlanadir_usu($usuario,$nombre,$apellidos,$password)
    {
        $conexion = Conexion::conectar();
        $sql = "INSERT INTO jugador(usuario, pass, nombre, apellidos, puntuacion, img, img_equipo, id_region)
            VALUES (?, ?, ?, ?, 0, 'default.png', 'equipo_default.svg', 1)";
        $sentencia = $conexion->prepare($sql);
        $sentencia->execute(array($usuario,$password,$nombre,$apellidos));

        return $sentencia;
    }

    /* ============================================================
       TOTAL DE JUGADORES HUMANOS (sin NPC ni admin)
       Para la paginacion del listado.
       ============================================================ */
    static public function mdlTotalJugadoresLista()
    {
        $conexion = Conexion::conectar();
        $consulta = $conexion->query("SELECT id FROM jugador
            WHERE usuario NOT LIKE 'NPC%' AND usuario <> 'admin'
            AND LOWER(apellidos) <> 'npc'");

        return $consulta->rowCount();
    }

    /* ============================================================
       LISTADO PAGINADO POR PUNTOS
       Mas puntuacion primero; si empatan, por nick.
       ============================================================ */
    static public function mdlListarJugadoresPagina($inicio, $limite)
    {
        $inicio = (int) $inicio;
        $limite = (int) $limite;
        $conexion = Conexion::conectar();
        $consulta = $conexion->query("SELECT id, usuario, puntuacion, img, nombre, apellidos
            FROM jugador
            WHERE usuario NOT LIKE 'NPC%' AND usuario <> 'admin'
            AND LOWER(apellidos) <> 'npc'
            ORDER BY puntuacion DESC, usuario ASC
            LIMIT ".$inicio.",".$limite);

        return $consulta->fetchAll(PDO::FETCH_ASSOC);
    }

    static public function mdlsacarIdUsu($usuario)
    {
        $conexion = Conexion::conectar();
        $sentencia = $conexion->prepare("SELECT * FROM jugador WHERE usuario LIKE ? LIMIT 1");
        $sentencia->execute(array($usuario));
        $registros = $sentencia->fetch();
        $id_usu = $registros['id'];
        return $id_usu;
    }

    /* ============================================================
       BUSCAR JUGADOR POR NICK (para reutilizar NPC1, NPC2...)
       El segundo parametro se ignora: ya no hay filas por ciclo.
       ============================================================ */
    static public function mdlSacarUsuPorNick($usuario, $temporada = null)
    {
        $conexion = Conexion::conectar();
        $sentencia = $conexion->prepare("SELECT * FROM jugador WHERE usuario LIKE ? LIMIT 1");
        $sentencia->execute(array($usuario));

        return $sentencia->fetch();
    }

    /* ============================================================
       NICK YA USADO POR OTRO JUGADOR
       Al editar perfil no se cuenta el propio id.
       ============================================================ */
    static public function mdlNickOcupado($usuario, $idExcepto)
    {
        $conexion = Conexion::conectar();
        $sentencia = $conexion->prepare("SELECT id FROM jugador WHERE usuario = ? AND id <> ? LIMIT 1");
        $sentencia->execute(array($usuario, (int) $idExcepto));

        return (bool) $sentencia->fetch();
    }

    /* ============================================================
       GUARDAR DATOS DEL PERFIL
       pass e img vacios = no se tocan.
       ============================================================ */
    static public function mdlActualizarPerfil($id, $usuario, $nombre, $apellidos, $idRegion, $pass, $img)
    {
        $sql = "UPDATE jugador SET usuario = ?, nombre = ?, apellidos = ?, id_region = ?";
        $params = array($usuario, $nombre, $apellidos, (int) $idRegion);
        if ($pass !== "")
        {
            $sql .= ", pass = ?";
            $params[] = $pass;
        }
        if ($img !== "")
        {
            $sql .= ", img = ?";
            $params[] = $img;
        }
        $sql .= " WHERE id = ?";
        $params[] = (int) $id;
        $conexion = Conexion::conectar();
        $sentencia = $conexion->prepare($sql);

        return $sentencia->execute($params);
    }

    static public function mdlEditarUsu($tabla,$datos)
    {
       $conexion = Conexion::conectar();
 
       if ($conexion->exec("UPDATE $tabla SET usuario='".$datos['usuario']."', pass='".$datos['pass']."', img='".$datos['foto']."'
        WHERE id LIKE '".$datos['id']."'")) {
          return "SI";
       }else {
          return "Error";
       }
 
       $sentencia->close();
       $sentencia = null;
    }

    /* ============================================================
       SUMAR PUNTOS AL JUGADOR
       Se usa al reportar cada game: el ganador del game
       recibe puntuacion_conseguida en su total.
       ============================================================ */
    static public function mdlSumarPuntuacion($idJugador, $puntos)
    {
        $conexion = Conexion::conectar();
        $sentencia = $conexion->prepare("UPDATE jugador SET puntuacion = COALESCE(puntuacion, 0) + ? WHERE id LIKE ?");
        $respuesta = $sentencia->execute(array($puntos, $idJugador));

        return $respuesta;

        $sentencia->close();
        $sentencia = null;
    }

    /* ============================================================
       RESTAR PUNTOS (SUELO EN 0)
       Si un humano pierde un game contra un NPC, pierde
       entre 20 y 40 puntos de sorpresa.
       ============================================================ */
    static public function mdlRestarPuntuacion($idJugador, $puntos)
    {
        $conexion = Conexion::conectar();
        $sentencia = $conexion->prepare("UPDATE jugador SET puntuacion = GREATEST(0, COALESCE(puntuacion, 0) - ?) WHERE id LIKE ?");
        $respuesta = $sentencia->execute(array($puntos, $idJugador));

        return $respuesta;

        $sentencia->close();
        $sentencia = null;
    }

    /* ============================================================
       CREAR UN NPC
       usuario NPC1, NPC2... puntuacion 0 para que su seed sea alta.
       ============================================================ */
    static public function mdlCrearNpc($usuario)
    {
        $conexion = Conexion::conectar();
        $sentencia = $conexion->prepare("INSERT INTO jugador(usuario, pass, nombre, apellidos, puntuacion, img, img_equipo, id_region)
        VALUES (?, ?, ?, ?, 0, 'default.png', 'equipo_default.svg', 1)");
        $sentencia->execute(array($usuario, $usuario, $usuario, "NPC"));

        return $conexion->lastInsertId();

        $sentencia->close();
        $sentencia = null;
    }

    /* ============================================================
       ORGANIZADOR: TABLA torneo_organizador
       El mismo jugador (una sola fila) puede estar en varios
       torneos. El rol no vive en jugador.
       ============================================================ */
    public static function mdlEsOrganizadorTorneo($idJugador, $idTorneo)
    {
        $conexion = Conexion::conectar();
        $sentencia = $conexion->prepare("SELECT id_jugador FROM torneo_organizador
            WHERE id_jugador = ? AND id_torneo = ? LIMIT 1");
        $sentencia->execute(array((int) $idJugador, (int) $idTorneo));

        return (bool) $sentencia->fetch();
    }

    /* Un id de torneo que organice (el admin muestra uno en el desplegable). */
    public static function mdlPrimerTorneoQueOrganiza($idJugador)
    {
        $conexion = Conexion::conectar();
        $sentencia = $conexion->prepare("SELECT id_torneo FROM torneo_organizador
            WHERE id_jugador = ? ORDER BY id_torneo ASC LIMIT 1");
        $sentencia->execute(array((int) $idJugador));
        $fila = $sentencia->fetch(PDO::FETCH_ASSOC);

        return $fila ? (int) $fila["id_torneo"] : 0;
    }

    /* Alta del rol en este torneo. No duplica el jugador. */
    public static function mdlPonerOrganizador($idJugador, $idTorneo)
    {
        $conexion = Conexion::conectar();
        $alta = $conexion->prepare("INSERT IGNORE INTO torneo_organizador (id_torneo, id_jugador) VALUES (?, ?)");

        return $alta->execute(array((int) $idTorneo, (int) $idJugador));
    }

    /* Quita el rol solo en este torneo. */
    public static function mdlQuitarOrganizador($idJugador, $idTorneo)
    {
        $conexion = Conexion::conectar();
        $baja = $conexion->prepare("DELETE FROM torneo_organizador WHERE id_torneo = ? AND id_jugador = ?");

        return $baja->execute(array((int) $idTorneo, (int) $idJugador));
    }

    /* Admin: un solo torneo en el desplegable. Sustituye las filas de ese jugador. */
    public static function mdlFijarOrganizadorUnico($idJugador, $idTorneo)
    {
        $idJugador = (int) $idJugador;
        $idTorneo = (int) $idTorneo;
        $conexion = Conexion::conectar();
        $borrar = $conexion->prepare("DELETE FROM torneo_organizador WHERE id_jugador = ?");
        $borrar->execute(array($idJugador));
        if ($idTorneo > 0)
        {
            $alta = $conexion->prepare("INSERT IGNORE INTO torneo_organizador (id_torneo, id_jugador) VALUES (?, ?)");
            $alta->execute(array($idTorneo, $idJugador));
        }

        return true;
    }

    /* Al cerrar o borrar el torneo: nadie organiza ya ese evento. */
    public static function mdlLimpiarOrganizadoresDeTorneo($idTorneo)
    {
        $conexion = Conexion::conectar();
        $baja = $conexion->prepare("DELETE FROM torneo_organizador WHERE id_torneo = ?");

        return $baja->execute(array((int) $idTorneo));
    }

    /* Ids de jugadores que organizan este torneo. */
    public static function mdlIdsOrganizadoresTorneo($idTorneo)
    {
        $idTorneo = (int) $idTorneo;
        $conexion = Conexion::conectar();
        $sentencia = $conexion->prepare("SELECT id_jugador AS id FROM torneo_organizador WHERE id_torneo = ?");
        $sentencia->execute(array($idTorneo));
        $ids = array();
        foreach ($sentencia->fetchAll(PDO::FETCH_ASSOC) as $fila)
        {
            $ids[(int) $fila["id"]] = true;
        }

        return $ids;
    }

}