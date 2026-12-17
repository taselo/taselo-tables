<?php
/**
 * A table from a link, once: the address of a sheet of Google Sheets (as the browser shows it, shared with Anyone
 * with the link, or as File > Share > Publish to web gives it), a shared file on Dropbox, OneDrive or SharePoint,
 * or an .xlsx or .csv file on any site. The address is turned into the one of the file itself, the site fetches
 * it, and the panel reads it as a file that is opened (assets/js/tsl-editor.js). The table is a copy: it does not
 * follow the sheet afterwards.
 *
 * @package Taselo\Tables
 */

namespace Taselo\Tables;

defined( 'ABSPATH' ) || exit;

final class Link {

	/** The largest file read: 5 MB. */
	public const MOST = 5242880;

	/** The address of the file itself, from the address of its page. */
	public static function file( string $url ): string {
		$parts = wp_parse_url( $url );
		$host  = strtolower( (string) ( $parts['host'] ?? '' ) );
		$path  = (string) ( $parts['path'] ?? '' );
		if ( 'docs.google.com' === $host ) {
			// Published to the web: /spreadsheets/d/e/2PACX-…/pubhtml. As Excel: every sheet, merged cells too.
			if ( preg_match( '~^/spreadsheets/d/e/([\w-]+)~', $path, $m ) ) {
				return 'https://docs.google.com/spreadsheets/d/e/' . $m[1] . '/pub?output=xlsx';
			}
			// Shared: /spreadsheets/d/ID/edit…
			if ( preg_match( '~^/spreadsheets/d/([\w-]+)~', $path, $m ) ) {
				return 'https://docs.google.com/spreadsheets/d/' . $m[1] . '/export?format=xlsx';
			}
			return $url;
		}
		// A Dropbox link gives its page; with dl=1 it gives the file.
		if ( in_array( $host, array( 'www.dropbox.com', 'dropbox.com' ), true ) ) {
			return add_query_arg( 'dl', '1', remove_query_arg( 'raw', $url ) );
		}
		// OneDrive for work and SharePoint: download=1 gives the file.
		if ( str_ends_with( $host, '.sharepoint.com' ) ) {
			return add_query_arg( 'download', '1', $url );
		}
		// OneDrive at home: a shared link, through the address Microsoft gives for shared files.
		if ( in_array( $host, array( '1drv.ms', 'onedrive.live.com' ), true ) ) {
			return 'https://api.onedrive.com/v1.0/shares/u!' . rtrim( strtr( base64_encode( $url ), '+/', '-_' ), '=' ) . '/root/content'; // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- the form of a shared link this address asks for
		}
		return $url;
	}

	/**
	 * What came back, for the panel: the file (base64), its kind and a name for the table; or why it cannot be read.
	 *
	 * @param array|\WP_Error $got What wp_safe_remote_get() gave.
	 * @return array{error: string, kind?: string, name?: string, bytes?: string}
	 */
	public static function read( array|\WP_Error $got, string $url ): array {
		$open = __( 'The sheet is private: in Google Sheets, choose Share, then Anyone with the link.', 'taselo-tables' );
		if ( is_wp_error( $got ) ) {
			return array( 'error' => __( 'The address could not be reached. Check it, then try again.', 'taselo-tables' ) );
		}
		$code = (int) wp_remote_retrieve_response_code( $got );
		if ( in_array( $code, array( 401, 403, 404 ), true ) ) {
			return array( 'error' => str_contains( $url, 'docs.google.com' ) ? $open : __( 'The file is not open to everyone, or it is not there any more.', 'taselo-tables' ) );
		}
		if ( 200 !== $code ) {
			/* translators: %d: the answer of the other site, such as 500 */
			return array( 'error' => sprintf( __( 'The address answered %d. Try again later.', 'taselo-tables' ), $code ) );
		}
		$body = (string) wp_remote_retrieve_body( $got );
		if ( '' === trim( $body ) ) {
			return array( 'error' => __( 'The file is empty.', 'taselo-tables' ) );
		}
		if ( strlen( $body ) >= self::MOST ) {
			return array( 'error' => __( 'The file is too large: up to 5 MB.', 'taselo-tables' ) );
		}
		if ( str_starts_with( $body, "\xD0\xCF\x11\xE0" ) ) {
			return array( 'error' => __( 'This kind of file cannot be read. Save it as .xlsx or .csv, then open that.', 'taselo-tables' ) );
		}
		$xlsx = str_starts_with( $body, "PK\x03\x04" );
		if ( ! $xlsx && preg_match( '~^\s*<(!doctype|html|\?xml)~i', $body ) ) {
			return array( 'error' => str_contains( $url, 'docs.google.com' ) ? $open : __( 'The address gives a web page, not a file. Use the link to download the file.', 'taselo-tables' ) );
		}
		if ( ! $xlsx && ( str_contains( substr( $body, 0, 8000 ), "\0" ) ) ) {
			return array( 'error' => __( 'This kind of file cannot be read. Save it as .xlsx or .csv, then open that.', 'taselo-tables' ) );
		}
		return array(
			'error' => '',
			'kind'  => $xlsx ? 'xlsx' : 'csv',
			'name'  => self::name( (string) wp_remote_retrieve_header( $got, 'content-disposition' ), $url ),
			'bytes' => base64_encode( $body ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- a file sent to the panel inside JSON
		);
	}

	/** A name for the table: the file's own, or the last part of the address. */
	private static function name( string $said, string $url ): string {
		$name = '';
		if ( preg_match( "~filename\\*=UTF-8''([^;]+)~i", $said, $m ) ) {
			$name = rawurldecode( $m[1] );
		} elseif ( preg_match( '~filename="?([^";]+)~i', $said, $m ) ) {
			$name = $m[1];
		} elseif ( ! str_contains( $url, 'docs.google.com' ) ) {
			$name = rawurldecode( basename( (string) wp_parse_url( $url, PHP_URL_PATH ) ) );
		}
		$name = trim( sanitize_text_field( (string) preg_replace( '~\.(xlsx|xlsm|csv|tsv|txt)$~i', '', $name ) ) );
		return '' !== $name && strlen( $name ) <= 120 ? $name : __( 'Table from a link', 'taselo-tables' );
	}
}
