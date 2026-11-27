<?php
/* ============================================================
   FORMULARIO COMPARTIDO ALTA / EDICION DE TORNEO
   datetime-local pide YYYY-MM-DDTHH:MM
   ============================================================ */
$titulo = $esNuevo ? "Nuevo torneo" : "Editar torneo";
$action = $esNuevo ? "torneo-nuevo" : ("torneo-editar/".(int) $torneo["id_torneo"]);

if (!function_exists("adminFechaLocal"))
{
    function adminFechaLocal($sql)
    {
        $marca = strtotime($sql);
        if ($marca === false)
        {
            return "";
        }
        return date("Y-m-d\\TH:i", $marca);
    }
}
?>
<div class="d-sm-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0 text-gray-800"><?php echo htmlspecialchars($titulo, ENT_QUOTES, "UTF-8"); ?></h1>
    <a href="torneos" class="btn btn-secondary btn-sm">Volver al listado</a>
</div>

<?php if ($errorForm !== ""): ?>
<div class="alert alert-danger"><?php echo htmlspecialchars($errorForm, ENT_QUOTES, "UTF-8"); ?></div>
<?php endif; ?>

<div class="card shadow mb-4">
    <div class="card-body">
        <form method="post" action="<?php echo htmlspecialchars($action, ENT_QUOTES, "UTF-8"); ?>" enctype="multipart/form-data">
            <input type="hidden" name="guardar_torneo" value="1">
            <input type="hidden" name="id" value="<?php echo (int) $torneo["id_torneo"]; ?>">

            <div class="form-row">
                <div class="form-group col-md-6">
                    <label for="nombre">Nombre</label>
                    <input type="text" class="form-control" id="nombre" name="nombre" required maxlength="150"
                        value="<?php echo htmlspecialchars((string) $torneo["nombre"], ENT_QUOTES, "UTF-8"); ?>">
                </div>
                <div class="form-group col-md-6">
                    <label for="img">Imagen del torneo</label>
                    <input type="file" class="form-control-file" id="img" name="img" accept="image/jpeg,image/png,image/gif,image/webp">
                    <?php
                        /* Alta: sin archivo se usa torneo_default.png. Edicion: se conserva la actual. */
                        if ($esNuevo)
                        {
                    ?>
                    <small class="form-text text-muted">Opcional. Si no eliges imagen, se usará la de por defecto.</small>
                    <?php
                        }
                        else
                        {
                            $imgActual = isset($torneo["img"]) ? basename((string) $torneo["img"]) : "";
                            if ($imgActual === "")
                            {
                                $imgActual = "torneo_default.png";
                            }
                    ?>
                    <small class="form-text text-muted">Actual: <?php echo htmlspecialchars($imgActual, ENT_QUOTES, "UTF-8"); ?>. Si no eliges otra, se mantiene.</small>
                    <?php
                        }
                    ?>
                </div>
            </div>

            <div class="form-group">
                <label for="descripcion">Descripción</label>
                <textarea class="form-control" id="descripcion" name="descripcion" rows="3" required maxlength="4000"><?php echo htmlspecialchars((string) $torneo["descripcion"], ENT_QUOTES, "UTF-8"); ?></textarea>
            </div>

            <?php
                /* Admin: el inicio no tiene min ni max (cualquier fecha). */
            ?>
            <div class="form-row">
                <div class="form-group col-md-4">
                    <label for="fecha_inicio">Inicio</label>
                    <input type="datetime-local" class="form-control" id="fecha_inicio" name="fecha_inicio" required
                        value="<?php echo htmlspecialchars(adminFechaLocal($torneo["fecha_inicio"]), ENT_QUOTES, "UTF-8"); ?>">
                </div>
                <div class="form-group col-md-4">
                    <label for="fecha_fin">Fin</label>
                    <?php
                        /* El fin tiene que ser posterior al inicio. */
                        $minFinAdmin = adminFechaLocal($torneo["fecha_inicio"]);
                    ?>
                    <input type="datetime-local" class="form-control" id="fecha_fin" name="fecha_fin" required
                        <?php if ($minFinAdmin !== ""): ?>min="<?php echo htmlspecialchars($minFinAdmin, ENT_QUOTES, "UTF-8"); ?>"<?php endif; ?>
                        value="<?php echo htmlspecialchars(adminFechaLocal($torneo["fecha_fin"]), ENT_QUOTES, "UTF-8"); ?>">
                </div>
                <div class="form-group col-md-4">
                    <label for="max_entrant">Cuadro</label>
                    <select class="form-control" id="max_entrant" name="max_entrant">
                        <option value="32"<?php echo ((int) $torneo["max_entrant"] === 32) ? " selected" : ""; ?>>32</option>
                        <option value="64"<?php echo ((int) $torneo["max_entrant"] === 64) ? " selected" : ""; ?>>64</option>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group col-md-4">
                    <?php
                        /* Cuota que cobra la inscripcion (Stripe / PayPal). */
                        $precioForm = (isset($torneo["precio"]) && is_numeric($torneo["precio"])) ? (float) $torneo["precio"] : 5.00;
                    ?>
                    <label for="precio">Precio (€)</label>
                    <input type="number" class="form-control" id="precio" name="precio" required
                        min="5" max="20" step="0.01"
                        value="<?php echo htmlspecialchars(number_format($precioForm, 2, ".", ""), ENT_QUOTES, "UTF-8"); ?>">
                    <small class="form-text text-muted">Cuota de inscripción. Entre 5,00 € y 20,00 €.</small>
                </div>
                <div class="form-group col-md-4">
                    <label for="id_region">Región</label>
                    <select class="form-control" id="id_region" name="id_region" required>
                        <?php foreach ($regiones as $reg): ?>
                        <option value="<?php echo (int) $reg["id"]; ?>"<?php echo ((int) $reg["id"] === (int) $torneo["id_region"]) ? " selected" : ""; ?>>
                            <?php echo htmlspecialchars((string) $reg["localidad"], ENT_QUOTES, "UTF-8"); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php if (!$esNuevo): ?>
                <div class="form-group col-md-4 d-flex align-items-end">
                    <div class="custom-control custom-checkbox">
                        <input type="checkbox" class="custom-control-input" id="estado" name="estado" value="1"<?php echo !empty($torneo["estado"]) ? " checked" : ""; ?>>
                        <label class="custom-control-label" for="estado">Torneo cerrado (ya hay campeón)</label>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <button type="submit" class="btn btn-primary">Guardar</button>
        </form>
        <script>
        /* Admin: inicio libre. El fin tiene que ser posterior al inicio. */
        (function () {
            var ini = document.getElementById("fecha_inicio");
            var fin = document.getElementById("fecha_fin");
            if (!ini || !fin)
            {
                return;
            }
            function unMinutoDespues(valor)
            {
                var marca = Date.parse(valor);
                if (isNaN(marca))
                {
                    return valor;
                }
                var d = new Date(marca + 60000);
                var pad = function (n) { return (n < 10 ? "0" : "") + n; };
                return d.getFullYear() + "-" + pad(d.getMonth() + 1) + "-" + pad(d.getDate())
                    + "T" + pad(d.getHours()) + ":" + pad(d.getMinutes());
            }
            function syncFin()
            {
                ini.removeAttribute("min");
                ini.removeAttribute("max");
                if (!ini.value)
                {
                    return;
                }
                var minFin = unMinutoDespues(ini.value);
                fin.min = minFin;
                if (fin.value && fin.value <= ini.value)
                {
                    fin.value = minFin;
                }
            }
            ini.addEventListener("change", syncFin);
            ini.addEventListener("input", syncFin);
            syncFin();
        })();
        </script>
    </div>
</div>
