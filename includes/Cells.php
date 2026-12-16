<?php
/**
 * The words of a cell. A cell is plain text with a few marks, as the texts of Taselo Gallery:
 *
 *   **bold**   *italic*   [words](address)   [[words](address)] a button   ![description](address) a picture
 *   ![name](gallery:id) the photos of a gallery of another plugin (taselo_tables_gallery), the first in sight
 *   {{words}} or {{green|words}} a label   ✓ ✗ a tick and a cross   ★★★★☆ ★★★★½ stars
 *   lines that begin with "- ", "✓ " or "✗ " are a list
 *   :phone: :clock: … an icon of ICONS
 *   a cell that is only a shortcode of another plugin, [add_to_cart id="12"], shows what it makes
 *
 * Everything is escaped, then the marks become HTML: a cell never carries HTML of its own.
 *
 * @package Taselo\Tables
 */

namespace Taselo\Tables;

defined( 'ABSPATH' ) || exit;

final class Cells {

	private const MARKS = '~!\[([^\[\]]{0,200})\]\(([^)\s]{1,1000})\)|\[\[([^\[\]]{1,200})\]\(([^)\s]{1,1000})\)\]|\[([^\[\]]{1,400})\]\(([^)\s]{1,1000})\)~u';

	private const LABEL  = '~\{\{(?:([a-z]{3,6})\|)?([^{}|\n]{1,80})\}\}~u';
	private const POINT  = '~^(-|•|[✓✔]|[✗✘✕])\s+(\S.*)$~u';
	private const COLOURS = array(
		'green'  => '#16a34a',
		'blue'   => '#2563eb',
		'orange' => '#ea580c',
		'purple' => '#9333ea',
		'teal'   => '#0d9488',
		'pink'   => '#db2777',
		'amber'  => '#d97706',
		'red'    => '#dc2626',
		'grey'   => '#64748b',
	);
	/** Icons a cell can have, drawn on a grid of 24, with lines (as the icons of the panel). */
	public const ICONS = array(
		'phone'    => 'M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2z',
		'mail'     => 'M3 6h18v12H3zM3 7l9 6 9-6',
		'pin'      => 'M12 21s-7-6.2-7-11a7 7 0 0 1 14 0c0 4.8-7 11-7 11zM12 7.5a2.5 2.5 0 1 0 0 5 2.5 2.5 0 0 0 0-5z',
		'clock'    => 'M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18zM12 7v5l3 2',
		'calendar' => 'M4 6h16v14H4zM4 10h16M8 3v5M16 3v5',
		'truck'    => 'M3 6h11v10H3zM14 10h4l3 3v3h-7M7.5 19a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3zM17.5 19a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3z',
		'cart'     => 'M3 4h2l2.4 11h10.2L20 8H6.2M9 20a1 1 0 1 0 0-2 1 1 0 0 0 0 2zM17 20a1 1 0 1 0 0-2 1 1 0 0 0 0 2z',
		'card'     => 'M3 6h18v12H3zM3 10h18M7 15h4',
		'gift'     => 'M4 10h16v10H4zM3 7h18v3H3zM12 7v13M12 7c-1.5-3-5-3-5-1s3 1 5 1c2 0 5 1 5-1s-3.5-2-5 1',
		'user'     => 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM4 21a8 8 0 0 1 16 0',
		'globe'    => 'M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18zM3 12h18M12 3c2.5 2.5 3.5 5.5 3.5 9s-1 6.5-3.5 9c-2.5-2.5-3.5-5.5-3.5-9s1-6.5 3.5-9z',
		'wifi'     => 'M2 9a15 15 0 0 1 20 0M5.5 12.5a10 10 0 0 1 13 0M9 16a5 5 0 0 1 6 0M12 19.5h.01',
		'parking'  => 'M4 4h16v16H4zM10 17V7h3.5a3 3 0 0 1 0 6H10',
		'access'   => 'M13 3.5a1.5 1.5 0 1 0 0 3 1.5 1.5 0 0 0 0-3zM12 8v5h5l2 5M9 10h6M8 11.3a5 5 0 1 0 6.6 6.9',
		'leaf'     => 'M5 19C5 10 10 5 20 4c-1 10-6 15-15 15zM5 19l8-8',
		'heart'    => 'M12 20s-8-5-8-11a4.5 4.5 0 0 1 8-2.8A4.5 4.5 0 0 1 20 9c0 6-8 11-8 11z',
		'info'     => 'M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18zM12 11v6M12 7.5h.01',
		'warning'  => 'M12 4l9 16H3zM12 10v4M12 17h.01',
	);
	private const ICON = '~:([a-z]{3,8}):~';

