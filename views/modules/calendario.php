<?php include("cabecera.php"); ?>

<?php
/* ============================================================
   CALENDARIO DE TORNEOS
   Mes lun-dom. Barras = inicio a fin. El titulo abre el modal
   de mes/anio (min ene 2025, max mes actual).
   GET region = filtro de localidad (otro clic en la misma region lo quita).
   ============================================================ */
$idRegionCal = isset($_GET['region']) ? (int) $_GET['region'] : 0;
$anioCal = isset($_GET['anio']) ? (int) $_GET['anio'] : (int) date("Y");
$mesCal = isset($_GET['mes']) ? (int) $_GET['mes'] : (int) date("n");
$ctrlCal = new TorneoController();
$cal = $ctrlCal->ctrCalendarioMes($anioCal, $mesCal, $idRegionCal);
$idRegionCal = (int) $cal['idRegion'];
$regCtrlCal = new RegionController();
$regionesCal = $regCtrlCal->ctrSacarRegiones();
$diasSemana = array("lun", "mar", "mié", "jue", "vie", "sáb", "dom");

/* Extra de URL: conserva mes (si no es el actual) para chips y Hoy. */
$extraBase = array();
if (!$cal['esMesHoy'])
{
    $extraBase['anio'] = $cal['anio'];
    $extraBase['mes'] = $cal['mes'];
}
$hrefHoy = Ruta::url("calendario", 0, ($idRegionCal > 0) ? array("region" => $idRegionCal) : array());
$hrefPrev = Ruta::url("calendario", 0, array("anio" => $cal['prevAnio'], "mes" => $cal['prevMes'], "region" => $idRegionCal));
$hrefNext = Ruta::url("calendario", 0, array("anio" => $cal['nextAnio'], "mes" => $cal['nextMes'], "region" => $idRegionCal));
$cfgMesCal = array(
    "minAnio" => (int) $cal['minAnio'],
    "minMes" => (int) $cal['minMes'],
    "maxAnio" => (int) $cal['maxAnio'],
    "maxMes" => (int) $cal['maxMes'],
    "anio" => (int) $cal['anio'],
    "mes" => (int) $cal['mes'],
    "region" => $idRegionCal,
    "nombres" => $cal['nombresMes']
);
?>

