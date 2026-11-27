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
require_once('controllers/pagos.controller.php');/*cobros reales: PayPal y Stripe*/ 

/*Inserto todos los models a toda la App*/ 
require_once('models/ruta.model.php');/*urls amigables: /torneo/13 en vez de blog-single&id=13*/
Ruta::arrancar();

/* Enlaces viejos /blog... al listado o ficha de torneos (mismo contenido). */
$metodoHttp = isset($_SERVER["REQUEST_METHOD"]) ? $_SERVER["REQUEST_METHOD"] : "GET";
if ($metodoHttp != "POST")
{
    $pathViejo = parse_url(isset($_SERVER["REQUEST_URI"]) ? $_SERVER["REQUEST_URI"] : "", PHP_URL_PATH);
    $baseViejo = Ruta::baseWeb();
    if ($baseViejo != "" && strpos((string) $pathViejo, $baseViejo) === 0)
    {
        $pathViejo = substr($pathViejo, strlen($baseViejo));
    }
    $pathViejo = trim((string) $pathViejo, "/");
    if (preg_match('#^blog(/|$)#', $pathViejo))
    {
        if (isset($_GET["ruta"]) && $_GET["ruta"] == "blog-torneo" && isset($_GET["id"]))
        {
            $destViejo = Ruta::url("torneo", (int) $_GET["id"], array("vista" => isset($_GET["vista"]) ? (string) $_GET["vista"] : ""));
        }
        else
        {
            $extraViejo = array();
            if (!empty($_GET["vista"]))
            {
                $extraViejo["vista"] = (string) $_GET["vista"];
            }
            if (!empty($_GET["region"]))
            {
                $extraViejo["region"] = (int) $_GET["region"];
            }
            if (!empty($_GET["pagina"]))
            {
                $extraViejo["pagina"] = (int) $_GET["pagina"];
            }
            $destViejo = Ruta::url("torneos", 0, $extraViejo);
        }
        header("Location: ".Ruta::abs($destViejo), true, 301);
        exit;
    }
}

require_once('models/usuarios.model.php');/*model para loguearse los usuarios*/ 
require_once('models/funciones.model.php');/*model de cosas multiusos*/ 
require_once('models/torneos.model.php');/*model relacionado con la seccion del torneo*/ 
require_once('models/paginacion.model.php');/*model relacionado con la paginacion y muestras de listados*/ 
require_once('models/region.model.php');/*model relacionado con la seccion de la region*/ 
require_once('models/partidas.model.php');/*model relacionado con todo lo implicado a partidas del torneo*/ 
require_once('models/personajes.model.php');/*model del roster: emoji, stats base y W-L*/ 
require_once('models/temporadas.model.php');/*model de jugadores por temporada y cierre de ciclo*/
require_once('models/perfil.model.php');/*model de games y rivales del perfil*/ 
require_once('models/pagos.model.php');/*filas de cobro de inscripcion*/ 

$mvc = new TemplateController();
$mvc -> ctrplantilla();