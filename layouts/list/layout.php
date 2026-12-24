<?php
/** Each row is a line of a list, as in the apps: the picture, the name with the rest under it, the price at the end. @package Taselo\Tables */

defined( 'ABSPATH' ) || exit;

return array(
	'label' => __( 'List', 'taselo-tables' ),
	'family' => __( 'Reshaped', 'taselo-tables' ), // its group in the list of layouts
	'text'  => __( 'Each row becomes a line of a list', 'taselo-tables' ),
	'style' => __( 'All in sight', 'taselo-tables' ),
	'looks' => array( 'line', 'booking', 'ink' ), // its quick styles (Plugin::looks)
	// How it is filled, and its guide in the panel. at: where each step is (tsl-editor.js: guidePlace).
	'fill'  => __( 'One row for each line: the name, a detail or two, the price.', 'taselo-tables' ),
	'guide' => array(
		array( 'at' => 'col:0', 'title' => __( 'The name', 'taselo-tables' ), 'text' => __( 'The first column is the name, in bold. The other columns go under it.', 'taselo-tables' ) ),
		array( 'at' => 'price', 'title' => __( 'The price at the end', 'taselo-tables' ), 'text' => __( 'A column of prices goes by itself to the end of the line. Write the currency too: £38.', 'taselo-tables' ) ),
		array( 'at' => 'tool:picture', 'title' => __( 'A picture at the start', 'taselo-tables' ), 'text' => __( 'If you like: add a column, choose a cell in it, then Picture.', 'taselo-tables' ) ),
		array( 'at' => 'preview', 'title' => __( 'See it', 'taselo-tables' ), 'text' => __( 'This is how visitors see it. The buttons at the top show it on a tablet and on a phone.', 'taselo-tables' ) ),
	),
	// What it shows in a table with nothing in it yet.
	'example' => array(
		'cols' => array( '', '', '', 'end' ),
		'rows' => array(
			array( __( 'Service', 'taselo-tables' ), __( 'Details', 'taselo-tables' ), __( 'Time', 'taselo-tables' ), __( 'Price', 'taselo-tables' ) ),
			array( __( 'Cut and blow-dry', 'taselo-tables' ), __( 'Wash and finish included', 'taselo-tables' ), '45 min', '£38' ),
			array( __( 'Children’s cut', 'taselo-tables' ), __( 'Under 12', 'taselo-tables' ), '30 min', '£18' ),
			array( __( 'Colour, roots', 'taselo-tables' ), __( 'Patch test 48 hours before', 'taselo-tables' ), '90 min', '£52' ),
			array( __( 'Beard trim', 'taselo-tables' ), __( 'Hot towel included', 'taselo-tables' ), '20 min', '£14' ),
		),
	),
	// End of the guide.
);
