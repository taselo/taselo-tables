<?php
/**
 * Plugin Name:       Taselo Tables
 * Plugin URI:        https://taselo.com/docs/tables
 * Description:       Every table on every screen: write it like a spreadsheet, choose a layout that fits every screen, and see the real result before you publish.
 * Version:           1.3.3
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Author:            Taselo
 * Author URI:        https://taselo.com/
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       taselo-tables
 * Domain Path:       /languages
 *
 * @package Taselo\Tables
 * @copyright 2026 Taselo Ltd
 */

defined( 'ABSPATH' ) || exit;

const TASELO_TABLES_VERSION = '1.3.3';
const TASELO_TABLES_FILE    = __FILE__;
// What an add-on can rely on here (the hooks taselo_tables_layouts, taselo_tables_hub and taselo_tables_panel_data): it grows when they change.
const TASELO_TABLES_ADDONS  = 1;

spl_autoload_register(
	static function ( string $class ): void {
		$map = array(
			'Taselo\\Tables\\Framework\\' => __DIR__ . '/framework/',
			'Taselo\\Tables\\'            => __DIR__ . '/includes/',
		);
		foreach ( $map as $prefix => $dir ) {
			if ( str_starts_with( $class, $prefix ) ) {
				$file = $dir . str_replace( '\\', '/', substr( $class, strlen( $prefix ) ) ) . '.php';
				if ( is_readable( $file ) ) {
					require $file;
				}
				return;
			}
		}
	}
);

add_action( 'plugins_loaded', static fn() => \Taselo\Tables\Plugin::instance()->boot() );
