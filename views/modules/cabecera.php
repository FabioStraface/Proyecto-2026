<!DOCTYPE html>
<html lang="en">

<head>
    <!-- Meta -->
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <!-- The above 3 meta tags *must* come first in the head; any other head content must come *after* these tags -->
    <meta name="description" content="Monoline - Design Agency HTML Template">
    <meta name="keywords" content="agency, business, corporate, creative, html5, modern, multipurpose, One Page, parallax, startup ">		
    <!-- SITE TITLE -->
    <title>Monoline - Design Agency HTML Template</title>			
    <!-- Latest Bootstrap min CSS (sigue activo en páginas aún no migradas) -->
    <link rel="stylesheet" href="views/assets/bootstrap/css/bootstrap.min.css">		
    <!-- Google Font -->
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Poppins:300,400,500,600,700,800"> 
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Oswald:300,400,500,600">			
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
    <link rel="stylesheet" href="views/assets/css/app.css?v=20261112o">
    <!-- HTML5 shim and Respond.js IE8 support of HTML5 elements and media queries -->
    <!-- WARNING: Respond.js doesn't work if you view the page via file:// -->
    <!--[if lt IE 9]>
        <script src="https://oss.maxcdn.com/html5shiv/3.7.2/html5shiv.min.js"></script>
        <script src="https://oss.maxcdn.com/respond/1.4.2/respond.min.js"></script>
    <![endif]-->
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
            <h1 class="mb-0 site-logo"><a href="inicio"><img src="views/assets/img/logo.png" alt=""></a></h1>
            </div>
            <div class="hidden w-full min-[1200px]:block min-[1200px]:w-10/12">
            <nav class="site-navigation relative text-right" role="navigation">
                <ul class="site-menu main-menu js-clone-nav mr-auto hidden min-[992px]:block">	
                    <li><a class="nav-link" href="about">Sobre Nosotros</a></li>
                    <li><a class="nav-link" href="jugadores">Jugadores</a></li>					 
                        <li><a class="nav-link" href="rankings">Rankings</a></li>									
                    <li class="has-children">
                        <a href="porfolio" class="nav-link">Portfolio</a>
                        <ul class="dropdown">
                            <li><a href="porfolio-gal" class="nav-link">Galeria</a></li>
                            <li><a href="porfolio-ind" class="nav-link">Portfolio Individual</a></li>
                        </ul>
                    </li>	
                    <li class="has-children">
                        <a href="#" class="nav-link">Paginas</a>
                        <ul class="dropdown">
                            <li><a href="faq" class="nav-link">FAQ</a></li>
                            <li><a href="404" class="nav-link">404</a></li>
                            <li><a href="miembros" class="nav-link">Miembros</a></li>
                            <li><a href="precios" class="nav-link">Precio</a></li>
                        </ul>
                    </li>					
                    <li><a class="nav-link" href="blog-sidebar">Torneos</a></li>
                    <li><a class="nav-link" href="contacto">Contacto</a></li>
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
                                    if (is_file($blog))
                                    {
                                        return $blog;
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
                    <!-- Avatar: hover (y tap en movil) abre Ver perfil / Cerrar sesion -->
                    <li class="has-children nav-user">
                        <a href="perfil" class="nav-link nav-user-btn" aria-label="<?php echo htmlspecialchars($navNick); ?>">
                            <img class="nav-user-img" src="<?php echo htmlspecialchars($navFoto); ?>" alt="">
                        </a>
                        <ul class="dropdown">
                            <li><a href="perfil" class="nav-link">Ver perfil</a></li>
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
