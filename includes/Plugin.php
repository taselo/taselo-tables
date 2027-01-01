<?php
/**
 * taselo.tables: every table on every screen.
 *
 * A table is rows of cells (plain text with a few marks, see Cells), what its columns are like, and its
 * options. It has one layout for every screen, or one for each (see Layouts); the page has a real <table>, whatever the layout.
 *
 * @package Taselo\Tables
 */

namespace Taselo\Tables;

defined( 'ABSPATH' ) || exit;

final class Plugin extends Framework\Plugin {

	private const SCREENS = array( 'computer', 'tablet', 'phone' );

	private ?Table_Store $tables = null;

	/** Who makes the tables: chosen in the Settings of the panel. Administrators always can. */
	public function capability(): string {
		return Settings::who();
	}

	public function store(): Table_Store {
		return $this->tables ??= new Table_Store( $this );
	}

	public function config(): array {
		return array(
			'slug'           => 'taselo-tables',
			'name'           => 'Taselo Tables',
			'short'          => 'tables',
			'short_name'     => 'Tables',
			'description'    => fn() => __( 'Every table on every screen: write it like a spreadsheet and choose a layout that fits every screen.', 'taselo-tables' ),
			'version'        => TASELO_TABLES_VERSION,
			'file'           => TASELO_TABLES_FILE,
			'color'          => '#10B981',
			'color_text'     => '#047857',
			'schema'         => 'taselo/tables@1',
			'collections'    => fn() => array(
				'singular' => __( 'table', 'taselo-tables' ),
				'plural'   => __( 'Tables', 'taselo-tables' ),
				'new'      => __( 'New table', 'taselo-tables' ),
				'name'     => __( 'Name of this table', 'taselo-tables' ),
			),
			'hub'            => fn() => ( new Editor( $this ) )->summary(),
			'review'         => 'https://wordpress.org/support/plugin/taselo-tables/reviews/#new-post', // On WordPress.org since 17 Dec 2026: asked in the Hub and in the panel (Asks).
			'editor'         => true,
			'strict'         => true,
			'rest'           => false, // Its own routes: see Editor.
			'inline_options' => false,
			'capability'     => 'edit_pages',
			'defaults'       => array(
				'rows'  => array(),
				'cols'  => array(),
				'spans' => array(), // cells joined: [ row, column, how many rows, how many columns ]
				'paint' => array(), // colours: [ row, column, { bg, ink, align } ]; -1 is the whole column, or the whole row
			),
			'options'        => fn() => self::all_options(),
			'block_texts'    => fn() => array(
				'Edit the gallery'             => __( 'Edit the table', 'taselo-tables' ),
				'Back to the gallery settings' => __( 'Back to the table settings', 'taselo-tables' ),
				/* translators: %s: the value the table has, used when this setting is not changed here. */
				'As in the gallery: %s'        => __( 'As in the table: %s', 'taselo-tables' ),
			),
		);
	}

	private static function all_options(): array {
		$layouts = Layouts::labels();
		$layout  = __( 'Layout', 'taselo-tables' );
		$look    = __( 'Lines and colours', 'taselo-tables' );
		$words   = __( 'Headings and caption', 'taselo-tables' );
		$use     = __( 'What visitors can do', 'taselo-tables' );
		$with    = static fn( string $key ): array => array( 'any', array_map( static fn( string $screen ): array => array( $screen, array( $key ) ), array( 'layout', 'layout_tablet', 'layout_phone' ) ) );
		$heads   = array( 'headings', array( '1', 'true' ) );
		/** An add-on adds options to the groups of always: it gets their names, to put its own in one of them. */
		return (array) apply_filters(
			'taselo_tables_options',
			array(
			array( 'key' => 'layout', 'type' => 'select', 'label' => __( 'Layout', 'taselo-tables' ), 'panel' => $layout, 'choices' => $layouts, 'default' => 'table' ),
			array( 'key' => 'per_screen', 'type' => 'toggle', 'label' => __( 'A different layout on each screen', 'taselo-tables' ), 'panel' => $layout, 'default' => false ), // a new table: one layout everywhere; Table turns into cards by itself where it does not fit (Layouts: 'narrow'); on, each screen shows exactly its own
			array( 'key' => 'layout_tablet', 'type' => 'select', 'label' => __( 'On a tablet', 'taselo-tables' ), 'panel' => $layout, 'choices' => $layouts, 'default' => 'table' ),
			array( 'key' => 'layout_phone', 'type' => 'select', 'label' => __( 'On a phone', 'taselo-tables' ), 'panel' => $layout, 'choices' => $layouts, 'default' => 'table' ),
			array( 'key' => 'card_photo', 'type' => 'segmented', 'label' => __( 'Pictures', 'taselo-tables' ), 'panel' => $layout, 'choices' => array( 'beside' => __( 'Beside the name', 'taselo-tables' ), 'above' => __( 'Above', 'taselo-tables' ) ), 'default' => 'above', 'show_if' => array( 'all', array( $with( 'cards' ), array( '_pictures', array( '!0' ) ) ) ), 'help' => __( 'For a column of pictures.', 'taselo-tables' ) ),
			array( 'key' => 'keep', 'type' => 'range', 'label' => __( 'Columns that stay', 'taselo-tables' ), 'panel' => $layout, 'min' => 1, 'max' => 4, 'default' => 2, 'show_if' => $with( 'fold' ), 'help' => __( 'The others open. In Data you can choose for each column.', 'taselo-tables' ) ),
			array( 'key' => 'time_next', 'type' => 'toggle', 'label' => __( 'The next date stands out', 'taselo-tables' ), 'panel' => $layout, 'default' => true, 'show_if' => $with( 'timeline' ), 'help' => __( 'The first date still to come is in colour, and moves on by itself. Dates need their year.', 'taselo-tables' ) ),
			array( 'key' => 'star_first', 'type' => 'toggle', 'label' => __( 'On a phone, the plan that stands out first', 'taselo-tables' ), 'panel' => $layout, 'default' => true, 'show_if' => $with( 'pricing' ) ),

			array( 'key' => 'lines', 'type' => 'segmented', 'label' => __( 'Lines', 'taselo-tables' ), 'panel' => $look, 'choices' => array( 'rows' => __( 'Between rows', 'taselo-tables' ), 'grid' => __( 'Every cell', 'taselo-tables' ), 'apart' => __( 'Rows apart', 'taselo-tables' ), 'none' => __( 'None', 'taselo-tables' ) ), 'default' => 'rows', 'help' => __( 'Rows apart: each row is a strip of its own, with room between them.', 'taselo-tables' ) ),
			array( 'key' => 'head', 'type' => 'segmented', 'label' => __( 'Headings', 'taselo-tables' ), 'panel' => $look, 'choices' => array( 'line' => __( 'Line', 'taselo-tables' ), 'filled' => __( 'Filled', 'taselo-tables' ), 'plain' => __( 'Plain', 'taselo-tables' ) ), 'default' => 'line', 'show_if' => $heads ),
			array( 'key' => 'density', 'type' => 'segmented', 'label' => __( 'Room in the cells', 'taselo-tables' ), 'panel' => $look, 'choices' => array( 'compact' => __( 'Compact', 'taselo-tables' ), 'normal' => __( 'Normal', 'taselo-tables' ), 'roomy' => __( 'Roomy', 'taselo-tables' ) ), 'default' => 'normal' ),
			array( 'key' => 'stripes', 'type' => 'toggle', 'label' => __( 'One row light, one shaded', 'taselo-tables' ), 'panel' => $look, 'default' => false ),
			array( 'key' => 'accent', 'type' => 'color', 'label' => __( 'Main colour', 'taselo-tables' ), 'panel' => $look, 'default' => '#0d5a44', 'help' => __( 'The line or the background of the headings, and the buttons.', 'taselo-tables' ) ),
			array( 'key' => 'scheme', 'type' => 'segmented', 'label' => __( 'Light or dark', 'taselo-tables' ), 'panel' => $look, 'choices' => array( 'site' => __( 'Theme', 'taselo-tables' ), 'device' => __( 'Device', 'taselo-tables' ), 'light' => __( 'Light', 'taselo-tables' ), 'dark' => __( 'Dark', 'taselo-tables' ) ), 'default' => 'site', 'help' => __( 'Theme: your theme\'s colours. Device: dark when the visitor\'s phone or computer is set to dark.', 'taselo-tables' ) ),
			array( 'key' => 'bg', 'type' => 'color', 'label' => __( 'Background', 'taselo-tables' ), 'panel' => $look, 'default' => '', 'show_if' => array( 'scheme', array( 'site' ) ) ),
			array( 'key' => 'ink', 'type' => 'color', 'label' => __( 'Text', 'taselo-tables' ), 'panel' => $look, 'default' => '', 'show_if' => array( 'scheme', array( 'site' ) ) ),
			array( 'key' => 'radius', 'type' => 'range', 'label' => __( 'Round corners', 'taselo-tables' ), 'panel' => $look, 'min' => 0, 'max' => 32, 'unit' => 'px', 'default' => null, 'nullable' => true, 'help' => __( 'Automatic: the corners each layout is drawn with.', 'taselo-tables' ) ),
			array( 'key' => 'size', 'type' => 'range', 'label' => __( 'Text size', 'taselo-tables' ), 'panel' => $look, 'min' => 12, 'max' => 22, 'unit' => 'px', 'default' => null, 'nullable' => true, 'help' => __( 'Automatic: the size of the text of your site.', 'taselo-tables' ) ),
			array( 'key' => 'width_fit', 'type' => 'segmented', 'label' => __( 'Width', 'taselo-tables' ), 'panel' => $look, 'choices' => array( 'auto' => __( 'Automatic', 'taselo-tables' ), 'full' => __( 'Whole width', 'taselo-tables' ), 'own' => __( 'Custom', 'taselo-tables' ) ), 'default' => 'auto', 'help' => __( 'Automatic: a table of few, short columns is as wide as its words. Whole width: all the room it has.', 'taselo-tables' ) ),
			array( 'key' => 'max_width', 'type' => 'range', 'label' => __( 'Largest width', 'taselo-tables' ), 'panel' => $look, 'min' => 0, 'max' => 2400, 'step' => 20, 'unit' => 'px', 'default' => 0, 'help' => __( 'With 0 the table takes all the width its place on the page gives it.', 'taselo-tables' ), 'show_if' => array( 'width_fit', array( 'own' ) ) ),
			array( 'key' => 'page_align', 'type' => 'segmented', 'label' => __( 'Position on the page', 'taselo-tables' ), 'panel' => $look, 'choices' => array( 'start' => __( 'Start', 'taselo-tables' ), 'center' => __( 'Centre', 'taselo-tables' ), 'end' => __( 'End', 'taselo-tables' ) ), 'default' => 'center', 'show_if' => array( 'any', array( array( 'width_fit', array( 'auto' ) ), array( 'all', array( array( 'width_fit', array( 'own' ) ), array( 'max_width', array( '!0' ) ) ) ) ) ) ),
			array( 'key' => 'height_fit', 'type' => 'segmented', 'label' => __( 'Height', 'taselo-tables' ), 'panel' => $look, 'choices' => array( 'auto' => __( 'Automatic', 'taselo-tables' ), 'none' => __( 'No limit', 'taselo-tables' ), 'own' => __( 'Custom', 'taselo-tables' ) ), 'default' => 'auto', 'help' => __( 'Automatic: as tall as the rows. Custom: above the height you choose, the rows scroll under the headings.', 'taselo-tables' ) ),
			array( 'key' => 'max_height', 'type' => 'range', 'label' => __( 'Largest height', 'taselo-tables' ), 'panel' => $look, 'min' => 100, 'max' => 3000, 'step' => 20, 'unit' => 'px', 'default' => 600, 'help' => __( 'Above this, the rows scroll under the headings.', 'taselo-tables' ), 'show_if' => array( 'height_fit', array( 'own' ) ) ),

			array( 'key' => 'headings', 'type' => 'toggle', 'label' => __( 'The first row is the headings', 'taselo-tables' ), 'panel' => $words, 'default' => true ),
			array( 'key' => 'rowhead', 'type' => 'toggle', 'label' => __( 'The first column is a heading', 'taselo-tables' ), 'panel' => $words, 'default' => true, 'help' => __( 'It is bold, and in Cards it is the title of each card.', 'taselo-tables' ) ),
			array( 'key' => 'foot', 'type' => 'toggle', 'label' => __( 'The last row closes the table', 'taselo-tables' ), 'panel' => $words, 'default' => false, 'help' => __( 'A total or a note: it stays last, whatever the order.', 'taselo-tables' ) ),
			array( 'key' => 'caption', 'type' => 'text', 'label' => __( 'Caption', 'taselo-tables' ), 'panel' => $words, 'default' => '', 'help' => __( 'Above the table. Screen readers say it first.', 'taselo-tables' ) ),
			array( 'key' => 'caption_hide', 'type' => 'toggle', 'label' => __( 'Caption for screen readers only', 'taselo-tables' ), 'panel' => $words, 'default' => false, 'show_if' => array( 'caption', array( '!' ) ) ),
			array( 'key' => 'note', 'type' => 'text', 'label' => __( 'Note under the table', 'taselo-tables' ), 'panel' => $words, 'default' => '', 'help' => __( 'Small words under it: Prices include VAT, * for children under 12. **Bold** and links work as in the cells.', 'taselo-tables' ) ),
			array( 'key' => 'sticky', 'type' => 'toggle', 'label' => __( 'Headings stay while scrolling', 'taselo-tables' ), 'panel' => $words, 'default' => false, 'show_if' => $heads, 'help' => __( 'For long tables. Not in Cards.', 'taselo-tables' ) ),
			array( 'key' => 'firstcol', 'type' => 'toggle', 'label' => __( 'The first column stays while scrolling sideways', 'taselo-tables' ), 'panel' => $words, 'default' => false, 'show_if' => $with( 'table' ), 'help' => __( 'For a table wider than its place. The style First column in colour always does it.', 'taselo-tables' ) ),

			array( 'key' => 'sort', 'type' => 'toggle', 'label' => __( 'Order the rows by a column', 'taselo-tables' ), 'panel' => $use, 'default' => false, 'show_if' => $heads, 'help' => __( 'A click on a heading puts the rows in order. Numbers, prices and dates are ordered as such.', 'taselo-tables' ) ),
			array( 'key' => 'search', 'type' => 'toggle', 'label' => __( 'Search the table', 'taselo-tables' ), 'panel' => $use, 'default' => false, 'help' => __( 'A field above the table keeps only the rows with the words. Accents and small typos do not matter.', 'taselo-tables' ) ),
			array( 'key' => 'tabs', 'type' => 'toggle', 'label' => __( 'Groups as tabs', 'taselo-tables' ), 'panel' => $use, 'default' => false, 'show_if' => array( '_groups', array( '!0' ) ), 'help' => __( 'A button for each group above the table, such as Women, Men, Children: visitors see one group at a time.', 'taselo-tables' ) ),
			array( 'key' => 'per_page', 'type' => 'range', 'label' => __( 'Rows on each page', 'taselo-tables' ), 'panel' => $use, 'min' => 0, 'max' => 100, 'default' => 0, 'help' => __( 'With 0, all the rows are shown.', 'taselo-tables' ) ),
			array( 'key' => 'zoom', 'type' => 'toggle', 'label' => __( 'Pictures open large', 'taselo-tables' ), 'panel' => $use, 'default' => true, 'help' => __( 'A click on a picture in a cell shows it as large as the screen.', 'taselo-tables' ) ),
			array( 'key' => 'print', 'type' => 'toggle', 'label' => __( 'A button to print the table', 'taselo-tables' ), 'panel' => $use, 'default' => false, 'help' => __( 'Under the table. It prints the table alone, with every row, without the rest of the page.', 'taselo-tables' ) ),
			),
			array(
				'layout' => $layout,
				'look'   => $look,
				'words'  => $words,
				'use'    => $use,
			)
		);
	}

