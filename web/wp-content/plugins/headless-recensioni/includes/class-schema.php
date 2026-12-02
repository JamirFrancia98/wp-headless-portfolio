<?php
/**
 * Schema della tabella {prefix}recensioni.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Headless_Recensioni_Schema {

	public const OPTION_VERSION = 'headless_recensioni_db_version';

	public static function table_name(): string {
		global $wpdb;
		return $wpdb->prefix . 'recensioni';
	}

	/**
	 * Crea o aggiorna la tabella.
	 *
	 * Note su dbDelta: due spazi dopo PRIMARY KEY, una colonna per riga.
	 * UNIQUE (user_id, post_id): un utente può recensire un prodotto una sola volta.
	 */
	public static function install(): void {
		global $wpdb;

		$table_name      = self::table_name();
		$charset_collate = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE {$table_name} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			user_id bigint(20) unsigned NOT NULL,
			post_id bigint(20) unsigned NOT NULL,
			rating tinyint(1) unsigned NOT NULL,
			content text NOT NULL,
			created_at datetime NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY user_post (user_id,post_id),
			KEY post_id (post_id)
		) {$charset_collate};";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );

		update_option( self::OPTION_VERSION, HEADLESS_RECENSIONI_VERSION, false );
	}

	public static function maybe_upgrade(): void {
		if ( get_option( self::OPTION_VERSION ) !== HEADLESS_RECENSIONI_VERSION ) {
			self::install();
		}
	}
}
