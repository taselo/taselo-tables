<?php
/**
 * The tables of TablePress.
 *
 * @package Taselo\Tables
 */

namespace Taselo\Tables\Import;

use Taselo\Tables\Cells;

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
		$table = array();
		foreach ( array_values( $rows ) as $r => $row ) {
			if ( ! is_array( $row ) || ! $show( 'rows', $r ) ) {
				continue;
			}
			$line = array();
			foreach ( array_values( $row ) as $c => $cell ) {
				if ( $show( 'columns', $c ) ) {
					$line[] = Cells::from_html( is_scalar( $cell ) ? (string) $cell : '' );
				}
			}
			$table[] = $line;
		}
		$on    = static fn( string $key, bool $usual ): bool => (bool) ( $set[ $key ] ?? $usual );
		$live  = $on( 'use_datatables', true ) && $on( 'table_head', true );
		$pages = (int) ( $set['datatables_paginate_entries'] ?? 10 );
		return array(
			'rows'     => $table,
			'headings' => $on( 'table_head', true ),
			'rowhead'  => false,
			'stripes'  => $on( 'alternating_row_colors', true ),
			'sort'     => $live && $on( 'datatables_sort', true ),
			'search'   => $live && $on( 'datatables_filter', true ),
			'per_page' => $live && $on( 'datatables_paginate', true ) && count( $table ) > $pages ? $pages : 0,
			'caption'  => $on( 'print_name', false ) ? $post->post_title : '',
		);
	}
}
