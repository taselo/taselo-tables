<?php
/**
 * Allergens: a column whose cells name them, "gluten, milk" or their numbers on European menus, "1, 7". Each shows
 * as an icon with its name for screen readers, and a key under the table names those the table has. Its menu to
 * filter by takes rows away instead: Without gluten.
 *
 * The fourteen of the European rules (Regulation 1169/2011, Annex II), in their order. Names are read in English,
 * Italian, Spanish, French and German, and words not known stay as they are written.
 *
 * @package Taselo\Tables
 */

namespace Taselo\Tables;

defined( 'ABSPATH' ) || exit;

final class Allergens {

	/** Key => icon, drawn on a grid of 24 with lines, as the icons of the cells. */
	private const ICONS = array(
		'gluten'      => 'M12 21V8M12 8c-2-1-3-3-3-5 2 0 3 2 3 5zM12 8c2-1 3-3 3-5-2 0-3 2-3 5zM12 13c-2-1-3.5-3-3.5-5 2 .5 3.5 2.5 3.5 5zM12 13c2-1 3.5-3 3.5-5-2 .5-3.5 2.5-3.5 5zM12 18c-2-1-3.5-3-3.5-5 2 .5 3.5 2.5 3.5 5zM12 18c2-1 3.5-3 3.5-5-2 .5-3.5 2.5-3.5 5z',
		'crustaceans' => 'M7 13.5a5 3.5 0 1 0 10 0a5 3.5 0 1 0-10 0zM8 11.5L5.5 8.5M16 11.5l2.5-3M5.5 8.5a2.2 2.2 0 1 1 1.6-3.7M18.5 8.5a2.2 2.2 0 1 0-1.6-3.7M7.5 15.5L4.5 17M16.5 15.5l3 1.5M9 16.8L7 19.5M15 16.8l2 2.7M10.5 11h.01M13.5 11h.01',
		'eggs'        => 'M12 3c-3.5 0-6 5.5-6 10a6 6 0 0 0 12 0c0-4.5-2.5-10-6-10z',
		'fish'        => 'M6 12c2.5-3.5 5.5-5 8.5-5s5 2.5 6.5 5c-1.5 2.5-3.5 5-6.5 5S8.5 15.5 6 12zM6 12L2 8v8zM16.5 10.5h.01',
		'peanuts'     => 'M12 3a4.5 4.5 0 0 0-4.5 4.5c0 2 1.5 2.5 1.5 4.5S7.5 14 7.5 16.5a4.5 4.5 0 0 0 9 0c0-2.5-1.5-2.5-1.5-4.5s1.5-2.5 1.5-4.5A4.5 4.5 0 0 0 12 3z',
		'soy'         => 'M5 19C4 12 9 5 19 5c1 7-4 14-14 14zM7.7 15a1.3 1.3 0 1 0 2.6 0a1.3 1.3 0 1 0-2.6 0zM10.7 12a1.3 1.3 0 1 0 2.6 0a1.3 1.3 0 1 0-2.6 0zM13.7 9a1.3 1.3 0 1 0 2.6 0a1.3 1.3 0 1 0-2.6 0z',
		'milk'        => 'M9 3h6M10 3v3L7 10v10h10V10l-3-4V3M7 13h10',
		'nuts'        => 'M5 11h14a7 7 0 0 1-14 0zM4 11a8 4.5 0 0 1 16 0zM12 6.5V3',
		'celery'      => 'M8.5 21c0-4 .5-8 2-11M12 21V10M15.5 21c0-4-.5-8-2-11M10.5 10C7.5 9 6.5 6 7.5 4c2 .3 3 2.5 3 6zM12 10c-1.2-3-.3-6 1.8-7.2 1 2.2.2 5-1.8 7.2zM13.5 10c2-2.2 5-2.4 6.3-1.2-1 2-4 2.6-6.3 1.2z',
		'mustard'     => 'M11 2h2v3h-2zM9.5 5h5l1.5 3H8zM8 8h8v13H8zM8 13h8',
		'sesame'      => 'M8 4c1.5 1 1.5 4 0 5-1.5-1-1.5-4 0-5zM16 4c1.5 1 1.5 4 0 5-1.5-1-1.5-4 0-5zM12 10c1.5 1 1.5 4 0 5-1.5-1-1.5-4 0-5zM6.5 15c1.2 1 1.2 3.5 0 4.5-1.2-1-1.2-3.5 0-4.5zM17.5 15c1.2 1 1.2 3.5 0 4.5-1.2-1-1.2-3.5 0-4.5z',
		'sulphites'   => 'M7 3h10l-1 6a4 4 0 0 1-8 0zM12 13v7M8 21h8M7.5 6.5h9',
		'lupin'       => 'M12 22v-6M9 16a3 2.2 0 0 1 6 0zM9.6 13a2.4 1.9 0 0 1 4.8 0zM10.2 10a1.8 1.6 0 0 1 3.6 0zM10.8 7.2a1.2 1.3 0 0 1 2.4 0zM12 4.6V3',
		'molluscs'    => 'M12 20L3.5 9.5a9 6.5 0 0 1 17 0zM12 20V6M12 20L8 7M12 20l4-13M9 21h6',
	);

