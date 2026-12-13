<?php
/**
 * Where each table is: the pages, posts and Elementor pages that show it, for the list of the tables.
 * Found once and kept until a page changes.
 *
 * @package Taselo\Tables
 */

namespace Taselo\Tables;

defined( 'ABSPATH' ) || exit;

final class Uses {

	private const KEPT = 'taselo_tables_uses_2';

	public static function register(): void {
		foreach ( array( 'save_post', 'deleted_post', 'trashed_post', 'untrashed_post' ) as $hook ) {
			add_action( $hook, array( self::class, 'forget' ) );
		}
	}

	public static function forget( $number = 0 ): void {
		if ( Table_Store::TYPE !== get_post_type( $number ) ) { // a table is saved often, and shows no other
			delete_transient( self::KEPT );
		}
	}

	/** @return array<string, array<int, array{title: string, edit: string}>> Table => its pages. */
	public static function map(): array {
		$kept = get_transient( self::KEPT );
		$kept = is_array( $kept ) ? $kept : self::all();
		// The list is the same for everybody: each person sees only the pages they may open.
		$out = array();
		foreach ( $kept as $table => $pages ) {
			$pages = array_values( array_filter( (array) $pages, static fn( $page ): bool => is_array( $page ) && ( ! empty( $page['open'] ) || current_user_can( 'edit_post', (int) ( $page['id'] ?? 0 ) ) ) ) );
			if ( $pages ) {
				$out[ $table ] = array_map( static fn( array $page ): array => array( 'title' => (string) $page['title'], 'edit' => (string) $page['edit'] ), $pages );
			}
		}
		return $out;
	}

	/** @return array<string, array<int, array{id: int, open: bool, title: string, edit: string}>> Every page, for everybody. */
	private static function all(): array {
		global $wpdb;
		$like = static fn( string $text ): string => '%' . $wpdb->esc_like( $text ) . '%';
		$ids  = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- one question, kept in a transient.
			$wpdb->prepare(
				"SELECT ID FROM {$wpdb->posts} WHERE post_type NOT IN ( 'revision', 'nav_menu_item' ) AND post_status IN ( 'publish', 'draft', 'future', 'private', 'pending' ) AND ( post_content LIKE %s OR post_content LIKE %s OR post_content LIKE %s ) LIMIT 500",
				$like( '<!-- wp:taselo/tables' ),
				$like( '[taselo_tables' ),
				$like( 'taselo_tables_module' )
			)
		);
		$more = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- the same, for Elementor and Bricks.
			$wpdb->prepare(
				"SELECT m.post_id FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID = m.post_id WHERE m.meta_key IN ( '_elementor_data', '_bricks_page_content_2' ) AND p.post_type <> 'revision' AND p.post_status IN ( 'publish', 'draft', 'future', 'private', 'pending' ) AND m.meta_value LIKE %s LIMIT 500",
				$like( 'taselo-tables' )
			)
		);
		$out  = array();
		foreach ( array_unique( array_map( 'absint', array_merge( $ids, $more ) ) ) as $id ) {
			$post = get_post( $id );
			if ( ! $post ) {
				continue;
			}
			$found = array();
			if ( preg_match_all( '~<!-- wp:taselo/tables (\{.*?\}) /?-->~s', $post->post_content, $blocks ) ) {
				foreach ( $blocks[1] as $json ) {
					$found[] = (string) ( json_decode( $json, true )['collection'] ?? '' );
				}
			}
			if ( preg_match_all( '~\[taselo_tables\b[^\]]*\b(?:collection|id)=["\']?([\w-]+)~', $post->post_content, $codes ) ) {
				$found = array_merge( $found, $codes[1] );
			}
			// Divi 5 keeps its modules as blocks, with the options in JSON.
			if ( preg_match_all( '~taselo_tables_module.{0,1500}?"collection"\s*:\s*(?:\{[^}]*?"value"\s*:\s*)?"([\w-]+)"~s', $post->post_content, $modules ) ) {
				$found = array_merge( $found, $modules[1] );
			}
			foreach ( (array) get_post_meta( $id, '_bricks_page_content_2', true ) as $element ) {
				if ( is_array( $element ) && 'taselo-tables' === ( $element['name'] ?? '' ) && is_string( $element['settings']['collection'] ?? null ) ) {
					$found[] = $element['settings']['collection'];
				}
			}
			$elementor = json_decode( (string) get_post_meta( $id, '_elementor_data', true ), true );
			if ( is_array( $elementor ) ) {
				$found = array_merge( $found, self::in_elementor( $elementor ) );
			}
			// For who is not logged in WordPress gives no link: the list is kept for everybody, so it has the address itself.
			$edit = (string) get_edit_post_link( $id, 'raw' );
			foreach ( array_unique( array_filter( $found ) ) as $table ) {
				$out[ $table ][] = array(
					'id'    => $id,
					'open'  => 'publish' === $post->post_status,
					'title' => '' !== $post->post_title ? $post->post_title : __( '(no title)', 'taselo-tables' ),
					'edit'  => '' !== $edit ? $edit : admin_url( 'post.php?post=' . $id . '&action=edit' ),
				);
			}
		}
		set_transient( self::KEPT, $out, DAY_IN_SECONDS );
		return $out;
	}

	/** @return string[] */
	private static function in_elementor( array $elements ): array {
		$found = array();
		foreach ( $elements as $value ) {
			if ( is_array( $value ) ) {
				if ( 'taselo-tables' === ( $value['widgetType'] ?? '' ) && is_string( $value['settings']['collection'] ?? null ) ) {
					$found[] = $value['settings']['collection'];
				}
				$found = array_merge( $found, self::in_elementor( $value ) );
			}
		}
		return $found;
	}
}
