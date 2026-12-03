<?php
/* ============================================================
   BLOQUE DE STANDING
   Posicionamiento: puesto + jugador + seed + W-L + % + pierde con.
   Participantes ($tpListaSimple): solo jugador y seed original.
   Buscador y 8 por pagina en los dos.
   ============================================================ */
if (!function_exists("tpFotoJugador")) 
{
    /* Foto del jugador.jugador.img: misma carpeta que el listado Jugadores.
       Si subieron foto al panel, tambien miro faces. Si no hay archivo, default. */
    function tpFotoJugador($img)
    {
        $nombre = $img ? basename((string) $img) : "default.png";
        if ($nombre == "")
        {
            $nombre = "default.png";
        }

        $blog = "views/assets/img/blog/".$nombre;
        /* ?v=4: mismas fotos de internet que en cabecera. */
        if (is_file($blog))
        {
            return $blog."?v=4";
        }

        $faces = "admin/views/images/faces/".$nombre;
        if (is_file($faces))
        {
            return $faces;
        }

        return "views/assets/img/blog/default.png";
    }
}

$tpListaSimple = !empty($tpListaSimple);
$tpMostrarOrg = !empty($tpMostrarOrg);
$tpMostrarBorrarAsi = isset($tpMostrarBorrarAsi) ? !empty($tpMostrarBorrarAsi) : $tpMostrarOrg;
$tpMostrarDesapuntar = !empty($tpMostrarDesapuntar);
$tpYoId = isset($tpYoId) ? (int) $tpYoId : 0;
$tpOrgIds = (isset($tpOrgIds) && is_array($tpOrgIds)) ? $tpOrgIds : array();
/* id_usuario del torneo: ya reporta, no puede ser organizador de si mismo. */
$tpIdCreador = isset($tpIdCreador) ? (int) $tpIdCreador : 0;
$tpHayAcciones = ($tpMostrarOrg || $tpMostrarDesapuntar);
$tpClaseCard = $tpListaSimple ? "tp-card tp-card-lista" : "tp-card";
if ($tpHayAcciones)
{
    $tpClaseCard .= " tp-card-org";
}
?>
<!-- zona-gris: el aviso JS entra aqui, mismo ancho que la tabla. -->
<section class="zona-gris bg-[#f4f6f8] px-4 py-10 font-sans md:py-14">
    <div class="zona-gris-ancho mx-auto max-w-[1100px]">
        <article class="<?= $tpClaseCard ?>">
            <?php
                /* Asistentes del blog: ocupadas / cupo. Si esta lleno, ambos numeros coinciden. */
                if (!empty($tpMostrarCupo))
                {
                    $ocupadasCupo = isset($tpCupoOcupadas) ? (int) $tpCupoOcupadas : 0;
                    $maximoCupo = isset($tpCupoMax) ? (int) $tpCupoMax : 0;
            ?>
            <p class="tp-cupo">Plazas: <?php echo $ocupadasCupo; ?> / <?php echo $maximoCupo; ?></p>
            <?php
                }
            ?>
            <div class="tp-search-wrap">
                <span class="tp-search-ico" aria-hidden="true">⌕</span>
                <input class="tp-search" id="tp-buscar" type="search" placeholder="Buscar jugadores..." autocomplete="off">
            </div>
            <div class="tp-stand-head">
                <?php
                    if (!$tpListaSimple) 
                    {
                ?>
                <span></span>
                <!-- Hueco de la flecha vs seed (sin titulo, igual que el ranking) -->
                <span></span>
                <?php
                    }
                ?>
                <span class="tp-col-player">jugador</span>
                <span class="tp-col-seed">seed</span>
                <?php
                    /* Columna extra: creador/admin o el inscrito que puede desapuntarse. */
                    if ($tpHayAcciones)
                    {
                ?>
                <span class="tp-col-acc">acciones</span>
                <?php
                    }
                ?>
                <?php
                    if (!$tpListaSimple) 
                    {
                ?>
                <span class="tp-col-num">victorias</span>
                <span class="tp-col-num">derrotas</span>
                <span class="tp-col-pct">% victorias</span>
                <span class="tp-col-lost">pierde con</span>
                <?php
                    }
                ?>
            </div>
            <ol class="tp-stand-list" id="tp-stand-list">
                <?php
                    foreach ($standing as $fila) 
                    {
                        $nick = htmlspecialchars((string) $fila['usuario'], ENT_QUOTES, 'UTF-8');
                        $foto = tpFotoJugador($fila['img']);
                        $jugados = $fila['wins'] + $fila['losses'];
                        $pct = ($jugados > 0) ? number_format(($fila['wins'] / $jugados) * 100, 2, '.', '') : "0.00";
                        $lostNicks = is_array($fila['lostTo']) ? $fila['lostTo'] : array();
                        /* Puesto de doble eliminacion (1,2,3,4,5,5,7...) y bloques vs seed */
                        $puesto = isset($fila['puesto']) ? (int) $fila['puesto'] : 0;
                        $deltaSeed = isset($fila['bloques']) ? (int) $fila['bloques'] : 0;
                ?>
                <li class="tp-stand-row" data-nick="<?= strtolower($nick) ?>">
                    <?php
                        if (!$tpListaSimple) 
                        {
                    ?>
                    <span class="tp-rank"><?= $puesto ?></span>
                    <span class="tp-col-mov">
                        <?php
                            if ($deltaSeed > 0)
                            {
                        ?>
                        <span class="rk-tri rk-tri-up" title="Supera el seed por <?= $deltaSeed ?>"></span>
                        <span class="rk-delta rk-delta-up"><?= $deltaSeed ?></span>
                        <?php
                            }
                            elseif ($deltaSeed < 0)
                            {
                                $bajaSeed = -$deltaSeed;
                        ?>
                        <span class="rk-tri rk-tri-down" title="Baja respecto al seed <?= $bajaSeed ?>"></span>
                        <span class="rk-delta rk-delta-down"><?= $bajaSeed ?></span>
                        <?php
                            }
                            /* Si puesto == seed no pinto el guion del ranking */
                        ?>
                    </span>
                    <?php
                        }
                    ?>
                    <span class="tp-player">
                        <img class="tp-avatar" src="<?= htmlspecialchars($foto, ENT_QUOTES, 'UTF-8') ?>" alt="">
                        <strong><?= $nick ?></strong>
                    </span>
                    <span class="tp-col-seed">#<?= (int) $fila['seed'] ?></span>
                    <?php
                        /* Acciones: organizador (no el creador), borrar (admin/creador)
                           o desapuntarse (solo la fila del logueado). */
                        if ($tpHayAcciones)
                        {
                            $idFilaOrg = isset($fila["id"]) ? (int) $fila["id"] : 0;
                            $esNpcFila = (strpos((string) $fila["usuario"], "NPC") === 0);
                            $yaOrgFila = isset($tpOrgIds[$idFilaOrg]);
                            /* El creador y el admin ya gestionan el cuadro: no hay rol extra. */
                            $esCreadorFila = ($tpIdCreador > 0 && $idFilaOrg === $tpIdCreador);
                            $esAdminFila = ((string) $fila["usuario"] === "admin");
                            $esMiFila = ($tpYoId > 0 && $idFilaOrg === $tpYoId);
                    ?>
                    <span class="tp-col-acc">
                        <?php
                            if ($tpMostrarOrg && !$esNpcFila && $idFilaOrg > 0)
                            {
                                if (!$esCreadorFila && !$esAdminFila)
                                {
                                    if ($yaOrgFila)
                                    {
                        ?>
                        <form method="post" class="tp-org-form">
                            <input type="hidden" name="org_jugador" value="<?= $idFilaOrg ?>">
                            <input type="hidden" name="org_accion" value="quitar">
                            <button type="submit" class="tp-org-btn tp-org-btn-off">Quitar organizador</button>
                        </form>
                        <?php
                                    }
                                    else
                                    {
                        ?>
                        <form method="post" class="tp-org-form">
                            <input type="hidden" name="org_jugador" value="<?= $idFilaOrg ?>">
                            <input type="hidden" name="org_accion" value="hacer">
                            <button type="submit" class="tp-org-btn">Organizador</button>
                        </form>
                        <?php
                                    }
                                }
                                /* En tu propia fila no sale Borrar: se usa Desapuntarme. */
                                if (!empty($tpMostrarBorrarAsi) && !$esMiFila)
                                {
                        ?>
                        <form method="post" class="tp-org-form" onsubmit="return confirm('¿Borrar a este jugador del torneo?');">
                            <input type="hidden" name="asi_borrar_jugador" value="<?= $idFilaOrg ?>">
                            <button type="submit" class="tp-org-btn tp-org-btn-del">Borrar jugador</button>
                        </form>
                        <?php
                                }
                            }
                            if ($tpMostrarDesapuntar && $esMiFila && !$esNpcFila)
                            {
                        ?>
                        <form method="post" class="tp-org-form" onsubmit="return confirm('¿Quieres desapuntarte de este torneo?');">
                            <input type="hidden" name="asi_desapuntarme" value="1">
                            <button type="submit" class="tp-org-btn tp-org-btn-del">Desapuntarme</button>
                        </form>
                        <?php
                            }
                        ?>
                    </span>
                    <?php
                        }
                        if (!$tpListaSimple) 
                        {
                    ?>
                    <span class="tp-col-num"><?= (int) $fila['wins'] ?></span>
                    <span class="tp-col-num"><?= (int) $fila['losses'] ?></span>
                    <span class="tp-col-pct"><?= $pct ?>%</span>
                    <span class="tp-col-lost">
                        <?php
                            foreach ($lostNicks as $iLost => $nickLost) 
                            {
                                if ($iLost > 0) 
                                {
                                    echo " - ";
                                }
                                echo htmlspecialchars((string) $nickLost, ENT_QUOTES, 'UTF-8');
                            }
                        ?>
                    </span>
                    <?php
                        }
                    ?>
                </li>
                <?php
                    }
                ?>
            </ol>
            <nav class="tp-pager" id="tp-pager-stand" aria-label="Paginación del standing"></nav>
        </article>
    </div>
</section>
