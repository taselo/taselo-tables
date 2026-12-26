<?php
/**
 * Where the tables are kept: each one is an entry of its own (a private content type), so a site with
 * many large tables reads only the one it shows.
 *
 *   post_name   its id, the one in the shortcode and in the block; it never changes
 *   post_title  its name
 *   _taselo_table_live   what the site shows (JSON)      none: never published
 *   _taselo_table_draft  the changes not published yet (JSON)
 *   _taselo_table_rev    grows at each saving, so two people do not write over each other
 *
 * The option taselo_tables_info has a few facts of every table (size, first cells, look), for the lists.
 *
 * @package Taselo\Tables
 */

namespace Taselo\Tables;

defined( 'ABSPATH' ) || exit;

final class Table_Store extends Framework\Store {

	public const TYPE   = 'taselo_table';
	public const BURIED = 'taselo-trash';
	private const LIVE  = '_taselo_table_live';
	private const DRAFT = '_taselo_table_draft';
	private const REV   = '_taselo_table_rev';
	private const INFO  = 'taselo_tables_info';
	private const FILED = 'taselo_tables_folders'; // names: folder => its name; of: table => folder

	/** @var array<string, \WP_Post>|null */
	private ?array $list = null;

	public function __construct( protected Framework\Plugin $plugin ) {
		add_action( 'switch_blog', fn() => $this->list = null );
	}

	public static function types(): void {
		register_post_type(
			self::TYPE,
			array(
				'labels'          => array( 'name' => 'Taselo Tables' ),
				'public'          => false,
				'show_ui'         => false,
				'show_in_rest'    => false,
				'can_export'      => true,
				'supports'        => array( 'title' ),
				'rewrite'         => false,
				'query_var'       => false,
				'capability_type' => 'page',
				'map_meta_cap'    => true,
			)
		);
		register_post_status( self::BURIED, array( 'internal' => true, 'public' => false ) );
	}

	/**
	 * Each table is checked by itself: to read, change or delete one, a person needs the capability chosen in
	 * Settings (Who can make tables), not the one for pages.
	 */
	public static function caps( array $caps, string $cap, int $user, array $args ): array {
		if ( ! in_array( $cap, array( 'edit_post', 'delete_post', 'read_post', 'publish_post' ), true ) || empty( $args[0] ) ) {
			return $caps;
		}
		$post = get_post( (int) $args[0] );
		return $post && self::TYPE === $post->post_type ? array( Settings::who() ) : $caps;
	}

	/** The number of the entry of a table, in the trash too; 0 when there is none. */
	public function entry( string $id ): int {
		if ( $this->number( $id ) ) {
			return $this->number( $id );
		}
		$post = $this->read( self::BURIED )[ $id ] ?? null;
		return $post ? (int) $post->ID : 0;
	}

	/** @return array<string, \WP_Post> id => its entry, the newest first. */
	private function read( string $status = 'publish' ): array {
		$out = array();
		foreach ( get_posts(
			array(
				'post_type'              => self::TYPE,
				'post_status'            => $status,
				'numberposts'            => -1,
				'orderby'                => 'ID',
				'order'                  => 'DESC',
				'update_post_meta_cache' => false, // the tables themselves: not read for a list
				'update_post_term_cache' => false,
			)
		) as $post ) {
			$out[ $post->post_name ] = $post;
		}
		return $out;
	}

	/** @return array<string, \WP_Post> */
	private function list(): array {
		return $this->list ??= $this->read();
	}

	private function number( string $id ): int {
		return isset( $this->list()[ $id ] ) ? (int) $this->list()[ $id ]->ID : 0;
	}

	public function collections(): array {
		return array_map( static fn( \WP_Post $p ): string => '' !== $p->post_title ? $p->post_title : __( 'Untitled', 'taselo-tables' ), $this->list() );
	}

	public function default_id(): string {
		return (string) ( array_key_first( $this->list() ) ?? '' );
	}

	public function resolve( ?string $id ): string {
		return null !== $id && isset( $this->list()[ $id ] ) ? $id : $this->default_id();
	}

