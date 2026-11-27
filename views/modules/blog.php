<?php include("cabecera.php"); ?>

<?php
/* ============================================================
   LISTADO PUBLICO DE TORNEOS (/torneos)
   Rejilla (antes Blog Feo): barra Inicio / Ultimos, filtro de
   region y 6 por pagina. Sin sidebar.
   ============================================================ */
$pag = new PaginacionController();
$regionesCtrl = new RegionController();
$torneoCtrl = new TorneoController();
$pagina = PaginacionModel::mdlTuPagina();
$porPagina = 6;
$verUltimos = (isset($_GET["vista"]) && $_GET["vista"] == "ultimos");
/* Siempre 3, ordenados por fecha_inicio (si se edita, cambia el listado). */
$ultimos = $torneoCtrl->ctrMostrarTorneoRecientesLimit(3);

$idRegionFiltro = 0;
$btn = null;
if (!$verUltimos && isset($_GET["region"]))
{
    $idRegionFiltro = (int) $_GET["region"];
    $regionExiste = $regionesCtrl->ctrSacarRegion($idRegionFiltro);
    if (!$regionExiste)
    {
        $idRegionFiltro = 0;
    }
}

if ($verUltimos)
{
    /* Pestana Ultimos: solo esos 3, sin paginar. */
    $valores = $ultimos;
}
elseif ($idRegionFiltro > 0)
{
    $lugarPag = Ruta::url("torneos", 0, array("region" => $idRegionFiltro));
    $btn = $pag->ctrPagina("torneo", $lugarPag, $porPagina, "id_region", $idRegionFiltro);
    $valores = $pag->ctrMostrarRegistroPaginadoYId("torneo", $pagina, $porPagina, "id_region", $idRegionFiltro);
}
else
{
    $btn = $pag->ctrPagina("torneo", Ruta::url("torneos"), $porPagina);
    $valores = $pag->ctrMostrarRegistroPaginado("torneo", $pagina, $porPagina);
}

$listaRegiones = $verUltimos ? array() : $regionesCtrl->ctrSacarRegiones();
$claseInicio = $verUltimos ? "tnav-link" : "tnav-link tnav-on";
$claseUltimos = $verUltimos ? "tnav-link tnav-on" : "tnav-link";
?>

<!-- START SECTION TOP -->
    <section class="section-top" style="background-image: url(views/assets/img/bg/section-top.png);background-size:cover; background-position: center center;">
        <div class="container">
            <div class="row">
                <div class="col-lg-12 col-sm-12 col-xs-12 text-center">
                <div class="section-top-title">
                    <h1>Torneos</h1>
                </div>
                </div>
            </div>
        </div>
    </section>
    <!-- END SECTION TOP -->

    <!-- Segunda barra: Inicio (listado) o Ultimos (solo 3). Sin nombres sueltos. -->
    <nav class="tnav" aria-label="Listado de torneos">
        <a class="<?php echo $claseInicio; ?>" href="<?php echo htmlspecialchars(Ruta::url("torneos"), ENT_QUOTES, "UTF-8"); ?>">Inicio</a>
        <a class="<?php echo $claseUltimos; ?>" href="<?php echo htmlspecialchars(Ruta::url("torneos", 0, array("vista" => "ultimos")), ENT_QUOTES, "UTF-8"); ?>">Últimos torneos</a>
    </nav>

    <?php if (!$verUltimos): ?>
    <!-- Filtro de region: solo en el inicio del listado -->
    <div class="bf-filtro">
        <div class="container">
            <p class="bf-filtro-label">Filtrar por región</p>
            <div class="bf-filtro-chips" role="search">
                <a class="bf-chip<?php echo ($idRegionFiltro === 0) ? " is-on" : ""; ?>" href="<?php echo htmlspecialchars(Ruta::url("torneos"), ENT_QUOTES, "UTF-8"); ?>">Todas</a>
                <?php foreach ($listaRegiones as $reg): ?>
                    <?php
                    $idReg = (int) $reg["id"];
                    if ($idRegionFiltro === $idReg)
                    {
                        $hrefReg = Ruta::url("torneos");
                        $on = " is-on";
                    }
                    else
                    {
                        $hrefReg = Ruta::url("torneos", 0, array("region" => $idReg));
                        $on = "";
                    }
                    ?>
                <a class="bf-chip<?php echo $on; ?>" href="<?php echo htmlspecialchars($hrefReg, ENT_QUOTES, "UTF-8"); ?>">
                    <?php echo htmlspecialchars((string) $reg["localidad"], ENT_QUOTES, "UTF-8"); ?>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Rejilla de torneos (3 columnas, 6 por pagina) -->
    <section class="blog_area section-padding">
        <div class="container">
            <!-- Rejilla: el hueco entre tarjetas lo marca app.css (columnas). -->
            <div class="row text-center">
                <?php
                if (!$valores)
                {
                ?>
                <div class="col-12">
                    <p>No hay torneos<?php echo $verUltimos ? "." : " en esta región."; ?></p>
                </div>
                <?php
                }
                else
                {
                    foreach ($valores as $valor)
                    {
                        $regionFila = $regionesCtrl->ctrSacarRegion($valor["id_region"]);
                        $localidad = $regionFila ? $regionFila["localidad"] : "";
                        $imgNom = basename((string) $valor["img"]);
                        if ($imgNom === "")
                        {
                            $imgNom = "torneo_default.png";
                        }
                        $hrefFicha = Ruta::url("torneo", (int) $valor["id_torneo"]);
                        $nomTor = (string) $valor["nombre"];
                        $descTor = (string) $valor["descripcion"];
                ?>
                <div class="col-lg-4 col-sm-6 col-xs-12 wow fadeInUp" data-wow-duration="1s" data-wow-delay="0.1s" data-wow-offset="0">
                    <div class="home_single_blog">
                        <img src="views/assets/img/blog/<?php echo htmlspecialchars($imgNom, ENT_QUOTES, "UTF-8"); ?>?v=3" class="img-fluid tor-cover" alt="" />
                        <div class="home_blog_content">
                            <div class="blog_title_info">
                                <h2><a href="<?php echo htmlspecialchars($hrefFicha, ENT_QUOTES, "UTF-8"); ?>" title="<?php echo htmlspecialchars($nomTor, ENT_QUOTES, "UTF-8"); ?>"><?php echo htmlspecialchars($nomTor, ENT_QUOTES, "UTF-8"); ?></a></h2>
                                <span><?php echo date("d/m/Y", strtotime($valor["fecha_inicio"])); ?> - <?php echo date("d/m/Y", strtotime($valor["fecha_fin"])); ?></span>
                                <span><a href="<?php echo htmlspecialchars($hrefFicha, ENT_QUOTES, "UTF-8"); ?>"><?php echo htmlspecialchars((string) $localidad, ENT_QUOTES, "UTF-8"); ?></a></span>
                            </div>
                            <p title="<?php echo htmlspecialchars($descTor, ENT_QUOTES, "UTF-8"); ?>"><?php echo htmlspecialchars($descTor, ENT_QUOTES, "UTF-8"); ?></p>
                            <a class="home_b_btn" href="<?php echo htmlspecialchars($hrefFicha, ENT_QUOTES, "UTF-8"); ?>">Leer más</a>
                        </div>
                    </div>
                </div>
                <?php
                    }
                }
                ?>
            </div>
            <?php if ($btn): ?>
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
            <?php endif; ?>
        </div>
    </section>
