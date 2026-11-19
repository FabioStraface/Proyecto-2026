<?php
/* ============================================================
   MODAL DE SETS DE UN JUGADOR EN UN TORNEO
   Lo usan la ficha (registro) y el perfil (nicks de cada set).
   Plantilla: tr-pm-tpl-{idTorneo}-{idJugador}
   ============================================================ */
if (!function_exists("trSeedPuesto"))
{
    /* Texto smash: #seed → puesto final. */
    function trSeedPuesto($id, $seeds, $puestos, $ctrlPf)
    {
        $id = (int) $id;
        $out = isset($seeds[$id]) ? "#".(int) $seeds[$id] : "";
        if (isset($puestos[$id]))
        {
            $txt = $ctrlPf->ctrTextoPuesto((int) $puestos[$id]);
            $out .= ($out !== "" ? " → " : "").$txt;
        }

        return $out;
    }
}

if (!function_exists("trEmojiLista"))
{
    /* Ultimo personaje usado en el set (el del game decisivo). */
    function trEmojiLista($ids, $ctrl)
    {
        if (!$ids)
        {
            return "❔";
        }

        return $ctrl->ctrIconoPersonaje($ids[count($ids) - 1]);
    }
}

if (!function_exists("trTagCorto"))
{
    /* Quita el sufijo de pool (P2) para la pastilla central. */
    function trTagCorto($tag)
    {
        return preg_replace('/ P\d+$/', '', (string) $tag);
    }
}

if (!function_exists("trPmAttrsOpen"))
{
    /* Atributos data-* para abrir el modal desde una fila o un nick. */
    function trPmAttrsOpen($idJug, $idTorneo, $nick, $emoji, $place, $wl, $seedNum, $field, $nombreEv)
    {
        $seedTxt = ((int) $seedNum > 0) ? "#".(int) $seedNum : "";

        return
            'data-tr-open="'.(int) $idJug.'" '.
            'data-tr-torneo="'.(int) $idTorneo.'" '.
            'data-nick="'.htmlspecialchars((string) $nick, ENT_QUOTES, "UTF-8").'" '.
            'data-char="'.htmlspecialchars((string) $emoji, ENT_QUOTES, "UTF-8").'" '.
            'data-place="'.htmlspecialchars((string) $place, ENT_QUOTES, "UTF-8").'" '.
            'data-wl="'.htmlspecialchars((string) $wl, ENT_QUOTES, "UTF-8").'" '.
            'data-seed="'.htmlspecialchars($seedTxt, ENT_QUOTES, "UTF-8").'" '.
            'data-field="'.(int) $field.'" '.
            'data-event="'.htmlspecialchars((string) $nombreEv, ENT_QUOTES, "UTF-8").'" '.
            'aria-haspopup="dialog" aria-controls="tr-player-modal"';
    }
}

