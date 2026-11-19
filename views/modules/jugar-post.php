<?php
/* ============================================================
   POST DEL BOTON JUGAR
   Solo se acepta desde el cuadro de una pool o desde Top 16.
   Simula la siguiente ola DE ESA PANTALLA y redirige con anim=1.
   ============================================================ */
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['jugar_auto']) && isset($_GET['id']))
{
    $idJugar = (int) $_GET['id'];
    $rutaJugar = isset($_GET['ruta']) ? $_GET['ruta'] : "";

    /* Destino de esta pantalla: login si no hay sesion; si hay y
       no eres creador/organizador, se queda aqui sin simular. */
    if ($rutaJugar == "bracket-pools" && isset($_GET['pool']))
    {
        $volverJugar = Ruta::url("bracket-pools", $idJugar, array("pool" => (int) $_GET['pool']));
    }
    elseif ($rutaJugar == "bracket-final")
    {
        $volverJugar = Ruta::url("bracket-final", $idJugar);
    }
    else
    {
        $volverJugar = Ruta::url("torneo-resumen", $idJugar);
    }
    if (!isset($_SESSION["id"]))
    {
        header("Location: ".Ruta::abs(Ruta::url("login", 0, array("volver" => $volverJugar))));
        exit;
    }
    if (!TorneoController::ctrPuedeGestionarCuadro($idJugar))
    {
        header("Location: ".Ruta::abs($volverJugar));
        exit;
    }

    $partidasJugar = new PartidasController();

    if ($rutaJugar == "bracket-pools" && isset($_GET['pool']))
    {
        $destinoJugar = $partidasJugar->ctrEjecutarJugar($idJugar, "pool", (int) $_GET['pool']);
    }
    elseif ($rutaJugar == "bracket-final")
    {
        $destinoJugar = $partidasJugar->ctrEjecutarJugar($idJugar, "t16", 0);
    }
    else
    {
        $destinoJugar = Ruta::url("torneo-resumen", $idJugar);
    }

    header("Location: ".Ruta::abs($destinoJugar));
    exit;
}
?>
