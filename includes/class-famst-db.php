<?php
/**
 * Datenbankschicht: Personen, Familien (Paare) und Kind-Zuordnungen.
 *
 * Datenmodell (an GEDCOM angelehnt):
 *  - famst_persons:  eine Zeile pro Person
 *  - famst_families: ein Paar bzw. Elternteil-Einheit (partner1 = Vater/Ehemann, partner2 = Mutter/Ehefrau)
 *  - famst_children: Zuordnung Kind -> Familie (Eltern)
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// This class is the data layer for the plugin's own tables, so it has to query them directly.
// Results are not cached in the object cache: the tree is edited live and must always be current.
// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

class FAMST_DB {

	const DB_VERSION = '1.1';

	/** Archive entry types (keys are stored in the database). */
	public static $doc_types = array( 'photo', 'birth', 'baptism', 'marriage', 'death', 'burial', 'census', 'military', 'letter', 'other' );

	/** Archive entry types with translated labels. */
	public static function doc_types() {
		return array(
			'photo'    => __( 'Photo', 'sippora-genealogy-tree' ),
			'birth'    => __( 'Birth certificate', 'sippora-genealogy-tree' ),
			'baptism'  => __( 'Baptism record', 'sippora-genealogy-tree' ),
			'marriage' => __( 'Marriage certificate', 'sippora-genealogy-tree' ),
			'death'    => __( 'Death certificate', 'sippora-genealogy-tree' ),
			'burial'   => __( 'Grave / gravestone', 'sippora-genealogy-tree' ),
			'census'   => __( 'Census / residence record', 'sippora-genealogy-tree' ),
			'military' => __( 'Military record', 'sippora-genealogy-tree' ),
			'letter'   => __( 'Letter / written document', 'sippora-genealogy-tree' ),
			'other'    => __( 'Other document', 'sippora-genealogy-tree' ),
		);
	}

	/** Felder einer Person, die bearbeitet werden dürfen. */
	public static $person_fields = array(
		'given_name',
		'surname',
		'birth_name',
		'sex',
		'birth_date',
		'birth_place',
		'death_date',
		'death_place',
		'occupation',
		'living',
		'photo_id',
		'notes',
	);

	public static function t( $name ) {
		global $wpdb;
		return $wpdb->prefix . 'famst_' . $name;
	}

	/* ------------------------------------------------------------------ */
	/* Installation                                                        */
	/* ------------------------------------------------------------------ */

	public static function activate() {
		self::migrate_legacy();
		self::install();
		foreach ( array( 'administrator', 'editor' ) as $role_name ) {
			$role = get_role( $role_name );
			if ( $role ) {
				$role->add_cap( 'famst_edit_tree' );
			}
		}
		if ( false === get_option( 'famst_settings' ) ) {
			add_option( 'famst_settings', famst_default_settings() );
		}
	}

	/**
	 * Versions up to 1.4.1 used the prefix "fst_". Copy their tables into the new
	 * "famst_" tables and move settings and the capability, so existing family
	 * trees are kept. The old tables are removed only after every row was copied;
	 * if anything fails, nothing is removed and the next page load tries again.
	 */
	public static function migrate_legacy() {
		global $wpdb;
		if ( get_option( 'famst_legacy_done' ) ) {
			return;
		}
		$names = array( 'persons', 'families', 'children', 'media' );
		$old   = array();
		foreach ( $names as $name ) {
			$table = $wpdb->prefix . 'fst_' . $name;
			if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ) === $table ) {
				$old[ $name ] = $table;
			}
		}
		$legacy_options = false !== get_option( 'fst_settings' ) || false !== get_option( 'fst_db_version' );
		if ( ! $old && ! $legacy_options ) {
			update_option( 'famst_legacy_done', 1 );
			return;
		}

		self::install();
		foreach ( $old as $name => $from ) {
			$from     = esc_sql( $from );
			$to       = esc_sql( $wpdb->prefix . 'famst_' . $name );
			$old_rows = (int) $wpdb->get_var( "SELECT COUNT(*) FROM `$from`" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- fixed table names.
			$new_rows = (int) $wpdb->get_var( "SELECT COUNT(*) FROM `$to`" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- fixed table names.
			if ( $old_rows && ! $new_rows ) {
				$cols = array_intersect( $wpdb->get_col( "SHOW COLUMNS FROM `$from`" ), $wpdb->get_col( "SHOW COLUMNS FROM `$to`" ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- fixed table names.
				if ( ! $cols ) {
					return;
				}
				$cols = array_filter(
					$cols,
					function ( $col ) {
						return (bool) preg_match( '/^[A-Za-z0-9_]+$/', $col );
					}
				);
				$list = esc_sql( '`' . implode( '`, `', $cols ) . '`' );
				$wpdb->query( "INSERT INTO `$to` ($list) SELECT $list FROM `$from`" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- fixed table and column names.
				$new_rows = (int) $wpdb->get_var( "SELECT COUNT(*) FROM `$to`" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- fixed table names.
			}
			if ( $new_rows < $old_rows ) {
				return; // Copy incomplete: keep the old tables and try again later.
			}
		}

		$settings = get_option( 'fst_settings' );
		if ( false !== $settings && false === get_option( 'famst_settings' ) ) {
			add_option( 'famst_settings', $settings );
		}
		foreach ( wp_roles()->role_objects as $role ) {
			if ( $role->has_cap( 'fst_edit_tree' ) ) {
				$role->add_cap( 'famst_edit_tree' );
				$role->remove_cap( 'fst_edit_tree' );
			}
		}
		foreach ( $old as $from ) {
			$from = esc_sql( $from );
			$wpdb->query( "DROP TABLE IF EXISTS `$from`" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.SchemaChange -- fixed table names.
		}
		delete_option( 'fst_settings' );
		delete_option( 'fst_db_version' );
		update_option( 'famst_legacy_done', 1 );
	}

	public static function maybe_upgrade() {
		self::migrate_legacy();
		if ( get_option( 'famst_db_version' ) !== self::DB_VERSION ) {
			self::install();
		}
	}

	public static function install() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset = $wpdb->get_charset_collate();
		$p       = self::t( 'persons' );
		$f       = self::t( 'families' );
		$c       = self::t( 'children' );

		dbDelta(
			"CREATE TABLE $p (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			given_name varchar(191) NOT NULL DEFAULT '',
			surname varchar(191) NOT NULL DEFAULT '',
			birth_name varchar(191) NOT NULL DEFAULT '',
			sex char(1) NOT NULL DEFAULT 'U',
			birth_date varchar(64) NOT NULL DEFAULT '',
			birth_place varchar(191) NOT NULL DEFAULT '',
			death_date varchar(64) NOT NULL DEFAULT '',
			death_place varchar(191) NOT NULL DEFAULT '',
			occupation varchar(191) NOT NULL DEFAULT '',
			living tinyint(1) NOT NULL DEFAULT 0,
			photo_id bigint(20) unsigned NOT NULL DEFAULT 0,
			notes longtext NULL,
			created_at datetime NOT NULL DEFAULT '1970-01-01 00:00:00',
			updated_at datetime NOT NULL DEFAULT '1970-01-01 00:00:00',
			PRIMARY KEY  (id),
			KEY surname (surname),
			KEY given_name (given_name)
		) $charset;"
		);

		dbDelta(
			"CREATE TABLE $f (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			partner1_id bigint(20) unsigned NOT NULL DEFAULT 0,
			partner2_id bigint(20) unsigned NOT NULL DEFAULT 0,
			marriage_date varchar(64) NOT NULL DEFAULT '',
			marriage_place varchar(191) NOT NULL DEFAULT '',
			PRIMARY KEY  (id),
			KEY partner1_id (partner1_id),
			KEY partner2_id (partner2_id)
		) $charset;"
		);

		dbDelta(
			"CREATE TABLE $c (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			family_id bigint(20) unsigned NOT NULL DEFAULT 0,
			child_id bigint(20) unsigned NOT NULL DEFAULT 0,
			sort int(11) NOT NULL DEFAULT 0,
			PRIMARY KEY  (id),
			UNIQUE KEY family_child (family_id,child_id),
			KEY child_id (child_id)
		) $charset;"
		);

		$m = self::t( 'media' );
		dbDelta(
			"CREATE TABLE $m (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			person_id bigint(20) unsigned NOT NULL DEFAULT 0,
			attachment_id bigint(20) unsigned NOT NULL DEFAULT 0,
			doc_type varchar(20) NOT NULL DEFAULT 'photo',
			title varchar(191) NOT NULL DEFAULT '',
			doc_date varchar(64) NOT NULL DEFAULT '',
			description text NULL,
			sort int(11) NOT NULL DEFAULT 0,
			created_at datetime NOT NULL DEFAULT '1970-01-01 00:00:00',
			PRIMARY KEY  (id),
			KEY person_id (person_id)
		) $charset;"
		);

		update_option( 'famst_db_version', self::DB_VERSION );
	}

	public static function truncate_all() {
		global $wpdb;
		foreach ( array( 'media', 'children', 'families', 'persons' ) as $t ) {
			$wpdb->query( 'TRUNCATE TABLE ' . self::t( $t ) ); // phpcs:ignore
		}
	}

	public static function drop_all() {
		global $wpdb;
		foreach ( array( 'media', 'children', 'families', 'persons' ) as $t ) {
			$wpdb->query( 'DROP TABLE IF EXISTS ' . self::t( $t ) ); // phpcs:ignore
		}
		delete_option( 'famst_db_version' );
	}

	/* ------------------------------------------------------------------ */
	/* Personen                                                            */
	/* ------------------------------------------------------------------ */

	public static function sanitize_person( $data ) {
		$out = array();
		foreach ( self::$person_fields as $k ) {
			if ( ! is_array( $data ) || ! array_key_exists( $k, $data ) ) {
				continue;
			}
			$v = $data[ $k ];
			switch ( $k ) {
				case 'sex':
					$v = strtoupper( substr( (string) $v, 0, 1 ) );
					if ( ! in_array( $v, array( 'M', 'F', 'U' ), true ) ) {
						$v = 'U';
					}
					break;
				case 'living':
					$v = ( ! empty( $v ) && 'false' !== $v && '0' !== $v ) ? 1 : 0;
					break;
				case 'photo_id':
					$v = absint( $v );
					break;
				case 'notes':
					$v = sanitize_textarea_field( (string) $v );
					break;
				case 'birth_date':
				case 'death_date':
					$v = mb_substr( sanitize_text_field( (string) $v ), 0, 64 );
					break;
				default:
					$v = mb_substr( sanitize_text_field( (string) $v ), 0, 190 );
			}
			$out[ $k ] = $v;
		}
		return $out;
	}

	public static function get_person( $id ) {
		global $wpdb;
		$id = (int) $id;
		if ( $id <= 0 ) {
			return null;
		}
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::t( 'persons' ) . ' WHERE id = %d', $id ), ARRAY_A ); // phpcs:ignore
	}

	public static function create_person( $data ) {
		global $wpdb;
		$d = self::sanitize_person( $data );
		if ( ! isset( $d['notes'] ) ) {
			$d['notes'] = '';
		}
		$now             = current_time( 'mysql' );
		$d['created_at'] = $now;
		$d['updated_at'] = $now;
		$ok              = $wpdb->insert( self::t( 'persons' ), $d );
		return $ok ? (int) $wpdb->insert_id : 0;
	}

	public static function update_person( $id, $data ) {
		global $wpdb;
		$d = self::sanitize_person( $data );
		if ( empty( $d ) ) {
			return true;
		}
		$d['updated_at'] = current_time( 'mysql' );
		return false !== $wpdb->update( self::t( 'persons' ), $d, array( 'id' => (int) $id ) );
	}

	public static function delete_person( $id ) {
		global $wpdb;
		$id = (int) $id;
		$f  = self::t( 'families' );
		$wpdb->delete( self::t( 'children' ), array( 'child_id' => $id ) );
		$wpdb->query( $wpdb->prepare( "UPDATE $f SET partner1_id = 0 WHERE partner1_id = %d", $id ) ); // phpcs:ignore
		$wpdb->query( $wpdb->prepare( "UPDATE $f SET partner2_id = 0 WHERE partner2_id = %d", $id ) ); // phpcs:ignore
		$wpdb->delete( self::t( 'media' ), array( 'person_id' => $id ) );
		$wpdb->delete( self::t( 'persons' ), array( 'id' => $id ) );
		self::cleanup_families();
		return true;
	}

	public static function count_persons() {
		global $wpdb;
		return (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . self::t( 'persons' ) ); // phpcs:ignore
	}

	public static function first_person_id() {
		global $wpdb;
		return (int) $wpdb->get_var( 'SELECT id FROM ' . self::t( 'persons' ) . ' ORDER BY id ASC LIMIT 1' ); // phpcs:ignore
	}

	/**
	 * Personensuche: jedes Wort muss in Vorname, Nachname oder Geburtsname vorkommen.
	 */
	public static function search_persons( $q, $limit = 20, $offset = 0 ) {
		global $wpdb;
		$p     = self::t( 'persons' );
		$where = array( '1=1' );
		$args  = array();
		$words = preg_split( '/\s+/', trim( (string) $q ), -1, PREG_SPLIT_NO_EMPTY );
		foreach ( array_slice( $words, 0, 6 ) as $w ) {
			if ( ctype_digit( $w ) ) {
				$where[] = '(id = %d OR birth_date LIKE %s OR death_date LIKE %s)';
				$args[]  = (int) $w;
				$args[]  = '%' . $wpdb->esc_like( $w ) . '%';
				$args[]  = '%' . $wpdb->esc_like( $w ) . '%';
				continue;
			}
			$like    = '%' . $wpdb->esc_like( $w ) . '%';
			$where[] = '(given_name LIKE %s OR surname LIKE %s OR birth_name LIKE %s)';
			$args[]  = $like;
			$args[]  = $like;
			$args[]  = $like;
		}
		$w_sql = implode( ' AND ', $where );
		$count_sql = "SELECT COUNT(*) FROM $p WHERE $w_sql";
		$list_sql  = "SELECT * FROM $p WHERE $w_sql ORDER BY surname ASC, given_name ASC, id ASC LIMIT %d OFFSET %d";

		$total = (int) ( $args ? $wpdb->get_var( $wpdb->prepare( $count_sql, $args ) ) : $wpdb->get_var( $count_sql ) ); // phpcs:ignore
		$rows  = $wpdb->get_results( $wpdb->prepare( $list_sql, array_merge( $args, array( (int) $limit, (int) $offset ) ) ), ARRAY_A ); // phpcs:ignore
		return array(
			'total' => $total,
			'items' => $rows ? $rows : array(),
		);
	}

	public static function all_persons() {
		global $wpdb;
		return $wpdb->get_results( 'SELECT * FROM ' . self::t( 'persons' ) . ' ORDER BY id ASC', ARRAY_A ); // phpcs:ignore
	}

	public static function all_families() {
		global $wpdb;
		return $wpdb->get_results( 'SELECT * FROM ' . self::t( 'families' ) . ' ORDER BY id ASC', ARRAY_A ); // phpcs:ignore
	}

	public static function all_children() {
		global $wpdb;
		return $wpdb->get_results( 'SELECT * FROM ' . self::t( 'children' ) . ' ORDER BY family_id ASC, sort ASC, id ASC', ARRAY_A ); // phpcs:ignore
	}

	/* ------------------------------------------------------------------ */
	/* Familien                                                            */
	/* ------------------------------------------------------------------ */

	public static function get_family( $id ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::t( 'families' ) . ' WHERE id = %d', (int) $id ), ARRAY_A ); // phpcs:ignore
	}

	public static function create_family( $p1 = 0, $p2 = 0, $extra = array() ) {
		global $wpdb;
		$row = array(
			'partner1_id'    => (int) $p1,
			'partner2_id'    => (int) $p2,
			'marriage_date'  => isset( $extra['marriage_date'] ) ? mb_substr( sanitize_text_field( $extra['marriage_date'] ), 0, 64 ) : '',
			'marriage_place' => isset( $extra['marriage_place'] ) ? mb_substr( sanitize_text_field( $extra['marriage_place'] ), 0, 190 ) : '',
		);
		$wpdb->insert( self::t( 'families' ), $row );
		return (int) $wpdb->insert_id;
	}

	public static function update_family( $id, $data ) {
		global $wpdb;
		$d = array();
		if ( isset( $data['marriage_date'] ) ) {
			$d['marriage_date'] = mb_substr( sanitize_text_field( $data['marriage_date'] ), 0, 64 );
		}
		if ( isset( $data['marriage_place'] ) ) {
			$d['marriage_place'] = mb_substr( sanitize_text_field( $data['marriage_place'] ), 0, 190 );
		}
		if ( ! $d ) {
			return true;
		}
		return false !== $wpdb->update( self::t( 'families' ), $d, array( 'id' => (int) $id ) );
	}

	/** Familie, in der die Person Kind ist (Elternfamilie). */
	public static function get_parent_family_id( $child_id ) {
		global $wpdb;
		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT family_id FROM ' . self::t( 'children' ) . ' WHERE child_id = %d ORDER BY id ASC LIMIT 1', (int) $child_id ) ); // phpcs:ignore
	}

	/**
	 * @return array [vater_id, mutter_id, familien_id]
	 */
	public static function get_parents( $child_id ) {
		$fid = self::get_parent_family_id( $child_id );
		if ( ! $fid ) {
			return array( 0, 0, 0 );
		}
		$f = self::get_family( $fid );
		if ( ! $f ) {
			return array( 0, 0, 0 );
		}
		return array( (int) $f['partner1_id'], (int) $f['partner2_id'], $fid );
	}

	/** Familien, in denen die Person Partner/Elternteil ist. */
	public static function get_partner_families( $person_id ) {
		global $wpdb;
		$f = self::t( 'families' );
		return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $f WHERE partner1_id = %d OR partner2_id = %d ORDER BY id ASC", (int) $person_id, (int) $person_id ), ARRAY_A ); // phpcs:ignore
	}

	public static function get_children_ids( $family_id ) {
		global $wpdb;
		$c = self::t( 'children' );
		$p = self::t( 'persons' );
		// Sortierung: manuelle Reihenfolge, dann Geburtsjahr soweit erkennbar.
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT c.child_id, c.sort, p.birth_date FROM $c c INNER JOIN $p p ON p.id = c.child_id WHERE c.family_id = %d ORDER BY c.sort ASC, c.id ASC", (int) $family_id ), ARRAY_A ); // phpcs:ignore
		usort(
			$rows,
			function ( $a, $b ) {
				$ya = self::year_of( $a['birth_date'] );
				$yb = self::year_of( $b['birth_date'] );
				if ( $ya && $yb && $ya !== $yb ) {
					return $ya - $yb;
				}
				return (int) $a['sort'] - (int) $b['sort'];
			}
		);
		return array_map( 'intval', wp_list_pluck( $rows, 'child_id' ) );
	}

	public static function year_of( $date ) {
		if ( preg_match( '/(\d{4})/', (string) $date, $m ) ) {
			return (int) $m[1];
		}
		return 0;
	}

	/** Entfernt leere bzw. bedeutungslose Familien. */
	public static function cleanup_families() {
		global $wpdb;
		$f = self::t( 'families' );
		$c = self::t( 'children' );
		// Familie ohne Kinder und mit höchstens einem Partner hat keine Aussage mehr.
		$wpdb->query( "DELETE FROM $f WHERE (partner1_id = 0 OR partner2_id = 0) AND id NOT IN (SELECT family_id FROM $c)" ); // phpcs:ignore
		// Kind-Einträge ohne Familie.
		$wpdb->query( "DELETE FROM $c WHERE family_id NOT IN (SELECT id FROM $f)" ); // phpcs:ignore
	}

	/**
	 * Ist $ancestor ein Vorfahre von $person? (Schutz gegen Zyklen)
	 */
	public static function is_ancestor( $ancestor, $person ) {
		$ancestor = (int) $ancestor;
		$queue    = array( (int) $person );
		$seen     = array();
		$steps    = 0;
		while ( $queue && $steps < 20000 ) {
			$steps++;
			$cur = array_shift( $queue );
			if ( isset( $seen[ $cur ] ) ) {
				continue;
			}
			$seen[ $cur ] = true;
			list( $fa, $mo ) = self::get_parents( $cur );
			foreach ( array( $fa, $mo ) as $par ) {
				if ( ! $par ) {
					continue;
				}
				if ( $par === $ancestor ) {
					return true;
				}
				$queue[] = $par;
			}
		}
		return false;
	}

	/* ------------------------------------------------------------------ */
	/* Beziehungen                                                         */
	/* ------------------------------------------------------------------ */

	/**
	 * Fügt einer Person einen Vater oder eine Mutter hinzu.
	 *
	 * @param int    $child_id  Kind.
	 * @param int    $parent_id Elternteil.
	 * @param string $role      'father' | 'mother'.
	 * @return true|WP_Error
	 */
	public static function add_parent( $child_id, $parent_id, $role ) {
		global $wpdb;
		$child_id  = (int) $child_id;
		$parent_id = (int) $parent_id;
		if ( $child_id === $parent_id ) {
			return new WP_Error( 'famst_self', __( 'A person cannot be their own parent.', 'sippora-genealogy-tree' ) );
		}
		if ( self::is_ancestor( $child_id, $parent_id ) ) {
			return new WP_Error( 'famst_cycle', __( 'This link would create a loop in the family tree (the person is already a descendant).', 'sippora-genealogy-tree' ) );
		}
		$slot  = ( 'mother' === $role ) ? 'partner2_id' : 'partner1_id';
		$other = ( 'mother' === $role ) ? 'partner1_id' : 'partner2_id';

		$fid = self::get_parent_family_id( $child_id );
		if ( $fid ) {
			$fam = self::get_family( $fid );
			if ( (int) $fam[ $slot ] === $parent_id ) {
				return new WP_Error( 'famst_exists', __( 'This link already exists.', 'sippora-genealogy-tree' ) );
			}
			if ( (int) $fam[ $slot ] ) {
				return new WP_Error( 'famst_slot', ( 'mother' === $role ? __( 'This person already has a mother. Please remove the parent link first.', 'sippora-genealogy-tree' ) : __( 'This person already has a father. Please remove the parent link first.', 'sippora-genealogy-tree' ) ) );
			}
			$other_id = (int) $fam[ $other ];
			if ( $other_id ) {
				// Gibt es dieses Paar schon als Familie? Dann Kinder zusammenführen.
				$existing = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . self::t( 'families' ) . " WHERE $slot = %d AND $other = %d AND id <> %d LIMIT 1", $parent_id, $other_id, $fid ) ); // phpcs:ignore
				if ( $existing ) {
					self::move_children( $fid, $existing );
					$wpdb->delete( self::t( 'families' ), array( 'id' => $fid ) );
					return true;
				}
			}
			$wpdb->update( self::t( 'families' ), array( $slot => $parent_id ), array( 'id' => $fid ) );
			return true;
		}

		$new_fid = self::create_family( 'partner1_id' === $slot ? $parent_id : 0, 'partner2_id' === $slot ? $parent_id : 0 );
		self::insert_child_row( $new_fid, $child_id );
		return true;
	}

	/**
	 * Verbindet zwei Personen als Paar (Ehe/Partnerschaft).
	 *
	 * @return int|WP_Error Familien-ID.
	 */
	public static function add_spouse( $person_id, $spouse_id, $extra = array() ) {
		global $wpdb;
		$person_id = (int) $person_id;
		$spouse_id = (int) $spouse_id;
		if ( $person_id === $spouse_id ) {
			return new WP_Error( 'famst_self', __( 'A person cannot be married to themselves.', 'sippora-genealogy-tree' ) );
		}
		$f      = self::t( 'families' );
		$exists = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $f WHERE (partner1_id = %d AND partner2_id = %d) OR (partner1_id = %d AND partner2_id = %d) LIMIT 1", $person_id, $spouse_id, $spouse_id, $person_id ) ); // phpcs:ignore
		if ( $exists ) {
			return new WP_Error( 'famst_exists', __( 'These persons are already linked as a couple.', 'sippora-genealogy-tree' ) );
		}
		$p = self::get_person( $person_id );
		$s = self::get_person( $spouse_id );
		if ( ! $p || ! $s ) {
			return new WP_Error( 'famst_missing', __( 'Person not found.', 'sippora-genealogy-tree' ) );
		}

		// Gibt es eine Ein-Eltern-Familie der Person (Kinder ohne zweiten Elternteil)? Dann dort ergänzen.
		$single = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $f WHERE (partner1_id = %d AND partner2_id = 0) OR (partner2_id = %d AND partner1_id = 0) ORDER BY id ASC LIMIT 1", $person_id, $person_id ), ARRAY_A ); // phpcs:ignore
		if ( $single ) {
			$free = ( 0 === (int) $single['partner1_id'] ) ? 'partner1_id' : 'partner2_id';
			$wpdb->update( $f, array( $free => $spouse_id ), array( 'id' => (int) $single['id'] ) );
			self::update_family( (int) $single['id'], $extra );
			return (int) $single['id'];
		}

		if ( 'F' === $p['sex'] || 'M' === $s['sex'] ) {
			return self::create_family( $spouse_id, $person_id, $extra );
		}
		return self::create_family( $person_id, $spouse_id, $extra );
	}

	/**
	 * Fügt einer Person ein Kind hinzu.
	 *
	 * @param int $person_id Elternteil.
	 * @param int $child_id  Kind.
	 * @param int $family_id Optional: Familie (Paar), in die das Kind gehört. 0 = ohne (bekannten) zweiten Elternteil.
	 * @return true|WP_Error
	 */
	public static function add_child( $person_id, $child_id, $family_id = 0 ) {
		global $wpdb;
		$person_id = (int) $person_id;
		$child_id  = (int) $child_id;
		$family_id = (int) $family_id;
		$f         = self::t( 'families' );

		if ( $person_id === $child_id ) {
			return new WP_Error( 'famst_self', __( 'A person cannot be their own child.', 'sippora-genealogy-tree' ) );
		}
		if ( self::is_ancestor( $child_id, $person_id ) ) {
			return new WP_Error( 'famst_cycle', __( 'This link would create a loop in the family tree (the person is already an ancestor).', 'sippora-genealogy-tree' ) );
		}

		if ( $family_id ) {
			$fam = self::get_family( $family_id );
			if ( ! $fam || ( (int) $fam['partner1_id'] !== $person_id && (int) $fam['partner2_id'] !== $person_id ) ) {
				return new WP_Error( 'famst_family', __( 'Invalid family.', 'sippora-genealogy-tree' ) );
			}
		}

		$child_fid = self::get_parent_family_id( $child_id );
		if ( $child_fid ) {
			$cf = self::get_family( $child_fid );
			if ( $family_id && $child_fid === $family_id ) {
				return new WP_Error( 'famst_exists', __( 'This link already exists.', 'sippora-genealogy-tree' ) );
			}
			if ( (int) $cf['partner1_id'] || (int) $cf['partner2_id'] ) {
				return new WP_Error( 'famst_has_parents', __( 'This person already has parents. Please remove the parent link first, or add the missing parent directly on that person.', 'sippora-genealogy-tree' ) );
			}
			// Elternlose Geschwistergruppe: Person herauslösen.
			$wpdb->delete( self::t( 'children' ), array( 'child_id' => $child_id ) );
		}

		if ( ! $family_id ) {
			$p      = self::get_person( $person_id );
			$single = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $f WHERE (partner1_id = %d AND partner2_id = 0) OR (partner2_id = %d AND partner1_id = 0) ORDER BY id ASC LIMIT 1", $person_id, $person_id ) ); // phpcs:ignore
			if ( $single ) {
				$family_id = $single;
			} elseif ( $p && 'F' === $p['sex'] ) {
				$family_id = self::create_family( 0, $person_id );
			} else {
				$family_id = self::create_family( $person_id, 0 );
			}
		}

		self::insert_child_row( $family_id, $child_id );
		self::cleanup_families();
		return true;
	}

	protected static function insert_child_row( $family_id, $child_id ) {
		global $wpdb;
		$c    = self::t( 'children' );
		$sort = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $c WHERE family_id = %d", (int) $family_id ) ); // phpcs:ignore
		$wpdb->insert(
			$c,
			array(
				'family_id' => (int) $family_id,
				'child_id'  => (int) $child_id,
				'sort'      => $sort,
			)
		);
	}

	protected static function move_children( $from_fid, $to_fid ) {
		foreach ( self::get_children_ids( $from_fid ) as $cid ) {
			global $wpdb;
			$wpdb->delete(
				self::t( 'children' ),
				array(
					'family_id' => (int) $from_fid,
					'child_id'  => $cid,
				)
			);
			self::insert_child_row( $to_fid, $cid );
		}
	}

	/** Löst die Verbindung zu den Eltern (beide Elternteile). */
	public static function remove_parents( $child_id ) {
		global $wpdb;
		$wpdb->delete( self::t( 'children' ), array( 'child_id' => (int) $child_id ) );
		self::cleanup_families();
		return true;
	}

	/** Entfernt nur einen Elternteil aus der Elternfamilie. */
	public static function remove_parent( $child_id, $parent_id ) {
		global $wpdb;
		$fid = self::get_parent_family_id( $child_id );
		if ( ! $fid ) {
			return new WP_Error( 'famst_none', __( 'There is no parent link.', 'sippora-genealogy-tree' ) );
		}
		$fam = self::get_family( $fid );
		$slot = null;
		if ( (int) $fam['partner1_id'] === (int) $parent_id ) {
			$slot = 'partner1_id';
		} elseif ( (int) $fam['partner2_id'] === (int) $parent_id ) {
			$slot = 'partner2_id';
		}
		if ( ! $slot ) {
			return new WP_Error( 'famst_none', __( 'There is no parent link.', 'sippora-genealogy-tree' ) );
		}
		$siblings = self::get_children_ids( $fid );
		if ( count( $siblings ) <= 1 ) {
			// Nur dieses Kind: Elternteil aus der Familie lösen; Paarbeziehung bleibt erhalten, wenn beide Partner da sind.
			$other = ( 'partner1_id' === $slot ) ? (int) $fam['partner2_id'] : (int) $fam['partner1_id'];
			if ( $other ) {
				// Paar bleibt bestehen, Kind kommt in eine Ein-Eltern-Familie des anderen Elternteils.
				$wpdb->delete( self::t( 'children' ), array( 'child_id' => (int) $child_id ) );
				$new = self::create_family( 'partner1_id' === $slot ? 0 : $other, 'partner1_id' === $slot ? $other : 0 );
				self::insert_child_row( $new, $child_id );
			} else {
				$wpdb->delete( self::t( 'children' ), array( 'child_id' => (int) $child_id ) );
			}
		} else {
			// Geschwister vorhanden: Kind in eigene Familie mit nur dem verbleibenden Elternteil verschieben.
			$other_slot = ( 'partner1_id' === $slot ) ? 'partner2_id' : 'partner1_id';
			$other      = (int) $fam[ $other_slot ];
			$wpdb->delete( self::t( 'children' ), array( 'child_id' => (int) $child_id ) );
			if ( $other ) {
				$new = self::create_family( 'partner1_id' === $other_slot ? $other : 0, 'partner2_id' === $other_slot ? $other : 0 );
				self::insert_child_row( $new, $child_id );
			}
		}
		self::cleanup_families();
		return true;
	}

	/** Löst eine Partnerschaft. Gemeinsame Kinder behalten den anderen Elternteil. */
	public static function remove_spouse( $person_id, $spouse_id ) {
		global $wpdb;
		$f   = self::t( 'families' );
		$fam = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $f WHERE (partner1_id = %d AND partner2_id = %d) OR (partner1_id = %d AND partner2_id = %d) LIMIT 1", $person_id, $spouse_id, $spouse_id, $person_id ), ARRAY_A ); // phpcs:ignore
		if ( ! $fam ) {
			return new WP_Error( 'famst_none', __( 'There is no partnership.', 'sippora-genealogy-tree' ) );
		}
		$slot = ( (int) $fam['partner1_id'] === (int) $spouse_id ) ? 'partner1_id' : 'partner2_id';
		$wpdb->update(
			$f,
			array(
				$slot            => 0,
				'marriage_date'  => '',
				'marriage_place' => '',
			),
			array( 'id' => (int) $fam['id'] )
		);
		self::cleanup_families();
		return true;
	}

	/** Löst die Verbindung Elternteil -> Kind. */
	public static function remove_child( $person_id, $child_id ) {
		return self::remove_parent( $child_id, $person_id );
	}

	/* ------------------------------------------------------------------ */
	/* Archiv (Bilder und Dokumente einer Person)                          */
	/* ------------------------------------------------------------------ */

	public static function sanitize_media( $data ) {
		$out = array();
		if ( isset( $data['doc_type'] ) ) {
			$t               = sanitize_key( $data['doc_type'] );
			$out['doc_type'] = in_array( $t, self::$doc_types, true ) ? $t : 'other';
		}
		if ( isset( $data['title'] ) ) {
			$out['title'] = mb_substr( sanitize_text_field( (string) $data['title'] ), 0, 190 );
		}
		if ( isset( $data['doc_date'] ) ) {
			$out['doc_date'] = mb_substr( sanitize_text_field( (string) $data['doc_date'] ), 0, 64 );
		}
		if ( isset( $data['description'] ) ) {
			$out['description'] = sanitize_textarea_field( (string) $data['description'] );
		}
		return $out;
	}

	public static function get_media( $person_id ) {
		global $wpdb;
		return $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . self::t( 'media' ) . ' WHERE person_id = %d ORDER BY sort ASC, id ASC', (int) $person_id ), ARRAY_A ); // phpcs:ignore
	}

	public static function get_media_item( $id ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::t( 'media' ) . ' WHERE id = %d', (int) $id ), ARRAY_A ); // phpcs:ignore
	}

	public static function count_media( $person_id ) {
		global $wpdb;
		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . self::t( 'media' ) . ' WHERE person_id = %d', (int) $person_id ) ); // phpcs:ignore
	}

	public static function all_media() {
		global $wpdb;
		return $wpdb->get_results( 'SELECT * FROM ' . self::t( 'media' ) . ' ORDER BY person_id ASC, sort ASC, id ASC', ARRAY_A ); // phpcs:ignore
	}

	/**
	 * @return int|WP_Error ID des Archiv-Eintrags.
	 */
	public static function add_media( $person_id, $attachment_id, $data = array() ) {
		global $wpdb;
		$attachment_id = (int) $attachment_id;
		if ( 'attachment' !== get_post_type( $attachment_id ) ) {
			return new WP_Error( 'famst_attachment', __( 'The file was not found in the media library.', 'sippora-genealogy-tree' ) );
		}
		$m      = self::t( 'media' );
		$exists = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $m WHERE person_id = %d AND attachment_id = %d", (int) $person_id, $attachment_id ) ); // phpcs:ignore
		if ( $exists ) {
			return $exists;
		}
		$row = array_merge(
			array(
				'doc_type'    => wp_attachment_is_image( $attachment_id ) ? 'photo' : 'other',
				'title'       => '',
				'doc_date'    => '',
				'description' => '',
			),
			self::sanitize_media( $data )
		);
		$row['person_id']     = (int) $person_id;
		$row['attachment_id'] = $attachment_id;
		$row['sort']          = 1 + (int) $wpdb->get_var( $wpdb->prepare( "SELECT MAX(sort) FROM $m WHERE person_id = %d", (int) $person_id ) ); // phpcs:ignore
		$row['created_at']    = current_time( 'mysql' );
		$wpdb->insert( $m, $row );
		return (int) $wpdb->insert_id;
	}

	public static function update_media( $id, $data ) {
		global $wpdb;
		$d = self::sanitize_media( $data );
		if ( ! $d ) {
			return true;
		}
		return false !== $wpdb->update( self::t( 'media' ), $d, array( 'id' => (int) $id ) );
	}

	public static function delete_media( $id ) {
		global $wpdb;
		return (bool) $wpdb->delete( self::t( 'media' ), array( 'id' => (int) $id ) );
	}

	/** Verschiebt einen Eintrag eine Position nach vorne (-1) oder hinten (+1). */
	public static function move_media( $id, $direction ) {
		global $wpdb;
		$item = self::get_media_item( $id );
		if ( ! $item ) {
			return false;
		}
		$list = self::get_media( $item['person_id'] );
		$ids  = array_map( 'intval', wp_list_pluck( $list, 'id' ) );
		// Nur mit dem nächsten Eintrag derselben Gruppe tauschen (Fotos bzw. Dokumente werden getrennt angezeigt).
		$is_photo = ( 'photo' === $item['doc_type'] );
		$group    = array();
		foreach ( $list as $k => $row ) {
			if ( ( 'photo' === $row['doc_type'] ) === $is_photo ) {
				$group[] = $k;
			}
		}
		$gpos = array_search( array_search( (int) $id, $ids, true ), $group, true );
		$gnew = $gpos + ( $direction < 0 ? -1 : 1 );
		if ( false === $gpos || $gnew < 0 || $gnew >= count( $group ) ) {
			return true;
		}
		$a         = $group[ $gpos ];
		$b         = $group[ $gnew ];
		$tmp       = $ids[ $a ];
		$ids[ $a ] = $ids[ $b ];
		$ids[ $b ] = $tmp;
		foreach ( $ids as $i => $mid ) {
			$wpdb->update( self::t( 'media' ), array( 'sort' => $i ), array( 'id' => $mid ) );
		}
		return true;
	}
}
