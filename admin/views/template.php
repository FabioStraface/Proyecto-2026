<?php
/* ============================================================
   PLANTILLA ADMIN (SB Admin 2)
   Login va sin sidebar. El resto exige sesion admin y carga
   cabecera + modulo + pie.
   ============================================================ */
$ruta = isset($_GET["ruta"]) ? (string) $_GET["ruta"] : "inicio";
$modulos = array(
    "inicio",
    "login",
    "logout",
    "jugadores",
    "jugador-nuevo",
    "jugador-editar",
    "torneos",
    "torneo-nuevo",
    "torneo-editar",
    "personajes",
    "personaje-editar",
    "regiones",
    "region-editar",
    "temporadas"
);

if ($ruta === "login")
{
    include __DIR__."/modules/login.php";
    return;
}

if ($ruta === "logout")
{
    include __DIR__."/modules/logout.php";
    return;
}

AdminController::ctrExigirAdmin();

if (!in_array($ruta, $modulos, true))
{
    $ruta = "404";
}

/* ============================================================
   POST (guardar / borrar) ANTES de pintar HTML
   Si se redirige despues de cabecera.php, PHP suelta
   "headers already sent".
   ============================================================ */
$adminCtrl = new AdminController();
$adminCtrl->ctrBorrarJugador();
$adminCtrl->ctrBorrarTorneo();
$adminCtrl->ctrBorrarPersonaje();
$adminCtrl->ctrBorrarRegion();
$errorFormJugador = $adminCtrl->ctrGuardarJugador();
$errorFormTorneo = $adminCtrl->ctrGuardarTorneo();
$errorFormPersonaje = $adminCtrl->ctrGuardarPersonaje();
$errorFormRegion = $adminCtrl->ctrGuardarRegion();

include __DIR__."/modules/cabecera.php";
include __DIR__."/modules/".$ruta.".php";
include __DIR__."/modules/pie.php";
