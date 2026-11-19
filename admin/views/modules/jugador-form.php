<?php
/* ============================================================
   FORMULARIO COMPARTIDO ALTA / EDICION DE JUGADOR
   ============================================================ */
$titulo = $esNuevo ? "Nuevo jugador" : "Editar jugador";
$action = $esNuevo ? "jugador-nuevo" : ("jugador-editar/".(int) $jugador["id"]);
?>
<div class="d-sm-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0 text-gray-800"><?php echo htmlspecialchars($titulo, ENT_QUOTES, "UTF-8"); ?></h1>
    <a href="jugadores" class="btn btn-secondary btn-sm">Volver al listado</a>
</div>

<?php if ($errorForm !== ""): ?>
<div class="alert alert-danger"><?php echo htmlspecialchars($errorForm, ENT_QUOTES, "UTF-8"); ?></div>
<?php endif; ?>

<div class="card shadow mb-4">
    <div class="card-body">
        <form method="post" action="<?php echo htmlspecialchars($action, ENT_QUOTES, "UTF-8"); ?>">
            <input type="hidden" name="guardar_jugador" value="1">
            <input type="hidden" name="id" value="<?php echo (int) $jugador["id"]; ?>">

            <div class="form-row">
                <div class="form-group col-md-4">
                    <label for="usuario">Usuario</label>
                    <input type="text" class="form-control" id="usuario" name="usuario" required maxlength="30"
                        pattern="[A-Za-z0-9_]{3,30}"
                        value="<?php echo htmlspecialchars((string) $jugador["usuario"], ENT_QUOTES, "UTF-8"); ?>">
                </div>
                <div class="form-group col-md-4">
                    <label for="nombre">Nombre</label>
                    <input type="text" class="form-control" id="nombre" name="nombre" required maxlength="80"
                        value="<?php echo htmlspecialchars((string) $jugador["nombre"], ENT_QUOTES, "UTF-8"); ?>">
                </div>
                <div class="form-group col-md-4">
                    <label for="apellidos">Apellidos</label>
                    <input type="text" class="form-control" id="apellidos" name="apellidos" required maxlength="80"
                        value="<?php echo htmlspecialchars((string) $jugador["apellidos"], ENT_QUOTES, "UTF-8"); ?>">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group col-md-4">
                    <label for="id_region">Región</label>
                    <select class="form-control" id="id_region" name="id_region" required>
                        <?php foreach ($regiones as $reg): ?>
                        <option value="<?php echo (int) $reg["id"]; ?>"<?php echo ((int) $reg["id"] === (int) $jugador["id_region"]) ? " selected" : ""; ?>>
                            <?php echo htmlspecialchars((string) $reg["localidad"], ENT_QUOTES, "UTF-8"); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group col-md-4">
                    <label for="puntuacion">Puntuación</label>
                    <input type="number" class="form-control" id="puntuacion" name="puntuacion" min="0" max="99999"
                        value="<?php echo (int) $jugador["puntuacion"]; ?>">
                </div>
                <?php
                    /* Organizador solo al editar: sale de torneo_organizador. */
                    if (!$esNuevo)
                    {
                        $orgSel = UsuariosModel::mdlPrimerTorneoQueOrganiza((int) $jugador["id"]);
                        if (!isset($listaTorneos) || !is_array($listaTorneos))
                        {
                            $listaTorneos = array();
                        }
                ?>
                <div class="form-group col-md-4">
                    <label for="organizador">Organizador</label>
                    <select class="form-control" id="organizador" name="organizador">
                        <option value="0"<?php echo ($orgSel === 0) ? " selected" : ""; ?>>Ningún torneo</option>
                        <?php foreach ($listaTorneos as $torOrg): ?>
                        <option value="<?php echo (int) $torOrg["id_torneo"]; ?>"<?php echo ($orgSel === (int) $torOrg["id_torneo"]) ? " selected" : ""; ?>>
                            <?php echo htmlspecialchars((string) $torOrg["nombre"], ENT_QUOTES, "UTF-8"); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php
                    }
                ?>
            </div>

            <div class="form-row">
                <div class="form-group col-md-6">
                    <label for="password">Contraseña<?php echo $esNuevo ? "" : " (vacío = no cambiar)"; ?></label>
                    <input type="password" class="form-control" id="password" name="password"<?php echo $esNuevo ? " required" : ""; ?> minlength="4" maxlength="150">
                </div>
                <div class="form-group col-md-6">
                    <label for="password2">Repetir contraseña</label>
                    <input type="password" class="form-control" id="password2" name="password2"<?php echo $esNuevo ? " required" : ""; ?> minlength="4" maxlength="150">
                </div>
            </div>

            <button type="submit" class="btn btn-primary">Guardar</button>
        </form>
    </div>
</div>
