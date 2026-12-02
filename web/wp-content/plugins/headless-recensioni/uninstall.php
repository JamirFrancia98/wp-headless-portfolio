<?php
/**
 * Pulizia alla disinstallazione: rimuove tabella e opzione.
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;

$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}recensioni" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
delete_option( 'headless_recensioni_db_version' );