	public function name( ?string $id = null ): string {
		return (string) ( $this->collections()[ $this->resolve( $id ) ] ?? '' );
	}

	/** @return array<string, mixed>|null */
	private function meta( string $id, string $key ): ?array {
		$number = $this->number( $id );
		$data   = $number ? json_decode( (string) get_post_meta( $number, $key, true ), true ) : null;
		return is_array( $data ) ? $data : null;
	}

	/** Whether it is really there: a database can refuse it (a table larger than it takes in one go). */
	private function keep( int $number, string $key, array $data ): bool {
		$json = wp_json_encode( $data );
		if ( ! is_string( $json ) ) {
			return false;
		}
		update_post_meta( $number, $key, wp_slash( $json ) );
		return get_post_meta( $number, $key, true ) === $json;
	}

	/** What the site shows. */
	public function data( ?string $id = null ): array {
		return array_replace( (array) $this->plugin->get( 'defaults' ), $this->meta( $this->resolve( $id ), self::LIVE ) ?? array() );
	}

	/** What the panel shows: the changes not published yet, or what is published. */
	public function draft( string $id ): array {
		return array_replace( (array) $this->plugin->get( 'defaults' ), $this->meta( $id, self::DRAFT ) ?? $this->meta( $id, self::LIVE ) ?? array() );
	}

	public function rev( string $id ): int {
		return (int) get_post_meta( $this->number( $id ), self::REV, true );
	}

	/** What the block says it takes from here: what the site shows, not the changes still to publish. */
	public function looks( string $id ): array {
		$info = $this->info( $id );
		return ! empty( $info['draft'] ) ? $this->data( $id ) : (array) ( $info['look'] ?? array() );
	}

	public function envelope( ?string $id = null, ?array $data = null ): array {
		$id = $this->resolve( $id );
		return array(
			'schema'     => (string) $this->plugin->get( 'schema' ),
			'collection' => $id,
			'name'       => $this->name( $id ),
			'updated'    => isset( $this->list()[ $id ] ) ? (string) mysql2date( 'c', $this->list()[ $id ]->post_modified_gmt, false ) : null,
			'data'       => $this->plugin->export( $data ?? $this->data( $id ) ),
		);
	}

	/**
	 * Keeps the changes as a draft. Returns the new number of the saving; 0 when the site could not keep them: what
	 * it had is still there.
	 *
	 * @param array|null $before The table it comes from, for a copy; otherwise what is kept now.
	 */
	public function write( string $id, array $data, ?array $before = null ): int {
		$number = $this->number( $id );
		$data   = $this->plugin->sanitize( $data, $before ?? $this->meta( $id, self::DRAFT ) ?? $this->meta( $id, self::LIVE ) ?? array() );
		$rev    = $this->rev( $id ) + 1;
		// Back to what the site shows: nothing left to publish.
		$live = $this->meta( $id, self::LIVE );
		$same = null !== $live && wp_json_encode( $live ) === wp_json_encode( $data );
		if ( $same ) {
			delete_post_meta( $number, self::DRAFT );
		} elseif ( ! $this->keep( $number, self::DRAFT, $data ) ) {
			return 0;
		}
		update_post_meta( $number, self::REV, $rev );
		$this->touch( $number );
		$this->note( $id, $data, ! $same );
		return $rev;
	}

	/** Puts the draft on the site. False when the site could not keep it: the draft stays. */
	public function publish( string $id ): bool {
		$number = $this->number( $id );
		$data   = $this->meta( $id, self::DRAFT );
		if ( null !== $data ) {
			if ( ! $this->keep( $number, self::LIVE, $data ) ) {
				return false;
			}
			delete_post_meta( $number, self::DRAFT );
			$this->touch( $number );
		}
		$this->note( $id, $this->draft( $id ), false );
		/** A table is on the site: the place to empty a cache. */
		do_action( 'taselo_tables_published', $id );
		return true;
	}

	/** Leaves the draft. */
	public function discard( string $id ): void {
		if ( null === $this->meta( $id, self::LIVE ) ) {
			return;
		}
		delete_post_meta( $this->number( $id ), self::DRAFT );
		update_post_meta( $this->number( $id ), self::REV, $this->rev( $id ) + 1 );
		$this->note( $id, $this->data( $id ), false );
	}