	/** The options that are a design: what a style keeps. @return string[] */
	public static function style_keys(): array {
		return array( 'lines', 'head', 'density', 'stripes', 'accent', 'scheme', 'bg', 'ink', 'radius', 'size' );
	}

	/**
	 * Quick styles: looks made of options that exist, three for each layout (layout.php: looks). A look is for the whole
	 * table, on every screen; the panel offers those of the layout of the screen shown, drawn with the table's own words.
	 * Colours: those of Taselo (brand/tokens.css), the emerald of Tables, and a few warm and cool tones of their own.
	 *
	 * @return array<string, array{label: string, values: array<string, mixed>}>
	 */
	public static function looks(): array {
		return (array) apply_filters(
			'taselo_tables_looks',
			array(
				// Table.
				'clean'    => array( 'label' => __( 'Clean', 'taselo-tables' ), 'values' => array( 'lines' => 'rows', 'head' => 'line', 'density' => 'roomy', 'stripes' => false, 'accent' => '#0a0a0a' ) ),
				'sheet'    => array( 'label' => __( 'Spreadsheet', 'taselo-tables' ), 'values' => array( 'lines' => 'grid', 'head' => 'filled', 'density' => 'compact', 'stripes' => true, 'accent' => '#334155' ) ),
				'soft'     => array( 'label' => __( 'Soft', 'taselo-tables' ), 'values' => array( 'lines' => 'apart', 'head' => 'plain', 'stripes' => false, 'accent' => '#0d5a44', 'radius' => 16 ) ),
				'dusk'     => array( 'label' => __( 'Dark', 'taselo-tables' ), 'values' => array( 'scheme' => 'dark', 'lines' => 'rows', 'head' => 'plain', 'stripes' => false, 'accent' => '#7fd6b4', 'radius' => 22 ) ),
				// Scroll.
				'night'    => array( 'label' => __( 'Night', 'taselo-tables' ), 'values' => array( 'scheme' => 'dark', 'lines' => 'rows', 'head' => 'plain', 'stripes' => false, 'accent' => '#7fd6b4', 'radius' => 20 ) ),
				'data'     => array( 'label' => __( 'Data', 'taselo-tables' ), 'values' => array( 'lines' => 'grid', 'head' => 'filled', 'density' => 'compact', 'stripes' => true, 'accent' => '#2563eb', 'radius' => 10 ) ),
				'paper'    => array( 'label' => __( 'Paper', 'taselo-tables' ), 'values' => array( 'scheme' => 'light', 'lines' => 'rows', 'head' => 'plain', 'stripes' => false, 'accent' => '#0a0a0a', 'radius' => 14 ) ),
				// Flip.
				'specs'    => array( 'label' => __( 'Specs', 'taselo-tables' ), 'values' => array( 'lines' => 'grid', 'head' => 'filled', 'density' => 'compact', 'stripes' => false, 'accent' => '#0f766e', 'radius' => 12 ) ),
				'slate'    => array( 'label' => __( 'Slate', 'taselo-tables' ), 'values' => array( 'scheme' => 'dark', 'lines' => 'none', 'head' => 'plain', 'stripes' => false, 'accent' => '#7fd6b4', 'radius' => 20 ) ),
				'sand'     => array( 'label' => __( 'Sand', 'taselo-tables' ), 'values' => array( 'scheme' => 'site', 'bg' => '#faf5ef', 'ink' => '#3f3528', 'lines' => 'rows', 'head' => 'plain', 'stripes' => false, 'accent' => '#a16207', 'radius' => 20 ) ),
				// Cards.
				'shop'     => array( 'label' => __( 'Shop', 'taselo-tables' ), 'values' => array( 'scheme' => 'site', 'bg' => '#eef4f0', 'ink' => '#12352a', 'lines' => 'rows', 'head' => 'line', 'density' => 'roomy', 'stripes' => false, 'accent' => '#0d5a44', 'radius' => 28, 'card_photo' => 'above' ) ),
				'labels'   => array( 'label' => __( 'Labels', 'taselo-tables' ), 'values' => array( 'scheme' => 'site', 'bg' => '#fff7e6', 'ink' => '#4a3110', 'lines' => 'none', 'head' => 'filled', 'stripes' => true, 'accent' => '#b45309', 'radius' => 4 ) ),
				'midnight' => array( 'label' => __( 'Midnight', 'taselo-tables' ), 'values' => array( 'scheme' => 'dark', 'lines' => 'rows', 'head' => 'filled', 'stripes' => false, 'accent' => '#2563eb', 'radius' => 14 ) ),
				// Fold.
				'list'     => array( 'label' => __( 'Quiet', 'taselo-tables' ), 'values' => array( 'lines' => 'rows', 'head' => 'plain', 'density' => 'roomy', 'stripes' => false, 'accent' => '#0a0a0a', 'keep' => 2 ) ),
				'cafe'     => array( 'label' => __( 'Café', 'taselo-tables' ), 'values' => array( 'scheme' => 'site', 'bg' => '#fdf6ec', 'ink' => '#4b3a28', 'lines' => 'rows', 'head' => 'line', 'stripes' => false, 'accent' => '#b45309', 'radius' => 20 ) ),
				'mint'     => array( 'label' => __( 'Mint', 'taselo-tables' ), 'values' => array( 'scheme' => 'site', 'bg' => '#ecfdf5', 'ink' => '#064e3b', 'lines' => 'apart', 'head' => 'plain', 'stripes' => false, 'accent' => '#047857', 'radius' => 18 ) ),
				// List.
				'line'     => array( 'label' => __( 'Line', 'taselo-tables' ), 'values' => array( 'lines' => 'rows', 'head' => 'line', 'density' => 'roomy', 'stripes' => false, 'accent' => '#0d5a44', 'radius' => 18 ) ),
				'booking'  => array( 'label' => __( 'Booking', 'taselo-tables' ), 'values' => array( 'scheme' => 'site', 'bg' => '#f6f3ff', 'ink' => '#2e1065', 'lines' => 'apart', 'head' => 'line', 'stripes' => false, 'accent' => '#7c3aed', 'radius' => 18 ) ),
				'ink'      => array( 'label' => __( 'Ink', 'taselo-tables' ), 'values' => array( 'scheme' => 'dark', 'lines' => 'rows', 'head' => 'line', 'stripes' => false, 'accent' => '#f59e0b', 'radius' => 18 ) ),
				// Timeline.
				'path'     => array( 'label' => __( 'Path', 'taselo-tables' ), 'values' => array( 'lines' => 'rows', 'head' => 'line', 'density' => 'roomy', 'stripes' => false, 'accent' => '#0d9488', 'radius' => 12 ) ),
				'story'    => array( 'label' => __( 'Story', 'taselo-tables' ), 'values' => array( 'scheme' => 'site', 'bg' => '#faf6f0', 'ink' => '#3b2f24', 'lines' => 'apart', 'head' => 'line', 'stripes' => false, 'accent' => '#b45309', 'radius' => 14 ) ),
				'steps'    => array( 'label' => __( 'Steps', 'taselo-tables' ), 'values' => array( 'scheme' => 'dark', 'lines' => 'rows', 'head' => 'line', 'stripes' => false, 'accent' => '#a78bfa', 'radius' => 10 ) ),
				// Pricing.
				'plans'    => array( 'label' => __( 'Plans', 'taselo-tables' ), 'values' => array( 'lines' => 'rows', 'head' => 'line', 'density' => 'roomy', 'stripes' => false, 'accent' => '#0d5a44', 'radius' => 24, 'star_first' => true ) ),
				'bold'     => array( 'label' => __( 'Bold', 'taselo-tables' ), 'values' => array( 'scheme' => 'dark', 'lines' => 'rows', 'head' => 'filled', 'stripes' => false, 'accent' => '#7c3aed', 'radius' => 24 ) ),
				'minimal'  => array( 'label' => __( 'Minimal', 'taselo-tables' ), 'values' => array( 'lines' => 'none', 'head' => 'line', 'stripes' => false, 'accent' => '#0a0a0a' ) ),
			)
		);
	}

