<div id="match-modal" class="mm-overlay" hidden>
    <div class="mm-card" role="dialog" aria-modal="true" aria-labelledby="mm-round">
        <div class="mm-head">
            <button type="button" class="mm-close js-mm-close">&times; Cerrar</button>
            <p id="mm-round" class="mm-round">Winners Semi-Final</p>
        </div>
        <p class="mm-sub">Ultimate Singles - Bracket - Pool A1</p>
        <!-- Cabecera del set: seed y nombre en la misma linea; el 3-1 va debajo -->
        <div class="mm-score">
            <div class="mm-player mm-player-l">
                <div class="mm-player-meta">
                    <div class="mm-player-line">
                        <span class="js-mm-seed1 mm-seed-tag"></span>
                        <span class="js-mm-p1 mm-name">Player 1</span>
                    </div>
                    <span class="js-mm-rec1 mm-rec"></span>
                </div>
                <span class="js-mm-ico1 mm-face">❔</span>
            </div>
            <span class="js-mm-s1 mm-pts">0</span>
            <span class="mm-final">&#9664; FINAL &#9654;</span>
            <span class="js-mm-s2 mm-pts">0</span>
            <div class="mm-player mm-player-r">
                <span class="js-mm-ico2 mm-face">❔</span>
                <div class="mm-player-meta">
                    <div class="mm-player-line">
                        <span class="js-mm-p2 mm-name">Player 2</span>
                        <span class="js-mm-seed2 mm-seed-tag"></span>
                    </div>
                    <span class="js-mm-rec2 mm-rec"></span>
                </div>
            </div>
        </div>
        <div id="mm-result-games" class="mm-games"></div>
        <!-- Admin / creador / organizador: editar o borrar (el JS enseña esto). -->
        <div id="mm-result-actions" class="mm-result-actions" hidden>
            <p id="mm-lock-msg" class="mm-lock-msg" hidden>El jugador no se puede cambiar: ya hay un set posterior reportado.</p>
            <div class="mm-result-btns">
                <button type="button" class="mm-btn-edit" id="mm-btn-edit">Editar</button>
                <form id="mm-delete-form" method="post" action="">
                    <input type="hidden" name="borrar_set" value="1">
                    <input type="hidden" name="ronda_letra" id="mm-del-ronda" value="">
                    <input type="hidden" name="pools" id="mm-del-pools" value="">
                    <button type="submit" class="mm-btn-del" id="mm-btn-del">Borrar</button>
                </form>
            </div>
        </div>
    </div>
</div>