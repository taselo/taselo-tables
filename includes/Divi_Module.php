<?php
/**
 * The "Taselo Tables" module of Divi: which table. The visual builder shows it drawn by the server, as the page does.
 *
 * @package Taselo\Tables
 */

namespace Taselo\Tables;

defined( 'ABSPATH' ) || exit;

final class Divi_Module extends \ET_Builder_Module {

	public $slug       = 'taselo_tables_module'; // not taselo_tables: that is our shortcode
	public $vb_support = 'partial';

	public $module_credits = array(
		'module_uri' => 'https://taselo.com/tables',
		'author'     => 'Taselo',
		'author_uri' => 'https://taselo.com',
	);

	public function init(): void {
		$this->name                   = 'Taselo Tables';
		$this->plural                 = 'Taselo Tables';
		$this->main_css_element       = '%%order_class%%';
		$this->settings_modal_toggles = array( 'general' => array( 'toggles' => array( 'tsl_table' => __( 'Table', 'taselo-tables' ) ) ) );
		// The table has its own fonts and colours: Divi keeps its spacing, size and animation.
		$this->advanced_fields = array_fill_keys( array( 'fonts', 'text', 'button', 'borders', 'box_shadow', 'filters', 'background', 'link_options' ), false );
	}

	/** @return array<string, array<string, mixed>> */
	public function get_fields(): array {
		return array(
			'collection' => array(
				'label'           => __( 'Table', 'taselo-tables' ),
				'type'            => 'select',
				'option_category' => 'basic_option',
				'options'         => array( '' => __( 'Choose a table', 'taselo-tables' ) ) + Builders::tables(),
				'default'         => '',
				'toggle_slug'     => 'tsl_table',
				'description'     => Builders::where(),
			),
		);
	}

	/**
	 * @param array<string, mixed> $attrs
	 * @param string|null          $content
	 * @param string               $render_slug
	 */
	public function render( $attrs, $content, $render_slug ): string {
		return Builders::html( (array) $this->props );
	}
}
