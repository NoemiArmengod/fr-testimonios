<?php

if ( ! defined( 'ABSPATH' ) ) exit;

define( 'FR_TESTIMONIOS_CPT', 'fr_testimonio' );

/**
 * Registra el Custom Post Type.
 */
function fr_testimonios_register_cpt() {

	$labels = [
		'name'               => __( 'Testimonios', 'fr-testimonios' ),
		'singular_name'      => __( 'Testimonio', 'fr-testimonios' ),
		'add_new'            => __( 'Añadir nuevo', 'fr-testimonios' ),
		'add_new_item'       => __( 'Añadir nuevo testimonio', 'fr-testimonios' ),
		'edit_item'          => __( 'Editar testimonio', 'fr-testimonios' ),
		'new_item'           => __( 'Nuevo testimonio', 'fr-testimonios' ),
		'view_item'          => __( 'Ver testimonio', 'fr-testimonios' ),
		'search_items'       => __( 'Buscar testimonios', 'fr-testimonios' ),
		'not_found'          => __( 'No se han encontrado testimonios', 'fr-testimonios' ),
		'not_found_in_trash' => __( 'No hay testimonios en la papelera', 'fr-testimonios' ),
		'menu_name'          => __( 'Testimonios', 'fr-testimonios' ),
	];

	$args = [
		'labels'             => $labels,
		'public'             => true,
		'show_in_rest'       => true, // Editor de bloques + REST API
		'menu_icon'          => 'dashicons-groups',
		'menu_position'      => 20,
		'supports'           => [ 'title', 'editor', 'thumbnail' ], // Nombre, Testimonio, Foto
		'has_archive'        => true,
		'rewrite'            => [ 'slug' => 'testimonios' ],
		'map_meta_cap'       => true,
	];

	register_post_type( FR_TESTIMONIOS_CPT, $args );
}
add_action( 'init', 'fr_testimonios_register_cpt' );

/**
 * Registra los metacampos (Fecha y Firma) para el CPT.
 * Se exponen en REST y se sanitizan automáticamente.
 */
function fr_testimonios_register_meta() {

	$base = [
		'object_subtype'   => FR_TESTIMONIOS_CPT,
		'type'             => 'string',
		'single'           => true,
		'show_in_rest'     => [
			'schema' => [
				'type' => 'string',
			],
		],
		'auth_callback'    => function() {
			return current_user_can( 'edit_posts' );
		},
		'sanitize_callback' => 'sanitize_text_field',
	];

	register_post_meta( FR_TESTIMONIOS_CPT, '_fr_fecha', $base ); // string
	register_post_meta( FR_TESTIMONIOS_CPT, '_fr_firma', $base ); // string
}
add_action( 'init', 'fr_testimonios_register_meta' );

/**
 * Metabox con los campos "Fecha" y "Firma".
 */
function fr_testimonios_add_metabox() {
	add_meta_box(
		'fr_testimonios_detalles',
		__( 'Detalles del testimonio', 'fr-testimonios' ),
		'fr_testimonios_render_metabox',
		FR_TESTIMONIOS_CPT,
		'normal',
		'high'
	);
}
add_action( 'add_meta_boxes', 'fr_testimonios_add_metabox' );

/**
 * Render de la metabox.
 */
function fr_testimonios_render_metabox( $post ) {

	wp_nonce_field( 'fr_testimonios_save', 'fr_testimonios_nonce' );

	$fecha = get_post_meta( $post->ID, '_fr_fecha', true );
	$firma = get_post_meta( $post->ID, '_fr_firma', true );

	?>
	<p>
		<label for="fr_fecha"><strong><?php _e( 'Fechas', 'fr-testimonios' ); ?></strong></label><br>
		<input type="text" id="fr_fecha" name="fr_fecha" class="widefat" value="<?php echo esc_attr( $fecha ); ?>" placeholder="<?php esc_attr_e( '27/10/1952 – 05/10/2024', 'fr-testimonios' ); ?>">
	</p>
	<p>
		<label for="fr_firma"><strong><?php _e( 'Firma', 'fr-testimonios' ); ?></strong></label><br>
		<input type="text" id="fr_firma" name="fr_firma" class="widefat" value="<?php echo esc_attr( $firma ); ?>">
	</p>
	<?php
}

/**
 * Guardado seguro de los metacampos.
 */
function fr_testimonios_save_metabox( $post_id ) {

	// Nonce.
	if ( ! isset( $_POST['fr_testimonios_nonce'] ) || ! wp_verify_nonce( $_POST['fr_testimonios_nonce'], 'fr_testimonios_save' ) ) {
		return;
	}

	// Autosave.
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}

	// Permisos.
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	// Sanitización y guardado (ambos string).
	if ( isset( $_POST['fr_fecha'] ) ) {
		update_post_meta( $post_id, '_fr_fecha', sanitize_text_field( wp_unslash( $_POST['fr_fecha'] ) ) );
	}

	if ( isset( $_POST['fr_firma'] ) ) {
		update_post_meta( $post_id, '_fr_firma', sanitize_text_field( wp_unslash( $_POST['fr_firma'] ) ) );
	}
}
add_action( 'save_post_' . FR_TESTIMONIOS_CPT, 'fr_testimonios_save_metabox' );

/**
 * Helpers de lectura (opcional, por conveniencia en plantillas).
 */
function fr_testimonios_get_fecha( $post_id = null ) {
	$post_id = $post_id ?: get_the_ID();
	return get_post_meta( $post_id, '_fr_fecha', true );
}

function fr_testimonios_get_firma( $post_id = null ) {
	$post_id = $post_id ?: get_the_ID();
	return get_post_meta( $post_id, '_fr_firma', true );
}
