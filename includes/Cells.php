<?php
/**
 * The words of a cell. A cell is plain text with a few marks, as the texts of Taselo Gallery:
 *
 *   **bold**   *italic*   [words](address)   [[words](address)] a button   ![description](address) a picture
 *   ![name](gallery:id) the photos of a gallery of another plugin (taselo_tables_gallery), the first in sight
 *   {{words}} or {{green|words}} a label   ✓ ✗ a tick and a cross   ★★★★☆ ★★★★½ stars
 *   lines that begin with "- ", "✓ " or "✗ " are a list
 *   :phone: :clock: … an icon of ICONS; :check: and :cross: are ✓ and ✗ too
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

	/** A tick and a cross can be written in letters too, as the icons are. */
	private static function ticks( string $text ): string {
		return str_replace( array( ':check:', ':cross:' ), array( '✓', '✗' ), $text );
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
		$text = self::ticks( $text );
		$tidy = self::tidy( $text );
		if ( null !== $tidy ) {
			return $tidy;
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

	/**
	 * A cell that is only an email, a telephone number, a web address or a number with its unit dresses by itself:
	 * the first three can be clicked, with their icon; the unit is quieter than the number ("45 min").
	 * Null when the cell is something else, or has marks of its own.
	 */
	public static function tidy( string $text ): ?string {
		$text = trim( $text );
		if ( '' === $text || mb_strlen( $text ) > 80 || str_contains( $text, "\n" ) || preg_match( '~[*\[\]{}:★☆✓✔✗✘✕<>]~u', $text ) && ! preg_match( '~^https?://~i', $text ) ) {
			return null;
		}
		$link = static function ( string $url, string $words, string $icon, bool $away = false ): string {
			return '<a class="tsl-tab__link" href="' . esc_url( $url, array( 'http', 'https', 'mailto', 'tel' ) ) . '"' . ( $away ? ' target="_blank" rel="noopener"' : '' ) . '>' . self::icon( $icon ) . '<span>' . str_replace( array( '[', ']' ), array( '&#91;', '&#93;' ), esc_html( $words ) ) . '</span></a>';
		};
		if ( is_email( $text ) ) {
			// It may go to a new line only after the @, never in the middle of a word.
			return self::breaks( $link( 'mailto:' . $text, $text, 'mail' ) );
		}
		// Hours from – to ("09.00 – 18.00"): on one line.
		if ( preg_match( '~^\d{1,2}[.:]\d\d\s*[-–]\s*\d{1,2}[.:]\d\d$~u', $text ) ) {
			return '<span class="tsl-tab__keep">' . esc_html( $text ) . '</span>';
		}
		if ( self::is_phone( $text ) ) {
			return $link( 'tel:' . preg_replace( '~[^\d+]~', '', $text ), $text, 'phone' );
		}
		if ( preg_match( '~^(?:https?://|www\.)[^\s/]+\.[^\s]{2,}$~i', $text ) ) {
			$url = preg_match( '~^www\.~i', $text ) ? 'https://' . $text : $text;
			$out = ! str_starts_with( $url, home_url() );
			return self::breaks( $link( $url, (string) preg_replace( '~^https?://(www\.)?|/$~i', '', $text ), 'globe', $out ) );
		}
		// A number and its unit: "45 min", "120cm", "2,5 kg", "18 %", "21 °C", "100 m²". Not "2XL" nor "4K": a unit in capitals
		// needs a space. Not "1st" nor "20 Jan": an order or a date.
		if ( preg_match( '~^([-−+]?\d[\d.,\x27 ]*?)(\s?)(%|°[CF]?|\p{Ll}[\p{Ll}.]{0,5}[²³]?|(?<=\s)\p{L}[\p{L}.]{0,5}[²³]?)$~u', $text, $m ) && ! self::is_price( $text )
			&& ! preg_match( '~^(st|nd|rd|th|jan|feb|mar|apr|may|jun|jul|aug|sep|sept|oct|nov|dec|mon|tue|wed|thu|fri|sat|sun)\.?$~i', $m[3] ) ) {
			// Letters always one space from the number, that never breaks: "80cm" and "88 cm" look the same. % and ° as written.
			$gap = preg_match( '~^\p{L}~u', $m[3] ) ? '&nbsp;' : esc_html( $m[2] );
			return '<span class="tsl-tab__num">' . esc_html( $m[1] ) . '</span>' . $gap . '<span class="tsl-tab__unit">' . esc_html( $m[3] ) . '</span>';
		}
		return null;
	}

	/** An email or an address goes to a new line only after its @ or its "www.", never in the middle of a word. */
	private static function breaks( string $html ): string {
		$at = (int) strrpos( $html, '<span>' ); // the words shown, not the address
		return substr( $html, 0, $at ) . preg_replace( '~^(<span>[^<@]*@|<span>www\.)~i', '$1<wbr>', substr( $html, $at ) );
	}

	/**
	 * A telephone number: it begins with +, 0 or a bracket, has 7 to 15 digits (9 at least with a country code), and
	 * spaces, dashes or brackets between its groups; a number all in one piece only with + in front. Not a product code
	 * ("0012345678"), an ISBN ("0-306-40615-2"), a share ("+1 250 000"), hours ("09.00 - 18.00") nor a date.
	 */
	private static function is_phone( string $text ): bool {
		if ( ! preg_match( '~^(?:\+|0|\(\+?)[\d\s().\-]{6,22}$~', $text ) || preg_match( '~\d[.:]\d\d\s*[-–]|^\d{1,2}[.-]\d{1,2}[.-]\d{2,4}$~', $text ) ) {
			return false;
		}
		$digits = preg_match_all( '~\d~', $text );
		$world  = (bool) preg_match( '~^\(?\+~', $text );
		if ( $digits < ( $world ? 9 : 7 ) || $digits > 15 ) {
			return false;
		}
		$groups = preg_split( '~[\s.\-()]+~', trim( $text, '+( ' ), -1, PREG_SPLIT_NO_EMPTY );
		if ( 1 === count( $groups ) ) {
			return $world && $digits >= 10; // +442079460958
		}
		// Groups apart by spaces, dashes or brackets (dots alone are a number), and the last of two digits at least.
		return (bool) preg_match( '~[\s\-()]~', ltrim( $text, '(+' ) ) && strlen( (string) end( $groups ) ) >= 2;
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
				$hue = self::COLOURS[ $m[1] ] ?? array_values( self::COLOURS )[ crc32( mb_strtolower( (string) preg_replace( "~[\x01\x02]~", '', $words ) ) ) % 7 ];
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
		// Until none is left: a label may hold a link, kept before it.
		for ( $deep = 0; $deep < 4 && str_contains( $html, "\x01" ); $deep++ ) {
			$html = (string) preg_replace_callback( "~\x01(\d+)\x02~", static fn( array $m ): string => $kept[ (int) $m[1] ] ?? '', $html );
		}
		return $html;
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
		$text = self::ticks( $text );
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
	 * Whether a cell says when: a year (1998), a day (2027-03-01, 1/3/2027, 1 March, 14–16 March, 3 de mayo, Sat 14
	 * June), an hour (10:00, 10.30, 9 am, Sat 10:00) or a span of them (9.00 – 17.00, Mon – Fri). For Timeline, which
	 * puts it beside the line.
	 */
	public static function is_when( string $text ): bool {
		$text = trim( self::plain( $text ) );
		return '' !== $text && mb_strlen( $text ) <= 40 && 1 === preg_match( '~' . str_replace( '~', '\\~', self::when_pattern() ) . '~iu', $text );
	}

	/** The colour of a label, from its name. */
	public static function colour( string $name ): string {
		return self::COLOURS[ $name ] ?? '';
	}

	/** A price in two parts, the sum and what goes with it ("£9" + "a month"), for a layout that shows the sum large; '' when it is not one. */
	public static function price_parts( string $text ): string {
		$text = trim( $text );
		$sum  = '(?:\p{L}{0,2}\p{Sc}\s?\d[\d.,\x27]*(?:\s\d{3})*|\d[\d.,\x27]*(?:\s\d{3})*\s?\p{Sc})';
		if ( ! self::is_price( $text ) || ! preg_match( '~^(\p{L}{1,6}\.?\s)?(' . $sum . ')(\s?[/\p{L}(].*)?$~u', $text, $m ) ) {
			return '';
		}
		return ( '' !== $m[1] ? '<span class="tsl-tab__per">' . esc_html( trim( $m[1] ) ) . '</span> ' : '' )
			. '<span class="tsl-tab__sum">' . esc_html( $m[2] ) . '</span>'
			. ( '' !== trim( $m[3] ?? '' ) ? ' <span class="tsl-tab__per">' . esc_html( trim( $m[3] ) ) . '</span>' : '' );
	}

	/** A date in parts, for a layout that shows the day large ("6" + "March 2027"), a year or an hour whole; '' when it is not one. */
	public static function when_parts( string $text ): string {
		$text = trim( $text );
		if ( ! self::is_when( $text ) ) {
			return '';
		}
		if ( preg_match( '~^(?:\d{4}|\d{1,2}[:.h]\d{2})$~', $text ) ) {
			return '<span class="tsl-tab__day is-wide">' . esc_html( $text ) . '</span>';
		}
		if ( ! preg_match( '~^(\p{L}+\.?,?\s+)?(\d{1,2}(?:\s?[-–]\s?\d{1,2})?)(st|nd|rd|th|\.)?(,?\s+\d{4}|\s+\p{L}[\p{L}.\s]*(?:\d{4})?)?$~u', $text, $m ) || ( '' === $m[1] && '' === ( $m[4] ?? '' ) ) ) {
			return '';
		}
		$small = static fn( string $words ): string => '' !== trim( $words, ' ,' ) ? '<span class="tsl-tab__date">' . esc_html( trim( $words, ' ,' ) ) . '</span>' : '';
		return implode( ' ', array_filter( array( $small( $m[1] ), '<span class="tsl-tab__day' . ( mb_strlen( $m[2] ) > 2 ? ' is-wide' : '' ) . '">' . esc_html( $m[2] ) . '</span>', $small( $m[4] ?? '' ) ) ) );
	}

	/** The day a date with its year says, as 2027-03-06, the last one of a span; '' when it is not sure (6/3/2027 is two days). */
	public static function day( string $text ): string {
		global $wp_locale;
		$text = mb_strtolower( trim( self::plain( $text ) ) );
		if ( preg_match( '~^(\d{4})-(\d{1,2})-(\d{1,2})$~', $text, $m ) ) {
			[ $y, $n, $d ] = array( (int) $m[1], (int) $m[2], (int) $m[3] );
		} elseif ( preg_match( '~^(\d{1,2})\.(\d{1,2})\.(\d{4})$~', $text, $m ) ) {
			[ $y, $n, $d ] = array( (int) $m[3], (int) $m[2], (int) $m[1] );
		} elseif ( self::is_when( $text ) && preg_match( '~\b(\d{4})$~', $text, $m ) && preg_match_all( '~(?<!\d)\d{1,2}(?!\d)~', $text, $days ) ) {
			$y     = (int) $m[1];
			$d     = (int) end( $days[0] );
			$n     = 0;
			$names = array();
			foreach ( array( 'january', 'february', 'march', 'april', 'may', 'june', 'july', 'august', 'september', 'october', 'november', 'december' ) as $i => $month ) {
				$names[ $month ]                 = $i + 1;
				$names[ substr( $month, 0, 3 ) ] = $i + 1;
			}
			foreach ( (array) ( $wp_locale->month ?? array() ) as $i => $month ) {
				$names[ mb_strtolower( (string) $month ) ] = (int) $i;
				$short = $wp_locale->month_abbrev[ $month ] ?? '';
				$names[ rtrim( mb_strtolower( (string) $short ), '.' ) ] = (int) $i;
			}
			foreach ( preg_split( '~[^\p{L}]+~u', $text, -1, PREG_SPLIT_NO_EMPTY ) as $word ) {
				$n = $names[ $word ] ?? $n;
			}
		} else {
			return '';
		}
		return checkdate( $n, $d, $y ) ? sprintf( '%04d-%02d-%02d', $y, $n, $d ) : '';
	}

	/**
	 * The pattern of is_when(), in words that PHP and JavaScript read alike: the panel uses the same one, with the
	 * names of the months and days in the language of the site.
	 */
	public static function when_pattern(): string {
		static $made = null;
		if ( null !== $made ) {
			return $made;
		}
		global $wp_locale;
		// Whole names of months and days, or their short forms: "Mar" and "March" say when, "Mario" does not.
		$names = array( 'january', 'february', 'march', 'april', 'may', 'june', 'july', 'august', 'september', 'october', 'november', 'december', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday', 'jan', 'feb', 'mar', 'apr', 'jun', 'jul', 'aug', 'sep', 'sept', 'oct', 'nov', 'dec', 'mon', 'tue', 'tues', 'wed', 'thu', 'thur', 'thurs', 'fri', 'sat', 'sun' );
		if ( $wp_locale ) {
			foreach ( array( $wp_locale->month ?? array(), $wp_locale->month_abbrev ?? array(), $wp_locale->weekday ?? array(), $wp_locale->weekday_abbrev ?? array() ) as $list ) {
				foreach ( (array) $list as $name ) {
					$name = rtrim( mb_strtolower( trim( (string) $name ) ), '.' );
					if ( mb_strlen( $name ) > 1 ) {
						$names[] = $name;
					}
				}
			}
		}
		$names = array_values( array_unique( $names ) );
		usort( $names, static fn( string $a, string $b ): int => mb_strlen( $b ) <=> mb_strlen( $a ) ); // the longest first
		$name = '(?:' . implode( '|', array_map( static fn( string $w ): string => (string) preg_replace( '~[.*+?^${}()|[\]\\/]~', '\\\\$0', $w ), $names ) /* escaped alike in PHP and JS */ ) . ')\.?(?!\p{L})';
		$hour = '\d{1,2}(?:[:.h]\d{2})?\s?(?:am|pm)|\d{1,2}[:h]\d{2}|\d{1,2}h(?!\p{L})';
		// A day without its month name: 2027-03-01, 2027/03/01, 1/3/2027 (a whole year), 1.3.2027 or 14.3.
		$day  = '\d{4}[-/]\d{1,2}(?:[-/]\d{1,2})?|\d{1,2}/\d{1,2}/\d{2,4}|\d{1,2}\.\d{1,2}\.(?:\d{2,4})?';
		// A day with its month name: 1 March, 1st of March 2027, 14. März, 3 de mayo, March 2027, March 14th, 2027.
		$dated = '\d{1,2}(?:st|nd|rd|th|\.)?\s*(?:(?:of|de|di|du)\s+)?' . $name . '(?:\s*(?:de\s+)?\d{2,4})?|' . $name . '\s*\d{1,4}(?:st|nd|rd|th)?(?:,?\s*\d{4})?';
		$one   = '(?:(?:' . $name . ',?\s*)?(?:' . $day . '|' . $dated . '|' . $hour . ')|(?:18|19|20)\d{2}|' . $name . ')';
		$to    = '\s*(?:[-–—]|to|until|till|bis|à|a|al|au)\s*';
		// A span: two of them, or two numbers before one month (14–16 March), or before am/pm (9–5, 10–2 pm).
		$span  = '\d{1,2}' . $to . '\d{1,2}(?:st|nd|rd|th|\.)?\s*(?:(?:of|de|di)\s+)?' . $name . '(?:\s*\d{2,4})?';
		// Hours with dots are hours in a span (9.00 – 17.00) or with am/pm: a lone 10.30 could be a price.
		$dots  = '\d{1,2}\.\d{2}';
		// Two bare numbers say hours only with days before them (Mon–Fri 9–5) or am/pm after (10–2 pm): 2–4 alone is not.
		$days  = '(?:' . $name . '(?:' . $to . $name . ')?,?\s*)';
		$made  = '^(?:' . $days . '?' . $one . '(?:' . $to . $one . ')?|' . $span . '|' . $days . '?' . $dots . $to . $dots . '|' . $days . '\d{1,2}' . $to . '\d{1,2}(?:\s?(?:am|pm))?|\d{1,2}' . $to . '\d{1,2}\s?(?:am|pm))$';
		return $made;
	}

	/**
	 * What a cell says, for the menus that filter: one thing, or one for each line or label.
	 *
	 * @return string[]
	 */
	public static function values( string $text ): array {
		$text  = self::ticks( $text );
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
		$html = str_replace( array( "\x03", "\r\n", "\r" ), array( '', "\n", "\n" ), (string) preg_replace( '~<(script|style)\b.*?</\1>~is', '', $html ) );
		$attr = static fn( string $tag, string $name ): string => preg_match( '~(?<![\w-])' . $name . '\s*=\s*(["\'])(.*?)\1~is', $tag, $m ) ? trim( str_replace( array( '[', ']' ), '', $m[2] ) ) : '';
		// An address goes between brackets: its own are written another way.
		$safe = static fn( string $url ): string => str_replace( array( ' ', '(', ')' ), array( '%20', '%28', '%29' ), $url );
		$html = (string) preg_replace_callback( '~<img\b[^>]*>~i', static fn( array $m ): string => '' !== $attr( $m[0], 'src' ) ? '![' . $attr( $m[0], 'alt' ) . '](' . $safe( $attr( $m[0], 'src' ) ) . ')' : '', $html );
		$html = (string) preg_replace_callback(
			'~(<a\b[^>]*>)(.*?)</a>~is',
			static function ( array $m ) use ( $attr, $safe ): string {
				$url = $safe( $attr( $m[1], 'href' ) );
				if ( '' === $url || str_starts_with( $url, '#' ) ) {
					return $m[2];
				}
				// A picture that is a link: the picture, then the link in words; not when it only opens the picture itself.
				$pictures = preg_match_all( '~!\[([^\[\]]*)\]\([^)\s]+\)~', $m[2], $found ) ? $found[0] : array();
				$words    = trim( (string) preg_replace( '~\s+~', ' ', wp_strip_all_tags( str_replace( $pictures, ' ', $m[2] ) ) ) );
				$words    = trim( str_replace( array( '[', ']' ), array( '(', ')' ), $words ) );
				if ( ! $pictures ) {
					return '' === $words ? '' : '[' . $words . '](' . $url . ')';
				}
				if ( '' === $words && ! preg_match( '~\.(?:jpe?g|png|gif|webp|avif|svg)(?:\?.*)?$~i', $url ) ) {
					$words = '' !== trim( $found[1][0] ) ? trim( $found[1][0] ) : __( 'Open', 'taselo-tables' );
				}
				return implode( "\n", $pictures ) . ( '' !== $words ? "\n[" . $words . '](' . $url . ')' : '' );
			},
			$html
		);
		$html = (string) preg_replace( '~<br\s*/?>\n?~i', "\n", $html );
		// Bold and italic: the marks touch the words, with the spaces out of them, and each line has its own. Italic
		// inside a word has no mark here.
		$html = (string) preg_replace_callback(
			'~(\w?)<(strong|b|em|i)(?:\s[^>]*)?>(.*?)</\2>(?=(\w?))~isu',
			static function ( array $m ): string {
				$mark = in_array( strtolower( $m[2] ), array( 'strong', 'b' ), true ) ? '**' : '*';
				if ( '*' === $mark && ( ( '' !== $m[1] && preg_match( '~^\S~u', $m[3] ) ) || ( '' !== ( $m[4] ?? '' ) && preg_match( '~\S$~u', $m[3] ) ) ) ) {
					return $m[1] . $m[3];
				}
				return $m[1] . preg_replace_callback(
					'~^((?:\s|&nbsp;|<[^>]+>)*)(.*?)((?:\s|&nbsp;|<[^>]+>)*)$~mu',
					static fn( array $line ): string => '' === $line[2] ? $line[0] : $line[1] . $mark . $line[2] . $mark . $line[3],
					$m[3]
				);
			},
			$html
		) ?: $html;
		// What stands on a line of its own; a list of two or more keeps its points.
		$block = 'p|div|h[1-6]|ul|ol|dl|dt|dd|table|tr|blockquote|section|article|figure|pre|address';
		$html  = (string) preg_replace( '~<li\b[^>]*>\s*~i', preg_match_all( '~<li\b~i', $html ) > 1 ? "\x03- " : "\x03", $html );
		$html  = (string) preg_replace( '~</?(?:' . $block . '|/?li)\b[^>]*>~i', "\x03", $html );
		$html  = (string) preg_replace( '~\s*\x03[\s\x03]*~', "\n", wp_strip_all_tags( $html ) );
		return trim( html_entity_decode( $html, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
	}

	/**
	 * The number a cell says, and how it is written: "£1,250.50" is 1250.5 with "£" before it, two places, "." as the
	 * point and groups of thousands. Null for a cell with no number, or a time or a date.
	 *
	 * @return array{value: float, before: string, after: string, places: int, mark: string, groups: bool}|null
	 */
	public static function amount( string $cell ): ?array {
		global $wp_locale;
		$point = $wp_locale->number_format['decimal_point'] ?? '.';
		$cell  = self::plain( $cell );
		// A time or a date is not a number to add.
		if ( preg_match( '~\d\s*[:/]\s*\d|\d[.-]\d+[.-]\d~', $cell ) && ! preg_match( '~^\D*\d{1,3}([.,]\d{3})+(?!\d)~', $cell ) ) {
			return null;
		}
		if ( ! preg_match( "~^([^\d\p{L}]*?(?:\p{Lu}{1,3}\s?)?)([-−]?)([^\d\p{L}\s]?)(\d[\d.,'   ]*)(.*)$~u", $cell, $m ) ) {
			return null;
		}
		$n      = rtrim( $m[4], " .,'  " );
		$tail   = substr( $m[4], strlen( $n ) ) . $m[5];
		$n      = (string) preg_replace( "~['   ]~u", '', $n );
		$dot    = strrpos( $n, '.' );
		$comma  = strrpos( $n, ',' );
		$here   = '';
		$groups = false;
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
		$places = '' !== $here ? strlen( $n ) - strrpos( $n, $here ) - 1 : 0;
		$n      = str_replace( '' !== $here ? ( '.' === $here ? ',' : '.' ) : array( '.', ',' ), '', $n );
		return array(
			'value'  => ( '' !== $m[2] ? -1 : 1 ) * (float) str_replace( ',', '.', $n ),
			'before' => $m[1] . $m[3],
			'after'  => rtrim( $tail ),
			'places' => $places,
			'mark'   => '' !== $here ? $here : '',
			'groups' => $groups,
		);
	}

	/**
	 * A number written as the cells it comes from are: their sign before and their unit after when they all have the
	 * same, as many places as they have (or as the number needs, up to four), their point and their groups.
	 *
	 * @param float   $value The number.
	 * @param array[] $from  What Cells::amount() says of each cell it comes from.
	 */
	public static function write( float $value, array $from, int $places = -1 ): string {
		global $wp_locale;
		$mark   = $wp_locale->number_format['decimal_point'] ?? '.';
		$groups = abs( $value ) >= 10000;
		$most   = 0;
		foreach ( $from as $one ) {
			$mark    = '' !== $one['mark'] ? $one['mark'] : $mark;
			$groups  = $groups || $one['groups'];
			$most    = max( $most, $one['places'] );
		}
		$places = min( 4, $places >= 0 ? $places : $most );
		// A price with something else, £12.50 * 2 kg, is a price: the kilos are how many, not what comes out.
		$money  = array_filter( $from, static fn( array $one ): bool => 1 === preg_match( '~\p{Sc}|\b(?:EUR|USD|GBP|CHF|AUD|CAD|kr|zł|Kč|Ft|lei)\b~u', $one['before'] . ' ' . $one['after'] ) );
		$from   = $money ? $money : $from;
		$same   = static function ( string $key ) use ( $from ): string {
			$list = array_values( array_unique( array_filter( array_column( $from, $key ), static fn( string $x ): bool => '' !== $x ) ) );
			return 1 === count( $list ) ? $list[0] : '';
		};
		$number = number_format( abs( $value ), $places, $mark, $groups ? ( ',' === $mark ? '.' : ',' ) : '' );
		return ( round( $value, $places ) < 0 ? '−' : '' ) . $same( 'before' ) . $number . $same( 'after' );
	}

	/** The sum or the average of a column, written as its cells are: "£96", "45 min". Nothing if it has no numbers. */
	public static function total( array $cells, string $how ): string {
		$from = array_values( array_filter( array_map( static fn( $cell ): ?array => self::amount( (string) $cell ), $cells ) ) );
		if ( ! $from ) {
			return '';
		}
		$sum    = array_sum( array_column( $from, 'value' ) );
		$places = max( array_column( $from, 'places' ) );
		if ( 'average' === $how ) {
			$sum   /= count( $from );
			$places = floor( $sum ) === $sum ? $places : max( $places, 1 );
		}
		return self::write( $sum, $from, $places );
	}

	/** A cell as it is kept. */
	public static function clean( mixed $value ): string {
		$text = is_scalar( $value ) ? wp_check_invalid_utf8( (string) $value, true ) : '';
		$text = (string) preg_replace( '~[\x00-\x08\x0B\x0C\x0E-\x1F]~', '', str_replace( array( "\r\n", "\r" ), "\n", $text ) );
		return mb_substr( rtrim( $text, "\n" ), 0, 5000 );
	}
}
