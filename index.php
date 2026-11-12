<?php
session_start();

/*Inserto todos los controladores a toda la App*/ 
require_once('controllers/template.controllers.php');/*controlador pa ir a la pagina template*/ 
require_once('controllers/usuarios.controllers.php');/*controlador para loguearse los usuarios*/
require_once('controllers/torneos.controller.php');/*controlador relacionado con la seccion del torneo*/ 
require_once('controllers/paginacion.controllers.php');/*controlador relacionado con la paginacion y muestras de listados*/ 
require_once('controllers/region.controllers.php');/*controlador relacionado con la seccion de la region*/ 
require_once('controllers/partidas.controllers.php');/*controlador relacionado con todo lo implicado a partidas del torneo*/ 
require_once('controllers/personajes.controller.php');/*controlador del roster de personajes (picker y iconos)*/ 
require_once('controllers/temporadas.controller.php');/*controlador de ciclos de 6 meses y ranking*/ 
require_once('controllers/perfil.controller.php');/*controlador del perfil del jugador logueado*/ 

/*Inserto todos los models a toda la App*/ 
require_once('models/usuarios.model.php');/*model para loguearse los usuarios*/ 
require_once('models/funciones.model.php');/*model de cosas multiusos*/ 
require_once('models/torneos.model.php');/*model relacionado con la seccion del torneo*/ 
require_once('models/paginacion.model.php');/*model relacionado con la paginacion y muestras de listados*/ 
require_once('models/region.model.php');/*model relacionado con la seccion de la region*/ 
require_once('models/partidas.model.php');/*model relacionado con todo lo implicado a partidas del torneo*/ 
require_once('models/personajes.model.php');/*model del roster: emoji, stats base y W-L*/ 
require_once('models/temporadas.model.php');/*model de jugadores por temporada y cierre de ciclo*/
require_once('models/perfil.model.php');/*model de games y rivales del perfil*/ 

$mvc = new TemplateController();
$mvc -> ctrplantilla();