<?php
/** Each row is a moment on a line: its date beside the line, its name and the rest with it; on a phone, all on one side. @package Taselo\Tables */

defined( 'ABSPATH' ) || exit;

return array(
	'label'  => __( 'Timeline', 'taselo-tables' ),
	'family' => __( 'Reshaped', 'taselo-tables' ), // its group in the list of layouts
	'text'   => __( 'Each row becomes a moment on a line', 'taselo-tables' ),
	'looks'  => array( 'path', 'story', 'steps' ), // its quick styles (Plugin::looks)
	'css'    => array(
		'phone' => __DIR__ . '/timeline-phone.css',
		''      => __DIR__ . '/timeline.css',
	),
);
