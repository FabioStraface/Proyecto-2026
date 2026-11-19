<?php
  $torneo = new TorneoController();
  /* Sidebar: mismos 3 que /torneos/ultimos (fecha_inicio DESC LIMIT 3). */
  $valores = $torneo->ctrMostrarTorneoRecientesLimit(3);
  /* En la ficha de un torneo las regiones no filtran nada: no las pinto. */
  $esFichaTorneo = (isset($_GET['ruta']) && $_GET['ruta'] == "blog-single");
  $valores2 = array();
  if (!$esFichaTorneo)
  {
      $region = new RegionController();
      $valores2 = $region->ctrSacarRegiones();
  }
?>
<div class="col-lg-4 col-sm-12 col-xs-12">
    <!--<div class="blog_search">
        <input type="text" class="form-control" placeholder="Type & Press Enter">
    </div>--> 
    <div class="latest_blog wow fadeInRight">
        <h4 class="blog_sidebar_title">Ultimos torneos</h4>
        <?php
            foreach ($valores as $key => $valor) 
            {
        ?> 
        <div class="single_latest_blog">							
            <a href="<?= Ruta::url('blog-single', $valor['id_torneo']) ?>"><h4><?= $valor['nombre'] ?></h4></a>						
        </div>
        <?php
            }
        ?>
    </div>		
    <?php
        if (isset($_GET['id'])) 
        {
            /* ============================================================
               MENU LATERAL DEL TORNEO
               Si aun no empieza: Bracket se cambia por un enlace vacio
               (sin inscribir de verdad, de momento).
               ============================================================ */
            $idMenuTorneo = (int) $_GET['id'];
            $torneoMenu = $torneo->ctrSacarTorneo($idMenuTorneo);
            $sinIniciarMenu = $torneo->ctrTorneoSinIniciar($torneoMenu);
    ?>
    <div class="categories">
        <h4 class="blog_sidebar_title">Nuestro Torneo</h4>
        <ul>
            <?php
                if ($sinIniciarMenu)
                {
            ?>
            <li><a href="#"><i class="ti-arrow-right"></i>Registrate al torneo</a></li>
            <?php
                }
                else
                {
            ?>
            <li><a href="<?= Ruta::url('torneo-resumen', $idMenuTorneo) ?>"><i class="ti-arrow-right"></i>Bracket</a></li>
            <?php
                }
            ?>
            <!-- Asistentes = lista de apuntados reales de este torneo -->
            <li><a href="<?= Ruta::url('torneo-participantes', $idMenuTorneo) ?>"><i class="ti-arrow-right"></i>Asistentes</a></li>
        </ul>
    </div>	
    <?php
        }
    ?>		
    <?php
        if (!$esFichaTorneo)
        {
    ?>
    <div class="tag">
        <h4 class="blog_sidebar_title">Regiones</h4>
        <?php
            /* Region activa solo en el listado; un segundo clic la quita. */
            $regionActiva = 0;
            $rutaActual = isset($_GET['ruta']) ? $_GET['ruta'] : "";
            if ($rutaActual == "blog-sidebar" && isset($_GET['region'])) 
            {
                $regionActiva = (int) $_GET['region'];
            }

            foreach ($valores2 as $key => $region) 
            {
                $idRegTag = (int) $region['id'];
                if ($regionActiva == $idRegTag) 
                {
                    $hrefReg = Ruta::url("blog-sidebar");
                    $claseReg = "is-on";
                }
                else 
                {
                    $hrefReg = Ruta::url("blog-sidebar", 0, array("region" => $idRegTag));
                    $claseReg = "";
                }
        ?>
        <a class="<?= $claseReg ?>" href="<?= $hrefReg ?>"><?= $region['localidad'] ?></a>
        <?php
            }
        ?>
    </div>
    <?php
        }
    ?>
</div><!--- END COL -->	