	/** The quick styles of a layout, as the panel offers them. @return array<int, array{key: string, label: string, values: object}> */
	public static function looks_of( array $layout ): array {
		$all  = self::looks();
		$keys = array_column( self::all_options(), 'key' );
		$out  = array();
		foreach ( (array) ( $layout['looks'] ?? array() ) as $key ) {
			if ( is_string( $key ) && isset( $all[ $key ]['values'] ) ) {
				$out[] = array(
					'key'    => $key,
					'label'  => (string) $all[ $key ]['label'],
					'values' => (object) array_intersect_key( (array) $all[ $key ]['values'], array_flip( $keys ) ),
				);
			}
		}
		return $out;
	}

	public function sanitize( array $data, array $before = array() ): array {
		return $this->kept( $this->clean( $data ), $data, $before );
	}

	/** Whether an add-on that brings layouts, options or columns is on: it cleans and keeps what is its own. */
	private static function addon(): bool {
		return (bool) apply_filters( 'taselo_tables_addon_on', has_filter( 'taselo_tables_layouts' ) );
	}

	/**
	 * What an add-on chose for this table is kept while the add-on is off: a table saved in the meantime would
	 * otherwise lose what this plugin does not know, and the add-on would find nothing when it is back. Only what
	 * was saved before and was not changed now.
	 */
	private function kept( array $clean, array $sent, array $before ): array {
		if ( ! $before || self::addon() ) {
			return $clean;
		}
		$known  = array_flip( array_merge( array_keys( (array) $this->get( 'defaults' ) ), array_column( $this->options(), 'key' ), array( 'rows', 'cols', 'spans', 'paint' ) ) );
		$clean += array_diff_key( $before, $known, $clean );
		// Choices of the add-on in options of this plugin (a layout), left as they were. The panel does not know them:
		// it was given what is shown in their place, and sends that back.
		$shown = $this->clean( $before );
		$same  = static fn( string $key ): bool => in_array( $sent[ $key ] ?? null, array( $before[ $key ] ?? null, $shown[ $key ] ?? null ), true );
		foreach ( $before as $key => $was ) {
			if ( ! isset( $known[ $key ], $clean[ $key ] ) || ! is_scalar( $was ) || $clean[ $key ] === $was || ! $same( $key ) ) {
				continue;
			}
			// One layout for every screen, and another chosen: the ones of the other screens go with it.
			if ( str_starts_with( $key, 'layout_' ) && empty( $clean['per_screen'] ) && ! $same( 'layout' ) ) {
				continue;
			}
			$clean[ $key ] = $was;
		}
		return array_replace( array_intersect_key( $before, $clean ), $clean ); // in the order they were: the same table says the same
	}

	/** Whether the layout of a table is of an add-on that is off. */
	public function away( array $data ): bool {
		$used = array_filter( array( $data['layout'] ?? '', ...( ! empty( $data['per_screen'] ) ? array( $data['layout_tablet'] ?? '', $data['layout_phone'] ?? '' ) : array() ) ), 'is_string' );
		return (bool) array_diff( array_filter( $used ), array_keys( Layouts::all() ) );
	}

	/** What an add-on that is off keeps in a column: names this plugin does not have, as words, numbers and lists of them. */
	private static function strange( array $col, array $clean, int $deep = 0 ): array {
		$out = array();
		foreach ( array_slice( array_diff_key( $col, $clean ), 0, 60, true ) as $key => $value ) {
			if ( ! is_int( $key ) && ! preg_match( '~^[a-z0-9_-]{1,40}$~i', $key ) ) {
				continue;
			}
			if ( is_array( $value ) && $deep < 3 ) {
				$out[ $key ] = self::strange( $value, array(), $deep + 1 );
			} elseif ( is_scalar( $value ) ) {
				$out[ $key ] = is_string( $value ) ? mb_substr( sanitize_textarea_field( $value ), 0, 2000 ) : $value;
			}
		}
		return $out;
	}

	/** The data of a table, cleaned: every row as long as the others. Saves nothing. */
	public function clean( array $data ): array {
		$rows = array();
		$wide = 0;
		foreach ( (array) ( $data['rows'] ?? array() ) as $row ) {
			if ( is_array( $row ) ) {
				$rows[] = array_map( array( Cells::class, 'clean' ), array_values( $row ) );
				$wide   = max( $wide, count( $row ) );
			}
		}
		$rows = array_map( static fn( array $row ): array => array_pad( $row, $wide, '' ), $rows );
		$rows = 0 === $wide ? array() : $rows;
		$cols = array();
		for ( $c = 0; $c < $wide; $c++ ) {
			$col    = (array) ( $data['cols'][ $c ] ?? array() );
			$clean  = array(
				'align' => in_array( $col['align'] ?? '', array( 'center', 'end' ), true ) ? $col['align'] : '',
				'width' => max( 0, min( 800, (int) ( is_numeric( $col['width'] ?? null ) ? $col['width'] : 0 ) ) ),
				'star'  => ! empty( $col['star'] ),
				'badge' => is_string( $col['badge'] ?? null ) ? mb_substr( sanitize_text_field( $col['badge'] ), 0, 30 ) : '',
				'total' => in_array( $col['total'] ?? '', array( 'sum', 'average' ), true ) ? $col['total'] : '',
				'hide'  => array_values( array_intersect( self::SCREENS, (array) ( $col['hide'] ?? array() ) ) ),
				'fold'  => in_array( $col['fold'] ?? '', array( 'stay', 'open' ), true ) ? $col['fold'] : '',
				'filter' => ! empty( $col['filter'] ),
				'group' => ! empty( $col['group'] ),
				'under' => $c > 0 && ! empty( $col['under'] ),
				'labels' => in_array( $col['labels'] ?? '', array( 'yes', 'no' ), true ) ? $col['labels'] : '',
			);
			/** An add-on keeps what it adds to a column (its own keys, cleaned by it). */
			$cols[] = array_merge( self::addon() ? array() : self::strange( $col, $clean ), (array) apply_filters( 'taselo_tables_column', array(), $col ), $clean );
		}
		foreach ( $cols ? self::SCREENS : array() as $screen ) { // a screen with no columns would have no table
			if ( ! array_filter( $cols, static fn( array $col ): bool => ! in_array( $screen, $col['hide'], true ) ) ) {
				$cols[0]['hide'] = array_values( array_diff( $cols[0]['hide'], array( $screen ) ) );
			}
		}
		$first = Grouping::column( $cols ); // one column at a time gives the groups
		foreach ( $cols as $c => $col ) {
			$cols[ $c ]['group'] = $c === $first;
		}
		$tall = count( $rows );
		/** An add-on keeps what it adds to a table (its own keys, cleaned by it), such as where its rows come from. */
		return (array) apply_filters(
			'taselo_tables_clean',
			array_merge(
				self::one_layout( Framework\Options::resolve( $this->options(), array(), Framework\Screens::before( $data ) ) ),
				array(
					'rows'  => $rows,
					'cols'  => $cols,
					'spans' => self::clean_spans( (array) ( $data['spans'] ?? array() ), $tall, $wide ),
					'paint' => self::clean_paint( (array) ( $data['paint'] ?? array() ), $tall, $wide ),
				)
			),
			$data
		);
	}

