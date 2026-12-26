<?php
/**
 * The simple tables of wpDataTables. Its others show a file or a database: what is in them is not in the site.
 *
 * @package Taselo\Tables
 */

namespace Taselo\Tables\Import;

use Taselo\Tables\Cells;

defined( 'ABSPATH' ) || exit;

final class WpDataTables implements Source {

	public function label(): string {
		return 'wpDataTables';
	}

	public function shortcodes(): array {
		return array( 'wpdatatable' );
	}

	private static function there( string $name ): bool {
		global $wpdb;
		return $name === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $name ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- is the other plugin's table there.
	}

	public function tables(): array {
		global $wpdb;
		if ( ! self::may() || ! self::there( $wpdb->prefix . 'wpdatatables' ) || ! self::there( $wpdb->prefix . 'wpdatatables_rows' ) ) {
			return array();
		}
		$out = array();
		foreach ( (array) $wpdb->get_results( $wpdb->prepare( 'SELECT id, title, table_type FROM %i ORDER BY id ASC LIMIT 500', $wpdb->prefix . 'wpdatatables' ) ) as $table ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- what the other plugin has.
			$out[] = array(
				'id'   => (string) $table->id,
				'name' => '' !== (string) $table->title ? (string) $table->title : '#' . $table->id,
				'note' => 'simple' === $table->table_type ? '' : __( 'It shows a file or a database: open that file here instead.', 'taselo-tables' ),
			);
		}
		return $out;
	}

	/** Its tables are not posts: only who may run the site reads them, as in wpDataTables itself. */
	private static function may(): bool {
		return current_user_can( 'manage_options' );
	}

	public function read( string $id ): ?array {
		if ( ! self::may() ) {
			return null;
		}
		global $wpdb;
		// phpcs:disable WordPress.DB.DirectDatabaseQuery -- what the other plugin has.
		$table = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE id = %d', $wpdb->prefix . 'wpdatatables', absint( $id ) ) );
		if ( ! $table || 'simple' !== $table->table_type ) {
			return null;
		}
		$found = array();
		do { // some at a time
			$more = $wpdb->get_col( $wpdb->prepare( 'SELECT data FROM %i WHERE table_id = %d ORDER BY id ASC LIMIT 2000 OFFSET %d', $wpdb->prefix . 'wpdatatables_rows', absint( $id ), count( $found ) ) );
			array_push( $found, ...$more );
		} while ( count( $more ) === 2000 );
		// phpcs:enable
		$set   = (array) json_decode( (string) $table->advanced_settings, true );
		$about = (array) json_decode( (string) $table->content, true );
		$rows  = array();
		$paint = array();
		foreach ( $found as $r => $json ) {
			$row  = json_decode( (string) $json, true );
			$line = array();
			foreach ( array_values( (array) ( $row['cells'] ?? array() ) ) as $c => $cell ) {
				$html   = is_scalar( $cell['data'] ?? null ) ? (string) $cell['data'] : '';
				$stars  = substr_count( $html, 'full rated' );
				$line[] = str_contains( $html, 'wpdt-star-rating' ) && $stars ? str_repeat( '★', min( 5, $stars ) ) . str_repeat( '☆', max( 0, 5 - $stars ) ) : Cells::from_html( $html );
				$how    = array();
				foreach ( (array) ( $cell['meta'] ?? array() ) as $class ) {
					if ( is_string( $class ) && preg_match( '~^wpdt-(bc|tc)-([0-9a-f]{6})$~i', $class, $m ) ) {
						$how[ 'bc' === $m[1] ? 'bg' : 'ink' ] = '#' . strtolower( $m[2] );
					} elseif ( is_string( $class ) && preg_match( '~^wpdt-align-(left|center|right)$~', $class, $m ) ) {
						$how['align'] = array( 'left' => 'start', 'center' => 'center', 'right' => 'end' )[ $m[1] ];
					}
				}
				if ( $how ) {
					$paint[] = array( $r, $c, $how );
				}
			}
			$rows[] = $line;
		}
		$spans = array();
		foreach ( (array) ( $about['mergedCells'] ?? array() ) as $join ) {
			if ( is_array( $join ) && empty( $join['removed'] ) ) {
				$spans[] = array( (int) ( $join['row'] ?? 0 ), (int) ( $join['col'] ?? 0 ), (int) ( $join['rowspan'] ?? 1 ), (int) ( $join['colspan'] ?? 1 ) );
			}
		}
		return array(
			'rows'     => $rows,
			'spans'    => $spans,
			'paint'    => $paint,
			'headings' => ! empty( $set['simpleHeader'] ),
			'rowhead'  => false,
			'stripes'  => ! empty( $set['stripeTable'] ),
			'caption'  => ! empty( $table->show_title ) ? (string) $table->title : '',
		);
	}
}
