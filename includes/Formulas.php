<?php
/**
 * Formulas, as in a spreadsheet: a cell that begins with = says how to work out its number from other cells.
 *
 *   =B2*C2            =SUM(B2:B9)          =AVERAGE(B2:B9)       =ROUND(B2*1.2, 2)
 *   =MAX(B2:D2)-MIN(B2:D2)                 =B10*20%              =COUNT(B2:B9)
 *
 * Cells are named by their column letter and their row number, as in the grid of the panel: A1 is the first cell
 * of the table, its headings included. A range (B2:B9) goes in a function. The numbers are read as Cells::total()
 * reads them ("£38", "45 min", "1.250,50"), and the result is written as they are written: with their sign before
 * and their unit after when they all have the same. The functions are SUM, AVERAGE, MIN, MAX, COUNT, PRODUCT,
 * ROUND, ROUNDUP, ROUNDDOWN, ABS and INT; arguments go between commas or semicolons. A formula that cannot be
 * worked out (a word where a number should be, a division by nothing, a cell that comes back to itself) shows
 * nothing, so the table never shows a wrong number.
 *
 * The site works the formulas out when it draws the table: the page has the numbers, and visitors order, search
 * and filter by them. The table keeps the formulas.
 *
 * @package Taselo\Tables
 */

namespace Taselo\Tables;

defined( 'ABSPATH' ) || exit;

final class Formulas {

	private const FUNCTIONS = array( 'SUM', 'AVERAGE', 'AVG', 'MIN', 'MAX', 'COUNT', 'PRODUCT', 'ROUND', 'ROUNDUP', 'ROUNDDOWN', 'ABS', 'INT' );

	/** @var string[][] */
	private array $rows;
	/** @var array<string, array|false> Worked out: "r,c" => what Cells::amount() says, or false. */
	private array $done = array();
	/** @var array<string, true> Being worked out now: a cell met again comes back to itself. */
	private array $busy = array();
	private string $text = '';
	private int $at      = 0;
	/** @var array[] The cells the formula being read takes its numbers from, for how its result is written. */
	private array $from = array();
	/** Places a ROUND asked for, which the result is written with. */
	private ?int $round = null;

	/** The places the last ROUND asked for, used only when it is the whole formula. */
	private ?int $places = null;
	/** Whether arguments go between semicolons, as in a spreadsheet with a decimal comma: then 2,5 is a number. */
	private bool $semi = false;
	/** How deep in the brackets of functions the reading is. */
	private int $depth = 0;

	private function __construct( array $rows ) {
		$this->rows = $rows;
	}

	/** Whether a cell is a formula. */
	public static function is( string $cell ): bool {
		$cell = ltrim( $cell );
		return 1 === preg_match( '~^=\s*[^=>\s]~', $cell ); // not a line of ===, nor an arrow (=> see note)
	}

	/**
	 * The rows with each formula replaced by its result.
	 *
	 * @param string[][] $rows The rows of the table.
	 * @return string[][]
	 */
	public static function apply( array $rows ): array {
		$rows = array_values( $rows );
		$any  = false;
		foreach ( $rows as $row ) {
			foreach ( (array) $row as $cell ) {
				if ( is_string( $cell ) && self::is( $cell ) ) {
					$any = true;
					break 2;
				}
			}
		}
		if ( ! $any ) {
			return $rows;
		}
		$work = new self( $rows );
		foreach ( $rows as $r => $row ) {
			foreach ( (array) $row as $c => $cell ) {
				if ( is_string( $cell ) && self::is( $cell ) ) {
					$got             = $work->cell( $r, (int) $c );
					$rows[ $r ][ $c ] = false === $got ? '' : $got['text'];
				}
			}
		}
		return $rows;
	}

	/**
	 * The first rows and columns only, their formulas worked out: what a small drawing of the table shows. Only
	 * the cells those formulas need are worked out, so a long table costs little.
	 *
	 * @param string[][] $rows The rows of the table.
	 * @return string[][]
	 */
	public static function corner( array $rows, int $tall, int $wide ): array {
		$rows = array_values( $rows );
		$out  = array_map( static fn( $row ): array => array_slice( (array) $row, 0, $wide ), array_slice( $rows, 0, $tall ) );
		$work = null;
		foreach ( $out as $r => $row ) {
			foreach ( $row as $c => $cell ) {
				if ( is_string( $cell ) && self::is( $cell ) ) {
					$work           = $work ?? new self( $rows );
					$got            = $work->cell( $r, (int) $c );
					$out[ $r ][ $c ] = false === $got ? '' : $got['text'];
				}
			}
		}
		return $out;
	}

