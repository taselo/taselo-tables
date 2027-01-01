<?php
/**
 * The panel of taselo.tables: a spreadsheet, a real preview, autosave, undo, draft and publish.
 *
 * Every change is kept in a draft. The site shows the published version until the draft is published.
 * Each save carries the number of the last one it knows, so two people cannot overwrite each other unnoticed.
 *
 * @package Taselo\Tables
 */

namespace Taselo\Tables;

use WP_REST_Request;
use WP_REST_Response;

defined( 'ABSPATH' ) || exit;

final class Editor {

	private const PAGE   = 'taselo_tables_frame';
	private const STYLES = 'taselo_tables_styles';

	public function __construct( private Plugin $plugin ) {}

	public function register(): void {
		add_action( 'rest_api_init', array( $this, 'routes' ) );
		add_action( 'template_redirect', array( $this, 'page' ), 0 );
		add_action( 'admin_enqueue_scripts', array( $this, 'clothes' ), 5 );
	}

	/** The panel expanded for who left it so, before the page is drawn. */
	public function clothes( string $hook ): void {
		if ( ! str_ends_with( $hook, '_page_taselo-tables' ) || ! current_user_can( $this->plugin->capability() ) ) {
			return;
		}
		wp_register_script( 'taselo-tables-expanded', false, array(), (string) $this->plugin->get( 'version' ), false );
		wp_add_inline_script( 'taselo-tables-expanded', 'try{if(localStorage.getItem(' . wp_json_encode( 'taseloTablesExpanded-' . get_current_user_id() ) . '))document.documentElement.classList.add("tsl-expanded")}catch(e){}' );
		wp_enqueue_script( 'taselo-tables-expanded' );
		// The panel puts the rows in order as the page does: it reads numbers and dates with the same script.
		wp_enqueue_script( 'taselo-tables-reads', $this->plugin->url( 'assets/js/tsl-tables.js' ), array(), (string) $this->plugin->get( 'version' ), true );
	}

