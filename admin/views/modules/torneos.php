<?php
/* ============================================================
   LISTADO DE TORNEOS
   Ver -> ficha publica. Borrar: temporadas anteriores, o de
   esta si aun no empieza (las inscripciones se van con el torneo).
   El modal avisa: se borran el torneo, las partidas y los inscritos.
   ============================================================ */
$lista = AdminModel::mdlListarTorneos();
$adminCtrl = new AdminController();
$rangoTemp = $adminCtrl->ctrRangoTemporadaActual();
?>
<div class="d-sm-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0 text-gray-800">Torneos</h1>
    <a href="torneo-nuevo" class="btn btn-primary btn-sm">
        <i class="fas fa-plus fa-sm"></i> Nuevo torneo
    </a>
</div>

<div class="card shadow mb-4">
    <div class="card-header py-3">
        <h6 class="m-0 font-weight-bold text-primary">Calendario del circuito</h6>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered" id="dataTable" width="100%" cellspacing="0">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nombre</th>
                        <th>Región</th>
                        <th>Inicio</th>
                        <th>Fin</th>
                        <th>Cuadro</th>
                        <th>Precio</th>
                        <th>Inscritos</th>
                        <th>Estado</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($lista as $t): ?>
                    <tr>
                        <td><?php echo (int) $t["id_torneo"]; ?></td>
                        <td><?php echo htmlspecialchars((string) $t["nombre"], ENT_QUOTES, "UTF-8"); ?></td>
                        <td><?php echo htmlspecialchars((string) $t["localidad"], ENT_QUOTES, "UTF-8"); ?></td>
                        <td><?php echo htmlspecialchars(substr((string) $t["fecha_inicio"], 0, 16), ENT_QUOTES, "UTF-8"); ?></td>
                        <td><?php echo htmlspecialchars(substr((string) $t["fecha_fin"], 0, 16), ENT_QUOTES, "UTF-8"); ?></td>
                        <td><?php echo (int) $t["max_entrant"]; ?></td>
                        <?php
                            /* Cuota de inscripcion (columna torneo.precio). */
                            $precioFila = (isset($t["precio"]) && is_numeric($t["precio"])) ? (float) $t["precio"] : 5.00;
                        ?>
                        <td><?php echo htmlspecialchars(number_format($precioFila, 2, ",", "")." €", ENT_QUOTES, "UTF-8"); ?></td>
                        <td><?php echo (int) $t["inscritos"]; ?></td>
                        <td>
                            <?php if (!empty($t["estado"])): ?>
                                <span class="badge badge-secondary">Cerrado</span>
                            <?php else: ?>
                                <span class="badge badge-success">Abierto</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-nowrap">
                            <a class="btn btn-sm btn-primary" href="torneo-editar/<?php echo (int) $t["id_torneo"]; ?>">Editar</a>
                            <a class="btn btn-sm btn-outline-secondary" href="<?php echo htmlspecialchars(AdminRuta::absPublico("torneo/".(int) $t["id_torneo"]), ENT_QUOTES, "UTF-8"); ?>">Ver</a>
                            <?php
                                $puedeBor = TorneoModel::mdlPuedeBorrarTorneo($t, (int) $t["inscritos"], $rangoTemp["inicio"], $rangoTemp["fin"]);
                                if ($puedeBor["ok"])
                                {
                                    $avisoT = $adminCtrl->ctrAvisoBorrarTorneo($t);
                            ?>
                            <button type="button" class="btn btn-sm btn-danger"
                                data-toggle="modal" data-target="#borrarModal"
                                data-action="torneos"
                                data-campo="borrar_torneo"
                                data-id="<?php echo (int) $t["id_torneo"]; ?>"
                                data-titulo="<?php echo htmlspecialchars($avisoT["titulo"], ENT_QUOTES, "UTF-8"); ?>"
                                data-intro="<?php echo htmlspecialchars($avisoT["intro"], ENT_QUOTES, "UTF-8"); ?>"
                                data-items="<?php echo htmlspecialchars(AdminController::ctrAttrLista($avisoT["items"]), ENT_QUOTES, "UTF-8"); ?>">Borrar</button>
                            <?php
                                }
                            ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
