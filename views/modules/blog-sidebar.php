<?php include("cabecera.php"); ?>	

<!-- START SECTION TOP -->
    <section class="section-top" style="background-image: url(views/assets/img/bg/section-top.png);background-size:cover; background-position: center center;">
        <div class="container">
            <div class="row">
                <div class="col-lg-12 col-sm-12 col-xs-12 text-center">
                <div class="section-top-title">
                    <h1>Torneos</h1>		
                </div>
                </div><!--- END COL -->				  
            </div><!--- END ROW -->
        </div><!--- END CONTAINER -->
    </section>
    <!-- END SECTION TOP -->		

<?php
  /* ============================================================
     LISTADO DE TORNEOS
     Si viene region en la URL, solo enseño los de esa localidad.
     La paginacion mantiene el mismo filtro.
     ============================================================ */
  $pag = new PaginacionController();
  $regiones = new RegionController();
  $pagina = PaginacionModel::mdlTuPagina();
  $idRegionFiltro = 0;
  if (isset($_GET['region'])) 
  {
    $idRegionFiltro = (int) $_GET['region'];
    $regionExiste = $regiones->ctrSacarRegion($idRegionFiltro);
    if (!$regionExiste) 
    {
      $idRegionFiltro = 0;
    }
  }

  if ($idRegionFiltro > 0) 
  {
    $lugarPag = Ruta::url("blog-sidebar", 0, array("region" => $idRegionFiltro));
    $btn = $pag->ctrPagina("torneo", $lugarPag, 3, "id_region", $idRegionFiltro);
    $valores = $pag->ctrMostrarRegistroPaginadoYId("torneo", $pagina, 3, "id_region", $idRegionFiltro);
  }
  else 
  {
    $btn = $pag->ctrPagina("torneo", Ruta::url("blog-sidebar"), 3);
    $valores = $pag->ctrMostrarRegistroPaginado("torneo",$pagina,3);
  }
?>

    <!-- START BLOG -->
    <section class="blog-page section-padding">
        <div class="container">	
            <div class="row">
                <div class="col-lg-8 col-sm-12 col-xs-12">
                    <?php
                        if (!$valores) 
                        {
                    ?>
                    <p>No hay torneos en esta región.</p>
                    <?php
                        }
                        else 
                        {
                        foreach ($valores as $key => $valor) 
                        {
                        $region = $regiones->ctrSacarRegion($valor['id_region']);
                        $nomTor = (string) $valor['nombre'];
                        $descTor = (string) $valor['descripcion'];
                    ?> 

                    <div class="home_single_blog">
                        <img src="views/assets/img/blog/<?= htmlspecialchars((string) $valor['img'], ENT_QUOTES, 'UTF-8') ?>?v=3" class="img-fluid tor-cover" alt="" />
                        <div class="home_blog_content">
                            <div class="blog_title_info">
                                <h2><a href="<?= Ruta::url('blog-single', $valor['id_torneo']) ?>" title="<?= htmlspecialchars($nomTor, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($nomTor, ENT_QUOTES, 'UTF-8') ?></a></h2>
                                <span><?= date("d/m/Y", strtotime($valor['fecha_inicio'])) ?> - <?= date("d/m/Y", strtotime($valor['fecha_fin'])) ?></span>
                                <span><a href="<?= Ruta::url('blog-single', $valor['id_torneo']) ?>"><?= $region['localidad'] ?></a></span>
                            </div>
                            <p title="<?= htmlspecialchars($descTor, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($descTor, ENT_QUOTES, 'UTF-8') ?></p>
                            <a class="home_b_btn" href="<?= Ruta::url('blog-single', $valor['id_torneo']) ?>">Leer más</a>
                        </div>
                    </div>
                    <?php
                        }
                        }
                    ?>		
                    <div class="row mt-5">
                        <div class="col-12" style="text-align: center;">
                            <div class="block-27">
                                <nav aria-label="Paginación">
                                    <ul class="pagination justify-content-center">
                                        <?php echo $btn; ?>
                                    </ul>
                                </nav>
                            </div>
                        </div>
                    </div>		
                </div><!-- END COL-->		
               	<?php include("blog-parte-derecha.php"); ?>			
            </div><!-- END ROW-->
        </div><!-- END CONTAINER-->
    </section>
<!-- END BLOG -->		