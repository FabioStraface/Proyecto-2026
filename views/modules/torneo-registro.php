<?php
/* ============================================================
   RESULTADOS DEL TORNEO (solo si ya termino)
   Lista smash: grupos Top 8 / 16 / 32 / 64 y puesto de cada uno.
   Icono = personaje mas usado en ESTE evento, no la foto de perfil.
   Clic en la fila abre el modal con los sets de ese jugador.
   ============================================================ */
include_once __DIR__.DIRECTORY_SEPARATOR."torneo-player-modal.php";

if (!function_exists("trNombreGrupo"))
{
    /* Bloque smash segun el puesto de doble eliminacion. */
    function trNombreGrupo($puesto)
    {
        $p = (int) $puesto;
        if ($p <= 7)
        {
            return "Top 8";
        }
        if ($p <= 13)
        {
            return "Top 16";
        }
        if ($p <= 25)
        {
            return "Top 32";
        }

        return "Top 64";
    }
}

if (empty($valor['estado']))
{
    return;
}

$idRegTorneo = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($idRegTorneo < 1)
{
    return;
}

$ctrlRegPart = new PartidasController();
$ctrlRegTemp = new TemporadaController();
$ctrlRegPf = new PerfilController();
$inscritosReg = $torneo->ctrSacarInscritosTorneo($idRegTorneo);
$standingReg = $ctrlRegPart->ctrSacarStandingParticipantes($idRegTorneo, $inscritosReg);
$mainsReg = $ctrlRegPart->ctrMainsDelTorneo($idRegTorneo);
if (!$standingReg)
{
    return;
}

/* Sets cerrados + mapas para el modal (nick, seed, puesto). */
$maxReg = isset($valor['max_entrant']) ? (int) $valor['max_entrant'] : 32;
$setsReg = $ctrlRegPart->ctrSacarSetsCompletosTorneo($idRegTorneo);
$nicksReg = array();
$seedsReg = array();
foreach ($inscritosReg as $insReg)
{
    $idInsReg = (int) $insReg['id_jugador'];
    $nicksReg[$idInsReg] = $insReg['usuario'];
    $seedsReg[$idInsReg] = (int) $insReg['seed'];
}
$puestosReg = array();
foreach ($standingReg as $filaMapa)
{
    $puestosReg[(int) $filaMapa['id']] = (int) $filaMapa['puesto'];
}
$setsPorJug = array();
foreach ($setsReg as $setReg)
{
    if ((int) $setReg['g1'] == (int) $setReg['g2'])
    {
        continue;
    }
    $setsPorJug[(int) $setReg['j1']][] = $setReg;
    $setsPorJug[(int) $setReg['j2']][] = $setReg;
}
$nombreEvReg = isset($valor['nombre']) ? (string) $valor['nombre'] : "Torneo";
$idsModalReg = array();
foreach ($standingReg as $filaIds)
{
    $idsModalReg[] = (int) $filaIds['id'];
}
?>
<!-- Resultados: cada humano con su puesto, solo torneo cerrado -->
<section class="tr-reg" aria-label="Resultados del torneo">
    <h2 class="tr-reg-h">Resultados del torneo</h2>
    <?php
        $grupoAct = "";
        $puestoAct = 0;
        foreach ($standingReg as $filaReg)
        {
            $puestoReg = isset($filaReg['puesto']) ? (int) $filaReg['puesto'] : 0;
            $grupoReg = trNombreGrupo($puestoReg);
            if ($grupoReg != $grupoAct)
            {
                $grupoAct = $grupoReg;
                $puestoAct = 0;
    ?>
    <h3 class="tr-reg-sec"><?php echo htmlspecialchars($grupoReg); ?></h3>
    <?php
            }
            /* En Top 16+ agrupo por el mismo puesto (Fuera en 9º, 13º...). */
            if ($puestoReg > 7 && $puestoReg != $puestoAct)
            {
                $puestoAct = $puestoReg;
    ?>
    <p class="tr-reg-sub">Fuera en <?php echo $ctrlRegPf->ctrTextoPuesto($puestoReg); ?></p>
    <?php
            }
            $idJugReg = (int) $filaReg['id'];
            $nickReg = (string) $filaReg['usuario'];
            $emojiReg = isset($mainsReg[$idJugReg]) ? $mainsReg[$idJugReg] : "❔";
            $srcFlagReg = $ctrlRegTemp->ctrBanderaRegion(isset($filaReg['id_region']) ? $filaReg['id_region'] : 0);
            $deltaReg = isset($filaReg['bloques']) ? (int) $filaReg['bloques'] : 0;
            $txtPuestoReg = $ctrlRegPf->ctrTextoPuesto($puestoReg);
            $wlReg = (int) $filaReg['wins']."–".(int) $filaReg['losses'];
    ?>
    <!-- Fila clicable: abre el modal de sets de este jugador -->
    <div
        class="tr-reg-row"
        role="button"
        tabindex="0"
        <?php echo trPmAttrsOpen($idJugReg, $idRegTorneo, $nickReg, $emojiReg, $txtPuestoReg, $wlReg, (int) $filaReg['seed'], $maxReg, $nombreEvReg); ?>
    >
        <!-- Bloque izquierdo: nick crece y come el hueco hasta el puesto. -->
        <span class="tr-reg-info">
            <span class="tr-reg-char" aria-hidden="true"><?php echo $emojiReg; ?></span>
            <span class="tr-reg-nick"><?php echo htmlspecialchars($nickReg); ?></span>
            <span class="tr-reg-seed">#<?php echo (int) $filaReg['seed']; ?></span>
            <img class="tr-reg-flag" src="<?php echo htmlspecialchars($srcFlagReg); ?>" alt="">
            <span class="tr-reg-wl"><?php echo htmlspecialchars($wlReg); ?></span>
            <span class="tr-reg-mov">
                <?php
                    if ($deltaReg > 0)
                    {
                ?>
                <span class="rk-tri rk-tri-up"></span>
                <span class="rk-delta rk-delta-up"><?php echo $deltaReg; ?></span>
                <?php
                    }
                    elseif ($deltaReg < 0)
                    {
                ?>
                <span class="rk-tri rk-tri-down"></span>
                <span class="rk-delta rk-delta-down"><?php echo -$deltaReg; ?></span>
                <?php
                    }
                ?>
            </span>
        </span>
        <span class="tr-reg-place"><?php echo htmlspecialchars($txtPuestoReg); ?></span>
    </div>
    <?php
        }
    ?>
</section>
<?php
    trPmPintarPlantillas($idRegTorneo, $maxReg, $idsModalReg, $setsPorJug, $nicksReg, $seedsReg, $puestosReg, $ctrlRegPart, $ctrlRegPf);
    trPmPintarOverlay();
