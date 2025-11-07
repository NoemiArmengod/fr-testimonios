<?php
/**
 * Shortcode: [fr_testimonios]
 * Listado de testimonios (foto, título, fecha, contenido, firma).
 */

if ( ! defined( 'ABSPATH' ) ) exit;

function fr_sc_testimonios_render_simple() {

	// Encola un CSS si existe (opcional)
	$style_path = trailingslashit( FR_TESTIMONIOS_DIR ) . 'css/testimonios.css';
    if ( file_exists( $style_path ) ) {
        wp_enqueue_style(
            'fr-testimonios-css',
            FR_TESTIMONIOS_URL . 'css/testimonios.css',
            [],
            defined('FR_TESTIMONIOS_VERSION') ? FR_TESTIMONIOS_VERSION : null
        );
    }


	$q = new WP_Query( [
		'post_type'           => defined('FR_TESTIMONIOS_CPT') ? FR_TESTIMONIOS_CPT : 'fr_testimonio',
		'posts_per_page'      => -1,             // todos (ajusta si tienes MUCHOS)
		'post_status'         => 'publish',
		'ignore_sticky_posts' => true,
		'order'               => 'DESC',
		'orderby'             => 'date',
	] );

	if ( ! $q->have_posts() ) {
		return '<div class="fr-testimonios-list fr-testimonios-list--empty">' . esc_html__( 'No hay testimonios disponibles.', 'fr-testimonios' ) . '</div>';
	}

	// Helpers para meta
	$get_fecha = function( $post_id ) {
		return function_exists( 'fr_testimonios_get_fecha' )
			? fr_testimonios_get_fecha( $post_id )
			: get_post_meta( $post_id, '_fr_fecha', true );
	};
	$get_firma = function( $post_id ) {
		return function_exists( 'fr_testimonios_get_firma' )
			? fr_testimonios_get_firma( $post_id )
			: get_post_meta( $post_id, '_fr_firma', true );
	};

	ob_start();
	?>
	<div class="fr-testimonios-list">
		<?php while ( $q->have_posts() ) : $q->the_post();
			$post_id    = get_the_ID();
			$titulo     = get_the_title();
			$fecha_meta = $get_fecha( $post_id );
			$firma_meta = $get_firma( $post_id );
		?>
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
                        $content = apply_filters( 'the_content', get_the_content() );
                        echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                    ?>
					<?php if ( $firma_meta ) : ?>
                    <div class="fr-testimonio__firma"><?php echo esc_html( $firma_meta ); ?></div>
                <?php endif; ?>
                </div>
            </article>
		<?php endwhile; wp_reset_postdata(); ?>
	</div>
	<?php
	return ob_get_clean();
}

add_shortcode( 'fr_testimonios', 'fr_sc_testimonios_render_simple' );