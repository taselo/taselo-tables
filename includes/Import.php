<?php
/**
 * Tables that are already on this site become tables of ours: copies, the others are not touched.
 *
 * Where they come from is in includes/Import/. With the other plugin off, its shortcodes show our copies, so the
 * pages stay as they are.
 *
 * @package Taselo\Tables
 */

namespace Taselo\Tables;

defined( 'ABSPATH' ) || exit;

final class Import {

	private const MADE = 'taselo_tables_brought'; // where from => ( their id => ours )

	public function __construct( private Plugin $plugin ) {}

	/** @return array<string, Import\Source> */
	private static function sources(): array {
		return array(
			'tablepress'   => new Import\TablePress(),
			'ninja'        => new Import\Ninja(),
			'wpdatatables' => new Import\WpDataTables(),
			'pages'        => new Import\Pages(),
		);
	}

	public function register(): void {
		add_action(
			'init',
			function (): void {
				$made = (array) get_option( self::MADE, array() );
				if ( ! $made ) {
					return;
				}
				foreach ( self::sources() as $key => $source ) {
					foreach ( empty( $made[ $key ] ) ? array() : $source->shortcodes() as $tag ) {
						if ( ! shortcode_exists( $tag ) ) {
							add_shortcode( $tag, fn( $atts ) => $this->show( (string) $key, (array) $atts ) );
						}
					}
				}
			},
			99
		);
	}

	private function show( string $key, array $atts ): string {
		$made = (array) get_option( self::MADE, array() );
		$id   = (string) ( $made[ $key ][ (string) ( $atts['id'] ?? '' ) ] ?? '' );
		return '' !== $id && isset( $this->plugin->store()->collections()[ $id ] ) ? $this->plugin->view( array( 'collection' => $id ) ) : '';
	}

	/** @return array<int, array{key: string, label: string, tables: array<int, array<string, mixed>>}> Only where there are some. */
	public function tables(): array {
		$made = (array) get_option( self::MADE, array() );
		$ours = $this->plugin->store()->collections();
		$out  = array();
		foreach ( self::sources() as $key => $source ) {
			$list = array();
			foreach ( $source->tables() as $table ) {
				$list[] = $table + array( 'note' => '', 'done' => isset( $ours[ $made[ $key ][ $table['id'] ] ?? '' ] ) );
			}
			if ( $list ) {
				$out[] = array( 'key' => $key, 'label' => $source->label(), 'tables' => $list );
			}
		}
		return $out;
	}

	/**
	 * @param array<string, string[]> $wanted Where from => their ids.
	 * @return array{made: int, formulas: int}
	 */
	public function bring( array $wanted, string $folder = '' ): array {
		$made  = (array) get_option( self::MADE, array() );
		$count = 0;
		$sums  = 0;
		foreach ( array_intersect_key( self::sources(), $wanted ) as $key => $source ) {
			foreach ( $source->tables() as $table ) {
				if ( ! in_array( $table['id'], $wanted[ $key ], true ) || ! empty( $table['note'] ) ) {
					continue;
				}
				$data = $source->read( $table['id'] );
				$ours = $data && ! empty( $data['rows'] ) ? $this->plugin->store()->add( $table['name'], $data ) : '';
				if ( '' !== $ours ) {
					$this->plugin->store()->publish( $ours );
					$this->plugin->store()->put( $ours, $folder );
					$made[ $key ][ $table['id'] ] = $ours;
					++$count;
					foreach ( $data['rows'] as $row ) {
						$sums += count( array_filter( $row, static fn( $cell ): bool => Formulas::is( (string) $cell ) && ! Formulas::knows( (string) $cell ) ) ); // formulas kept; only those not read
					}
				}
			}
		}
		update_option( self::MADE, $made );
		return array( 'made' => $count, 'formulas' => $sums );
	}
}
