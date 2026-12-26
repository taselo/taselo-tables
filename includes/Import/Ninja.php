<?php
/**
 * The tables of Ninja Tables: the ones made of rows, and the ones made by dragging. What it shows from
 * elsewhere (WooCommerce, forms, Google Sheets) is not in the site to be copied.
 *
 * @package Taselo\Tables
 */

namespace Taselo\Tables\Import;

use Taselo\Tables\Cells;

defined( 'ABSPATH' ) || exit;

final class Ninja implements Source {

	public function label(): string {
		return 'Ninja Tables';
	}

	public function shortcodes(): array {
		return array( 'ninja_tables', 'ninja_table_builder' );
	}

	private static function kind( int $id ): string {
		$kind = get_post_meta( $id, '_ninja_tables_data_provider', true );
		return is_string( $kind ) && '' !== $kind ? $kind : 'default';
	}

	public function tables(): array {
		$out = array();
		foreach ( get_posts( array( 'post_type' => 'ninja-table', 'post_status' => array( 'publish', 'draft', 'private' ), 'numberposts' => 500, 'orderby' => 'ID', 'order' => 'ASC' ) ) as $post ) {
			if ( 'publish' !== $post->post_status && ! current_user_can( 'read_post', $post->ID ) ) {
				continue;
			}
			$out[] = array(
				'id'   => (string) $post->ID,
				'name' => '' !== $post->post_title ? $post->post_title : '#' . $post->ID,
				'note' => in_array( self::kind( $post->ID ), array( 'default', 'drag_and_drop' ), true ) ? '' : __( 'Its rows come from somewhere else: they cannot be copied.', 'taselo-tables' ),
			);
		}
		return $out;
	}

	public function read( string $id ): ?array {
		$number = absint( $id );
		if ( 'ninja-table' !== get_post_type( $number ) || ( 'publish' !== get_post_status( $number ) && ! current_user_can( 'read_post', $number ) ) ) {
			return null;
		}
		return 'drag_and_drop' === self::kind( $number ) ? self::dragged( $number ) : self::rows( $number );
	}

