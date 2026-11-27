<!DOCTYPE html>
<html lang="es">

<head>
    <!-- Meta -->
    <meta charset="utf-8">
    <!-- Base: css/img/enlaces relativos valen tambien en /torneo/13/pool/1 -->
    <base href="<?= htmlspecialchars(Ruta::baseHref()) ?>">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <!-- The above 3 meta tags *must* come first in the head; any other head content must come *after* these tags -->
    <meta name="description" content="Torneos regionales, ranking por temporadas y cuadros en directo.">
    <meta name="keywords" content="torneos, ranking, smash, regiones, calendario">		
    <!-- SITE TITLE -->
    <title>Arena</title>
    <!-- Favicon: icono cuadrado de Arena (pestaña del navegador). -->
    <link rel="icon" type="image/png" href="views/assets/img/favicon.png?v=arena3">
    <link rel="apple-touch-icon" href="views/assets/img/favicon.png?v=arena3">
    <!-- Latest Bootstrap min CSS (sigue activo en páginas aún no migradas) -->
    <link rel="stylesheet" href="views/assets/bootstrap/css/bootstrap.min.css">		
    <!-- Google Font -->
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Poppins:400,600,700|Oswald:400,500&display=swap">
    <!-- Font Awesome CSS -->
    <link rel="stylesheet" href="views/assets/fonts/font-awesome.min.css">
    <link rel="stylesheet" href="views/assets/fonts/themify-icons.css">
    <!--- owl carousel Css-->
    <link rel="stylesheet" href="views/assets/owlcarousel/css/owl.carousel.css">
    <link rel="stylesheet" href="views/assets/owlcarousel/css/owl.theme.css">
    <!--materialdesignicons Css-->
    <link rel="stylesheet" href="views/assets/css/fonts.css">		
    <!-- animate CSS -->
    <link rel="stylesheet" href="views/assets/css/animate.css">					
    <!-- MAGNIFIC CSS -->
    <link rel="stylesheet" href="views/assets/css/magnific-popup.css">					
    <!-- Style CSS -->						
    <link rel="stylesheet" href="views/assets/css/menu.css">			
    <link rel="stylesheet" href="views/assets/css/style.css">			
    <link rel="stylesheet" href="views/assets/css/responsive.css">
    <!-- Tailwind CSS v4: al final para que las utilidades de cabecera/footer no las pise Bootstrap -->
    <link rel="stylesheet" href="views/assets/css/app.css?v=20261126m">
</head>

