<?php
/* ============================================================
   DASHBOARD (index.html de SB Admin 2)
   Tarjetas con datos reales: jugadores, torneos, partidas, temporada.
   ============================================================ */
$adminCtrl = new AdminController();
$dash = $adminCtrl->ctrDatosDashboard();

$labelsRegion = array();
$datosRegion = array();
foreach ($dash["porRegion"] as $fila)
{
    $labelsRegion[] = (string) $fila["localidad"];
    $datosRegion[] = (int) $fila["total"];
}
?>
<div class="d-sm-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0 text-gray-800">Dashboard</h1>
    <span class="text-xs font-weight-bold text-primary text-uppercase">Temporada T<?php echo (int) $dash["temporada"]; ?></span>
</div>

<!-- Fila de tarjetas -->
<div class="row">
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card border-left-primary shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Jugadores</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo (int) $dash["jugadores"]; ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-users fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card border-left-success shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-success text-uppercase mb-1">Torneos</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo (int) $dash["torneos"]; ?></div>
                        <div class="text-xs text-gray-500"><?php echo (int) $dash["abiertos"]; ?> abiertos</div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-trophy fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card border-left-info shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-info text-uppercase mb-1">Partidas</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo (int) $dash["partidas"]; ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-gamepad fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card border-left-warning shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">Regiones</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo (int) $dash["regiones"]; ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-map fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Grafico jugadores por region -->
    <div class="col-xl-4 col-lg-5">
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Jugadores por región</h6>
            </div>
            <div class="card-body">
                <div class="chart-pie pt-4 pb-2">
                    <canvas id="chartRegiones"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Top ranking actual -->
    <div class="col-xl-8 col-lg-7">
        <div class="card shadow mb-4">
            <div class="card-header py-3 d-flex justify-content-between align-items-center">
                <h6 class="m-0 font-weight-bold text-primary">Top jugadores (puntos actuales)</h6>
                <a href="jugadores" class="btn btn-sm btn-primary">Ver todos</a>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Usuario</th>
                                <th>Región</th>
                                <th>Puntos</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($dash["topJugadores"] as $i => $j): ?>
                            <tr>
                                <td><?php echo $i + 1; ?></td>
                                <td><?php echo htmlspecialchars((string) $j["usuario"], ENT_QUOTES, "UTF-8"); ?></td>
                                <td><?php echo htmlspecialchars((string) $j["localidad"], ENT_QUOTES, "UTF-8"); ?></td>
                                <td><?php echo (int) $j["puntuacion"]; ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Ultimos torneos -->
<div class="card shadow mb-4">
    <div class="card-header py-3 d-flex justify-content-between align-items-center">
        <h6 class="m-0 font-weight-bold text-primary">Últimos torneos</h6>
        <a href="torneos" class="btn btn-sm btn-primary">Gestionar</a>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered" width="100%" cellspacing="0">
                <thead>
                    <tr>
                        <th>Nombre</th>
                        <th>Región</th>
                        <th>Inicio</th>
                        <th>Cuadro</th>
                        <th>Estado</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($dash["ultimosTorneos"] as $t): ?>
                    <tr>
                        <td><?php echo htmlspecialchars((string) $t["nombre"], ENT_QUOTES, "UTF-8"); ?></td>
                        <td><?php echo htmlspecialchars((string) $t["localidad"], ENT_QUOTES, "UTF-8"); ?></td>
                        <td><?php echo htmlspecialchars(substr((string) $t["fecha_inicio"], 0, 16), ENT_QUOTES, "UTF-8"); ?></td>
                        <td><?php echo (int) $t["max_entrant"]; ?></td>
                        <td>
                            <?php if (!empty($t["estado"])): ?>
                                <span class="badge badge-secondary">Cerrado</span>
                            <?php else: ?>
                                <span class="badge badge-success">Abierto</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Datos del grafico: se pintan en pie.php cuando Chart.js ya esta cargado -->
<script type="application/json" id="chart-regiones-data"><?php echo json_encode(array("labels" => $labelsRegion, "data" => $datosRegion)); ?></script>
