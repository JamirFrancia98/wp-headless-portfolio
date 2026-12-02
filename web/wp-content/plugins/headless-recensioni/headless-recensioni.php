<?php
/**
 * Plugin Name: Headless Recensioni
 * Description: Recensioni dei prodotti in una tabella custom, esposte via REST API per il frontend headless (Next.js).
 * Version: 1.1.0
 * Requires PHP: 8.1
 * Author: Jamir Francia
 * License: MIT
 * Text Domain: headless-recensioni
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Sicurezza: blocca accesso diretto al file.
}

define( 'HEADLESS_RECENSIONI_VERSION', '1.1.0' );
define( 'HEADLESS_RECENSIONI_DIR', plugin_dir_path( __FILE__ ) );

require_once HEADLESS_RECENSIONI_DIR . 'includes/class-schema.php';
require_once HEADLESS_RECENSIONI_DIR . 'includes/class-repository.php';
require_once HEADLESS_RECENSIONI_DIR . 'includes/class-rest-controller.php';

// Crea la tabella all'attivazione del plugin.
register_activation_hook( __FILE__, array( 'Headless_Recensioni_Schema', 'install' ) );

// Aggiorna lo schema quando cambia la versione del plugin (dbDelta è idempotente).
add_action( 'plugins_loaded', array( 'Headless_Recensioni_Schema', 'maybe_upgrade' ) );

// Registra le rotte REST: /wp-json/headless/v1/...
add_action(
	'rest_api_init',
	static function () {
		$controller = new Headless_Recensioni_REST_Controller( new Headless_Recensioni_Repository() );
		$controller->register_routes();
	}
);
