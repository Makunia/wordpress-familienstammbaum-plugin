<?php
/**
 * Shortcode [familienstammbaum person="12" generationen="4" ansicht="vorfahren|nachkommen" hoehe="720px"]
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class FST_Shortcode {

	public static function init() {
		add_shortcode( 'familienstammbaum', array( __CLASS__, 'render' ) );
		add_shortcode( 'stammbaum', array( __CLASS__, 'render' ) );
	}

	public static function render( $atts ) {
		$a = shortcode_atts(
			array(
				'person'       => 0,
				'generationen' => 0,
				'ansicht'      => 'vorfahren',
				'hoehe'        => '720px',
				'bearbeiten'   => '',
			),
			$atts,
			'familienstammbaum'
		);

		if ( ! FST_REST::can_view() ) {
			return '<div class="fst-notice">Der Stammbaum ist nur für angemeldete Mitglieder sichtbar. <a href="' . esc_url( wp_login_url( get_permalink() ) ) . '">Anmelden</a></div>';
		}

		$editable = (bool) fst_settings( 'frontend_edit' );
		if ( 'nein' === strtolower( (string) $a['bearbeiten'] ) ) {
			$editable = false;
		}

		return FST_Assets::render_app(
			array(
				'root'        => (int) $a['person'],
				'generations' => (int) $a['generationen'],
				'view'        => in_array( strtolower( $a['ansicht'] ), array( 'nachkommen', 'descendants' ), true ) ? 'descendants' : 'pedigree',
				'height'      => (string) $a['hoehe'],
				'editable'    => $editable,
			)
		);
	}
}