	/** A shortcode of another plugin, alone in the cell: [name …] or [name …]…[/name]. Not one of ours. */
	private const CODE = '~^\[([a-zA-Z0-9_-]{2,60})(?:\s[^\[\]]{0,500})?\](?:[^\[\]]{0,2000}\[/\1\])?$~';

	public static function is_code( string $text ): bool {
		return 1 === preg_match( self::CODE, trim( $text ), $m ) && ! str_starts_with( $m[1], 'taselo' ) && shortcode_exists( $m[1] );
	}

	private static function icon( string $name ): string {
		return '<svg class="tsl-tab__icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="' . self::ICONS[ $name ] . '"/></svg>';
	}

	private const YES = '<svg class="tsl-tab__yes" viewBox="0 0 20 20" aria-hidden="true" focusable="false"><path d="M4 10.6l4 4 8-9"/></svg>';
	private const NO  = '<svg class="tsl-tab__no" viewBox="0 0 20 20" aria-hidden="true" focusable="false"><path d="M5 5l10 10M15 5L5 15"/></svg>';

	public static function html( string $text ): string {
		if ( self::is_code( $text ) ) {
			// What the other plugin makes. A table inside it would be a table in a table: not here.
			static $deep = 0;
			if ( $deep > 0 ) {
				return '';
			}
			++$deep;
			$made = do_shortcode( trim( $text ) );
			--$deep;
			// Another plugin's HTML: only the tags and attributes a table may hold.
			return '<span class="tsl-tab__code">' . wp_kses( $made, Plugin::instance()->block()->allowed_html() ) . '</span>';
		}
		$lines = explode( "\n", $text );
		if ( 1 === count( $lines ) || count( preg_grep( self::POINT, $lines ) ?: array() ) < 2 ) {
			return self::inline( $text );
		}
		// Words and lists, one after the other.
		$out  = '';
		$part = array();
		$list = '';
		$end  = static function () use ( &$out, &$part, &$list ): void {
			$out .= $part ? self::inline( implode( "\n", $part ) ) : '';
			$out .= '' !== $list ? '<ul class="tsl-tab__list">' . $list . '</ul>' : '';
			$part = array();
			$list = '';
		};
		foreach ( $lines as $line ) {
			if ( preg_match( self::POINT, $line, $m ) ) {
				if ( $part ) {
					$end();
				}
				$mark  = str_contains( '✓✔', $m[1] ) ? self::YES : ( str_contains( '✗✘✕', $m[1] ) ? self::NO : '' );
				$said  = self::NO === $mark ? '<span class="tsl-tab__hidden">' . esc_html__( 'Not included:', 'taselo-tables' ) . ' </span>' : '';
				$list .= '<li' . ( '' === $mark ? ' class="is-dot"' : '' ) . '>' . $mark . '<span>' . $said . self::inline( $m[2] ) . '</span></li>';
			} else {
				if ( '' !== $list ) {
					$end();
				}
				$part[] = $line;
			}
		}
		$end();
		return $out;
	}

	private static function stars( string $run ): string {
		$total = mb_strlen( $run );
		$score = mb_substr_count( $run, '★' ) + ( str_contains( $run, '½' ) ? 0.5 : 0 );
		$said  = number_format_i18n( $score, str_contains( $run, '½' ) ? 1 : 0 );
		if ( $total >= 5 ) {
			/* translators: 1: the stars given, 2: the most there can be. */
			$said = sprintf( __( '%1$s out of %2$s', 'taselo-tables' ), $said, number_format_i18n( $total ) );
		}
		return '<span class="tsl-tab__stars" aria-hidden="true" data-s="' . str_repeat( '★', $total ) . '" style="--s:' . round( $score / $total * 100, 1 ) . '%"></span><span class="tsl-tab__hidden">' . esc_html( $said ) . '</span>';
	}

