<?php
/* ============================================================
   CUERPO DEL RESUMEN DE POOLS
   Lo pinta torneo-resumen (y el mismo include si se reutiliza).
   Variables: $torneo, $usuario, $valor, $Asistentes, $seeds,
   $marcaActual, $marcaInicio, $marcaFin, $hayTop16Completo, $jugadoresTop16.
   ============================================================ */
?>
<section class="zona-gris bg-[#f4f6f8] px-4 py-10 font-sans md:py-14">
    <div class="zona-gris-ancho mx-auto max-w-[1100px] space-y-6">
        <!-- POOLS -->
        <article class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
            <div class="flex flex-col gap-3 px-5 py-5 sm:flex-row sm:items-start sm:justify-between sm:px-6">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="m-0 font-sans text-[22px] leading-tight font-bold text-gray-900">Bracket Pools</h2>
                        <?php
                            if ($marcaInicio > $marcaActual) 
                            {
                        ?>
                        <span class="rounded bg-gray-500 px-2 py-0.5 text-[10px] font-bold tracking-wide text-white uppercase">Sin iniciar</span>
                        <?php
                            }
                            elseif ($marcaFin < $marcaActual) 
                            {
                        ?>
                        <span class="rounded bg-gray-500 px-2 py-0.5 text-[10px] font-bold tracking-wide text-white uppercase">Completado</span>
                        <?php
                            }
                            else 
                            {
                        ?>
                        <span class="rounded bg-gray-500 px-2 py-0.5 text-[10px] font-bold tracking-wide text-white uppercase">En curso</span>
                        <?php
                            }
                        ?>
                    </div>
                    <?php
                        if ($valor['max_entrant'] == 32) 
                        {
                    ?>
                    <p class="mt-1.5 text-sm font-normal text-gray-500"><?= $Asistentes ?> Asistentes · 4 pools · Doble Eliminación · 4/Pool de Top 8</p>                    
                    <?php
                        }
                        elseif ($valor['max_entrant'] == 64) 
                        {
                    ?>
                    <p class="mt-1.5 text-sm font-normal text-gray-500"><?= $Asistentes ?> Asistentes · 4 pools · Doble Eliminación · 4/Pool de Top 16</p>                    
                    <?php
                        }
                        else 
                        {
                    ?>
                    <p class="mt-1.5 text-sm font-normal text-gray-500"><?= $Asistentes ?> Asistentes · 8 pools · Doble Eliminación · 8/Pool de Top 16</p>                                        
                    <?php
                        }
                    ?>
                </div>
                <a href="<?= Ruta::url('bracket-pools', $_GET['id'], array('pool' => 1)) ?>" class="shrink-0 text-sm font-medium whitespace-nowrap !text-[#3b82f6] no-underline hover:!text-[#2563eb] hover:underline">Ver las 4 pools</a>
            </div>
            
            <ul class="m-0 list-none divide-y divide-gray-200 border-t border-gray-200 p-0">
                <?php
                    if ($valor['max_entrant'] == 32 || $valor['max_entrant'] == 64) 
                    {
                        for ($i=1; $i < 5; $i++) 
                        {         
                ?>
                <li class="m-0">
                    <a href="<?= Ruta::url('bracket-pools', $_GET['id'], array('pool' => $i)) ?>" class="pool-card-link flex flex-col gap-3 px-5 py-4 font-sans no-underline hover:bg-gray-50 md:flex-row md:items-center md:justify-between md:gap-6 md:px-6">
                        <div class="min-w-[120px]">
                            <strong class="block text-base font-semibold">Pool A<?= $i ?></strong>
                        </div>
                        <div class="pool-player-list">
                            <?php
                                $u = 0;
                                $NumeroSeed = $i;
                                foreach ($seeds as $key => $pool) 
                                {   
                                    if ($u == 4) 
                                    {
                                        break;
                                    }
                                    // Aqui busco mediante el numero de seed y el id del torneo el jugador especifico
                                    $seed = $torneo->ctrSacarSeedDelTorneo($NumeroSeed,$_GET['id']);
                                    // Y luego aqui saco los datos del jugador
                                    $jugador = $usuario->ctrSacarUsuario($seed['id_jugador']);
                                    $NumeroSeed = $NumeroSeed + 4;
                            ?>
                            <span class="pool-player">
                                <span><?= $jugador['usuario'] ?></span>
                            </span>
                            <?php
                                    $u++;
                                }
                            ?>
                            <span class="pool-muted shrink-0 text-sm font-normal">+4 más</span>
                        </div>
                    </a>
                </li>
                <?php
                        }
                    }
                    else 
                    {
                ?>
                <!--<li class="m-0">
                    <a href="bracket-pools&id=<?php //$_GET['id'] ?>" class="pool-card-link flex flex-col gap-3 px-5 py-4 font-sans no-underline hover:bg-gray-50 md:flex-row md:items-center md:justify-between md:gap-6 md:px-6">
                        <div class="min-w-[120px]">
                            <strong class="block text-base font-semibold">Pool A1</strong>
                            <span class="pool-muted mt-0.5 block text-sm font-normal">Complete</span>
                        </div>
                        <div class="pool-player-list">
                            <span class="pool-player">
                                <span>GameOverGlitch</span>
                                <span class="pool-check inline-flex h-4 w-4 shrink-0 items-center justify-center rounded-full bg-[#16a34a]"><svg class="block h-2.5 w-2.5" viewBox="0 0 12 12" fill="none"><path d="M2.5 6.2L4.8 8.5L9.5 3.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
                            </span>
                            <span class="pool-player">
                                <span>Aleloco8</span>
                                <span class="pool-check inline-flex h-4 w-4 shrink-0 items-center justify-center rounded-full bg-[#16a34a]"><svg class="block h-2.5 w-2.5" viewBox="0 0 12 12" fill="none"><path d="M2.5 6.2L4.8 8.5L9.5 3.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
                            </span>
                            <span class="pool-player">
                                <span>PlatiniumK</span>
                                <span class="pool-check inline-flex h-4 w-4 shrink-0 items-center justify-center rounded-full bg-[#16a34a]"><svg class="block h-2.5 w-2.5" viewBox="0 0 12 12" fill="none"><path d="M2.5 6.2L4.8 8.5L9.5 3.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
                            </span>
                            <span class="pool-player">
                                <span>LREX D-Stunk</span>
                                <span class="pool-check inline-flex h-4 w-4 shrink-0 items-center justify-center rounded-full bg-[#16a34a]"><svg class="block h-2.5 w-2.5" viewBox="0 0 12 12" fill="none"><path d="M2.5 6.2L4.8 8.5L9.5 3.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
                            </span>
                            <span class="pool-muted shrink-0 text-sm font-normal">+4 más</span>
                        </div>
                    </a>
                </li>-->
                <?php
                    }
                ?>
            </ul>
        </article>
        <?php
            /* El bloque Top 16 no sale hasta que las 4 pools hayan mandado a sus 4 clasificados */
            if ($hayTop16Completo) 
            {
        ?>
        <article class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
            <div class="flex flex-col gap-3 px-5 py-5 sm:flex-row sm:items-start sm:justify-between sm:px-6">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="m-0 font-sans text-[22px] leading-tight font-bold text-gray-900">Top 16</h2>
                        <?php
                            if (!empty($valor['estado'])) 
                            {
                        ?>
                        <span class="rounded bg-gray-500 px-2 py-0.5 text-[10px] font-bold tracking-wide text-white uppercase">Completado</span>
                        <?php
                            }
                            else 
                            {
                        ?>
                        <span class="rounded bg-gray-500 px-2 py-0.5 text-[10px] font-bold tracking-wide text-white uppercase">En curso</span>
                        <?php
                            }
                        ?>
                    </div>
                    <p class="mt-1.5 text-sm font-normal text-gray-500">16 entrants · 1 pools · Double Elimination</p>
                </div>
                <a href="<?= Ruta::url('bracket-final', $_GET['id']) ?>" class="shrink-0 text-sm font-medium whitespace-nowrap !text-[#3b82f6] no-underline hover:!text-[#2563eb] hover:underline">Ver pool final</a>
            </div>

            <ul class="m-0 list-none divide-y divide-gray-200 border-t border-gray-200 p-0">
                <li class="m-0">
                    <a href="<?= Ruta::url('bracket-final', $_GET['id']) ?>" class="pool-card-link flex flex-col gap-3 px-5 py-4 font-sans no-underline hover:bg-gray-50 md:flex-row md:items-center md:justify-between md:gap-6 md:px-6">
                    <div class="min-w-[120px]">
                        <strong class="block text-base font-semibold">Pool 1</strong>
                    </div>
                    <div class="pool-player-list">
                        <?php
                            /* Solo los 4 mejores (seed mas baja) de los 16 clasificados */
                            for ($u = 0; $u < 4; $u++) 
                            {
                                $jugadorTop = $usuario->ctrSacarUsuario($jugadoresTop16[$u]['id']);
                        ?>
                        <span class="pool-player">
                            <span><?= htmlspecialchars($jugadorTop['usuario'], ENT_QUOTES, 'UTF-8') ?></span>
                        </span>
                        <?php
                            }
                        ?>
                        <span class="pool-muted shrink-0 text-sm font-normal">+12 más</span>
                    </div>
                    </a>
                </li>
            </ul>
        </article>
        <?php
            }
        ?>

    </div>
</section>
