<?php include("cabecera.php"); ?>

<!-- START SECTION TOP -->
    <section class="section-top" style="background-image: url(views/assets/img/bg/section-top.png);background-size:cover; background-position: center center;">
        <div class="container">
            <div class="row">
                <div class="col-lg-12 col-sm-12 col-xs-12 text-center">
                <div class="section-top-title">
                    <h1>Bracket Pools</h1>		
                </div>
                </div><!--- END COL -->				  
            </div><!--- END ROW -->
        </div><!--- END CONTAINER -->
    </section>
    <!-- END SECTION TOP -->

<?php
    $torneo = new TorneoController();
    $usuario = new UsuarioController();
    $eliminatoria = new PartidasController();
    /* Si el torneo esta en curso y faltan plazas, relleno con NPC */
    $torneo->ctrRellenarConNpc($_GET['id']);
    $Asistentes = $torneo->ctrSacarTotalAsistentes($_GET['id']); //Esto saca todos los usuarios apuntados a este torneo
    $valor = $torneo->ctrSacarTorneo($_GET['id']); //Saca todos los datos del torneo correspondiente

    /* Top 16: solo se pinta el bloque si los 16 ya han salido de las pools */
    $jugadoresTop16 = $eliminatoria->ctrSacarJugadoresTop16($_GET['id'], $torneo);
    $hayTop16Completo = (count($jugadoresTop16) == 16);

    /* Instancias reales para el badge (no comparo dia/mes como texto). */
    $marcaActual = time();
    $marcaInicio = strtotime($valor['fecha_inicio']);
    $marcaFin = strtotime($valor['fecha_fin']);
    $fechaActual = date("d/m/Y");
    $fechaInicio = date("d/m/Y", $marcaInicio);
    $fechaFinal = date("d/m/Y", $marcaFin);

    //Sacar Seeding del torneo
    $seeds = $torneo->ctrSacarSeeding($_GET['id']);

    include("torneo-nav.php");
    /* Cuerpo de pools / top 16 (compartido con la ficha del blog). */
    include("torneo-resumen-cuerpo.php");
?>
