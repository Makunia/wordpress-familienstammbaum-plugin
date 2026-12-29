<?php
/**
 * Plugin Name:       Familienstammbaum
 * Description:       Interactive family tree with portrait pedigree and descendant views, editing right in the tree, photos, a per-person archive for pictures and records, privacy for living persons and GEDCOM import/export. Embed it with the [familienstammbaum] shortcode.
 * Version:           1.4.1
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Plugin URI:        https://github.com/Makunia/wordpress-familienstammbaum-plugin
 * Author:            Makunia
 * Author URI:        https://github.com/Makunia
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       familienstammbaum
 * Domain Path:       /languages
 *
 * Copyright (C) 2026 Makunia
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 2 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License for more details (file LICENSE).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'FST_VERSION', '1.4.1' );
define( 'FST_FILE', __FILE__ );
define( 'FST_DIR', plugin_dir_path( __FILE__ ) );
define( 'FST_URL', plugin_dir_url( __FILE__ ) );

require_once FST_DIR . 'includes/class-fst-i18n.php';
require_once FST_DIR . 'includes/class-fst-db.php';
require_once FST_DIR . 'includes/class-fst-rest.php';
require_once FST_DIR . 'includes/class-fst-gedcom.php';
require_once FST_DIR . 'includes/class-fst-assets.php';
require_once FST_DIR . 'includes/class-fst-admin.php';
require_once FST_DIR . 'includes/class-fst-shortcode.php';

/**
 * Standard-Einstellungen.
 */
function fst_default_settings() {
	return array(
		'public_view'         => 1, // Stammbaum für Besucher ohne Anmeldung sichtbar.
		'hide_living'         => 1, // Lebende Personen für Besucher ohne Berechtigung anonymisieren.
		'living_roles'        => array(), // Zusätzliche Rollen, die lebende Personen vollständig sehen (Bearbeiter immer).
		'living_show_name'    => 0, // Trotz Anonymisierung den Namen lebender Personen zeigen.
		'living_show_birth'   => 0, // Trotz Anonymisierung das Geburtsdatum lebender Personen zeigen.
		'default_root'        => 0, // Startperson.
		'generations'         => 4, // Standard-Generationen in der Ansicht.
		'frontend_edit'       => 1, // Bearbeitung im Frontend für berechtigte Benutzer.
		'delete_on_uninstall' => 0, // Daten beim Löschen des Plugins entfernen.
	);
}

/**
 * Einstellungen lesen.
 *
 * @param string|null $key Einzelner Schlüssel oder null für alle.
 * @return mixed
 */
function fst_settings( $key = null ) {
	$s = wp_parse_args( (array) get_option( 'fst_settings', array() ), fst_default_settings() );
	if ( null === $key ) {
		return $s;
	}
	return isset( $s[ $key ] ) ? $s[ $key ] : null;
}

register_activation_hook( __FILE__, array( 'FST_DB', 'activate' ) );

add_action(
	'init',
	function () {
		// Loads the translations shipped in /languages (installs from GitHub or ZIP).
		// phpcs:ignore PluginCheck.CodeAnalysis.DiscouragedFunctions.load_plugin_textdomainFound
		load_plugin_textdomain( 'familienstammbaum', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
	},
	0
);

add_action(
	'plugins_loaded',
	function () {
		FST_DB::maybe_upgrade();
		FST_REST::init();
		FST_Assets::init();
		FST_Admin::init();
		FST_Shortcode::init();
	}
);

add_filter(
	'plugin_action_links_' . plugin_basename( __FILE__ ),
	function ( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=fst-tree' ) ) . '">' . esc_html__( 'Open family tree', 'familienstammbaum' ) . '</a>' );
		return $links;
	}
);
