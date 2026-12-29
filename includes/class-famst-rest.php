<?php
/**
 * REST-API (Namespace famst/v1) für die interaktive Stammbaum-Ansicht.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class FAMST_REST {

	const NS = 'famst/v1';

	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
	}

	/* ------------------------------------------------------------------ */
	/* Berechtigungen                                                      */
	/* ------------------------------------------------------------------ */

	public static function can_view() {
		return (bool) famst_settings( 'public_view' ) || is_user_logged_in();
	}

	public static function can_edit() {
		return current_user_can( 'famst_edit_tree' );
	}

	/**
	 * Darf der aktuelle Benutzer lebende Personen vollständig sehen?
	 * Immer: Benutzer mit Bearbeitungsrecht. Sonst nur die in den Einstellungen freigegebenen Rollen.
	 */
	public static function can_see_living() {
		static $cache = array();
		$uid = get_current_user_id();
		if ( ! isset( $cache[ $uid ] ) ) {
			if ( self::can_edit() ) {
				$cache[ $uid ] = true;
			} elseif ( ! $uid ) {
				$cache[ $uid ] = false;
			} else {
				$allowed       = (array) famst_settings( 'living_roles' );
				$roles         = (array) wp_get_current_user()->roles;
				$cache[ $uid ] = (bool) array_intersect( $allowed, $roles );
			}
		}
		return $cache[ $uid ];
	}

	public static function is_private( $p ) {
		if ( ! $p || empty( $p['living'] ) || ! famst_settings( 'hide_living' ) ) {
			return false;
		}
		return ! self::can_see_living();
	}

	/* ------------------------------------------------------------------ */
	/* Routen                                                              */
	/* ------------------------------------------------------------------ */

	public static function routes() {
		$view = array( __CLASS__, 'can_view' );
		$edit = array( __CLASS__, 'can_edit' );
		$id   = array(
			'id' => array(
				'validate_callback' => function ( $v ) {
					return is_numeric( $v ) && (int) $v > 0;
				},
			),
		);

		register_rest_route(
			self::NS,
			'/tree/(?P<id>\d+)',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'get_tree' ),
				'permission_callback' => $view,
				'args'                => $id,
			)
		);
		register_rest_route(
			self::NS,
			'/descendants/(?P<id>\d+)',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'get_descendants' ),
				'permission_callback' => $view,
				'args'                => $id,
			)
		);
		register_rest_route(
			self::NS,
			'/persons',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( __CLASS__, 'list_persons' ),
					'permission_callback' => $view,
				),
				array(
					'methods'             => 'POST',
					'callback'            => array( __CLASS__, 'create_person' ),
					'permission_callback' => $edit,
				),
			)
		);
		register_rest_route(
			self::NS,
			'/persons/(?P<id>\d+)',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( __CLASS__, 'get_person' ),
					'permission_callback' => $view,
					'args'                => $id,
				),
				array(
					'methods'             => 'POST, PUT, PATCH',
					'callback'            => array( __CLASS__, 'update_person' ),
					'permission_callback' => $edit,
					'args'                => $id,
				),
				array(
					'methods'             => 'DELETE',
					'callback'            => array( __CLASS__, 'delete_person' ),
					'permission_callback' => $edit,
					'args'                => $id,
				),
			)
		);
		register_rest_route(
			self::NS,
			'/persons/(?P<id>\d+)/relations',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'add_relation' ),
				'permission_callback' => $edit,
				'args'                => $id,
			)
		);
		register_rest_route(
			self::NS,
			'/persons/(?P<id>\d+)/unlink',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'remove_relation' ),
				'permission_callback' => $edit,
				'args'                => $id,
			)
		);
		register_rest_route(
			self::NS,
			'/families/(?P<id>\d+)',
			array(
				'methods'             => 'POST, PUT, PATCH',
				'callback'            => array( __CLASS__, 'update_family' ),
				'permission_callback' => $edit,
				'args'                => $id,
			)
		);
		register_rest_route(
			self::NS,
			'/persons/(?P<id>\d+)/archive',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'add_archive' ),
				'permission_callback' => $edit,
				'args'                => $id,
			)
		);
		register_rest_route(
			self::NS,
			'/archive/(?P<id>\d+)',
			array(
				array(
					'methods'             => 'POST, PUT, PATCH',
					'callback'            => array( __CLASS__, 'update_archive' ),
					'permission_callback' => $edit,
					'args'                => $id,
				),
				array(
					'methods'             => 'DELETE',
					'callback'            => array( __CLASS__, 'delete_archive' ),
					'permission_callback' => $edit,
					'args'                => $id,
				),
			)
		);
	}

	/* ------------------------------------------------------------------ */
	/* Formatierung                                                        */
	/* ------------------------------------------------------------------ */

	public static function year( $s ) {
		return preg_match( '/(\d{4})/', (string) $s, $m ) ? $m[1] : '';
	}

	public static function lifespan( $p ) {
		$b = self::year( $p['birth_date'] );
		$d = self::year( $p['death_date'] );
		if ( ! empty( $p['living'] ) ) {
			return $b ? $b . '–' . __( 'Living', 'sippora-genealogy-tree' ) : __( 'Living', 'sippora-genealogy-tree' );
		}
		if ( ! $b && ! $d ) {
			return ( $p['death_date'] || $p['death_place'] ) ? __( 'Deceased', 'sippora-genealogy-tree' ) : '';
		}
		return ( $b ? $b : '?' ) . '–' . ( $d ? $d : '?' );
	}

	public static function photo_url( $photo_id, $size = 'thumbnail' ) {
		if ( ! $photo_id ) {
			return '';
		}
		$url = wp_get_attachment_image_url( (int) $photo_id, $size );
		return $url ? $url : '';
	}

	/** Kompakte Darstellung einer Person für Karten. */
	public static function summary( $p ) {
		if ( ! $p ) {
			return null;
		}
		$id = (int) $p['id'];
		if ( self::is_private( $p ) ) {
			$show_name  = (bool) famst_settings( 'living_show_name' );
			$show_birth = (bool) famst_settings( 'living_show_birth' ) && '' !== trim( (string) $p['birth_date'] );
			$name       = $show_name ? trim( $p['given_name'] . ' ' . $p['surname'] ) : '';
			$year       = $show_birth ? self::year( $p['birth_date'] ) : '';
			return array(
				'id'          => $id,
				'private'     => true,
				'name_hidden' => ! $show_name,
				'given_name'  => $show_name ? $p['given_name'] : __( 'Living person', 'sippora-genealogy-tree' ),
				'surname'     => $show_name ? $p['surname'] : '',
				'birth_name'  => $show_name ? $p['birth_name'] : '',
				'name'        => $name ? $name : __( 'Living person', 'sippora-genealogy-tree' ),
				'sex'         => $p['sex'],
				'birth_date'  => $show_birth ? $p['birth_date'] : '',
				'lifespan'    => $year ? $year . '–' . __( 'Living', 'sippora-genealogy-tree' ) : __( 'Living', 'sippora-genealogy-tree' ),
				'living'      => true,
				'photo'       => '',
			);
		}
		return array(
			'id'          => $id,
			'private'     => false,
			'given_name'  => $p['given_name'],
			'surname'     => $p['surname'],
			'name'        => trim( $p['given_name'] . ' ' . $p['surname'] ),
			'sex'         => $p['sex'],
			'birth_date'  => $p['birth_date'],
			'birth_place' => $p['birth_place'],
			'death_date'  => $p['death_date'],
			'death_place' => $p['death_place'],
			'living'      => (bool) $p['living'],
			'lifespan'    => self::lifespan( $p ),
			'photo'       => self::photo_url( $p['photo_id'] ),
			'archive_count' => FAMST_DB::count_media( $id ),
		);
	}

	public static function summary_by_id( $id ) {
		return $id ? self::summary( FAMST_DB::get_person( $id ) ) : null;
	}

	/** Ausführliche Darstellung inkl. Beziehungen. */
	public static function detail( $p ) {
		$out = self::summary( $p );
		if ( ! $out['private'] ) {
			$out['birth_name']  = $p['birth_name'];
			$out['occupation']  = $p['occupation'];
			$out['notes']       = (string) $p['notes'];
			$out['photo_id']    = (int) $p['photo_id'];
			$out['photo_large'] = self::photo_url( $p['photo_id'], 'medium' );
		}
		$id = (int) $p['id'];

		list( $fa, $mo, $pfid ) = FAMST_DB::get_parents( $id );
		$out['parent_family_id'] = $pfid;
		$out['father']           = self::summary_by_id( $fa );
		$out['mother']           = self::summary_by_id( $mo );

		$siblings = array();
		if ( $pfid ) {
			foreach ( FAMST_DB::get_children_ids( $pfid ) as $sid ) {
				if ( $sid !== $id ) {
					$siblings[] = self::summary_by_id( $sid );
				}
			}
		}
		$out['siblings'] = array_values( array_filter( $siblings ) );

		$families = array();
		foreach ( FAMST_DB::get_partner_families( $id ) as $fam ) {
			$spouse_id = ( (int) $fam['partner1_id'] === $id ) ? (int) $fam['partner2_id'] : (int) $fam['partner1_id'];
			$children  = array();
			foreach ( FAMST_DB::get_children_ids( (int) $fam['id'] ) as $cid ) {
				$children[] = self::summary_by_id( $cid );
			}
			$families[] = array(
				'id'             => (int) $fam['id'],
				'spouse'         => self::summary_by_id( $spouse_id ),
				'marriage_date'  => $out['private'] ? '' : $fam['marriage_date'],
				'marriage_place' => $out['private'] ? '' : $fam['marriage_place'],
				'children'       => array_values( array_filter( $children ) ),
			);
		}
		$out['families'] = $families;
		$out['archive']  = $out['private'] ? array() : self::archive( $id );
		return $out;
	}

	/* ------------------------------------------------------------------ */
	/* Lesen                                                               */
	/* ------------------------------------------------------------------ */

	protected static function generations( $req, $default = 4 ) {
		$g = (int) $req->get_param( 'generations' );
		if ( $g <= 0 ) {
			$g = (int) famst_settings( 'generations' );
		}
		if ( $g <= 0 ) {
			$g = $default;
		}
		return max( 2, min( 7, $g ) );
	}

	protected static function build_ancestors( $id, $gen, $max ) {
		$p = FAMST_DB::get_person( $id );
		if ( ! $p ) {
			return null;
		}
		$node                    = self::summary( $p );
		list( $fa, $mo, $fid )   = FAMST_DB::get_parents( $id );
		$node['parent_family_id'] = $fid;
		$node['father_id']        = $fa;
		$node['mother_id']        = $mo;
		$node['has_parents']      = (bool) ( $fa || $mo );
		if ( $gen < $max - 1 ) {
			$node['father'] = $fa ? self::build_ancestors( $fa, $gen + 1, $max ) : null;
			$node['mother'] = $mo ? self::build_ancestors( $mo, $gen + 1, $max ) : null;
		}
		return $node;
	}

	public static function get_tree( WP_REST_Request $req ) {
		$id = (int) $req['id'];
		if ( ! FAMST_DB::get_person( $id ) ) {
			return new WP_Error( 'famst_not_found', __( 'Person not found.', 'sippora-genealogy-tree' ), array( 'status' => 404 ) );
		}
		$max  = self::generations( $req );
		$root = self::build_ancestors( $id, 0, $max );

		$children = array();
		$spouses  = array();
		foreach ( FAMST_DB::get_partner_families( $id ) as $fam ) {
			$spouse_id = ( (int) $fam['partner1_id'] === $id ) ? (int) $fam['partner2_id'] : (int) $fam['partner1_id'];
			if ( $spouse_id ) {
				$spouses[] = self::summary_by_id( $spouse_id );
			}
			foreach ( FAMST_DB::get_children_ids( (int) $fam['id'] ) as $cid ) {
				$children[] = self::summary_by_id( $cid );
			}
		}

		return rest_ensure_response(
			array(
				'root'        => $root,
				'generations' => $max,
				'spouses'     => array_values( array_filter( $spouses ) ),
				'children'    => array_values( array_filter( $children ) ),
			)
		);
	}

	protected static function build_descendants( $id, $gen, $max, &$count ) {
		$p = FAMST_DB::get_person( $id );
		if ( ! $p ) {
			return null;
		}
		$count++;
		$node             = self::summary( $p );
		$node['families'] = array();
		foreach ( FAMST_DB::get_partner_families( $id ) as $fam ) {
			$spouse_id = ( (int) $fam['partner1_id'] === (int) $id ) ? (int) $fam['partner2_id'] : (int) $fam['partner1_id'];
			$kids      = FAMST_DB::get_children_ids( (int) $fam['id'] );
			$children  = array();
			if ( $gen < $max - 1 && $count < 1500 ) {
				foreach ( $kids as $cid ) {
					$c = self::build_descendants( $cid, $gen + 1, $max, $count );
					if ( $c ) {
						$children[] = $c;
					}
				}
			}
			$node['families'][] = array(
				'id'          => (int) $fam['id'],
				'spouse'      => self::summary_by_id( $spouse_id ),
				'child_count' => count( $kids ),
				'children'    => $children,
			);
		}
		return $node;
	}

	public static function get_descendants( WP_REST_Request $req ) {
		$id = (int) $req['id'];
		if ( ! FAMST_DB::get_person( $id ) ) {
			return new WP_Error( 'famst_not_found', __( 'Person not found.', 'sippora-genealogy-tree' ), array( 'status' => 404 ) );
		}
		$count = 0;
		return rest_ensure_response(
			array(
				'root'        => self::build_descendants( $id, 0, self::generations( $req, 3 ), $count ),
				'generations' => self::generations( $req, 3 ),
			)
		);
	}

	public static function list_persons( WP_REST_Request $req ) {
		$per  = max( 1, min( 100, (int) ( $req->get_param( 'per_page' ) ? $req->get_param( 'per_page' ) : 20 ) ) );
		$page = max( 1, (int) $req->get_param( 'page' ) );
		$res  = FAMST_DB::search_persons( (string) $req->get_param( 'search' ), $per, ( $page - 1 ) * $per );
		$items = array();
		foreach ( $res['items'] as $p ) {
			$s = self::summary( $p );
			// Anonymisierte Personen tauchen in der Suche nicht auf.
			if ( $s['private'] && $s['name_hidden'] ) {
				$res['total']--;
				continue;
			}
			$items[] = $s;
		}
		return rest_ensure_response(
			array(
				'total' => $res['total'],
				'items' => $items,
			)
		);
	}

	public static function get_person( WP_REST_Request $req ) {
		$p = FAMST_DB::get_person( (int) $req['id'] );
		if ( ! $p ) {
			return new WP_Error( 'famst_not_found', __( 'Person not found.', 'sippora-genealogy-tree' ), array( 'status' => 404 ) );
		}
		return rest_ensure_response( self::detail( $p ) );
	}

	/* ------------------------------------------------------------------ */
	/* Schreiben                                                           */
	/* ------------------------------------------------------------------ */

	protected static function person_payload( $data, $partial = false ) {
		$data = is_array( $data ) ? $data : array();
		$names_given = array_key_exists( 'given_name', $data ) || array_key_exists( 'surname', $data );
		if ( ( ! $partial || $names_given ) && empty( $data['given_name'] ) && empty( $data['surname'] ) ) {
			return new WP_Error( 'famst_name', __( 'Please enter at least a given name or a surname.', 'sippora-genealogy-tree' ), array( 'status' => 400 ) );
		}
		return $data;
	}

	public static function create_person( WP_REST_Request $req ) {
		$data = self::person_payload( $req->get_json_params() );
		if ( is_wp_error( $data ) ) {
			return $data;
		}
		$id = FAMST_DB::create_person( $data );
		if ( ! $id ) {
			return new WP_Error( 'famst_db', __( 'The person could not be saved.', 'sippora-genealogy-tree' ), array( 'status' => 500 ) );
		}
		return rest_ensure_response( self::detail( FAMST_DB::get_person( $id ) ) );
	}

	public static function update_person( WP_REST_Request $req ) {
		$id = (int) $req['id'];
		if ( ! FAMST_DB::get_person( $id ) ) {
			return new WP_Error( 'famst_not_found', __( 'Person not found.', 'sippora-genealogy-tree' ), array( 'status' => 404 ) );
		}
		$data = self::person_payload( $req->get_json_params(), true );
		if ( is_wp_error( $data ) ) {
			return $data;
		}
		FAMST_DB::update_person( $id, $data );
		return rest_ensure_response( self::detail( FAMST_DB::get_person( $id ) ) );
	}

	public static function delete_person( WP_REST_Request $req ) {
		$id = (int) $req['id'];
		if ( ! FAMST_DB::get_person( $id ) ) {
			return new WP_Error( 'famst_not_found', __( 'Person not found.', 'sippora-genealogy-tree' ), array( 'status' => 404 ) );
		}
		FAMST_DB::delete_person( $id );
		return rest_ensure_response( array( 'deleted' => true ) );
	}

	/**
	 * Body: { type: father|mother|spouse|child, person_id?: int, person?: {...}, family_id?: int, marriage_date?, marriage_place? }
	 */
	public static function add_relation( WP_REST_Request $req ) {
		$anchor = (int) $req['id'];
		if ( ! FAMST_DB::get_person( $anchor ) ) {
			return new WP_Error( 'famst_not_found', __( 'Person not found.', 'sippora-genealogy-tree' ), array( 'status' => 404 ) );
		}
		$body = (array) $req->get_json_params();
		$type = isset( $body['type'] ) ? (string) $body['type'] : '';
		if ( ! in_array( $type, array( 'father', 'mother', 'spouse', 'child' ), true ) ) {
			return new WP_Error( 'famst_type', __( 'Unknown relationship type.', 'sippora-genealogy-tree' ), array( 'status' => 400 ) );
		}

		$created = false;
		$other   = isset( $body['person_id'] ) ? (int) $body['person_id'] : 0;
		if ( $other ) {
			if ( ! FAMST_DB::get_person( $other ) ) {
				return new WP_Error( 'famst_not_found', __( 'The selected person was not found.', 'sippora-genealogy-tree' ), array( 'status' => 404 ) );
			}
		} else {
			$pdata = self::person_payload( isset( $body['person'] ) ? $body['person'] : array() );
			if ( is_wp_error( $pdata ) ) {
				return $pdata;
			}
			$other   = FAMST_DB::create_person( $pdata );
			$created = true;
			if ( ! $other ) {
				return new WP_Error( 'famst_db', __( 'The person could not be saved.', 'sippora-genealogy-tree' ), array( 'status' => 500 ) );
			}
		}

		$extra = array(
			'marriage_date'  => isset( $body['marriage_date'] ) ? (string) $body['marriage_date'] : '',
			'marriage_place' => isset( $body['marriage_place'] ) ? (string) $body['marriage_place'] : '',
		);

		switch ( $type ) {
			case 'father':
			case 'mother':
				$res = FAMST_DB::add_parent( $anchor, $other, $type );
				break;
			case 'spouse':
				$res = FAMST_DB::add_spouse( $anchor, $other, $extra );
				break;
			default:
				$res = FAMST_DB::add_child( $anchor, $other, isset( $body['family_id'] ) ? (int) $body['family_id'] : 0 );
		}

		if ( is_wp_error( $res ) ) {
			if ( $created ) {
				FAMST_DB::delete_person( $other );
			}
			$res->add_data( array( 'status' => 400 ) );
			return $res;
		}

		return rest_ensure_response(
			array(
				'person_id' => $other,
				'anchor'    => self::detail( FAMST_DB::get_person( $anchor ) ),
			)
		);
	}

	/**
	 * Body: { type: parents|father|mother|spouse|child, other_id?: int }
	 */
	public static function remove_relation( WP_REST_Request $req ) {
		$id    = (int) $req['id'];
		$body  = (array) $req->get_json_params();
		$type  = isset( $body['type'] ) ? (string) $body['type'] : '';
		$other = isset( $body['other_id'] ) ? (int) $body['other_id'] : 0;

		switch ( $type ) {
			case 'parents':
				$res = FAMST_DB::remove_parents( $id );
				break;
			case 'parent':
				$res = FAMST_DB::remove_parent( $id, $other );
				break;
			case 'spouse':
				$res = FAMST_DB::remove_spouse( $id, $other );
				break;
			case 'child':
				$res = FAMST_DB::remove_child( $id, $other );
				break;
			default:
				$res = new WP_Error( 'famst_type', __( 'Unknown relationship type.', 'sippora-genealogy-tree' ) );
		}
		if ( is_wp_error( $res ) ) {
			$res->add_data( array( 'status' => 400 ) );
			return $res;
		}
		return rest_ensure_response( self::detail( FAMST_DB::get_person( $id ) ) );
	}

	public static function update_family( WP_REST_Request $req ) {
		$fid = (int) $req['id'];
		if ( ! FAMST_DB::get_family( $fid ) ) {
			return new WP_Error( 'famst_not_found', __( 'Family not found.', 'sippora-genealogy-tree' ), array( 'status' => 404 ) );
		}
		FAMST_DB::update_family( $fid, (array) $req->get_json_params() );
		return rest_ensure_response( array( 'updated' => true ) );
	}

	/* ------------------------------------------------------------------ */
	/* Archiv                                                              */
	/* ------------------------------------------------------------------ */

	public static function format_media( $row ) {
		$aid = (int) $row['attachment_id'];
		$url = wp_get_attachment_url( $aid );
		if ( ! $url ) {
			return null; // Datei wurde aus der Mediathek gelöscht.
		}
		$is_image = wp_attachment_is_image( $aid );
		$thumb    = wp_get_attachment_image_url( $aid, 'medium' );
		$large    = wp_get_attachment_image_url( $aid, 'large' );
		$types    = FAMST_DB::doc_types();
		$type     = isset( $types[ $row['doc_type'] ] ) ? $row['doc_type'] : 'other';
		$title    = '' !== $row['title'] ? $row['title'] : get_the_title( $aid );
		return array(
			'id'          => (int) $row['id'],
			'attachment'  => $aid,
			'doc_type'    => $type,
			'type_label'  => $types[ $type ],
			'title'       => (string) $title,
			'own_title'   => (string) $row['title'],
			'doc_date'    => (string) $row['doc_date'],
			'description' => (string) $row['description'],
			'is_image'    => (bool) $is_image,
			'mime'        => (string) get_post_mime_type( $aid ),
			'thumb'       => $thumb ? $thumb : '',
			'large'       => $large ? $large : ( $is_image ? $url : '' ),
			'url'         => $url,
		);
	}

	public static function archive( $person_id ) {
		$out = array();
		foreach ( FAMST_DB::get_media( $person_id ) as $row ) {
			$m = self::format_media( $row );
			if ( $m ) {
				$out[] = $m;
			}
		}
		return $out;
	}

	/**
	 * Body: { items: [ { attachment_id, doc_type?, title?, doc_date?, description? } ] }
	 */
	public static function add_archive( WP_REST_Request $req ) {
		$pid = (int) $req['id'];
		if ( ! FAMST_DB::get_person( $pid ) ) {
			return new WP_Error( 'famst_not_found', __( 'Person not found.', 'sippora-genealogy-tree' ), array( 'status' => 404 ) );
		}
		$body  = (array) $req->get_json_params();
		$items = isset( $body['items'] ) && is_array( $body['items'] ) ? $body['items'] : array();
		if ( ! $items ) {
			return new WP_Error( 'famst_empty', __( 'No files selected.', 'sippora-genealogy-tree' ), array( 'status' => 400 ) );
		}
		foreach ( array_slice( $items, 0, 100 ) as $item ) {
			$item = (array) $item;
			$aid  = isset( $item['attachment_id'] ) ? (int) $item['attachment_id'] : 0;
			if ( ! $aid || ! current_user_can( 'read_post', $aid ) ) {
				continue;
			}
			$res = FAMST_DB::add_media( $pid, $aid, $item );
			if ( is_wp_error( $res ) ) {
				$res->add_data( array( 'status' => 400 ) );
				return $res;
			}
		}
		return rest_ensure_response( array( 'archive' => self::archive( $pid ) ) );
	}

	public static function update_archive( WP_REST_Request $req ) {
		$item = FAMST_DB::get_media_item( (int) $req['id'] );
		if ( ! $item ) {
			return new WP_Error( 'famst_not_found', __( 'Archive entry not found.', 'sippora-genealogy-tree' ), array( 'status' => 404 ) );
		}
		$body = (array) $req->get_json_params();
		if ( isset( $body['move'] ) ) {
			FAMST_DB::move_media( (int) $item['id'], (int) $body['move'] );
		}
		FAMST_DB::update_media( (int) $item['id'], $body );
		return rest_ensure_response( array( 'archive' => self::archive( (int) $item['person_id'] ) ) );
	}

	public static function delete_archive( WP_REST_Request $req ) {
		$item = FAMST_DB::get_media_item( (int) $req['id'] );
		if ( ! $item ) {
			return new WP_Error( 'famst_not_found', __( 'Archive entry not found.', 'sippora-genealogy-tree' ), array( 'status' => 404 ) );
		}
		FAMST_DB::delete_media( (int) $item['id'] );
		return rest_ensure_response( array( 'archive' => self::archive( (int) $item['person_id'] ) ) );
	}
}
