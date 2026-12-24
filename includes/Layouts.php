<?php
/**
 * The layouts: how a table is seen on a screen. Each has its folder, layouts/<key>/:
 *
 *   layout.php   its name and what it is for
 *   <key>.css    its rules, written on .tsl-here: the table on the screen where it is chosen
 *
 * A layout may have other rules on one screen: 'css' => array( 'phone' => file, '' => file for the others ).
 * A layout may say which one it becomes where it is wider than its place: 'narrow' => key. The page then puts
 * .is-narrow on the table (tsl-tables.js: reshape) and the rules of that layout are used.
 *
 * A layout may be a style of another one: 'of' => key, 'style' => its name there. It keeps its folder, its rules and
 * its key, which is what a table, a block or a shortcode names; the panel shows it under that layout, as a choice.
 *
 * A table has one layout for each screen, so the rules of each layout are made for the three screens here.
 *
 * @package Taselo\Tables
 */

namespace Taselo\Tables;

defined( 'ABSPATH' ) || exit;

final class Layouts {

	/** The screens, as the panel shows them: computer 1280 px, tablet 820 px, phone 390 px. Add-ons use them too. */
	public const SCREENS = array(
		'computer' => '(min-width:1025px)',
		'tablet'   => '(min-width:601px) and (max-width:1024px)',
		'phone'    => '(max-width:600px)',
	);

	/** @return array<string, array{label: string, text: string, css: string|array<string, string>, narrow?: string, of?: string, style?: string}> */
	public static function all(): array {
		static $all = null;
		if ( null === $all ) {
			$all = array();
			foreach ( array( 'table', 'scroll', 'flip', 'cards', 'list', 'timeline', 'fold', 'pricing' ) as $key ) {
				$all[ $key ] = (array) require __DIR__ . '/../layouts/' . $key . '/layout.php';
				$all[ $key ]['css'] ??= __DIR__ . '/../layouts/' . $key . '/' . $key . '.css';
			}
			/** An add-on brings its own. */
			$all = (array) apply_filters( 'taselo_tables_layouts', $all );
		}
		return $all;
	}

	/** The names, each style after the layout it is of. @return array<string, string> */
	public static function labels(): array {
		$out = array();
		foreach ( self::all() as $key => $layout ) {
			if ( ! isset( self::all()[ $layout['of'] ?? '' ] ) ) {
				$out[ $key ] = (string) $layout['label'];
				foreach ( self::all() as $style => $other ) {
					if ( ( $other['of'] ?? '' ) === $key ) {
						$out[ $style ] = (string) $other['label'];
					}
				}
			}
		}
		return $out;
	}

	/** The rules of every layout on every screen. */
	public static function css(): string {
		$out = '';
		foreach ( self::all() as $key => $layout ) {
			$files = (array) $layout['css'];
			$rules = array();
			foreach ( self::SCREENS as $screen => $query ) {
				$file = (string) ( $files[ $screen ] ?? $files[''] ?? $files[0] ?? '' );
				$css  = $rules[ $file ] ??= self::read( $file );
				$out .= '' !== $css ? '@media ' . $query . '{' . str_replace( '.tsl-here', '.tsl-tab[data-' . $screen . '="' . $key . '"]', $css ) . '}' : '';
			}
		}
		// Too wide for its place: the rules of the layout it becomes, after all the others.
		foreach ( self::all() as $key => $layout ) {
			$to = (string) ( $layout['narrow'] ?? '' );
			if ( '' === $to || $to === $key || ! isset( self::all()[ $to ] ) ) {
				continue;
			}
			$files = (array) self::all()[ $to ]['css'];
			foreach ( self::SCREENS as $screen => $query ) {
				$css  = self::read( (string) ( $files[ $screen ] ?? $files[''] ?? $files[0] ?? '' ) );
				$out .= '' !== $css ? '@media ' . $query . '{' . str_replace( '.tsl-here', '.tsl-tab[data-' . $screen . '="' . $key . '"].is-narrow', $css ) . '}' : '';
			}
		}
		return $out;
	}

	private static function read( string $file ): string {
		$css = is_readable( $file ) ? (string) file_get_contents( $file ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- a file of the plugin.
		$css = str_replace( '<', '', wp_strip_all_tags( $css ) ); // it goes in the page: a file an add-on gives, too
		return trim( (string) preg_replace( array( '~/\*.*?\*/~s', '~\s+~' ), array( '', ' ' ), $css ) );
	}
}
