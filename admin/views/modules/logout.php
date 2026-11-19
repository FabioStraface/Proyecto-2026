<?php
/* ============================================================
   CIERRE DE SESION DEL PANEL
   Destruye la sesion (tambien la del sitio publico) y va a inicio.
   ============================================================ */
$_SESSION = array();
session_destroy();
header("Location: ".AdminRuta::absPublico("inicio"));
exit;
