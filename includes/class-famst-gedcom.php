<?php
/**
 * GEDCOM 5.5.1 import and export.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class FAMST_Gedcom {

	protected static $months = array( 'JAN', 'FEB', 'MAR', 'APR', 'MAY', 'JUN', 'JUL', 'AUG', 'SEP', 'OCT', 'NOV', 'DEC' );

	/* ------------------------------------------------------------------ */
	/* Date conversion                                                     */
	/* ------------------------------------------------------------------ */

	/** Is the site language German? Then imported dates use the German style (12.03.1850). */
	protected static function german_style() {
		$locale = function_exists( 'determine_locale' ) ? determine_locale() : get_locale();
		return 0 === strpos( (string) $locale, 'de' );
	}

	/**
	 * Free-text date (German or English) -> GEDCOM.
	 * "12.03.1850" / "1850-03-12" / "12 Mar 1850" -> "12 MAR 1850", "um 1850" / "about 1850" -> "ABT 1850".
	 */
	public static function date_to_ged( $s ) {
		$s = trim( (string) $s );
		if ( '' === $s ) {
			return '';
		}
		$prefix = '';
		$map    = array(
			'/^(um|ca\.?|circa|etwa|about|abt\.?|approx\.?)\s+/iu' => 'ABT ',
			'/^(vor|before|bef\.?)\s+/iu'                           => 'BEF ',
			'/^(nach|after|aft\.?)\s+/iu'                           => 'AFT ',
		);
		foreach ( $map as $re => $p ) {
			if ( preg_match( $re, $s ) ) {
				$prefix = $p;
				$s      = preg_replace( $re, '', $s );
				break;
			}
		}
		if ( preg_match( '/^(?:zwischen|between|bet\.?)\s+(.+?)\s+(?:und|and)\s+(.+)$/iu', $s, $m ) ) {
			return 'BET ' . self::date_to_ged( $m[1] ) . ' AND ' . self::date_to_ged( $m[2] );
		}
		if ( preg_match( '/^(\d{1,2})\.(\d{1,2})\.(\d{3,4})$/', $s, $m ) && (int) $m[2] >= 1 && (int) $m[2] <= 12 ) {
			return $prefix . (int) $m[1] . ' ' . self::$months[ (int) $m[2] - 1 ] . ' ' . $m[3];
		}
		if ( preg_match( '/^(\d{3,4})-(\d{1,2})-(\d{1,2})$/', $s, $m ) && (int) $m[2] >= 1 && (int) $m[2] <= 12 ) {
			return $prefix . (int) $m[3] . ' ' . self::$months[ (int) $m[2] - 1 ] . ' ' . $m[1];
		}
		if ( preg_match( '/^(\d{1,2})\.(\d{3,4})$/', $s, $m ) && (int) $m[1] >= 1 && (int) $m[1] <= 12 ) {
			return $prefix . self::$months[ (int) $m[1] - 1 ] . ' ' . $m[2];
		}
		if ( preg_match( '/^(?:(\d{1,2})\s+)?([a-z]{3})[a-z]*\.?\s+(\d{3,4})$/i', $s, $m ) && in_array( strtoupper( $m[2] ), self::$months, true ) ) {
			return $prefix . trim( $m[1] . ' ' . strtoupper( $m[2] ) . ' ' . $m[3] );
		}
		if ( preg_match( '/^\d{3,4}$/', $s ) ) {
			return $prefix . $s;
		}
		return $prefix ? $prefix . $s : '(' . $s . ')';
	}

	/** GEDCOM date -> readable date in the site language. */
	public static function date_from_ged( $s ) {
		$s = trim( (string) $s );
		if ( '' === $s ) {
			return '';
		}
		if ( preg_match( '/^\((.*)\)$/', $s, $m ) ) {
			return $m[1];
		}
		if ( preg_match( '/^(BET|FROM)\s+(.+?)\s+(AND|TO)\s+(.+)$/i', $s, $m ) ) {
			/* translators: 1: earliest date, 2: latest date. */
			return sprintf( __( 'between %1$s and %2$s', 'sippora-genealogy-tree' ), self::date_from_ged( $m[2] ), self::date_from_ged( $m[4] ) );
		}
		$fmt = '%s';
		if ( preg_match( '/^(ABT|EST|CAL|BEF|AFT|FROM|TO|INT)\s+(.*)$/i', $s, $m ) ) {
			$p = strtoupper( $m[1] );
			if ( in_array( $p, array( 'ABT', 'EST', 'CAL' ), true ) ) {
				/* translators: %s: date. */
				$fmt = __( 'about %s', 'sippora-genealogy-tree' );
			} elseif ( 'BEF' === $p || 'TO' === $p ) {
				/* translators: %s: date. */
				$fmt = __( 'before %s', 'sippora-genealogy-tree' );
			} elseif ( 'AFT' === $p || 'FROM' === $p ) {
				/* translators: %s: date. */
				$fmt = __( 'after %s', 'sippora-genealogy-tree' );
			}
			$s = preg_replace( '/\s*\(.*\)$/', '', $m[2] );
		}
		$german = self::german_style();
		if ( preg_match( '/^(\d{1,2})\s+([A-Z]{3})\s+(\d{3,4})$/i', $s, $m ) ) {
			$mi = array_search( strtoupper( $m[2] ), self::$months, true );
			if ( false !== $mi ) {
				return sprintf( $fmt, $german ? sprintf( '%02d.%02d.%s', $m[1], $mi + 1, $m[3] ) : sprintf( '%d %s %s', $m[1], ucfirst( strtolower( $m[2] ) ), $m[3] ) );
			}
		}
		if ( preg_match( '/^([A-Z]{3})\s+(\d{3,4})$/i', $s, $m ) ) {
			$mi = array_search( strtoupper( $m[1] ), self::$months, true );
			if ( false !== $mi ) {
				return sprintf( $fmt, $german ? sprintf( '%02d.%s', $mi + 1, $m[2] ) : ucfirst( strtolower( $m[1] ) ) . ' ' . $m[2] );
			}
		}
		return sprintf( $fmt, $s );
	}

	/* ------------------------------------------------------------------ */
	/* Export                                                              */
	/* ------------------------------------------------------------------ */

	protected static function text_lines( $level, $tag, $text ) {
		$out   = array();
		$parts = preg_split( '/\r\n|\r|\n/', (string) $text );
		foreach ( $parts as $i => $part ) {
			$chunks = mb_str_split( $part, 200 );
			if ( ! $chunks ) {
				$chunks = array( '' );
			}
			foreach ( $chunks as $j => $chunk ) {
				if ( 0 === $i && 0 === $j ) {
					$out[] = rtrim( "$level $tag $chunk" );
				} elseif ( 0 === $j ) {
					$out[] = rtrim( ( $level + 1 ) . " CONT $chunk" );
				} else {
					$out[] = ( $level + 1 ) . " CONC $chunk";
				}
			}
		}
		return $out;
	}

	protected static function event( $tag, $date, $place ) {
		if ( '' === trim( $date ) && '' === trim( $place ) ) {
			return array();
		}
		$l = array( "1 $tag" );
		if ( '' !== trim( $date ) ) {
			$l[] = '2 DATE ' . self::date_to_ged( $date );
		}
		if ( '' !== trim( $place ) ) {
			$l[] = '2 PLAC ' . $place;
		}
		return $l;
	}

	public static function export() {
		$persons  = FAMST_DB::all_persons();
		$families = FAMST_DB::all_families();
		$children = FAMST_DB::all_children();
		$doc_labels = FAMST_DB::doc_types();
		$media      = array();
		foreach ( FAMST_DB::all_media() as $m ) {
			$media[ (int) $m['person_id'] ][] = $m;
		}

		$famc = array();
		$fams = array();
		$kids = array();
		foreach ( $children as $c ) {
			$famc[ (int) $c['child_id'] ][]  = (int) $c['family_id'];
			$kids[ (int) $c['family_id'] ][] = (int) $c['child_id'];
		}
		foreach ( $families as $f ) {
			foreach ( array( 'partner1_id', 'partner2_id' ) as $k ) {
				if ( (int) $f[ $k ] ) {
					$fams[ (int) $f[ $k ] ][] = (int) $f['id'];
				}
			}
		}

		$l   = array();
		$l[] = '0 HEAD';
		$l[] = '1 SOUR SIPPORA';
		$l[] = '2 VERS ' . FAMST_VERSION;
		$l[] = '2 NAME Sippora Genealogy Tree (WordPress)';
		$l[] = '1 DATE ' . strtoupper( gmdate( 'j M Y' ) );
		$l[] = '1 GEDC';
		$l[] = '2 VERS 5.5.1';
		$l[] = '2 FORM LINEAGE-LINKED';
		$l[] = '1 CHAR UTF-8';
		$l[] = '1 LANG ' . ( self::german_style() ? 'German' : 'English' );
		$l[] = '1 SUBM @U1@';
		$l[] = '0 @U1@ SUBM';
		$l[] = '1 NAME ' . get_bloginfo( 'name' );

		foreach ( $persons as $p ) {
			$id  = (int) $p['id'];
			$l[] = "0 @I$id@ INDI";
			$l[] = '1 NAME ' . trim( $p['given_name'] . ' /' . $p['surname'] . '/' );
			if ( $p['given_name'] ) {
				$l[] = '2 GIVN ' . $p['given_name'];
			}
			if ( $p['surname'] ) {
				$l[] = '2 SURN ' . $p['surname'];
			}
			if ( $p['birth_name'] && $p['birth_name'] !== $p['surname'] ) {
				$l[] = '1 NAME ' . trim( $p['given_name'] . ' /' . $p['birth_name'] . '/' );
				$l[] = '2 TYPE birth';
			}
			$l[] = '1 SEX ' . ( 'U' === $p['sex'] ? 'U' : $p['sex'] );
			if ( $p['occupation'] ) {
				$l[] = '1 OCCU ' . $p['occupation'];
			}
			$l = array_merge( $l, self::event( 'BIRT', $p['birth_date'], $p['birth_place'] ) );
			$death = self::event( 'DEAT', $p['death_date'], $p['death_place'] );
			if ( ! $death && ! (int) $p['living'] && ( $p['birth_date'] && FAMST_DB::year_of( $p['birth_date'] ) && FAMST_DB::year_of( $p['birth_date'] ) < (int) gmdate( 'Y' ) - 110 ) ) {
				$death = array( '1 DEAT Y' );
			}
			$l = array_merge( $l, $death );
			if ( trim( (string) $p['notes'] ) !== '' ) {
				$l = array_merge( $l, self::text_lines( 1, 'NOTE', $p['notes'] ) );
			}
			if ( isset( $media[ $id ] ) ) {
				foreach ( $media[ $id ] as $m ) {
					$url = wp_get_attachment_url( (int) $m['attachment_id'] );
					if ( ! $url ) {
						continue;
					}
					$ext   = strtolower( pathinfo( wp_parse_url( $url, PHP_URL_PATH ), PATHINFO_EXTENSION ) );
					$title = '' !== $m['title'] ? $m['title'] : get_the_title( (int) $m['attachment_id'] );
					$label = isset( $doc_labels[ $m['doc_type'] ] ) ? $doc_labels[ $m['doc_type'] ] : '';
					$l[]   = '1 OBJE';
					$l[]   = '2 FILE ' . $url;
					$l[]   = '3 FORM ' . ( 'jpeg' === $ext ? 'jpg' : $ext );
					$l[]   = '2 TITL ' . trim( $label . ': ' . $title . ( $m['doc_date'] ? ' (' . $m['doc_date'] . ')' : '' ), ': ' );
				}
			}
			if ( isset( $famc[ $id ] ) ) {
				foreach ( $famc[ $id ] as $fid ) {
					$l[] = "1 FAMC @F$fid@";
				}
			}
			if ( isset( $fams[ $id ] ) ) {
				foreach ( $fams[ $id ] as $fid ) {
					$l[] = "1 FAMS @F$fid@";
				}
			}
		}

		foreach ( $families as $f ) {
			$fid = (int) $f['id'];
			$l[] = "0 @F$fid@ FAM";
			if ( (int) $f['partner1_id'] ) {
				$l[] = '1 HUSB @I' . (int) $f['partner1_id'] . '@';
			}
			if ( (int) $f['partner2_id'] ) {
				$l[] = '1 WIFE @I' . (int) $f['partner2_id'] . '@';
			}
			$l = array_merge( $l, self::event( 'MARR', $f['marriage_date'], $f['marriage_place'] ) );
			if ( isset( $kids[ $fid ] ) ) {
				foreach ( $kids[ $fid ] as $cid ) {
					$l[] = "1 CHIL @I$cid@";
				}
			}
		}
		$l[] = '0 TRLR';
		return implode( "\r\n", $l ) . "\r\n";
	}

	/* ------------------------------------------------------------------ */
	/* Import                                                              */
	/* ------------------------------------------------------------------ */

	protected static function parse( $content ) {
		$content = preg_replace( '/^\xEF\xBB\xBF/', '', $content );
		if ( ! mb_check_encoding( $content, 'UTF-8' ) ) {
			$content = mb_convert_encoding( $content, 'UTF-8', 'Windows-1252' );
		}
		$lines   = preg_split( '/\r\n|\r|\n/', $content );
		$records = array();
		$stack   = array();
		foreach ( $lines as $line ) {
			if ( ! preg_match( '/^\s*(\d+)\s+(?:(@[^@]+@)\s+)?(\S+)(?:\s(.*))?$/', $line, $m ) ) {
				continue;
			}
			$lvl  = (int) $m[1];
			$node = (object) array(
				'xref'     => $m[2],
				'tag'      => strtoupper( $m[3] ),
				'value'    => isset( $m[4] ) ? $m[4] : '',
				'children' => array(),
			);
			if ( 0 === $lvl ) {
				$records[] = $node;
				$stack     = array( 0 => $node );
				continue;
			}
			if ( ! isset( $stack[ $lvl - 1 ] ) ) {
				continue;
			}
			$stack[ $lvl - 1 ]->children[] = $node;
			$stack[ $lvl ]                 = $node;
			foreach ( array_keys( $stack ) as $k ) {
				if ( $k > $lvl ) {
					unset( $stack[ $k ] );
				}
			}
		}
		return $records;
	}

	protected static function first( $node, $tag ) {
		foreach ( $node->children as $c ) {
			if ( $c->tag === $tag ) {
				return $c;
			}
		}
		return null;
	}

	protected static function all( $node, $tag ) {
		$out = array();
		foreach ( $node->children as $c ) {
			if ( $c->tag === $tag ) {
				$out[] = $c;
			}
		}
		return $out;
	}

	protected static function text( $node ) {
		$t = $node->value;
		foreach ( $node->children as $c ) {
			if ( 'CONT' === $c->tag ) {
				$t .= "\n" . $c->value;
			} elseif ( 'CONC' === $c->tag ) {
				$t .= $c->value;
			}
		}
		return $t;
	}

	protected static function sub_value( $node, $tag ) {
		$c = $node ? self::first( $node, $tag ) : null;
		return $c ? trim( $c->value ) : '';
	}

	protected static function event_data( $indi, $tags ) {
		foreach ( $tags as $tag ) {
			$e = self::first( $indi, $tag );
			if ( $e ) {
				return array(
					'found' => true,
					'date'  => self::date_from_ged( self::sub_value( $e, 'DATE' ) ),
					'place' => self::sub_value( $e, 'PLAC' ),
					'tag'   => $tag,
				);
			}
		}
		return array(
			'found' => false,
			'date'  => '',
			'place' => '',
			'tag'   => '',
		);
	}

	/**
	 * Importiert eine GEDCOM-Datei.
	 *
	 * @return array|WP_Error Anzahl importierter Personen/Familien.
	 */
	public static function import( $content, $replace = false ) {
		global $wpdb;
		if ( function_exists( 'set_time_limit' ) ) {
			@set_time_limit( 600 ); // phpcs:ignore
		}
		$records = self::parse( $content );
		if ( ! $records || 'HEAD' !== $records[0]->tag ) {
			return new WP_Error( 'famst_gedcom', __( 'The file does not seem to be a valid GEDCOM file.', 'sippora-genealogy-tree' ) );
		}

		$notes = array();
		foreach ( $records as $r ) {
			if ( 'NOTE' === $r->tag && $r->xref ) {
				$notes[ $r->xref ] = self::text( $r );
			}
		}

		if ( $replace ) {
			FAMST_DB::truncate_all();
		}

		$map     = array();
		$persons = 0;
		$fams    = 0;
		$year    = (int) gmdate( 'Y' );

		foreach ( $records as $r ) {
			if ( 'INDI' !== $r->tag || ! $r->xref ) {
				continue;
			}
			$given      = '';
			$surname    = '';
			$birth_name = '';
			$primary    = null;
			foreach ( self::all( $r, 'NAME' ) as $n ) {
				$type = strtolower( self::sub_value( $n, 'TYPE' ) );
				$giv  = self::sub_value( $n, 'GIVN' );
				$sur  = self::sub_value( $n, 'SURN' );
				if ( preg_match( '#^(.*?)/(.*?)/(.*)$#', $n->value, $m ) ) {
					$giv = $giv ? $giv : trim( $m[1] . ' ' . $m[3] );
					$sur = $sur ? $sur : trim( $m[2] );
				} elseif ( ! $giv && ! $sur ) {
					$giv = trim( $n->value );
				}
				if ( in_array( $type, array( 'birth', 'maiden' ), true ) ) {
					$birth_name = $sur;
					if ( ! $primary ) {
						$given = $giv;
					}
					continue;
				}
				if ( ! $primary ) {
					$primary = $n;
					$given   = $giv;
					$surname = $sur;
				}
			}
			if ( ! $surname && $birth_name ) {
				$surname = $birth_name;
			}
			if ( $birth_name === $surname ) {
				$birth_name = '';
			}

			$birth = self::event_data( $r, array( 'BIRT', 'CHR', 'BAPM' ) );
			$death = self::event_data( $r, array( 'DEAT', 'BURI', 'CREM' ) );
			if ( $birth['found'] && 'BIRT' !== $birth['tag'] && $birth['date'] ) {
				/* translators: %s: baptism date. */
				$birth['date'] = sprintf( __( 'baptized %s', 'sippora-genealogy-tree' ), $birth['date'] );
			}
			if ( $death['found'] && 'DEAT' !== $death['tag'] && $death['date'] ) {
				/* translators: %s: burial date. */
				$death['date'] = sprintf( __( 'buried %s', 'sippora-genealogy-tree' ), $death['date'] );
			}

			$note_parts = array();
			foreach ( self::all( $r, 'NOTE' ) as $n ) {
				$v = trim( $n->value );
				if ( preg_match( '/^@[^@]+@$/', $v ) ) {
					if ( isset( $notes[ $v ] ) ) {
						$note_parts[] = $notes[ $v ];
					}
				} else {
					$note_parts[] = self::text( $n );
				}
			}

			$by     = FAMST_DB::year_of( $birth['date'] );
			// Als lebend gilt nur, wer keinen Tod hat und vor weniger als 100 Jahren geboren wurde.
			$living = ( ! $death['found'] && $by && $by > $year - 100 ) ? 1 : 0;

			$sex = strtoupper( substr( self::sub_value( $r, 'SEX' ), 0, 1 ) );
			$sex = in_array( $sex, array( 'M', 'F' ), true ) ? $sex : 'U';

			$id = FAMST_DB::create_person(
				array(
					'given_name'  => $given,
					'surname'     => $surname,
					'birth_name'  => $birth_name,
					'sex'         => $sex,
					'birth_date'  => $birth['date'],
					'birth_place' => $birth['place'],
					'death_date'  => $death['date'],
					'death_place' => $death['place'],
					'occupation'  => self::sub_value( $r, 'OCCU' ),
					'living'      => $living,
					'notes'       => implode( "\n\n", $note_parts ),
				)
			);
			if ( $id ) {
				$map[ $r->xref ] = $id;
				$persons++;
			}
		}

		foreach ( $records as $r ) {
			if ( 'FAM' !== $r->tag ) {
				continue;
			}
			$h    = self::sub_value( $r, 'HUSB' );
			$w    = self::sub_value( $r, 'WIFE' );
			$marr = self::event_data( $r, array( 'MARR', 'ENGA' ) );
			$fid  = FAMST_DB::create_family(
				isset( $map[ $h ] ) ? $map[ $h ] : 0,
				isset( $map[ $w ] ) ? $map[ $w ] : 0,
				array(
					'marriage_date'  => $marr['date'],
					'marriage_place' => $marr['place'],
				)
			);
			if ( ! $fid ) {
				continue;
			}
			$fams++;
			$sort = 0;
			foreach ( self::all( $r, 'CHIL' ) as $c ) {
				$x = trim( $c->value );
				if ( ! isset( $map[ $x ] ) ) {
					continue;
				}
				$wpdb->query( // phpcs:ignore
					$wpdb->prepare(
						'INSERT IGNORE INTO ' . FAMST_DB::t( 'children' ) . ' (family_id, child_id, sort) VALUES (%d, %d, %d)', // phpcs:ignore
						$fid,
						$map[ $x ],
						$sort++
					)
				);
			}
		}
		FAMST_DB::cleanup_families();

		return array(
			'persons'  => $persons,
			'families' => $fams,
		);
	}
}