	private static function inline( string $text ): string {
		$kept = array();
		$keep = static function ( string $html ) use ( &$kept ): string {
			$kept[] = $html;
			return "\x01" . ( count( $kept ) - 1 ) . "\x02";
		};
		$text = preg_replace_callback(
			self::MARKS,
			static function ( array $m ) use ( $keep ): string {
				$at  = isset( $m[5] ) ? 5 : ( isset( $m[3] ) ? 3 : 1 );
				if ( 1 === $at && str_starts_with( $m[2], 'gallery:' ) ) {
					return $keep( self::gallery( substr( $m[2], 8 ), $m[1] ) );
				}
				$url = esc_url( $m[ $at + 1 ], array( 'http', 'https', 'mailto', 'tel' ) );
				if ( '' === $url ) {
					return $m[ $at ];
				}
				if ( 1 === $at ) {
					return $keep( '<img class="tsl-tab__img" src="' . $url . '" alt="' . esc_attr( $m[1] ) . '" loading="lazy" decoding="async">' );
				}
				$out = preg_match( '~^https?://~i', $url ) && ! str_starts_with( $url, home_url() );
				return $keep( '<a' . ( 3 === $at ? ' class="tsl-tab__btn"' : '' ) . ' href="' . $url . '"' . ( $out ? ' target="_blank" rel="noopener"' : '' ) . '>' ) . $m[ $at ] . $keep( '</a>' );
			},
			str_replace( array( "\x01", "\x02" ), '', $text )
		) ?? $text;
		$text = preg_replace_callback(
			self::LABEL,
			static function ( array $m ) use ( $keep ): string {
				$words = trim( $m[2] );
				// With no colour chosen, the same words have the same one everywhere.
				$hue = self::COLOURS[ $m[1] ] ?? array_values( self::COLOURS )[ crc32( mb_strtolower( $words ) ) % 7 ];
				return $keep( '<span class="tsl-tab__label" style="--l:' . $hue . '">' . str_replace( array( '[', ']' ), array( '&#91;', '&#93;' ), esc_html( $words ) ) . '</span>' );
			},
			$text
		) ?? $text;
		$text = preg_replace_callback( self::ICON, static fn( array $m ): string => isset( self::ICONS[ $m[1] ] ) ? $keep( self::icon( $m[1] ) ) : $m[0], $text ) ?? $text;
		$text = preg_replace_callback( '~★+½?☆*|½?☆+~u', static fn( array $m ): string => mb_strlen( $m[0] ) > 1 ? $keep( self::stars( $m[0] ) ) : $m[0], $text ) ?? $text;
		$only = trim( $text );
		$text = preg_replace_callback(
			'~([✓✔])|[✗✘✕]~u',
			static function ( array $m ) use ( $keep, $only ): string {
				$yes = isset( $m[1] );
				return $keep( ( $yes ? self::YES : self::NO ) . ( 1 === mb_strlen( $only ) ? '<span class="tsl-tab__hidden">' . ( $yes ? esc_html__( 'Yes', 'taselo-tables' ) : esc_html__( 'No', 'taselo-tables' ) ) . '</span>' : '' ) );
			},
			$text
		) ?? $text;
		$html = str_replace( array( '[', ']' ), array( '&#91;', '&#93;' ), esc_html( $text ) ); // Not a shortcode.
		$html = (string) preg_replace( '~\*\*(?=\S)(.+?)(?<=\S)\*\*~s', '<strong>$1</strong>', $html );
		$html = (string) preg_replace( '~(?<![*\w])\*(?=\S)([^*\n]+?)(?<=\S)\*(?![*\w])~', '<em>$1</em>', $html );
		$html = str_replace( "\n", '<br>', $html );
		return (string) preg_replace_callback( "~\x01(\d+)\x02~", static fn( array $m ): string => $kept[ (int) $m[1] ] ?? '', $html );
	}

	/**
	 * A gallery in a cell: its photos, from the plugin that has it (Taselo Gallery); nothing when it is not there.
	 * The first is in sight with how many more; a click opens them all; in Cards they slide.
	 */
	private static function gallery( string $id, string $name ): string {
		$photos = apply_filters( 'taselo_tables_gallery', array(), sanitize_key( $id ) );
		$photos = array_values( array_filter( is_array( $photos ) ? $photos : array(), static fn( $p ): bool => is_array( $p ) && '' !== esc_url( (string) ( $p['src'] ?? '' ) ) ) );
		if ( ! $photos ) {
			return '';
		}
		$many = count( $photos );
		$out  = '<span class="tsl-tab__gallery" role="group" aria-label="' . esc_attr( '' !== trim( $name ) ? $name : __( 'Gallery', 'taselo-tables' ) ) . '" data-n="' . $many . '"><span class="tsl-tab__strip">';
		foreach ( $photos as $i => $p ) {
			$full = esc_url( (string) ( $p['full'] ?? '' ) );
			$out .= '<img class="tsl-tab__img" src="' . esc_url( (string) $p['src'] ) . '"' . ( '' !== $full ? ' data-full="' . $full . '"' : '' )
				. ( ! empty( $p['width'] ) && ! empty( $p['height'] ) ? ' width="' . (int) $p['width'] . '" height="' . (int) $p['height'] . '"' : '' )
				. ' alt="' . esc_attr( (string) ( $p['alt'] ?? '' ) ) . '" loading="lazy" decoding="async">';
		}
		$out .= '</span>';
		if ( $many > 1 ) {
			$out .= '<span class="tsl-tab__count" aria-hidden="true">+' . ( $many - 1 ) . '</span>';
		}
		return $out . '</span>';
	}

