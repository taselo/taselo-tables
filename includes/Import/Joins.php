<?php
/**
 * Joined cells of the other plugins. TablePress and Ninja Tables write a word in the cells that a joined one covers:
 * #colspan# joins with the cell before, #rowspan# with the one above, #span# with both.
 *
 * @package Taselo\Tables
 */

namespace Taselo\Tables\Import;

defined( 'ABSPATH' ) || exit;

final class Joins {

	/**
	 * @param string[][] $rows Rows of cells, with those words in them.
	 * @return array{0: string[][], 1: int[][]} The rows without them, and the joins: row, column, rows, columns.
	 */
	public static function read( array $rows ): array {
		$rows  = array_map( 'array_values', array_values( $rows ) );
		$is    = static fn( int $r, int $c, string $word ): bool => strtolower( trim( $rows[ $r ][ $c ] ?? '' ) ) === $word;
		$spans = array();
		$out   = $rows;
		foreach ( $rows as $r => $row ) {
			foreach ( $row as $c => $cell ) {
				if ( in_array( strtolower( trim( $cell ) ), array( '#colspan#', '#rowspan#', '#span#' ), true ) ) {
					$out[ $r ][ $c ] = '';
					continue;
				}
				$w = 1;
				$h = 1;
				while ( $is( $r, $c + $w, '#colspan#' ) ) {
					++$w;
				}
				while ( $is( $r + $h, $c, '#rowspan#' ) ) {
					++$h;
				}
				if ( $w * $h > 1 ) {
					$spans[] = array( $r, $c, $h, $w );
				}
			}
		}
		return array( $out, $spans );
	}
}
