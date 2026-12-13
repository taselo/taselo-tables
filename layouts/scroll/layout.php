<?php
/** The table goes sideways under the finger; its first column stays. @package Taselo\Tables */

defined( 'ABSPATH' ) || exit;

return array(
	'label' => __( 'Scroll', 'taselo-tables' ),
	'family' => __( 'Classic', 'taselo-tables' ), // its group in the list of layouts
	'text'  => __( 'Sideways, the first column stays', 'taselo-tables' ),
	'looks' => array( 'night', 'data', 'paper' ), // its quick styles (Plugin::looks)
);