	/** Only the words, without marks. */
	public static function plain( string $text ): string {
		if ( self::is_code( $text ) ) {
			return '';
		}
		$text = preg_replace_callback( self::ICON, static fn( array $m ): string => isset( self::ICONS[ $m[1] ] ) ? '' : $m[0], $text ) ?? $text;
		$text = preg_replace_callback( self::MARKS, static fn( array $m ): string => $m[5] ?? $m[3] ?? $m[1], $text ) ?? $text;
		$text = preg_replace( self::LABEL, '$2', $text ) ?? $text;
		return trim( str_replace( array( '**', "\n" ), array( '', ' ' ), $text ) );
	}

	/** A price on its own: "£24", "from £24", "24 € / month". */
	public static function is_price( string $text ): bool {
		$text = self::plain( $text );
		$sign = '(?:\p{Sc}|\b(?:EUR|USD|GBP|CHF|AUD|CAD|kr|zł|Kč|Ft|lei)\b)';
		return mb_strlen( $text ) <= 24 && 1 === preg_match( '~^(?:\p{L}{1,6}\.?\s)?(?:\p{L}{0,2}' . $sign . '\s?\d|\d[\d.,\x27\s]*' . $sign . ')~u', $text );
	}

	/**
	 * What a cell says, for the menus that filter: one thing, or one for each line or label.
	 *
	 * @return string[]
	 */
	public static function values( string $text ): array {
		$parts = explode( "\n", $text );
		if ( 1 === count( $parts ) && preg_match_all( self::LABEL, $text, $labels ) > 1 ) {
			$parts = $labels[2];
		}
		$out = array();
		foreach ( $parts as $part ) {
			if ( preg_match( self::POINT, $part, $m ) ) {
				if ( str_contains( '✗✘✕', $m[1] ) ) {
					continue; // what it does not have
				}
				$part = $m[2];
			}
			$said = self::is_picture( $part ) ? '' : trim( self::plain( $part ), " *\t" );
			if ( preg_match( '~^[✓✔]$~u', $said ) ) {
				$said = __( 'Yes', 'taselo-tables' );
			} elseif ( preg_match( '~^[✗✘✕]$~u', $said ) ) {
				$said = __( 'No', 'taselo-tables' );
			}
			if ( '' !== $said ) {
				$out[] = mb_substr( $said, 0, 80 );
			}
		}
		return array_values( array_unique( $out ) );
	}

	/** The order of a menu: sizes by size, days by day, the rest by name or number. */
	public static function compare( string $a, string $b ): int {
		global $wp_locale;
		static $order = null;
		if ( null === $order ) {
			$sizes = array( 'xxxs', 'xxs', 'xs', 's', 'm', 'l', 'xl', 'xxl', 'xxxl' );
			$days  = isset( $wp_locale->weekday ) ? array_values( $wp_locale->weekday ) : array();
			$days  = array_map( 'mb_strtolower', array_merge( array_slice( $days, 1 ), array_slice( $days, 0, 1 ) ) ); // from Monday
			$order = array_flip( $sizes ) + array_flip( $days );
		}
		[ $x, $y ] = array( mb_strtolower( $a ), mb_strtolower( $b ) );
		return isset( $order[ $x ], $order[ $y ] ) ? $order[ $x ] <=> $order[ $y ] : strnatcasecmp( remove_accents( $a ), remove_accents( $b ) );
	}

	/** A picture on its own. */
	public static function is_picture( string $text ): bool {
		return 1 === preg_match( '~^!\[[^\[\]]*\]\([^)\s]+\)$~', trim( $text ) );
	}

