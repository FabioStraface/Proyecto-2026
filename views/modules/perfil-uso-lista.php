<?php
/* ============================================================
   LISTA DE BARRAS DE USO DE PERSONAJE
   El mas usado llena el 100%; el resto es proporcional.
   ============================================================ */
if (empty($usoPintar['lista']))
{
?>
<p class="pf-empty">No hay partidas en este periodo.</p>
<?php
}
else
{
    foreach ($usoPintar['lista'] as $uso)
    {
?>
<div class="pf-uso-row">
    <span class="pf-uso-emoji" title="<?php echo htmlspecialchars($uso['nombre']); ?>"><?php echo $uso['emoji']; ?></span>
    <div class="pf-uso-track">
        <div class="pf-uso-fill" style="width: <?php echo (int) $uso['ancho']; ?>%">
            <span class="pf-uso-pct"><?php echo (int) $uso['pct']; ?>%</span>
            <span class="pf-uso-games"><?php echo (int) $uso['games']; ?> partidas</span>
        </div>
    </div>
</div>
<?php
    }
}
