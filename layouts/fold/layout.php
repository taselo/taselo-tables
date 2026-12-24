<?php
/** Some columns stay; a touch on the row opens the others. @package Taselo\Tables */

defined( 'ABSPATH' ) || exit;

return array(
	'label' => __( 'List, rows that open', 'taselo-tables' ),
	'of'    => 'list', // a style of that layout: chosen under it, not in the list of layouts
	'style' => __( 'Rows that open', 'taselo-tables' ),
	'text'  => __( 'A touch on a row opens the rest', 'taselo-tables' ),
	'looks' => array( 'list', 'cafe', 'mint' ), // its quick styles (Plugin::looks)
	// How it is filled, and its guide in the panel. at: where each step is (tsl-editor.js: guidePlace).
	'fill'  => __( 'The first columns stay in sight; the others open with a touch.', 'taselo-tables' ),
	'guide' => array(
		array( 'at' => 'col:0', 'title' => __( 'What stays in sight', 'taselo-tables' ), 'text' => __( 'The first two columns: what visitors look for, and one detail.', 'taselo-tables' ) ),
		array( 'at' => 'col:2', 'title' => __( 'What opens', 'taselo-tables' ), 'text' => __( 'The columns after them open under the row, with a touch. Long texts are at home here.', 'taselo-tables' ) ),
		array( 'at' => 'control:keep', 'title' => __( 'How many columns stay', 'taselo-tables' ), 'text' => __( 'Choose here how many columns stay in sight.', 'taselo-tables' ) ),
		array( 'at' => 'preview', 'title' => __( 'See it', 'taselo-tables' ), 'text' => __( 'This is how visitors see it. The buttons at the top show it on a tablet and on a phone.', 'taselo-tables' ) ),
	),
	// What it shows in a table with nothing in it yet.
	'example' => array(
		'cols' => array( '', 'end', '', '', '' ),
		'rows' => array(
			array( __( 'Course', 'taselo-tables' ), __( 'Price', 'taselo-tables' ), __( 'Starts', 'taselo-tables' ), __( 'Teacher', 'taselo-tables' ), __( 'What you learn', 'taselo-tables' ) ),
			array( __( 'Pottery for beginners', 'taselo-tables' ), '£120', __( '6 March', 'taselo-tables' ), __( 'Anna', 'taselo-tables' ), __( 'Your first bowls and cups, from the clay to the glaze.', 'taselo-tables' ) ),
			array( __( 'Bread at home', 'taselo-tables' ), '£65', __( '14 March', 'taselo-tables' ), __( 'Marco', 'taselo-tables' ), __( 'Sourdough from the starter to the oven, to take home.', 'taselo-tables' ) ),
			array( __( 'Watercolour', 'taselo-tables' ), '£90', __( '2 April', 'taselo-tables' ), __( 'Lucy', 'taselo-tables' ), __( 'Light, water and paper: a landscape in four lessons.', 'taselo-tables' ) ),
		),
	),
	// End of the guide.
);
