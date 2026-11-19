<?php
/* ============================================================
   MIS TORNEOS
   Solo logueado. Rejilla como /torneos, sin barra de Inicio/
   Ultimos ni filtro de region. Enlace a la ficha /torneo/{id}.
   Si no hay ninguno: aviso grande + boton para el formulario.
   Si hay alguno: boton Nuevo torneo (esquina) y Editar / Borrar
   en cada tarjeta. Solo aqui, no en el listado publico.
   ============================================================ */
UsuarioController::ctrComprobacion();

$regionesCtrl = new RegionController();
$torneoCtrl = new TorneoController();

/* Alta, edicion y borrado: POST antes de pintar, para poder redirigir. */
$errorAlta = $torneoCtrl->ctrCrearTorneoLogueado();
$torneoCtrl->ctrBorrarTorneoLogueado();

$idYo = isset($_SESSION["id"]) ? (int) $_SESSION["id"] : 0;
$todos = $torneoCtrl->ctrSacarMisTorneos($idYo);
$vistaMt = isset($_GET["vista"]) ? (string) $_GET["vista"] : "";
$idEdit = isset($_GET["id"]) ? (int) $_GET["id"] : 0;
/* Si el POST de edicion fallo, el id va en el formulario. */
if ($idEdit <= 0 && isset($_POST["id"]))
{
    $idEdit = (int) $_POST["id"];
}
$esEdicion = ($vistaMt == "editar" || $idEdit > 0) && $vistaMt != "crear";
if ($esEdicion && !TorneoController::ctrEsCreadorTorneo($idEdit))
{
    header("Location: ".Ruta::abs(Ruta::url("mis-torneos")));
    exit;
}
$mostrarForm = ($vistaMt == "crear") || $esEdicion || ($errorAlta !== "");

/* 6 por pagina, igual que el blog. */
$porPagina = 6;
$pagina = PaginacionModel::mdlTuPagina();
$total = count($todos);
$numPaginas = ($porPagina > 0) ? (int) ceil($total / $porPagina) : 1;
if ($pagina > $numPaginas)
{
    $pagina = $numPaginas > 0 ? $numPaginas : 1;
}
$inicio = ($pagina - 1) * $porPagina;
$valores = array_slice($todos, $inicio, $porPagina);
$btn = ($numPaginas > 1) ? PaginacionModel::btn($pagina, $numPaginas, Ruta::url("mis-torneos")) : null;
$listaRegiones = $mostrarForm ? $regionesCtrl->ctrSacarRegiones() : array();

include("cabecera.php");
?>

