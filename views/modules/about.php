<?php include("cabecera.php"); ?>
<?php
/* ============================================================
   SOBRE NOSOTROS
   Presentacion de la comunidad, como esta montada y cifras.
   Lo posterior a las estadisticas no se pinta.
   ============================================================ */
$snTorneo = new TorneoController();
$snCifras = $snTorneo->ctrCifrasCircuito();
?>

    <!-- START SECTION TOP -->
    <section class="section-top" style="background-image: url(views/assets/img/bg/section-top.png);background-size:cover; background-position: center center;">
        <div class="container">
            <div class="row">
                <div class="col-lg-12 col-sm-12 col-xs-12 text-center">
                <div class="section-top-title">
                    <h1>Sobre nosotros</h1>
                </div>
                </div><!--- END COL -->
            </div><!--- END ROW -->
        </div><!--- END CONTAINER -->
    </section>
    <!-- END SECTION TOP -->

    <!-- ABOUT PAGE -->
    <section class="about_page_area">
        <div class="container">
            <div class="row text-center">
                <div class="offset-lg-1 col-lg-10 col-sm-12 col-xs-12 wow fadeInUp" data-wow-duration="1s" data-wow-delay="0.1s" data-wow-offset="0">
                    <div class="single_about_content">
                        <h2>Torneos por regiones</h2>
                        <p>Esta web no es una agencia: es la sede de los torneos. Aquí se publican los eventos, se inscribe a los jugadores, se juegan las pools y el Top 16, y se guarda el ranking de cada temporada. El objetivo es claro: que cualquier localidad pueda organizar un evento con las mismas reglas.</p>
                    </div>
                </div><!-- END COL -->
            </div><!-- END ROW -->
        </div><!--- END CONTAINER -->
    </section>
    <!-- END ABOUT PAGE -->

    <!-- FEATURES: pilares de la comunidad -->
    <section class="feature_area section-padding">
        <div class="container">
            <div class="section-title text-center">
                <h2>Cómo está montado</h2>
                <p>Las mismas piezas en cada evento, da igual la ciudad.</p>
            </div>
            <div class="row text-center circ-feat-grid">
                <div class="col-lg-4 col-sm-6 col-xs-12 no-padding circ-feat-col wow fadeInUp" data-wow-duration="1s" data-wow-delay="0.1s" data-wow-offset="0">
                    <div class="single_feature">
                        <img src="views/assets/img/icon/strategy.png" alt="" />
                        <h4>Temporadas de 6 meses</h4>
                        <p>Desde enero de 2025 cada ciclo dura medio año. Al cerrar se publica el ranking y se actualizan los puntos de cada jugador.</p>
                    </div>
                </div><!-- END COL -->
                <div class="col-lg-4 col-sm-6 col-xs-12 no-padding circ-feat-col wow fadeInUp" data-wow-duration="1s" data-wow-delay="0.15s" data-wow-offset="0">
                    <div class="single_feature">
                        <img src="views/assets/img/icon/web.png" alt="" />
                        <h4>Cuadros 32 y 64</h4>
                        <p>Pools, doble eliminación y Top 16. El creador o un organizador reporta los sets con personaje y ganador.</p>
                    </div>
                </div><!-- END COL -->
                <div class="col-lg-4 col-sm-6 col-xs-12 no-padding circ-feat-col wow fadeInUp" data-wow-duration="1s" data-wow-delay="0.2s" data-wow-offset="0">
                    <div class="single_feature">
                        <img src="views/assets/img/icon/brand.png" alt="" />
                        <h4>Regiones</h4>
                        <p>Cada jugador y cada torneo pertenece a una localidad. El calendario y el filtro de torneos usan esa misma lista.</p>
                    </div>
                </div><!-- END COL -->
                <div class="col-lg-4 col-sm-6 col-xs-12 no-padding circ-feat-col wow fadeInUp" data-wow-duration="1s" data-wow-delay="0.25s" data-wow-offset="0">
                    <div class="single_feature">
                        <img src="views/assets/img/icon/research.png" alt="" />
                        <h4>Ranking público</h4>
                        <p>Solo salen las temporadas ya cerradas. El top refleja los sets jugados en ese ciclo, no una lista inventada.</p>
                    </div>
                </div><!-- END COL -->
                <div class="col-lg-4 col-sm-6 col-xs-12 no-padding circ-feat-col wow fadeInUp" data-wow-duration="1s" data-wow-delay="0.3s" data-wow-offset="0">
                    <div class="single_feature">
                        <img src="views/assets/img/icon/design.png" alt="" />
                        <h4>Perfil de jugador</h4>
                        <p>Historial, rivales, racha y personaje más usado. Todo sale de las partidas reportadas en los torneos.</p>
                    </div>
                </div><!-- END COL -->
                <div class="col-lg-4 col-sm-6 col-xs-12 no-padding circ-feat-col wow fadeInUp" data-wow-duration="1s" data-wow-delay="0.35s" data-wow-offset="0">
                    <div class="single_feature">
                        <img src="views/assets/img/icon/photo.png" alt="" />
                        <h4>Organización local</h4>
                        <p>Quien crea el torneo es el creador. Puede dar rol de organizador a otros jugadores para que ayuden a reportar.</p>
                    </div>
                </div><!-- END COL -->
            </div><!-- END ROW -->
        </div><!--- END CONTAINER -->
    </section>
    <!-- END FEATURES -->

    <!-- START COUNTER -->
    <section data-stellar-background-ratio="0.3" class="counter_feature section-padding">
        <div class="container">
            <div class="row text-center">
                <div class="col-lg-3 col-sm-6 col-xs-12 no-padding wow fadeInUp" data-wow-duration="1s" data-wow-delay="0.1s" data-wow-offset="0">
                    <div class="single-project">
                        <img src="views/assets/img/icon/counter-1.png" alt="" />
                        <h2 class="counter-num"><?php echo (int) $snCifras["jugadores"]; ?></h2>
                        <h4>Jugadores</h4>
                    </div>
                </div>
                <div class="col-lg-3 col-sm-6 col-xs-12 no-padding wow fadeInUp" data-wow-duration="1s" data-wow-delay="0.2s" data-wow-offset="0">
                    <div class="single-project">
                        <img src="views/assets/img/icon/counter-2.png" alt="" />
                        <h2 class="counter-num"><?php echo (int) $snCifras["torneos"]; ?></h2>
                        <h4>Torneos</h4>
                    </div>
                </div><!-- END COL -->
                <div class="col-lg-3 col-sm-6 col-xs-12 no-padding wow fadeInUp" data-wow-duration="1s" data-wow-delay="0.3s" data-wow-offset="0">
                    <div class="single-project">
                        <img src="views/assets/img/icon/counter-3.png" alt="" />
                        <h2 class="counter-num"><?php echo (int) $snCifras["regiones"]; ?></h2>
                        <h4>Regiones</h4>
                    </div>
                </div><!-- END COL -->
                <div class="col-lg-3 col-sm-6 col-xs-12 no-padding wow fadeInUp" data-wow-duration="1s" data-wow-delay="0.4s" data-wow-offset="0">
                    <div class="single-project single-project-mrnone">
                        <img src="views/assets/img/icon/counter-4.png" alt="" />
                        <h2 class="counter-num"><?php echo (int) $snCifras["sets"]; ?></h2>
                        <h4>Sets reportados</h4>
                    </div>
                </div><!-- END COL -->
            </div><!--- END ROW -->
        </div><!--- END CONTAINER -->
    </section>
    <!-- END COUNTER-->

