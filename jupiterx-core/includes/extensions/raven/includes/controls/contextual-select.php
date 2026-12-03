<?php
namespace JupiterX_Core\Raven\Controls;

use Elementor\Control_Select;

defined( 'ABSPATH' ) || die();

/**
 * A select whose option labels follow another setting of the same element or
 * repeater item. The values and the saved setting stay the same, only the
 * wording changes, e.g. Direction reads Down / Up for vertical scroll and
 * Right / Left for horizontal scroll.
 *
 * $repeater->add_control(
 *  'layer_direction',
 *   [
 *    'type' => 'raven_contextual_select',
 *    'options' => [ '1' => 'Forward', '-1' => 'Backward' ],
 *    'context_setting' => 'layer_motion',
 *    'context_options' => [
 *     'scroll' => [ '1' => 'Down', '-1' => 'Up' ],
 *    ],
 *   ]
 * );
 *
 * `options` is used when the other setting has no labels of its own.
 */
class Contextual_Select extends Control_Select {

	public function get_type() {
		return 'raven_contextual_select';
	}

	protected function get_default_settings() {
		return parent::get_default_settings() + [
			'context_setting' => '',
			'context_options' => [],
		];
	}
}
