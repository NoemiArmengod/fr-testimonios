<?php
/**
 * Shortcode: [fr_testimonios_carousel]
 * Últimos 6 testimonios en carrusel (2 visibles >=640px, 1 en móvil, autoplay 5000ms, loop, flechas).
 * Usa Swiper (la misma librería que Elementor).
 */

if ( ! defined( 'ABSPATH' ) ) exit;

function fr_sc_testimonios_carousel_render() {

	// Encola el CSS de las tarjetas (reutilizamos el ya existente)
	$style_path = trailingslashit( FR_TESTIMONIOS_DIR ) . 'css/testimonios.css';
	if ( file_exists( $style_path ) ) {
		wp_enqueue_style(
			'fr-testimonios-css',
			FR_TESTIMONIOS_URL . 'css/testimonios.css',
			[],
			defined('FR_TESTIMONIOS_VERSION') ? FR_TESTIMONIOS_VERSION : null
		);
	}

	/**
	 * ──────────────────────────────────────────────────────────────────────────────
	 * Asegurar Swiper + Elementor Frontend:
	 * - Elementor registra y usa 'swiper' y 'elementor-frontend'. Según la página,
	 *   puede no cargarlos aún, así que intentamos encolarlos de forma segura.
	 * - Si el Swiper de Elementor no está, intentamos el Swiper de WordPress (si existe).
	 * ──────────────────────────────────────────────────────────────────────────────
	 */
	$swiper_handle = null;

	// 1) Si Elementor está cargado, encolamos su frontend (que a su vez carga Swiper)
	if ( did_action( 'elementor/loaded' ) ) {
		wp_enqueue_script( 'elementor-frontend' );
		wp_enqueue_style( 'elementor-frontend' );
	}

	// 2) Encolar el script/estilo de Swiper si están registrados por Elementor o por WP
	// (algunas instalaciones lo registran como 'swiper', en otras como 'e-swiper')
	if ( wp_script_is( 'swiper', 'registered' ) ) {
		$swiper_handle = 'swiper';
		wp_enqueue_script( 'swiper' );
	}
	if ( ! $swiper_handle && wp_script_is( 'e-swiper', 'registered' ) ) {
		$swiper_handle = 'e-swiper';
		wp_enqueue_script( 'e-swiper' );
	}
	// Estilos de Swiper (si están registrados)
	if ( wp_style_is( 'swiper', 'registered' ) ) {
		wp_enqueue_style( 'swiper' );
	}
	if ( wp_style_is( 'e-swiper', 'registered' ) ) {
		wp_enqueue_style( 'e-swiper' );
	}

	// Query: últimos 6
	$q = new WP_Query( [
		'post_type'           => defined('FR_TESTIMONIOS_CPT') ? FR_TESTIMONIOS_CPT : 'fr_testimonio',
		'posts_per_page'      => 6,
		'post_status'         => 'publish',
		'ignore_sticky_posts' => true,
		'orderby'             => 'date',
		'order'               => 'DESC',
	] );

	if ( ! $q->have_posts() ) {
		return '<div class="fr-testimonios-carousel fr-testimonios-list--empty">' . esc_html__( 'No hay testimonios disponibles.', 'fr-testimonios' ) . '</div>';
	}

	$uid = wp_unique_id( 'fr-testimonios-swiper-' );

	ob_start();
	?>
	<div id="<?php echo esc_attr( $uid ); ?>" class="fr-testimonios-carousel swiper">
		<div class="swiper-wrapper">
			<?php while ( $q->have_posts() ) : $q->the_post();
				$post_id    = get_the_ID();
				$titulo     = get_the_title();
				$fecha_meta = function_exists( 'fr_testimonios_get_fecha' ) ? fr_testimonios_get_fecha( $post_id ) : get_post_meta( $post_id, '_fr_fecha', true );
				$firma_meta = function_exists( 'fr_testimonios_get_firma' ) ? fr_testimonios_get_firma( $post_id ) : get_post_meta( $post_id, '_fr_firma', true );
			?>
				<div class="swiper-slide">
					<article class="fr-testimonio">
						<div class="fr-testimonio__top">
							<?php if ( has_post_thumbnail( $post_id ) ) : ?>
								<div class="fr-testimonio__media">
									<?php echo get_the_post_thumbnail( $post_id, 'medium', [ 'class' => 'fr-testimonio__thumb', 'loading' => 'lazy', 'decoding' => 'async' ] ); ?>
								</div>
							<?php endif; ?>

							<div class="fr-testimonio__head">
								<h3 class="fr-testimonio__title"><?php echo esc_html( $titulo ); ?></h3>
								<?php if ( $fecha_meta ) : ?>
									<div class="fr-testimonio__fecha"><?php echo esc_html( $fecha_meta ); ?></div>
								<?php endif; ?>
							</div>
						</div>

						<div class="fr-testimonio__content">
							<?php
                                $content_raw = get_post_field( 'post_content', $post_id );

                                $content_raw = strip_shortcodes( $content_raw );
                                $content_raw = wp_strip_all_tags( $content_raw );

                                $excerpt_45 = wp_trim_words( $content_raw, 45, ' [...]' );

                                echo '<p>' . esc_html( $excerpt_45 ) . '</p>';
							?>

                            <?php if ( $firma_meta ) : ?>
							<div class="fr-testimonio__firma"><?php echo esc_html( $firma_meta ); ?></div>
						<?php endif; ?>
						</div>
					</article>
				</div>
			<?php endwhile; wp_reset_postdata(); ?>
		</div>

		<!-- Flechas -->
		<div class="swiper-button-prev"></div>
		<div class="swiper-button-next"></div>
	</div>
	<?php

	/**
	 * Inicialización robusta:
	 * - Espera a que existan window.Swiper y el nodo.
	 * - Si Elementor está, escucha su evento 'elementor/frontend/init'.
	 * - Fallback a DOMContentLoaded.
	 */
	$init_js = "
		(function() {
			var id = '". esc_js( $uid ) ."';
			function initCarousel(){
				var el = document.getElementById(id);
				if (!el || typeof window.Swiper === 'undefined') return false;

				new Swiper(el, {
					loop: true,
					speed: 400,
					spaceBetween: 20,
					autoplay: {
						delay: 5000,
						disableOnInteraction: false,
                        pauseOnMouseEnter: true
					},
                    a11y: { enabled: true },
                    keyboard: { enabled: true, onlyInViewport: true },
					slidesPerView: 1,
					navigation: {
						nextEl: '#'+id+' .swiper-button-next',
						prevEl: '#'+id+' .swiper-button-prev'
					},
					breakpoints: {
						850: { slidesPerView: 2 }
					},
					effect: 'slide'
				});
				return true;
			}

			// Intento inmediato (por si todo está ya cargado)
			if (initCarousel()) return;

			// Reintentos cortos mientras carga Swiper/Elementor
			var tries = 0;
			var iv = setInterval(function(){
				tries++;
				if (initCarousel() || tries > 60) clearInterval(iv); // ~3s si intenta cada 50ms
			}, 50);

			// Hooks de Elementor y DOM como respaldo
			if (window.jQuery) {
				jQuery(window).on('elementor/frontend/init', function(){ initCarousel(); });
			}
			document.addEventListener('DOMContentLoaded', function(){ initCarousel(); });
		})();
	";

	// Empaquetamos el inline para ejecutarse después del mejor handle disponible
	if ( $swiper_handle && wp_script_is( $swiper_handle, 'enqueued' ) ) {
		wp_add_inline_script( $swiper_handle, $init_js );
	} elseif ( wp_script_is( 'elementor-frontend', 'enqueued' ) ) {
		wp_add_inline_script( 'elementor-frontend', $init_js );
	} else {
		// Si no tenemos un handle fiable, imprimimos al final del body como último recurso
		add_action( 'wp_footer', function() use ( $init_js ) {
			echo '<script>'. $init_js .'</script>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}, 99 );
	}

	return ob_get_clean();
}

add_shortcode( 'fr_testimonios_carousel', 'fr_sc_testimonios_carousel_render' );
