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
$idHrefPf = (isset($idPerfil) && (int) $idPerfil > 0) ? (int) $idPerfil : 0;
$hrefPf = Ruta::url("perfil", $idHrefPf);
?>
<nav class="tnav" aria-label="Navegacion del perfil">
    <a class="<?= $claseGen ?>" href="<?= $hrefPf ?>">General</a>
    <a class="<?= $claseEv ?>" href="<?= Ruta::url('perfil', $idHrefPf, array('vista' => 'torneos')) ?>">Torneos</a>
    <a class="<?= $claseVs ?>" href="<?= Ruta::url('perfil', $idHrefPf, array('vista' => 'versus')) ?>">Versus</a>
</nav>
