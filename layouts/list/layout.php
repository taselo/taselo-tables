<?php
/** Each row is a line of a list, as in the apps: the picture, the name with the rest under it, the price at the end. @package Taselo\Tables */

defined( 'ABSPATH' ) || exit;

return array(
	'label' => __( 'List', 'taselo-tables' ),
	'family' => __( 'Reshaped', 'taselo-tables' ), // its group in the list of layouts
	'text'  => __( 'Each row becomes a line of a list', 'taselo-tables' ),
	'looks' => array( 'line', 'booking', 'ink' ), // its quick styles (Plugin::looks)
);
