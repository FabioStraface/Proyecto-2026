<?php
session_start();

/* ============================================================
   ENTRADA DEL PANEL ADMIN
   Misma idea que el index.php publico: modelos + controladores
   y una plantilla. Los modelos del sitio se reutilizan desde ../
   ============================================================ */

/* Modelos de la app publica (conexion, jugadores, torneos...) */
require_once(__DIR__."/../models/conexion.model.php");
require_once(__DIR__."/../models/funciones.model.php");
require_once(__DIR__."/../models/usuarios.model.php");
require_once(__DIR__."/../models/region.model.php");
require_once(__DIR__."/../models/torneos.model.php");
require_once(__DIR__."/../models/pagos.model.php");
require_once(__DIR__."/../models/temporadas.model.php");

/* MVC propio del admin */
require_once(__DIR__."/models/admin.ruta.model.php");
require_once(__DIR__."/models/admin.model.php");
require_once(__DIR__."/controllers/template.controllers.php");
require_once(__DIR__."/controllers/admin.controller.php");
require_once(__DIR__."/../controllers/region.controllers.php");
require_once(__DIR__."/../controllers/temporadas.controller.php");

AdminRuta::arrancar();

$mvc = new AdminTemplateController();
$mvc->ctrPlantilla();
