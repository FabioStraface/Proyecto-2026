<?php
/* ============================================================
   ALTA DE TORNEO
   ============================================================ */
$errorForm = isset($errorFormTorneo) ? $errorFormTorneo : "";
$regiones = RegionModel::mdlSacarRegiones("region");
$torneo = array(
    "id_torneo" => 0,
    "nombre" => "",
    "descripcion" => "",
    "img" => "torneo_default.png",
    /* Valor inicial de muestra; el admin puede cambiar el inicio a cualquier fecha. */
    "fecha_inicio" => date("Y-m-d H:i:s", strtotime("+1 day")),
    "fecha_fin" => date("Y-m-d H:i:s", strtotime("+2 day")),
    "max_entrant" => 32,
    "precio" => 5.00,
    "id_region" => 1,
    "estado" => 0
);
$esNuevo = true;
include __DIR__."/torneo-form.php";
