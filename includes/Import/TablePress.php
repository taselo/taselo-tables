<?php
/**
 * The tables of TablePress.
 *
 * @package Taselo\Tables
 */

namespace Taselo\Tables\Import;

use Taselo\Tables\Cells;
use Taselo\Tables\Formulas;

defined( 'ABSPATH' ) || exit;

final class TablePress implements Source {

	public function label(): string {
		return 'TablePress';
	}

	public function shortcodes(): array {
		return array( 'table' );
	}

	/** @return array<string, \WP_Post> Their id => the post that keeps it. */
	private static function posts(): array {
		$saved = get_option( 'tablepress_tables', '' );
		$saved = is_string( $saved ) ? json_decode( $saved, true ) : $saved;
		$out   = array();
		foreach ( (array) ( $saved['table_post'] ?? array() ) as $id => $number ) {
			$post = get_post( absint( $number ) );
			// Only what the person may read, as in Ninja Tables: published, or theirs to read.
			if ( $post && 'tablepress_table' === $post->post_type && 'trash' !== $post->post_status && ( 'publish' === $post->post_status || current_user_can( 'read_post', $post->ID ) ) ) {
				$out[ $id ] = $post;
			}
		}
		return $out;
	}

	public function tables(): array {
		$out = array();
		foreach ( self::posts() as $id => $post ) {
			$out[] = array( 'id' => (string) $id, 'name' => '' !== $post->post_title ? $post->post_title : '#' . $id );
		}
		return $out;
	}

	public function read( string $id ): ?array {
		$post = self::posts()[ $id ] ?? null;
		$rows = $post ? json_decode( $post->post_content, true ) : null;
		if ( ! is_array( $rows ) ) {
			return null;
		}
		$about = static fn( string $key ): array => (array) json_decode( (string) get_post_meta( $post->ID, $key, true ), true );
		$set   = $about( '_tablepress_table_options' );
		$seen  = $about( '_tablepress_table_visibility' );
		$show  = static fn( string $which, int $i ): bool => (bool) ( $seen[ $which ][ $i ] ?? 1 );
		$on    = static fn( string $key, bool $usual ): bool => (bool) ( $set[ $key ] ?? $usual );
		$table = array();
		foreach ( array_values( array_filter( $rows, 'is_array' ) ) as $row ) {
			$table[] = array_map( static fn( $cell ): string => Cells::from_html( is_scalar( $cell ) ? (string) $cell : '' ), array_values( $row ) );
		}
		[ $table, $spans ] = Joins::read( $table );
		// What is hidden there stays in the table, hidden here too: the formulas go on reading it. Not the hidden rows
		// before the headings or after the total: those two are the first and the last row in sight.
		$tall = count( $table );
		$from = 0;
		$to   = $tall;
		while ( $on( 'table_head', true ) && $from < $tall - 1 && ! $show( 'rows', $from ) ) {
			++$from;
		}
		while ( $on( 'table_foot', false ) && $to > $from + 1 && ! $show( 'rows', $to - 1 ) ) {
			--$to;
		}
		if ( $from > 0 || $to < $tall ) {
			$table = array_slice( Formulas::follow( $table, static fn( int $r ): ?int => $r < $from || $r >= $to ? null : $r - $from ), $from, $to - $from );
			$spans = array_values( array_filter( array_map( static fn( array $x ): array => array( $x[0] - $from, $x[1], $x[2], $x[3] ), $spans ), static fn( array $x ): bool => $x[0] >= 0 && $x[0] + $x[2] <= $to - $from ) );
		}
		$paint = array();
		foreach ( array_keys( $table ) as $r ) {
			if ( ! $show( 'rows', $r + $from ) ) {
				$paint[] = array( $r, -1, array( 'hide' => true ) );
			}
		}
		$cols = array();
		for ( $c = 0; $c < count( $table[0] ?? array() ); $c++ ) {
			$cols[] = $show( 'columns', $c ) ? array() : array( 'hide' => array( 'computer', 'tablet', 'phone' ) );
		}
		$live  = $on( 'use_datatables', true ) && $on( 'table_head', true );
		$pages = (int) ( $set['datatables_paginate_entries'] ?? 10 );
		return array(
			'rows'     => $table,
			'cols'     => $cols,
			'spans'    => $spans,
			'paint'    => $paint,
			'headings' => $on( 'table_head', true ),
			'foot'     => $on( 'table_foot', false ),
			'rowhead'  => false,
			'stripes'  => $on( 'alternating_row_colors', true ),
			'sort'     => $live && $on( 'datatables_sort', true ),
			'search'   => $live && $on( 'datatables_filter', true ),
			'per_page' => $live && $on( 'datatables_paginate', true ) && count( $table ) - count( $paint ) > $pages ? $pages : 0,
			'caption'  => $on( 'print_name', false ) ? $post->post_title : '',
		);
	}
}
