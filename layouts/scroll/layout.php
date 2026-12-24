<?php
/** The table goes sideways under the finger; its first column stays. @package Taselo\Tables */

defined( 'ABSPATH' ) || exit;

return array(
	'label' => __( 'Table, first column in colour', 'taselo-tables' ),
	'of'    => 'table', // a style of that layout: chosen under it, not in the list of layouts
	'style' => __( 'First column in colour', 'taselo-tables' ),
	'text'  => __( 'The first column stays, in your colour, and the rest goes sideways', 'taselo-tables' ),
	'looks' => array( 'night', 'data', 'paper' ), // its quick styles (Plugin::looks)
	// How it is filled, and its guide in the panel. at: where each step is (tsl-editor.js: guidePlace).
	'fill'  => __( 'As a plain table, with many columns: the first one stays in sight.', 'taselo-tables' ),
	'guide' => array(
		array( 'at' => 'col:0', 'title' => __( 'The column that stays', 'taselo-tables' ), 'text' => __( 'Put the name here. It stays in sight while the other columns go past sideways.', 'taselo-tables' ) ),
		array( 'at' => 'tool:column', 'title' => __( 'As many columns as you need', 'taselo-tables' ), 'text' => __( 'This layout is made for wide tables: add a column for each detail.', 'taselo-tables' ) ),
		array( 'at' => 'cells', 'title' => __( 'Write yours', 'taselo-tables' ), 'text' => __( 'Write over the words of the example. Tab goes to the next cell, and after the last one adds a row.', 'taselo-tables' ) ),
		array( 'at' => 'preview', 'title' => __( 'See it', 'taselo-tables' ), 'text' => __( 'This is how visitors see it. The buttons at the top show it on a tablet and on a phone.', 'taselo-tables' ) ),
	),
	// What it shows in a table with nothing in it yet.
	'example' => array(
		'cols' => array( '', '', '', '', '', '', 'end' ),
		'rows' => array(
			array( __( 'Model', 'taselo-tables' ), __( 'Material', 'taselo-tables' ), __( 'Lens width', 'taselo-tables' ), __( 'Bridge', 'taselo-tables' ), __( 'Arms', 'taselo-tables' ), __( 'Weight', 'taselo-tables' ), __( 'Price', 'taselo-tables' ) ),
			array( __( 'Aria', 'taselo-tables' ), __( 'Acetate', 'taselo-tables' ), '50 mm', '19 mm', '145 mm', '24 g', '£145' ),
			array( __( 'Brera', 'taselo-tables' ), __( 'Titanium', 'taselo-tables' ), '52 mm', '18 mm', '145 mm', '14 g', '£210' ),
			array( __( 'Como', 'taselo-tables' ), __( 'Steel', 'taselo-tables' ), '49 mm', '21 mm', '140 mm', '19 g', '£165' ),
			array( __( 'Duomo', 'taselo-tables' ), __( 'Acetate', 'taselo-tables' ), '54 mm', '17 mm', '150 mm', '27 g', '£155' ),
		),
	),
	// End of the guide.
);
