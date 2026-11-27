<div id="match-report-modal" class="mm-overlay" hidden>
    <div class="mm-card" role="dialog" aria-modal="true" aria-labelledby="mr-round">
        <div class="mm-head">
            <button type="button" class="mm-close js-mm-close">&times; Cerrar</button>
            <p id="mr-round" class="mm-round">Winners Semi-Final</p>
        </div>
        <p class="mm-sub">Ultimate Singles - Bracket - Pool A1</p>
        <div class="mm-score">
            <div class="mm-player mm-player-l">
                <span class="js-mr-seed1 mm-seed-tag"></span>
                <span class="js-mr-p1 mm-name">Player 1</span>
                <span class="mm-face" data-head="p1">❔</span>
            </div>
            <span class="mm-final">vs</span>
            <div class="mm-player mm-player-r">
                <span class="mm-face" data-head="p2">❔</span>
                <span class="js-mr-p2 mm-name">Player 2</span>
                <span class="js-mr-seed2 mm-seed-tag"></span>
            </div>
        </div>
        <form id="match-report-form" class="mm-form" action="" method="post">
            <!-- Datos del combate que el JS rellena al abrir el modal -->
            <input type="hidden" name="ronda_letra" id="mr-ronda-letra" value="">
            <input type="hidden" name="pools" id="mr-pools" value="">
            <input type="hidden" name="jugador1" id="mr-jugador1" value="">
            <input type="hidden" name="jugador2" id="mr-jugador2" value="">
            <input type="hidden" name="seed1" id="mr-seed1" value="">
            <input type="hidden" name="seed2" id="mr-seed2" value="">
            <input type="hidden" name="editar_set" id="mr-editar-set" value="">
            <p class="mm-form-help">Elige el personaje de cada jugador (abre el roster) y quién ha ganado cada game.</p>
            <div id="mm-report-games" class="mm-games"></div>
            <div class="mm-form-actions">
                <button type="submit" class="mm-submit">Guardar resultado</button>
            </div>
        </form>
    </div>
</div>

<!-- ============================================================
     PICKER DE PERSONAJE (encima del reporte)
     Grid tipo CSS: un clic muestra stats, Elegir lo asigna al game.
     ============================================================ -->
<div id="char-picker-modal" class="cp-overlay" hidden>
    <div class="cp-card" role="dialog" aria-modal="true" aria-labelledby="cp-title">
        <div class="cp-head">
            <button type="button" class="cp-close" id="cp-close">&times; Cerrar</button>
            <p id="cp-title" class="cp-title">Selecciona personaje</p>
        </div>
        <p class="cp-sub" id="cp-for">Jugador</p>
        <div class="cp-grid" id="cp-grid"></div>
        <div class="cp-stats" id="cp-stats">
            <p class="cp-stats-empty">Pulsa un personaje para ver sus estadísticas base.</p>
        </div>
        <div class="cp-actions">
            <button type="button" class="cp-pick" id="cp-pick" disabled>Elegir personaje</button>
        </div>
    </div>
</div>
<script>
    /* Roster una vez por pagina: el JS no vuelve a pedir SQL */
    window.ROSTER_PERSONAJES = <?= PersonajeController::ctrSacarRosterJson(); ?>;
</script>