	/** The words each is known by (plain: lower case, no accents), after its number on European menus. */
	private const WORDS = array(
		'gluten'      => array( 'gluten', 'glutine', 'wheat', 'cereals', 'cereali', 'grano', 'frumento', 'trigo', 'cereales', 'ble', 'cereales contenant du gluten', 'weizen', 'glutenhaltiges getreide' ),
		'crustaceans' => array( 'crustaceans', 'crustacean', 'shrimp', 'prawns', 'crostacei', 'crostaceo', 'crustaceos', 'crustaces', 'krebstiere' ),
		'eggs'        => array( 'eggs', 'egg', 'uova', 'uovo', 'huevos', 'huevo', 'oeufs', 'oeuf', 'eier', 'ei' ),
		'fish'        => array( 'fish', 'pesce', 'pescado', 'poisson', 'fisch' ),
		'peanuts'     => array( 'peanuts', 'peanut', 'arachidi', 'arachide', 'cacahuetes', 'cacahuete', 'cacahuates', 'arachides', 'erdnusse', 'erdnuss' ),
		'soy'         => array( 'soy', 'soya', 'soybeans', 'soia', 'soja' ),
		'milk'        => array( 'milk', 'dairy', 'lactose', 'latte', 'lattosio', 'latticini', 'leche', 'lacteos', 'lactosa', 'lait', 'milch', 'laktose' ),
		'nuts'        => array( 'nuts', 'nut', 'tree nuts', 'frutta a guscio', 'noci', 'frutos de cascara', 'frutos secos', 'fruits a coque', 'noix', 'schalenfruchte', 'nusse', 'almonds', 'mandorle', 'almendras', 'amandes', 'mandeln', 'hazelnuts', 'nocciole', 'avellanas', 'noisettes', 'haselnusse', 'walnuts', 'cashews', 'anacardi', 'pistachios', 'pistacchi', 'pecans' ),
		'celery'      => array( 'celery', 'sedano', 'apio', 'celeri', 'sellerie' ),
		'mustard'     => array( 'mustard', 'senape', 'mostaza', 'moutarde', 'senf' ),
		'sesame'      => array( 'sesame', 'sesame seeds', 'sesamo', 'semi di sesamo', 'sesam' ),
		'sulphites'   => array( 'sulphites', 'sulfites', 'sulphite', 'sulfite', 'sulphur dioxide', 'solfiti', 'anidride solforosa', 'sulfitos', 'sulfit', 'sulfite', 'schwefeldioxid' ),
		'lupin'       => array( 'lupin', 'lupine', 'lupins', 'lupini', 'altramuces', 'altramuz', 'lupinen' ),
		'molluscs'    => array( 'molluscs', 'mollusks', 'mollusc', 'mollusk', 'molluschi', 'moluscos', 'mollusques', 'weichtiere' ),
	);

