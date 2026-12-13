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
);
