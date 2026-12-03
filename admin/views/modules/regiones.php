<?php
/* ============================================================
   REGIONES DEL CIRCUITO
   Nombre en texto, sin repetir localidad. Acciones: editar y borrar.
   ============================================================ */
$errorForm = isset($errorFormRegion) ? $errorFormRegion : "";
$lista = AdminModel::mdlListarRegionesConConteo();
?>
<div class="d-sm-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0 text-gray-800">Regiones</h1>
</div>

<?php if ($errorForm !== ""): ?>
<div class="alert alert-danger"><?php echo htmlspecialchars($errorForm, ENT_QUOTES, "UTF-8"); ?></div>
<?php endif; ?>

<div class="row">
    <div class="col-lg-4">
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Nueva región</h6>
            </div>
            <div class="card-body">
                <form method="post" action="regiones">
                    <input type="hidden" name="crear_region" value="1">
                    <div class="form-group">
                        <label for="localidad">Localidad</label>
                        <input type="text" class="form-control" id="localidad" name="localidad" required maxlength="150">
                    </div>
                    <button type="submit" class="btn btn-primary btn-block">Añadir</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Listado</h6>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered" width="100%">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nombre</th>
                                <th>Jugadores</th>
                                <th>Torneos</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($lista as $r): ?>
                            <tr>
                                <td><?php echo (int) $r["id"]; ?></td>
                                <td><?php echo htmlspecialchars((string) $r["localidad"], ENT_QUOTES, "UTF-8"); ?></td>
                                <td><?php echo (int) $r["jugadores"]; ?></td>
                                <td><?php echo (int) $r["torneos"]; ?></td>
                                <td class="text-nowrap">
                                    <a class="btn btn-sm btn-primary" href="region-editar/<?php echo (int) $r["id"]; ?>">Editar</a>
                                    <?php if ((int) $r["jugadores"] === 0 && (int) $r["torneos"] === 0): ?>
                                    <button type="button" class="btn btn-sm btn-danger"
                                        data-toggle="modal" data-target="#borrarModal"
                                        data-action="regiones"
                                        data-campo="borrar_region"
                                        data-id="<?php echo (int) $r["id"]; ?>"
                                        data-titulo="<?php echo htmlspecialchars("¿Borrar la región «".$r["localidad"]."»?", ENT_QUOTES, "UTF-8"); ?>"
                                        data-intro="Si aceptas se perderá exactamente esto:"
                                        data-items="<?php echo htmlspecialchars(AdminController::ctrAttrLista(array(
                                            "La región «".$r["localidad"]."» del listado y del calendario.",
                                            "No hay jugadores ni torneos asociados.",
                                            "Esta acción no se puede deshacer."
                                        )), ENT_QUOTES, "UTF-8"); ?>">Borrar</button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
