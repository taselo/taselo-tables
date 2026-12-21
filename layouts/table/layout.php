<?php
/** The table as it is written. @package Taselo\Tables */

defined( 'ABSPATH' ) || exit;

return array(
	'label' => __( 'Table', 'taselo-tables' ),
	'family' => __( 'Classic', 'taselo-tables' ), // its group in the list of layouts
	'text'  => __( 'The table as you write it', 'taselo-tables' ),
	'looks' => array( 'clean', 'sheet', 'soft', 'dusk' ), // its quick styles (Plugin::looks)
	'narrow' => 'cards', // wider than its place on a screen: seen as Cards there (tsl-tables.js: reshape), with one layout for every screen only; Scroll keeps the table
);
