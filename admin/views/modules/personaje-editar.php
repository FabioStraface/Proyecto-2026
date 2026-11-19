<?php
/* ============================================================
   EDICION DE UN PERSONAJE
   Nombre, emoji y las tres stats del roster.
   ============================================================ */
$errorForm = isset($errorFormPersonaje) ? $errorFormPersonaje : "";
$id = isset($_GET["id"]) ? (int) $_GET["id"] : 0;
$pj = AdminModel::mdlSacarPersonaje($id);
if (!$pj)
{
    echo '<div class="alert alert-danger">No se ha encontrado el personaje.</div>';
    echo '<a href="personajes" class="btn btn-secondary">Volver</a>';
    return;
}
?>
<div class="d-sm-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0 text-gray-800">Editar personaje</h1>
    <a href="personajes" class="btn btn-secondary btn-sm">Volver al listado</a>
</div>

<?php if ($errorForm !== ""): ?>
<div class="alert alert-danger"><?php echo htmlspecialchars($errorForm, ENT_QUOTES, "UTF-8"); ?></div>
<?php endif; ?>

<div class="card shadow mb-4">
    <div class="card-body">
        <form method="post" action="personaje-editar/<?php echo (int) $pj["id"]; ?>">
            <input type="hidden" name="guardar_personaje" value="1">
            <input type="hidden" name="id" value="<?php echo (int) $pj["id"]; ?>">
            <div class="form-row">
                <div class="form-group col-md-6">
                    <label for="nombre">Nombre</label>
                    <input type="text" class="form-control" id="nombre" name="nombre" required maxlength="150"
                        value="<?php echo htmlspecialchars((string) $pj["nombre"], ENT_QUOTES, "UTF-8"); ?>">
                </div>
                <div class="form-group col-md-6">
                    <label for="emoji">Emoji</label>
                    <input type="text" class="form-control" id="emoji" name="emoji" required maxlength="10"
                        value="<?php echo htmlspecialchars((string) $pj["emoji"], ENT_QUOTES, "UTF-8"); ?>">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group col-md-4">
                    <label for="fuerza">Fuerza</label>
                    <input type="number" class="form-control" id="fuerza" name="fuerza" required min="0" max="100"
                        value="<?php echo (int) $pj["fuerza"]; ?>">
                </div>
                <div class="form-group col-md-4">
                    <label for="agilidad">Agilidad</label>
                    <input type="number" class="form-control" id="agilidad" name="agilidad" required min="0" max="100"
                        value="<?php echo (int) $pj["agilidad"]; ?>">
                </div>
                <div class="form-group col-md-4">
                    <label for="inteligencia">Inteligencia</label>
                    <input type="number" class="form-control" id="inteligencia" name="inteligencia" required min="0" max="100"
                        value="<?php echo (int) $pj["inteligencia"]; ?>">
                </div>
            </div>
            <button type="submit" class="btn btn-primary">Guardar</button>
        </form>
    </div>
</div>
