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
        $destinoJugar = "torneo-resumen&id=".$idJugar;
    }

    header("Location: ".$destinoJugar);
    exit;
}
?>
