<?php
/**
 * Rows in groups. A column chosen with "Group the rows by this column" gives each of its values a title, a cell as
 * wide as the table, with the rows of that value under it, in the order the values first come; the column itself
 * no longer shows, as its title says it. Rows with nothing in it come first, with no title. Titles written by hand
 * (cells merged across a whole row) give way to these.
 *
 * At the end of each group, titles by hand or by a column, an add-on can put rows of its own: the total of the
 * group, for example (filter taselo_tables_group_end). They have the class is-sum and go, as the titles do, while
 * visitors search, filter or order the rows.
 *
 * @package Taselo\Tables
 */

namespace Taselo\Tables;

defined( 'ABSPATH' ) || exit;

final class Grouping {

	/** The column chosen, or -1: the first that has it, in a table of two columns or more. */
	public static function column( array $cols ): int {
		foreach ( $cols as $c => $col ) {
			if ( ! empty( $col['group'] ) ) {
				return count( $cols ) > 1 ? (int) $c : -1;
			}
		}
		return -1;
	}

	/**
	 * The table with its rows in groups, and the place of the rows added at the end of a group.
	 *
	 * @param array $data  Rows, cols, spans and paint, as render_html has them.
	 * @param int   $top   Where the body begins.
	 * @param int   $bot   Where it ends (the last row, if the table has one, is after it).
	 * @return array{0: array, 1: int, 2: int[]} The table, where its body ends now, the rows of the add-ons.
	 */
	public static function arrange( array $data, int $top, int $bot ): array {
		$rows  = array_values( (array) ( $data['rows'] ?? array() ) );
		$cols  = (array) ( $data['cols'] ?? array() );
		$wide  = count( $rows[0] ?? array() );
		$by    = self::column( $cols );
		$adds  = has_filter( 'taselo_tables_group_end' );
		if ( ( $by < 0 && ! $adds ) || $wide < 2 || $bot <= $top ) {
			return array( $data, $bot, array() );
		}
		$spans = (array) ( $data['spans'] ?? array() );
		$band  = array();
		foreach ( $spans as [ $r, $c, $h, $w ] ) {
			if ( $r >= $top && $r < $bot && 0 === $c && 1 === $h && $w === $wide ) {
				$band[ $r ] = true;
			}
		}

		if ( $by < 0 && ! $band ) {
			return array( $data, $bot, array() ); // no titles, no groups
		}

		/* The body as groups: [ title row or null, rows ]. Each row keeps where it was, for its joins and colours. */
		$groups = array();
		if ( $by > -1 ) {
			$keys = array();
			// A cell joined down the column says its words once, in the first: they are of all its rows.
			$from = array();
			foreach ( $spans as [ $r, $c, $h, $w ] ) {
				for ( $y = $r; $c === $by && $y < $r + $h; $y++ ) {
					$from[ $y ] = $r;
				}
			}
			for ( $r = $top; $r < $bot; $r++ ) {
				if ( isset( $band[ $r ] ) ) {
					continue; // titles by hand give way
				}
				$says = (string) ( $rows[ $from[ $r ] ?? $r ][ $by ] ?? '' );
				$key  = mb_strtolower( trim( Cells::plain( $says ) ) );
				if ( ! isset( $keys[ $key ] ) ) {
					$keys[ $key ] = count( $groups );
					$groups[]     = array( '' === $key ? null : array_pad( array( $says ), $wide, '' ), array() );
				}
				$groups[ $keys[ $key ] ][1][] = $r;
			}
			// Rows with nothing in the column first, with no title.
			usort( $groups, static fn( array $a, array $b ): int => ( null === $a[0] ? 0 : 1 ) <=> ( null === $b[0] ? 0 : 1 ) );
			$cols[ $by ]['hide'] = array( 'computer', 'tablet', 'phone' );
		} else {
			$groups[] = array( null, array() );
			for ( $r = $top; $r < $bot; $r++ ) {
				if ( isset( $band[ $r ] ) ) {
					$groups[] = array( $r, array() );
				} else {
					$groups[ count( $groups ) - 1 ][1][] = $r;
				}
			}
		}
		// The word of the last row ("Total") goes to the next column when the rows are grouped by its own, which does not show.
		if ( $by > -1 && $bot < count( $rows ) && '' !== trim( (string) ( $rows[ $bot ][ $by ] ?? '' ) ) && ! array_filter( $spans, static fn( array $s ): bool => $s[0] <= $bot && $bot < $s[0] + $s[2] ) ) {
			for ( $c = 0; $c < $wide; $c++ ) {
				if ( $c !== $by && count( (array) ( $cols[ $c ]['hide'] ?? array() ) ) < 3 ) {
					if ( '' === trim( (string) $rows[ $bot ][ $c ] ) && '' === (string) ( $cols[ $c ]['total'] ?? '' ) ) {
						$rows[ $bot ][ $c ]  = $rows[ $bot ][ $by ];
						$rows[ $bot ][ $by ] = '';
					}
					break;
				}
			}
		}
		$foot = $bot < count( $rows ) ? $rows[ $bot ] : array();

		/* The rows again, in their new places. */
		$out   = array_slice( $rows, 0, $top );
		$where = array(); // old row => new row
		for ( $r = 0; $r < $top; $r++ ) {
			$where[ $r ] = $r;
		}
		$titles = array();
		$sums   = array();
		foreach ( $groups as [ $title, $list ] ) {
			if ( is_int( $title ) ) {
				$where[ $title ] = count( $out );
				$out[]           = $rows[ $title ];
			} elseif ( is_array( $title ) ) {
				$titles[] = count( $out );
				$out[]    = $title;
			}
			foreach ( $list as $r ) {
				$where[ $r ] = count( $out );
				$out[]       = $rows[ $r ];
			}
			if ( $adds && $list && null !== $title ) { // rows with no title are not a group
				/**
				 * Rows at the end of a group (its total, for example): rows of cells as wide as the table.
				 *
				 * @param array $more  The rows to add.
				 * @param array $group The rows of the group, as they are written.
				 * @param array $cols  The columns.
				 * @param array $foot  The last row of the table, if it has one.
				 * @param array $data  The table and its options.
				 */
				foreach ( (array) apply_filters( 'taselo_tables_group_end', array(), array_map( static fn( int $r ): array => $rows[ $r ], $list ), $cols, $foot, $data ) as $more ) {
					if ( is_array( $more ) ) {
						$sums[] = count( $out );
						$out[]  = array_pad( array_slice( array_map( 'strval', array_values( $more ) ), 0, $wide ), $wide, '' );
					}
				}
			}
		}
		$end = count( $out );
		for ( $r = $bot; $r < count( $rows ); $r++ ) {
			$where[ $r ] = count( $out );
			$out[]       = $rows[ $r ];
		}

		/* Joins and colours follow their rows; a join down the rows stays only if its rows are still together. */
		$joined = array();
		foreach ( $spans as [ $r, $c, $h, $w ] ) {
			$together = isset( $where[ $r ] );
			for ( $k = 1; $together && $k < $h; $k++ ) {
				$together = ( $where[ $r + $k ] ?? -1 ) === $where[ $r ] + $k;
			}
			if ( ! $together ) {
				continue;
			}
			$joined[] = array( $where[ $r ], $c, $h, $w );
		}
		foreach ( $titles as $r ) {
			$joined[] = array( $r, 0, 1, $wide );
		}
		$paint = array();
		foreach ( (array) ( $data['paint'] ?? array() ) as $one ) {
			[ $r, $c, $how ] = $one;
			if ( -1 === $r ) {
				$paint[] = $one;
			} elseif ( isset( $where[ $r ] ) ) {
				$paint[] = array( $where[ $r ], $c, $how );
			}
		}
		return array( array_merge( $data, array( 'rows' => $out, 'cols' => $cols, 'spans' => $joined, 'paint' => $paint ) ), $end, $sums );
	}
}
