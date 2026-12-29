<?php
/**
 * The kadenz/widget block.
 *
 * @package Kadenz
 */

namespace Kadenz\Embed;

defined( 'ABSPATH' ) || exit;

/**
 * Dynamic block; the HTML comes from the renderer.
 */
class Block {

	/**
	 * Registers the block and the translations of its editor script.
	 */
	public static function register() {
		$type = register_block_type(
			dirname( KADENZ_PLUGIN_FILE ) . '/blocks/kadenz',
			array( 'render_callback' => array( self::class, 'render' ) )
		);
		if ( ! $type ) {
			return;
		}
		foreach ( $type->editor_script_handles as $handle ) {
			wp_set_script_translations( $handle, 'kadenz', dirname( KADENZ_PLUGIN_FILE ) . '/languages' );
			wp_add_inline_script(
				$handle,
				'window.kadenzBlock = ' . wp_json_encode(
					array(
						'slug' => Options::all()['slug'],
						'mode' => Options::all()['mode'],
					)
				) . ';',
				'before'
			);
		}
	}

	/**
	 * Server side render of the block.
	 *
	 * @param array<string,mixed> $attributes Block attributes.
	 * @return string
	 */
	public static function render( $attributes ) {
		$html = Renderer::render( (array) $attributes );
		if ( '' === $html ) {
			return '';
		}
		return '<div ' . get_block_wrapper_attributes() . '>' . $html . '</div>';
	}
}
