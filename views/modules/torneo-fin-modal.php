<?php
/* ============================================================
   MODAL: TORNEO FINALIZADO
   Solo si acaba de cerrarse por Grand Final (H) o reset (X).
   La sesion se consume aqui para que un F5 no lo vuelva a abrir.
   ============================================================ */
$avisoFinTorneo = null;
if (!empty($_SESSION["aviso_torneo_fin"]) && is_array($_SESSION["aviso_torneo_fin"]))
{
    $avisoFinTorneo = $_SESSION["aviso_torneo_fin"];
    unset($_SESSION["aviso_torneo_fin"]);
}
if (!$avisoFinTorneo)
{
    return;
}

$finNombre = isset($avisoFinTorneo["nombre"]) ? (string) $avisoFinTorneo["nombre"] : "";
$finCampeon = isset($avisoFinTorneo["campeon"]) ? (string) $avisoFinTorneo["campeon"] : "";
$finReset = !empty($avisoFinTorneo["reset"]);
$finVia = $finReset ? "Grand Final Reset" : "Grand Final";
?>
<div id="tf-fin-modal" class="tf-fin-overlay" hidden>
    <div class="tf-fin-card" role="dialog" aria-modal="true" aria-labelledby="tf-fin-titulo">
        <button type="button" class="tf-fin-x js-tf-fin-cerrar" aria-label="Cerrar">&times;</button>
        <div class="tf-fin-copa" aria-hidden="true">🏆</div>
        <p class="tf-fin-via"><?php echo htmlspecialchars($finVia, ENT_QUOTES, "UTF-8"); ?></p>
        <h2 id="tf-fin-titulo" class="tf-fin-titulo">El torneo está finalizado</h2>
        <p class="tf-fin-gracias">Gracias por jugarlo.</p>
        <?php
            if ($finNombre !== "")
            {
        ?>
        <p class="tf-fin-nombre"><?php echo htmlspecialchars($finNombre, ENT_QUOTES, "UTF-8"); ?></p>
        <?php
            }
            if ($finCampeon !== "")
            {
        ?>
        <p class="tf-fin-campeon">Campeón: <strong><?php echo htmlspecialchars($finCampeon, ENT_QUOTES, "UTF-8"); ?></strong></p>
        <?php
            }
        ?>
        <button type="button" class="tf-fin-ok js-tf-fin-cerrar">Aceptar</button>
    </div>
</div>
