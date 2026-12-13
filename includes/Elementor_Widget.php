<?php
/**
 * The "Taselo Tables" widget of Elementor: which table. How it looks is decided in its panel.
 *
 * @package Taselo\Tables
 */

namespace Taselo\Tables;

use Elementor\Controls_Manager;
use Elementor\Widget_Base;

defined( 'ABSPATH' ) || exit;

final class Elementor_Widget extends Widget_Base {

	public function get_name(): string {
		return 'taselo-tables';
	}

	public function get_title(): string {
		return 'Taselo Tables';
	}

	public function get_icon(): string {
		return 'eicon-table';
	}

	/** @return string[] */
	public function get_categories(): array {
		return array( 'taselo' );
	}

	/** @return string[] */
	public function get_keywords(): array {
		return array( 'taselo', 'table', 'tables', 'price list', 'size chart', 'data' );
	}

	/** @return string[] */
	public function get_script_depends(): array {
		return array( 'taselo-tables-view' );
	}

	/** @return string[] */
	public function get_style_depends(): array {
		return array( 'taselo-tables-base', 'taselo-tables-style' );
	}

	public function has_widget_inner_wrapper(): bool {
		return false;
	}

	/** Tables change in their own panel: the page must never keep an old copy. */
	protected function is_dynamic_content(): bool {
		return true;
	}

	protected function register_controls(): void {
		$this->start_controls_section( 'section_table', array( 'label' => __( 'Table', 'taselo-tables' ) ) );
		$this->add_control(
			'collection',
			array(
				'label'       => __( 'Table', 'taselo-tables' ),
				'type'        => Controls_Manager::SELECT2,
				'label_block' => true,
				'options'     => array( '' => __( 'Choose a table', 'taselo-tables' ) ) + Plugin::instance()->store()->collections(),
				'default'     => '',
			)
		);
		$this->add_control(
			'where',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => '<a href="' . esc_url( admin_url( 'admin.php?page=taselo-tables' ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'Write and change the tables in Taselo Tables', 'taselo-tables' ) . '</a>',
				'content_classes' => 'elementor-descriptor',
			)
		);
		$this->end_controls_section();
	}

	protected function render(): void {
		$id = (string) $this->get_settings_for_display( 'collection' );
		if ( '' !== $id ) {
			Plugin::instance()->show( array( 'collection' => $id ) );
		} elseif ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
			echo '<p class="tsl-empty">' . esc_html__( 'Choose a table in the options of the widget.', 'taselo-tables' ) . '</p>';
		}
	}

	/** What stays in the page without Elementor: a shortcode, so the table is still there. */
	public function render_plain_content(): void {
		$id = (string) $this->get_settings_for_display( 'collection' );
		echo '' !== $id ? '[taselo_tables collection="' . esc_attr( $id ) . '"]' : '';
	}
}