if (!function_exists("trPmPintarPlantillas"))
{
    /* Una <template> por jugador con todos sus sets de ese torneo. */
    function trPmPintarPlantillas($idTorneo, $maxEntrant, $idsJugadores, $setsPorJug, $nicksReg, $seedsReg, $puestosReg, $ctrlRegPart, $ctrlRegPf)
    {
        $idTorneo = (int) $idTorneo;
        $maxEntrant = (int) $maxEntrant;
        $idsHechos = array();
        foreach ($idsJugadores as $idJugReg)
        {
            $idJugReg = (int) $idJugReg;
            if ($idJugReg < 1 || isset($idsHechos[$idJugReg]))
            {
                continue;
            }
            $idsHechos[$idJugReg] = 1;
            $nickReg = isset($nicksReg[$idJugReg]) ? (string) $nicksReg[$idJugReg] : "Jugador";
            $partidasJug = isset($setsPorJug[$idJugReg]) ? $setsPorJug[$idJugReg] : array();
            usort($partidasJug, function ($a, $b) {
                return ((int) $b['orden'] < (int) $a['orden']) ? -1 : 1;
            });
?>
<template id="tr-pm-tpl-<?php echo $idTorneo; ?>-<?php echo $idJugReg; ?>">
<?php
            if (!$partidasJug)
            {
?>
    <p class="tr-pm-empty">Este jugador no tiene sets registrados en el torneo.</p>
<?php
            }
            foreach ($partidasJug as $setJug)
            {
                $soyJ1 = ((int) $setJug['j1'] === $idJugReg);
                $idRival = $soyJ1 ? (int) $setJug['j2'] : (int) $setJug['j1'];
                $gYo = $soyJ1 ? (int) $setJug['g1'] : (int) $setJug['g2'];
                $gRival = $soyJ1 ? (int) $setJug['g2'] : (int) $setJug['g1'];
                $ganoSet = ($gYo > $gRival);
                $tagSet = $ctrlRegPf->ctrEtiquetaRonda($setJug['ronda'], $setJug['pools'], $maxEntrant);
                $tagCorto = trTagCorto($tagSet);
                $charsYo = $soyJ1 ? $setJug['chars1'] : $setJug['chars2'];
                $charsRival = $soyJ1 ? $setJug['chars2'] : $setJug['chars1'];
                $nickRival = isset($nicksReg[$idRival]) ? (string) $nicksReg[$idRival] : "Rival";
                $humanoRival = isset($puestosReg[$idRival]);
                $clsSet = $ganoSet ? "is-win" : "is-loss";
                if ($ganoSet && ($tagCorto === "GF" || $tagCorto === "GFR"))
                {
                    $clsSet .= " is-gf";
                }
?>
    <!-- Set: yo a la izquierda, rival a la derecha, pastilla de ronda en el centro -->
    <article class="tr-pm-set <?php echo $clsSet; ?>">
        <div class="tr-pm-side is-me">
            <span class="tr-pm-ico" aria-hidden="true"><?php echo trEmojiLista($charsYo, $ctrlRegPart); ?></span>
            <div class="tr-pm-meta">
                <span class="tr-pm-name"><?php echo htmlspecialchars($nickReg); ?></span>
                <span class="tr-pm-seedline"><?php echo htmlspecialchars(trSeedPuesto($idJugReg, $seedsReg, $puestosReg, $ctrlRegPf)); ?></span>
            </div>
        </div>
        <div class="tr-pm-sc" aria-label="<?php echo $gYo; ?> a <?php echo $gRival; ?>">
            <span class="tr-pm-round"><?php echo htmlspecialchars($tagCorto); ?></span>
            <span><?php echo $gYo; ?></span>
            <span><?php echo $gRival; ?></span>
        </div>
        <div class="tr-pm-side is-foe">
            <div class="tr-pm-meta is-right">
                <?php
                    if ($humanoRival)
                    {
                ?>
                <a class="tr-pm-name" href="<?php echo Ruta::url('perfil', $idRival); ?>"><?php echo htmlspecialchars($nickRival); ?></a>
                <?php
                    }
                    else
                    {
                ?>
                <span class="tr-pm-name"><?php echo htmlspecialchars($nickRival); ?></span>
                <?php
                    }
                ?>
                <span class="tr-pm-seedline"><?php echo htmlspecialchars(trSeedPuesto($idRival, $seedsReg, $puestosReg, $ctrlRegPf)); ?></span>
            </div>
            <span class="tr-pm-ico" aria-hidden="true"><?php echo trEmojiLista($charsRival, $ctrlRegPart); ?></span>
        </div>
    </article>
<?php
            }
?>
</template>
<?php
        }
    }
}

if (!function_exists("trPmPintarOverlay"))
{
    /* Overlay unico + JS. El nombre del evento lo rellena el script. */
    function trPmPintarOverlay()
    {
        static $pintado = false;
        if ($pintado)
        {
            return;
        }
        $pintado = true;
?>
<!-- Overlay de resultados del jugador (estilo smash, colores de la app) -->
<div id="tr-player-modal" class="tr-pm-overlay" hidden>
    <div class="tr-pm-card" role="dialog" aria-modal="true" aria-labelledby="tr-pm-head-nick">
        <header class="tr-pm-head">
            <a class="tr-pm-head-link" id="tr-pm-head-link" href="perfil">
                <span id="tr-pm-head-nick">Jugador</span>
                <span class="tr-pm-head-chev" aria-hidden="true">›</span>
            </a>
            <span class="tr-pm-head-char" id="tr-pm-head-char" aria-hidden="true">❔</span>
            <button type="button" class="tr-pm-close" data-tr-close aria-label="Cerrar">×</button>
        </header>
        <div class="tr-pm-event">
            <p class="tr-pm-event-name" id="tr-pm-event">Torneo</p>
            <p class="tr-pm-event-meta">
                <span class="tr-pm-event-place" id="tr-pm-place">—</span>
                <span class="tr-pm-event-wl" id="tr-pm-wl"></span>
                <span class="tr-pm-event-seed" id="tr-pm-seed"></span>
            </p>
        </div>
        <p class="tr-pm-tabs"><span class="is-on">Partidas</span></p>
        <div class="tr-pm-list" id="tr-pm-matches"></div>
    </div>
</div>
<script src="views/assets/js/torneo-registro.js?v=20261114a"></script>
<?php
    }
}
