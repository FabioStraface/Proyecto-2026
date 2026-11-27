<?php
require_once("conexion.model.php");

class PagoModel {

    /* ============================================================
       ALTA DE UN COBRO PENDIENTE
       Antes de redirigir a PayPal o Stripe.
       ============================================================ */
    public static function mdlCrearPago($idTorneo, $idJugador, $metodo, $importe, $proveedor)
    {
        $conexion = Conexion::conectar();
        $sql = "INSERT INTO pago (id_torneo, id_jugador, metodo, estado, importe, moneda, proveedor, creado)
            VALUES (?, ?, ?, 'pendiente', ?, 'EUR', ?, NOW())";
        $sentencia = $conexion->prepare($sql);
        $ok = $sentencia->execute(array(
            (int) $idTorneo,
            (int) $idJugador,
            $metodo,
            $importe,
            $proveedor
        ));

        return $ok ? (int) $conexion->lastInsertId() : 0;
    }

    public static function mdlSacarPago($id)
    {
        $conexion = Conexion::conectar();
        $sentencia = $conexion->prepare("SELECT * FROM pago WHERE id = ? LIMIT 1");
        $sentencia->execute(array((int) $id));
        $fila = $sentencia->fetch(PDO::FETCH_ASSOC);

        return $fila ? $fila : null;
    }

    public static function mdlSacarPagoPorExterno($proveedor, $idExterno)
    {
        $conexion = Conexion::conectar();
        $sentencia = $conexion->prepare("SELECT * FROM pago
            WHERE proveedor = ? AND id_externo = ? LIMIT 1");
        $sentencia->execute(array($proveedor, $idExterno));
        $fila = $sentencia->fetch(PDO::FETCH_ASSOC);

        return $fila ? $fila : null;
    }

    public static function mdlPagoPagadoDeInscripcion($idTorneo, $idJugador)
    {
        $conexion = Conexion::conectar();
        $sentencia = $conexion->prepare("SELECT * FROM pago
            WHERE id_torneo = ? AND id_jugador = ? AND estado = 'pagado'
            ORDER BY id DESC LIMIT 1");
        $sentencia->execute(array((int) $idTorneo, (int) $idJugador));
        $fila = $sentencia->fetch(PDO::FETCH_ASSOC);

        return $fila ? $fila : null;
    }

    public static function mdlPonerExterno($id, $idExterno)
    {
        $conexion = Conexion::conectar();
        $sentencia = $conexion->prepare("UPDATE pago SET id_externo = ? WHERE id = ?");

        return $sentencia->execute(array($idExterno, (int) $id));
    }

    public static function mdlMarcarPagado($id)
    {
        $conexion = Conexion::conectar();
        $sentencia = $conexion->prepare("UPDATE pago
            SET estado = 'pagado', pagado_en = NOW() WHERE id = ? AND estado = 'pendiente'");
        $sentencia->execute(array((int) $id));

        return $sentencia->rowCount() > 0;
    }

    public static function mdlMarcarEstado($id, $estado)
    {
        $conexion = Conexion::conectar();
        $sentencia = $conexion->prepare("UPDATE pago SET estado = ? WHERE id = ?");

        return $sentencia->execute(array($estado, (int) $id));
    }

    /* Misma PDO si venimos de una transaccion (borrar torneo / NPC). */
    private static function mdlConexionPago($conexion)
    {
        return ($conexion instanceof PDO) ? $conexion : Conexion::conectar();
    }

    /* ============================================================
       BORRAR COBROS
       Al desapuntar, borrar jugador o borrar torneo.
       No hay reembolso en PayPal/Stripe: solo se quita la fila local.
       ============================================================ */
    public static function mdlBorrarPagosDeInscripcion($idTorneo, $idJugador, $conexion = null)
    {
        $cx = self::mdlConexionPago($conexion);
        $sentencia = $cx->prepare("DELETE FROM pago WHERE id_torneo = ? AND id_jugador = ?");

        return $sentencia->execute(array((int) $idTorneo, (int) $idJugador));
    }

    public static function mdlBorrarPagosDeTorneo($idTorneo, $conexion = null)
    {
        $cx = self::mdlConexionPago($conexion);
        $sentencia = $cx->prepare("DELETE FROM pago WHERE id_torneo = ?");

        return $sentencia->execute(array((int) $idTorneo));
    }

    public static function mdlBorrarPagosDeJugador($idJugador, $conexion = null)
    {
        $cx = self::mdlConexionPago($conexion);
        $sentencia = $cx->prepare("DELETE FROM pago WHERE id_jugador = ?");

        return $sentencia->execute(array((int) $idJugador));
    }
}
