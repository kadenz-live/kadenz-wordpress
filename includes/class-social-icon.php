<?php
/**
 * Kadenz as a service of the core block "Social Icons".
 *
 * @package Kadenz
 */

namespace Kadenz\Embed;

defined( 'ABSPATH' ) || exit;

/**
 * Adds the service. The icon is printed into the page, so visitors' browsers
 * contact Kadenz only when they follow the link.
 */
class Social_Icon {

	const SERVICE = 'kadenz';

	/**
	 * First version whose block accepts further services. An older one would
	 * print its icon for sharing instead.
	 */
	const SINCE = '6.9';

	/**
	 * The drawing on a grid of 24. The editor script holds the same one.
	 */
	const PATH = 'M3.75 8.25a2.25 2.25 0 1 0 4.5 0a2.25 2.25 0 1 0-4.5 0zM3.75 15.75a2.25 2.25 0 1 0 4.5 0a2.25 2.25 0 1 0-4.5 0zM10.5 1.5H12v21h-1.5zM15 1.5h4.5v21H15z';

	/**
	 * Adds Kadenz to the services the block can print.
	 *
	 * @param mixed $services Services by name, each with "name" and "icon".
	 * @return mixed
	 */
	public static function add_service( $services ) {
		if ( ! is_array( $services ) ) {
			return $services;
		}
		$services[ self::SERVICE ] = array(
			'name' => 'Kadenz',
			'icon' => '<svg width="24" height="24" viewBox="0 0 24 24" version="1.1" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false"><path d="' . self::PATH . '"></path></svg>',
		);
		return $services;
	}

	/**
	 * Offers the icon in the editor.
	 */
	public static function enqueue_editor() {
		if ( ! self::supported() ) {
			return;
		}
		wp_enqueue_script(
			'kadenz-social-icon-editor',
			plugins_url( 'blocks/social-icon/editor.js', KADENZ_PLUGIN_FILE ),
			array( 'wp-blocks', 'wp-element', 'wp-primitives' ),
			KADENZ_VERSION,
			true
		);
	}

	/**
	 * Colours for the styles with a filled shape. "Logos only" needs none: the
	 * icon then has the colour of the text around it, on any ground.
	 */
	public static function register_style() {
		if ( ! self::supported() ) {
			return;
		}
		wp_enqueue_block_style(
			'core/social-links',
			array(
				'handle' => 'kadenz-social-icon',
				'src'    => plugins_url( 'assets/social-icon.css', KADENZ_PLUGIN_FILE ),
				'path'   => dirname( KADENZ_PLUGIN_FILE ) . '/assets/social-icon.css',
				'ver'    => KADENZ_VERSION,
			)
		);
	}

	/**
	 * Whether this WordPress can print further services.
	 *
	 * @return bool
	 */
	private static function supported() {
		return version_compare( get_bloginfo( 'version' ), self::SINCE, '>=' );
	}
}
