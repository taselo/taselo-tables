<?php
/** The headings go down the side and stay; each row is a column, and the columns go past sideways. @package Taselo\Tables */

defined( 'ABSPATH' ) || exit;

return array(
	'label' => __( 'Flip', 'taselo-tables' ),
	'family' => __( 'Classic', 'taselo-tables' ), // its group in the list of layouts
	'text'  => __( 'Headings at the side, each row a column', 'taselo-tables' ),
	'looks' => array( 'specs', 'slate', 'sand' ), // its quick styles (Plugin::looks)
	// Its drawing in the list of layouts (96 × 60): the headings one under the other, three rows beside them, one of them chosen.
	'art'   => '<g><rect x="4" y="14" width="14" height="3" rx="1.5" opacity=".4"/><rect x="4" y="28" width="14" height="3" rx="1.5" opacity=".4"/><rect x="4" y="38" width="14" height="3" rx="1.5" opacity=".4"/><rect x="4" y="48" width="14" height="3" rx="1.5" opacity=".4"/><rect x="24" y="4" width="21" height="52" rx="5" opacity=".3"/><rect x="48" y="4" width="21" height="52" rx="5"/><rect x="72" y="4" width="21" height="52" rx="5" opacity=".3"/></g>',
);
