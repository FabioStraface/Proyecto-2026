<?php
/* ============================================================
   VERSUS: set count contra cada rival humano
   Anillo, partidas, sets, ultimos 5, racha y variantes.
   ============================================================ */
$versusPf = $perfil['versus'];
?>
<section class="pf-wrap">
    <div class="pf-inner">
        <p class="pf-count"><?php echo count($versusPf); ?> rivales</p>
        <?php
            if (!$versusPf)
            {
        ?>
        <p class="pf-empty">Aún no hay sets contra otros jugadores.</p>
        <?php
            }
            else
            {
                foreach ($versusPf as $vs)
                {
                    $claseDot = $vs['empate'] ? "is-tie" : ($vs['vaGanando'] ? "is-win" : "is-loss");
                    $pctRing = (int) $vs['pctSets'];
                    $claseRing = ($pctRing >= 100) ? " is-full" : "";
                    $mus = $vs['matchups'];
                    $nMu = count($mus);
                    $txtRacha = !empty($vs['racha']['win']) ? "Racha de victorias" : "Racha de derrotas";
        ?>
        <article class="pf-vs">
            <header class="pf-vs-head">
                <span class="pf-vs-dot <?php echo $claseDot; ?>"></span>
                <h3 class="pf-vs-score"><?php echo (int) $vs['setsW']; ?>–<?php echo (int) $vs['setsL']; ?> vs</h3>
                <!-- Nick del rival: abre su perfil -->
                <a class="pf-vs-nick" href="<?php echo Ruta::url('perfil', (int) $vs['id']); ?>"><?php echo htmlspecialchars($vs['usuario']); ?></a>
            </header>
            <div class="pf-vs-body">
                <!-- Anillo: is-full pinta azul cerrado, sin el hueco del 100% -->
                <div class="pf-vs-ring<?php echo $claseRing; ?>" style="--pf-pct: <?php echo $pctRing; ?>">
                    <span><?php echo $pctRing; ?>%</span>
                    <small><?php echo (int) $vs['setsW']; ?>–<?php echo (int) $vs['setsL']; ?></small>
                </div>
                <ul class="pf-vs-stats">
                    <li><span>Partidas</span> <strong><?php echo (int) $vs['gamesW']; ?>–<?php echo (int) $vs['gamesL']; ?></strong> <em><?php echo (int) $vs['pctGames']; ?>%</em></li>
                    <li><span>Sets jugados</span> <strong><?php echo (int) $vs['setsW']; ?>–<?php echo (int) $vs['setsL']; ?></strong></li>
                    <li><span>Últimos 5 enfrentamientos</span>
                        <span class="pf-vs-last">
                            <?php
                                $last5 = array_reverse($vs['last5']);
                                foreach ($last5 as $u)
                                {
                                    echo !empty($u['win']) ? "<i class=\"is-w\"></i>" : "<i class=\"is-l\"></i>";
                                }
                            ?>
                        </span>
                    </li>
                    <li><span><?php echo $txtRacha; ?></span> <strong><?php echo (int) $vs['racha']['n']; ?></strong></li>
                </ul>
            </div>
            <?php
                if ($nMu > 0)
                {
                    $claseMu = "is-".$nMu;
            ?>
            <!-- 1 variante centrada; 2 al 50%; 3 las mas jugadas -->
            <div class="pf-vs-mu <?php echo $claseMu; ?>">
                <?php
                    foreach ($mus as $mu)
                    {
                ?>
                <div class="pf-vs-mu-item">
                    <span class="pf-vs-mu-char" title="<?php echo htmlspecialchars($mu['nombreYo']); ?>"><?php echo $mu['emojiYo']; ?></span>
                    <span class="pf-vs-mu-sc"><?php echo (int) $mu['w']; ?> – <?php echo (int) $mu['l']; ?></span>
                    <span class="pf-vs-mu-char" title="<?php echo htmlspecialchars($mu['nombreRival']); ?>"><?php echo $mu['emojiRival']; ?></span>
                </div>
                <?php
                    }
                ?>
            </div>
            <?php
                }
            ?>
        </article>
        <?php
                }
            }
        ?>
    </div>
</section>