	public function save( array $data, ?string $id = null, ?string $name = null ): string {
		$id = $this->resolve( $id );
		$this->write( $id, $data );
		$this->publish( $id );
		if ( null !== $name ) {
			$this->rename( $id, $name );
		}
		return $id;
	}

	/** @param string[] $taken */
	public function create( string $name, ?string $copy_from = null, array $taken = array() ): string {
		$from = null !== $copy_from && isset( $this->list()[ $copy_from ] ) ? $this->draft( $copy_from ) : null;
		return $this->add( $name, $from ?? (array) $this->plugin->get( 'defaults' ), $from ?? array() );
	}

	/** A new table, as a draft: its id. Empty when WordPress could not make it. */
	public function add( string $name, array $data, array $before = array() ): string {
		$name  = mb_substr( sanitize_text_field( $name ), 0, 60 );
		$name  = $this->free_name( '' !== $name ? $name : __( 'Untitled', 'taselo-tables' ) );
		$base  = sanitize_key( str_replace( ' ', '-', remove_accents( mb_strtolower( $name ) ) ) );
		$base  = trim( substr( $base, 0, 60 ), '-_' );
		$base  = '' === $base || ctype_digit( $base ) ? rtrim( 'table-' . $base, '-' ) : $base; // a number is not an id: PHP would make a key of it
		$taken = $this->list() + $this->read( self::BURIED );
		$id    = $base;
		for ( $i = 2; isset( $taken[ $id ] ); $i++ ) {
			$id = $base . '-' . $i;
		}
		$number = wp_insert_post(
			array(
				'post_type'   => self::TYPE,
				'post_status' => 'publish',
				'post_title'  => wp_slash( $name ),
				'post_name'   => $id,
			)
		);
		$this->list = null;
		if ( ! $number || is_wp_error( $number ) ) {
			return '';
		}
		$id = (string) get_post_field( 'post_name', $number );
		if ( ! $this->write( $id, $data, $before ) ) {
			wp_delete_post( $number, true ); // the one just made, still empty
			$this->list = null;
			return '';
		}
		return $id;
	}

	public function rename( string $id, string $name ): void {
		$name = mb_substr( sanitize_text_field( $name ), 0, 60 );
		if ( '' !== $name && isset( $this->list()[ $id ] ) && $name !== $this->name( $id ) ) {
			wp_update_post( array( 'ID' => $this->number( $id ), 'post_title' => wp_slash( $name ) ) );
			$this->list = null;
		}
	}

	private function touch( int $number ): void {
		wp_update_post( array( 'ID' => $number ) );
		$this->list = null;
	}

	/** To the trash: it stays there until someone deletes it. */
	public function bury( string $id ): void {
		if ( $this->number( $id ) ) {
			wp_update_post( array( 'ID' => $this->number( $id ), 'post_status' => self::BURIED ) );
			$this->list = null;
		}
	}

	/** @return array<int, array{id: string, name: string}> */
	public function buried(): array {
		return array_values( array_map( static fn( \WP_Post $p ): array => array( 'id' => $p->post_name, 'name' => $p->post_title ), $this->read( self::BURIED ) ) );
	}

	public function unbury( string $id ): bool {
		$post = $this->read( self::BURIED )[ $id ] ?? null;
		if ( ! $post ) {
			return false;
		}
		wp_update_post( array( 'ID' => $post->ID, 'post_status' => 'publish' ) );
		$this->list = null;
		return isset( $this->list()[ $id ] );
	}

	/** For good, and only from the trash. */
	public function erase( string $id ): void {
		$post = $this->read( self::BURIED )[ $id ] ?? null;
		if ( $post ) {
			wp_delete_post( $post->ID, true );
			$info = (array) get_option( self::INFO, array() );
			unset( $info[ $id ] );
			update_option( self::INFO, $info, false );
			$this->put( $id, '' );
		}
	}

