<?php
/** Each column is a plan, in a card of its own; on a phone the plans are one under the other. @package Taselo\Tables */

defined( 'ABSPATH' ) || exit;

return array(
	'label' => __( 'Pricing', 'taselo-tables' ),
	'family' => __( 'Reshaped', 'taselo-tables' ), // its group in the list of layouts
	'text'  => __( 'Each column becomes a plan', 'taselo-tables' ),
	'looks' => array( 'plans', 'bold', 'minimal' ), // its quick styles (Plugin::looks)
	'css'   => array(
		'phone' => __DIR__ . '/pricing-phone.css',
		''      => __DIR__ . '/pricing.css',
	),
	// How it is filled, and its guide in the panel. at: where each step is (tsl-editor.js: guidePlace).
	'fill'  => __( 'One column for each plan, one row for each thing it includes.', 'taselo-tables' ),
	'guide' => array(
		array( 'at' => 'row:0', 'title' => __( 'The plans', 'taselo-tables' ), 'text' => __( 'Their names go in the first row, one for each column.', 'taselo-tables' ) ),
		array( 'at' => 'row:1', 'title' => __( 'The prices', 'taselo-tables' ), 'text' => __( 'Under each name, its price: it shows large.', 'taselo-tables' ) ),
		array( 'at' => 'col:0', 'title' => __( 'What they include', 'taselo-tables' ), 'text' => __( 'The first column says what each row is about. A :check: or a :cross: is a tick or a cross.', 'taselo-tables' ) ),
		array( 'at' => 'control:col_star', 'title' => __( 'The plan you suggest', 'taselo-tables' ), 'text' => __( 'Choose its column in the table, then turn this on: that plan stands out.', 'taselo-tables' ) ),
		array( 'at' => 'preview', 'title' => __( 'See it', 'taselo-tables' ), 'text' => __( 'This is how visitors see it. The buttons at the top show it on a tablet and on a phone.', 'taselo-tables' ) ),
	),
	// What it shows in a table with nothing in it yet.
	'example' => array(
		'cols' => array( '', '', array( 'star' => true, 'badge' => __( 'Best value', 'taselo-tables' ) ), '' ),
		'rows' => array(
			array( '', __( 'One class', 'taselo-tables' ), __( 'Ten classes', 'taselo-tables' ), __( 'Every month', 'taselo-tables' ) ),
			array( __( 'Price', 'taselo-tables' ), '£12', '£95', '£59' ),
			array( __( 'Classes', 'taselo-tables' ), '1', '10', __( 'No limit', 'taselo-tables' ) ),
			array( __( 'Valid', 'taselo-tables' ), __( '1 day', 'taselo-tables' ), __( '6 months', 'taselo-tables' ), __( '1 month', 'taselo-tables' ) ),
			array( __( 'Mat included', 'taselo-tables' ), __( ':check:', 'taselo-tables' ), __( ':check:', 'taselo-tables' ), __( ':check:', 'taselo-tables' ) ),
			array( __( 'Bring a friend', 'taselo-tables' ), __( ':cross:', 'taselo-tables' ), __( ':cross:', 'taselo-tables' ), __( ':check:', 'taselo-tables' ) ),
		),
	),
	// End of the guide.
);
