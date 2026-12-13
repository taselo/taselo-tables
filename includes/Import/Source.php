<?php
/**
 * Somewhere tables come from.
 *
 * @package Taselo\Tables
 */

namespace Taselo\Tables\Import;

defined( 'ABSPATH' ) || exit;

interface Source {

	public function label(): string;

	/** @return string[] The shortcodes our copies answer for, when nobody else does. */
	public function shortcodes(): array;

	/** @return array<int, array{id: string, name: string, note?: string}> With a note, one that cannot be copied: why. */
	public function tables(): array;

	/** @return array<string, mixed>|null A table, as data of ours. */
	public function read( string $id ): ?array;
}