<!-- START SECTION TOP -->
    <section class="section-top" style="background-image: url(views/assets/img/bg/section-top.png);background-size:cover; background-position: center center;">
        <div class="container">
            <div class="row">
                <div class="col-lg-12 col-sm-12 col-xs-12 text-center">
                <div class="section-top-title">
                    <h1><?php echo $esEdicion ? "Editar torneo" : ($mostrarForm ? "Crear torneo" : "Mis torneos"); ?></h1>
                </div>
                </div>
            </div>
        </div>
    </section>
    <!-- END SECTION TOP -->

    <section class="blog_area section-padding">
        <div class="container">
            <?php
                /* Formulario de alta o edicion. */
                if ($mostrarForm)
                {
                    $torneoEdit = ($esEdicion && $idEdit > 0) ? $torneoCtrl->ctrSacarTorneo($idEdit) : null;
                    $hayPost = isset($_POST["mt_guardar_torneo"]);
                    $valNombre = $hayPost && isset($_POST["nombre"]) ? (string) $_POST["nombre"] : ($torneoEdit ? (string) $torneoEdit["nombre"] : "");
                    $valDesc = $hayPost && isset($_POST["descripcion"]) ? (string) $_POST["descripcion"] : ($torneoEdit ? (string) $torneoEdit["descripcion"] : "");
                    /* Alta y edicion: el inicio empieza en manana; no hay maximo futuro. */
                    $minIniManana = date("Y-m-d", strtotime("+1 day"))."T00:00";
                    $iniSql = $torneoEdit ? (string) $torneoEdit["fecha_inicio"] : "";
                    $finSql = $torneoEdit ? (string) $torneoEdit["fecha_fin"] : "";
                    $valIni = $hayPost && isset($_POST["fecha_inicio"]) ? (string) $_POST["fecha_inicio"] : ($iniSql !== "" ? date("Y-m-d\\TH:i", strtotime($iniSql)) : "");
                    $valFin = $hayPost && isset($_POST["fecha_fin"]) ? (string) $_POST["fecha_fin"] : ($finSql !== "" ? date("Y-m-d\\TH:i", strtotime($finSql)) : "");
                    $valCuadro = $hayPost && isset($_POST["max_entrant"]) ? (int) $_POST["max_entrant"] : ($torneoEdit ? (int) $torneoEdit["max_entrant"] : 32);
                    $valRegion = $hayPost && isset($_POST["id_region"]) ? (int) $_POST["id_region"] : ($torneoEdit ? (int) $torneoEdit["id_region"] : 0);
                    $imgActual = $torneoEdit ? basename((string) $torneoEdit["img"]) : "";
                    $actionForm = $esEdicion
                        ? Ruta::url("mis-torneos", $idEdit, array("vista" => "editar"))
                        : Ruta::url("mis-torneos", 0, array("vista" => "crear"));
            ?>
            <div class="mt-form-wrap">
                <article class="mt-form-card">
                    <?php
                        if ($errorAlta !== "")
                        {
                    ?>
                    <p class="mt-form-error"><?php echo htmlspecialchars($errorAlta, ENT_QUOTES, "UTF-8"); ?></p>
                    <?php
                        }
                    ?>
                    <form method="post" action="<?php echo htmlspecialchars($actionForm, ENT_QUOTES, "UTF-8"); ?>" class="mt-form" enctype="multipart/form-data">
                        <input type="hidden" name="mt_guardar_torneo" value="1">
                        <input type="hidden" name="id" value="<?php echo $esEdicion ? (int) $idEdit : 0; ?>">
                        <div class="mt-form-row">
                            <div>
                                <label class="mt-form-lab" for="mt_nombre">Nombre</label>
                                <input class="mt-form-inp" id="mt_nombre" name="nombre" type="text" required maxlength="150" value="<?php echo htmlspecialchars($valNombre, ENT_QUOTES, "UTF-8"); ?>">
                            </div>
                            <div>
                                <label class="mt-form-lab" for="mt_img">Imagen del torneo</label>
                                <input class="mt-form-inp mt-form-file" id="mt_img" name="img" type="file" accept="image/jpeg,image/png,image/gif,image/webp">
                                <?php
                                    if ($esEdicion)
                                    {
                                ?>
                                <p class="mt-form-hint">Si no eliges otra, se mantiene la actual<?php echo $imgActual !== "" ? " (".htmlspecialchars($imgActual, ENT_QUOTES, "UTF-8").")" : ""; ?>.</p>
                                <?php
                                    }
                                    else
                                    {
                                ?>
                                <p class="mt-form-hint">Opcional. Si no eliges imagen, se usara la de por defecto.</p>
                                <?php
                                    }
                                ?>
                            </div>
                        </div>
                        <div>
                            <label class="mt-form-lab" for="mt_desc">Descripcion</label>
                            <textarea class="mt-form-inp mt-form-area" id="mt_desc" name="descripcion" required maxlength="4000" rows="3"><?php echo htmlspecialchars($valDesc, ENT_QUOTES, "UTF-8"); ?></textarea>
                        </div>
                        <div class="mt-form-row mt-form-row-3">
                            <div>
                                <label class="mt-form-lab" for="mt_ini">Inicio</label>
                                <input class="mt-form-inp" id="mt_ini" name="fecha_inicio" type="datetime-local" required min="<?php echo htmlspecialchars($minIniManana, ENT_QUOTES, "UTF-8"); ?>" value="<?php echo htmlspecialchars($valIni, ENT_QUOTES, "UTF-8"); ?>">
                                <p class="mt-form-hint">El inicio tiene que ser a partir de manana.</p>
                            </div>
                            <div>
                                <label class="mt-form-lab" for="mt_fin">Fin</label>
                                <input class="mt-form-inp" id="mt_fin" name="fecha_fin" type="datetime-local" required<?php echo $valIni !== "" ? ' min="'.htmlspecialchars($valIni, ENT_QUOTES, "UTF-8").'"' : ""; ?> value="<?php echo htmlspecialchars($valFin, ENT_QUOTES, "UTF-8"); ?>">
                            </div>
                            <div>
                                <label class="mt-form-lab" for="mt_cuadro">Cuadro</label>
                                <select class="mt-form-inp" id="mt_cuadro" name="max_entrant">
                                    <option value="32"<?php echo ($valCuadro === 64) ? "" : " selected"; ?>>32</option>
                                    <option value="64"<?php echo ($valCuadro === 64) ? " selected" : ""; ?>>64</option>
                                </select>
                            </div>
                        </div>
                        <div>
                            <label class="mt-form-lab" for="mt_region">Region</label>
                            <select class="mt-form-inp" id="mt_region" name="id_region" required>
                                <?php
                                    foreach ($listaRegiones as $reg)
                                    {
                                        $idReg = (int) $reg["id"];
                                        $sel = ($valRegion === $idReg) ? " selected" : "";
                                ?>
                                <option value="<?php echo $idReg; ?>"<?php echo $sel; ?>><?php echo htmlspecialchars((string) $reg["localidad"], ENT_QUOTES, "UTF-8"); ?></option>
                                <?php
                                    }
                                ?>
                            </select>
                        </div>
                        <div class="mt-form-actions">
                            <button type="submit" class="bt-ins-btn"><?php echo $esEdicion ? "Guardar" : "Crear torneo"; ?></button>
                            <a class="mt-form-cancel" href="<?php echo htmlspecialchars(Ruta::url("mis-torneos"), ENT_QUOTES, "UTF-8"); ?>">Cancelar</a>
                        </div>
                    </form>
                    <script>
                    /* El inicio no baja de manana. El fin no baja del inicio. */
                    (function () {
                        var ini = document.getElementById("mt_ini");
                        var fin = document.getElementById("mt_fin");
                        if (!ini || !fin)
                        {
                            return;
                        }
                        function syncFin()
                        {
                            ini.removeAttribute("max");
                            if (!ini.value)
                            {
                                return;
                            }
                            fin.min = ini.value;
                            fin.removeAttribute("max");
                            if (fin.value && fin.value < ini.value)
                            {
                                fin.value = ini.value;
                            }
                        }
                        ini.addEventListener("change", syncFin);
                        ini.addEventListener("input", syncFin);
                        syncFin();
                    })();
                    </script>
                </article>
            </div>
            <?php
                }
                elseif ($total === 0)
                {
            ?>
            <!-- Vacio: aviso grande y boton que abre el formulario. -->
            <div class="mt-empty">
                <h2>Si no tienes ningun torneo, crea uno</h2>
                <p>Todavia no has dado de alta ningun torneo. Empieza aqui.</p>
                <a class="bt-ins-btn mt-empty-btn" href="<?php echo htmlspecialchars(Ruta::url("mis-torneos", 0, array("vista" => "crear")), ENT_QUOTES, "UTF-8"); ?>">Crear torneo</a>
            </div>
            <?php
                }
                else
                {
            ?>
            <!-- Con torneos: boton esquinado como en el admin. -->
            <div class="mt-list-bar">
                <a class="btn btn-primary btn-sm" href="<?php echo htmlspecialchars(Ruta::url("mis-torneos", 0, array("vista" => "crear")), ENT_QUOTES, "UTF-8"); ?>">
                    <i class="fa fa-plus"></i> Nuevo torneo
                </a>
            </div>
            <div class="row text-center">
                <?php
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
                ?>
                <div class="col-lg-4 col-sm-6 col-xs-12 wow fadeInUp" data-wow-duration="1s" data-wow-delay="0.1s" data-wow-offset="0">
                    <div class="home_single_blog">
                        <img src="views/assets/img/blog/<?php echo htmlspecialchars($imgNom, ENT_QUOTES, "UTF-8"); ?>" class="img-fluid tor-cover" alt="" />
                        <div class="home_blog_content">
                            <div class="blog_title_info">
                                <h2><a href="<?php echo htmlspecialchars($hrefFicha, ENT_QUOTES, "UTF-8"); ?>"><?php echo htmlspecialchars((string) $valor["nombre"], ENT_QUOTES, "UTF-8"); ?></a></h2>
                                <span><?php echo date("d/m/Y", strtotime($valor["fecha_inicio"])); ?> - <?php echo date("d/m/Y", strtotime($valor["fecha_fin"])); ?></span>
                                <span><a href="<?php echo htmlspecialchars($hrefFicha, ENT_QUOTES, "UTF-8"); ?>"><?php echo htmlspecialchars((string) $localidad, ENT_QUOTES, "UTF-8"); ?></a></span>
                            </div>
                            <p><?php echo htmlspecialchars((string) $valor["descripcion"], ENT_QUOTES, "UTF-8"); ?></p>
                            <a class="home_b_btn" href="<?php echo htmlspecialchars($hrefFicha, ENT_QUOTES, "UTF-8"); ?>">Leer más</a>
                            <!-- Solo Mis torneos: editar y borrar los que creaste. -->
                            <div class="mt-card-acciones">
                                <a class="mt-btn-edit" href="<?php echo htmlspecialchars(Ruta::url("mis-torneos", (int) $valor["id_torneo"], array("vista" => "editar")), ENT_QUOTES, "UTF-8"); ?>">Editar</a>
                                <form method="post" action="<?php echo htmlspecialchars(Ruta::url("mis-torneos"), ENT_QUOTES, "UTF-8"); ?>" class="mt-card-del-form" onsubmit="return confirm('¿Borrar este torneo? Se quitaran inscritos y partidas.');">
                                    <input type="hidden" name="mt_borrar_torneo" value="1">
                                    <input type="hidden" name="id" value="<?php echo (int) $valor["id_torneo"]; ?>">
                                    <button type="submit" class="mt-btn-del">Borrar</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
                <?php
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
            <?php
                }
            ?>
        </div>
    </section>
