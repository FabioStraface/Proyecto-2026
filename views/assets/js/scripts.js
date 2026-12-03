/*
  Arranque comun de la plantilla.
  Solo lo que la app usa: preloader, contadores de portada, parallax y WOW.
*/
(function($) {
	'use strict';

	jQuery(document).on('ready', function(){

		/* PRELOADER: oculta el spinner al cargar. */
		$(window).on('load', function() {
			$('.status').fadeOut();
			$('.preloader').delay(350).fadeOut('slow');
		});

		/* CONTADORES: cifras de la portada al entrar en vista. */
		$('.counter_feature').on('inview', function(event, visible, visiblePartX, visiblePartY) {
			if (visible) {
				$(this).find('.counter-num').each(function () {
					var $this = $(this);
					$({ Counter: 0 }).animate({ Counter: $this.text() }, {
						duration: 2000,
						easing: 'swing',
						step: function () {
							$this.text(Math.ceil(this.Counter));
						}
					});
				});
				$(this).unbind('inview');
			}
		});

	});

	/* PARALLAX: fondo de la franja de cifras (no en movil). */
	(function () {
		if( /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent) ) {
		} else {
			$(window).stellar({
				horizontalScrolling: false,
				responsive: true
			});
		}
	}());

	/* WOW: animaciones fadeInUp de tarjetas y bloques. */
	new WOW().init();

})(jQuery);
