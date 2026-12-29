<?php
/**
 * Wird beim Löschen des Plugins ausgeführt. Daten werden nur entfernt,
 * wenn dies in den Einstellungen ausdrücklich aktiviert wurde.
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$famst_settings = (array) get_option( 'famst_settings', array() );

foreach ( array( 'administrator', 'editor' ) as $famst_role_name ) {
	$famst_role = get_role( $famst_role_name );
	if ( $famst_role ) {
		$famst_role->remove_cap( 'famst_edit_tree' );
	}
}

if ( ! empty( $famst_settings['delete_on_uninstall'] ) ) {
	global $wpdb;
	foreach ( array( 'media', 'children', 'families', 'persons' ) as $famst_table ) {
		$wpdb->query( 'DROP TABLE IF EXISTS ' . $wpdb->prefix . 'famst_' . $famst_table ); // phpcs:ignore
	}
	delete_option( 'famst_settings' );
	delete_option( 'famst_db_version' );
	delete_option( 'famst_legacy_done' );
}