	/** Cells joined: inside the table, and no cell in two of them. */
	private static function clean_spans( array $spans, int $tall, int $wide ): array {
		$out   = array();
		$taken = array();
		foreach ( array_slice( $spans, 0, max( 2000, intdiv( $tall * $wide, 2 ) ) ) as $span ) { // no more than the cells could make
			if ( ! is_array( $span ) || 4 !== count( array_filter( $span, 'is_numeric' ) ) ) {
				continue;
			}
			[ $r, $c, $h, $w ] = array_map( 'intval', array_values( $span ) );
			if ( $r < 0 || $c < 0 || $h < 1 || $w < 1 || $h * $w < 2 || $h > $tall - $r || $w > $wide - $c ) {
				continue;
			}
			if ( isset( $taken[ $r . ',' . $c ] ) || isset( $taken[ ( $r + $h - 1 ) . ',' . ( $c + $w - 1 ) ] ) ) {
				continue;
			}
			$mine = array();
			for ( $y = $r; $y < $r + $h; $y++ ) {
				for ( $x = $c; $x < $c + $w; $x++ ) {
					$mine[ $y . ',' . $x ] = true;
				}
			}
			if ( ! array_intersect_key( $mine, $taken ) ) {
				$taken += $mine;
				$out[]  = array( $r, $c, $h, $w );
			}
		}
		return $out;
	}

	private static function clean_paint( array $paint, int $tall, int $wide ): array {
		$out = array();
		foreach ( array_slice( $paint, 0, max( 5000, ( $tall + 1 ) * ( $wide + 1 ) ) ) as $item ) { // one for each cell, row and column
			if ( ! is_array( $item ) || ! is_numeric( $item[0] ?? null ) || ! is_numeric( $item[1] ?? null ) || ! is_array( $item[2] ?? null ) ) {
				continue;
			}
			[ $r, $c ] = array( (int) $item[0], (int) $item[1] );
			if ( $r < -1 || $c < -1 || $r >= $tall || $c >= $wide || ( -1 === $r && -1 === $c ) ) {
				continue;
			}
			$how = array();
			foreach ( array( 'bg', 'ink' ) as $key ) {
				$hex = is_string( $item[2][ $key ] ?? null ) ? self::hex( $item[2][ $key ] ) : '';
				if ( '' !== $hex ) {
					$how[ $key ] = $hex;
				}
			}
			if ( in_array( $item[2]['align'] ?? '', array( 'start', 'center', 'end' ), true ) ) {
				$how['align'] = $item[2]['align'];
			}
			// A whole row that stands out, with a few words beside its name.
			if ( -1 === $c && ! empty( $item[2]['hide'] ) ) {
				$how['hide'] = true; // a row out of sight on the site
			}
			if ( -1 === $c && ! empty( $item[2]['star'] ) ) {
				$how['star'] = true;
				$flag        = is_string( $item[2]['flag'] ?? null ) ? trim( sanitize_text_field( $item[2]['flag'] ) ) : '';
				if ( '' !== $flag ) {
					$how['flag'] = mb_substr( $flag, 0, 30 );
				}
			}
			if ( $how ) {
				$out[ $r . ',' . $c ] = array( $r, $c, $how );
			}
		}
		return array_values( $out );
	}

	/**
	 * The rows hidden in the panel go, after the formulas have read them: the colours and the joined cells of the
	 * others move up with them. The headings always stay.
	 */
	public static function without_hidden( array $data ): array {
		$rows = array_values( (array) ( $data['rows'] ?? array() ) );
		$top  = ! array_key_exists( 'headings', $data ) || ! empty( $data['headings'] ) ? 1 : 0;
		$hid  = array();
		foreach ( (array) ( $data['paint'] ?? array() ) as $item ) {
			if ( is_array( $item ) && -1 === (int) ( $item[1] ?? 0 ) && ! empty( $item[2]['hide'] ) && (int) $item[0] >= $top && (int) $item[0] < count( $rows ) ) {
				$hid[ (int) $item[0] ] = true;
			}
		}
		if ( ! $hid ) {
			return $data;
		}
		if ( isset( $hid[ count( $rows ) - 1 ] ) ) {
			$data['foot']     = false;
			$data['footless'] = true; // the row that closes the table is one of them: the one before it is a row like the others
		}
		$to = array();
		$n  = 0;
		foreach ( array_keys( $rows ) as $r ) {
			$to[ $r ] = isset( $hid[ $r ] ) ? null : $n++;
		}
		$data['rows']  = array_values( array_diff_key( $rows, $hid ) );
		$data['paint'] = array_values( array_filter( array_map( static fn( $x ) => is_array( $x ) && ( (int) $x[0] < 0 || null !== ( $to[ (int) $x[0] ] ?? null ) ) ? array( (int) $x[0] < 0 ? (int) $x[0] : $to[ (int) $x[0] ], $x[1], $x[2] ) : null, (array) ( $data['paint'] ?? array() ) ) ) );
		$spans = array();
		foreach ( (array) ( $data['spans'] ?? array() ) as $x ) {
			if ( ! is_array( $x ) || count( $x ) < 4 ) {
				continue;
			}
			$kept = array_values( array_filter( array_map( static fn( int $r ) => $to[ $r ] ?? null, range( (int) $x[0], (int) $x[0] + max( 1, (int) $x[2] ) - 1 ) ), static fn( $r ): bool => null !== $r ) );
			if ( $kept && count( $kept ) * (int) $x[3] > 1 ) {
				$spans[] = array( $kept[0], (int) $x[1], count( $kept ), (int) $x[3] );
			}
		}
		$data['spans'] = $spans;
		return $data;
	}

	/** The script of the page needs only to know which table it is: the table itself is in the HTML. */
	public function inline_envelope( array $envelope ): array {
		return array( 'collection' => $envelope['collection'] );
	}

	protected function register(): void {
		add_action( 'init', array( Table_Store::class, 'types' ), 1 );
		add_filter( 'map_meta_cap', array( Table_Store::class, 'caps' ), 10, 4 );
		( new Editor( $this ) )->register();
		( new Import( $this ) )->register();
		Uses::register();
		add_filter( 'taselo_tables_edit_button', array( $this, 'edit_button' ), 10, 2 );
		add_action( 'elementor/widgets/register', fn( $widgets ) => $widgets->register( new Elementor_Widget() ) );
		add_action(
			'elementor/elements/categories_registered',
			static fn( $elements ) => $elements->add_category( 'taselo', array( 'title' => 'Taselo' ) )
		);
		// The rules of the layouts go with the style sheet, wherever it goes.
		Layouts::register();
	}