	/**
	 * What each formula gives, for the grid of the panel: "r,c" => the result, or '' when it cannot be worked out.
	 *
	 * @param string[][] $rows The rows of the table.
	 * @return array<string, string>
	 */
	public static function results( array $rows ): array {
		$rows = array_values( $rows );
		$done = self::apply( $rows );
		$out  = array();
		foreach ( $rows as $r => $row ) {
			foreach ( (array) $row as $c => $cell ) {
				if ( is_string( $cell ) && self::is( $cell ) ) {
					$out[ $r . ',' . $c ] = (string) ( $done[ $r ][ $c ] ?? '' );
				}
			}
		}
		return $out;
	}

	/**
	 * The rows with the cells each formula names moved, after rows were added or taken away, as a spreadsheet does.
	 * A range ending just above a row added at $joined takes it in: a row added at the end of a list is in its total.
	 *
	 * @param string[][] $rows   The rows, as they are now.
	 * @param callable   $to     Where row $i (from 0) was moved: its new place, or null when it was taken away.
	 * @param int        $joined A row added, or -1.
	 * @return string[][]
	 */
	public static function follow( array $rows, callable $to, int $joined = -1 ): array {
		$named = '~(?<![A-Z$])(\$?)([A-Z]{1,2})(\$?)(\d+)(?::(\$?)([A-Z]{1,2})(\$?)(\d+))?(?![A-Z(\d])~i';
		foreach ( $rows as $r => $row ) {
			foreach ( (array) $row as $c => $cell ) {
				if ( ! is_string( $cell ) || ! self::is( $cell ) ) {
					continue;
				}
				$rows[ $r ][ $c ] = (string) preg_replace_callback(
					$named,
					static function ( array $m ) use ( $to, $joined ): string {
						$one = ! isset( $m[6] ) || '' === $m[6];
						$lo  = (int) $m[4] - 1;
						$hi  = $one ? $lo : (int) $m[8] - 1;
						if ( $one ) {
							$n = $lo >= 0 ? $to( $lo ) : null;
							return null === $n ? '#REF' : $m[1] . $m[2] . $m[3] . ( $n + 1 );
						}
						// The rows between the two ends, where they are now: a deleted row drops out of the range.
						$from = min( $lo, $hi );
						$till = max( $lo, $hi );
						$kept = array();
						if ( $till - $from <= 5000 ) {
							for ( $p = $from; $p <= $till; $p++ ) {
								$n = $p >= 0 ? $to( $p ) : null;
								if ( null !== $n ) {
									$kept[] = $n;
								}
							}
						} else { // a long range: only its two ends, each moved to the nearest row that is still there
							for ( $p = $from; $p <= $till && null === ( $n = $p >= 0 ? $to( $p ) : null ); $p++ );
							for ( $q = $till; $q >= $from && null === ( $k = $q >= 0 ? $to( $q ) : null ); $q-- );
							if ( null !== $n && null !== $k ) {
								$kept = array( $n, $k );
							}
						}
						if ( ! $kept ) {
							return '#REF';
						}
						$low = min( $kept );
						$top = max( $kept );
						// A row added just under a column of cells joins it, as in a spreadsheet; not under a range along one row.
						if ( $joined >= 0 && $till > $from && $top === $joined - 1 ) {
							$top = $joined;
						}
						// Each end keeps its own $ and letter: a range written upside down stays upside down.
						$first = $lo <= $hi ? $low : $top;
						$last  = $lo <= $hi ? $top : $low;
						return $m[1] . $m[2] . $m[3] . ( $first + 1 ) . ':' . $m[5] . $m[6] . $m[7] . ( $last + 1 );
					},
					$cell
				);
			}
		}
		return $rows;
	}

	/** Whether a formula is written in a way this plugin reads (its cells are not looked at). */
	public static function knows( string $cell ): bool {
		$work = new self( array() );
		try {
			$work->read( ltrim( $cell ), true );
			return true;
		} catch ( \RuntimeException | \ArithmeticError $e ) {
			return false;
		}
	}

