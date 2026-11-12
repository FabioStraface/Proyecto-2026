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
        $consulta = $conexion->query("SELECT usuario FROM jugador WHERE usuario='$usuario' AND pass='$password'");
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
            WHERE usuario NOT LIKE 'NPC%' AND usuario <> 'admin'");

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

}