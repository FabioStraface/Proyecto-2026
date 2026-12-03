<?php include("cabecera.php"); ?>

<?php
    /* ============================================================
       LISTADO DE JUGADORES
       Orden por puntos (inactivos incluidos). El texto es el
       puesto del ranking publicado; si no esta, no se pinta.
       ============================================================ */
    $ctrlJug = new UsuarioController();
    $porPagina = 8;
    $paginaJug = PaginacionModel::mdlTuPagina();
    $jugadores = $ctrlJug->ctrListarJugadoresPagina($paginaJug, $porPagina);
    $btnJug = $ctrlJug->ctrPaginaJugadores("jugadores", $porPagina);
    $retrasos = array(0.1, 0.2, 0.3, 0.4);

    /* Ranking de la ultima temporada cerrada: nick => puesto */
    $ctrlTempJug = new TemporadaController();
    $cerradasJug = $ctrlTempJug->ctrSacarTemporadasCerradas();
    $tempPubJug = $cerradasJug ? (int) $cerradasJug[count($cerradasJug) - 1] : 0;
    $puestoRankJug = array();
    $iniTempJug = "";
    $finTempJug = "";
    if ($tempPubJug > 0)
    {
        $rankingJug = $ctrlTempJug->ctrSacarRankingPagina($tempPubJug);
        $pJug = 1;
        foreach ($rankingJug as $filaRkJug)
        {
            $puestoRankJug[$filaRkJug['usuario']] = $pJug;
            $pJug++;
        }
        $iniTempJug = date("d/m/Y", strtotime($ctrlTempJug->ctrFechaInicioTemporada($tempPubJug)));
        $finTempJug = date("d/m/Y", strtotime($ctrlTempJug->ctrFechaFinTemporada($tempPubJug)." -1 day"));
    }
?>

<!-- START SECTION TOP -->
    <section class="section-top" style="background-image: url(views/assets/img/bg/section-top.png);background-size:cover; background-position: center center;">
        <div class="container">
            <div class="row">
                <div class="col-lg-12 col-sm-12 col-xs-12 text-center">
                <div class="section-top-title">
                    <h1>Jugadores</h1>
                </div>
                </div>
            </div>
        </div>
    </section>
    <!-- END SECTION TOP -->

<!-- START TEAM MEMBERS: cartas de jugador -->
    <section id="team" class="team_area section-padding">
        <div class="container">
            <div class="section-title text-center">
                <h2>Nuestros jugadores</h2>
                <p>
                    <?php
                        if ($tempPubJug > 0)
                        {
                            echo "Ordenado por puntos. Ranking publicado: temporada ".$tempPubJug." (".$iniTempJug." — ".$finTempJug.").";
                        }
                        else
                        {
                            echo "Listado general ordenado por puntos.";
                        }
                    ?>
                </p>
            </div>
            <div class="row text-center">
                <?php
                    if (!$jugadores)
                    {
                ?>
                <div class="col-12">
                    <p>Aún no hay jugadores.</p>
                </div>
                <?php
                    }
                    else
                    {
                        $iCard = 0;
                        foreach ($jugadores as $jug)
                        {
                            $delay = $retrasos[$iCard % 4];
                            $foto = isset($jug['img']) ? $jug['img'] : "default.png";
                            if ($foto == "")
                            {
                                $foto = "default.png";
                            }
                            $srcFoto = "views/assets/img/blog/".htmlspecialchars($foto)."?v=4";
                            $nickJug = $jug['usuario'];
                            $idJugCard = (int) $jug['id'];
                            $puestoJug = isset($puestoRankJug[$nickJug]) ? (int) $puestoRankJug[$nickJug] : 0;
                ?>
                <div class="col-lg-3 col-sm-6 col-xs-12 wow fadeInUp" data-wow-duration="1s" data-wow-delay="<?php echo $delay; ?>s" data-wow-offset="0">
                    <div class="our-team">
                        <!-- Toda la carta lleva al perfil de ese nick -->
                        <a class="jug-card-link" href="<?php echo Ruta::url('perfil', $idJugCard); ?>">
                        <div class="single-team">
                            <!-- Foto fija; sello T# y puesto debajo del nick -->
                            <div class="jug-foto-wrap">
                                <img src="<?php echo $srcFoto; ?>" class="img-fluid jug-foto" alt="" />
                            </div>
                            <h3 title="<?php echo htmlspecialchars($nickJug, ENT_QUOTES, "UTF-8"); ?>"><?php echo htmlspecialchars($nickJug, ENT_QUOTES, "UTF-8"); ?></h3>
                            <div class="jug-meta">
                                <?php
                                    if ($puestoJug > 0 && $tempPubJug > 0)
                                    {
                                ?>
                                <span class="jug-badge">
                                    <b>T<?php echo $tempPubJug; ?></b>
                                    <i>#<?php echo $puestoJug; ?></i>
                                </span>
                                <?php
                                    }
                                ?>
                            </div>
                        </div>
                        </a>
                    </div>
                </div>
                <?php
                            $iCard++;
                        }
                    }
                ?>
            </div>
            <?php
                if ($btnJug)
                {
            ?>
            <div class="row mt-5">
                <div class="col-12" style="text-align: center;">
                    <div class="block-27">
                        <nav aria-label="Paginación">
                            <ul class="pagination justify-content-center">
                                <?php echo $btnJug; ?>
                            </ul>
                        </nav>
                    </div>
                </div>
            </div>
            <?php
                }
            ?>
        </div>
    </section>
    <!-- END TEAM MEMBERS -->
