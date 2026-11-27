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
$pagoCtrl = new PagosController();
$volverRegAbs = Ruta::abs(Ruta::url("torneo", $idFichaTorneo, array("vista" => "registro")));

/* Vuelta de PayPal / Stripe: confirmar y entonces inscribir. */
if ($vistaBlog == "registro" && isset($_GET["pago"]))
{
    $pasoPago = (string) $_GET["pago"];
    $msgPagoVuelta = "";
    if ($pasoPago === "paypal_ok")
    {
        $msgPagoVuelta = $pagoCtrl->ctrConfirmarPaypal($idFichaTorneo, isset($_GET["token"]) ? $_GET["token"] : "");
    }
    elseif ($pasoPago === "paypal_cancel")
    {
        $msgPagoVuelta = $pagoCtrl->ctrCancelarPaypal($idFichaTorneo, isset($_GET["token"]) ? $_GET["token"] : "");
    }
    elseif ($pasoPago === "stripe_ok")
    {
        $msgPagoVuelta = $pagoCtrl->ctrConfirmarStripe($idFichaTorneo, isset($_GET["session_id"]) ? $_GET["session_id"] : "");
    }
    elseif ($pasoPago === "stripe_cancel")
    {
        $msgPagoVuelta = $pagoCtrl->ctrCancelarStripe(isset($_GET["pid"]) ? $_GET["pid"] : 0);
    }
    if ($msgPagoVuelta === "ok" || $msgPagoVuelta === "ya")
    {
        Funciones::avisoOk("Se ha creado la inscripción.", "crear");
    }
    else if ($msgPagoVuelta !== "")
    {
        if (in_array($msgPagoVuelta, array("login", "lleno", "iniciado", "error"), true))
        {
            $_SESSION["bt_ins_msg"] = $msgPagoVuelta;
        }
        else
        {
            $_SESSION["bt_pago_err"] = $msgPagoVuelta;
        }
    }
    header("Location: ".$volverRegAbs);
    exit;
}

if ($vistaBlog == "registro" && isset($_POST["bt_inscribir"]))
{
    $metodoPost = isset($_POST["bt_pago_metodo"]) ? (string) $_POST["bt_pago_metodo"] : "";
    $_SESSION["bt_pago_metodo"] = $metodoPost;
    $inicioPago = $pagoCtrl->ctrIniciarPago($idFichaTorneo, $metodoPost);
    if (!empty($inicioPago["ok"]) && !empty($inicioPago["redirect"]))
    {
        header("Location: ".$inicioPago["redirect"]);
        exit;
    }
    if (!empty($inicioPago["codigo"]))
    {
        $_SESSION["bt_ins_msg"] = $inicioPago["codigo"];
    }
    else
    {
        $_SESSION["bt_pago_err"] = isset($inicioPago["error"]) ? $inicioPago["error"] : "No se ha podido iniciar el pago.";
    }
    header("Location: ".$volverRegAbs);
    exit;
}

