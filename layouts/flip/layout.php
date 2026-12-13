<?php
/** The headings go down the side and stay; each row is a column, and the columns go past sideways. @package Taselo\Tables */

defined( 'ABSPATH' ) || exit;

return array(
	'label' => __( 'Flip', 'taselo-tables' ),
	'family' => __( 'Classic', 'taselo-tables' ), // its group in the list of layouts
	'text'  => __( 'Headings at the side, each row a column', 'taselo-tables' ),
	'looks' => array( 'specs', 'slate', 'sand' ), // its quick styles (Plugin::looks)
	// Its drawing in the list of layouts (96 × 60): the headings one under the other, two rows beside them.
	'art'   => '<g><rect x="4" y="6" width="24" height="13" rx="2"/><rect x="4" y="23.5" width="24" height="13" rx="2"/><rect x="4" y="41" width="24" height="13" rx="2"/><g opacity=".45"><rect x="32" y="6" width="28" height="48" rx="2"/><rect x="64" y="6" width="28" height="48" rx="2"/></g></g>',
);
