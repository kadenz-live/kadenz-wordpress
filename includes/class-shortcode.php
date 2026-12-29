<?php
/**
 * The [kadenz] shortcode.
 *
 * @package Kadenz
 */

namespace Kadenz\Embed;

defined( 'ABSPATH' ) || exit;

/**
 * For the classic editor, text widgets and theme editors that take shortcodes.
 */
class Shortcode {

	const TAG = 'kadenz';

	/**
	 * Adds the shortcode.
	 */
	public static function register() {
		add_shortcode( self::TAG, array( self::class, 'render' ) );
	}

	/**
	 * Renders [kadenz].
	 *
	 * @param array<string,string>|string $atts Attributes; an empty string without any.
	 * @return string
	 */
	public static function render( $atts ) {
		$defaults = array_fill_keys( array_merge( array( 'slug' ), Renderer::QUERIED ), '' );
		return Renderer::render( shortcode_atts( $defaults, $atts, self::TAG ) );
	}
}
