<?php
/**
 * The "Taselo Tables" element of Bricks: which table. The builder shows it drawn by the server, as the page does.
 *
 * @package Taselo\Tables
 */

namespace Taselo\Tables;

defined( 'ABSPATH' ) || exit;

final class Bricks_Element extends \Bricks\Element {

	public $category = 'general';
	public $name     = 'taselo-tables';
	public $icon     = 'ti-layout-grid3';

	public function get_label() {
		return 'Taselo Tables';
	}

	/** @return string[] */
	public function get_keywords() {
		return array( 'taselo', 'table', 'tables', 'price list', 'size chart', 'data' );
	}

	public function set_controls() {
		$this->controls['collection'] = array(
			'tab'         => 'content',
			'label'       => __( 'Table', 'taselo-tables' ),
			'type'        => 'select',
			'options'     => Builders::tables(),
			'placeholder' => __( 'Choose a table', 'taselo-tables' ),
			'searchable'  => true,
		);
		$this->controls['tsl_where'] = array(
			'tab'     => 'content',
			'type'    => 'info',
			'content' => Builders::where(),
		);
	}

	public function render() {
		$settings = (array) $this->settings;
		echo wp_kses( '<div ' . $this->render_attributes( '_root' ) . '>', array( 'div' => array( 'class' => true, 'id' => true, 'style' => true, 'data-*' => true ) ) );
		if ( '' !== (string) ( $settings['collection'] ?? '' ) ) {
			Plugin::instance()->show( array( 'collection' => sanitize_key( (string) $settings['collection'] ) ) );
		} else {
			echo wp_kses_post( Builders::html( $settings ) );
		}
		echo '</div>';
	}
}
