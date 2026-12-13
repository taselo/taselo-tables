<?php
/** Each row is a card: the heading of the column beside each value. @package Taselo\Tables */

defined( 'ABSPATH' ) || exit;

return array(
	'label' => __( 'Cards', 'taselo-tables' ),
	'family' => __( 'Reshaped', 'taselo-tables' ), // its group in the list of layouts
	'text'  => __( 'Each row becomes a card', 'taselo-tables' ),
	'looks' => array( 'shop', 'labels', 'midnight' ), // its quick styles (Plugin::looks)
);
