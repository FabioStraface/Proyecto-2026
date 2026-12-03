<?php
	/* Cierre de temporadas al entrar: no espera a una cron. */
	$cierreTemp = new TemporadaController();
	$cierreTemp->ctrCerrarTemporadasPendientes();

	if (isset($_GET['ruta']))
	{
		/* Paginas con cabecera y pie. */
		if ($_GET['ruta'] == 'inicio' ||
			$_GET['ruta'] == 'about' ||
			$_GET['ruta'] == 'jugadores' ||
			$_GET['ruta'] == 'casoestudio' ||
			$_GET['ruta'] == 'rankings' ||
			$_GET['ruta'] == 'calendario' ||
			$_GET['ruta'] == 'blog' ||
			$_GET['ruta'] == 'blog-sidebar' ||
			$_GET['ruta'] == 'blog-single' ||
			$_GET['ruta'] == 'blog-torneo' ||
			$_GET['ruta'] == 'torneo-resumen' ||
			$_GET['ruta'] == 'bracket-pools' ||
			$_GET['ruta'] == 'bracket-final' ||
			$_GET['ruta'] == 'torneo-participantes' ||
			$_GET['ruta'] == 'torneo-posicionamiento' ||
			$_GET['ruta'] == 'perfil' ||
			$_GET['ruta'] == 'editar-perfil' ||
			$_GET['ruta'] == 'mis-torneos' ||
			$_GET['ruta'] == 'logout') {

			$archivoRuta = $_GET['ruta'];
			/* Enlaces antiguos de la plantilla: misma pantalla, otro slug. */
			if ($archivoRuta == 'casoestudio')
			{
				$archivoRuta = 'rankings';
			}
			if ($archivoRuta == 'blog-single')
			{
				$archivoRuta = 'blog-torneo';
			}
			if ($archivoRuta == 'blog-sidebar')
			{
				$archivoRuta = 'blog';
			}
			include ('modules/'.$archivoRuta.'.php');

			include("modules/footer.php");
		}
		elseif ($_GET['ruta'] == 'registrate' ||
				$_GET['ruta'] == 'login') {
			include ('modules/'.$_GET['ruta'].'.php');
		}
		else
		{
		include ('modules/404.php');

		include("modules/footer.php");
		}
	}
	else
	{
	include ('modules/inicio.php');

	include("modules/footer.php");
	}
?>
