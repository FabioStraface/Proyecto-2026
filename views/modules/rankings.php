<?php include("cabecera.php"); ?>

<?php
    /* ============================================================
       PAGINA DE RANKINGS (sustituye Caso estudio)
       Solo temporadas ya cerradas. Por defecto la ultima terminada.
       GET temporada = N para ver un ciclo concreto (si ya cerro).
       ============================================================ */
    $ctrlTemp = new TemporadaController();
    $temporadasBd = $ctrlTemp->ctrSacarTemporadasCerradas();
    $temporadaVista = 0;
    if ($temporadasBd) 
    {
        $temporadaVista = (int) $temporadasBd[count($temporadasBd) - 1];
    }
    if (isset($_GET['temporada'])) 
    {
        $pedida = (int) $_GET['temporada'];
        if (in_array($pedida, $temporadasBd)) 
        {
            $temporadaVista = $pedida;
        }
    }

    $ranking = array();
    $inicioTemp = "";
    $finTemp = "";
    if ($temporadaVista > 0) 
    {
        $ranking = $ctrlTemp->ctrSacarRankingPagina($temporadaVista);
        $inicioTemp = date("d/m/Y", strtotime($ctrlTemp->ctrFechaInicioTemporada($temporadaVista)));
        $finTemp = date("d/m/Y", strtotime($ctrlTemp->ctrFechaFinTemporada($temporadaVista)." -1 day"));
    }
?>

<!-- START SECTION TOP -->
    <section class="section-top" style="background-image: url(views/assets/img/bg/section-top.png);background-size:cover; background-position: center center;">
        <div class="container">
            <div class="row">
                <div class="col-lg-12 col-sm-12 col-xs-12 text-center">
                <div class="section-top-title">
                    <h1>Rankings</h1>
                </div>
                </div>
            </div>
        </div>
    </section>
<!-- END SECTION TOP -->

<!-- START RANKING -->
<section class="rk-wrap">
    <div class="container">

        <!-- Selector de temporada -->
        <div class="rk-head">
            <?php
            if ($temporadaVista > 0) 
            {
            ?>
            <p class="rk-sub">Top 50 de la temporada <?php echo (int) $temporadaVista; ?> (<?php echo $inicioTemp; ?> — <?php echo $finTemp; ?>)</p>
            <?php
            }
            else 
            {
            ?>
            <p class="rk-sub">El ranking se publica al cerrar cada temporada.</p>
            <?php
            }
            ?>
            <div class="rk-tabs">
                <?php
                foreach ($temporadasBd as $numT) 
                {
                    $numT = (int) $numT;
                    $claseOn = ($numT == $temporadaVista) ? " is-on" : "";
                ?>
                <a class="rk-tab<?php echo $claseOn; ?>" href="<?php echo Ruta::url('rankings', 0, array('temporada' => $numT)); ?>">T<?php echo $numT; ?></a>
                <?php
                }
                ?>
            </div>
        </div>

        <!-- Tabla blanca: puesto, movimiento, bandera de localidad, equipo, nick -->
        <ol class="rk-list">
            <?php
            foreach ($ranking as $fila) 
            {
                $puestoTxt = str_pad((string) $fila['puesto'], 2, "0", STR_PAD_LEFT);
                $mov = $fila['movimiento'];
                $puestosMov = (int) $fila['puestos'];
                $srcBandera = $ctrlTemp->ctrBanderaRegion($fila['id_region']);
                $srcEquipo = $ctrlTemp->ctrImgEquipo($fila['img_equipo']);
                $pj = $fila['personaje'];
            ?>
            <li class="rk-row">
                <span class="rk-pos"><?php echo $puestoTxt; ?></span>

                <!-- Flecha, NEW o guion si no se ha movido de puesto -->
                <span class="rk-mov">
                    <?php
                    if ($mov == "new") 
                    {
                    ?>
                    <span class="rk-new" title="Nuevo en el ranking">NEW</span>
                    <?php
                    }
                    elseif ($mov == "same") 
                    {
                    ?>
                    <span class="rk-same" title="Sin cambios"></span>
                    <?php
                    }
                    elseif ($mov == "up" && $puestosMov > 0) 
                    {
                    ?>
                    <span class="rk-tri rk-tri-up" title="Sube <?php echo $puestosMov; ?>"></span>
                    <span class="rk-delta rk-delta-up"><?php echo $puestosMov; ?></span>
                    <?php
                    }
                    elseif ($mov == "down" && $puestosMov > 0) 
                    {
                    ?>
                    <span class="rk-tri rk-tri-down" title="Baja <?php echo $puestosMov; ?>"></span>
                    <span class="rk-delta rk-delta-down"><?php echo $puestosMov; ?></span>
                    <?php
                    }
                    ?>
                </span>

                <img class="rk-flag" src="<?php echo htmlspecialchars($srcBandera); ?>" alt="<?php echo htmlspecialchars($fila['localidad']); ?>" title="<?php echo htmlspecialchars($fila['localidad']); ?>">

                <img class="rk-team" src="<?php echo htmlspecialchars($srcEquipo); ?>" alt="Equipo">

                <!-- Nick: abre el perfil de ese jugador -->
                <a class="rk-name" href="<?php echo Ruta::url('perfil', (int) $fila['id']); ?>"><?php echo htmlspecialchars(strtoupper($fila['usuario'])); ?></a>

                <span class="rk-char" title="<?php echo $pj ? htmlspecialchars($pj['nombre']) : ''; ?>">
                    <?php echo $pj ? $pj['emoji'] : ''; ?>
                </span>
            </li>
            <?php
            }
            ?>
        </ol>

        <?php
        if (!$ranking) 
        {
        ?>
        <p class="rk-empty"><?php echo $temporadaVista > 0 ? "No hay jugadores en esta temporada." : "Aun no hay temporadas finalizadas."; ?></p>
        <?php
        }
        ?>
    </div>
</section>
<!-- END RANKING -->