	/** @return array<string, string> Key => its name, in the order of the European rules. */
	public static function names(): array {
		return array(
			'gluten'      => __( 'Gluten', 'taselo-tables' ),
			'crustaceans' => __( 'Crustaceans', 'taselo-tables' ),
			'eggs'        => __( 'Eggs', 'taselo-tables' ),
			'fish'        => __( 'Fish', 'taselo-tables' ),
			'peanuts'     => __( 'Peanuts', 'taselo-tables' ),
			'soy'         => __( 'Soy', 'taselo-tables' ),
			'milk'        => __( 'Milk', 'taselo-tables' ),
			'nuts'        => __( 'Nuts', 'taselo-tables' ),
			'celery'      => __( 'Celery', 'taselo-tables' ),
			'mustard'     => __( 'Mustard', 'taselo-tables' ),
			'sesame'      => __( 'Sesame', 'taselo-tables' ),
			'sulphites'   => __( 'Sulphites', 'taselo-tables' ),
			'lupin'       => __( 'Lupin', 'taselo-tables' ),
			'molluscs'    => __( 'Molluscs', 'taselo-tables' ),
		);
	}

	/**
	 * What a cell says, in its order: the key of each allergen it names, or the words not known as they are.
	 *
	 * @return array<int, array{0:string,1:bool}> Each: a key and true, or words and false.
	 */
	public static function read( string $text ): array {
		static $known = null;
		if ( null === $known ) {
			$known = array();
			$n     = 0;
			foreach ( self::WORDS as $key => $words ) {
				$known[ (string) ++$n ] = $key;
				foreach ( $words as $w ) {
					$known[ $w ] = $key;
				}
			}
		}
		$out  = array();
		$seen = array();
		foreach ( preg_split( '~\s*(?:[,;/·•|+\n]|\s-\s|\band\b|\be\b|\by\b|\bet\b|\bund\b)\s*~u', Cells::plain( $text ) ) ?: array() as $part ) {
			$part = trim( $part, " \t.()" );
			if ( '' === $part ) {
				continue;
			}
			$plain = mb_strtolower( remove_accents( $part ) );
			$key   = $known[ $plain ] ?? $known[ (string) preg_replace( '~s$~', '', $plain ) ] ?? null;
			if ( null !== $key ) {
				if ( ! isset( $seen[ $key ] ) ) {
					$out[]        = array( $key, true );
					$seen[ $key ] = true;
				}
			} else {
				$out[] = array( $part, false );
			}
		}
		return $out;
	}

	/** @return string[] The keys of the allergens a cell names. */
	public static function keys( string $text ): array {
		return array_values( array_map( static fn( array $x ): string => $x[0], array_filter( self::read( $text ), static fn( array $x ): bool => $x[1] ) ) );
	}

	public static function icon( string $key ): string {
		return '<svg class="tsl-tab__icon tsl-alg__icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="' . self::ICONS[ $key ] . '"/></svg>';
	}

	/** A cell: an icon for each, with its name for screen readers and on pointing; other words as they are. */
	public static function cell( string $text ): string {
		$names = self::names();
		$out   = '';
		foreach ( self::read( $text ) as [ $what, $is ] ) {
			$out .= $is
				? '<span class="tsl-alg" title="' . esc_attr( $names[ $what ] ) . '">' . self::icon( $what ) . '<span class="tsl-tab__hidden">' . esc_html( $names[ $what ] ) . '</span></span>'
				: '<span class="tsl-alg tsl-alg--words">' . str_replace( array( '[', ']' ), array( '&#91;', '&#93;' ), esc_html( $what ) ) . '</span>';
		}
		return '' !== $out ? '<span class="tsl-algs">' . $out . '</span>' : '';
	}

	/**
	 * The key under the table: the allergens it has, in the order of the European rules.
	 *
	 * @param string[] $keys The keys found in the table.
	 */
	public static function legend( array $keys ): string {
		$keys = array_intersect( array_keys( self::names() ), $keys );
		if ( ! $keys ) {
			return '';
		}
		$names = self::names();
		$out   = '<p class="tsl-tab__legend"><span class="tsl-tab__legend-title">' . esc_html__( 'Allergens:', 'taselo-tables' ) . '</span> ';
		foreach ( $keys as $key ) {
			$out .= '<span class="tsl-alg">' . self::icon( $key ) . esc_html( $names[ $key ] ) . '</span> ';
		}
		return rtrim( $out ) . '</p>';
	}
}
