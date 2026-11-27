<?php
/* ============================================================
   CABECERA: head + sidebar + topbar de SB Admin 2
   Los href de paginas son relativos a <base href> = /.../admin/
   CSS/JS/img viven en views/ (AdminRuta::asset).
   ============================================================ */
$rutaActual = isset($_GET["ruta"]) ? (string) $_GET["ruta"] : "inicio";
$nickAdmin = isset($_SESSION["usuario"]) ? htmlspecialchars((string) $_SESSION["usuario"], ENT_QUOTES, "UTF-8") : "admin";

$activoInicio = ($rutaActual === "inicio") ? " active" : "";
$activoJug = (strpos($rutaActual, "jugador") === 0) ? " active" : "";
$activoTor = (strpos($rutaActual, "torneo") === 0) ? " active" : "";
$activoPj = ($rutaActual === "personajes" || strpos($rutaActual, "personaje-") === 0) ? " active" : "";
$activoReg = ($rutaActual === "regiones" || strpos($rutaActual, "region-") === 0) ? " active" : "";
$activoTemp = ($rutaActual === "temporadas") ? " active" : "";
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Admin · Arena</title>
    <base href="<?php echo htmlspecialchars(AdminRuta::baseHref(), ENT_QUOTES, "UTF-8"); ?>">
    <!-- Favicon del sitio publico (Arena). -->
    <link rel="icon" type="image/png" href="<?php echo htmlspecialchars(AdminRuta::absPublico("views/assets/img/favicon.png"), ENT_QUOTES, "UTF-8"); ?>?v=arena3">
    <link rel="apple-touch-icon" href="<?php echo htmlspecialchars(AdminRuta::absPublico("views/assets/img/favicon.png"), ENT_QUOTES, "UTF-8"); ?>?v=arena3">

    <!-- Fuentes e iconos de la plantilla SB Admin 2 (carpeta views/) -->
    <link href="<?php echo htmlspecialchars(AdminRuta::asset("vendor/fontawesome-free/css/all.min.css"), ENT_QUOTES, "UTF-8"); ?>" rel="stylesheet" type="text/css">
    <link href="https://fonts.googleapis.com/css?family=Nunito:200,200i,300,300i,400,400i,600,600i,700,700i,800,800i,900,900i" rel="stylesheet">
    <link href="<?php echo htmlspecialchars(AdminRuta::asset("css/sb-admin-2.min.css"), ENT_QUOTES, "UTF-8"); ?>" rel="stylesheet">
    <link href="<?php echo htmlspecialchars(AdminRuta::asset("vendor/datatables/dataTables.bootstrap4.min.css"), ENT_QUOTES, "UTF-8"); ?>" rel="stylesheet">
</head>

<body id="page-top">

    <div id="wrapper">

        <!-- Sidebar -->
        <ul class="navbar-nav bg-gradient-primary sidebar sidebar-dark accordion" id="accordionSidebar">

            <a class="sidebar-brand d-flex align-items-center justify-content-center" href="inicio">
                <div class="sidebar-brand-icon rotate-n-15">
                    <i class="fas fa-gamepad"></i>
                </div>
                <div class="sidebar-brand-text mx-3">Torneo Admin</div>
            </a>

            <hr class="sidebar-divider my-0">

            <li class="nav-item<?php echo $activoInicio; ?>">
                <a class="nav-link" href="inicio">
                    <i class="fas fa-fw fa-tachometer-alt"></i>
                    <span>Inicio</span>
                </a>
            </li>

            <hr class="sidebar-divider">
            <div class="sidebar-heading">Circuito</div>

            <li class="nav-item<?php echo $activoJug; ?>">
                <a class="nav-link" href="jugadores">
                    <i class="fas fa-fw fa-users"></i>
                    <span>Jugadores</span>
                </a>
            </li>

            <li class="nav-item<?php echo $activoTor; ?>">
                <a class="nav-link" href="torneos">
                    <i class="fas fa-fw fa-trophy"></i>
                    <span>Torneos</span>
                </a>
            </li>

            <li class="nav-item<?php echo $activoPj; ?>">
                <a class="nav-link" href="personajes">
                    <i class="fas fa-fw fa-mask"></i>
                    <span>Personajes</span>
                </a>
            </li>

            <li class="nav-item<?php echo $activoReg; ?>">
                <a class="nav-link" href="regiones">
                    <i class="fas fa-fw fa-map-marker-alt"></i>
                    <span>Regiones</span>
                </a>
            </li>

            <li class="nav-item<?php echo $activoTemp; ?>">
                <a class="nav-link" href="temporadas">
                    <i class="fas fa-fw fa-calendar-alt"></i>
                    <span>Temporadas</span>
                </a>
            </li>

            <hr class="sidebar-divider">
            <div class="sidebar-heading">Sitio</div>

            <li class="nav-item">
                <a class="nav-link" href="<?php echo htmlspecialchars(AdminRuta::absPublico("inicio"), ENT_QUOTES, "UTF-8"); ?>">
                    <i class="fas fa-fw fa-globe"></i>
                    <span>Ver web pública</span>
                </a>
            </li>

            <hr class="sidebar-divider d-none d-md-block">
            <div class="text-center d-none d-md-inline">
                <button class="rounded-circle border-0" id="sidebarToggle"></button>
            </div>
        </ul>
        <!-- Fin sidebar -->

        <div id="content-wrapper" class="d-flex flex-column">
            <div id="content">

                <!-- Topbar -->
                <nav class="navbar navbar-expand navbar-light bg-white topbar mb-4 static-top shadow">
                    <button id="sidebarToggleTop" class="btn btn-link d-md-none rounded-circle mr-3">
                        <i class="fa fa-bars"></i>
                    </button>

                    <span class="d-none d-sm-inline-block text-gray-600 small ml-md-3">Panel de administración</span>

                    <ul class="navbar-nav ml-auto">
                        <div class="topbar-divider d-none d-sm-block"></div>
                        <li class="nav-item dropdown no-arrow">
                            <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button"
                                data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                <span class="mr-2 d-none d-lg-inline text-gray-600 small"><?php echo $nickAdmin; ?></span>
                                <img class="img-profile rounded-circle" src="<?php echo htmlspecialchars(AdminRuta::asset("img/undraw_profile.svg"), ENT_QUOTES, "UTF-8"); ?>" alt="">
                            </a>
                            <div class="dropdown-menu dropdown-menu-right shadow animated--grow-in" aria-labelledby="userDropdown">
                                <a class="dropdown-item" href="<?php echo htmlspecialchars(AdminRuta::absPublico("editar-perfil"), ENT_QUOTES, "UTF-8"); ?>">
                                    <i class="fas fa-user fa-sm fa-fw mr-2 text-gray-400"></i>
                                    Editar perfil
                                </a>
                                <div class="dropdown-divider"></div>
                                <a class="dropdown-item" href="#" data-toggle="modal" data-target="#logoutModal">
                                    <i class="fas fa-sign-out-alt fa-sm fa-fw mr-2 text-gray-400"></i>
                                    Cerrar sesión
                                </a>
                            </div>
                        </li>
                    </ul>
                </nav>
                <!-- Fin topbar -->

                <div class="container-fluid">
                <?php
                /* Avisos de alta/edicion/borrado (verde / amarillo / rojo). */
                Funciones::pintarAvisoOk("admin");
                if (!empty($_SESSION["admin_err"]))
                {
                    echo '<div class="alert alert-danger">'.htmlspecialchars((string) $_SESSION["admin_err"], ENT_QUOTES, "UTF-8").'</div>';
                    unset($_SESSION["admin_err"]);
                }
                ?>