/* ============================================================
   POST DE ACCIONES EN ASISTENTES (creador o admin)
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
    else if ($borRes == "iniciado")
    {
        Funciones::avisoOk("No se puede borrar: el torneo ya ha comenzado.", "borrar");
    }
    header("Location: ".$asiVolver);
    exit;
}
/* Baja propia: el POST no lleva id de otro jugador. */
if ($vistaBlog == "asistentes" && $_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["asi_desapuntarme"]))
{
    $bajaRes = $torneo->ctrDesapuntarseLogueado($idFichaTorneo);
    if ($bajaRes == "ok")
    {
        Funciones::avisoOk("Te has desapuntado del torneo.", "borrar");
    }
    else if ($bajaRes == "iniciado")
    {
        Funciones::avisoOk("No puedes desapuntarte: el torneo ya ha comenzado.", "borrar");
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

/* ============================================================
   DATOS PARA LA FICHA DE INICIO
   Bloque general (igual en todos): fechas, region, plazas,
   precio, formato segun 32/64, estado. Lo extra va en descripcion.
   ============================================================ */
$regCtrlFicha = new RegionController();
$regionFicha = $regCtrlFicha->ctrSacarRegion((int) $valor["id_region"]);
$localidadFicha = ($regionFicha && isset($regionFicha["localidad"]) && $regionFicha["localidad"] !== "")
    ? (string) $regionFicha["localidad"]
    : "Por confirmar";
$precioFicha = number_format((float) $valor["precio"], 2, ",", ".");
$maxFichaFmt = (int) $valor["max_entrant"];
$poolsTamFicha = ($maxFichaFmt === 64) ? 16 : 8;
$iniTsFicha = strtotime((string) $valor["fecha_inicio"]);
$finTsFicha = strtotime((string) $valor["fecha_fin"]);
$checkTsFicha = $iniTsFicha ? ($iniTsFicha - 1800) : false;
/* Cupo: si no queda hueco se lee Lleno; si no, ocupadas/max (26/32). */
$plazasFichaTxt = $llenoCupoBlog
    ? "Lleno"
    : ((int) $totalCupoBlog)."/".((int) $maxCupoBlog);
if ($cerradoBlog)
{
    $estadoFichaTxt = "Cerrado";
    $estadoFichaClase = "tficha-badge tficha-badge-off";
}
elseif (!$sinIniciarBlog)
{
    $estadoFichaTxt = "En curso";
    $estadoFichaClase = "tficha-badge tficha-badge-on";
}
elseif ($llenoCupoBlog)
{
    $estadoFichaTxt = "Completo";
    $estadoFichaClase = "tficha-badge tficha-badge-off";
}
else
{
    $estadoFichaTxt = "Inscripciones abiertas";
    $estadoFichaClase = "tficha-badge tficha-badge-ok";
}
?>
<?php include("cabecera.php"); ?>

<!-- START SECTION TOP -->
    <section class="section-top<?php echo ($vistaBlog == "inicio") ? " tficha-hero" : ""; ?>" style="background-image: url(views/assets/img/bg/section-top.png);background-size:cover; background-position: center center;">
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
    <section class="blog-page section-padding<?php echo ($vistaBlog == "inicio") ? " tficha-pag" : ""; ?>">
        <div class="container">
            <?php
                if ($vistaBlog == "inicio")
                {
            ?>
            <!-- Inicio: cartel + ficha (datos generales + extra de descripcion). -->
            <?php
                $fotoOrgFicha = function_exists("tpFotoJugador")
                    ? tpFotoJugador($jugador ? $jugador["img"] : "")
                    : "views/assets/img/blog/default.png";
                $hrefRegFicha = Ruta::url("torneo", $idFichaTorneo, array("vista" => "registro"));
                $hrefAsiFicha = Ruta::url("torneo", $idFichaTorneo, array("vista" => "asistentes"));
                $nomOrgFicha = $jugador
                    ? trim((string) $jugador["nombre"]." ".(string) $jugador["apellidos"])
                    : "";
                $nickOrgFicha = $jugador ? (string) $jugador["usuario"] : "";
            ?>
            <article class="tficha">
                <div class="tficha-cartel">
                    <img src="views/assets/img/blog/<?php echo htmlspecialchars($imgNomFicha, ENT_QUOTES, "UTF-8"); ?>?v=3" alt="<?php echo htmlspecialchars((string) $valor["nombre"], ENT_QUOTES, "UTF-8"); ?>" />
                    <?php
                        if ($mostrarRegistroBlog)
                        {
                    ?>
                    <a class="tficha-cta" href="<?php echo htmlspecialchars($hrefRegFicha, ENT_QUOTES, "UTF-8"); ?>">Regístrate al torneo</a>
                    <?php
                        }
                    ?>
                    <a class="tficha-cta-sec" href="<?php echo htmlspecialchars($hrefAsiFicha, ENT_QUOTES, "UTF-8"); ?>">Ver asistentes (<?php echo (int) $totalCupoBlog; ?>/<?php echo (int) $maxCupoBlog; ?>)</a>
                </div>
                <div class="tficha-cuerpo">
                    <p class="tficha-kicker">Arena Tournament</p>
                    <h2 class="tficha-titulo"><?php echo htmlspecialchars((string) $valor["nombre"], ENT_QUOTES, "UTF-8"); ?></h2>
                    <p class="tficha-meta">
                        <?php echo $iniTsFicha ? date("d/m/Y", $iniTsFicha) : ""; ?>
                        – <?php echo $finTsFicha ? date("d/m/Y", $finTsFicha) : ""; ?>
                        · <?php echo htmlspecialchars($localidadFicha, ENT_QUOTES, "UTF-8"); ?>
                        · <?php echo htmlspecialchars($plazasFichaTxt, ENT_QUOTES, "UTF-8"); ?>
                    </p>
                    <span class="<?php echo htmlspecialchars($estadoFichaClase, ENT_QUOTES, "UTF-8"); ?>"><?php echo htmlspecialchars($estadoFichaTxt, ENT_QUOTES, "UTF-8"); ?></span>

                    <!-- Bloque comun a todos los torneos: fechas, region, plazas, seed. -->
                    <h3 class="tficha-h tficha-h-first">Información general</h3>
                    <dl class="tficha-dl">
                        <div>
                            <dt>Región</dt>
                            <dd><?php echo htmlspecialchars($localidadFicha, ENT_QUOTES, "UTF-8"); ?></dd>
                        </div>
                        <div>
                            <dt>Inicio</dt>
                            <dd><?php echo $iniTsFicha ? date("d/m/Y H:i", $iniTsFicha) : "—"; ?></dd>
                        </div>
                        <div>
                            <dt>Cierre</dt>
                            <dd><?php echo $finTsFicha ? date("d/m/Y H:i", $finTsFicha) : "—"; ?></dd>
                        </div>
                        <div>
                            <dt>Plazas</dt>
                            <dd><?php echo htmlspecialchars($plazasFichaTxt, ENT_QUOTES, "UTF-8"); ?></dd>
                        </div>
                        <div>
                            <dt>Cuadro</dt>
                            <dd><?php echo (int) $maxFichaFmt; ?> jugadores</dd>
                        </div>
                        <div>
                            <dt>Seed</dt>
                            <dd>Según ranking vigente</dd>
                        </div>
                    </dl>

                    <h3 class="tficha-h">Formato</h3>
                    <p class="tficha-p">
                        <?php echo (int) $maxFichaFmt; ?> plazas, <?php echo htmlspecialchars($poolsTamFicha === 16 ? "cuatro pools de 16" : "cuatro pools de 8", ENT_QUOTES, "UTF-8"); ?>,
                        winners y losers en cada grupo, y Top 16 cuando las pools cierran.
                        El seed sale del ranking publicado. Al cerrar el torneo con campeón, los puntos entran en la temporada.
                    </p>

                    <h3 class="tficha-h">Precio</h3>
                    <ul class="tficha-ul">
                        <li><strong><?php echo htmlspecialchars($precioFicha, ENT_QUOTES, "UTF-8"); ?> €</strong> inscripción (plaza reservada al pagar).</li>
                        <li>Los puntos de temporada se asignan según el puesto al cierre; no hay premio en metálico extra.</li>
                    </ul>

                    <h3 class="tficha-h">Horario</h3>
                    <ul class="tficha-ul">
                        <li>Check-in: <?php echo $checkTsFicha ? date("d/m/Y H:i", $checkTsFicha) : "30 minutos antes del inicio"; ?> (30 minutos antes del inicio).</li>
                        <li>Comienzo: <?php echo $iniTsFicha ? date("d/m/Y H:i", $iniTsFicha) : "—"; ?>.</li>
                        <li>Cierre previsto: <?php echo $finTsFicha ? date("d/m/Y H:i", $finTsFicha) : "—"; ?>.</li>
                    </ul>

                    <?php
                        $extraFicha = trim((string) $valor["descripcion"]);
                        if ($extraFicha !== "")
                        {
                    ?>
                    <!-- Texto propio de este torneo (columna descripcion). -->
                    <h3 class="tficha-h">Notas del evento</h3>
                    <div class="tficha-extra">
                        <?php echo nl2br(htmlspecialchars($extraFicha, ENT_QUOTES, "UTF-8")); ?>
                    </div>
                    <?php
                        }
                    ?>

                    <h3 class="tficha-h">Organizador</h3>
                    <div class="tficha-org">
                        <img src="<?php echo htmlspecialchars($fotoOrgFicha, ENT_QUOTES, "UTF-8"); ?>" alt="" />
                        <div>
                            <p class="tficha-org-nick"><?php echo htmlspecialchars($nickOrgFicha, ENT_QUOTES, "UTF-8"); ?></p>
                            <p class="tficha-org-nom"><?php echo htmlspecialchars($nomOrgFicha, ENT_QUOTES, "UTF-8"); ?></p>
                        </div>
                    </div>
                </div>
            </article>
            <?php
                }
                elseif ($vistaBlog == "registro")
                {
                    /* Mensaje tras el POST (ok, ya, lleno, pago, login...). */
                    $msgIns = isset($_SESSION["bt_ins_msg"]) ? (string) $_SESSION["bt_ins_msg"] : "";
                    unset($_SESSION["bt_ins_msg"]);
                    $msgPago = isset($_SESSION["bt_pago_err"]) ? (string) $_SESSION["bt_pago_err"] : "";
                    unset($_SESSION["bt_pago_err"]);
                    $idSesion = isset($_SESSION["id"]) ? (int) $_SESSION["id"] : 0;
                    $yaInscrito = ($idSesion > 0) ? $torneo->ctrSacarSeedDelJugador($idSesion, $idFichaTorneo) : false;
                    $totalAsis = (int) $torneo->ctrSacarTotalAsistentes($idFichaTorneo);
                    $maxAsis = isset($valor["max_entrant"]) ? (int) $valor["max_entrant"] : 0;
                    $llenoAsis = ($maxAsis > 0 && $totalAsis >= $maxAsis);
            ?>
            <!-- Registro: pago simulado y luego la misma inscripcion. -->
            <div class="mx-auto max-w-[640px]">
                <article class="overflow-hidden rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                    <h2 class="m-0 font-sans text-[22px] font-bold text-gray-900">Pagar inscripción</h2>
                    <p class="mt-2 text-sm text-gray-500">
                        <?php echo htmlspecialchars((string) $valor["nombre"], ENT_QUOTES, "UTF-8"); ?>
                        · <?php echo (int) $totalAsis; ?> / <?php echo (int) $maxAsis; ?> plazas ocupadas.
                    </p>
                    <?php
                        if ($msgIns == "ok")
                        {
                    ?>
                    <p class="mt-3 rounded bg-green-50 px-3 py-2 text-sm font-medium text-green-800">Ya estás inscrito en este torneo.</p>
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
                    <p class="mt-3 rounded bg-red-50 px-3 py-2 text-sm font-medium text-red-800">No se pudo completar la inscripción.</p>
                    <?php
                        }
                        elseif ($msgPago !== "")
                        {
                    ?>
                    <p class="mt-3 rounded bg-red-50 px-3 py-2 text-sm font-medium text-red-800"><?php echo htmlspecialchars($msgPago, ENT_QUOTES, "UTF-8"); ?></p>
                    <?php
                        }

                        if ($yaInscrito)
                        {
                    ?>
                    <p class="mt-4 text-sm font-medium text-gray-800">Estás apuntado. Seed actual: #<?php echo (int) $yaInscrito["seed"]; ?></p>
                    <?php
                        }
                        elseif ($llenoAsis)
                        {
                    ?>
                    <p class="mt-4 text-sm text-gray-600">El torneo está completo.</p>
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
                            include __DIR__.DIRECTORY_SEPARATOR."torneo-pago-form.php";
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
            /* Acciones: creador o admin, torneo abierto. Borrar: admin solo si no ha empezado. */
            $tpMostrarOrg = TorneoController::ctrPuedeGestionarAsistentes($idFichaTorneo) && !$cerradoBlog;
            $tpMostrarBorrarAsi = $tpMostrarOrg && (TorneoController::ctrEsCreadorTorneo($idFichaTorneo) || $torneo->ctrTorneoSinIniciar($valor));
            $tpOrgIds = $tpMostrarOrg ? UsuariosModel::mdlIdsOrganizadoresTorneo($idFichaTorneo) : array();
            $tpIdCreador = isset($valor["id_usuario"]) ? (int) $valor["id_usuario"] : 0;
            /* El inscrito logueado puede quitarse solo a si mismo, si aun no ha empezado. */
            $tpYoId = isset($_SESSION["id"]) ? (int) $_SESSION["id"] : 0;
            $tpMostrarDesapuntar = ($tpYoId > 0 && $yaInscritoBlog && $sinIniciarBlog && !$cerradoBlog);
            include("torneo-standing.php");
        }
    ?>
    <!-- END CONTENIDO FICHA TORNEO -->
