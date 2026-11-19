<?php
/* ============================================================
   EDITAR PERFIL
   Solo el logueado. El POST se trata antes de pintar cabecera
   para poder redirigir si todo va bien.
   ============================================================ */
UsuarioController::ctrComprobacion();

$ctrlEd = new UsuarioController();
$errorEd = $ctrlEd->ctrGuardarPerfil();

$idEd = (int) $_SESSION['id'];
$jugEd = $ctrlEd->ctrSacarUsuario($idEd);
if (!$jugEd)
{
    header("Location: ".Ruta::abs("login"));
    exit;
}

$regCtrlEd = new RegionController();
$regionesEd = $regCtrlEd->ctrSacarRegiones();

/* Si el guardado fallo, se rellenan los campos enviados. */
$valUsu = isset($_POST['usuario']) ? (string) $_POST['usuario'] : (string) $jugEd['usuario'];
$valNom = isset($_POST['nombre']) ? (string) $_POST['nombre'] : (string) $jugEd['nombre'];
$valApe = isset($_POST['apellidos']) ? (string) $_POST['apellidos'] : (string) $jugEd['apellidos'];
$valReg = isset($_POST['id_region']) ? (int) $_POST['id_region'] : (int) $jugEd['id_region'];

include("cabecera.php");

$fotoEd = function_exists("tpFotoJugador") ? tpFotoJugador($jugEd['img']) : "views/assets/img/blog/default.png";
?>

<section class="section-top" style="background-image: url(views/assets/img/bg/section-top.png);background-size:cover; background-position: center center;">
    <div class="container">
        <div class="row">
            <div class="col-lg-12 col-sm-12 col-xs-12 text-center">
                <div class="section-top-title">
                    <h1>Editar perfil</h1>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="pf-wrap">
    <div class="pf-inner pf-edit-inner">
        <article class="pf-card">
            <div class="pf-card-head">
                <h2 class="pf-h">Tus datos</h2>
                <a class="pf-h-sub" href="<?php echo htmlspecialchars(Ruta::url('perfil')); ?>">Ver perfil</a>
            </div>

            <?php
                if ($errorEd != "")
                {
            ?>
            <p class="pf-edit-err" role="alert"><?php echo htmlspecialchars($errorEd); ?></p>
            <?php
                }
            ?>

            <form class="pf-edit-form" id="pf-edit-form" action="<?php echo htmlspecialchars(Ruta::url('editar-perfil')); ?>" method="post" enctype="multipart/form-data" novalidate>
                <input type="hidden" name="editar_perfil" value="1">

                <div class="pf-edit-foto">
                    <img id="pf-edit-preview" class="pf-edit-preview" src="<?php echo htmlspecialchars($fotoEd); ?>" alt="">
                    <div>
                        <label class="pf-edit-lab" for="foto">Foto de perfil</label>
                        <input class="pf-edit-file" type="file" name="foto" id="foto" accept="image/jpeg,image/png,image/gif,image/webp">
                        <p class="pf-edit-hint">JPG, PNG, GIF o WEBP. Máximo 2 MB. Si no eliges nada, se mantiene la actual.</p>
                        <p class="pf-edit-field-err" data-err="foto" hidden></p>
                    </div>
                </div>

                <label class="pf-edit-lab" for="usuario">Usuario</label>
                <input class="pf-edit-inp" type="text" name="usuario" id="usuario" value="<?php echo htmlspecialchars($valUsu); ?>" required minlength="3" maxlength="30" pattern="[A-Za-z0-9_]{3,30}" autocomplete="username">
                <p class="pf-edit-hint">3 a 30 caracteres: letras, números o _.</p>
                <p class="pf-edit-field-err" data-err="usuario" hidden></p>

                <label class="pf-edit-lab" for="nombre">Nombre</label>
                <input class="pf-edit-inp" type="text" name="nombre" id="nombre" value="<?php echo htmlspecialchars($valNom); ?>" required minlength="1" maxlength="80" autocomplete="given-name">
                <p class="pf-edit-field-err" data-err="nombre" hidden></p>

                <label class="pf-edit-lab" for="apellidos">Apellidos</label>
                <input class="pf-edit-inp" type="text" name="apellidos" id="apellidos" value="<?php echo htmlspecialchars($valApe); ?>" required minlength="1" maxlength="80" autocomplete="family-name">
                <p class="pf-edit-field-err" data-err="apellidos" hidden></p>

                <label class="pf-edit-lab" for="id_region">Región</label>
                <select class="pf-edit-inp" name="id_region" id="id_region" required>
                    <option value="">Elige región</option>
                    <?php
                        foreach ($regionesEd as $reg)
                        {
                            $idR = (int) $reg['id'];
                            $sel = ($idR == $valReg) ? " selected" : "";
                    ?>
                    <option value="<?php echo $idR; ?>"<?php echo $sel; ?>><?php echo htmlspecialchars($reg['localidad']); ?></option>
                    <?php
                        }
                    ?>
                </select>
                <p class="pf-edit-field-err" data-err="id_region" hidden></p>

                <label class="pf-edit-lab" for="password">Nueva contraseña</label>
                <input class="pf-edit-inp" type="password" name="password" id="password" minlength="4" maxlength="150" autocomplete="new-password" placeholder="Dejar en blanco para no cambiar">
                <p class="pf-edit-field-err" data-err="password" hidden></p>

                <label class="pf-edit-lab" for="password2">Repetir contraseña</label>
                <input class="pf-edit-inp" type="password" name="password2" id="password2" minlength="4" maxlength="150" autocomplete="new-password" placeholder="Repite la nueva contraseña">
                <p class="pf-edit-field-err" data-err="password2" hidden></p>

                <div class="pf-edit-actions">
                    <a class="cal-btn" href="<?php echo htmlspecialchars(Ruta::url('perfil')); ?>">Cancelar</a>
                    <button type="submit" class="cal-btn cal-btn-ok">Guardar cambios</button>
                </div>
            </form>
        </article>
    </div>
</section>
<script src="views/assets/js/editar-perfil.js?v=20261115f"></script>
