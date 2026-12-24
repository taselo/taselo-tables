<?php
/** The table as it is written. @package Taselo\Tables */

defined( 'ABSPATH' ) || exit;

return array(
	'label' => __( 'Table', 'taselo-tables' ),
	'family' => __( 'Classic', 'taselo-tables' ), // its group in the list of layouts
	'text'  => __( 'The table as you write it', 'taselo-tables' ),
	'style' => __( 'Plain', 'taselo-tables' ), // its name among the styles of this layout (Layouts: of)
	'looks' => array( 'clean', 'sheet', 'soft', 'dusk' ), // its quick styles (Plugin::looks)
	'narrow' => 'cards', // wider than its place on a screen: seen as Cards there (tsl-tables.js: reshape), with one layout for every screen only; the style Scroll keeps the table
	// How it is filled, and its guide in the panel. at: where each step is (tsl-editor.js: guidePlace).
	'fill'  => __( 'One row for each thing, one column for each detail.', 'taselo-tables' ),
	'guide' => array(
		array( 'at' => 'row:0', 'title' => __( 'The headings', 'taselo-tables' ), 'text' => __( 'The first row says what each column holds: the service, the time, the price.', 'taselo-tables' ) ),
		array( 'at' => 'cells', 'title' => __( 'Write yours', 'taselo-tables' ), 'text' => __( 'Write over the words of the example. Tab goes to the next cell, and after the last one adds a row.', 'taselo-tables' ) ),
		array( 'at' => 'control:col_align:price', 'title' => __( 'Prices at the end', 'taselo-tables' ), 'text' => __( 'Choose a column, then its place. Numbers and prices are easier to compare at the end.', 'taselo-tables' ) ),
		array( 'at' => 'preview', 'title' => __( 'See it', 'taselo-tables' ), 'text' => __( 'This is how visitors see it. The buttons at the top show it on a tablet and on a phone.', 'taselo-tables' ) ),
	),
	// What it shows in a table with nothing in it yet.
	'example' => array(
		'cols' => array( '', '', 'end', '' ),
		'rows' => array(
			array( __( 'Service', 'taselo-tables' ), __( 'Time', 'taselo-tables' ), __( 'Price', 'taselo-tables' ), __( 'Notes', 'taselo-tables' ) ),
			array( __( 'Cut and blow-dry', 'taselo-tables' ), '45 min', '£38', __( 'Long hair from £44', 'taselo-tables' ) ),
			array( __( 'Children’s cut', 'taselo-tables' ), '30 min', '£18', __( 'Under 12', 'taselo-tables' ) ),
			array( __( 'Colour, roots', 'taselo-tables' ), '90 min', '£52', __( 'Patch test 48 hours before', 'taselo-tables' ) ),
			array( __( 'Beard trim', 'taselo-tables' ), '20 min', '£14', '' ),
		),
	),
	// End of the guide.
);