	public function routes(): void {
		$allowed = fn() => current_user_can( $this->plugin->capability() );
		register_rest_route(
			'taselo/v1',
			'/tables/settings',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'settings' ),
				'permission_callback' => static fn() => current_user_can( 'manage_options' ),
			)
		);
		foreach ( array( 'preview', 'draft', 'discard', 'create', 'copy', 'rename', 'trash', 'styles', 'import', 'folder', 'fetch' ) as $name ) {
			register_rest_route(
				'taselo/v1',
				'/tables/' . $name,
				array(
					'methods'             => 'POST',
					'callback'            => array( $this, $name ),
					'permission_callback' => $allowed,
				)
			);
		}
	}

	/** The settings of the whole site, for administrators only. */
	public function settings( WP_REST_Request $request ): WP_REST_Response {
		Settings::save( (array) $request->get_json_params() );
		return new WP_REST_Response( Settings::now( $this->plugin ) );
	}

	/** The table asked for, if it is there. */
	private function asked( mixed $id ): ?string {
		$id = is_string( $id ) ? sanitize_key( $id ) : '';
		return '' !== $id && isset( $this->plugin->store()->collections()[ $id ] ) && current_user_can( 'edit_post', $this->plugin->store()->entry( $id ) ) ? $id : null;
	}

	private function wrong( string $code, string $message, int $status ): WP_REST_Response {
		return new WP_REST_Response( array( 'code' => $code, 'message' => $message ), $status );
	}

	private function gone(): WP_REST_Response {
		return $this->wrong( 'taselo_gone', __( 'This table has been deleted.', 'taselo-tables' ), 404 );
	}

	/** Unsaved data in, HTML out. */
	public function preview( WP_REST_Request $request ): WP_REST_Response {
		$clean = $this->plugin->clean( (array) $request->get_param( 'data' ) );
		$out   = array( 'html' => $clean['rows'] ? '<tsl-tables class="tsl tsl-block-tables"><div class="tsl-body">' . $this->plugin->render_html( $clean, $clean ) . '</div></tsl-tables>' : '' );
		// What each formula gives: the grid shows it under the formula.
		$cells = (array) apply_filters( 'taselo_tables_render_cells', $clean );
		$sums  = Formulas::results( (array) ( $cells['rows'] ?? $clean['rows'] ) );
		if ( $sums ) {
			$out['sums'] = $sums;
		}
		// Rows an add-on brings from elsewhere: the panel shows them in its cells too, as the add-on wants them there.
		if ( ! empty( $clean['source'] ) ) {
			$shown       = (array) apply_filters( 'taselo_tables_render_data', $clean );
			$out['rows'] = array_values( (array) apply_filters( 'taselo_tables_panel_rows', (array) ( $shown['rows'] ?? array() ), $shown ) );
		}
		return new WP_REST_Response( $out );
	}

	public function draft( WP_REST_Request $request ): WP_REST_Response {
		$store = $this->plugin->store();
		$id    = $this->asked( $request->get_param( 'collection' ) );
		if ( null === $id ) {
			return $this->gone();
		}
		if ( (int) $request->get_param( 'rev' ) !== $store->rev( $id ) && ! $request->get_param( 'force' ) ) {
			return $this->wrong( 'taselo_changed', __( 'Someone else has changed this table.', 'taselo-tables' ), 409 );
		}
		if ( ! is_array( $request->get_param( 'data' ) ) ) {
			return $this->wrong( 'taselo_no_data', __( 'WordPress could not save the table.', 'taselo-tables' ), 400 ); // never an empty table in place of the one there is
		}
		if ( is_string( $request->get_param( 'name' ) ) ) {
			$store->rename( $id, $request->get_param( 'name' ) );
		}
		$rev = $store->write( $id, $request->get_param( 'data' ) );
		if ( ! $rev || ( $request->get_param( 'publish' ) && ! $store->publish( $id ) ) ) {
			return $this->wrong( 'taselo_not_saved', __( 'WordPress could not save the table.', 'taselo-tables' ), 500 );
		}
		$info = $store->info( $id );
		return new WP_REST_Response( array( 'rev' => $rev, 'draft' => (bool) ( $info['draft'] ?? false ), 'live' => (bool) ( $info['live'] ?? false ) ) );
	}

	/** Back to the published version. */
	public function discard( WP_REST_Request $request ): WP_REST_Response {
		$id = $this->asked( $request->get_param( 'collection' ) );
		if ( null === $id ) {
			return $this->gone();
		}
		$this->plugin->store()->discard( $id );
		return new WP_REST_Response( array( 'data' => $this->plugin->clean( $this->plugin->store()->draft( $id ) ), 'rev' => $this->plugin->store()->rev( $id ) ) );
	}

	private function made( string $id ): WP_REST_Response {
		return '' === $id ? $this->wrong( 'taselo_not_made', __( 'WordPress could not save the table.', 'taselo-tables' ), 500 ) : new WP_REST_Response( array( 'id' => $id, 'name' => $this->plugin->store()->name( $id ) ) );
	}

	public function create( WP_REST_Request $request ): WP_REST_Response {
		$id = $this->plugin->store()->add( (string) $request->get_param( 'name' ), (array) $request->get_param( 'data' ) );
		if ( '' !== $id ) {
			$this->plugin->store()->put( $id, sanitize_key( (string) $request->get_param( 'folder' ) ) );
		}
		return $this->made( $id );
	}

	public function copy( WP_REST_Request $request ): WP_REST_Response {
		$id = $this->asked( $request->get_param( 'id' ) );
		if ( null === $id ) {
			return $this->gone();
		}
		$copy = $this->plugin->store()->create( $this->plugin->store()->name( $id ), $id );
		if ( '' !== $copy ) {
			$this->plugin->store()->put( $copy, $this->plugin->store()->folder( $id ) );
		}
		return $this->made( $copy );
	}

	public function rename( WP_REST_Request $request ): WP_REST_Response {
		$id = $this->asked( $request->get_param( 'id' ) );
		if ( null === $id ) {
			return $this->gone();
		}
		$this->plugin->store()->rename( $id, (string) $request->get_param( 'name' ) );
		return $this->lists();
	}

	private function lists( array $more = array() ): WP_REST_Response {
		return new WP_REST_Response( array( 'tables' => $this->tables(), 'trash' => $this->plugin->store()->buried(), 'folders' => $this->plugin->store()->folders() ) + $more );
	}

	public function trash( WP_REST_Request $request ): WP_REST_Response {
		$store = $this->plugin->store();
		$id    = is_string( $request->get_param( 'id' ) ) ? sanitize_key( $request->get_param( 'id' ) ) : '';
		$entry = '' !== $id ? $store->entry( $id ) : 0;
		if ( ! $entry || ! current_user_can( 'delete_post', $entry ) ) {
			return $this->lists();
		}
		match ( $request->get_param( 'action' ) ) {
			'move'    => $store->bury( $id ),
			'restore' => $store->unbury( $id ),
			'delete'  => $store->erase( $id ),
			default   => null,
		};
		return $this->lists();
	}

	public function import( WP_REST_Request $request ): WP_REST_Response {
		$from   = new Import( $this->plugin );
		$wanted = array();
		foreach ( (array) $request->get_param( 'ids' ) as $key => $ids ) {
			$wanted[ sanitize_key( (string) $key ) ] = array_map( 'strval', array_filter( (array) $ids, 'is_scalar' ) );
		}
		return $this->lists( $from->bring( $wanted, sanitize_key( (string) $request->get_param( 'folder' ) ) ) + array( 'import' => $from->tables() ) );
	}

	/**
	 * A file of cells at an address, read once: a sheet of Google Sheets, a file on Dropbox, OneDrive or SharePoint,
	 * an .xlsx or .csv on a site. The site fetches it (a browser may not read another site), and the panel reads it
	 * as it reads a file that is opened. Nothing stays linked: the table is a copy.
	 */
	public function fetch( WP_REST_Request $request ): WP_REST_Response {
		$url = trim( (string) $request->get_param( 'url' ) );
		if ( ! preg_match( '~^https?://~i', $url ) || '' === esc_url_raw( $url, array( 'http', 'https' ) ) ) {
			return $this->wrong( 'taselo_link', __( 'Paste the whole address, beginning with https://', 'taselo-tables' ), 400 );
		}
		$got = wp_safe_remote_get(
			Link::file( $url ),
			array(
				'timeout'             => 15,
				'redirection'         => 5,
				'limit_response_size' => Link::MOST,
				'headers'             => array( 'Accept' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet, text/csv, text/plain;q=0.8, */*;q=0.5' ),
			)
		);
		$read = Link::read( $got, $url );
		return '' !== $read['error'] ? $this->wrong( 'taselo_link', $read['error'], 400 ) : new WP_REST_Response( $read );
	}

	/** Folders: a new one, another name, away with it, or a table in it. */
	public function folder( WP_REST_Request $request ): WP_REST_Response {
		$store  = $this->plugin->store();
		$folder = sanitize_key( (string) $request->get_param( 'folder' ) );
		$name   = (string) $request->get_param( 'name' );
		switch ( $request->get_param( 'action' ) ) {
			case 'new':
				$folder = $store->name_folder( $name );
				break;
			case 'rename':
				$store->name_folder( $name, $folder );
				break;
			case 'delete':
				$store->drop_folder( $folder );
				break;
			case 'move':
				$id = $this->asked( $request->get_param( 'id' ) );
				if ( null === $id ) {
					return $this->gone();
				}
				$folder = '' !== $name ? $store->name_folder( $name ) : $folder;
				$store->put( $id, $folder );
		}
		return $this->lists( array( 'folder' => $folder ) );
	}

	/** @return array<int, array<string, mixed>> */
	private function my_styles(): array {
		$saved = get_option( self::STYLES, array() );
		return is_array( $saved ) ? array_values( $saved ) : array();
	}

	public function styles( WP_REST_Request $request ): WP_REST_Response {
		$keys = array_flip( Plugin::style_keys() );
		$out  = array();
		foreach ( array_slice( (array) $request->get_param( 'styles' ), 0, 200 ) as $style ) {
			$name = is_array( $style ) ? mb_substr( sanitize_text_field( (string) ( $style['name'] ?? '' ) ), 0, 40 ) : '';
			if ( '' !== $name ) {
				$out[] = array(
					'id'     => sanitize_key( (string) ( $style['id'] ?? '' ) ) ?: uniqid(),
					'name'   => $name,
					'values' => array_intersect_key( Framework\Options::resolve( $this->plugin->options(), (array) ( $style['values'] ?? array() ), array() ), $keys ),
				);
			}
		}
		update_option( self::STYLES, $out, false );
		return new WP_REST_Response( $out );
	}

	/** @return array<int, array<string, mixed>> */
	private function tables(): array {
		$uses = Uses::map();
		$out  = array();
		foreach ( $this->plugin->store()->collections() as $id => $name ) {
			$info  = $this->plugin->store()->info( (string) $id );
			$out[] = array_intersect_key( $info, array_flip( array( 'rows', 'cols', 'peek', 'draft', 'live', 'time' ) ) ) + array(
				'source' => sanitize_key( (string) ( $info['look']['source']['type'] ?? '' ) ), // its rows come from elsewhere, as the site shows it
				'id'    => (string) $id,
				'name'  => $name,
				'folder' => $this->plugin->store()->folder( (string) $id ),
				'pages' => $uses[ $id ] ?? array(),
			);
		}
		return $out;
	}

	/** What Taselo Hub shows. */
	public function summary(): array {
		$tables = $this->tables();
		$count  = count( $tables );
		$rows   = (int) array_sum( array_column( $tables, 'rows' ) );
		$wait   = array_values( array_filter( $tables, static fn( array $t ): bool => ! empty( $t['draft'] ) && ! empty( $t['live'] ) ) );
		$at     = static fn( string $more ): string => admin_url( 'admin.php?page=taselo-tables' . $more );
		usort( $tables, static fn( array $a, array $b ): int => (int) ( $b['time'] ?? 0 ) <=> (int) ( $a['time'] ?? 0 ) );
		$tell = array(
			'facts' => $count ? array(
				array( number_format_i18n( $count ), _n( 'table', 'tables', $count, 'taselo-tables' ) ),
				array( number_format_i18n( $rows ), _n( 'row', 'rows', $rows, 'taselo-tables' ) ),
			) : array(),
			'open'  => $count ? __( 'Open the tables', 'taselo-tables' ) : __( 'Create your first table', 'taselo-tables' ),
			'new'   => $count ? array( __( 'New table', 'taselo-tables' ), $at( '&new=1' ) ) : array(),
			'settings' => current_user_can( 'manage_options' ) ? $at( '&settings=1' ) : '', // as in Gallery: Settings on its card in the Hub
			'todo'  => $wait ? array(
				/* translators: %d: how many tables. */
				sprintf( _n( '%d table has changes that are not on the site yet.', '%d tables have changes that are not on the site yet.', count( $wait ), 'taselo-tables' ), count( $wait ) ),
				__( 'Look at them', 'taselo-tables' ),
				$at( '&collection=' . rawurlencode( $wait[0]['id'] ) ),
			) : array(),
			// The tables changed last, each one drawn small with its first cells, and opening in the panel.
			'recent' => array_map(
				static fn( array $t ): array => array( 'title' => $t['name'], 'url' => $at( '&collection=' . rawurlencode( $t['id'] ) ), 'peek' => (array) ( $t['peek'] ?? array() ) ),
				array_slice( $tables, 0, 4 )
			),
			// What it does, in one list (an add-on puts its own beside it).
			'levels' => array(
				array(
					'name'  => __( 'What it does', 'taselo-tables' ),
					'state' => 'on',
					'items' => array(
						__( 'Tables and rows without limits', 'taselo-tables' ),
						__( 'Write them like a spreadsheet; paste from Excel, or open an .xlsx or a CSV file', 'taselo-tables' ),
						__( 'Six layouts for every screen: Table, Side by side, Cards, List, Timeline and Pricing', 'taselo-tables' ),
						__( 'Joined cells, colours, labels, ticks, stars and a row of totals', 'taselo-tables' ),
						__( 'Order, search, menus to filter, and pages', 'taselo-tables' ),
						__( 'Pictures, links and buttons in the cells', 'taselo-tables' ),
						__( 'My styles: save a look and use it again', 'taselo-tables' ),
						__( 'Tables of TablePress, Ninja Tables, wpDataTables and WordPress become Taselo tables', 'taselo-tables' ),
						__( 'A block, a shortcode, and a widget for Elementor', 'taselo-tables' ),
					),
				),
			),
		);
		/** An add-on adds what it brings. */
		return (array) apply_filters( 'taselo_tables_hub', $tell );
	}

	/** Everything the panel needs, sent with the page. */
	public function data( string $collection ): array {
		$asked   = isset( $_GET['collection'] ) ? sanitize_key( wp_unslash( $_GET['collection'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- navigation only.
		$lost    = '' !== $asked && $asked !== $collection; // in the trash or deleted: the list, never another table in its place
		$home    = '' === $collection || $lost || ! isset( $_GET['collection'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- navigation only.
		$store  = $this->plugin->store();
		$info   = '' !== $collection ? $store->info( $collection ) : array();
		$layouts = array();
		foreach ( Layouts::all() as $key => $layout ) {
			$layouts[] = array( 'key' => $key, 'label' => $layout['label'], 'text' => $layout['text'], 'family' => (string) ( $layout['family'] ?? '' ), 'of' => (string) ( $layout['of'] ?? '' ), 'style' => (string) ( $layout['style'] ?? '' ), 'art' => (string) ( $layout['art'] ?? '' ), 'looks' => Plugin::looks_of( $layout ), 'fill' => (string) ( $layout['fill'] ?? '' ), 'guide' => array_values( (array) ( $layout['guide'] ?? array() ) ), 'example' => $layout['example'] ?? null, 'examples' => $layout['examples'] ?? null, 'picks' => $layout['picks'] ?? null ); // art: its drawing, for a layout of an add-on; fill, guide, example: how it is filled; examples: one for each value of an option (by); picks: what of the table it shows, to choose
		}
		$tables  = $this->tables();
		$data = array(
			'collection' => $collection,
			'name'       => '' !== $collection ? $store->name( $collection ) : '',
			'home'       => $home,
			'lost'       => $lost ? $asked : '',
			'data'       => $this->plugin->clean( '' !== $collection ? $store->draft( $collection ) : array() ),
			'away'       => '' !== $collection && $this->plugin->away( $store->draft( $collection ) ), // its layout is of an add-on that is off: another is shown in its place
			'rev'        => '' !== $collection ? $store->rev( $collection ) : 0,
			'draft'      => (bool) ( $info['draft'] ?? false ),
			'live'       => (bool) ( $info['live'] ?? false ),
			'tables'     => $tables,
			// The review and the news, at the top of the list once a table is on the site.
			'ask'        => $home ? Framework\Asks::data( $this->plugin, (bool) array_filter( array_column( $tables, 'live' ) ) ) : null,
			'trash'      => $store->buried(),
			'folders'    => $store->folders(),
			'import'     => $home ? ( new Import( $this->plugin ) )->tables() : array(),
			'xlsx'       => $this->plugin->url( 'assets/js/tsl-xlsx.js' ) . '?ver=' . rawurlencode( (string) $this->plugin->get( 'version' ) ),
			'options'    => Framework\Options::for_editor( $this->plugin->options(), array() ),
			'defaults'   => Framework\Options::resolve( $this->plugin->options(), array(), array() ),
			'layouts'    => $layouts,
			'icons'      => Cells::ICONS,
			'point'      => (string) ( $GLOBALS['wp_locale']->number_format['decimal_point'] ?? '.' ), // of the numbers of the site, whatever the language of who writes
			'styleKeys'  => Plugin::style_keys(),
			'when'       => Cells::when_pattern(), // the dates of Timeline, in the language of the site, as the page reads them
			'yours'      => self::yours(), // the colours of the site, chosen in the Settings, as a quick style
			// The words of the quick styles' drawings while the table is still empty: a price list, and plans for Pricing.
			'sample'     => array(
				'rows'  => array(
					array( __( 'Service', 'taselo-tables' ), __( 'Time', 'taselo-tables' ), __( 'Price', 'taselo-tables' ) ),
					array( __( 'Cut and blow-dry', 'taselo-tables' ), __( '45 min', 'taselo-tables' ), __( '£38', 'taselo-tables' ) ),
					array( __( 'Children’s cut', 'taselo-tables' ), __( '30 min', 'taselo-tables' ), __( '£18', 'taselo-tables' ) ),
					array( __( 'Colour, roots', 'taselo-tables' ), __( '75 min', 'taselo-tables' ), __( '£52', 'taselo-tables' ) ),
				),
				'plans' => array(
					array( '', __( 'Starter', 'taselo-tables' ), __( 'Studio', 'taselo-tables' ), __( 'Agency', 'taselo-tables' ) ),
					array( __( 'Price', 'taselo-tables' ), __( '£9', 'taselo-tables' ), __( '£24', 'taselo-tables' ), __( '£59', 'taselo-tables' ) ),
					array( __( 'Sites', 'taselo-tables' ), '1', '5', __( 'Unlimited', 'taselo-tables' ) ),
				),
			),
			'styles'     => $this->my_styles(),
			'user'       => get_current_user_id(),
			'settings'   => current_user_can( 'manage_options' ) ? Settings::now( $this->plugin ) : null,
			'shortcode'  => '[taselo_tables collection="' . $collection . '"]',
			'block'      => '<!-- wp:taselo/tables {"collection":"' . $collection . '"} /-->',
			'frame'      => add_query_arg( self::PAGE, wp_create_nonce( self::PAGE ), home_url( '/' ) ),
			'path'       => '/taselo/v1/tables',
			'editUrl'    => admin_url( 'post.php?action=edit&post=' ),
			'elementor'  => did_action( 'elementor/loaded' ) > 0,
			'text'       => Texts::all(),
		);
		/** An add-on adds what its panel needs. */
		return (array) apply_filters( 'taselo_tables_panel_data', $data );
	}

	/** The width of the text on the pages of this site: a table in a page has that room. */
	private static function room(): string {
		$size = function_exists( 'wp_get_global_settings' ) ? wp_get_global_settings( array( 'layout', 'contentSize' ) ) : '';
		if ( is_string( $size ) && preg_match( '~^[\w.%(),\s+*/-]{2,80}$~', $size ) ) {
			return $size;
		}
		return ! empty( $GLOBALS['content_width'] ) ? absint( $GLOBALS['content_width'] ) . 'px' : '1100px';
	}

	/** An empty page in the site's own clothes, for the preview frame. */
	public function page(): void {
		if ( ! isset( $_GET[ self::PAGE ] ) ) {
			return;
		}
		if ( ! current_user_can( $this->plugin->capability() ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_GET[ self::PAGE ] ) ), self::PAGE ) ) {
			wp_die( esc_html__( 'This preview has expired. Reload the panel.', 'taselo-tables' ), '', array( 'response' => 403 ) );
		}
		nocache_headers();
		show_admin_bar( false );
		add_filter( 'wp_robots', 'wp_robots_no_robots' );
		$this->plugin->view(); // Loads the styles and scripts of the table in the page.
		wp_enqueue_script( 'taselo-tables-frame', $this->plugin->url( 'assets/js/tsl-editor-frame.js' ), array(), (string) $this->plugin->get( 'version' ), true );
		wp_register_style( 'taselo-tables-frame', false, array(), (string) $this->plugin->get( 'version' ) );
		wp_add_inline_style( 'taselo-tables-frame', 'html{margin:0!important}body{margin:0!important;padding:0!important;min-height:0}body::before,body::after{display:none!important}#tsl-frame{box-sizing:border-box;width:calc(100% - 40px);max-width:' . self::room() . ';margin:0 auto;padding:24px 0}#tsl-frame>*{margin-block:0!important;max-width:none}' );
		wp_enqueue_style( 'taselo-tables-frame' );
		?>
		<!doctype html>
		<html <?php language_attributes(); ?>>
		<head>
			<meta charset="<?php bloginfo( 'charset' ); ?>">
			<meta name="viewport" content="width=device-width, initial-scale=1">
			<?php wp_head(); ?>
		</head>
		<body <?php body_class(); ?>>
			<main id="tsl-frame" class="entry-content"></main>
			<?php wp_footer(); ?>
		</body>
		</html>
		<?php
		exit;
	}

	/** The colours of the site (Settings, for every Taselo plugin) as a quick style, offered before those of the layout; null when there are none. */
	public static function yours(): ?array {
		$c = Framework\Hub::site_colours();
		if ( '' === $c['main'] ) {
			return null;
		}
		$values = array( 'accent' => $c['main'] );
		if ( '' !== $c['ink'] ) {
			$values['ink'] = $c['ink'];
		}
		if ( '' !== $c['bg'] ) {
			$values['bg'] = $c['bg'];
		}
		return array(
			'key'    => 'yours',
			'label'  => __( 'Your colours', 'taselo-tables' ),
			'title'  => __( 'The colours of your site, chosen in the Settings', 'taselo-tables' ),
			'values' => (object) $values,
		);
	}
}
