<?php
/* ============================================================
   ALTA DE JUGADOR
   ============================================================ */
$errorForm = isset($errorFormJugador) ? $errorFormJugador : "";
$regiones = RegionModel::mdlSacarRegiones("region");
$jugador = array(
    "id" => 0,
    "usuario" => "",
    "nombre" => "",
    "apellidos" => "",
    "puntuacion" => 0,
    "id_region" => 1
);
$esNuevo = true;
include __DIR__."/jugador-form.php";
