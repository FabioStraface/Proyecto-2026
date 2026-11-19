<?php
    /* ============================================================
       PERFIL DE UN JUGADOR
       Con ?id= abre esa ficha (desde rankings / jugadores).
       Sin id, pide sesion y muestra el perfil del logueado.
       ============================================================ */
    $idPerfil = 0;
    if (isset($_GET['id']))
    {
        $idPerfil = (int) $_GET['id'];
    }
    elseif (isset($_SESSION['id']))
    {
        $idPerfil = (int) $_SESSION['id'];
    }
    else
    {
        UsuarioController::ctrComprobacion();
        exit;
    }

    $ctrlPf = new PerfilController();
    $perfil = $ctrlPf->ctrSacarPerfil($idPerfil);
    $jugadorPf = $perfil['jugador'];
    $nickUsuPf = $jugadorPf ? $jugadorPf['usuario'] : "";
    if (!$jugadorPf || strpos($nickUsuPf, "NPC") === 0)
    {
        header("Location: ".Ruta::abs("jugadores"));
        exit;
    }

    $vistaPf = isset($_GET['vista']) ? $_GET['vista'] : "general";
    if ($vistaPf != "torneos" && $vistaPf != "versus")
    {
        $vistaPf = "general";
    }

    $mainPf = $perfil['main'];
    $nickPf = strtoupper($jugadorPf['usuario']);

    include("cabecera.php");
?>

<!-- Hero: solo icono del main + nick. Sin nombre del personaje. -->
<section class="section-top pf-hero" style="background-image: url(views/assets/img/bg/section-top.png);background-size:cover; background-position: center center;">
    <div class="pf-hero-in">
        <span class="pf-hero-char" aria-hidden="true"><?php echo $mainPf ? $mainPf['emoji'] : "🎮"; ?></span>
        <h1 class="pf-hero-nick"><?php echo htmlspecialchars($nickPf); ?></h1>
    </div>
</section>

<?php
    include("perfil-nav.php");

    if ($vistaPf == "torneos")
    {
        include("perfil-torneos.php");
    }
    elseif ($vistaPf == "versus")
    {
        include("perfil-versus.php");
    }
    else
    {
        include("perfil-general.php");
    }
?>
<script src="views/assets/js/perfil.js?v=20261112c"></script>
