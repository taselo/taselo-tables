<?php
/** Each row is a moment on a line: its day large beside the line, its name and the rest after it, the price at the end. @package Taselo\Tables */

defined( 'ABSPATH' ) || exit;

return array(
	'label'  => __( 'Timeline', 'taselo-tables' ),
	'family' => __( 'Reshaped', 'taselo-tables' ), // its group in the list of layouts
	'text'   => __( 'Each row becomes a moment on a line', 'taselo-tables' ),
	'looks'  => array( 'path', 'story', 'steps' ), // its quick styles (Plugin::looks)
	// How it is filled, and its guide in the panel. at: where each step is (tsl-editor.js: guidePlace).
	'fill'  => __( 'One row for each moment: its date, its name, a few words.', 'taselo-tables' ),
	'guide' => array(
		array( 'at' => 'when', 'title' => __( 'The date', 'taselo-tables' ), 'text' => __( 'A day, a year or an hour: 6 March 2027, 1998, 18:30. It goes beside the line.', 'taselo-tables' ) ),
		array( 'at' => 'col:1', 'title' => __( 'What happens', 'taselo-tables' ), 'text' => __( 'The column after the date is the title, then come the details.', 'taselo-tables' ) ),
		array( 'at' => 'row:1', 'title' => __( 'In their order', 'taselo-tables' ), 'text' => __( 'The moments show in the order of the rows. Drag the number of a row to move it.', 'taselo-tables' ) ),
		array( 'at' => 'control:time_next', 'title' => __( 'The next one stands out', 'taselo-tables' ), 'text' => __( 'With dates to come, the nearest one can stand out by itself.', 'taselo-tables' ) ),
		array( 'at' => 'preview', 'title' => __( 'See it', 'taselo-tables' ), 'text' => __( 'This is how visitors see it. The buttons at the top show it on a tablet and on a phone.', 'taselo-tables' ) ),
	),
	// What it shows in a table with nothing in it yet.
	'example' => array(
		'cols' => array( '', '', '', 'end' ),
		'rows' => array(
			array( __( 'Date', 'taselo-tables' ), __( 'Event', 'taselo-tables' ), __( 'Details', 'taselo-tables' ), __( 'Price', 'taselo-tables' ) ),
			array( __( '6 March 2027', 'taselo-tables' ), __( 'Spring colour workshop', 'taselo-tables' ), __( 'Two hours, every product included', 'taselo-tables' ), '£25' ),
			array( __( '20 March 2027', 'taselo-tables' ), __( 'Bridal hair open day', 'taselo-tables' ), __( 'Try a style with our team', 'taselo-tables' ), __( 'Free', 'taselo-tables' ) ),
			array( __( '10 April 2027', 'taselo-tables' ), __( 'Cutting course', 'taselo-tables' ), __( 'For hairdressers, with a certificate', 'taselo-tables' ), '£180' ),
			array( __( '8 May 2027', 'taselo-tables' ), __( 'Summer party', 'taselo-tables' ), __( 'Music and drinks in the garden', 'taselo-tables' ), __( 'Free', 'taselo-tables' ) ),
		),
	),
	// End of the guide.
);