	private static function rows( int $id ): ?array {
		global $wpdb;
		$name  = $wpdb->prefix . 'ninja_table_items';
		$cols  = array_values( array_filter( (array) get_post_meta( $id, '_ninja_table_columns', true ), static fn( $col ): bool => is_array( $col ) && isset( $col['key'] ) ) );
		if ( ! $cols || $name !== $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $name ) ) ) ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- is the other plugin's table there.
			return null;
		}
		$set   = (array) get_post_meta( $id, '_ninja_table_settings', true );
		// phpcs:disable WordPress.DB.DirectDatabaseQuery -- the rows of the other plugin, read once, some at a time.
		$found = array();
		do {
			$had = count( $found );
			switch ( $set['default_sorting'] ?? '' ) {
				case 'new_first':
					$more = $wpdb->get_col( $wpdb->prepare( 'SELECT value FROM %i WHERE table_id = %d ORDER BY created_at DESC, id DESC LIMIT 2000 OFFSET %d', $name, $id, $had ) );
					break;
				case 'manual_sort':
					$more = $wpdb->get_col( $wpdb->prepare( 'SELECT value FROM %i WHERE table_id = %d ORDER BY position ASC, id ASC LIMIT 2000 OFFSET %d', $name, $id, $had ) );
					break;
				default:
					$more = $wpdb->get_col( $wpdb->prepare( 'SELECT value FROM %i WHERE table_id = %d ORDER BY created_at ASC, id ASC LIMIT 2000 OFFSET %d', $name, $id, $had ) );
			}
			array_push( $found, ...$more );
		} while ( count( $more ) === 2000 );
		// phpcs:enable
		$rows  = array( array_map( static fn( array $col ): string => Cells::from_html( (string) ( $col['name'] ?? '' ) ), $cols ) );
		foreach ( $found as $json ) {
			$values = json_decode( (string) $json, true );
			if ( is_array( $values ) ) {
				$rows[] = array_map( static fn( array $col ): string => self::cell( $values[ $col['key'] ] ?? '', $col ), $cols );
			}
		}
		[ $rows, $spans ] = Joins::read( $rows );
		$on = static fn( string $key ): bool => in_array( $set[ $key ] ?? false, array( true, 1, '1', 'yes', 'true' ), true );
		return array(
			'rows'     => $rows,
			'spans'    => $spans,
			'cols'     => array_map( static fn( array $col ): array => array( 'align' => array( 'center' => 'center', 'right' => 'end' )[ $col['textAlign'] ?? '' ] ?? '' ), $cols ),
			'rowhead'  => false,
			'search'   => $on( 'enable_search' ),
			'sort'     => $on( 'column_sorting' ),
			'per_page' => ! $on( 'show_all' ) && count( $rows ) - 1 > (int) ( $set['perPage'] ?? 0 ) ? min( 100, max( 0, (int) ( $set['perPage'] ?? 0 ) ) ) : 0,
			'caption'  => $on( 'show_title' ) ? (string) get_post_field( 'post_title', $id, 'raw' ) : '',
		);
	}

	private static function cell( mixed $value, array $col ): string {
		if ( is_array( $value ) ) {
			$picture = $value['image_full'] ?? $value['image_thumb'] ?? '';
			if ( is_string( $picture ) && '' !== $picture ) {
				return self::picture( $picture, (string) ( $value['alt_text'] ?? '' ) );
			}
			return Cells::from_html( implode( ', ', array_filter( $value, 'is_scalar' ) ) );
		}
		$value = is_scalar( $value ) ? (string) $value : '';
		if ( 'button' === ( $col['data_type'] ?? '' ) && preg_match( '~^https?://\S+$~', $value ) ) {
			return '[[' . str_replace( array( '[', ']' ), '', (string) ( ( $col['button_text'] ?? '' ) ?: ( $col['name'] ?? '' ) ?: __( 'Open', 'taselo-tables' ) ) ) . '](' . $value . ')]';
		}
		return Cells::from_html( $value );
	}

	private static function picture( string $url, string $alt ): string {
		return '![' . trim( str_replace( array( '[', ']' ), '', $alt ) ) . '](' . str_replace( array( ' ', ')' ), array( '%20', '%29' ), $url ) . ')';
	}

	private static function dragged( int $id ): ?array {
		$data = get_post_meta( $id, '_ninja_table_builder_table_data', true );
		$rows  = array();
		$spans = array();
		$list  = is_array( $data ) ? array_values( (array) ( $data['data'] ?? array() ) ) : array();
		// How many columns: the numbers in the names of the cells (column_3), or the cells of the longest row.
		$wide = 0;
		foreach ( $list as $row ) {
			foreach ( array_keys( (array) ( $row['rows'] ?? array() ) ) as $n => $name ) {
				$wide = max( $wide, $n + 1, preg_match( '~^column_(\d{1,3})$~', (string) $name, $m ) ? (int) $m[1] + 1 : 0 );
			}
		}
		$taken = array();
		foreach ( $list as $r => $row ) {
			$line = array_fill( 0, $wide, '' );
			$at   = 0;
			$had  = (array) ( $row['rows'] ?? array() );
			foreach ( $had as $name => $cell ) {
				// With a cell for each column, its name says which; without the covered ones, the next free place.
				if ( count( $had ) === $wide && preg_match( '~^column_(\d{1,3})$~', (string) $name, $m ) ) {
					$at = (int) $m[1];
				} else {
					while ( count( $had ) < $wide && isset( $taken[ $r . ',' . $at ] ) ) {
						++$at;
					}
				}
				if ( $at >= $wide || isset( $taken[ $r . ',' . $at ] ) ) {
					++$at;
					continue; // covered by a joined cell
				}
				$h = max( 1, min( count( $list ) - $r, (int) ( $cell['style']['rowspan'] ?? 1 ) ) );
				$w = max( 1, min( $wide - $at, (int) ( $cell['style']['colspan'] ?? 1 ) ) );
				for ( $y = $r; $h * $w > 1 && $y < $r + $h; $y++ ) {
					for ( $x = $at; $x < $at + $w; $x++ ) {
						$taken[ $y . ',' . $x ] = true;
					}
				}
				if ( $h * $w > 1 ) {
					$spans[] = array( $r, $at, $h, $w );
				}
				$parts = array();
				foreach ( (array) ( $cell['columns'] ?? array() ) as $piece ) {
					$parts[] = self::piece( (array) ( $piece['data'] ?? array() ) );
				}
				$line[ $at++ ] = implode( "\n", array_filter( $parts, static fn( string $x ): bool => '' !== $x ) );
			}
			$rows[] = $line;
		}
		return $rows ? array( 'rows' => $rows, 'spans' => $spans, 'stripes' => false ) : null;
	}

	/** One thing dragged in a cell. */
	private static function piece( array $piece ): string {
		$style = (array) ( $piece['style'] ?? array() );
		$value = is_scalar( $piece['value'] ?? null ) ? (string) $piece['value'] : '';
		$text  = trim( str_replace( "\u{00a0}", ' ', Cells::from_html( $value ) ) );
		switch ( $piece['type'] ?? '' ) {
			case 'image':
				return preg_match( '~^https?://~', $value ) ? self::picture( $value, (string) ( $style['alt'] ?? '' ) ) : '';
			case 'button':
				$url = (string) ( $style['link'] ?? $style['url'] ?? $piece['link'] ?? '' );
				return preg_match( '~^(https?://|mailto:|tel:)\S+$~', $url ) ? '[[' . str_replace( array( '[', ']' ), '', $text ) . '](' . $url . ')]' : $text;
			case 'star_rating':
				$most = max( 1, min( 10, (int) ( $style['maxStar'] ?? 5 ) ) );
				$full = (int) floor( (float) $value );
				$half = (float) $value - $full >= 0.5 && $full < $most;
				return str_repeat( '★', min( $most, $full ) ) . ( $half ? '½' : '' ) . str_repeat( '☆', max( 0, $most - $full - ( $half ? 1 : 0 ) ) );
			case 'text_icon':
				$icon = (string) ( $style['iconName'] ?? '' );
				return ( str_contains( $icon, 'check' ) ? '✓ ' : ( preg_match( '~close|cross~', $icon ) ? '✗ ' : '' ) ) . $text;
			case 'icon':
				return str_contains( $value, 'check' ) ? '✓' : ( preg_match( '~close|cross~', $value ) ? '✗' : '' );
			case 'progress':
				return is_numeric( $style['percentage'] ?? null ) ? $style['percentage'] . '%' : '';
			case 'list':
			case 'icon_list':
				$items = array();
				foreach ( (array) ( $piece['value'] ?? array() ) as $item ) {
					$word = is_array( $item ) ? (string) ( $item['value'] ?? $item['text'] ?? $item['name'] ?? '' ) : (string) $item;
					if ( '' !== trim( $word ) ) {
						$items[] = '- ' . Cells::from_html( $word );
					}
				}
				return implode( "\n", $items );
			default:
				return $text;
		}
	}
}
