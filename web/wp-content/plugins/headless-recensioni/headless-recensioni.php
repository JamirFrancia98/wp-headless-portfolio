<?php
/**
 * Plugin Name: Headless Recensioni
 * Description: Gestisce la tabella custom delle recensioni collegate ai post.
 * Version: 1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Sicurezza: blocca accesso diretto al file.
}

function headless_recensioni_create_table() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'recensioni';
    $charset_collate = $wpdb->get_charset_collate();
    
    $sql = "CREATE TABLE {$table_name} (
    id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
    user_id bigint(20) unsigned NOT NULL,
    post_id bigint(20) unsigned NOT NULL,
    rating int(11) NOT NULL,
    content text NOT NULL, 
    created_at datetime NOT NULL,
    PRIMARY KEY  (id),
    KEY post_id (post_id),
    KEY user_id (user_id)){$charset_collate};";

    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    dbDelta( $sql );
}
register_activation_hook( __FILE__, 'headless_recensioni_create_table' );