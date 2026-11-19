<?php
/* ============================================================
   EDICION DE JUGADOR
   ============================================================ */
$errorForm = isset($errorFormJugador) ? $errorFormJugador : "";
$id = isset($_GET["id"]) ? (int) $_GET["id"] : 0;
$jugador = AdminModel::mdlSacarJugador($id);
if (!$jugador)
{
    echo '<div class="alert alert-danger">No se ha encontrado el jugador.</div>';
    echo '<a href="jugadores" class="btn btn-secondary">Volver</a>';
    return;
}
$regiones = RegionModel::mdlSacarRegiones("region");
$listaTorneos = AdminModel::mdlListarTorneos();
$esNuevo = false;
include __DIR__."/jugador-form.php";
