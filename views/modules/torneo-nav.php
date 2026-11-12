<?php
/* ============================================================
   SEGUNDO NAVBAR DEL TORNEO
   Va debajo del bloque azul. Pools, Top 16, Participantes
   y Posicionamiento (este ultimo solo si estado = true).
   ============================================================ */
$idNavTorneo = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$rutaNav = isset($_GET['ruta']) ? $_GET['ruta'] : "";
$torneoCerradoNav = !empty($valor['estado']);
/* Si aun no empieza: enlace vacio en lugar de Pools / Top 16. */
$ctrlNavTorneo = new TorneoController();
$sinIniciarNav = $ctrlNavTorneo->ctrTorneoSinIniciar($valor);

$clasePools = ($rutaNav == "torneo-resumen" || $rutaNav == "bracket-pools") ? "tnav-link tnav-on" : "tnav-link";
$claseTop16 = ($rutaNav == "bracket-final") ? "tnav-link tnav-on" : "tnav-link";
$clasePart = ($rutaNav == "torneo-participantes") ? "tnav-link tnav-on" : "tnav-link";
$clasePos = ($rutaNav == "torneo-posicionamiento") ? "tnav-link tnav-on" : "tnav-link";
?>
<nav class="tnav" aria-label="Navegacion del torneo">
    <?php
        if ($sinIniciarNav)
        {
    ?>
    <a class="tnav-link" href="#">Registrate al torneo</a>
    <?php
        }
        else
        {
    ?>
    <a class="<?= $clasePools ?>" href="torneo-resumen&id=<?= $idNavTorneo ?>">Pools</a>
    <a class="<?= $claseTop16 ?>" href="bracket-final&id=<?= $idNavTorneo ?>">Bracket Top 16</a>
    <?php
        }
    ?>
    <a class="<?= $clasePart ?>" href="torneo-participantes&id=<?= $idNavTorneo ?>">Participantes</a>
    <?php
        if ($torneoCerradoNav) 
        {
    ?>
    <a class="<?= $clasePos ?>" href="torneo-posicionamiento&id=<?= $idNavTorneo ?>">Posicionamiento</a>
    <?php
        }

        /* ============================================================
           BOTON JUGAR
           Solo en el cuadro de una pool (la ronda de ESA pool) o
           en Top 16 cuando las 4 pools ya han cerrado. No sale
           en resumen, participantes, ni si esa pool ya termino.
           ============================================================ */
        $pasoJugar = null;
        if (!$torneoCerradoNav && $idNavTorneo > 0)
        {
            $partidasNav = new PartidasController();
            if ($rutaNav == "bracket-pools" && isset($_GET['pool']))
            {
                $pasoJugar = $partidasNav->ctrSacarSiguientePasoJugar($idNavTorneo, "pool", (int) $_GET['pool']);
            }
            elseif ($rutaNav == "bracket-final")
            {
                $pasoJugar = $partidasNav->ctrSacarSiguientePasoJugar($idNavTorneo, "t16", 0);
            }
        }
        if ($pasoJugar)
        {
    ?>
    <form class="tnav-jugar-form" method="post" action="">
        <input type="hidden" name="jugar_auto" value="1">
        <button type="submit" class="tnav-jugar">Jugar <?= htmlspecialchars($pasoJugar['etiqueta']) ?></button>
    </form>
    <?php
        }
    ?>
</nav>