	/**
	 * What a cell says as a number, worked out if it is a formula.
	 *
	 * @return array|false What Cells::amount() says, with 'text' (the cell as it is shown); false for no number.
	 */
	private function cell( int $r, int $c ): array|false {
		$key = $r . ',' . $c;
		if ( isset( $this->done[ $key ] ) ) {
			return $this->done[ $key ];
		}
		$cell = (string) ( $this->rows[ $r ][ $c ] ?? '' );
		if ( ! self::is( $cell ) ) {
			$amount = Cells::amount( $cell );
			if ( null !== $amount && self::percent( $amount ) ) {
				$amount['value'] /= 100; // 20 % is a fifth, as in a spreadsheet
			}
			return $this->done[ $key ] = null === $amount ? false : $amount + array( 'text' => $cell );
		}
		if ( isset( $this->busy[ $key ] ) ) {
			throw new \RuntimeException( 'circle' );
		}
		$this->busy[ $key ] = true;
		// What the formula that asked for this cell was reading: kept, and given back after.
		$was = array( $this->text, $this->at, $this->from, $this->round, $this->places, $this->semi, $this->depth );
		try {
			$value = $this->read( ltrim( $cell ) );
			$out   = is_finite( $value ) ? $this->amount( $value, $this->from ) : false;
		} catch ( \RuntimeException | \ArithmeticError $e ) {
			$out = false; // a cell that asks for itself, through others or not, shows nothing; so do they
		}
		unset( $this->busy[ $key ] );
		[ $this->text, $this->at, $this->from, $this->round, $this->places, $this->semi, $this->depth ] = $was;
		return $this->done[ $key ] = $out;
	}

	/** A result as a cell would say it, written as the cells it comes from. */
	private function amount( float $value, array $from ): array {
		// From percentages only, a percentage; percentages with prices give a price: £100 * 20 % is £20.
		$pct   = $from && count( array_filter( $from, array( self::class, 'percent' ) ) ) === count( $from );
		$from  = $pct ? $from : array_values( array_filter( $from, static fn( array $one ): bool => ! self::percent( $one ) ) );
		$shown = $pct ? $value * 100 : $value;
		$base  = $from ? min( 4, max( array_column( $from, 'places' ) ) ) : 0;
		if ( null !== $this->round ) {
			$places = $this->round;
		} else {
			$places = 2; // a number that has no end, as 10 / 3
			for ( $p = $base; $p <= 4; $p++ ) {
				if ( abs( round( $shown, $p ) - $shown ) < 1e-9 ) {
					// As few places as the number needs, never fewer than its cells have; once it has some, two at least.
					$places = $p > $base ? max( 2, $p ) : $p;
					break;
				}
			}
			$places = max( $places, $base );
		}
		$text = Cells::write( $shown, $from, $places );
		$said = Cells::amount( $text ) ?? array( 'before' => '', 'after' => '', 'places' => $places, 'mark' => '', 'groups' => false );
		return array_merge( $said, array( 'value' => $value, 'text' => $text ) );
	}

	/** Whether what a cell says is a percentage: 20 %, 7.5%. */
	private static function percent( array $amount ): bool {
		return '%' === trim( (string) $amount['after'] ) && '' === trim( (string) $amount['before'] );
	}

	/* Reading a formula ----------------------------------------------------------------------------------- */

	private function read( string $formula, bool $dry = false ): float {
		$this->text   = strtoupper( (string) preg_replace( '~\s+~', '', substr( $formula, 1 ) ) );
		$this->at     = 0;
		$this->from   = array();
		$this->round  = null;
		$this->places = null;
		$this->depth  = 0;
		$this->semi   = str_contains( $this->text, ';' );
		$value       = $this->sum( $dry );
		if ( $this->at < strlen( $this->text ) ) {
			throw new \RuntimeException( 'more' );
		}
		return $value;
	}

	private function next(): string {
		return $this->text[ $this->at ] ?? '';
	}

	private function take( string $char ): bool {
		if ( $this->next() === $char ) {
			++$this->at;
			return true;
		}
		return false;
	}