	/**
	 * On the page, for who can change the table: a button to its editor, at its corner, as Gallery has. Not in the
	 * preview of the panel or of the editors, in feeds or in what other sites embed.
	 */
	public function edit_button( string $html, string $id ): string {
		$preview = isset( $_GET['taselo_tables_frame'] ) || isset( $_GET['elementor-preview'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only decides what to show.
		if ( '' === $id || $preview || is_admin() || wp_is_json_request() || is_feed() || is_embed() || ! current_user_can( $this->capability() ) ) {
			return $html;
		}
		$url = add_query_arg( array( 'page' => 'taselo-tables', 'collection' => $id ), admin_url( 'admin.php' ) );
		return '<a class="tsl-tab-edit" href="' . esc_url( $url ) . '"><svg viewBox="0 0 24 24" width="15" height="15" aria-hidden="true"><path d="M4 20h4L19 9l-4-4L4 16v4zM14 6l4 4" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/></svg>' . esc_html__( 'Edit table', 'taselo-tables' ) . '</a>';
	}

	/** White or ink, whichever reads better on a colour. */
	private static function ink_on( string $hex ): string {
		[ $r, $g, $b ] = array_map(
			static function ( string $two ): float {
				$c = hexdec( $two ) / 255;
				return $c <= 0.03928 ? $c / 12.92 : ( ( $c + 0.055 ) / 1.055 ) ** 2.4;
			},
			str_split( substr( $hex, 1 ), 2 )
		);
		$light = 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
		return 1.05 / ( $light + 0.05 ) >= 4.5 ? '#ffffff' : '#0a0a0a';
	}

	private static function hex( string $value ): string {
		$hex = (string) sanitize_hex_color( $value );
		return 4 === strlen( $hex ) ? '#' . $hex[1] . $hex[1] . $hex[2] . $hex[2] . $hex[3] . $hex[3] : $hex;
	}

	/**
	 * The colour of each word of a column of labels. Words that say yes or no keep the colour of their meaning
	 * (Yes, Open, In stock green; No, Closed, Sold out red; Few left, Pending amber). The others take a colour from
	 * the word itself, so a word has the same colour on every page of the table and in every search; two words
	 * of the column never share one while there are colours left.
	 *
	 * @param string[] $words The words, small letters.
	 * @return array<string,string> Word => colour name.
	 */
	private static function hues( array $words ): array {
		$meant = array(
			'green' => array( 'yes', 'open', 'in stock', 'available', 'included', 'free', 'done', 'active', 'paid', 'on' ),
			'red'   => array( 'no', 'closed', 'sold out', 'out of stock', 'not available', 'unavailable', 'cancelled', 'off' ),
			'amber' => array( 'few left', 'low stock', 'pending', 'soon', 'coming soon', 'waiting', 'maybe' ),
		);
		$hues  = array( 'green', 'blue', 'orange', 'purple', 'teal', 'pink', 'amber' );
		$out   = array();
		foreach ( $words as $word ) {
			foreach ( $meant as $hue => $list ) {
				if ( in_array( $word, $list, true ) ) {
					$out[ $word ] = $hue;
				}
			}
		}
		$rest = array_values( array_diff( $words, array_keys( $out ) ) );
		sort( $rest, SORT_STRING );
		$taken = array_values( $out );
		foreach ( $rest as $word ) {
			// A word that is a colour has that colour: Gold 18 ct, Rose, Olive green.
			foreach ( array( 'amber' => 'gold|yellow|honey|oro', 'grey' => 'silver|steel|gr[ae]y|platinum|argento|acciaio', 'pink' => 'rose|pink|rosa|pearl|perla', 'green' => 'green|verde|mint|olive', 'blue' => 'blue|navy|blu|steel|acciaio', 'purple' => 'purple|violet|lavender|viola', 'orange' => 'orange|copper|bronze|plated|arancione', 'red' => 'red|ruby|rosso', 'teal' => 'teal|turquoise' ) as $hue => $like ) {
				if ( preg_match( '~(?<!\p{L})(?:' . $like . ')(?!\p{L})~u', $word ) && ! in_array( $hue, $taken, true ) ) {
					$out[ $word ] = $hue;
					$taken[]      = $hue;
					continue 2;
				}
			}
			$at = crc32( $word ) % count( $hues );
			for ( $i = 0; $i < count( $hues ) && in_array( $hues[ ( $at + $i ) % count( $hues ) ], $taken, true ); $i++ ) {
				// the next colour that no word of the column has yet
			}
			$hue          = $hues[ ( $at + $i ) % count( $hues ) ];
			$out[ $word ] = $hue;
			$taken[]      = $hue;
		}
		return $out;
	}

	/**
	 * The layout of each screen (Framework\Screens): one for every screen, fitting itself to each, unless the table
	 * has "A different layout on each screen". A new table has it off: Table everywhere, cards where it does not fit. A table saved
	 * before the switch keeps its layouts. A layout given by the shortcode or the block, alone, is for every screen.
	 *
	 * @param array $data The table as it was saved, when $opts were resolved from it.
	 */
	public static function one_layout( array $opts, array $data = array() ): array {
		$asked = array_filter( (array) ( $opts['_attributes'] ?? array() ), static fn( $v ): bool => null !== $v && '' !== $v );
		// Saved before the switch: its own layouts, unless the shortcode or the block says per_screen itself.
		if ( ! array_key_exists( 'per_screen', $data ) && array_key_exists( 'layout', $data ) && ! isset( $asked['per_screen'] ) ) {
			$opts['per_screen'] = Framework\Screens::differ( $data );
		}
		if ( isset( $asked['layout'] ) && ! isset( $asked['layout_tablet'] ) && ! isset( $asked['layout_phone'] ) && ! isset( $asked['per_screen'] ) ) {
			$opts['per_screen'] = false;
		}
		return Framework\Screens::apply( $opts, Layouts::all(), 'table' );
	}

	public function render_html( array $data, array $opts = array() ): string {
		/* Formulas are worked out first, on the whole table as it is written: what comes after sees their numbers. */
		if ( empty( $data['solved'] ) && ! empty( $data['rows'] ) ) {
			/** An add-on can write words in the table's own cells before, for formulas to read them (values shared by tables, for example). */
			$data           = (array) apply_filters( 'taselo_tables_render_cells', $data );
			$data['rows']   = Formulas::apply( (array) $data['rows'] );
			$data['solved'] = true;
			$data           = self::without_hidden( $data );
		}
		/** An add-on whose rows come from the site gives them as they are now: rows as long as the headings, cells as a table has them. */
		$data = (array) apply_filters( 'taselo_tables_render_data', $data );
		/** An add-on can change how a table is drawn (rows on pages, for example), as it wants it for this table. */
		$opts = self::one_layout( (array) apply_filters( 'taselo_tables_render_options', $opts, $data ), $data );
		if ( ! empty( $data['footless'] ) ) {
			$opts['foot'] = false;
		}
		/** An add-on can keep a table off the page for now (on days chosen, for example): it says why, to who edits it. */
		$away = (string) apply_filters( 'taselo_tables_away', '', $data );
		if ( '' !== $away ) {
			return current_user_can( $this->capability() ) ? '<p class="tsl-empty">' . esc_html( $away ) . '</p>' : '';
		}
		$rows = array_values( (array) ( $data['rows'] ?? array() ) );
		if ( ! $rows || ! $rows[0] ) {
			return current_user_can( $this->capability() ) ? '<p class="tsl-empty">' . esc_html__( 'This table is not published yet. Open it in Taselo Tables and choose Publish. Visitors do not see this message.', 'taselo-tables' ) . '</p>' : '';
		}
		$cols  = (array) ( $data['cols'] ?? array() );
		$wide  = count( $rows[0] );
		$tall  = count( $rows );
		$top   = $opts['headings'] ? 1 : 0; // where the body begins
		$bot   = $opts['foot'] && $tall > $top + 1 ? $tall - 1 : $tall; // and ends
		if ( $bot < $tall ) {
			foreach ( $cols as $c => $col ) {
				if ( '' !== ( $col['total'] ?? '' ) && '' === ( $rows[ $bot ][ $c ] ?? '-' ) ) {
					$rows[ $bot ][ $c ] = Cells::total( array_column( array_slice( $rows, $top, $bot - $top ), $c ), $col['total'] );
				}
			}
		}
		// Rows in groups: under a title for each value of a column, and what an add-on puts at the end of each group.
		[ $data, $bot, $sums ] = Grouping::arrange( array_merge( $data, array( 'rows' => $rows ) ), $top, $bot );
		$rows  = $data['rows'];
		$cols  = (array) $data['cols'];
		$tall  = count( $rows );
		$sums  = array_flip( $sums );
		$head  = $top ? $rows[0] : array();
		$words = array_map( array( Cells::class, 'plain' ), $head );
		$id    = wp_unique_id( 'tsl-tab-' );
		$style = null !== ( $opts['radius'] ?? null ) ? '--tab-radius:' . (int) $opts['radius'] . 'px;' : ''; // none chosen: each layout has its own
		$main  = self::hex( (string) $opts['accent'] ) ?: '#0d5a44';
		$style .= '--tab-accent:' . $main . ';--tab-fill:' . $main . ';--tab-on:' . self::ink_on( $main );
		// Light or dark: the colours chosen are for "Theme" only; the others have their own.
		$scheme = in_array( $opts['scheme'] ?? 'site', array( 'device', 'light', 'dark' ), true ) ? $opts['scheme'] : 'site';
		$bg     = 'site' === $scheme ? self::hex( (string) $opts['bg'] ) : '';
		$style .= '' !== $bg ? ';--tab-bg:' . $bg . ';--tab-solid:' . $bg : '';
		$style .= 'site' === $scheme && $opts['ink'] ? ';--tab-ink:' . self::hex( (string) $opts['ink'] ) : '';
		$style .= null !== $opts['size'] ? ';--tab-size:' . (float) $opts['size'] . 'px' : '';
		// Width. Automatic: as wide as its words, at most its place. Custom: at most the width chosen. Whole width: all of it.
		$fit    = in_array( $opts['width_fit'] ?? 'auto', array( 'full', 'own' ), true ) ? $opts['width_fit'] : 'auto';
		$widest = 'own' === $fit ? max( 0, min( 2400, (int) ( $opts['max_width'] ?? 0 ) ) ) : 0;
		$style .= $widest ? ';--tab-max:' . $widest . 'px' : '';
		$narrow = 'auto' === $fit ? ' tsl-tab--fit' : ( $widest ? ' tsl-tab--max' : '' );
		// Height. Custom: above the height chosen the rows scroll under the headings. No limit: as tall as the rows, always.
		$high    = in_array( $opts['height_fit'] ?? 'auto', array( 'none', 'own' ), true ) ? $opts['height_fit'] : 'auto';
		$style  .= 'own' === $high ? ';--tab-high:' . max( 100, min( 3000, (int) ( $opts['max_height'] ?? 600 ) ) ) . 'px' : '';
		$tallest = 'own' === $high ? ' tsl-tab--high' : ( 'none' === $high ? ' tsl-tab--tall' : '' );
		$narrow .= '' !== $narrow && in_array( $opts['page_align'] ?? 'center', array( 'start', 'end' ), true ) ? ' tsl-tab--' . $opts['page_align'] : '';

		/* Cells joined: which one each cell belongs to. The headings, the body and the last row are never joined together. */
		$owner = array();
		foreach ( (array) ( $data['spans'] ?? array() ) as [ $r, $c, $h, $w ] ) {
			$end = $r < $top ? $top : ( $r < $bot ? $bot : $tall );
			$h   = min( $h, $end - $r );
			for ( $y = $r; $y < $r + $h; $y++ ) {
				for ( $x = $c; $x < $c + $w; $x++ ) {
					$owner[ $y ][ $x ] = array( $r, $c, $h, $w );
				}
			}
		}
		foreach ( $words as $c => $word ) {
			if ( isset( $owner[0][ $c ] ) && '' === $word ) {
				$words[ $c ] = Cells::plain( $rows[0][ $owner[0][ $c ][1] ] );
			}
		}

		/* Colours: of the cell, or of its row, or of its column. */
		$paint = array();
		foreach ( (array) ( $data['paint'] ?? array() ) as [ $r, $c, $how ] ) {
			$paint[ $r . ',' . $c ] = $how;
		}
		/** An add-on colours cells by what they say ("r,c" => [ 'bg' => …, 'ink' => … ]): under the colours of a cell. */
		$auto    = array();
		foreach ( (array) apply_filters( 'taselo_tables_cell_colours', array(), $rows, $cols, $top, $bot ) as $at => $how ) {
			$how = array_filter( array_map( static fn( $x ): string => is_string( $x ) ? self::hex( $x ) : '', array_intersect_key( (array) $how, array( 'bg' => 1, 'ink' => 1 ) ) ) );
			if ( $how && is_string( $at ) ) {
				$auto[ $at ] = $how;
			}
		}
		$painted = static function ( int $r, int $c ) use ( $paint, $auto, $opts, $top ): array {
			$column = $paint[ '-1,' . $c ] ?? array();
			if ( $r < $top && 'filled' === $opts['head'] ) {
				unset( $column['bg'], $column['ink'] ); // the headings keep theirs
			}
			return array_merge( $column, $paint[ $r . ',-1' ] ?? array(), $auto[ $r . ',' . $c ] ?? array(), $paint[ $r . ',' . $c ] ?? array() );
		};

		/* A column shown under the one before it, small, in the same cell (a detail under a name): its own place goes.
		   The one before is the nearest that stays in sight: not under another, not the column that gives the groups. */
		$subs = array();
		$gone = array();
		for ( $c = 1; $c < $wide; $c++ ) {
			if ( ! empty( $cols[ $c ]['under'] ) && empty( $cols[ $c ]['group'] ) ) {
				$to = $c - 1;
				while ( $to >= 0 && ( isset( $gone[ $to ] ) || ! empty( $cols[ $to ]['group'] ) ) ) {
					--$to;
				}
				if ( $to < 0 ) {
					continue; // nothing in sight before it: it keeps its place
				}
				$subs[ $to ][] = $c;
				$gone[ $c ]    = true;
			}
		}

		/* What each column is, for the layouts. */
		$body   = array_slice( $rows, $top, min( 200, $bot - $top ) );
		$used   = array( $opts['layout'], $opts['layout_tablet'], $opts['layout_phone'] );
		Layouts::draw( $used );
		$most   = static function ( int $c, callable $is ) use ( $body ): bool {
			$full = array_filter( array_column( $body, $c ), static fn( string $x ): bool => '' !== trim( $x ) );
			return $full && count( array_filter( $full, $is ) ) * 2 >= count( $full );
		};
		$kinds  = fn( callable $is ): array => array_values( array_filter( range( 0, $wide - 1 ), static fn( int $c ): bool => ! isset( $gone[ $c ] ) && $most( $c, $is ) ) );
		$photo  = $kinds( array( Cells::class, 'is_picture' ) )[0] ?? -1;
		$free   = array( 'free', mb_strtolower( __( 'Free', 'taselo-tables' ) ) );
		// "Free" among the prices is one of them, where there is a real one.
		$prices = array_values( array_filter( $kinds( static fn( string $x ): bool => Cells::is_price( $x ) || in_array( mb_strtolower( trim( $x ) ), $free, true ) ), static fn( int $c ): bool => (bool) array_filter( array_column( $body, $c ), array( Cells::class, 'is_price' ) ) ) );
		$name   = $opts['rowhead'] ? ( 0 === $photo && $wide > 1 && ! isset( $gone[1] ) ? 1 : 0 ) : -1; // the heading of each row: not a picture
		if ( $name > -1 && $name === Grouping::column( $cols ) ) { // nor the column the rows are grouped by, which hides: the next one in sight
			$name = current( array_filter( range( 0, $wide - 1 ), static fn( int $c ): bool => $c !== $photo && ! isset( $gone[ $c ] ) && empty( $cols[ $c ]['group'] ) ) ) ?: $name;
		}
		$price  = 1 === count( $prices ) && $prices[0] !== $name && $name > -1 ? $prices[0] : -1; // with two prices, neither comes first
		$lead   = array_values( array_diff( $prices, array( $name ) ) )[0] ?? -1; // the first price: at the end of the line in List
		$when   = $kinds( array( Cells::class, 'is_when' ) )[0] ?? -1; // the dates: beside the line in Timeline
		$seen   = $wide - count( $gone );
		// Names of one to three letters or numbers (sizes, years cut short): Scroll and Flip write them very large.
		$names  = $name > -1 ? array_filter( array_map( array( Cells::class, 'plain' ), array_column( $body, $name ) ), static fn( string $x ): bool => '' !== trim( $x ) ) : array();
		$tiny   = $names && max( array_map( 'mb_strlen', $names ) ) <= 3;
		$broad  = -1; // Fold: the column that takes the room left, and has what opens under it
		if ( in_array( 'list', $used, true ) && $lead > -1 ) { // List: the room the prices need at the end of the line
			$style .= ';--tab-lead:' . min( 9, max( 3, ...array_map( static fn( string $x ): int => mb_strlen( Cells::plain( $x ) ), array_column( $bot < $tall ? array_merge( $body, array( $rows[ $bot ] ) ) : $body, $lead ) ) ) );
		}
		$opens  = array();
		if ( in_array( 'fold', $used, true ) ) {
			$place = 0; // "Columns that stay" counts the columns in sight
			for ( $c = 0; $c < $wide; $c++ ) {
				$wish        = $cols[ $c ]['fold'] ?? '';
				$opens[ $c ] = ! isset( $gone[ $c ] ) && ( '' !== $wish ? 'open' === $wish : $place >= (int) $opts['keep'] );
				$place      += isset( $gone[ $c ] ) ? 0 : 1;
			}
			if ( count( array_keys( $opens, false, true ) ) === count( $gone ) ) { // nothing would stay
				$opens[0] = false;
			}
			$stay   = count( array_keys( $opens, false, true ) ) - count( $gone );
			$left   = array_values( array_filter( range( 0, $wide - 1 ), static fn( int $c ): bool => empty( $opens[ $c ] ) && ! isset( $gone[ $c ] ) ) );
			$broad  = in_array( $name, $left, true ) ? $name : $left[0];
			// The broad one is three tracks wide, so what opens can go under it three by three. (WordPress takes fit-content() away unless it is in a repeat().)
			$style .= ';--tab-fold:' . implode( ' ', array_map( static fn( int $c ): string => $c === $broad ? 'repeat(3,minmax(0,1fr))' : 'repeat(1,fit-content(' . (int) floor( 90 / $stay ) . '%))', $left ) ) . ( $stay < $seen ? ' 64px' : '' ) . ';--tab-fold-at:' . ( 1 + (int) array_search( $broad, $left, true ) );
		}
		if ( in_array( 'pricing', $used, true ) ) { // Pricing: how many plans each screen shows side by side, and how long their prices are
			foreach ( array( 'computer', 'tablet' ) as $screen ) {
				$plan   = array_filter( range( 0, $wide - 1 ), static fn( int $c ): bool => $c !== $name && ! isset( $gone[ $c ] ) && ! in_array( $screen, (array) ( $cols[ $c ]['hide'] ?? array() ), true ) );
				$style .= ';--tab-plans-' . $screen . ':' . max( 1, count( $plan ) );
			}
			$sums_long = array_map( static fn( string $x ): int => preg_match( '~tsl-tab__sum">([^<]*)<~', Cells::price_parts( $x ), $m ) ? mb_strlen( html_entity_decode( $m[1] ) ) : 0, $body[0] ?? array() );
			$style    .= ';--tab-digits:' . max( 3, ...array_values( $sums_long ), ...array( 0 ) );
		}
		$style .= in_array( 'flip', $used, true ) ? ';--tab-n:' . $seen : ''; // Flip: as many lines as the table has columns in sight
		$kind   = array();
		for ( $c = 0; $c < $wide; $c++ ) {
			$list = array_map( static fn( string $screen ): string => 'no-' . $screen, (array) ( $cols[ $c ]['hide'] ?? array() ) );
			if ( ! empty( $opens[ $c ] ) ) {
				$list[] = 'is-fold';
			}
			// Under another column, or seen on no screen (the column the rows are grouped by): out of the line.
			if ( isset( $gone[ $c ] ) || 3 === count( array_intersect( array( 'no-computer', 'no-tablet', 'no-phone' ), $list ) ) ) {
				$list[] = 'is-gone';
			}
			if ( $c === $price ) {
				$list[] = 'is-cost';
			}
			if ( $c === $broad ) {
				$list[] = 'is-broad';
			}
			$kind[ $c ] = $list;
		}

		/* A cell: its class, its colours, and how many it takes the place of. */
		$open = static function ( string $tag, int $r, int $c, string $cell, bool $in_head = false ) use ( $paint, $cols, $owner, $painted, $kind, $photo, $price, $name, $lead, $gone, $when, $wide ): string {
			$col  = $cols[ $c ] ?? array();
			$how  = $painted( $r, $c );
			$list = array( array( 'center' => 'is-center', 'end' => 'is-end' )[ $how['align'] ?? $col['align'] ?? '' ] ?? '' );
			$css  = '';
			if ( '' === trim( $cell ) ) {
				$list[] = $in_head ? '' : 'is-empty';
			} else {
				$long = mb_strlen( Cells::plain( $cell ) );
				if ( $long > 60 && ! $in_head ) {
					$list[] = 'is-long';
				} elseif ( $long <= 12 ) {
					$list[] = 'is-short'; // a price, a time: on one line
				}
			}
			// A title as wide as the table shows also when its own column does not (the rows are grouped by the first one).
			$title = ! $in_head && $wide > 1 && 0 === $c && ( $owner[ $r ][ $c ][3] ?? 0 ) === $wide;
			$list  = array_merge( $list, $title ? array() : $kind[ $c ] );
			if ( ! $in_head ) {
				if ( Cells::is_price( $cell ) ) {
					$list[] = 'is-price';
				}
				if ( $c === $lead ) {
					$list[] = 'is-lead';
				}
				if ( $c === $when ) {
					$list[] = 'is-when';
				}
				if ( $c === $name ) {
					$list[] = 'is-name';
				} elseif ( $c === $price ) {
					$list[] = 'is-top';
				} elseif ( $c === $photo && Cells::is_picture( $cell ) ) {
					$list[] = 'is-photo';
				}
			}
			if ( ! empty( $col['star'] ) ) {
				$list[] = 'is-star';
			}
			$ink = $how['ink'] ?? ( isset( $how['bg'] ) ? self::ink_on( $how['bg'] ) : '' );
			if ( isset( $how['bg'] ) ) {
				$list[] = 'is-painted';
				$list[] = ( $paint[ $r . ',-1' ]['bg'] ?? '' ) === $how['bg'] ? 'is-dyed' : ''; // the colour of its whole row: a card takes it all over
				$css   .= '--cell:' . $how['bg'] . ';';
			}
			$css  .= '' !== $ink ? 'color:' . $ink . ';' : '';
			$css  .= ( $in_head || 0 === $r ) && ! empty( $col['width'] ) ? 'width:' . (int) $col['width'] . 'px;' : '';
			$mine  = $owner[ $r ][ $c ] ?? null;
			$attrs = '';
			if ( $mine ) {
				[ $or, $oc, $h, $w ] = $mine;
				if ( $c === $oc ) {
					$w     -= count( array_filter( range( $c, $c + $w - 1 ), static fn( int $x ): bool => isset( $gone[ $x ] ) ) ); // not over columns out of sight
					$attrs .= $w > 1 ? ' colspan="' . $w . '"' : '';
					$attrs .= $h > 1 && $r === $or ? ' rowspan="' . $h . '"' : '';
					$list[] = $r !== $or ? 'is-under' : ''; // seen when the rows change place
				} else {
					$list[] = 'is-covered'; // seen in Cards only
				}
			}
			$names = trim( implode( ' ', array_filter( $list ) ) );
			return '<' . $tag . $attrs . ( '' !== $names ? ' class="' . $names . '"' : '' ) . ( '' !== $css ? ' style="' . $css . '"' : '' ) . '>';
		};
		$text = static fn( int $r, int $c ): string => isset( $owner[ $r ][ $c ] ) ? $rows[ $owner[ $r ][ $c ][0] ][ $owner[ $r ][ $c ][1] ] : $rows[ $r ][ $c ];

		$out = '<table class="tsl-tab__table" role="table">';
		if ( '' !== $opts['caption'] ) {
			$out .= '<caption id="' . $id . '-c"' . ( $opts['caption_hide'] ? ' class="is-hidden"' : '' ) . '>' . str_replace( array( '[', ']' ), array( '&#91;', '&#93;' ), esc_html( $opts['caption'] ) ) . '</caption>';
		}
		if ( $head ) {
			$out .= '<thead role="rowgroup"><tr role="row">';
			foreach ( $head as $c => $cell ) {
				$mine = $owner[0][ $c ] ?? null;
				$hid  = $mine && $mine[1] !== $c;
				$out .= $open( 'th scope="' . ( $mine && $mine[3] > 1 ? 'colgroup' : 'col' ) . '" role="columnheader"', 0, $c, $hid ? '' : $cell, true );
				$out .= ! $hid && ! empty( $cols[ $c ]['star'] ) && '' !== ( $cols[ $c ]['badge'] ?? '' ) ? '<span class="tsl-tab__badge">' . str_replace( array( '[', ']' ), array( '&#91;', '&#93;' ), esc_html( $cols[ $c ]['badge'] ) ) . '</span>' : '';
				// A heading joined with the one before: its words again, for the layout where the headings are one under the other (Flip).
				$out .= ( $hid ? '<span class="tsl-tab__again">' . Cells::html( $rows[0][ $mine[1] ] ) . '</span>' : Cells::html( $cell ) ) . '</th>';
			}
			$out .= '</tr></thead>';
		}
		/* Menus to filter by: what each column has, and which of it each row has. */
		$picks = array();
		$has   = array();
		foreach ( $cols as $c => $col ) {
			if ( empty( $col['filter'] ) || $c >= $wide ) {
				continue;
			}
			$met = array();
			for ( $r = $top; $r < $bot; $r++ ) {
				if ( ( $owner[ $r ][0][3] ?? 0 ) === $wide && 1 === $owner[ $r ][0][2] ) {
					continue; // a title between the rows
				}
				foreach ( Cells::values( $text( $r, $c ) ) as $value ) {
					$key = mb_strtolower( $value );
					$met[ $key ] ??= array( count( $met ), $value );
					$has[ $r ][ $c ][] = $met[ $key ][0];
				}
			}
			if ( count( $met ) > 1 ) {
				$list        = array_values( $met );
				usort( $list, static fn( array $a, array $b ): int => Cells::compare( $a[1], $b[1] ) );
				$picks[ $c ] = $list;
			}
		}
		/* Words as labels: a column of a few words that come again (Adults, Children) shows each as a label with its own colour.
		   By itself, or always, or never (the setting of the column). */
		$pill  = array();
		for ( $c = 0; $c < $wide; $c++ ) {
			$want = $cols[ $c ]['labels'] ?? '';
			// Not the names, not the column that gives the groups, not a column an add-on shows or colours its own way
			// (show: a bar, a ribbon…; tone: colours by value).
			if ( 'no' === $want || $c === $name || ! empty( $cols[ $c ]['group'] ) || '' !== (string) ( $cols[ $c ]['show'] ?? '' ) || '' !== (string) ( $cols[ $c ]['tone'] ?? '' ) ) {
				continue;
			}
			$found = array();
			$cells = 0;
			$fit   = true;
			for ( $r = $top; $r < $bot && $fit && ( 'yes' === $want || count( $found ) <= 6 ); $r++ ) {
				$cell = trim( $text( $r, $c ) );
				if ( '' === $cell || ( ( $owner[ $r ][0][3] ?? 0 ) === $wide && $wide > 1 ) ) {
					continue; // nothing, or a title between the rows
				}
				$fit = mb_strlen( $cell ) <= 28 && ! preg_match( '~[*\[\]{}|:★☆✓✔✗✘✕\n]|^\W*\d~u', $cell ) && null === Cells::tidy( $cell ) && ! Cells::is_price( $cell );
				++$cells;
				$found[ mb_strtolower( $cell ) ] ??= count( $found );
			}
			$many = count( $found );
			// Words that come again: at least one twice, and not more than six (a short table counts too).
			if ( $fit && $many > 0 && ( 'yes' === $want || ( $cells >= 3 && $many <= 6 && $many < $cells && $many * 5 <= $cells * 3 ) ) ) {
				$pill[ $c ] = self::hues( array_keys( $found ) );
			}
		}
		$plans = in_array( 'pricing', $used, true );
		$times = in_array( 'timeline', $used, true ) && $when > -1;
		// Cards: the colour of the first column of labels is behind the picture.
		$tints = array_values( array_filter( array_keys( $pill ), static fn( int $c ): bool => ! isset( $gone[ $c ] ) ) )[0] ?? -1;
		$tones = $pill[ $tints ] ?? array();
		// No labels: the column visitors filter by, when it is a few words.
		$group = $photo > -1 ? array_search( true, array_map( static fn( array $x ): bool => ! empty( $x['group'] ), $cols ), true ) : false;
		if ( $tints < 0 && false !== $group ) { // or the one the cards are grouped by
			$found = array_values( array_unique( array_filter( array_map( static fn( string $x ): string => mb_strtolower( trim( $x ) ), array_column( $body, $group ) ) ) ) );
			$tints = count( $found ) <= 9 ? $group : -1;
			$tones = $tints > -1 ? self::hues( $found ) : array();
		}
		if ( $tints < 0 && $photo > -1 ) {
			foreach ( array_keys( $picks ) as $c ) {
				if ( ! isset( $gone[ $c ] ) && $c !== $name && ! in_array( $c, $prices, true ) && count( $picks[ $c ] ) <= 9 ) {
					$tints = $c;
					$tones = self::hues( array_values( array_unique( array_map( static fn( array $x ): string => mb_strtolower( trim( (string) $x[1] ) ), $picks[ $c ] ) ) ) );
					break;
				}
			}
		}
		// Cards: a few words that speak for themselves go on one line under the name, without their headings.
		$brief = false;
		if ( $photo > -1 && $name > -1 ) {
			$rest  = array_filter( range( 0, $wide - 1 ), static fn( int $c ): bool => ! in_array( $c, array( $photo, $name, $price ), true ) && ! isset( $gone[ $c ] ) && empty( $cols[ $c ]['group'] ) );
			$speak = static fn( string $x ): bool => '' === trim( $x ) || ( mb_strlen( $x ) <= 40 && preg_match( '~\p{L}{3}~u', $x ) && ! preg_match( '~[\[\]\n★☆✓✔✗✘✕@]~u', $x ) && ! Cells::is_price( $x ) );
			$brief = $rest && count( $rest ) <= 3;
			foreach ( $rest as $c ) {
				$col   = $cols[ $c ] ?? array();
				$brief = $brief && 'yes' !== ( $col['labels'] ?? '' ) && '' === (string) ( $col['show'] ?? '' ) && '' === (string) ( $col['tone'] ?? '' ) && ! array_filter( array_column( $body, $c ), static fn( string $x ): bool => ! $speak( $x ) );
			}
		}
		// Where the words of a row that stands out go: beside its name, or in the first column of words.
		$flagged = $times && $name === $when && $wide > $name + 1 ? $name + 1 : $name; // in Timeline never beside the date
		for ( $c = 0; $flagged < 0 && $c < $wide; $c++ ) {
			$flagged = isset( $gone[ $c ] ) || $c === $photo || ! empty( $cols[ $c ]['under'] ) ? -1 : $c;
		}
		$line  = static function ( int $r, string $names ) use ( $rows, $cols, $wide, $owner, $words, $open, $text, $name, $plans, $paint, $picks, $has, $subs, $pill, $lead, $flagged, $times, $when, $tints, $tones, $top, $opts ): string {
			$mine = $owner[ $r ][0] ?? null;
			$band = $wide > 1 && $mine && $mine[3] === $wide && 1 === $mine[2];
			$row  = $plans && $name > -1 ? Cells::plain( $text( $r, $name ) ) : '';
			$dye  = $paint[ $r . ',-1' ] ?? array(); // a whole row: in Fold it has room that no cell has
			$star = ! empty( $dye['star'] ) && ! $band; // a row that stands out
			$cls  = trim( $names . ( $band ? ' is-band' : '' ) . ( $star ? ' is-featured' : '' ) . ( isset( $dye['bg'] ) && ! $band ? ' is-dyed' : '' ) );
			$html = '<tr role="row"' . ( '' !== $cls ? ' class="' . $cls . '"' : '' );
			foreach ( $picks as $c => $list ) {
				$html .= ' data-f' . $c . '="' . implode( ' ', $has[ $r ][ $c ] ?? array() ) . '"';
			}
			$hue   = $tints > -1 && ! $band ? Cells::colour( $tones[ mb_strtolower( trim( $text( $r, $tints ) ) ) ] ?? '' ) : '';
			$css   = ( isset( $dye['bg'] ) ? '--row:' . $dye['bg'] . ';--row-ink:' . ( $dye['ink'] ?? self::ink_on( $dye['bg'] ) ) . ';' : '' ) . ( '' !== $hue ? '--tint:' . $hue : '' );
			$day   = $times && ! $band && ! empty( $opts['time_next'] ) ? Cells::day( $text( $r, $when ) ) : '';
			$html .= ( '' !== $day ? ' data-day="' . $day . '"' : '' ) . ( '' !== $css ? ' style="' . $css . '"' : '' ) . '>';
			if ( $band ) { // One cell as wide as the table: the title of the rows under it.
				return $html . $open( 'th scope="colgroup" role="rowheader"', $r, 0, $rows[ $r ][0] ) . '<span>' . Cells::html( $rows[ $r ][0] ) . '</span></th></tr>';
			}
			$say = static function ( int $c ) use ( $r, $text, $name, $cols, $pill, $plans, $times, $when, $top ): string {
				$cell = $text( $r, $c );
				// In two parts, one of them large, where a layout shows them so; the words are the same everywhere.
				$parts = $times && $c === $when ? Cells::when_parts( $cell ) : ( $plans && ( $r === $top || $r === $top + 1 ) && $c !== $name ? Cells::price_parts( $cell ) : '' );
				if ( '' !== $parts ) {
					return $c === $name ? $parts : (string) apply_filters( 'taselo_tables_cell_html', $parts, $cell, $cols[ $c ] ?? array() );
				}
				$hue  = $pill[ $c ][ mb_strtolower( trim( $cell ) ) ] ?? '';
				$html = '' !== $hue ? Cells::html( '{{' . $hue . '|' . trim( $cell ) . '}}' ) : Cells::html( $cell );
				/** An add-on shows a cell of a column its way (a bar, a circle…): it gets the cell as Taselo Tables writes it. */
				return $c === $name ? $html : (string) apply_filters( 'taselo_tables_cell_html', $html, $cell, $cols[ $c ] ?? array() );
			};
			$flag = $star && '' !== ( $dye['flag'] ?? '' ) ? ' <span class="tsl-tab__flag">' . esc_html( str_replace( array( '[', ']' ), '', $dye['flag'] ) ) . '</span>' : '';
			for ( $c = 0; $c < $wide; $c++ ) {
				$cell  = $text( $r, $c );
				$is    = $c === $name;
				$under = $c === $flagged ? $flag : '';
				foreach ( $subs[ $c ] ?? array() as $s ) {
					if ( '' === trim( $text( $r, $s ) ) || ( isset( $owner[ $r ][ $s ] ) && $owner[ $r ][ $s ][1] !== $s ) ) {
						continue; // empty, or joined with a cell before it: already said
					}
					// Its heading, for screen readers: the place where it stands in the table is out of sight.
					$heard  = '' !== ( $words[ $s ] ?? '' ) ? '<span class="tsl-tab__hidden">' . esc_html( str_replace( array( '[', ']' ), '', $words[ $s ] ) ) . ': </span>' : '';
					$under .= '<span class="tsl-tab__sub">' . $heard . $say( $s ) . '</span>';
				}
				// The name keeps the words of the price beside it, out of sight, so it leaves them just their room (List).
				$room  = $is && $lead > -1 && $lead !== $c ? Cells::plain( $text( $r, $lead ) ) : '';
				$html .= $open( $is ? 'th scope="row" role="rowheader"' . ( '' !== $room ? ' data-lead="' . esc_attr( str_replace( array( '[', ']' ), '', $room ) ) . '"' : '' ) : 'td role="cell"' . ( '' !== ( $words[ $c ] ?? '' ) ? ' data-label="' . esc_attr( str_replace( array( '[', ']' ), '', $words[ $c ] ) ) . '"' : '' ) . ( '' !== $row ? ' data-row="' . esc_attr( str_replace( array( '[', ']' ), '', $row ) ) . '"' : '' ), $r, $c, $cell )
					// A price that is not the first one says what it is, where its heading is not beside it (List).
					. '<span' . ( ! $is && $c !== $lead && '' !== ( $words[ $c ] ?? '' ) && Cells::is_price( $cell ) ? ' data-label="' . esc_attr( str_replace( array( '[', ']' ), '', $words[ $c ] ) ) . '"' : '' ) . '>' . $say( $c ) . $under . '</span>' . ( $is ? '</th>' : '</td>' );
			}
			return $html . '</tr>';
		};
		$out .= '<tbody role="rowgroup">';
		/** An add-on can draw only the first rows, and bring the others when they are asked for: menus still have them all. */
		$drawn = (int) apply_filters( 'taselo_tables_rows_drawn', 0, $data, $opts );
		for ( $r = $top; $r < ( $drawn > 0 ? min( $bot, $top + $drawn ) : $bot ); $r++ ) {
			$out .= $line( $r, trim( ( ( $r - $top ) % 2 ? 'is-odd' : '' ) . ( isset( $sums[ $r ] ) ? ' is-sum' : '' ) ) );
		}
		$out .= '</tbody>';
		if ( $bot < $tall ) {
			$out .= '<tfoot role="rowgroup">' . $line( $bot, '' ) . '</tfoot>';
		}
		$out .= '</table>';

		$tools = '';
		$safe  = static fn( string $say ): string => str_replace( array( '[', ']' ), '', $say ); // not a shortcode
		if ( $opts['search'] ) {
			$tools .= '<div class="tsl-tab__search"><input type="search" class="tsl-tab__field" placeholder="' . esc_attr__( 'Search the table', 'taselo-tables' ) . '" aria-label="' . esc_attr__( 'Search the table', 'taselo-tables' ) . '"></div>';
		}
		foreach ( $picks as $c => $list ) {
			/* translators: %d: the number of a column. */
			$label  = '' !== ( $words[ $c ] ?? '' ) ? $words[ $c ] : sprintf( __( 'Column %d', 'taselo-tables' ), $c + 1 );
			/* translators: %s: the heading of a column. The menu shows every row. */
			$tools .= '<div class="tsl-tab__filter"><select class="tsl-tab__field" data-col="' . $c . '" aria-label="' . esc_attr( $safe( $label ) ) . '"><option value="">' . esc_html( $safe( sprintf( __( '%s: all', 'taselo-tables' ), $label ) ) ) . '</option>';
			foreach ( $list as [ $n, $value ] ) {
				$tools .= '<option value="' . $n . '">' . esc_html( $safe( $value ) ) . '</option>';
			}
			$tools .= '</select></div>';
		}
		$sorts = $opts['sort'] && $head;
		if ( $sorts ) {
			// For the layouts with no headings to click.
			$tools .= '<div class="tsl-tab__order"><select class="tsl-tab__field" aria-label="' . esc_attr__( 'Order by', 'taselo-tables' ) . '"><option value="">' . esc_html__( 'Order by', 'taselo-tables' ) . '</option>';
			foreach ( $words as $c => $word ) {
				if ( '' !== $word ) {
					/* translators: %s: the heading of a column. */
					$tools .= '<option value="' . $c . ',1">' . esc_html( $safe( sprintf( __( '%s, ascending', 'taselo-tables' ), $word ) ) ) . '</option>'
						/* translators: %s: the heading of a column. */
						. '<option value="' . $c . ',-1">' . esc_html( $safe( sprintf( __( '%s, descending', 'taselo-tables' ), $word ) ) ) . '</option>';
				}
			}
			$tools .= '</select></div>';
		}
		$texts = array(
			/* translators: 1: first row shown, 2: last row shown, 3: how many rows there are. */
			'range' => __( '%1$d–%2$d of %3$d', 'taselo-tables' ),
			'more'  => __( 'Details', 'taselo-tables' ),
			/* translators: %d: how many rows were found. */
			'found' => __( 'Rows found: %d', 'taselo-tables' ),
			/* translators: %s: a word of the table, near the one searched. */
			'maybe' => __( 'Did you mean %s?', 'taselo-tables' ),
			'close' => __( 'Close', 'taselo-tables' ),
			'large' => __( 'See it large', 'taselo-tables' ),
			'back'  => __( 'Previous photo', 'taselo-tables' ),
			'next'  => __( 'Next photo', 'taselo-tables' ),
			'tabs'  => __( 'Groups', 'taselo-tables' ),
			'all'   => __( 'All', 'taselo-tables' ),
			'free'  => __( 'Free', 'taselo-tables' ), // among the prices, the lowest
		);
		/** An add-on tells its script about the table: data-… attributes, as words. */
		$more = '';
		foreach ( (array) apply_filters( 'taselo_tables_tab_attributes', array(), $cols, $opts ) as $key => $value ) {
			if ( is_string( $key ) && preg_match( '~^data-[a-z0-9-]{1,40}$~', $key ) && is_scalar( $value ) ) {
				$more .= ' ' . $key . '="' . esc_attr( (string) $value ) . '"';
			}
		}
		/** An add-on puts something of its own above or below the table, inside it (a chart of its numbers, for example). */
		$parts = (array) apply_filters( 'taselo_tables_parts', array( 'above' => '', 'below' => '' ), array_merge( $data, array( 'rows' => $rows ) ), $opts, $top, $bot );
		$above = is_string( $parts['above'] ?? null ) ? $parts['above'] : '';
		$below = is_string( $parts['below'] ?? null ) ? $parts['below'] : '';
		// The layouts here that become another where they do not fit (Layouts: 'narrow'), for tsl-tables.js. Only with
		// one layout for every screen: with a layout for each, each screen shows the one chosen for it.
		$reshape = ! empty( $opts['per_screen'] ) ? '' : implode( ' ', array_filter( array_unique( $used ), static fn( string $k ): bool => '' !== (string) ( Layouts::all()[ $k ]['narrow'] ?? '' ) ) );
		$html    = '<div class="tsl-tab' . $narrow . $tallest . '" id="' . $id . '" data-computer="' . esc_attr( $opts['layout'] ) . '" data-tablet="' . esc_attr( $opts['layout_tablet'] ) . '" data-phone="' . esc_attr( $opts['layout_phone'] ) . '" data-lines="' . esc_attr( $opts['lines'] ) . '" data-head="' . esc_attr( $opts['head'] ) . '" data-density="' . esc_attr( $opts['density'] ) . '"' . ( '' !== $reshape ? ' data-narrow="' . esc_attr( $reshape ) . '"' : '' )
			. ( $opts['stripes'] ? ' data-stripes=""' : '' ) . ( $opts['sticky'] && $head ? ' data-sticky=""' : '' ) . ( ! empty( $opts['firstcol'] ) ? ' data-firstcol=""' : '' ) . ( $name > -1 ? ' data-rowhead=""' : '' ) . ( $tiny ? ' data-tiny=""' : '' ) . ( $photo > -1 || $price > -1 ? ' data-top="" data-photo="' . esc_attr( $opts['card_photo'] ) . '"' : '' ) . ( $opts['star_first'] ? ' data-first=""' : '' ) . ( $photo > -1 && 'above' === $opts['card_photo'] ? ' data-tiles=""' . ( $brief ? ' data-brief=""' : '' ) : '' ) . ( $sorts ? ' data-sort=""' : '' ) . ( $opts['per_page'] ? ' data-per="' . (int) $opts['per_page'] . '"' : '' ) . ( ! empty( $opts['tabs'] ) ? ' data-tabs=""' : '' )
			. ( 'site' !== $scheme ? ' data-scheme="' . esc_attr( $scheme ) . '"' : '' ) . ( '' !== $bg ? ' data-ground=""' : '' ) . ( $opts['zoom'] ? ' data-zoom=""' : '' )
			. $more . ' data-words="' . esc_attr( (string) wp_json_encode( $texts ) ) . '" style="' . esc_attr( $style ) . '">'
			. $above
			. ( '' !== $tools ? '<div class="tsl-tab__tools" hidden>' . $tools . '</div>' : '' )
			. ( '' !== $tools || $opts['per_page'] ? '<span class="tsl-tab__hidden" role="status"></span>' : '' )
			. '<div class="tsl-tab__wrap"><div class="tsl-tab__box" role="region" ' . ( '' !== $opts['caption'] ? 'aria-labelledby="' . $id . '-c"' : 'aria-label="' . esc_attr( '' !== trim( $safe( (string) ( $opts['_name'] ?? '' ) ) ) ? $safe( (string) $opts['_name'] ) : __( 'Table', 'taselo-tables' ) ) . '"' ) . '>' . $out . '</div></div>'
			. ( '' !== trim( (string) ( $opts['note'] ?? '' ) ) ? '<p class="tsl-tab__note">' . str_replace( array( '[', ']' ), array( '&#91;', '&#93;' ), Cells::html( (string) $opts['note'] ) ) . '</p>' : '' )
			. '<p class="tsl-tab__none" hidden><span>' . esc_html__( 'Nothing found.', 'taselo-tables' ) . '</span> <button type="button">' . esc_html__( 'Show everything', 'taselo-tables' ) . '</button></p>'
			. ( $opts['print'] ? '<p class="tsl-tab__print" hidden><button type="button">' . esc_html__( 'Print', 'taselo-tables' ) . '</button></p>' : '' )
			. ( $opts['per_page'] ? '<div class="tsl-tab__pages" hidden><span></span><span><button type="button">' . esc_html__( 'Previous', 'taselo-tables' ) . '</button><button type="button">' . esc_html__( 'Next', 'taselo-tables' ) . '</button></span></div>' : '' )
			. $below
			. '</div>';
		/** The table as it is drawn: an add-on can read it, to bring only the scripts it needs. */
		return (string) apply_filters( 'taselo_tables_html', $html, $opts );
	}

	public function editor_data( string $collection ): array {
		return ( new Editor( $this ) )->data( $collection );
	}
}
