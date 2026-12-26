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
	 * Whether the first column names its rows: words in every row, each its own. The other plugins do not say it; here
	 * it is the heading of each row (the title of a card).
	 */
	private static function names( array $data ): bool {
		$rows = array_slice( $data['rows'], ( $data['headings'] ?? true ) ? 1 : 0 );
		$rows = ! empty( $data['foot'] ) && count( $rows ) > 1 ? array_slice( $rows, 0, -1 ) : $rows;
		if ( count( $rows ) < 2 || count( $rows[0] ) < 2 || ! empty( $data['cols'][0]['hide'] ) ) {
			return false;
		}
		$said = array();
		foreach ( $rows as $row ) {
			$cell = (string) ( $row[0] ?? '' );
			$word = trim( Cells::plain( $cell ) );
			if ( mb_strlen( $word ) > 60 || ! preg_match( '~\p{L}{2}~u', $word ) || Formulas::is( $cell ) || Cells::is_picture( $cell ) || Cells::is_price( $cell ) || Cells::is_when( $cell ) ) {
				return false;
			}
			$said[ mb_strtolower( $word ) ] = true;
		}
		return count( $said ) === count( $rows );
	}

	/**
	 * @param array<string, string[]> $wanted Where from => their ids.
	 * @return array{made: int, formulas: int, failed: int}
	 */
	public function bring( array $wanted, string $folder = '' ): array {
		$made  = (array) get_option( self::MADE, array() );
		$count = 0;
		$sums  = 0;
		$lost  = 0;
		foreach ( array_intersect_key( self::sources(), $wanted ) as $key => $source ) {
			foreach ( $source->tables() as $table ) {
				if ( ! in_array( $table['id'], $wanted[ $key ], true ) || ! empty( $table['note'] ) ) {
					continue;
				}
				$data = $source->read( $table['id'] );
				if ( ! $data || empty( $data['rows'] ) ) {
					++$lost;
					continue;
				}
				$data['rowhead'] = ! empty( $data['rowhead'] ) || self::names( $data );
				$ours            = $this->plugin->store()->add( $table['name'], $data );
				if ( '' !== $ours && ! $this->plugin->store()->publish( $ours ) ) {
					$this->plugin->store()->bury( $ours );
					$ours = '';
				}
				$lost += '' === $ours ? 1 : 0;
				if ( '' !== $ours ) {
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
		return array( 'made' => $count, 'formulas' => $sums, 'failed' => $lost );
	}
}
