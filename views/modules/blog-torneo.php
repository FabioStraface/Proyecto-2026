<?php
/* ============================================================
   FICHA PUBLICA DEL TORNEO (/torneo/{id})
   Estetica de la ficha del listado: subbarra tnav y sin
   sidebar. Las URLs viejas /blog/torneo/{id} siguen llegando aqui.
   ============================================================ */
$torneo = new TorneoController();
$idFichaTorneo = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$valor = ($idFichaTorneo > 0) ? $torneo->ctrSacarTorneo($idFichaTorneo) : false;
if (!$valor)
{
    header("Location: ".Ruta::abs(Ruta::url("torneos")));
    exit;
}

$vistaBlog = (isset($_GET['vista']) && $_GET['vista'] != "") ? (string) $_GET['vista'] : "inicio";
$sinIniciarBlog = $torneo->ctrTorneoSinIniciar($valor);
$cerradoBlog = !empty($valor['estado']);

/* Cupo y si el logueado ya esta apuntado: para nav y para bloquear /registro. */
$totalCupoBlog = (int) $torneo->ctrSacarTotalAsistentes($idFichaTorneo);
$maxCupoBlog = isset($valor["max_entrant"]) ? (int) $valor["max_entrant"] : 0;
$llenoCupoBlog = ($maxCupoBlog > 0 && $totalCupoBlog >= $maxCupoBlog);
$yaInscritoBlog = false;
if (isset($_SESSION["id"]))
{
    $yaInscritoBlog = (bool) $torneo->ctrSacarSeedDelJugador((int) $_SESSION["id"], $idFichaTorneo);
}
$mostrarRegistroBlog = ($sinIniciarBlog && !$llenoCupoBlog && !$yaInscritoBlog);

/* Vistas que no tocan: registro si ya empezo, esta lleno o ya estas inscrito. */
if ($vistaBlog == "registro" && !$mostrarRegistroBlog)
{
    $destinoRegCerrado = $yaInscritoBlog ? "asistentes" : "inicio";
    if ($llenoCupoBlog)
    {
        $destinoRegCerrado = "asistentes";
    }
    header("Location: ".Ruta::abs(Ruta::url("torneo", $idFichaTorneo, array("vista" => $destinoRegCerrado))));
    exit;
}
/* Bracket ya no vive en esta ficha: sale al cuadro con nav de pools. */
if ($vistaBlog == "bracket")
{
    if ($sinIniciarBlog)
    {
        header("Location: ".Ruta::abs(Ruta::url("torneo", $idFichaTorneo)));
        exit;
    }
    header("Location: ".Ruta::abs(Ruta::url("torneo-resumen", $idFichaTorneo, array("desde" => "torneos"))));
    exit;
}
if ($vistaBlog == "resultados" && !$cerradoBlog)
{
    header("Location: ".Ruta::abs(Ruta::url("torneo", $idFichaTorneo)));
    exit;
}

/* Sin sesion: al login y, al entrar, de vuelta a este formulario. */
if ($vistaBlog == "registro" && !isset($_SESSION["id"]))
{
    $volverReg = Ruta::url("torneo", $idFichaTorneo, array("vista" => "registro"));
    header("Location: ".Ruta::abs(Ruta::url("login", 0, array("volver" => $volverReg))));
    exit;
}

/* ============================================================
   POST DE INSCRIPCION
   Antes de cabecera para poder redirigir.
   ============================================================ */
if ($vistaBlog == "registro" && isset($_POST["bt_inscribir"]))
{
    $codigoIns = $torneo->ctrInscribirJugadorLogueado($idFichaTorneo);
    if ($codigoIns == "ok")
    {
        Funciones::avisoOk("Se ha creado la inscripción.", "crear");
    }
    else
    {
        $_SESSION["bt_ins_msg"] = $codigoIns;
    }
    header("Location: ".Ruta::abs(Ruta::url("torneo", $idFichaTorneo, array("vista" => "registro"))));
    exit;
}

/* ============================================================
   POST DE ACCIONES EN ASISTENTES (solo el creador)
   Hacer / quitar organizador o borrar al jugador del torneo.
   Antes de cabecera para poder redirigir.
   ============================================================ */
$asiVolver = Ruta::abs(Ruta::url("torneo", $idFichaTorneo, array("vista" => "asistentes")));
if ($vistaBlog == "asistentes" && $_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["org_accion"]) && isset($_POST["org_jugador"]))
{
    $orgRes = $torneo->ctrCambiarOrganizador($idFichaTorneo, $_POST["org_jugador"], $_POST["org_accion"]);
    if ($orgRes == "ok")
    {
        if ((string) $_POST["org_accion"] == "hacer")
        {
            Funciones::avisoOk("Se ha creado el rol de organizador.", "crear");
        }
        else
        {
            Funciones::avisoOk("Se ha borrado el rol de organizador.", "borrar");
        }
    }
    header("Location: ".$asiVolver);
    exit;
}
if ($vistaBlog == "asistentes" && $_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["asi_borrar_jugador"]))
{
    $borRes = $torneo->ctrQuitarJugadorDelTorneo($idFichaTorneo, $_POST["asi_borrar_jugador"]);
    if ($borRes == "ok")
    {
        Funciones::avisoOk("Se ha borrado al jugador de este torneo.", "borrar");
    }
    header("Location: ".$asiVolver);
    exit;
}

