<?php
/* ============================================================
   PORTADA DEL CIRCUITO
   Hero, atajos a las secciones reales, proximos torneos y
   cifras de la BD. Sin textos de la plantilla de agencia.
   ============================================================ */
$circTorneo = new TorneoController();
$circRegiones = new RegionController();
$circCifras = $circTorneo->ctrCifrasCircuito();
$circProximos = $circTorneo->ctrProximosTorneos(3);
$circTituloLista = "Proximos torneos";
if (!$circProximos)
{
    /* Si no hay ninguno por empezar, enseño los 3 mas recientes. */
    $circProximos = $circTorneo->ctrMostrarTorneoRecientesLimit(3);
    $circTituloLista = "Torneos destacados";
}
$circLogueado = isset($_SESSION["usuario"]);
?>
<!-- START HOME -->
		<!-- Foto en <img> (no background-size): se ve nítida a pantalla completa. -->
		<section id="home" class="home_bg">
			<img class="circ-hero-foto" src="views/assets/img/bg/fondo-arena-hd.jpg?v=20261119z" alt="" width="3840" height="1791">
			<div class="container">
				<div class="row">
				  <div class="col-lg-12 col-sm-12 col-xs-12 text-center">
					<div class="hero-text">
						<h2>Circuito de torneo</h2>
						<p>Torneos regionales, ranking por temporadas y cuadros en directo. Compite, organiza y reporta tus sets.</p>
						<div class="circ-hero-acciones">
							<a href="<?php echo htmlspecialchars(Ruta::url("torneos"), ENT_QUOTES, "UTF-8"); ?>">Ver torneos</a>
							<a class="circ-hero-ghost" href="<?php echo htmlspecialchars(Ruta::url("calendario"), ENT_QUOTES, "UTF-8"); ?>">Calendario</a>
							<?php
								if ($circLogueado)
								{
							?>
							<a class="circ-hero-ghost" href="<?php echo htmlspecialchars(Ruta::url("mis-torneos"), ENT_QUOTES, "UTF-8"); ?>">Mis torneos</a>
							<?php
								}
								else
								{
							?>
							<a class="circ-hero-ghost" href="<?php echo htmlspecialchars(Ruta::url("registrate"), ENT_QUOTES, "UTF-8"); ?>">Crear cuenta</a>
							<?php
								}
							?>
						</div>
					</div>
				  </div><!--- END COL -->				  
				</div><!--- END ROW -->
			</div><!--- END CONTAINER -->
		</section>
		<!-- END  HOME -->

		<!-- FEATURES -->
		<section class="feature_area">
			<div class="container">	
				<div class="row feature_bg circ-feat-grid">
					<div class="col-12">
						<div class="section-title text-center">		
							<h2>Que puedes hacer</h2>
							<p>Todo el circuito vive en esta web: desde apuntarte hasta cerrar el cuadro.</p>
						</div>
					</div>
					<div class="col-lg-4 col-sm-6 col-xs-12 no-padding circ-feat-col wow fadeInUp" data-wow-duration="1s" data-wow-delay="0.1s" data-wow-offset="0">
						<div class="single_feature">
							<img src="views/assets/img/icon/strategy.png" alt="" />
							<h4>Inscribete</h4>
							<p>Entra a la ficha del torneo, reserva plaza y espera el seed segun ranking y region.</p>
						</div>
					</div><!-- END COL -->				
					<div class="col-lg-4 col-sm-6 col-xs-12 no-padding circ-feat-col wow fadeInUp" data-wow-duration="1s" data-wow-delay="0.1s" data-wow-offset="0">
						<div class="single_feature">
							<img src="views/assets/img/icon/web.png" alt="" />
							<h4>Juega el cuadro</h4>
							<p>Pools de 32 o 64, winners y losers, y Top 16 cuando las pools cierran.</p>
						</div>
					</div><!-- END COL -->				
					<div class="col-lg-4 col-sm-6 col-xs-12 no-padding circ-feat-col wow fadeInUp" data-wow-duration="1s" data-wow-delay="0.2s" data-wow-offset="0">
						<div class="single_feature">
							<img src="views/assets/img/icon/design.png" alt="" />
							<h4>Reporta sets</h4>
							<p>El creador o el organizador anota games, personajes y ganador. El standing se actualiza solo.</p>
						</div>
					</div><!-- END COL -->				
					<div class="col-lg-4 col-sm-6 col-xs-12 no-padding circ-feat-col wow fadeInUp" data-wow-duration="1s" data-wow-delay="0.3s" data-wow-offset="0">
						<div class="single_feature">
							<img src="views/assets/img/icon/brand.png" alt="" />
							<h4>Organiza</h4>
							<p>Crea tu torneo en Mis torneos, elige region y cuadro, y nombra organizadores de confianza.</p>
						</div>
					</div><!-- END COL -->				
					<div class="col-lg-4 col-sm-6 col-xs-12 no-padding circ-feat-col wow fadeInUp" data-wow-duration="1s" data-wow-delay="0.4s" data-wow-offset="0">
						<div class="single_feature">
							<img src="views/assets/img/icon/research.png" alt="" />
							<h4>Sube de ranking</h4>
							<p>Cada temporada de 6 meses suma o resta puntos. Al cierre se publica el top.</p>
						</div>
					</div><!-- END COL -->		
					<div class="col-lg-4 col-sm-6 col-xs-12 no-padding circ-feat-col wow fadeInUp" data-wow-duration="1s" data-wow-delay="0.5s" data-wow-offset="0">
						<div class="single_feature">
							<img src="views/assets/img/icon/photo.png" alt="" />
							<h4>Sigue tu perfil</h4>
							<p>Historial de torneos, rivales, racha y personaje mas usado en cada evento.</p>
						</div>
					</div><!-- END COL -->				
				</div><!-- END ROW -->				
			</div><!--- END CONTAINER -->
		</section>
		<!-- END FEATURES -->

		<!-- PROXIMOS TORNEOS: mismas tarjetas que /torneos -->
		<section class="blog_area section-padding">
			<div class="container">
				<div class="section-title text-center">
					<h2><?php echo htmlspecialchars($circTituloLista, ENT_QUOTES, "UTF-8"); ?></h2>
					<p>Estos son nuestros proximos torneos disponibles, apuntate cuanto antes.</p>
				</div>
				<div class="row text-center">
					<?php
						if (!$circProximos)
						{
					?>
					<div class="col-12">
						<p>Aun no hay torneos publicados.</p>
					</div>
					<?php
						}
						else
						{
							foreach ($circProximos as $valor)
							{
								$regionFila = $circRegiones->ctrSacarRegion($valor["id_region"]);
								$localidad = $regionFila ? $regionFila["localidad"] : "";
								$imgNom = basename((string) $valor["img"]);
								if ($imgNom === "")
								{
									$imgNom = "torneo_default.png";
								}
								$hrefFicha = Ruta::url("torneo", (int) $valor["id_torneo"]);
					?>
					<div class="col-lg-4 col-sm-6 col-xs-12 wow fadeInUp" data-wow-duration="1s" data-wow-delay="0.1s" data-wow-offset="0">
						<div class="home_single_blog">
							<img src="views/assets/img/blog/<?php echo htmlspecialchars($imgNom, ENT_QUOTES, "UTF-8"); ?>" class="img-fluid tor-cover" alt="" />
							<div class="home_blog_content">
								<div class="blog_title_info">
									<h2><a href="<?php echo htmlspecialchars($hrefFicha, ENT_QUOTES, "UTF-8"); ?>"><?php echo htmlspecialchars((string) $valor["nombre"], ENT_QUOTES, "UTF-8"); ?></a></h2>
									<span><?php echo date("d/m/Y", strtotime($valor["fecha_inicio"])); ?> - <?php echo date("d/m/Y", strtotime($valor["fecha_fin"])); ?></span>
									<span><a href="<?php echo htmlspecialchars($hrefFicha, ENT_QUOTES, "UTF-8"); ?>"><?php echo htmlspecialchars((string) $localidad, ENT_QUOTES, "UTF-8"); ?></a></span>
								</div>
								<p><?php echo htmlspecialchars((string) $valor["descripcion"], ENT_QUOTES, "UTF-8"); ?></p>
								<a class="home_b_btn" href="<?php echo htmlspecialchars($hrefFicha, ENT_QUOTES, "UTF-8"); ?>">Ver ficha</a>
							</div>
						</div>
					</div>
					<?php
							}
						}
					?>
				</div>
			</div>
		</section>

		<!-- COMO FUNCIONA UN EVENTO -->
		<section class="feature_area section-padding circ-pasos">
			<div class="container">
				<div class="section-title text-center">
					<h2>Como se juega un torneo</h2>
					<p>El mismo flujo en cada evento del circuito.</p>
				</div>
				<div class="row">
					<div class="col-lg-3 col-sm-6 col-xs-12 wow fadeInUp" data-wow-duration="1s" data-wow-delay="0.1s" data-wow-offset="0">
						<div class="circ-paso">
							<h4>Registro</h4>
							<p>Plazas limitadas al cuadro. Si no hay cupo, no se puede apuntar.</p>
						</div>
					</div>
					<div class="col-lg-3 col-sm-6 col-xs-12 wow fadeInUp" data-wow-duration="1s" data-wow-delay="0.15s" data-wow-offset="0">
						<div class="circ-paso">
							<h4>Pools</h4>
							<p>Se parte el cuadro en grupos. Cada pool tiene su winners y losers.</p>
						</div>
					</div>
					<div class="col-lg-3 col-sm-6 col-xs-12 wow fadeInUp" data-wow-duration="1s" data-wow-delay="0.2s" data-wow-offset="0">
						<div class="circ-paso">
							<h4>Top 16</h4>
							<p>Los que salen de pool entran al bracket final hasta el campeon.</p>
						</div>
					</div>
					<div class="col-lg-3 col-sm-6 col-xs-12 wow fadeInUp" data-wow-duration="1s" data-wow-delay="0.25s" data-wow-offset="0">
						<div class="circ-paso">
							<h4>Cierre</h4>
							<p>Con campeon, el torneo se cierra y los puntos entran en la temporada.</p>
						</div>
					</div>
				</div>
			</div>
		</section>

		<!-- START COUNTER -->
		<section data-stellar-background-ratio="0.3" class="counter_feature section-padding">
			<div class="container">
				<div class="row text-center">
					<div class="col-lg-3 col-sm-6 col-xs-12 no-padding wow fadeInUp" data-wow-duration="1s" data-wow-delay="0.1s" data-wow-offset="0">
						<div class="single-project">
							<img src="views/assets/img/icon/counter-1.png" alt="" />
							<h2 class="counter-num"><?php echo (int) $circCifras["jugadores"]; ?></h2>
							<h4>Jugadores</h4>
						</div>
					</div>
					<div class="col-lg-3 col-sm-6 col-xs-12 no-padding wow fadeInUp" data-wow-duration="1s" data-wow-delay="0.2s" data-wow-offset="0">
						<div class="single-project">
							<img src="views/assets/img/icon/counter-2.png" alt="" />
							<h2 class="counter-num"><?php echo (int) $circCifras["torneos"]; ?></h2>
							<h4>Torneos</h4>
						</div>
					</div><!-- END COL -->
					<div class="col-lg-3 col-sm-6 col-xs-12 no-padding wow fadeInUp" data-wow-duration="1s" data-wow-delay="0.3s" data-wow-offset="0">
						<div class="single-project">
							<img src="views/assets/img/icon/counter-3.png" alt="" />
							<h2 class="counter-num"><?php echo (int) $circCifras["regiones"]; ?></h2>
							<h4>Regiones</h4>
						</div>
					</div><!-- END COL -->
					<div class="col-lg-3 col-sm-6 col-xs-12 no-padding wow fadeInUp" data-wow-duration="1s" data-wow-delay="0.4s" data-wow-offset="0">
						<div class="single-project single-project-mrnone">
							<img src="views/assets/img/icon/counter-4.png" alt="" />
							<h2 class="counter-num"><?php echo (int) $circCifras["sets"]; ?></h2>
							<h4>Sets reportados</h4>
						</div>
					</div><!-- END COL -->
				</div><!--- END ROW -->
			</div><!--- END CONTAINER -->
		</section>
		<!-- END COUNTER-->

		<!-- HIRE US: llamada a cuenta o a organizar -->
		<div class="hire_us_area section-padding">
			<div class="container">
				<div class="row">
					<div class="offset-lg-1 col-lg-10 col-sm-12 col-xs-12 wow fadeInUp" data-wow-duration="1s" data-wow-delay="0.2s" data-wow-offset="0">
						<div class="row">
							<div class="col-lg-4 col-sm-6 col-xs-12">
								<div class="hire_img">
									<img src="views/assets/img/icon/search.png" class="img-fluid" alt="" />
								</div>
							</div><!-- END COL  -->
							<div class="col-lg-8 col-sm-6 col-xs-12">
								<div class="hire_content">
									<?php
										if ($circLogueado)
										{
									?>
									<h2>Organiza tu propio evento</h2>
									<p>En Mis torneos das de alta la fecha, la region y el cuadro. Tu eres el creador: puedes nombrar organizadores para reportar.</p>
									<a class="btn_one" href="<?php echo htmlspecialchars(Ruta::url("mis-torneos"), ENT_QUOTES, "UTF-8"); ?>">Ir a Mis torneos</a>
									<?php
										}
										else
										{
									?>
									<h2>Entra al circuito</h2>
									<p>Crea una cuenta para inscribirte, seguir tu perfil y, si quieres, organizar torneos en tu region.</p>
									<a class="btn_one" href="<?php echo htmlspecialchars(Ruta::url("registrate"), ENT_QUOTES, "UTF-8"); ?>">Registrarse</a>
									<?php
										}
									?>
								</div>
							</div><!-- END COL  -->
						</div><!-- END ROW -->
					</div><!-- END COL  -->
				</div><!-- END ROW -->
			</div><!--- END CONTAINER -->
		</div>
		<!-- END HIRE US -->
