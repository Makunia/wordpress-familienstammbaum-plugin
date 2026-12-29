<?php
/**
 * Admin area: tree editor, person list, import/export, settings.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class FAMST_Admin {

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_action( 'admin_post_famst_export', array( __CLASS__, 'handle_export' ) );
		add_action( 'admin_post_famst_import', array( __CLASS__, 'handle_import' ) );
		add_action( 'admin_post_famst_delete_person', array( __CLASS__, 'handle_delete' ) );
		add_action( 'admin_notices', array( __CLASS__, 'notices' ) );
	}

	public static function menu() {
		$tree = __( 'Family Tree', 'sippora-genealogy-tree' );
		add_menu_page( $tree, $tree, 'famst_edit_tree', 'famst-tree', array( __CLASS__, 'page_tree' ), 'dashicons-networking', 26 );
		add_submenu_page( 'famst-tree', $tree, $tree, 'famst_edit_tree', 'famst-tree', array( __CLASS__, 'page_tree' ) );
		add_submenu_page( 'famst-tree', __( 'Persons', 'sippora-genealogy-tree' ), __( 'Persons', 'sippora-genealogy-tree' ), 'famst_edit_tree', 'famst-persons', array( __CLASS__, 'page_persons' ) );
		add_submenu_page( 'famst-tree', __( 'Import / Export', 'sippora-genealogy-tree' ), __( 'Import / Export', 'sippora-genealogy-tree' ), 'famst_edit_tree', 'famst-gedcom', array( __CLASS__, 'page_gedcom' ) );
		add_submenu_page( 'famst-tree', __( 'Settings', 'sippora-genealogy-tree' ), __( 'Settings', 'sippora-genealogy-tree' ), 'manage_options', 'famst-settings', array( __CLASS__, 'page_settings' ) );
	}

	public static function notices() {
		if ( empty( $_GET['page'] ) || 0 !== strpos( sanitize_key( $_GET['page'] ), 'famst-' ) ) { // phpcs:ignore
			return;
		}
		if ( isset( $_GET['famst_msg'] ) ) { // phpcs:ignore
			$msg  = sanitize_text_field( wp_unslash( $_GET['famst_msg'] ) ); // phpcs:ignore
			$type = ( isset( $_GET['famst_err'] ) ) ? 'error' : 'success'; // phpcs:ignore
			echo '<div class="notice notice-' . esc_attr( $type ) . ' is-dismissible"><p>' . esc_html( $msg ) . '</p></div>';
		}
	}

	protected static function redirect( $page, $msg, $error = false, $extra = array() ) {
		$args = array_merge(
			array(
				'page'    => $page,
				'famst_msg' => rawurlencode( $msg ),
			),
			$extra
		);
		if ( $error ) {
			$args['famst_err'] = 1;
		}
		wp_safe_redirect( add_query_arg( $args, admin_url( 'admin.php' ) ) );
		exit;
	}

	/* ------------------------------------------------------------------ */
	/* Pages                                                               */
	/* ------------------------------------------------------------------ */

	public static function page_tree() {
		$root = isset( $_GET['person'] ) ? absint( $_GET['person'] ) : 0; // phpcs:ignore
		echo '<div class="wrap famst-admin-wrap"><h1 class="wp-heading-inline">' . esc_html__( 'Family Tree', 'sippora-genealogy-tree' ) . '</h1>';
		echo '<p class="description">' . wp_kses(
			__( 'Click a person to see details and add relatives. The arrow (›) at the edge takes you to further generations; double-click makes a person the main person. On your site, embed the tree with <code>[sippora]</code>.', 'sippora-genealogy-tree' ),
			array( 'code' => array() )
		) . '</p>';
		echo wp_kses(
			FAMST_Assets::render_app(
				array(
					'root'     => $root,
					'editable' => true,
					'height'   => '78vh',
				)
			),
			FAMST_Assets::allowed_html()
		);
		echo '</div>';
	}

	public static function page_persons() {
		$search = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : ''; // phpcs:ignore
		$paged  = max( 1, isset( $_GET['paged'] ) ? absint( $_GET['paged'] ) : 1 ); // phpcs:ignore
		$per    = 50;
		$res    = FAMST_DB::search_persons( $search, $per, ( $paged - 1 ) * $per );
		$pages  = max( 1, (int) ceil( $res['total'] / $per ) );
		$sex    = array(
			'M' => __( 'male', 'sippora-genealogy-tree' ),
			'F' => __( 'female', 'sippora-genealogy-tree' ),
			'U' => __( 'unknown', 'sippora-genealogy-tree' ),
		);
		?>
		<div class="wrap">
			<h1 class="wp-heading-inline"><?php esc_html_e( 'Persons', 'sippora-genealogy-tree' ); ?></h1>
			<a class="page-title-action" href="<?php echo esc_url( admin_url( 'admin.php?page=famst-tree' ) ); ?>"><?php esc_html_e( 'Edit in the tree', 'sippora-genealogy-tree' ); ?></a>
			<hr class="wp-header-end">
			<form method="get">
				<input type="hidden" name="page" value="famst-persons">
				<p class="search-box">
					<label class="screen-reader-text" for="famst-s"><?php esc_html_e( 'Search persons', 'sippora-genealogy-tree' ); ?></label>
					<input type="search" id="famst-s" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Name, year or ID', 'sippora-genealogy-tree' ); ?>">
					<input type="submit" class="button" value="<?php esc_attr_e( 'Search', 'sippora-genealogy-tree' ); ?>">
				</p>
			</form>
			<p><?php echo esc_html( sprintf( /* translators: %d: number of persons. */ _n( '%d person found.', '%d persons found.', $res['total'], 'sippora-genealogy-tree' ), $res['total'] ) ); ?></p>
			<table class="wp-list-table widefat fixed striped">
				<thead><tr>
					<th style="width:70px"><?php esc_html_e( 'ID', 'sippora-genealogy-tree' ); ?></th><th><?php esc_html_e( 'Name', 'sippora-genealogy-tree' ); ?></th><th><?php esc_html_e( 'Sex', 'sippora-genealogy-tree' ); ?></th><th><?php esc_html_e( 'Birth', 'sippora-genealogy-tree' ); ?></th><th><?php esc_html_e( 'Death', 'sippora-genealogy-tree' ); ?></th><th style="width:240px"><?php esc_html_e( 'Actions', 'sippora-genealogy-tree' ); ?></th>
				</tr></thead>
				<tbody>
				<?php if ( ! $res['items'] ) : ?>
					<tr><td colspan="6">
					<?php
					printf(
						/* translators: %s: link to the tree editor. */
						esc_html__( 'No persons yet. Create the first person in the %s or import a GEDCOM file.', 'sippora-genealogy-tree' ),
						'<a href="' . esc_url( admin_url( 'admin.php?page=famst-tree' ) ) . '">' . esc_html__( 'family tree', 'sippora-genealogy-tree' ) . '</a>'
					);
					?>
					</td></tr>
				<?php endif; ?>
				<?php foreach ( $res['items'] as $p ) : ?>
					<?php
					$del = wp_nonce_url( admin_url( 'admin-post.php?action=famst_delete_person&id=' . (int) $p['id'] ), 'famst_delete_' . (int) $p['id'] );
					?>
					<tr>
						<td><?php echo (int) $p['id']; ?></td>
						<td><strong><a href="<?php echo esc_url( admin_url( 'admin.php?page=famst-tree&person=' . (int) $p['id'] ) ); ?>"><?php echo esc_html( trim( $p['given_name'] . ' ' . $p['surname'] ) ); ?></a></strong>
							<?php if ( $p['birth_name'] ) : ?><br><small><?php echo esc_html( sprintf( /* translators: %s: birth name. */ __( 'née %s', 'sippora-genealogy-tree' ), $p['birth_name'] ) ); ?></small><?php endif; ?>
							<?php if ( $p['living'] ) : ?><br><small><em><?php esc_html_e( 'living', 'sippora-genealogy-tree' ); ?></em></small><?php endif; ?>
						</td>
						<td><?php echo esc_html( $sex[ $p['sex'] ] ?? '' ); ?></td>
						<td><?php echo esc_html( trim( $p['birth_date'] . ' ' . ( $p['birth_place'] ? sprintf( /* translators: %s: place. */ __( 'in %s', 'sippora-genealogy-tree' ), $p['birth_place'] ) : '' ) ) ); ?></td>
						<td><?php echo esc_html( trim( $p['death_date'] . ' ' . ( $p['death_place'] ? sprintf( /* translators: %s: place. */ __( 'in %s', 'sippora-genealogy-tree' ), $p['death_place'] ) : '' ) ) ); ?></td>
						<td>
							<a class="button button-small" href="<?php echo esc_url( admin_url( 'admin.php?page=famst-tree&person=' . (int) $p['id'] ) ); ?>"><?php esc_html_e( 'Open in tree', 'sippora-genealogy-tree' ); ?></a>
							<a class="button button-small" style="color:#b32d2e" href="<?php echo esc_url( $del ); ?>" onclick="return confirm(<?php echo esc_attr( wp_json_encode( __( 'Really delete this person? All links to them will be removed.', 'sippora-genealogy-tree' ) ) ); ?>);"><?php esc_html_e( 'Delete', 'sippora-genealogy-tree' ); ?></a>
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
		$count = FAMST_DB::count_persons();
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Import / Export', 'sippora-genealogy-tree' ); ?></h1>
			<p><?php esc_html_e( 'GEDCOM is the standard exchange format of genealogy programs (e.g. Ancestry, MyHeritage, Gramps, FamilySearch, Ahnenblatt).', 'sippora-genealogy-tree' ); ?></p>

			<div class="card" style="max-width:720px">
				<h2><?php esc_html_e( 'Export', 'sippora-genealogy-tree' ); ?></h2>
				<p><?php echo esc_html( sprintf( /* translators: %d: number of persons. */ _n( 'Currently stored: %d person.', 'Currently stored: %d persons.', $count, 'sippora-genealogy-tree' ), $count ) ); ?></p>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="famst_export">
					<?php wp_nonce_field( 'famst_export' ); ?>
					<p><button class="button button-primary"><?php esc_html_e( 'Download GEDCOM file', 'sippora-genealogy-tree' ); ?></button></p>
				</form>
			</div>

			<div class="card" style="max-width:720px">
				<h2><?php esc_html_e( 'Import', 'sippora-genealogy-tree' ); ?></h2>
				<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="famst_import">
					<?php wp_nonce_field( 'famst_import' ); ?>
					<p><input type="file" name="gedcom" accept=".ged,.gedcom,text/plain" required></p>
					<p><label><input type="checkbox" name="replace" value="1"> <?php echo wp_kses( __( '<strong>Delete all</strong> existing family tree data before the import', 'sippora-genealogy-tree' ), array( 'strong' => array() ) ); ?></label></p>
					<p class="description"><?php esc_html_e( 'Without this option the persons are added to the existing ones (possible duplicates). Imported are names, sex, birth/baptism, death/burial, occupation, notes, marriages and parent-child links.', 'sippora-genealogy-tree' ); ?></p>
					<p><button class="button button-primary"><?php esc_html_e( 'Start import', 'sippora-genealogy-tree' ); ?></button></p>
				</form>
			</div>
		</div>
		<?php
	}

	public static function register_settings() {
		register_setting(
			'famst_settings_group',
			'famst_settings',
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
		$s    = famst_settings();
		$root = $s['default_root'] ? FAMST_DB::get_person( $s['default_root'] ) : null;
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Family Tree – Settings', 'sippora-genealogy-tree' ); ?></h1>
			<form method="post" action="options.php">
				<?php settings_fields( 'famst_settings_group' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Visibility', 'sippora-genealogy-tree' ); ?></th>
						<td><label><input type="checkbox" name="famst_settings[public_view]" value="1" <?php checked( $s['public_view'] ); ?>> <?php esc_html_e( 'Show the family tree to visitors who are not logged in', 'sippora-genealogy-tree' ); ?></label></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Privacy', 'sippora-genealogy-tree' ); ?></th>
						<td><label><input type="checkbox" name="famst_settings[hide_living]" value="1" <?php checked( $s['hide_living'] ); ?>> <?php esc_html_e( 'Anonymize persons marked as “living”', 'sippora-genealogy-tree' ); ?></label>
						<p class="description"><?php esc_html_e( 'Recommended (GDPR): data and photos of living persons are hidden; without further release only “Living person” is shown.', 'sippora-genealogy-tree' ); ?></p></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Still show living persons with', 'sippora-genealogy-tree' ); ?></th>
						<td>
							<label><input type="checkbox" name="famst_settings[living_show_name]" value="1" <?php checked( $s['living_show_name'] ); ?>> <?php esc_html_e( 'Name (given name, surname and birth name)', 'sippora-genealogy-tree' ); ?></label><br>
							<label><input type="checkbox" name="famst_settings[living_show_birth]" value="1" <?php checked( $s['living_show_birth'] ); ?>> <?php esc_html_e( 'Date of birth', 'sippora-genealogy-tree' ); ?></label>
							<p class="description"><?php esc_html_e( 'Only applies when anonymization above is on. Place of birth, photo, occupation, notes and marriage data always stay hidden.', 'sippora-genealogy-tree' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Who sees living persons in full?', 'sippora-genealogy-tree' ); ?></th>
						<td>
							<?php
							foreach ( wp_roles()->get_names() as $famst_role_key => $famst_role_name ) :
								$famst_role   = get_role( $famst_role_key );
								$famst_always = $famst_role && $famst_role->has_cap( 'famst_edit_tree' );
								?>
								<label><input type="checkbox" name="famst_settings[living_roles][]" value="<?php echo esc_attr( $famst_role_key ); ?>"
									<?php checked( $famst_always || in_array( $famst_role_key, (array) $s['living_roles'], true ) ); ?> <?php disabled( $famst_always ); ?>>
									<?php echo esc_html( translate_user_role( $famst_role_name ) ); ?><?php echo $famst_always ? ' <em>' . esc_html__( '(always – may edit the family tree)', 'sippora-genealogy-tree' ) . '</em>' : ''; ?></label><br>
							<?php endforeach; ?>
							<p class="description"><?php esc_html_e( 'Everyone else – visitors who are not logged in and logged-in users without a released role – sees living persons only anonymized.', 'sippora-genealogy-tree' ); ?>
							<?php
							if ( get_option( 'users_can_register' ) ) :
								$famst_default_role = (string) get_option( 'default_role', 'subscriber' );
								$famst_role_names   = wp_roles()->get_names();
								?>
								<br><strong><?php esc_html_e( 'Warning:', 'sippora-genealogy-tree' ); ?></strong>
								<?php
								echo esc_html(
									sprintf(
										/* translators: %s: name of the default user role. */
										__( 'Anyone can register on this site. New users get the role “%s” – this role should not be released here.', 'sippora-genealogy-tree' ),
										isset( $famst_role_names[ $famst_default_role ] ) ? translate_user_role( $famst_role_names[ $famst_default_role ] ) : $famst_default_role
									)
								);
								?>
							<?php endif; ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="famst-root"><?php esc_html_e( 'Start person (ID)', 'sippora-genealogy-tree' ); ?></label></th>
						<td><input type="number" min="0" id="famst-root" name="famst_settings[default_root]" value="<?php echo (int) $s['default_root']; ?>" class="small-text">
						<?php if ( $root ) : ?><span class="description"><?php echo esc_html( trim( $root['given_name'] . ' ' . $root['surname'] ) ); ?></span><?php endif; ?>
						<p class="description"><?php esc_html_e( 'The person the family tree opens with by default. The ID is shown on every person card.', 'sippora-genealogy-tree' ); ?></p></td>
					</tr>
					<tr>
						<th scope="row"><label for="famst-gen"><?php esc_html_e( 'Generations', 'sippora-genealogy-tree' ); ?></label></th>
						<td><select id="famst-gen" name="famst_settings[generations]">
							<?php for ( $i = 2; $i <= 7; $i++ ) : ?>
								<option value="<?php echo (int) $i; ?>" <?php selected( (int) $s['generations'], $i ); ?>><?php echo (int) $i; ?></option>
							<?php endfor; ?>
						</select></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Editing on the site', 'sippora-genealogy-tree' ); ?></th>
						<td><label><input type="checkbox" name="famst_settings[frontend_edit]" value="1" <?php checked( $s['frontend_edit'] ); ?>> <?php esc_html_e( 'Authorized users (administrators, editors) may edit the tree directly on the website', 'sippora-genealogy-tree' ); ?></label></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Uninstall', 'sippora-genealogy-tree' ); ?></th>
						<td><label><input type="checkbox" name="famst_settings[delete_on_uninstall]" value="1" <?php checked( $s['delete_on_uninstall'] ); ?>> <?php esc_html_e( 'Permanently remove all family tree data when the plugin is deleted', 'sippora-genealogy-tree' ); ?></label></td>
					</tr>
				</table>
				<?php submit_button(); ?>
			</form>

			<h2><?php esc_html_e( 'Embedding with a shortcode', 'sippora-genealogy-tree' ); ?></h2>
			<p><code>[sippora]</code> – <?php esc_html_e( 'family tree with the start person and default settings', 'sippora-genealogy-tree' ); ?></p>
			<p><code>[sippora person="12" generations="5" view="descendants" height="800px" edit="no"]</code></p>
			<ul style="list-style:disc;padding-left:20px">
				<li><code>person</code> – <?php esc_html_e( 'ID of the start person', 'sippora-genealogy-tree' ); ?></li>
				<li><code>generations</code> – <?php esc_html_e( '2 to 7', 'sippora-genealogy-tree' ); ?></li>
				<li><code>view</code> – <?php echo wp_kses( __( '<code>ancestors</code> (default) or <code>descendants</code>', 'sippora-genealogy-tree' ), array( 'code' => array() ) ); ?></li>
				<li><code>height</code> – <?php echo wp_kses( __( 'height of the area, e.g. <code>800px</code> or <code>80vh</code>', 'sippora-genealogy-tree' ), array( 'code' => array() ) ); ?></li>
				<li><code>edit="no"</code> – <?php esc_html_e( 'always turn off editing on this page', 'sippora-genealogy-tree' ); ?></li>
			</ul>
			<p><?php echo wp_kses( __( 'The older shortcodes <code>[familienstammbaum]</code> and <code>[stammbaum]</code> keep working.', 'sippora-genealogy-tree' ), array( 'code' => array() ) ); ?></p>
			<p><?php echo wp_kses( __( 'The German attribute names also work: <code>generationen</code>, <code>ansicht="vorfahren|nachkommen"</code>, <code>hoehe</code>, <code>bearbeiten="nein"</code>.', 'sippora-genealogy-tree' ), array( 'code' => array() ) ); ?></p>
			<p><?php echo wp_kses( __( 'Permission to edit: capability <code>famst_edit_tree</code> (given to administrators and editors on activation).', 'sippora-genealogy-tree' ), array( 'code' => array() ) ); ?></p>

			<hr>
			<p class="description">
				<?php esc_html_e( 'Do you like the plugin? It is free – if it helps you with your family research, you can support its development:', 'sippora-genealogy-tree' ); ?>
				<a href="https://ko-fi.com/makunfox" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Support on Ko-fi', 'sippora-genealogy-tree' ); ?></a>
			</p>
		</div>
		<?php
	}

	/* ------------------------------------------------------------------ */
	/* Actions                                                             */
	/* ------------------------------------------------------------------ */

	public static function handle_export() {
		if ( ! current_user_can( 'famst_edit_tree' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'sippora-genealogy-tree' ) );
		}
		check_admin_referer( 'famst_export' );
		$ged  = FAMST_Gedcom::export();
		$name = 'stammbaum-' . gmdate( 'Y-m-d' ) . '.ged';
		nocache_headers();
		header( 'Content-Type: text/plain; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . $name . '"' );
		header( 'Content-Length: ' . strlen( $ged ) );
		echo $ged; // phpcs:ignore
		exit;
	}

	public static function handle_import() {
		if ( ! current_user_can( 'famst_edit_tree' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'sippora-genealogy-tree' ) );
		}
		check_admin_referer( 'famst_import' );
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- path of an uploaded temp file, checked with is_uploaded_file().
		$tmp = isset( $_FILES['gedcom']['tmp_name'] ) ? (string) $_FILES['gedcom']['tmp_name'] : '';
		if ( '' === $tmp || ! is_uploaded_file( $tmp ) ) {
			self::redirect( 'famst-gedcom', __( 'No file uploaded.', 'sippora-genealogy-tree' ), true );
		}
		$size = isset( $_FILES['gedcom']['size'] ) ? absint( $_FILES['gedcom']['size'] ) : 0;
		if ( $size > 50 * MB_IN_BYTES ) {
			self::redirect( 'famst-gedcom', __( 'The file is too large (max. 50 MB).', 'sippora-genealogy-tree' ), true );
		}
		$content = file_get_contents( $tmp ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local uploaded temp file.
		$res     = FAMST_Gedcom::import( (string) $content, ! empty( $_POST['replace'] ) );
		if ( is_wp_error( $res ) ) {
			self::redirect( 'famst-gedcom', $res->get_error_message(), true );
		}
		self::redirect( 'famst-gedcom', sprintf( /* translators: 1: number of persons, 2: number of families. */ __( 'Import finished. Persons: %1$d, families: %2$d.', 'sippora-genealogy-tree' ), $res['persons'], $res['families'] ) );
	}

	public static function handle_delete() {
		$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
		if ( ! current_user_can( 'famst_edit_tree' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'sippora-genealogy-tree' ) );
		}
		check_admin_referer( 'famst_delete_' . $id );
		FAMST_DB::delete_person( $id );
		self::redirect( 'famst-persons', __( 'Person deleted.', 'sippora-genealogy-tree' ) );
	}
}
