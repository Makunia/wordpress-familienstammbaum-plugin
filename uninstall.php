<?php
/**
 * Wird beim Löschen des Plugins ausgeführt. Daten werden nur entfernt,
 * wenn dies in den Einstellungen ausdrücklich aktiviert wurde.
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$fst_settings = (array) get_option( 'fst_settings', array() );

foreach ( array( 'administrator', 'editor' ) as $fst_role_name ) {
	$fst_role = get_role( $fst_role_name );
	if ( $fst_role ) {
		$fst_role->remove_cap( 'fst_edit_tree' );
	}
}

if ( ! empty( $fst_settings['delete_on_uninstall'] ) ) {
	global $wpdb;
	foreach ( array( 'media', 'children', 'families', 'persons' ) as $fst_table ) {
		$wpdb->query( 'DROP TABLE IF EXISTS ' . $wpdb->prefix . 'fst_' . $fst_table ); // phpcs:ignore
	}
	delete_option( 'fst_settings' );
	delete_option( 'fst_db_version' );
}
