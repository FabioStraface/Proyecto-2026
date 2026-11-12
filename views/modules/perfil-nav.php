<?php
/* ============================================================
   NAV DEL PERFIL
   Misma pieza que el nav del torneo: General, Torneos, Versus.
   ============================================================ */
$vistaPf = isset($_GET['vista']) ? $_GET['vista'] : "general";
if ($vistaPf != "torneos" && $vistaPf != "versus")
{
    $vistaPf = "general";
}
$claseGen = ($vistaPf == "general") ? "tnav-link tnav-on" : "tnav-link";
$claseEv = ($vistaPf == "torneos") ? "tnav-link tnav-on" : "tnav-link";
$claseVs = ($vistaPf == "versus") ? "tnav-link tnav-on" : "tnav-link";

/* Conserva el id para no volver al perfil del logueado al cambiar de pestaña. */
$hrefPf = "perfil";
if (isset($idPerfil) && (int) $idPerfil > 0)
{
    $hrefPf = "perfil&id=".(int) $idPerfil;
}
?>
<nav class="tnav" aria-label="Navegacion del perfil">
    <a class="<?= $claseGen ?>" href="<?= $hrefPf ?>">General</a>
    <a class="<?= $claseEv ?>" href="<?= $hrefPf ?>&vista=torneos">Torneos</a>
    <a class="<?= $claseVs ?>" href="<?= $hrefPf ?>&vista=versus">Versus</a>
</nav>