	/** @return array{names: array<string, string>, of: array<string, string>} */
	private function filed(): array {
		$saved = get_option( self::FILED, array() );
		return array( 'names' => (array) ( $saved['names'] ?? array() ), 'of' => (array) ( $saved['of'] ?? array() ) );
	}

	/** @return array<int, array{id: string, name: string}> By name. */
	public function folders(): array {
		$out = array();
		foreach ( $this->filed()['names'] as $id => $name ) {
			$out[] = array( 'id' => (string) $id, 'name' => (string) $name );
		}
		usort( $out, static fn( array $a, array $b ): int => strnatcasecmp( remove_accents( $a['name'] ), remove_accents( $b['name'] ) ) );
		return $out;
	}

	/** Which folder a table is in; empty when it is in none. */
	public function folder( string $id ): string {
		$filed  = $this->filed();
		$folder = (string) ( $filed['of'][ $id ] ?? '' );
		return isset( $filed['names'][ $folder ] ) ? $folder : '';
	}

	/** Puts a table in a folder, or out of it. */
	public function put( string $id, string $folder ): void {
		$filed = $this->filed();
		$had   = $filed['of'];
		unset( $filed['of'][ $id ] );
		if ( isset( $filed['names'][ $folder ] ) ) {
			$filed['of'][ $id ] = $folder;
		}
		if ( $had !== $filed['of'] ) {
			update_option( self::FILED, $filed, false );
		}
	}

	/** A new folder, or a new name for one: its id. Empty with no name. */
	public function name_folder( string $name, string $folder = '' ): string {
		$name  = mb_substr( sanitize_text_field( $name ), 0, 40 );
		$filed = $this->filed();
		if ( '' === $name || ( '' !== $folder && ! isset( $filed['names'][ $folder ] ) ) || ( '' === $folder && count( $filed['names'] ) >= 200 ) ) {
			return '';
		}
		$folder                    = '' !== $folder ? $folder : 'f' . uniqid();
		$filed['names'][ $folder ] = $name;
		update_option( self::FILED, $filed, false );
		return $folder;
	}

	/** The folder goes; the tables in it stay. */
	public function drop_folder( string $folder ): void {
		$filed = $this->filed();
		unset( $filed['names'][ $folder ] );
		$filed['of'] = array_filter( $filed['of'], static fn( $in ): bool => $in !== $folder );
		update_option( self::FILED, $filed, false );
	}

	public function remove( string $id, bool $last = false, array $taken = array() ): bool {
		$this->bury( $id );
		return true;
	}

	/** The facts of a table, for the lists. */
	private function note( string $id, array $data, bool $draft ): void {
		$rows = (array) ( $data['rows'] ?? array() );
		// The drawing shows what a formula gives, not the formula, with the shared values of the site first.
		$seen = Formulas::corner( (array) ( ( (array) apply_filters( 'taselo_tables_render_cells', array( 'rows' => $rows ) + $data ) )['rows'] ?? $rows ), 6, 4 );
		$all  = (array) get_option( self::INFO, array() );
		$all[ $id ] = array(
			'rows'  => count( $rows ),
			'cols'  => count( (array) ( $rows[0] ?? array() ) ),
			'peek'  => array_map( static fn( $row ) => array_map( static fn( $cell ) => mb_substr( Cells::plain( (string) $cell ), 0, 24 ), (array) $row ), $seen ),
			'look'  => array_diff_key( $data, array( 'rows' => 1, 'cols' => 1, 'spans' => 1, 'paint' => 1 ) ),
			'draft' => $draft,
			'live'  => null !== $this->meta( $id, self::LIVE ),
			'time'  => time(),
		);
		update_option( self::INFO, $all, false );
	}

	/** @return array<string, mixed> */
	public function info( string $id ): array {
		$all = (array) get_option( self::INFO, array() );
		if ( ! isset( $all[ $id ] ) && $this->number( $id ) ) { // brought from another site, for example
			$this->note( $id, $this->draft( $id ), null !== $this->meta( $id, self::DRAFT ) );
			$all = (array) get_option( self::INFO, array() );
		}
		return (array) ( $all[ $id ] ?? array() );
	}
}
