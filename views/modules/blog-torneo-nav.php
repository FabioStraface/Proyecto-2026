<?php
/* ============================================================
   SUBBARRA DE LA FICHA PUBLICA /torneo/{id}
   Inicio siempre. Registro solo si no ha empezado.
   Bracket si ya empezo o termino. Asistentes siempre.
   Resultados solo si el torneo esta cerrado (estado = 1).
   ============================================================ */
$idNavBlog = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$vistaNavBlog = (isset($_GET['vista']) && $_GET['vista'] != "") ? (string) $_GET['vista'] : "inicio";
$ctrlNavBlog = new TorneoController();
$sinIniciarNavBlog = $ctrlNavBlog->ctrTorneoSinIniciar($valor);
$cerradoNavBlog = !empty($valor['estado']);

$claseIniBlog = ($vistaNavBlog == "inicio") ? "tnav-link tnav-on" : "tnav-link";
$claseRegBlog = ($vistaNavBlog == "registro") ? "tnav-link tnav-on" : "tnav-link";
$claseAsiBlog = ($vistaNavBlog == "asistentes") ? "tnav-link tnav-on" : "tnav-link";
$claseResBlog = ($vistaNavBlog == "resultados") ? "tnav-link tnav-on" : "tnav-link";
/* Si blog-torneo no calculo el cupo, lo saco aqui para no pintar Registro. */
if (!isset($mostrarRegistroBlog))
{
    $totalNavCupo = $ctrlNavBlog->ctrSacarTotalAsistentes($idNavBlog);
    $maxNavCupo = isset($valor["max_entrant"]) ? (int) $valor["max_entrant"] : 0;
    $llenoNavCupo = ($maxNavCupo > 0 && (int) $totalNavCupo >= $maxNavCupo);
    $yaNavInscrito = false;
    if (isset($_SESSION["id"]))
    {
        $yaNavInscrito = (bool) $ctrlNavBlog->ctrSacarSeedDelJugador((int) $_SESSION["id"], $idNavBlog);
    }
    $mostrarRegistroBlog = ($sinIniciarNavBlog && !$llenoNavCupo && !$yaNavInscrito);
}
?>
<nav class="tnav" aria-label="Ficha del torneo">
    <a class="<?php echo $claseIniBlog; ?>" href="<?php echo htmlspecialchars(Ruta::url("torneo", $idNavBlog), ENT_QUOTES, "UTF-8"); ?>">Inicio</a>
    <?php
        if ($mostrarRegistroBlog)
        {
    ?>
    <a class="<?php echo $claseRegBlog; ?>" href="<?php echo htmlspecialchars(Ruta::url("torneo", $idNavBlog, array("vista" => "registro")), ENT_QUOTES, "UTF-8"); ?>">Registrate al torneo</a>
    <?php
        }
        elseif (!$sinIniciarNavBlog)
        {
    ?>
    <a class="tnav-link" href="<?php echo htmlspecialchars(Ruta::url("torneo-resumen", $idNavBlog, array("desde" => "torneos")), ENT_QUOTES, "UTF-8"); ?>">Bracket</a>
    <?php
        }
    ?>
    <a class="<?php echo $claseAsiBlog; ?>" href="<?php echo htmlspecialchars(Ruta::url("torneo", $idNavBlog, array("vista" => "asistentes")), ENT_QUOTES, "UTF-8"); ?>">Asistentes</a>
    <?php
        if ($cerradoNavBlog)
        {
    ?>
    <a class="<?php echo $claseResBlog; ?>" href="<?php echo htmlspecialchars(Ruta::url("torneo", $idNavBlog, array("vista" => "resultados")), ENT_QUOTES, "UTF-8"); ?>">Resultados</a>
    <?php
        }
    ?>
</nav>
