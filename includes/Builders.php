<?php
/**
 * Taselo Tables in Divi and in Bricks: a module of Divi (Divi_Module) and an element of Bricks (Bricks_Element).
 * In both a table is chosen from a list; how it looks is decided in its panel. Nothing here runs unless that
 * builder is there.
 *
 * @package Taselo\Tables
 */

namespace Taselo\Tables;

defined( 'ABSPATH' ) || exit;

final class Builders {

	public static function register(): void {
		// Divi 4, and Divi 5, which shows the modules made for Divi 4.
		add_action( 'et_builder_ready', array( self::class, 'divi' ) );
		// Bricks: its elements are registered after it has started.
		add_action( 'init', array( self::class, 'bricks' ), 11 );
		// The page being built: any table can be dropped in it, so everything is ready.
		add_action( 'wp_enqueue_scripts', array( self::class, 'building' ), 20 );
	}

	public static function divi(): void {
		if ( class_exists( '\ET_Builder_Module' ) ) {
			new Divi_Module();
		}
	}

	public static function bricks(): void {
		if ( class_exists( '\Bricks\Elements' ) && class_exists( '\Bricks\Element' ) ) {
			\Bricks\Elements::register_element( __DIR__ . '/Bricks_Element.php', 'taselo-tables', '\Taselo\Tables\Bricks_Element' );
		}
	}

	/** Whether the page is open in the builder of Divi or of Bricks. */
	public static function is_building(): bool {
		return ( function_exists( 'et_core_is_fb_enabled' ) && et_core_is_fb_enabled() )
			|| ( function_exists( 'bricks_is_builder' ) && bricks_is_builder() )
			|| ( function_exists( 'bricks_is_builder_iframe' ) && bricks_is_builder_iframe() );
	}

	public static function building(): void {
		if ( self::is_building() ) {
			Plugin::instance()->view(); // loads the styles and scripts of the tables
		}
	}

	/** @return array<string, string> The tables to choose from. */
	public static function tables(): array {
		return Plugin::instance()->store()->collections();
	}

	/** The words that say where the tables are written. */
	public static function where(): string {
		return '<a href="' . esc_url( admin_url( 'admin.php?page=taselo-tables' ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'Write and change the tables in Taselo Tables', 'taselo-tables' ) . '</a>';
	}

	/** The table chosen; in the builder, a word when none is. */
	public static function html( array $settings ): string {
		$id = sanitize_key( (string) ( $settings['collection'] ?? '' ) );
		if ( '' === $id ) {
			return self::is_building() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ? '<p class="tsl-empty">' . esc_html__( 'Choose a table in the options.', 'taselo-tables' ) . '</p>' : '';
		}
		return Plugin::instance()->view( array( 'collection' => $id ) );
	}
}
