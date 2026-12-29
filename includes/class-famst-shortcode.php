<?php
/**
 * Shortcode [sippora person="12" generations="4" view="ancestors|descendants" height="720px" edit="no"]
 * German attribute names (generationen, ansicht, hoehe, bearbeiten) and values (vorfahren, nachkommen, nein) work as well.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class FAMST_Shortcode {

	public static function init() {
		add_shortcode( 'sippora', array( __CLASS__, 'render' ) );
		// Older names, kept for existing pages – only if no other plugin uses them.
		foreach ( array( 'familienstammbaum', 'stammbaum' ) as $tag ) {
			if ( ! shortcode_exists( $tag ) ) {
				add_shortcode( $tag, array( __CLASS__, 'render' ) );
			}
		}
	}

	public static function render( $atts ) {
		$atts = (array) $atts;
		// German aliases.
		$aliases = array(
			'generationen' => 'generations',
			'ansicht'      => 'view',
			'hoehe'        => 'height',
			'bearbeiten'   => 'edit',
		);
		foreach ( $aliases as $de => $en ) {
			if ( isset( $atts[ $de ] ) && ! isset( $atts[ $en ] ) ) {
				$atts[ $en ] = $atts[ $de ];
			}
		}
		$a = shortcode_atts(
			array(
				'person'      => 0,
				'generations' => 0,
				'view'        => 'ancestors',
				'height'      => '720px',
				'edit'        => '',
			),
			$atts,
			'sippora'
		);

		if ( ! FAMST_REST::can_view() ) {
			return '<div class="famst-notice">' . esc_html__( 'The family tree is only visible to logged-in members.', 'sippora-genealogy-tree' ) .
				' <a href="' . esc_url( wp_login_url( get_permalink() ) ) . '">' . esc_html__( 'Log in', 'sippora-genealogy-tree' ) . '</a></div>';
		}

		$editable = (bool) famst_settings( 'frontend_edit' );
		if ( in_array( strtolower( (string) $a['edit'] ), array( 'no', 'nein', 'false', '0' ), true ) ) {
			$editable = false;
		}

		return FAMST_Assets::render_app(
			array(
				'root'        => (int) $a['person'],
				'generations' => (int) $a['generations'],
				'view'        => in_array( strtolower( (string) $a['view'] ), array( 'nachkommen', 'descendants' ), true ) ? 'descendants' : 'pedigree',
				'height'      => (string) $a['height'],
				'editable'    => $editable,
			)
		);
	}
}
