<?php
/* ============================================================
   LOGIN ADMIN (login.html de SB Admin 2 pasado a PHP)
   Solo acepta el nick admin. Si ya hay sesion admin, va al dashboard.
   ============================================================ */
if (AdminController::ctrEsAdmin())
{
    header("Location: ".AdminRuta::abs("inicio"));
    exit;
}

$adminCtrl = new AdminController();
$errorLogin = $adminCtrl->ctrLogin();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Login · Arena Admin</title>
    <base href="<?php echo htmlspecialchars(AdminRuta::baseHref(), ENT_QUOTES, "UTF-8"); ?>">
    <link rel="icon" type="image/png" href="<?php echo htmlspecialchars(AdminRuta::absPublico("views/assets/img/favicon.png"), ENT_QUOTES, "UTF-8"); ?>?v=arena3">
    <!-- CSS de la plantilla: views/vendor y views/css -->
    <link href="<?php echo htmlspecialchars(AdminRuta::asset("vendor/fontawesome-free/css/all.min.css"), ENT_QUOTES, "UTF-8"); ?>" rel="stylesheet" type="text/css">
    <link href="https://fonts.googleapis.com/css?family=Nunito:200,200i,300,300i,400,400i,600,600i,700,700i,800,800i,900,900i" rel="stylesheet">
    <link href="<?php echo htmlspecialchars(AdminRuta::asset("css/sb-admin-2.min.css"), ENT_QUOTES, "UTF-8"); ?>" rel="stylesheet">
</head>
<body class="bg-gradient-primary">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-xl-10 col-lg-12 col-md-9">
                <div class="card o-hidden border-0 shadow-lg my-5">
                    <div class="card-body p-0">
                        <div class="row">
                            <div class="col-lg-6 d-none d-lg-block bg-login-image"></div>
                            <div class="col-lg-6">
                                <div class="p-5">
                                    <div class="text-center">
                                        <h1 class="h4 text-gray-900 mb-4">Panel de administración</h1>
                                    </div>
                                    <?php if ($errorLogin !== ""): ?>
                                    <div class="alert alert-danger" role="alert"><?php echo htmlspecialchars($errorLogin, ENT_QUOTES, "UTF-8"); ?></div>
                                    <?php endif; ?>
                                    <form class="user" method="post" action="login" autocomplete="on">
                                        <div class="form-group">
                                            <input type="text" name="usuario" class="form-control form-control-user"
                                                placeholder="Usuario" required maxlength="30"
                                                value="<?php echo isset($_POST["usuario"]) ? htmlspecialchars((string) $_POST["usuario"], ENT_QUOTES, "UTF-8") : ""; ?>">
                                        </div>
                                        <div class="form-group">
                                            <input type="password" name="pass" class="form-control form-control-user"
                                                placeholder="Contraseña" required>
                                        </div>
                                        <button type="submit" class="btn btn-primary btn-user btn-block">Entrar</button>
                                    </form>
                                    <hr>
                                    <div class="text-center">
                                        <a class="small" href="<?php echo htmlspecialchars(AdminRuta::absPublico("inicio"), ENT_QUOTES, "UTF-8"); ?>">Volver a la web</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script src="<?php echo htmlspecialchars(AdminRuta::asset("vendor/jquery/jquery.min.js"), ENT_QUOTES, "UTF-8"); ?>"></script>
    <script src="<?php echo htmlspecialchars(AdminRuta::asset("vendor/bootstrap/js/bootstrap.bundle.min.js"), ENT_QUOTES, "UTF-8"); ?>"></script>
    <script src="<?php echo htmlspecialchars(AdminRuta::asset("vendor/jquery-easing/jquery.easing.min.js"), ENT_QUOTES, "UTF-8"); ?>"></script>
    <script src="<?php echo htmlspecialchars(AdminRuta::asset("js/sb-admin-2.min.js"), ENT_QUOTES, "UTF-8"); ?>"></script>
</body>
</html>
