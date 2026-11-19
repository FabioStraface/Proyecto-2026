<?php
/* ============================================================
   EDICION DE TORNEO
   ============================================================ */
$errorForm = isset($errorFormTorneo) ? $errorFormTorneo : "";
$id = isset($_GET["id"]) ? (int) $_GET["id"] : 0;
$torneo = AdminModel::mdlSacarTorneo($id);
if (!$torneo)
{
    echo '<div class="alert alert-danger">No se ha encontrado el torneo.</div>';
    echo '<a href="torneos" class="btn btn-secondary">Volver</a>';
    return;
}
$regiones = RegionModel::mdlSacarRegiones("region");
$esNuevo = false;
include __DIR__."/torneo-form.php";
