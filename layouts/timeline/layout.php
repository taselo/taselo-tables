<?php
/** Each row is a moment on a line: its day large beside the line, its name and the rest after it, the price at the end. @package Taselo\Tables */

defined( 'ABSPATH' ) || exit;

return array(
	'label'  => __( 'Timeline', 'taselo-tables' ),
	'family' => __( 'Reshaped', 'taselo-tables' ), // its group in the list of layouts
	'text'   => __( 'Each row becomes a moment on a line', 'taselo-tables' ),
	'looks'  => array( 'path', 'story', 'steps' ), // its quick styles (Plugin::looks)
);