	/** Additions and subtractions. */
	private function sum( bool $dry ): float {
		$value = $this->product( $dry );
		while ( in_array( $this->next(), array( '+', '-' ), true ) ) {
			$value = '+' === $this->text[ $this->at++ ] ? $value + $this->product( $dry ) : $value - $this->product( $dry );
		}
		return $value;
	}

	/** Multiplications and divisions. */
	private function product( bool $dry ): float {
		$value = $this->power( $dry );
		while ( in_array( $this->next(), array( '*', '/' ), true ) ) {
			if ( '*' === $this->text[ $this->at++ ] ) {
				$value *= $this->power( $dry );
			} else {
				$by = $this->power( $dry );
				if ( 0.0 === $by && ! $dry ) {
					throw new \RuntimeException( 'nothing' );
				}
				$value = $dry ? 0.0 : $value / $by;
			}
		}
		return $value;
	}

	private function power( bool $dry ): float {
		$value = $this->sign( $dry );
		if ( $this->take( '^' ) ) {
			$by = $this->power( $dry );
			if ( 0.0 === $value && $by < 0 && ! $dry ) {
				throw new \RuntimeException( 'nothing' );
			}
			$value = $dry ? 0.0 : $value ** $by;
		}
		return $value;
	}

	private function sign( bool $dry ): float {
		if ( $this->take( '-' ) ) {
			return -$this->sign( $dry );
		}
		if ( $this->take( '+' ) ) {
			return $this->sign( $dry );
		}
		$value = $this->one( $dry );
		while ( $this->take( '%' ) ) {
			$value /= 100;
		}
		return $value;
	}

	/** A number, a cell, a function or a part in brackets. */
	private function one( bool $dry ): float {
		if ( $this->take( '(' ) ) {
			$value = $this->sum( $dry );
			if ( ! $this->take( ')' ) ) {
				throw new \RuntimeException( 'bracket' );
			}
			return $value;
		}
		$rest = substr( $this->text, $this->at );
		global $wp_locale;
		// 2,5 is a number where the commas cannot part arguments: between semicolons, or outside a function on a
		// site that writes a decimal comma.
		$comma = $this->semi || ( 0 === $this->depth && ',' === ( $wp_locale->number_format['decimal_point'] ?? '.' ) );
		if ( preg_match( $comma ? '~^\d+([.,]\d+)?|^[.,]\d+~' : '~^\d+(\.\d+)?|^\.\d+~', $rest, $m ) ) {
			$this->at += strlen( $m[0] );
			return (float) str_replace( ',', '.', $m[0] );
		}
		if ( preg_match( '~^([A-Z]+)\(~', $rest, $m ) ) {
			$start     = $this->at;
			$this->at += strlen( $m[0] );
			$value     = $this->call( $m[1], $dry );
			// ROUND says how many places to write only when it holds the whole formula (a sign before it too): =ROUND(A1,0)/3 is not whole.
			if ( 1 === preg_match( '~^[-+]*$~', substr( $this->text, 0, $start ) ) && str_starts_with( $m[1], 'ROUND' ) && $this->at === strlen( $this->text ) ) {
				$this->round = $this->places;
			}
			return $value;
		}
		if ( preg_match( '~^\$?([A-Z]{1,2})\$?(\d+)(?!:)~', $rest, $m ) ) {
			$this->at += strlen( $m[0] );
			if ( $dry ) {
				return 0.0;
			}
			[ $r, $c ] = self::place( $m[1], $m[2] );
			if ( '' === trim( (string) ( $this->rows[ $r ][ $c ] ?? '' ) ) ) {
				return 0.0; // an empty cell counts as nothing
			}
			$got = $this->cell( $r, $c );
			if ( false === $got ) {
				throw new \RuntimeException( 'words' );
			}
			$this->from[] = $got;
			return (float) $got['value'];
		}
		throw new \RuntimeException( 'unknown' );
	}

