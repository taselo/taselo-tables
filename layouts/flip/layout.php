<?php
/** The headings go down the side and stay; each row is a column, and the columns go past sideways. @package Taselo\Tables */

defined( 'ABSPATH' ) || exit;

return array(
	'label' => __( 'Side by side', 'taselo-tables' ),
	'family' => __( 'Classic', 'taselo-tables' ), // its group in the list of layouts
	'text'  => __( 'Headings at the side, each row a column', 'taselo-tables' ),
	'style' => __( 'Each row', 'taselo-tables' ),
	'looks' => array( 'specs', 'slate', 'sand' ), // its quick styles (Plugin::looks)
	// Its drawing in the list of layouts (96 × 60): the headings one under the other, three rows beside them, one of them chosen.
	'art'   => '<g><rect x="4" y="14" width="14" height="3" rx="1.5" opacity=".4"/><rect x="4" y="28" width="14" height="3" rx="1.5" opacity=".4"/><rect x="4" y="38" width="14" height="3" rx="1.5" opacity=".4"/><rect x="4" y="48" width="14" height="3" rx="1.5" opacity=".4"/><rect x="24" y="4" width="21" height="52" rx="5" opacity=".3"/><rect x="48" y="4" width="21" height="52" rx="5"/><rect x="72" y="4" width="21" height="52" rx="5" opacity=".3"/></g>',
	// How it is filled, and its guide in the panel. at: where each step is (tsl-editor.js: guidePlace).
	'fill'  => __( 'One row for each thing: on the site each row becomes a column.', 'taselo-tables' ),
	'guide' => array(
		array( 'at' => 'row:0', 'title' => __( 'The details', 'taselo-tables' ), 'text' => __( 'The headings go down the side of the table on your site.', 'taselo-tables' ) ),
		array( 'at' => 'row:1', 'title' => __( 'One thing on each row', 'taselo-tables' ), 'text' => __( 'Each row you write becomes a column, beside the others.', 'taselo-tables' ) ),
		array( 'at' => 'cells', 'title' => __( 'Write yours', 'taselo-tables' ), 'text' => __( 'Write over the words of the example. Tab goes to the next cell, and after the last one adds a row.', 'taselo-tables' ) ),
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
		),
	),
	// End of the guide.
);
