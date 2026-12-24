<?php
/** Each row is a card: the heading of the column beside each value. @package Taselo\Tables */

defined( 'ABSPATH' ) || exit;

return array(
	'label' => __( 'Cards', 'taselo-tables' ),
	'family' => __( 'Reshaped', 'taselo-tables' ), // its group in the list of layouts
	'text'  => __( 'Each row becomes a card', 'taselo-tables' ),
	'looks' => array( 'shop', 'labels', 'midnight' ), // its quick styles (Plugin::looks)
	// How it is filled, and its guide in the panel. at: where each step is (tsl-editor.js: guidePlace).
	'fill'  => __( 'One row for each card: the name first, then its details and a price.', 'taselo-tables' ),
	'guide' => array(
		array( 'at' => 'row:1', 'title' => __( 'One row, one card', 'taselo-tables' ), 'text' => __( 'Each row becomes a card. The first column is its title.', 'taselo-tables' ) ),
		array( 'at' => 'price', 'title' => __( 'The price', 'taselo-tables' ), 'text' => __( 'A column of prices is found by itself and shown large on the card. Write the currency too: £145.', 'taselo-tables' ) ),
		array( 'at' => 'tool:picture', 'title' => __( 'A picture on each card', 'taselo-tables' ), 'text' => __( 'Add a column, choose a cell in it, then Picture. One picture for each row.', 'taselo-tables' ) ),
		array( 'at' => 'preview', 'title' => __( 'See it', 'taselo-tables' ), 'text' => __( 'This is how visitors see it. The buttons at the top show it on a tablet and on a phone.', 'taselo-tables' ) ),
	),
	// What it shows in a table with nothing in it yet.
	'example' => array(
		'cols' => array( '', '', '', 'end' ),
		'rows' => array(
			array( __( 'Model', 'taselo-tables' ), __( 'Material', 'taselo-tables' ), __( 'Weight', 'taselo-tables' ), __( 'Price', 'taselo-tables' ) ),
			array( __( 'Aria', 'taselo-tables' ), __( 'Acetate', 'taselo-tables' ), '24 g', '£145' ),
			array( __( 'Brera', 'taselo-tables' ), __( 'Titanium', 'taselo-tables' ), '14 g', '£210' ),
			array( __( 'Como', 'taselo-tables' ), __( 'Steel', 'taselo-tables' ), '19 g', '£165' ),
			array( __( 'Duomo', 'taselo-tables' ), __( 'Acetate', 'taselo-tables' ), '27 g', '£155' ),
		),
	),
	// End of the guide.
);
