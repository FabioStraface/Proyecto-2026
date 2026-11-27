<?php
/* ============================================================
   SEGUNDO NAVBAR DEL TORNEO
   Va debajo del bloque azul. Ver torneo vuelve a la ficha.
   Pools, Top 16, Participantes y Posicionamiento (cerrado).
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

/* Volver a la ficha publica /torneo/{id} (tnav, sin sidebar). */
$hrefVerTorneo = Ruta::url("torneo", $idNavTorneo);
?>
<nav class="tnav" aria-label="Navegación del torneo">
    <a class="tnav-link" href="<?php echo htmlspecialchars($hrefVerTorneo, ENT_QUOTES, "UTF-8"); ?>">Ver torneo</a>
    <?php
        if ($sinIniciarNav)
        {
    ?>
    <a class="tnav-link" href="#">Regístrate al torneo</a>
    <?php
        }
        else
        {
    ?>
    <a class="<?= $clasePools ?>" href="<?= Ruta::url('torneo-resumen', $idNavTorneo) ?>">Pools</a>
    <a class="<?= $claseTop16 ?>" href="<?= Ruta::url('bracket-final', $idNavTorneo) ?>">Bracket Top 16</a>
    <?php
        }
    ?>
    <a class="<?= $clasePart ?>" href="<?= Ruta::url('torneo-participantes', $idNavTorneo) ?>">Participantes</a>
    <?php
        if ($torneoCerradoNav) 
        {
    ?>
    <a class="<?= $clasePos ?>" href="<?= Ruta::url('torneo-posicionamiento', $idNavTorneo) ?>">Posicionamiento</a>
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
        /* Permiso: admin, creador u organizador de ESTE torneo. */
        $puedeCuadroNav = TorneoController::ctrPuedeGestionarCuadro($idNavTorneo);
        /* Login con vuelta a esta pantalla (reportar / Jugar sin sesion). */
        $estaLogueadoNav = isset($_SESSION["id"]);
        $hrefLoginCuadro = Ruta::url("login", 0, array("volver" => Ruta::rutaActualRel()));

        if ($pasoJugar)
        {
    ?>
    <form class="tnav-jugar-form" method="post" action="">
        <input type="hidden" name="jugar_auto" value="1">
        <?php
            if ($puedeCuadroNav)
            {
        ?>
        <button type="submit" class="tnav-jugar">Jugar <?= htmlspecialchars($pasoJugar['etiqueta']) ?></button>
        <?php
            }
            else
            {
        ?>
        <!-- Sin permiso: no envia POST; el JS abre el modal. -->
        <button type="button" class="tnav-jugar js-tnav-jugar-bloqueo">Jugar <?= htmlspecialchars($pasoJugar['etiqueta']) ?></button>
        <?php
            }
        ?>
    </form>
    <?php
        }
    ?>
</nav>
<script>
    /* Flags para reportar y Jugar (torneo.js los lee). */
    window.puedeGestionarCuadro = <?php echo $puedeCuadroNav ? "true" : "false"; ?>;
    window.torneoCerradoCuadro = <?php echo $torneoCerradoNav ? "true" : "false"; ?>;
    window.estaLogueadoCuadro = <?php echo $estaLogueadoNav ? "true" : "false"; ?>;
    window.urlLoginCuadro = <?php echo json_encode($hrefLoginCuadro); ?>;
</script>
<?php
    include_once __DIR__.DIRECTORY_SEPARATOR."torneo-permiso-modal.php";
    include_once __DIR__.DIRECTORY_SEPARATOR."torneo-fin-modal.php";
?>
