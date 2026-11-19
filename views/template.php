<?php
	$cierreTemp = new TemporadaController();
	$cierreTemp->ctrCerrarTemporadasPendientes();

	if (isset($_GET['ruta'])) 
	{
		if ($_GET['ruta'] == 'inicio' ||
			$_GET['ruta'] == 'about' ||
			$_GET['ruta'] == 'servicios' ||
			$_GET['ruta'] == 'serv-ind' ||
			$_GET['ruta'] == 'jugadores' ||
			$_GET['ruta'] == 'casoestudio' ||
			$_GET['ruta'] == 'rankings' ||
            $_GET['ruta'] == 'porfolio' ||
            $_GET['ruta'] == 'porfolio-ind' ||
            $_GET['ruta'] == 'porfolio-gal' ||
            $_GET['ruta'] == 'calendario' ||
            $_GET['ruta'] == 'faq' ||
            $_GET['ruta'] == 'miembros' ||
            $_GET['ruta'] == 'precios' ||
            $_GET['ruta'] == 'blog' ||
            $_GET['ruta'] == 'blog-sidebar' ||
            $_GET['ruta'] == 'blog-single' ||
            $_GET['ruta'] == 'blog-torneo' ||
            $_GET['ruta'] == 'contacto' ||
			$_GET['ruta'] == 'misBlog' ||
			$_GET['ruta'] == 'carrito' ||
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
			if ($archivoRuta == 'casoestudio') 
			{
				$archivoRuta = 'rankings';
			}
			include ('modules/'.$archivoRuta.'.php');

			include("modules/footer.php");
		}
		elseif ($_GET['ruta'] == 'thank-you' ||
				$_GET['ruta'] == 'registrate' ||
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
        
        