<body data-spy="scroll" data-offset="80">

    <!-- START PRELOADER -->
    <div class="preloader">
        <div class="spinner">
            <div class="double-bounce1"></div>
            <div class="double-bounce2"></div>
        </div>
    </div>
    <!-- END PRELOADER -->		

        <!-- START NAVBAR -->
    <div class="site-mobile-menu site-navbar-target">
        <div class="site-mobile-menu-header">
        <div class="site-mobile-menu-close mt-3">
            <span class="icon-close2 js-menu-toggle"></span>
        </div>
        </div>
        <div class="site-mobile-menu-body"></div>
    </div>
    
    <header class="site-navbar js-sticky-header site-navbar-target" role="banner">
        <div class="site-container">
        <div class="flex items-center">       
            <div class="w-1/2 min-[1200px]:w-2/12">
            <h1 class="mb-0 site-logo"><a href="inicio"><img src="views/assets/img/logo.png?v=arena7" alt="Arena"></a></h1>
            </div>
            <div class="hidden w-full min-[1200px]:block min-[1200px]:w-10/12">
            <nav class="site-navigation relative text-right" role="navigation">
                <ul class="site-menu main-menu js-clone-nav mr-auto hidden min-[992px]:block">	
                    <li><a class="nav-link" href="inicio">Inicio</a></li>
                    <li><a class="nav-link" href="about">Sobre Nosotros</a></li>
                    <li><a class="nav-link" href="jugadores">Jugadores</a></li>					 
                        <li><a class="nav-link" href="rankings">Rankings</a></li>									
                    <li><a class="nav-link" href="<?= Ruta::url('calendario') ?>">Calendario</a></li>
                    <!-- Torneos: rejilla que era Blog Feo. Sin menu Blog. -->
                    <li><a class="nav-link" href="<?= Ruta::url('torneos') ?>">Torneos</a></li>
                    <?php
                        /* Mis torneos: solo con sesion (los que tu diste de alta). */
                        if (isset($_SESSION['usuario']))
                        {
                    ?>
                    <li><a class="nav-link" href="<?= Ruta::url('mis-torneos') ?>">Mis torneos</a></li>
                    <?php
                        }
                    ?>
                    <?php
                        if (!isset($_SESSION['usuario']))
                        {
                    ?>
                    <li><a class="nav-link" href="login">Login</a></li>
                    <?php
                        }
                        else
                        {
                            /* Foto del logueado: misma regla que standing / jugadores. */
                            if (!function_exists("tpFotoJugador"))
                            {
                                function tpFotoJugador($img)
                                {
                                    $nombre = $img ? basename((string) $img) : "default.png";
                                    if ($nombre == "")
                                    {
                                        $nombre = "default.png";
                                    }
                                    $blog = "views/assets/img/blog/".$nombre;
                                    /* ?v=3: fotos de Pexels/Unsplash en blog (1.jpg...team-*). No toca default.png. */
                                    if (is_file($blog))
                                    {
                                        return $blog."?v=3";
                                    }
                                    $faces = "admin/views/images/faces/".$nombre;
                                    if (is_file($faces))
                                    {
                                        return $faces;
                                    }

                                    return "views/assets/img/blog/default.png";
                                }
                            }
                            $navUsuCtrl = new UsuarioController();
                            $navJug = $navUsuCtrl->ctrSacarUsuario(isset($_SESSION['id']) ? (int) $_SESSION['id'] : 0);
                            $navFoto = tpFotoJugador($navJug ? $navJug['img'] : "");
                            $navNick = $navJug ? $navJug['usuario'] : (string) $_SESSION['usuario'];
                    ?>
                    <!-- Avatar: Ver / Editar perfil, Zona admin (solo nick admin) y Cerrar sesion -->
                    <li class="has-children nav-user">
                        <a href="perfil" class="nav-link nav-user-btn" aria-label="<?php echo htmlspecialchars($navNick); ?>">
                            <img class="nav-user-img" src="<?php echo htmlspecialchars($navFoto); ?>" alt="">
                        </a>
                        <ul class="dropdown">
                            <li><a href="<?= Ruta::url('perfil') ?>" class="nav-link">Ver perfil</a></li>
                            <li><a href="<?= Ruta::url('editar-perfil') ?>" class="nav-link">Editar perfil</a></li>
                            <?php if (isset($_SESSION['usuario']) && (string) $_SESSION['usuario'] === 'admin'): ?>
                            <li><a href="<?= htmlspecialchars(Ruta::abs('admin/inicio')) ?>" class="nav-link">Zona admin</a></li>
                            <?php endif; ?>
                            <li><a href="logout" class="nav-link">Cerrar sesión</a></li>
                        </ul>
                    </li>
                    <?php
                        }
                    ?> 
                </ul>
            </nav>
            </div>
            <div class="relative top-[3px] inline-block w-1/2 py-4 min-[1200px]:hidden">
            <a href="#" class="site-menu-toggle js-menu-toggle float-right"><span class="icon-menu text-[1.75rem] leading-none"></span></a>
            </div>
        </div>
        </div>
    </header>
<!-- END NAVBAR-->
<?php
    /* Aviso: el JS lo coloca en el gris, bajo el tnav o bajo el azul. */
    Funciones::pintarAvisoOk();
?>
