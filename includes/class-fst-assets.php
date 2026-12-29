<?php
/**
 * Skripte/Styles der Stammbaum-App und Ausgabe des App-Containers.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class FST_Assets {

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
	}

	/** HTML that render_app() may output, for wp_kses(). */
	public static function allowed_html() {
		return array(
			'div'      => array(
				'class'       => true,
				'style'       => true,
				'data-config' => true,
			),
			'noscript' => array(),
		);
	}

	public static function register() {
		wp_register_style( 'fst-tree', FST_URL . 'assets/css/tree.css', array(), FST_VERSION );
		wp_register_script( 'fst-tree', FST_URL . 'assets/js/tree.js', array(), FST_VERSION, true );
	}

	/**
	 * Gibt den Container der App aus und lädt die benötigten Dateien.
	 *
	 * @param array $args root, generations, height, editable.
	 * @return string HTML.
	 */
	public static function render_app( $args ) {
		if ( ! wp_script_is( 'fst-tree', 'registered' ) ) {
			self::register();
		}
		$editable = ! empty( $args['editable'] ) && current_user_can( 'fst_edit_tree' );
		if ( $editable && current_user_can( 'upload_files' ) ) {
			wp_enqueue_media();
		}
		wp_enqueue_style( 'fst-tree' );
		wp_enqueue_script( 'fst-tree' );

		static $localized = false;
		if ( ! $localized ) {
			$localized = true;
			wp_localize_script(
				'fst-tree',
				'FST_GLOBAL',
				array(
					'restUrl'  => esc_url_raw( rest_url( FST_REST::NS . '/' ) ),
					'nonce'    => wp_create_nonce( 'wp_rest' ),
					'canMedia' => current_user_can( 'upload_files' ),
					'docTypes' => FST_DB::doc_types(),
					'i18n'     => FST_I18n::js_strings(),
				)
			);
		}

		$root = (int) ( isset( $args['root'] ) ? $args['root'] : 0 );
		if ( ! $root || ! FST_DB::get_person( $root ) ) {
			$root = (int) fst_settings( 'default_root' );
			if ( ! $root || ! FST_DB::get_person( $root ) ) {
				$root = FST_DB::first_person_id();
			}
		}

		$config = array(
			'rootId'      => $root,
			'generations' => max( 2, min( 7, (int) ( ! empty( $args['generations'] ) ? $args['generations'] : fst_settings( 'generations' ) ) ) ),
			'editable'    => $editable,
			'view'        => ( isset( $args['view'] ) && 'descendants' === $args['view'] ) ? 'descendants' : 'pedigree',
		);
		$height = isset( $args['height'] ) && preg_match( '/^\d+(px|vh|%|em|rem)?$/', $args['height'] ) ? $args['height'] : '720px';
		if ( ctype_digit( $height ) ) {
			$height .= 'px';
		}

		return sprintf(
			'<div class="fst-root" style="height:%s" data-config="%s"><noscript>%s</noscript></div>',
			esc_attr( $height ),
			esc_attr( wp_json_encode( $config ) ),
			esc_html__( 'The family tree requires JavaScript.', 'familienstammbaum' )
		);
	}
}
