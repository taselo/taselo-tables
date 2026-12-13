<?php
/**
 * The Table blocks of WordPress, in the pages and posts of this site.
 *
 * @package Taselo\Tables
 */

namespace Taselo\Tables\Import;

use Taselo\Tables\Cells;

defined( 'ABSPATH' ) || exit;

final class Pages implements Source {

	public function label(): string {
		return __( 'Your pages', 'taselo-tables' );
	}

	public function shortcodes(): array {
		return array();
	}

	/** @return string[] The HTML of each table of a page. */
	private static function blocks( array $blocks ): array {
		$out = array();
		foreach ( $blocks as $block ) {
			if ( 'core/table' === $block['blockName'] && str_contains( (string) $block['innerHTML'], '<td' ) ) {
				$out[] = (string) $block['innerHTML'];
			}
			$out = array_merge( $out, self::blocks( (array) $block['innerBlocks'] ) );
		}
		return $out;
	}

	public function tables(): array {
		global $wpdb;
		if ( ! class_exists( '\DOMDocument' ) ) {
			return array();
		}
		$out = array();
		$ids = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- one question, when the panel opens.
			$wpdb->prepare(
				"SELECT ID FROM {$wpdb->posts} WHERE post_type NOT IN ( 'revision', 'nav_menu_item', 'customize_changeset' ) AND post_status IN ( 'publish', 'draft', 'future', 'private', 'pending' ) AND ( post_content LIKE %s OR post_content LIKE %s ) ORDER BY post_title ASC LIMIT 200",
				'%' . $wpdb->esc_like( '<!-- wp:table ' ) . '%',
				'%' . $wpdb->esc_like( '<!-- wp:table -->' ) . '%'
			)
		);
		foreach ( array_map( 'absint', $ids ) as $id ) {
			$post = current_user_can( 'edit_post', $id ) ? get_post( $id ) : null;
			$list = $post ? self::blocks( parse_blocks( $post->post_content ) ) : array();
			$name = $post && '' !== $post->post_title ? $post->post_title : __( '(no title)', 'taselo-tables' );
			foreach ( $list as $n => $html ) {
				$out[] = array(
					'id'   => $id . ':' . $n,
					/* translators: 1: the title of a page, 2: which of its tables. */
					'name' => count( $list ) > 1 ? sprintf( __( '%1$s, table %2$d', 'taselo-tables' ), $name, $n + 1 ) : $name,
				);
			}
		}
		return $out;
	}

	public function read( string $id ): ?array {
		[ $number, $n ] = array_map( 'absint', explode( ':', $id . ':0' ) );
		$post = current_user_can( 'edit_post', $number ) ? get_post( $number ) : null;
		$html = $post ? self::blocks( parse_blocks( $post->post_content ) )[ $n ] ?? '' : '';
		return '' !== $html ? self::table( $html ) : null;
	}

	/** A table in HTML. */
	private static function table( string $html ): ?array {
		$doc  = new \DOMDocument();
		$was  = libxml_use_internal_errors( true );
		$doc->loadHTML( '<?xml encoding="utf-8"?><body>' . $html . '</body>', LIBXML_NONET );
		libxml_clear_errors();
		libxml_use_internal_errors( $was );
		$table = $doc->getElementsByTagName( 'table' )->item( 0 );
		if ( ! $table ) {
			return null;
		}
		$inside = static function ( \DOMNode $node ) use ( $doc ): string {
			$out = '';
			foreach ( $node->childNodes as $child ) {
				$out .= $doc->saveHTML( $child );
			}
			return $out;
		};
		$rows  = array();
		$spans = array();
		$paint = array();
		$taken = array();
		$r     = 0;
		foreach ( $table->getElementsByTagName( 'tr' ) as $tr ) {
			$c = 0;
			foreach ( $tr->childNodes as $cell ) {
				if ( ! $cell instanceof \DOMElement || ! in_array( $cell->tagName, array( 'td', 'th' ), true ) ) {
					continue;
				}
				while ( isset( $taken[ $r ][ $c ] ) ) {
					$rows[ $r ][ $c++ ] = '';
				}
				$w = max( 1, min( 100, (int) $cell->getAttribute( 'colspan' ) ) );
				$h = max( 1, min( 500, (int) $cell->getAttribute( 'rowspan' ) ) );
				for ( $y = $r; $y < $r + $h; $y++ ) {
					for ( $x = $c; $x < $c + $w; $x++ ) {
						$taken[ $y ][ $x ] = true;
					}
				}
				if ( $w * $h > 1 ) {
					$spans[] = array( $r, $c, $h, $w );
				}
				if ( preg_match( '~has-text-align-(center|right)~', $cell->getAttribute( 'class' ), $m ) ) {
					$paint[] = array( $r, $c, array( 'align' => 'center' === $m[1] ? 'center' : 'end' ) );
				}
				$rows[ $r ][ $c ] = Cells::from_html( $inside( $cell ) );
				for ( $x = 1; $x < $w; $x++ ) {
					$rows[ $r ][ $c + $x ] = '';
				}
				$c += $w;
			}
			$rows[ $r ] ??= array( '' );
			++$r;
		}
		$says = $doc->getElementsByTagName( 'figcaption' )->item( 0 );
		return array(
			'rows'     => $rows,
			'spans'    => $spans,
			'paint'    => $paint,
			'headings' => $table->getElementsByTagName( 'thead' )->length > 0,
			'foot'     => $table->getElementsByTagName( 'tfoot' )->length > 0,
			'rowhead'  => false,
			'stripes'  => str_contains( $html, 'is-style-stripes' ),
			'caption'  => $says ? Cells::plain( Cells::from_html( $inside( $says ) ) ) : '',
		);
	}
}
