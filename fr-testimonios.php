<?php
/**
 * Plugin Name: Testimonios
 * Description: Gestiona los testimonios de la web
 * Version:     1.0.0
 * Author:      Noemí Armengod
 * Text Domain: fr-testimonios
 * Domain Path: /languages
 */

if ( ! defined( 'ABSPATH' ) ) exit; // Seguridad

// --- Constantes del plugin ---
define( 'FR_TESTIMONIOS_VERSION', '1.3.0' );
define( 'FR_TESTIMONIOS_FILE',    __FILE__ );
define( 'FR_TESTIMONIOS_DIR',     plugin_dir_path( __FILE__ ) );
define( 'FR_TESTIMONIOS_URL',     plugin_dir_url( __FILE__ ) );

// --- Cargar traducciones ---
add_action( 'init', function() {
	load_plugin_textdomain( 'fr-testimonios', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
} );

// --- Cargar lógica principal ---
require_once FR_TESTIMONIOS_DIR . 'includes/cpt-testimonios.php';
require_once FR_TESTIMONIOS_DIR . 'shortcodes/grid-testimonios.php';
require_once FR_TESTIMONIOS_DIR . 'shortcodes/carousel-testimonios.php'; 

// --- Hooks de activación/desactivación (opcional, útil para flush de rewrites) ---
register_activation_hook( __FILE__, function() {
	// Si en "includes/cpt-testimonios.php" defines una función de registro del CPT,
	// puedes invocarla aquí para asegurar las reglas antes del flush.
	if ( function_exists( 'fr_testimonios_register_cpt' ) ) {
		fr_testimonios_register_cpt();
	}
	flush_rewrite_rules();
} );

register_deactivation_hook( __FILE__, function() {
	flush_rewrite_rules();
} );