	/** A function and what is between its brackets. */
	private function call( string $name, bool $dry ): float {
		if ( ! in_array( $name, self::FUNCTIONS, true ) ) {
			throw new \RuntimeException( 'function' );
		}
		$list = array();
		$had  = count( $this->from );
		++$this->depth;
		if ( ! $this->take( ')' ) ) {
			do {
				$rest = substr( $this->text, $this->at );
				if ( preg_match( '~^\$?([A-Z]{1,2})\$?(\d+):\$?([A-Z]{1,2})\$?(\d+)~', $rest, $m ) ) {
					$this->at += strlen( $m[0] );
					$list      = array_merge( $list, $dry ? array( 0.0 ) : $this->range( $m ) );
				} else {
					$list[] = $this->sum( $dry );
				}
			} while ( $this->semi ? $this->take( ';' ) : $this->take( ',' ) );
			if ( ! $this->take( ')' ) ) {
				throw new \RuntimeException( 'bracket' );
			}
		}
		--$this->depth;
		if ( $dry ) {
			return 0.0;
		}
		if ( 'COUNT' === $name ) {
			$this->from = array_slice( $this->from, 0, $had ); // how many: a plain number, not pounds nor minutes
		}
		$at = static fn( int $i ): float => (float) ( $list[ $i ] ?? 0 );
		switch ( $name ) {
			case 'SUM':
				return array_sum( $list );
			case 'AVERAGE':
			case 'AVG':
				if ( ! $list ) {
					throw new \RuntimeException( 'nothing' );
				}
				return array_sum( $list ) / count( $list );
			case 'MIN':
				return $list ? min( $list ) : 0.0;
			case 'MAX':
				return $list ? max( $list ) : 0.0;
			case 'COUNT':
				return (float) count( $list );
			case 'PRODUCT':
				return $list ? array_product( $list ) : 0.0;
			case 'ROUND':
				$to           = self::places( $at( 1 ) );
				$this->places = max( 0, min( 4, $to ) );
				return round( $at( 0 ), $to );
			case 'ROUNDUP':
			case 'ROUNDDOWN':
				$to           = self::places( $at( 1 ) );
				$this->places = max( 0, min( 4, $to ) );
				$ten  = 10 ** $to;
				$way  = 'ROUNDUP' === $name ? 'ceil' : 'floor';
				$sign = $at( 0 ) < 0 ? -1 : 1;
				return $sign * $way( abs( $at( 0 ) ) * $ten ) / $ten; // away from nothing, or towards it, as a spreadsheet does
			case 'ABS':
				return abs( $at( 0 ) );
			default: // INT
				return floor( $at( 0 ) );
		}
	}

	/** The places ROUND may ask for: more than 15 either way, a number has none left to round (and 10 ** -400 is nothing). */
	private static function places( float $asked ): int {
		return is_finite( $asked ) ? (int) max( -15, min( 15, $asked ) ) : 0;
	}

	/**
	 * The numbers of a range of cells. Cells with no number in them are left out, as a spreadsheet does; a formula
	 * that cannot be worked out is not: a total without it would be a wrong number.
	 *
	 * @param string[] $m The two corners, as read: [ all, column, row, column, row ].
	 * @return float[]
	 */
	private function range( array $m ): array {
		[ $r1, $c1 ] = self::place( $m[1], $m[2] );
		[ $r2, $c2 ] = self::place( $m[3], $m[4] );
		$list        = array();
		for ( $r = min( $r1, $r2 ); $r <= min( max( $r1, $r2 ), count( $this->rows ) - 1 ); $r++ ) {
			for ( $c = min( $c1, $c2 ); $c <= max( $c1, $c2 ); $c++ ) {
				if ( ! isset( $this->rows[ $r ][ $c ] ) ) {
					continue;
				}
				$got = $this->cell( $r, $c );
				if ( false !== $got ) {
					$list[]       = (float) $got['value'];
					$this->from[] = $got;
				} elseif ( self::is( (string) $this->rows[ $r ][ $c ] ) ) {
					throw new \RuntimeException( 'words' );
				}
			}
		}
		return $list;
	}

	/**
	 * Row and column, from 0, of a cell named as in the grid: "B", "12".
	 *
	 * @return int[]
	 */
	private static function place( string $letters, string $number ): array {
		if ( (int) $number < 1 ) {
			throw new \RuntimeException( 'unknown' ); // there is no row 0
		}
		$c = 0;
		foreach ( str_split( $letters ) as $letter ) {
			$c = $c * 26 + ( ord( $letter ) - 64 );
		}
		return array( max( 0, (int) $number - 1 ), $c - 1 );
	}
}
