<?php
/* ============================================================
   GENERAL: uso de personajes, ultimos 10 torneos, mejores wins.
   ============================================================ */
$usoTemp = $perfil['usoTemp'];
$usoTotal = $perfil['usoTotal'];
$formPf = $perfil['form'];
$winsPf = $perfil['victorias'];
?>
<section class="pf-wrap">
    <div class="pf-inner">

        <!-- Uso de personajes: temporada actual vs historico -->
        <article class="pf-card">
            <div class="pf-uso-tabs" role="tablist">
                <button type="button" class="pf-uso-tab" data-pf-uso="temp">Últimos 6 meses</button>
                <button type="button" class="pf-uso-tab is-on" data-pf-uso="total">Todos los tiempos</button>
            </div>

            <div class="pf-uso-panel" data-pf-panel="temp" hidden>
                <?php
                    $usoPintar = $usoTemp;
                    include("perfil-uso-lista.php");
                ?>
            </div>
            <div class="pf-uso-panel" data-pf-panel="total">
                <?php
                    $usoPintar = $usoTotal;
                    include("perfil-uso-lista.php");
                ?>
            </div>
        </article>

        <!-- Ultimos 10 torneos: imagen cuadrada, puesto y barra vs seed -->
        <article class="pf-card">
            <div class="pf-card-head">
                <h2 class="pf-h">Torneos</h2>
                <span class="pf-h-sub">Últimos 10 torneos</span>
            </div>
            <?php
                if (!$formPf)
                {
            ?>
            <p class="pf-empty">Aún no hay torneos disputados.</p>
            <?php
                }
                else
                {
            ?>
            <ol class="pf-form">
                <?php
                    foreach ($formPf as $ev)
                    {
                        $bloques = (int) $ev['bloques'];
                        /* Hueco fijo 52px; la barra crece hacia dentro para no descuadrar. */
                        $alto = min(52, 34 + abs($bloques) * 8);
                        $srcImg = "views/assets/img/blog/".htmlspecialchars($ev['img'])."?v=4";
                        $puestoEv = isset($ev['puesto']) ? (int) $ev['puesto'] : 0;
                        $clasePuesto = $ctrlPf->ctrClasePuesto($puestoEv);
                ?>
                <li class="pf-form-item">
                <!-- Toda la columna (icono + puesto) abre la ficha de ese torneo -->
                <a class="pf-form-go" href="<?php echo Ruta::url('torneo', (int) $ev['id_torneo']); ?>">
                    <!-- Hueco superior: barra verde + flecha si supera el seed -->
                    <span class="pf-form-slot pf-form-slot-up">
                        <?php
                            if ($bloques > 0)
                            {
                        ?>
                        <span class="pf-form-bar pf-form-bar-up" style="height: <?php echo $alto; ?>px">
                            <i class="pf-form-arrow" aria-hidden="true">▲</i>
                            <b><?php echo $bloques; ?></b>
                        </span>
                        <?php
                            }
                        ?>
                    </span>
                    <img class="pf-form-img" src="<?php echo $srcImg; ?>" alt="">
                    <span class="pf-form-place <?php echo $clasePuesto; ?>"><?php echo htmlspecialchars($ev['textoPuesto']); ?></span>
                    <!-- Hueco inferior: barra roja + flecha si baja respecto al seed -->
                    <span class="pf-form-slot pf-form-slot-down">
                        <?php
                            if ($bloques < 0)
                            {
                        ?>
                        <span class="pf-form-bar pf-form-bar-down" style="height: <?php echo $alto; ?>px">
                            <b><?php echo -$bloques; ?></b>
                            <i class="pf-form-arrow" aria-hidden="true">▼</i>
                        </span>
                        <?php
                            }
                        ?>
                    </span>
                </a>
                </li>
                <?php
                    }
                ?>
            </ol>
            <?php
                }
            ?>
        </article>

        <!-- Mejores victorias: hasta 10, rankeados primero y luego por puntos -->
        <article class="pf-card">
            <div class="pf-card-head">
                <h2 class="pf-h">Mejores victorias</h2>
                <span class="pf-h-sub">Todos los tiempos</span>
            </div>
            <?php
                if (!$winsPf)
                {
            ?>
            <p class="pf-empty">Aún no hay victorias destacadas.</p>
            <?php
                }
                else
                {
            ?>
            <ul class="pf-wins">
                <?php
                    foreach ($winsPf as $win)
                    {
                ?>
                <li class="pf-win">
                    <!-- Toda la carta lleva al perfil del rival -->
                    <a class="pf-win-link" href="<?php echo Ruta::url('perfil', (int) $win['id']); ?>">
                    <!-- Columna izquierda: nick (con ...) y veces; si no cabe, xN baja entre nick y # -->
                    <div class="pf-win-info">
                        <div class="pf-win-head">
                            <strong class="pf-win-nick"><?php echo htmlspecialchars($win['usuario']); ?></strong>
                            <span class="pf-win-x">x<?php echo (int) $win['veces']; ?></span>
                        </div>
                        <?php
                            if ((int) $win['rank'] > 0)
                            {
                        ?>
                        <span class="pf-win-rank">#<?php echo (int) $win['rank']; ?></span>
                        <?php
                            }
                            else
                            {
                        ?>
                        <span class="pf-win-rank pf-win-rank-empty" aria-hidden="true">#00</span>
                        <?php
                            }
                        ?>
                    </div>
                    <!-- Columna derecha: main de todos los tiempos, a altura completa del banner -->
                    <span class="pf-win-char" title="<?php echo htmlspecialchars($win['charNombre']); ?>"><?php echo !empty($win['charEmoji']) ? $win['charEmoji'] : ""; ?></span>
                    </a>
                </li>
                <?php
                    }
                ?>
            </ul>
            <?php
                }
            ?>
        </article>

    </div>
</section>
