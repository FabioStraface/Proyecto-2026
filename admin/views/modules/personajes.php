<?php
/* ============================================================
   PERSONAJES DEL CIRCUITO
   Roster: emoji, nombre y stats. Alta a la izquierda, listado
   a la derecha (mismo esquema que regiones).
   ============================================================ */
$errorForm = isset($errorFormPersonaje) ? $errorFormPersonaje : "";
$lista = AdminModel::mdlListarPersonajesConUso();
?>
<div class="d-sm-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0 text-gray-800">Personajes</h1>
</div>

<?php if ($errorForm !== ""): ?>
<div class="alert alert-danger"><?php echo htmlspecialchars($errorForm, ENT_QUOTES, "UTF-8"); ?></div>
<?php endif; ?>

<div class="row">
    <div class="col-lg-4">
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Nuevo personaje</h6>
            </div>
            <div class="card-body">
                <form method="post" action="personajes">
                    <input type="hidden" name="crear_personaje" value="1">
                    <div class="form-group">
                        <label for="nombre">Nombre</label>
                        <input type="text" class="form-control" id="nombre" name="nombre" required maxlength="150">
                    </div>
                    <div class="form-group">
                        <label for="emoji">Emoji</label>
                        <input type="text" class="form-control" id="emoji" name="emoji" required maxlength="10" placeholder="🦊">
                    </div>
                    <div class="form-row">
                        <div class="form-group col-4">
                            <label for="fuerza">Fue</label>
                            <input type="number" class="form-control" id="fuerza" name="fuerza" required min="0" max="100" value="50">
                        </div>
                        <div class="form-group col-4">
                            <label for="agilidad">Agi</label>
                            <input type="number" class="form-control" id="agilidad" name="agilidad" required min="0" max="100" value="50">
                        </div>
                        <div class="form-group col-4">
                            <label for="inteligencia">Int</label>
                            <input type="number" class="form-control" id="inteligencia" name="inteligencia" required min="0" max="100" value="50">
                        </div>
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
                    <table class="table table-bordered" id="dataTable" width="100%" cellspacing="0">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th></th>
                                <th>Nombre</th>
                                <th>Fue</th>
                                <th>Agi</th>
                                <th>Int</th>
                                <th>Usos</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($lista as $p): ?>
                            <tr>
                                <td><?php echo (int) $p["id"]; ?></td>
                                <td><?php echo htmlspecialchars((string) $p["emoji"], ENT_QUOTES, "UTF-8"); ?></td>
                                <td><?php echo htmlspecialchars((string) $p["nombre"], ENT_QUOTES, "UTF-8"); ?></td>
                                <td><?php echo (int) $p["fuerza"]; ?></td>
                                <td><?php echo (int) $p["agilidad"]; ?></td>
                                <td><?php echo (int) $p["inteligencia"]; ?></td>
                                <td><?php echo (int) $p["usos"]; ?></td>
                                <td class="text-nowrap">
                                    <a class="btn btn-sm btn-primary" href="personaje-editar/<?php echo (int) $p["id"]; ?>">Editar</a>
                                    <?php if ((int) $p["usos"] === 0): ?>
                                    <button type="button" class="btn btn-sm btn-danger"
                                        data-toggle="modal" data-target="#borrarModal"
                                        data-action="personajes"
                                        data-campo="borrar_personaje"
                                        data-id="<?php echo (int) $p["id"]; ?>"
                                        data-titulo="<?php echo htmlspecialchars("¿Borrar el personaje «".$p["nombre"]."»?", ENT_QUOTES, "UTF-8"); ?>"
                                        data-intro="Si aceptas se perderá exactamente esto:"
                                        data-items="<?php echo htmlspecialchars(AdminController::ctrAttrLista(array(
                                            "El personaje «".$p["nombre"]."» del roster.",
                                            "No está usado en ninguna partida.",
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
