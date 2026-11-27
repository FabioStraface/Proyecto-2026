<?php
/* ============================================================
   TORNEOS DISPUTADOS
   Lista tipo smash: imagen, nombre, fecha, seed, puesto y flecha.
   El encabezado abre la ficha del torneo. El chevron abre los sets.
   Nick (yo o rival) abre el modal de partidas de ese jugador.
   ============================================================ */
include_once __DIR__.DIRECTORY_SEPARATOR."torneo-player-modal.php";

$eventosPf = $perfil['eventos'];
$rosterPf = PersonajeController::ctrSacarRoster();
$partidasPf = new PartidasController();
$torneoPf = new TorneoController();
$tempPubPf = (int) $perfil['tempPub'];
$puestoRankPf = $perfil['puestoRank'];
?>
<section class="pf-wrap">
    <div class="pf-inner">
        <p class="pf-count"><?php echo count($eventosPf); ?> torneos</p>
        <?php
            if (!$eventosPf)
            {
        ?>
        <p class="pf-empty">Este jugador aún no ha disputado torneos.</p>
        <?php
            }
            else
            {
        ?>
        <ul class="pf-ev-list">
            <?php
                foreach ($eventosPf as $iEv => $ev)
                {
                    $bloques = (int) $ev['bloques'];
                    $srcImg = "views/assets/img/blog/".htmlspecialchars($ev['img'])."?v=3";
                    $fechaEv = date("d/m/Y", strtotime($ev['fecha_inicio']));
            ?>
            <li class="pf-ev">
                <div class="pf-ev-top">
                <!-- Nombre e imagen: van a la pagina del torneo -->
                <a class="pf-ev-go" href="<?php echo Ruta::url('torneo', (int) $ev['id_torneo']); ?>">
                    <img class="pf-ev-img" src="<?php echo $srcImg; ?>" alt="">
                    <span class="pf-ev-meta">
                        <strong><?php echo htmlspecialchars($ev['nombre']); ?></strong>
                        <span><?php echo htmlspecialchars($ev['lugar']); ?> · <?php echo $fechaEv; ?></span>
                    </span>
                    <span class="pf-ev-result">
                        <?php
                            if ($ev['seed'] > 0)
                            {
                        ?>
                        <span class="pf-ev-seed">#<?php echo (int) $ev['seed']; ?></span>
                        <?php
                            }
                            if ($bloques > 0)
                            {
                        ?>
                        <span class="rk-tri rk-tri-up"></span>
                        <span class="rk-delta rk-delta-up"><?php echo $bloques; ?></span>
                        <?php
                            }
                            elseif ($bloques < 0)
                            {
                        ?>
                        <span class="rk-tri rk-tri-down"></span>
                        <span class="rk-delta rk-delta-down"><?php echo -$bloques; ?></span>
                        <?php
                            }
                        ?>
                        <strong><?php echo htmlspecialchars($ev['textoPuesto']); ?></strong>
                        <span class="pf-ev-field">/ <?php echo (int) $ev['max_entrant']; ?></span>
                    </span>
                </a>
                <!-- Chevron: solo abre o cierra los sets de este evento -->
                <button type="button" class="pf-ev-toggle" data-pf-ev="<?php echo (int) $iEv; ?>" aria-label="Ver sets">▾</button>
                </div>
                <div class="pf-ev-sets" data-pf-sets="<?php echo (int) $iEv; ?>" hidden>
                    <?php
                        /* Datos del torneo para el modal de cada nick. */
                        $idEvPf = (int) $ev['id_torneo'];
                        $maxEvPf = (int) $ev['max_entrant'];
                        $nombreEvPf = (string) $ev['nombre'];
                        $inscritosEvPf = $torneoPf->ctrSacarInscritosTorneo($idEvPf);
                        $standingEvPf = $partidasPf->ctrSacarStandingParticipantes($idEvPf, $inscritosEvPf);
                        $mainsEvPf = $partidasPf->ctrMainsDelTorneo($idEvPf);
                        $setsEvPf = $partidasPf->ctrSacarSetsCompletosTorneo($idEvPf);
                        $nicksEvPf = array();
                        $seedsEvPf = array();
                        foreach ($inscritosEvPf as $insEvPf)
                        {
                            $idInsEv = (int) $insEvPf['id_jugador'];
                            $nicksEvPf[$idInsEv] = $insEvPf['usuario'];
                            $seedsEvPf[$idInsEv] = (int) $insEvPf['seed'];
                        }
                        $puestosEvPf = array();
                        $wlEvPf = array();
                        $placeEvPf = array();
                        foreach ($standingEvPf as $filaEvPf)
                        {
                            $idFilaEv = (int) $filaEvPf['id'];
                            $puestosEvPf[$idFilaEv] = (int) $filaEvPf['puesto'];
                            $wlEvPf[$idFilaEv] = (int) $filaEvPf['wins']."–".(int) $filaEvPf['losses'];
                            $placeEvPf[$idFilaEv] = $ctrlPf->ctrTextoPuesto((int) $filaEvPf['puesto']);
                        }
                        $setsPorJugEv = array();
                        foreach ($setsEvPf as $setEvPf)
                        {
                            if ((int) $setEvPf['g1'] == (int) $setEvPf['g2'])
                            {
                                continue;
                            }
                            $setsPorJugEv[(int) $setEvPf['j1']][] = $setEvPf;
                            $setsPorJugEv[(int) $setEvPf['j2']][] = $setEvPf;
                        }
                        /* Si el standing no trae al dueño del perfil, uso el resumen del evento. */
                        if (!isset($wlEvPf[$idPerfil]))
                        {
                            $wYoPf = 0;
                            $lYoPf = 0;
                            foreach ($ev['sets'] as $setWl)
                            {
                                if ((int) $setWl['gYo'] == (int) $setWl['gRival'])
                                {
                                    continue;
                                }
                                if ((int) $setWl['gYo'] > (int) $setWl['gRival'])
                                {
                                    $wYoPf++;
                                }
                                else
                                {
                                    $lYoPf++;
                                }
                            }
                            $wlEvPf[$idPerfil] = $wYoPf."–".$lYoPf;
                            $placeEvPf[$idPerfil] = $ev['textoPuesto'];
                        }
                        $idsModalEv = array($idPerfil);
                        foreach ($ev['sets'] as $set)
                        {
                            if ($set['gYo'] == $set['gRival'])
                            {
                                continue;
                            }
                            $ganoSet = ($set['gYo'] > $set['gRival']);
                            $idR = (int) $set['idRival'];
                            $nickR = isset($perfil['nicks'][$idR]) ? $perfil['nicks'][$idR] : "Rival";
                            $charYo = 0;
                            if ($set['charsYo'])
                            {
                                $charYo = (int) $set['charsYo'][count($set['charsYo']) - 1];
                            }
                            $charR = 0;
                            if ($set['charsRival'])
                            {
                                $charR = (int) $set['charsRival'][count($set['charsRival']) - 1];
                            }
                            $emojiYo = ($charYo && isset($rosterPf[$charYo])) ? $rosterPf[$charYo]['emoji'] : "";
                            $emojiR = ($charR && isset($rosterPf[$charR])) ? $rosterPf[$charR]['emoji'] : "";
                            /* WR1 P1 en pool; solo WR1/GF... en Top 16 */
                            $tagRonda = $ctrlPf->ctrEtiquetaRonda($set['ronda'], $set['pools'], $ev['max_entrant']);
                            /* Verde = winners, rojo = losers. Barra al lado del que gano el set. */
                            $enLosers = $ctrlPf->ctrEsRondaLosers($set['ronda'], $set['pools'], $ev['max_entrant']);
                            $claseSet = $enLosers ? "is-losers" : "is-winners";
                            $claseSet .= $ganoSet ? " is-bar-left" : " is-bar-right";
                            /* Seed del set: # a la izquierda (yo) y a la derecha (rival). */
                            $seedYo = isset($ev['mapaSeed'][$idPerfil]) ? (int) $ev['mapaSeed'][$idPerfil] : (int) $ev['seed'];
                            $seedR = isset($ev['mapaSeed'][$idR]) ? (int) $ev['mapaSeed'][$idR] : 0;
                            $seedWin = $ganoSet ? $seedYo : $seedR;
                            $seedLose = $ganoSet ? $seedR : $seedYo;
                            $upset = $partidasPf->ctrBloquesUpset($seedWin, $seedLose, $ev['max_entrant']);
                            $rankR = isset($puestoRankPf[$nickR]) ? (int) $puestoRankPf[$nickR] : 0;
                            /* Circulo: 1 amarillo suave ... 6+ rojo suave */
                            $claseUpset = "";
                            if ($upset > 0)
                            {
                                $nivelUpset = min(6, (int) $upset);
                                $claseUpset = " is-on is-n".$nivelUpset;
                            }
                            /* Rival humano: modal de sus sets. NPC se queda en texto. */
                            $esHumanoR = isset($puestosEvPf[$idR]);
                            if ($esHumanoR)
                            {
                                $idsModalEv[] = $idR;
                            }
                            $emojiMainYo = isset($mainsEvPf[$idPerfil]) ? $mainsEvPf[$idPerfil] : ($emojiYo ? $emojiYo : "❔");
                            $emojiMainR = isset($mainsEvPf[$idR]) ? $mainsEvPf[$idR] : ($emojiR ? $emojiR : "❔");
                            $wlYoBtn = isset($wlEvPf[$idPerfil]) ? $wlEvPf[$idPerfil] : "";
                            $placeYoBtn = isset($placeEvPf[$idPerfil]) ? $placeEvPf[$idPerfil] : $ev['textoPuesto'];
                            $seedYoBtn = isset($seedsEvPf[$idPerfil]) ? (int) $seedsEvPf[$idPerfil] : $seedYo;
                            $wlRBtn = isset($wlEvPf[$idR]) ? $wlEvPf[$idR] : "";
                            $placeRBtn = isset($placeEvPf[$idR]) ? $placeEvPf[$idR] : "";
                            $seedRBtn = isset($seedsEvPf[$idR]) ? (int) $seedsEvPf[$idR] : $seedR;
                    ?>
                    <div class="pf-set <?php echo $claseSet; ?>">
                        <span class="pf-set-round"><?php echo htmlspecialchars($tagRonda); ?></span>
                        <!-- Hueco del upset: circulo de color segun bloques -->
                        <span class="pf-set-upset<?php echo $claseUpset; ?>">
                            <?php echo $upset > 0 ? (int) $upset : ""; ?>
                        </span>
                        <span class="pf-set-char" aria-hidden="true"><?php echo $emojiYo; ?></span>
                        <span class="pf-set-me">
                            <?php
                                if ($seedYo > 0)
                                {
                            ?>
                            <span class="pf-set-seed">#<?php echo $seedYo; ?></span>
                            <?php
                                }
                            ?>
                            <button type="button" class="pf-set-nick" <?php echo trPmAttrsOpen($idPerfil, $idEvPf, $jugadorPf['usuario'], $emojiMainYo, $placeYoBtn, $wlYoBtn, $seedYoBtn, $maxEvPf, $nombreEvPf); ?>><?php echo htmlspecialchars($jugadorPf['usuario']); ?></button>
                        </span>
                        <span class="pf-set-sc"><b><?php echo (int) $set['gYo']; ?></b><i>–</i><b><?php echo (int) $set['gRival']; ?></b></span>
                        <span class="pf-set-foe">
                            <?php
                                if ($esHumanoR)
                                {
                            ?>
                            <button type="button" class="pf-set-nick" <?php echo trPmAttrsOpen($idR, $idEvPf, $nickR, $emojiMainR, $placeRBtn, $wlRBtn, $seedRBtn, $maxEvPf, $nombreEvPf); ?>><?php echo htmlspecialchars($nickR); ?></button>
                            <?php
                                }
                                else
                                {
                            ?>
                            <span class="pf-set-nick"><?php echo htmlspecialchars($nickR); ?></span>
                            <?php
                                }
                            ?>
                            <?php
                                if ($seedR > 0)
                                {
                            ?>
                            <span class="pf-set-seed">#<?php echo $seedR; ?></span>
                            <?php
                                }
                                if ($rankR > 0 && $tempPubPf > 0)
                                {
                            ?>
                            <span class="pf-set-top">T<?php echo $tempPubPf; ?> #<?php echo $rankR; ?></span>
                            <?php
                                }
                            ?>
                        </span>
                        <span class="pf-set-char" aria-hidden="true"><?php echo $emojiR; ?></span>
                    </div>
                    <?php
                        }
                        trPmPintarPlantillas($idEvPf, $maxEvPf, $idsModalEv, $setsPorJugEv, $nicksEvPf, $seedsEvPf, $puestosEvPf, $partidasPf, $ctrlPf);
                    ?>
                </div>
            </li>
            <?php
                }
            ?>
        </ul>
        <?php
                trPmPintarOverlay();
            }
        ?>
    </div>
</section>
