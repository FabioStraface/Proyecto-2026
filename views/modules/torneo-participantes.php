<?php
/* ============================================================
   POST ACCIONES: ORGANIZADOR Y BORRAR JUGADOR
   Antes de pintar cabecera para poder redirigir.
   Creador o admin. NPCs no.
   ============================================================ */
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_GET["id"]))
{
    $orgCtrl = new TorneoController();
    $orgVolver = Ruta::abs(Ruta::url("torneo-participantes", (int) $_GET["id"]));
    if (isset($_POST["org_accion"]) && isset($_POST["org_jugador"]))
    {
        $orgRes = $orgCtrl->ctrCambiarOrganizador($_GET["id"], $_POST["org_jugador"], $_POST["org_accion"]);
        if ($orgRes == "ok")
        {
            if ((string) $_POST["org_accion"] == "hacer")
            {
                Funciones::avisoOk("Se ha creado el rol de organizador.", "crear");
            }
            else
            {
                Funciones::avisoOk("Se ha borrado el rol de organizador.", "borrar");
            }
        }
        header("Location: ".$orgVolver);
        exit;
    }
    /* Borrar inscrito: misma accion que en Asistentes. */
    if (isset($_POST["asi_borrar_jugador"]))
    {
        $borRes = $orgCtrl->ctrQuitarJugadorDelTorneo($_GET["id"], $_POST["asi_borrar_jugador"]);
        if ($borRes == "ok")
        {
            Funciones::avisoOk("Se ha borrado al jugador de este torneo.", "borrar");
        }
        else if ($borRes == "iniciado")
        {
            Funciones::avisoOk("No se puede borrar: el torneo ya ha comenzado.", "borrar");
        }
        header("Location: ".$orgVolver);
        exit;
    }
}

include("cabecera.php");
?>

<section class="section-top" style="background-image: url(views/assets/img/bg/section-top.png);background-size:cover; background-position: center center;">
    <div class="container">
        <div class="row">
            <div class="col-lg-12 col-sm-12 col-xs-12 text-center">
                <div class="section-top-title">
                    <h1>Participantes</h1>
                </div>
            </div>
        </div>
    </div>
</section>

<?php
    /* ============================================================
       DATOS DEL TORNEO Y LISTA DE APUNTADOS
       Relleno NPC si faltan plazas, luego saco nick, seed e imagen.
       ============================================================ */
    $torneo = new TorneoController();
    $eliminatoria = new PartidasController();
    $valor = $torneo->ctrSacarTorneo($_GET['id']);
    $torneo->ctrRellenarConNpc($_GET['id']);
    $inscritos = $torneo->ctrSacarInscritosTorneo($_GET['id']);
    $standing = $eliminatoria->ctrSacarStandingParticipantes($_GET['id'], $inscritos);

    /* ============================================================
       ORDEN DE PARTICIPANTES
       Quien se apuntó antes va primero. Si empatan en fecha, seed.
       Posicionamiento sigue ordenando por resultado del cuadro.
       ============================================================ */
    usort($standing, function($a, $b) {
        $fechaA = strtotime($a['fecha_inscripcion']);
        $fechaB = strtotime($b['fecha_inscripcion']);
        if ($fechaA != $fechaB) 
        {
            return ($fechaA < $fechaB) ? -1 : 1;
        }

        return ($a['seed'] < $b['seed']) ? -1 : 1;
    });

    include("torneo-nav.php");
    /* En participantes solo lista: nick + seed, sin puesto ni W-L */
    $tpListaSimple = true;
    /* Botones de rol: creador o admin, torneo abierto. Borrar: admin solo si no ha empezado. */
    $tpMostrarOrg = TorneoController::ctrPuedeGestionarAsistentes((int) $_GET["id"]) && empty($valor["estado"]);
    $tpMostrarBorrarAsi = $tpMostrarOrg && (TorneoController::ctrEsCreadorTorneo((int) $_GET["id"]) || $torneo->ctrTorneoSinIniciar($valor));
    $tpOrgIds = $tpMostrarOrg ? UsuariosModel::mdlIdsOrganizadoresTorneo((int) $_GET["id"]) : array();
    $tpIdCreador = isset($valor["id_usuario"]) ? (int) $valor["id_usuario"] : 0;
    include("torneo-standing.php");
?>
