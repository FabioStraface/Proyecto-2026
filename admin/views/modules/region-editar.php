<?php
/* ============================================================
   EDICION DE UNA REGION (nombre)
   ============================================================ */
$errorForm = isset($errorFormRegion) ? $errorFormRegion : "";
$id = isset($_GET["id"]) ? (int) $_GET["id"] : 0;
$region = AdminModel::mdlSacarRegion($id);
if (!$region)
{
    echo '<div class="alert alert-danger">No se ha encontrado la región.</div>';
    echo '<a href="regiones" class="btn btn-secondary">Volver</a>';
    return;
}
?>
<div class="d-sm-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0 text-gray-800">Editar región</h1>
    <a href="regiones" class="btn btn-secondary btn-sm">Volver al listado</a>
</div>

<?php if ($errorForm !== ""): ?>
<div class="alert alert-danger"><?php echo htmlspecialchars($errorForm, ENT_QUOTES, "UTF-8"); ?></div>
<?php endif; ?>

<div class="card shadow mb-4">
    <div class="card-body">
        <form method="post" action="region-editar/<?php echo (int) $region["id"]; ?>">
            <input type="hidden" name="renombrar_region" value="1">
            <input type="hidden" name="id" value="<?php echo (int) $region["id"]; ?>">
            <div class="form-group">
                <label for="localidad">Nombre</label>
                <input type="text" class="form-control" id="localidad" name="localidad" required maxlength="150"
                    value="<?php echo htmlspecialchars((string) $region["localidad"], ENT_QUOTES, "UTF-8"); ?>">
            </div>
            <button type="submit" class="btn btn-primary">Guardar</button>
        </form>
    </div>
</div>