<section class="section-top" style="background-image: url(views/assets/img/bg/section-top.png);background-size:cover; background-position: center center;">
    <div class="container">
        <div class="row">
            <div class="col-lg-12 col-sm-12 col-xs-12 text-center">
                <div class="section-top-title">
                    <h1>Calendario</h1>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="cal-wrap">
    <div class="cal-inner">
        <header class="cal-head">
            <h2 class="cal-title">
                <button type="button" class="cal-title-btn" id="cal-abrir-mes" aria-haspopup="dialog" aria-controls="cal-mes-modal">
                    <?php echo htmlspecialchars($cal['titulo']); ?>
                </button>
            </h2>
            <div class="cal-nav">
                <?php
                    if ($cal['esMesHoy'])
                    {
                ?>
                <span class="cal-btn is-disabled" aria-disabled="true">Hoy</span>
                <?php
                    }
                    else
                    {
                ?>
                <a class="cal-btn" href="<?php echo htmlspecialchars($hrefHoy); ?>">Hoy</a>
                <?php
                    }
                    if ($cal['puedePrev'])
                    {
                ?>
                <a class="cal-btn cal-btn-ico" href="<?php echo htmlspecialchars($hrefPrev); ?>" aria-label="Mes anterior">&lt;</a>
                <?php
                    }
                    else
                    {
                ?>
                <span class="cal-btn cal-btn-ico is-disabled" aria-disabled="true" aria-label="Mes anterior">&lt;</span>
                <?php
                    }
                    if ($cal['puedeNext'])
                    {
                ?>
                <a class="cal-btn cal-btn-ico" href="<?php echo htmlspecialchars($hrefNext); ?>" aria-label="Mes siguiente">&gt;</a>
                <?php
                    }
                    else
                    {
                ?>
                <span class="cal-btn cal-btn-ico is-disabled" aria-disabled="true" aria-label="Mes siguiente">&gt;</span>
                <?php
                    }
                ?>
            </div>
        </header>

        <div class="cal-dow" aria-hidden="true">
            <?php
                foreach ($diasSemana as $nomDow)
                {
            ?>
            <span class="cal-dow-cell"><?php echo $nomDow; ?></span>
            <?php
                }
            ?>
        </div>

        <div class="cal-board">
            <?php
                foreach ($cal['semanas'] as $semana)
                {
            ?>
            <div class="cal-week">
                <div class="cal-week-bg">
                    <?php
                        foreach ($semana['dias'] as $dia)
                        {
                            $claseDia = "cal-day";
                            if (!$dia['enMes'])
                            {
                                $claseDia .= " is-out";
                            }
                            if ($dia['esHoy'])
                            {
                                $claseDia .= " is-hoy";
                            }
                    ?>
                    <div class="<?php echo $claseDia; ?>">
                        <span class="cal-num"><?php echo (int) $dia['num']; ?></span>
                    </div>
                    <?php
                        }
                    ?>
                </div>
                <div class="cal-lanes">
                    <?php
                        if (!$semana['calles'])
                        {
                    ?>
                    <div class="cal-lane cal-lane-empty" aria-hidden="true"></div>
                    <?php
                        }
                        foreach ($semana['calles'] as $calle)
                        {
                    ?>
                    <div class="cal-lane">
                        <?php
                            foreach ($calle as $trozo)
                            {
                                $ev = $trozo['ev'];
                                $hrefEv = Ruta::url("torneo", $ev['id']);
                                $estilo = "grid-column: ".$trozo['colA']." / ".$trozo['colB']."; --cal-fondo: ".$ev['fondo']."; --cal-tinta: ".$ev['tinta'].";";
                        ?>
                        <a class="cal-bar" href="<?php echo htmlspecialchars($hrefEv); ?>" style="<?php echo $estilo; ?>" title="<?php echo htmlspecialchars($ev['nombre']." · ".$ev['localidad']); ?>">
                            <?php echo htmlspecialchars($ev['nombre']); ?>
                        </a>
                        <?php
                            }
                        ?>
                    </div>
                    <?php
                        }
                    ?>
                </div>
            </div>
            <?php
                }
            ?>
        </div>

        <!-- Leyenda: clic filtra; otro clic en la misma region quita el filtro. -->
        <div class="cal-legend">
            <p class="cal-legend-h">Regiones:</p>
            <ul class="cal-legend-list">
                <?php
                    foreach ($regionesCal as $reg)
                    {
                        $idReg = (int) $reg['id'];
                        $nomReg = (string) $reg['localidad'];
                        $colReg = $regCtrlCal->ctrColorRegion($idReg);
                        $estaOn = ($idRegionCal == $idReg);
                        $extraChip = $extraBase;
                        if (!$estaOn)
                        {
                            $extraChip['region'] = $idReg;
                        }
                        $hrefChip = Ruta::url("calendario", 0, $extraChip);
                        $claseChip = $estaOn ? "cal-chip is-on" : "cal-chip";
                        if ($idRegionCal > 0 && !$estaOn)
                        {
                            $claseChip .= " is-off";
                        }
                ?>
                <li>
                    <a class="<?php echo $claseChip; ?>" href="<?php echo htmlspecialchars($hrefChip); ?>" title="<?php echo htmlspecialchars($nomReg, ENT_QUOTES, "UTF-8"); ?>" style="--cal-fondo: <?php echo $colReg['fondo']; ?>; --cal-tinta: <?php echo $colReg['tinta']; ?>;">
                        <?php echo htmlspecialchars($nomReg, ENT_QUOTES, "UTF-8"); ?>
                    </a>
                </li>
                <?php
                    }
                ?>
            </ul>
        </div>
    </div>
</section>

<!-- Modal: elegir anio y mes (ene 2025 — mes actual) -->
<div id="cal-mes-modal" class="cal-modal" aria-hidden="true">
    <div class="cal-modal-card" role="dialog" aria-modal="true" aria-labelledby="cal-modal-titulo">
        <header class="cal-modal-head">
            <h3 id="cal-modal-titulo">Ir a mes</h3>
            <button type="button" class="cal-modal-x" data-cal-cerrar aria-label="Cerrar">×</button>
        </header>
        <div class="cal-modal-body">
            <label class="cal-modal-lab" for="cal-sel-anio">Año</label>
            <select id="cal-sel-anio" class="cal-modal-sel"></select>
            <label class="cal-modal-lab" for="cal-sel-mes">Mes</label>
            <select id="cal-sel-mes" class="cal-modal-sel"></select>
        </div>
        <footer class="cal-modal-foot">
            <button type="button" class="cal-btn" data-cal-cerrar>Cancelar</button>
            <button type="button" class="cal-btn cal-btn-ok" id="cal-ir-mes">Ir</button>
        </footer>
    </div>
</div>
<script>
    window.calMesCfg = <?php echo json_encode($cfgMesCal); ?>;
</script>
<script src="views/assets/js/calendario.js?v=20261115d"></script>
