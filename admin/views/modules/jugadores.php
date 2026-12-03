<?php
/* ============================================================
   LISTADO DE JUGADORES
   Ver -> perfil publico. Borrar solo si no hay partidas
   ni inscripciones (sin convertir a NPC). Admin no se borra.
   ============================================================ */
$adminCtrl = new AdminController();
$datos = $adminCtrl->ctrListarJugadores();
?>
<div class="d-sm-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0 text-gray-800">Jugadores</h1>
    <a href="jugador-nuevo" class="btn btn-primary btn-sm">
        <i class="fas fa-plus fa-sm"></i> Nuevo jugador
    </a>
</div>

<div class="card shadow mb-4">
    <div class="card-header py-3">
        <h6 class="m-0 font-weight-bold text-primary">Jugadores (sin NPC)</h6>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered" id="dataTable" width="100%" cellspacing="0">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Usuario</th>
                        <th>Nombre</th>
                        <th>Región</th>
                        <th>Puntos</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($datos["lista"] as $j): ?>
                    <?php $esAdminFila = ((string) $j["usuario"] === "admin"); ?>
                    <tr>
                        <td><?php echo (int) $j["id"]; ?></td>
                        <td><?php echo htmlspecialchars((string) $j["usuario"], ENT_QUOTES, "UTF-8"); ?></td>
                        <td><?php echo htmlspecialchars(trim($j["nombre"]." ".$j["apellidos"]), ENT_QUOTES, "UTF-8"); ?></td>
                        <td><?php echo htmlspecialchars((string) $j["localidad"], ENT_QUOTES, "UTF-8"); ?></td>
                        <td><?php echo (int) $j["puntuacion"]; ?></td>
                        <td class="text-nowrap">
                            <a class="btn btn-sm btn-outline-secondary" href="<?php echo htmlspecialchars(AdminRuta::absPublico("perfil/".(int) $j["id"]), ENT_QUOTES, "UTF-8"); ?>">Ver</a>
                            <a class="btn btn-sm btn-primary" href="jugador-editar/<?php echo (int) $j["id"]; ?>">Editar</a>
                            <?php if (!$esAdminFila): ?>
                            <?php
                                $avisoJ = $adminCtrl->ctrAvisoBorrarJugador($j);
                                if (!empty($avisoJ["puede"]))
                                {
                            ?>
                            <button type="button" class="btn btn-sm btn-danger"
                                data-toggle="modal" data-target="#borrarModal"
                                data-action="jugadores"
                                data-campo="borrar_jugador"
                                data-id="<?php echo (int) $j["id"]; ?>"
                                data-titulo="<?php echo htmlspecialchars($avisoJ["titulo"], ENT_QUOTES, "UTF-8"); ?>"
                                data-intro="<?php echo htmlspecialchars($avisoJ["intro"], ENT_QUOTES, "UTF-8"); ?>"
                                data-items="<?php echo htmlspecialchars(AdminController::ctrAttrLista($avisoJ["items"]), ENT_QUOTES, "UTF-8"); ?>">Borrar</button>
                            <?php
                                }
                            ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
