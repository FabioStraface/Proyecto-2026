<?php
/* ============================================================
   TEMPORADAS DEL CIRCUITO
   T1 = ene 2025. Cada ciclo son 6 meses. El cierre automatico
   sigue en la web publica; aqui solo se consulta el estado.
   ============================================================ */
$adminCtrl = new AdminController();
$datos = $adminCtrl->ctrDatosTemporadas();
?>
<div class="d-sm-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0 text-gray-800">Temporadas</h1>
    <span class="text-xs font-weight-bold text-primary text-uppercase">Actual: T<?php echo (int) $datos["actual"]; ?></span>
</div>

<div class="card shadow mb-4">
    <div class="card-header py-3">
        <h6 class="m-0 font-weight-bold text-primary">Ciclos de 6 meses</h6>
    </div>
    <div class="card-body">
        <p class="text-muted small">El ranking de una temporada se publica al terminar el ciclo (eso lo hace la web pública). Desde aquí puedes ver qué temporadas hay y cuántos torneos cayeron en cada una.</p>
        <div class="table-responsive">
            <table class="table table-bordered" id="dataTable" width="100%" cellspacing="0">
                <thead>
                    <tr>
                        <th>Temporada</th>
                        <th>Desde</th>
                        <th>Hasta (exclusivo)</th>
                        <th>Torneos</th>
                        <th>Estado</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($datos["lista"] as $t): ?>
                    <tr>
                        <td>T<?php echo (int) $t["numero"]; ?></td>
                        <td><?php echo htmlspecialchars(substr((string) $t["desde"], 0, 10), ENT_QUOTES, "UTF-8"); ?></td>
                        <td><?php echo htmlspecialchars(substr((string) $t["hasta"], 0, 10), ENT_QUOTES, "UTF-8"); ?></td>
                        <td><?php echo (int) $t["torneos"]; ?></td>
                        <td>
                            <?php if (!empty($t["esActual"])): ?>
                                <span class="badge badge-primary">En curso</span>
                            <?php elseif (!empty($t["cerrada"])): ?>
                                <span class="badge badge-secondary">Cerrada</span>
                            <?php else: ?>
                                <span class="badge badge-warning">Pendiente de cierre</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <a class="btn btn-outline-primary mt-3" href="<?php echo htmlspecialchars(AdminRuta::absPublico("rankings"), ENT_QUOTES, "UTF-8"); ?>">Ver rankings públicos</a>
    </div>
</div>