$jugadores = new UsuarioController();
$jugador = $jugadores->ctrSacarUsuario($valor["id_usuario"]);
$imgNomFicha = basename((string) $valor["img"]);
if ($imgNomFicha === "")
{
    $imgNomFicha = "torneo_default.png";
}
?>
<?php include("cabecera.php"); ?>

<!-- START SECTION TOP -->
    <section class="section-top" style="background-image: url(views/assets/img/bg/section-top.png);background-size:cover; background-position: center center;">
        <div class="container">
            <div class="row">
                <div class="col-lg-12 col-sm-12 col-xs-12 text-center">
                <div class="section-top-title">
                    <h1><?php echo htmlspecialchars((string) $valor["nombre"], ENT_QUOTES, "UTF-8"); ?></h1>
                </div>
                </div>
            </div>
        </div>
    </section>
    <!-- END SECTION TOP -->

<?php include("blog-torneo-nav.php"); ?>

    <!-- START CONTENIDO FICHA TORNEO -->
    <?php
        if ($vistaBlog == "inicio" || $vistaBlog == "registro")
        {
    ?>
    <section class="blog-page section-padding">
        <div class="container">
            <?php
                if ($vistaBlog == "inicio")
                {
            ?>
            <!-- Inicio: foto, texto y autor. Sin resultados ni sidebar. -->
            <div class="row">
                <div class="col-lg-10 col-lg-offset-1 col-sm-12 col-xs-12" style="margin-left: auto; margin-right: auto; float: none;">
                    <div class="post-slide-blog">
                        <div class="blog-img bc_bottom">
                            <img src="views/assets/img/blog/<?php echo htmlspecialchars($imgNomFicha, ENT_QUOTES, "UTF-8"); ?>" class="img-fluid tor-cover" alt="" />
                        </div>
                        <p><?php echo htmlspecialchars((string) $valor["descripcion"], ENT_QUOTES, "UTF-8"); ?></p>
                    </div>
                    <div class="author_part">
                        <h3 class="blog_head_title">AUTOR: <?php echo htmlspecialchars((string) $jugador["usuario"], ENT_QUOTES, "UTF-8"); ?></h3>
                        <div class="single_author">
                            <img src="views/assets/img/blog/<?php echo htmlspecialchars((string) $jugador["img"], ENT_QUOTES, "UTF-8"); ?>" alt="" />
                            <h1 style="padding-top: 0.7em;"><?php echo htmlspecialchars((string) $jugador["nombre"]." ".$jugador["apellidos"], ENT_QUOTES, "UTF-8"); ?></h1>
                        </div>
                    </div>
                </div>
            </div>
            <?php
                }
                elseif ($vistaBlog == "registro")
                {
                    /* Mensaje tras el POST (ok, ya, lleno, login...). */
                    $msgIns = isset($_SESSION["bt_ins_msg"]) ? (string) $_SESSION["bt_ins_msg"] : "";
                    unset($_SESSION["bt_ins_msg"]);
                    $idSesion = isset($_SESSION["id"]) ? (int) $_SESSION["id"] : 0;
                    $yaInscrito = ($idSesion > 0) ? $torneo->ctrSacarSeedDelJugador($idSesion, $idFichaTorneo) : false;
                    $totalAsis = (int) $torneo->ctrSacarTotalAsistentes($idFichaTorneo);
                    $maxAsis = isset($valor["max_entrant"]) ? (int) $valor["max_entrant"] : 0;
                    $llenoAsis = ($maxAsis > 0 && $totalAsis >= $maxAsis);
            ?>
            <!-- Registro: sesion ya comprobada arriba. Formulario de inscripcion. -->
            <div class="mx-auto max-w-[640px]">
                <article class="overflow-hidden rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                    <h2 class="m-0 font-sans text-[22px] font-bold text-gray-900">Registrate al torneo</h2>
                    <p class="mt-2 text-sm text-gray-500">
                        <?php echo htmlspecialchars((string) $valor["nombre"], ENT_QUOTES, "UTF-8"); ?>
                        · <?php echo (int) $totalAsis; ?> / <?php echo (int) $maxAsis; ?> plazas ocupadas.
                    </p>
                    <?php
                        if ($msgIns == "ok")
                        {
                    ?>
                    <p class="mt-3 rounded bg-green-50 px-3 py-2 text-sm font-medium text-green-800">Ya estas inscrito en este torneo.</p>
                    <?php
                        }
                        elseif ($msgIns == "ya")
                        {
                    ?>
                    <p class="mt-3 rounded bg-blue-50 px-3 py-2 text-sm font-medium text-blue-800">Ya figurabas en la lista de asistentes.</p>
                    <?php
                        }
                        elseif ($msgIns == "lleno")
                        {
                    ?>
                    <p class="mt-3 rounded bg-amber-50 px-3 py-2 text-sm font-medium text-amber-800">No quedan plazas.</p>
                    <?php
                        }
                        elseif ($msgIns == "iniciado" || $msgIns == "error")
                        {
                    ?>
                    <p class="mt-3 rounded bg-red-50 px-3 py-2 text-sm font-medium text-red-800">No se pudo completar la inscripcion.</p>
                    <?php
                        }

                        if ($yaInscrito)
                        {
                    ?>
                    <p class="mt-4 text-sm font-medium text-gray-800">Estas apuntado. Seed actual: #<?php echo (int) $yaInscrito["seed"]; ?></p>
                    <?php
                        }
                        elseif ($llenoAsis)
                        {
                    ?>
                    <p class="mt-4 text-sm text-gray-600">El torneo esta completo.</p>
                    <?php
                        }
                        else
                        {
                            $nickIns = "";
                            $yoIns = $jugadores->ctrSacarUsuario($idSesion);
                            if ($yoIns && !empty($yoIns["usuario"]))
                            {
                                $nickIns = (string) $yoIns["usuario"];
                            }
                    ?>
                    <form method="post" class="mt-4 space-y-4">
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700" for="bt_nick">Jugador</label>
                            <input class="w-full rounded border border-gray-200 bg-gray-50 px-3 py-2 text-sm text-gray-800" id="bt_nick" type="text" value="<?php echo htmlspecialchars($nickIns, ENT_QUOTES, "UTF-8"); ?>" readonly>
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700" for="bt_torneo">Torneo</label>
                            <input class="w-full rounded border border-gray-200 bg-gray-50 px-3 py-2 text-sm text-gray-800" id="bt_torneo" type="text" value="<?php echo htmlspecialchars((string) $valor["nombre"], ENT_QUOTES, "UTF-8"); ?>" readonly>
                        </div>
                        <p class="text-sm text-gray-600">Al confirmar quedas inscrito con seed segun tu puntuacion.</p>
                        <!-- Boton azul de la app (no pill dorado). -->
                        <button type="submit" name="bt_inscribir" value="1" class="bt-ins-btn">Confirmar inscripcion</button>
                    </form>
                    <?php
                        }
                    ?>
                </article>
            </div>
            <?php
                }
            ?>
        </div>
    </section>
    <?php
        }

        if ($vistaBlog == "resultados")
        {
            /* Mismo fondo gris que Asistentes (torneo-standing). */
    ?>
    <section class="zona-gris bg-[#f4f6f8] px-4 py-10 font-sans md:py-14">
        <div class="zona-gris-ancho mx-auto max-w-[1100px]">
            <?php include("torneo-registro.php"); ?>
        </div>
    </section>
    <?php
        }
        elseif ($vistaBlog == "asistentes")
        {
            /* Lista de apuntados (misma tabla que Participantes). */
            $eliminatoria = new PartidasController();
            if (!$sinIniciarBlog)
            {
                $torneo->ctrRellenarConNpc($idFichaTorneo);
            }
            $inscritos = $torneo->ctrSacarInscritosTorneo($idFichaTorneo);
            if (!is_array($inscritos))
            {
                $inscritos = array();
            }
            $standing = $eliminatoria->ctrSacarStandingParticipantes($idFichaTorneo, $inscritos);
            if (!is_array($standing))
            {
                $standing = array();
            }
            usort($standing, function($a, $b) {
                $fechaA = strtotime($a["fecha_inscripcion"]);
                $fechaB = strtotime($b["fecha_inscripcion"]);
                if ($fechaA != $fechaB)
                {
                    return ($fechaA < $fechaB) ? -1 : 1;
                }

                return ($a["seed"] < $b["seed"]) ? -1 : 1;
            });
            $tpListaSimple = true;
            $tpMostrarCupo = true;
            $tpCupoOcupadas = count($inscritos);
            $tpCupoMax = $maxCupoBlog;
            /* Acciones: solo el creador y si el torneo no esta cerrado. */
            $tpMostrarOrg = TorneoController::ctrEsCreadorTorneo($idFichaTorneo) && !$cerradoBlog;
            $tpOrgIds = $tpMostrarOrg ? UsuariosModel::mdlIdsOrganizadoresTorneo($idFichaTorneo) : array();
            $tpIdCreador = isset($valor["id_usuario"]) ? (int) $valor["id_usuario"] : 0;
            include("torneo-standing.php");
        }
    ?>
    <!-- END CONTENIDO FICHA TORNEO -->