	/** HTML of another plugin, as a cell of ours. */
	public static function from_html( string $html ): string {
		$html = (string) preg_replace( '~<(script|style)\b.*?</\1>~is', '', $html );
		$attr = static fn( string $tag, string $name ): string => preg_match( '~\b' . $name . '\s*=\s*(["\'])(.*?)\1~is', $tag, $m ) ? trim( str_replace( array( '[', ']' ), '', $m[2] ) ) : '';
		$html = (string) preg_replace_callback( '~<img\b[^>]*>~i', static fn( array $m ): string => '' !== $attr( $m[0], 'src' ) ? '![' . $attr( $m[0], 'alt' ) . '](' . str_replace( ' ', '%20', $attr( $m[0], 'src' ) ) . ')' : '', $html );
		$html = (string) preg_replace_callback(
			'~(<a\b[^>]*>)(.*?)</a>~is',
			static function ( array $m ) use ( $attr ): string {
				$words = trim( wp_strip_all_tags( $m[2] ) );
				$url   = str_replace( ' ', '%20', $attr( $m[1], 'href' ) );
				return '' === $words || '' === $url || preg_match( '~^!?\[~', $words ) ? $m[2] : '[' . $words . '](' . $url . ')';
			},
			$html
		);
		$html = (string) preg_replace( array( '~<br\s*/?>\n?~i', '~</p>\s*<p[^>]*>~i', '~</?(strong|b)(\s[^>]*)?>~i', '~</?(em|i)(\s[^>]*)?>~i', '~</li>\s*~i' ), array( "\n", "\n", '**', '*', "\n" ), $html );
		return trim( html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
	}

	/** The sum or the average of a column, written as its cells are: "£96", "45 min". Nothing if it has no numbers. */
	public static function total( array $cells, string $how ): string {
		global $wp_locale;
		$point  = $wp_locale->number_format['decimal_point'] ?? '.';
		$values = array();
		$before = array();
		$after  = array();
		$mark   = $point;
		$places = 0;
		$groups = false;
		foreach ( $cells as $cell ) {
			$cell = self::plain( (string) $cell );
			// A time or a date is not a number to add.
			if ( preg_match( '~\d\s*[:/]\s*\d|\d[.-]\d+[.-]\d~', $cell ) && ! preg_match( '~^\D*\d{1,3}([.,]\d{3})+(?!\d)~', $cell ) ) {
				continue;
			}
			if ( ! preg_match( "~^([^\d\p{L}]*?(?:\p{Lu}{1,3}\s?)?)([-−]?)([^\d\p{L}\s]?)(\d[\d.,'   ]*)(.*)$~u", $cell, $m ) ) {
				continue;
			}
			$n      = rtrim( $m[4], " .,'  " );
			$tail   = substr( $m[4], strlen( $n ) ) . $m[5];
			$n      = (string) preg_replace( "~['   ]~u", '', $n );
			$dot    = strrpos( $n, '.' );
			$comma  = strrpos( $n, ',' );
			$here   = '';
			if ( false !== $dot && false !== $comma ) {
				$here   = $dot > $comma ? '.' : ',';
				$groups = true;
			} elseif ( false !== $dot || false !== $comma ) {
				$one    = false !== $dot ? '.' : ',';
				$threes = (bool) preg_match( '~^\d{1,3}(\\' . $one . '\d{3})+$~', $n );
				if ( substr_count( $n, $one ) > 1 || ( $threes && $one !== $point ) ) {
					$groups = true;
				} else {
					$here = $one;
				}
			}
			if ( '' !== $here ) {
				$mark   = $here;
				$places = max( $places, strlen( $n ) - strrpos( $n, $here ) - 1 );
			}
			$n        = str_replace( '' !== $here ? ( '.' === $here ? ',' : '.' ) : array( '.', ',' ), '', $n );
			$values[] = ( '' !== $m[2] ? -1 : 1 ) * (float) str_replace( ',', '.', $n );
			$before[] = $m[1] . $m[3];
			$after[]  = rtrim( $tail );
		}
		if ( ! $values ) {
			return '';
		}
		$sum = array_sum( $values );
		if ( 'average' === $how ) {
			$sum   /= count( $values );
			$places = floor( $sum ) === $sum ? $places : max( $places, 1 );
		}
		$places = min( 4, $places );
		$same   = static fn( array $list ): string => 1 === count( array_unique( $list ) ) ? $list[0] : '';
		$number = number_format( abs( $sum ), $places, $mark, $groups || abs( $sum ) >= 10000 ? ( ',' === $mark ? '.' : ',' ) : '' );
		return ( $sum < 0 ? '−' : '' ) . $same( $before ) . $number . $same( $after );
	}

	/** A cell as it is kept. */
	public static function clean( mixed $value ): string {
		$text = is_scalar( $value ) ? wp_check_invalid_utf8( (string) $value, true ) : '';
		$text = (string) preg_replace( '~[\x00-\x08\x0B\x0C\x0E-\x1F]~', '', str_replace( array( "\r\n", "\r" ), "\n", $text ) );
		return mb_substr( rtrim( $text, "\n" ), 0, 5000 );
	}
}
