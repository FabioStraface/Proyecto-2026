<?php
/* ============================================================
   MODAL DE PERMISO DEL CUADRO
   Solo si ya hay sesion y no eres creador ni organizador.
   Sin sesion el JS manda al login. La X cierra.
   ============================================================ */
?>
<div id="tp-perm-modal" class="tp-perm-overlay" hidden>
    <div class="tp-perm-card" role="dialog" aria-modal="true" aria-labelledby="tp-perm-msg">
        <button type="button" class="tp-perm-x js-tp-perm-close" aria-label="Cerrar">&times;</button>
        <p id="tp-perm-msg" class="tp-perm-msg">No puedes reportar si no eres el creador o el organizador de este torneo.</p>
    </div>
</div>
