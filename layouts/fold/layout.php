<?php
/** Some columns stay; a touch on the row opens the others. @package Taselo\Tables */

defined( 'ABSPATH' ) || exit;

return array(
	'label' => __( 'Fold', 'taselo-tables' ),
	'family' => __( 'Reshaped', 'taselo-tables' ), // its group in the list of layouts
	'text'  => __( 'A touch on a row opens the rest', 'taselo-tables' ),
	'looks' => array( 'list', 'cafe', 'mint' ), // its quick styles (Plugin::looks)
);
