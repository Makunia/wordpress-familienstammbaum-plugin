<?php
/**
 * Admin-Bereich: Stammbaum-Editor, Personenliste, Import/Export, Einstellungen.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class FST_Admin {

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_action( 'admin_post_fst_export', array( __CLASS__, 'handle_export' ) );
		add_action( 'admin_post_fst_import', array( __CLASS__, 'handle_import' ) );
		add_action( 'admin_post_fst_delete_person', array( __CLASS__, 'handle_delete' ) );
		add_action( 'admin_notices', array( __CLASS__, 'notices' ) );
	}

	public static function menu() {
		add_menu_page( 'Familienstammbaum', 'Stammbaum', 'fst_edit_tree', 'fst-tree', array( __CLASS__, 'page_tree' ), 'dashicons-networking', 26 );
		add_submenu_page( 'fst-tree', 'Stammbaum', 'Stammbaum', 'fst_edit_tree', 'fst-tree', array( __CLASS__, 'page_tree' ) );
		add_submenu_page( 'fst-tree', 'Personen', 'Personen', 'fst_edit_tree', 'fst-persons', array( __CLASS__, 'page_persons' ) );
		add_submenu_page( 'fst-tree', 'Import / Export', 'Import / Export', 'fst_edit_tree', 'fst-gedcom', array( __CLASS__, 'page_gedcom' ) );
		add_submenu_page( 'fst-tree', 'Einstellungen', 'Einstellungen', 'manage_options', 'fst-settings', array( __CLASS__, 'page_settings' ) );
	}

	public static function notices() {
		if ( empty( $_GET['page'] ) || 0 !== strpos( sanitize_key( $_GET['page'] ), 'fst-' ) ) { // phpcs:ignore
			return;
		}
		if ( isset( $_GET['fst_msg'] ) ) { // phpcs:ignore
			$msg  = sanitize_text_field( wp_unslash( $_GET['fst_msg'] ) ); // phpcs:ignore
			$type = ( isset( $_GET['fst_err'] ) ) ? 'error' : 'success'; // phpcs:ignore
			echo '<div class="notice notice-' . esc_attr( $type ) . ' is-dismissible"><p>' . esc_html( $msg ) . '</p></div>';
		}
	}

	protected static function redirect( $page, $msg, $error = false, $extra = array() ) {
		$args = array_merge(
			array(
				'page'    => $page,
				'fst_msg' => rawurlencode( $msg ),
			),
			$extra
		);
		if ( $error ) {
			$args['fst_err'] = 1;
		}
		wp_safe_redirect( add_query_arg( $args, admin_url( 'admin.php' ) ) );
		exit;
	}

	/* ------------------------------------------------------------------ */
	/* Seiten                                                              */
	/* ------------------------------------------------------------------ */

	public static function page_tree() {
		$root = isset( $_GET['person'] ) ? absint( $_GET['person'] ) : 0; // phpcs:ignore
		echo '<div class="wrap fst-admin-wrap"><h1 class="wp-heading-inline">Familienstammbaum</h1>';
		echo '<p class="description">Klicken Sie auf eine Person, um Details zu sehen und Angehörige hinzuzufügen. Mit dem Pfeil (›) am Rand gelangen Sie zu weiteren Generationen; Doppelklick macht eine Person zur Hauptperson. Im Frontend binden Sie den Baum mit <code>[familienstammbaum]</code> ein.</p>';
		echo FST_Assets::render_app( // phpcs:ignore
			array(
				'root'     => $root,
				'editable' => true,
				'height'   => '78vh',
			)
		);
		echo '</div>';
	}

	public static function page_persons() {
		$search = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : ''; // phpcs:ignore
		$paged  = max( 1, isset( $_GET['paged'] ) ? absint( $_GET['paged'] ) : 1 ); // phpcs:ignore
		$per    = 50;
		$res    = FST_DB::search_persons( $search, $per, ( $paged - 1 ) * $per );
		$pages  = max( 1, (int) ceil( $res['total'] / $per ) );
		$sex    = array(
			'M' => 'männlich',
			'F' => 'weiblich',
			'U' => 'unbekannt',
		);
		?>
		<div class="wrap">
			<h1 class="wp-heading-inline">Personen</h1>
			<a class="page-title-action" href="<?php echo esc_url( admin_url( 'admin.php?page=fst-tree' ) ); ?>">Im Stammbaum bearbeiten</a>
			<hr class="wp-header-end">
			<form method="get">
				<input type="hidden" name="page" value="fst-persons">
				<p class="search-box">
					<label class="screen-reader-text" for="fst-s">Personen suchen</label>
					<input type="search" id="fst-s" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="Name, Jahr oder ID">
					<input type="submit" class="button" value="Suchen">
				</p>
			</form>
			<p><?php echo esc_html( sprintf( '%d Person(en) gefunden.', $res['total'] ) ); ?></p>
			<table class="wp-list-table widefat fixed striped">
				<thead><tr>
					<th style="width:70px">ID</th><th>Name</th><th>Geschlecht</th><th>Geburt</th><th>Tod</th><th style="width:240px">Aktionen</th>
				</tr></thead>
				<tbody>
				<?php if ( ! $res['items'] ) : ?>
					<tr><td colspan="6">Keine Personen vorhanden. Legen Sie die erste Person im <a href="<?php echo esc_url( admin_url( 'admin.php?page=fst-tree' ) ); ?>">Stammbaum</a> an oder importieren Sie eine GEDCOM-Datei.</td></tr>
				<?php endif; ?>
				<?php foreach ( $res['items'] as $p ) : ?>
					<?php
					$del = wp_nonce_url( admin_url( 'admin-post.php?action=fst_delete_person&id=' . (int) $p['id'] ), 'fst_delete_' . (int) $p['id'] );
					?>
					<tr>
						<td><?php echo (int) $p['id']; ?></td>
						<td><strong><a href="<?php echo esc_url( admin_url( 'admin.php?page=fst-tree&person=' . (int) $p['id'] ) ); ?>"><?php echo esc_html( trim( $p['given_name'] . ' ' . $p['surname'] ) ); ?></a></strong>
							<?php if ( $p['birth_name'] ) : ?><br><small>geb. <?php echo esc_html( $p['birth_name'] ); ?></small><?php endif; ?>
							<?php if ( $p['living'] ) : ?><br><small><em>lebt</em></small><?php endif; ?>
						</td>
						<td><?php echo esc_html( $sex[ $p['sex'] ] ?? '' ); ?></td>
						<td><?php echo esc_html( trim( $p['birth_date'] . ' ' . ( $p['birth_place'] ? 'in ' . $p['birth_place'] : '' ) ) ); ?></td>
						<td><?php echo esc_html( trim( $p['death_date'] . ' ' . ( $p['death_place'] ? 'in ' . $p['death_place'] : '' ) ) ); ?></td>
						<td>
							<a class="button button-small" href="<?php echo esc_url( admin_url( 'admin.php?page=fst-tree&person=' . (int) $p['id'] ) ); ?>">Im Baum öffnen</a>
							<a class="button button-small" style="color:#b32d2e" href="<?php echo esc_url( $del ); ?>" onclick="return confirm('Diese Person wirklich löschen? Alle Verbindungen zu ihr werden entfernt.');">Löschen</a>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			<?php if ( $pages > 1 ) : ?>
				<div class="tablenav"><div class="tablenav-pages">
				<?php
				echo wp_kses_post(
					paginate_links(
						array(
							'base'    => add_query_arg( 'paged', '%#%' ),
							'format'  => '',
							'current' => $paged,
							'total'   => $pages,
						)
					)
				);
				?>
				</div></div>
			<?php endif; ?>
		</div>
		<?php
	}

	public static function page_gedcom() {
		$count = FST_DB::count_persons();
		?>
		<div class="wrap">
			<h1>Import / Export</h1>
			<p>GEDCOM ist das Standard-Austauschformat für Genealogie-Programme (z.&nbsp;B. Ahnenblatt, Ancestry, MyHeritage, Gramps, FamilySearch).</p>

			<div class="card" style="max-width:720px">
				<h2>Export</h2>
				<p>Aktuell gespeichert: <strong><?php echo (int) $count; ?></strong> Personen.</p>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="fst_export">
					<?php wp_nonce_field( 'fst_export' ); ?>
					<p><button class="button button-primary">GEDCOM-Datei herunterladen</button></p>
				</form>
			</div>

			<div class="card" style="max-width:720px">
				<h2>Import</h2>
				<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="fst_import">
					<?php wp_nonce_field( 'fst_import' ); ?>
					<p><input type="file" name="gedcom" accept=".ged,.gedcom,text/plain" required></p>
					<p><label><input type="checkbox" name="replace" value="1"> Vorhandene Stammbaum-Daten vor dem Import <strong>vollständig löschen</strong></label></p>
					<p class="description">Ohne diese Option werden die Personen zusätzlich angelegt (mögliche Dubletten). Importiert werden Namen, Geschlecht, Geburt/Taufe, Tod/Begräbnis, Beruf, Notizen, Ehen und Eltern-Kind-Beziehungen.</p>
					<p><button class="button button-primary">Importieren</button></p>
				</form>
			</div>
		</div>
		<?php
	}

	public static function register_settings() {
		register_setting(
			'fst_settings_group',
			'fst_settings',
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize_settings' ),
			)
		);
	}

	public static function sanitize_settings( $in ) {
		$in = (array) $in;
		return array(
			'public_view'         => empty( $in['public_view'] ) ? 0 : 1,
			'hide_living'         => empty( $in['hide_living'] ) ? 0 : 1,
			'living_show_name'    => empty( $in['living_show_name'] ) ? 0 : 1,
			'living_show_birth'   => empty( $in['living_show_birth'] ) ? 0 : 1,
			'living_roles'        => array_values( array_intersect( array_map( 'sanitize_key', (array) ( $in['living_roles'] ?? array() ) ), array_keys( wp_roles()->get_names() ) ) ),
			'default_root'        => isset( $in['default_root'] ) ? absint( $in['default_root'] ) : 0,
			'generations'         => isset( $in['generations'] ) ? max( 2, min( 7, absint( $in['generations'] ) ) ) : 4,
			'frontend_edit'       => empty( $in['frontend_edit'] ) ? 0 : 1,
			'delete_on_uninstall' => empty( $in['delete_on_uninstall'] ) ? 0 : 1,
		);
	}

	public static function page_settings() {
		$s    = fst_settings();
		$root = $s['default_root'] ? FST_DB::get_person( $s['default_root'] ) : null;
		?>
		<div class="wrap">
			<h1>Stammbaum – Einstellungen</h1>
			<form method="post" action="options.php">
				<?php settings_fields( 'fst_settings_group' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row">Sichtbarkeit</th>
						<td><label><input type="checkbox" name="fst_settings[public_view]" value="1" <?php checked( $s['public_view'] ); ?>> Stammbaum auch für nicht angemeldete Besucher anzeigen</label></td>
					</tr>
					<tr>
						<th scope="row">Datenschutz</th>
						<td><label><input type="checkbox" name="fst_settings[hide_living]" value="1" <?php checked( $s['hide_living'] ); ?>> Als „lebend“ markierte Personen anonymisieren</label>
						<p class="description">Empfohlen (DSGVO): Daten und Fotos lebender Personen werden dann ausgeblendet; ohne weitere Freigabe erscheint nur „Lebende Person“.</p></td>
					</tr>
					<tr>
						<th scope="row">Lebende Personen trotzdem zeigen mit</th>
						<td>
							<label><input type="checkbox" name="fst_settings[living_show_name]" value="1" <?php checked( $s['living_show_name'] ); ?>> Name (Vor-, Nach- und Geburtsname)</label><br>
							<label><input type="checkbox" name="fst_settings[living_show_birth]" value="1" <?php checked( $s['living_show_birth'] ); ?>> Geburtsdatum</label>
							<p class="description">Gilt nur, wenn die Anonymisierung oben aktiv ist. Geburtsort, Foto, Beruf, Notizen und Heiratsdaten bleiben immer verborgen.</p>
						</td>
					</tr>
					<tr>
						<th scope="row">Wer sieht lebende Personen vollständig?</th>
						<td>
							<?php
							foreach ( wp_roles()->get_names() as $fst_role_key => $fst_role_name ) :
								$fst_role   = get_role( $fst_role_key );
								$fst_always = $fst_role && $fst_role->has_cap( 'fst_edit_tree' );
								?>
								<label><input type="checkbox" name="fst_settings[living_roles][]" value="<?php echo esc_attr( $fst_role_key ); ?>"
									<?php checked( $fst_always || in_array( $fst_role_key, (array) $s['living_roles'], true ) ); ?> <?php disabled( $fst_always ); ?>>
									<?php echo esc_html( translate_user_role( $fst_role_name ) ); ?><?php echo $fst_always ? ' <em>(immer – darf den Stammbaum bearbeiten)</em>' : ''; ?></label><br>
							<?php endforeach; ?>
							<p class="description">Alle anderen – nicht angemeldete Besucher und angemeldete Benutzer ohne freigegebene Rolle – sehen lebende Personen nur anonymisiert.
							<?php
							if ( get_option( 'users_can_register' ) ) :
								$fst_default_role = (string) get_option( 'default_role', 'subscriber' );
								$fst_role_names   = wp_roles()->get_names();
								?>
								<br><strong>Achtung:</strong> Auf dieser Seite kann sich jeder registrieren. Neue Benutzer erhalten die Rolle „<?php echo esc_html( isset( $fst_role_names[ $fst_default_role ] ) ? translate_user_role( $fst_role_names[ $fst_default_role ] ) : $fst_default_role ); ?>“ – diese Rolle sollte hier nicht freigegeben sein.
							<?php endif; ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="fst-root">Startperson (ID)</label></th>
						<td><input type="number" min="0" id="fst-root" name="fst_settings[default_root]" value="<?php echo (int) $s['default_root']; ?>" class="small-text">
						<?php if ( $root ) : ?><span class="description"><?php echo esc_html( trim( $root['given_name'] . ' ' . $root['surname'] ) ); ?></span><?php endif; ?>
						<p class="description">Person, mit der der Stammbaum standardmäßig geöffnet wird. Die ID steht auf jeder Personenkarte.</p></td>
					</tr>
					<tr>
						<th scope="row"><label for="fst-gen">Generationen</label></th>
						<td><select id="fst-gen" name="fst_settings[generations]">
							<?php for ( $i = 2; $i <= 7; $i++ ) : ?>
								<option value="<?php echo (int) $i; ?>" <?php selected( (int) $s['generations'], $i ); ?>><?php echo (int) $i; ?></option>
							<?php endfor; ?>
						</select></td>
					</tr>
					<tr>
						<th scope="row">Bearbeitung im Frontend</th>
						<td><label><input type="checkbox" name="fst_settings[frontend_edit]" value="1" <?php checked( $s['frontend_edit'] ); ?>> Berechtigte Benutzer (Administratoren, Redakteure) dürfen den Baum direkt auf der Webseite bearbeiten</label></td>
					</tr>
					<tr>
						<th scope="row">Deinstallation</th>
						<td><label><input type="checkbox" name="fst_settings[delete_on_uninstall]" value="1" <?php checked( $s['delete_on_uninstall'] ); ?>> Beim Löschen des Plugins alle Stammbaum-Daten unwiderruflich entfernen</label></td>
					</tr>
				</table>
				<?php submit_button(); ?>
			</form>

			<h2>Einbindung per Shortcode</h2>
			<p><code>[familienstammbaum]</code> – Stammbaum mit Startperson und Standard-Einstellungen</p>
			<p><code>[familienstammbaum person="12" generationen="5" ansicht="nachkommen" hoehe="800px" bearbeiten="nein"]</code></p>
			<ul style="list-style:disc;padding-left:20px">
				<li><code>person</code> – ID der Startperson</li>
				<li><code>generationen</code> – 2 bis 7</li>
				<li><code>ansicht</code> – <code>vorfahren</code> (Standard) oder <code>nachkommen</code></li>
				<li><code>hoehe</code> – Höhe des Bereichs, z.&nbsp;B. <code>800px</code> oder <code>80vh</code></li>
				<li><code>bearbeiten="nein"</code> – Bearbeitung auf dieser Seite immer ausschalten</li>
			</ul>
			<p>Berechtigung zum Bearbeiten: Fähigkeit <code>fst_edit_tree</code> (bei Aktivierung an Administratoren und Redakteure vergeben).</p>
		</div>
		<?php
	}

	/* ------------------------------------------------------------------ */
	/* Aktionen                                                            */
	/* ------------------------------------------------------------------ */

	public static function handle_export() {
		if ( ! current_user_can( 'fst_edit_tree' ) ) {
			wp_die( 'Keine Berechtigung.' );
		}
		check_admin_referer( 'fst_export' );
		$ged  = FST_Gedcom::export();
		$name = 'stammbaum-' . gmdate( 'Y-m-d' ) . '.ged';
		nocache_headers();
		header( 'Content-Type: text/plain; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . $name . '"' );
		header( 'Content-Length: ' . strlen( $ged ) );
		echo $ged; // phpcs:ignore
		exit;
	}

	public static function handle_import() {
		if ( ! current_user_can( 'fst_edit_tree' ) ) {
			wp_die( 'Keine Berechtigung.' );
		}
		check_admin_referer( 'fst_import' );
		if ( empty( $_FILES['gedcom']['tmp_name'] ) || ! is_uploaded_file( $_FILES['gedcom']['tmp_name'] ) ) { // phpcs:ignore
			self::redirect( 'fst-gedcom', 'Keine Datei hochgeladen.', true );
		}
		if ( (int) $_FILES['gedcom']['size'] > 50 * MB_IN_BYTES ) {
			self::redirect( 'fst-gedcom', 'Die Datei ist zu groß (max. 50 MB).', true );
		}
		$content = file_get_contents( $_FILES['gedcom']['tmp_name'] ); // phpcs:ignore
		$res     = FST_Gedcom::import( (string) $content, ! empty( $_POST['replace'] ) );
		if ( is_wp_error( $res ) ) {
			self::redirect( 'fst-gedcom', $res->get_error_message(), true );
		}
		self::redirect( 'fst-gedcom', sprintf( 'Import abgeschlossen: %d Personen und %d Familien importiert.', $res['persons'], $res['families'] ) );
	}

	public static function handle_delete() {
		$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
		if ( ! current_user_can( 'fst_edit_tree' ) ) {
			wp_die( 'Keine Berechtigung.' );
		}
		check_admin_referer( 'fst_delete_' . $id );
		FST_DB::delete_person( $id );
		self::redirect( 'fst-persons', 'Person gelöscht.' );
	}
}
