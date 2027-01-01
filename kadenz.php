<?php
/**
 * Plugin Name:       Kadenz
 * Description:       Show your Kadenz dates, open slots or profile card on your WordPress site.
 * Version:           0.1.1
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Author:            Kadenz
 * Author URI:        https://kadenz.live
 * Update URI:        https://github.com/kadenz-live/kadenz-wordpress
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/old-licenses/gpl-2.0.html
 * Text Domain:       kadenz
 * Domain Path:       /languages
 *
 * @package Kadenz
 */

defined( 'ABSPATH' ) || exit;

define( 'KADENZ_VERSION', '0.1.1' );
define( 'KADENZ_PLUGIN_FILE', __FILE__ );

require_once __DIR__ . '/includes/class-options.php';
require_once __DIR__ . '/includes/class-fragment.php';
require_once __DIR__ . '/includes/class-fetcher.php';
require_once __DIR__ . '/includes/class-pictures.php';
require_once __DIR__ . '/includes/class-renderer.php';
require_once __DIR__ . '/includes/class-shortcode.php';
require_once __DIR__ . '/includes/class-block.php';
require_once __DIR__ . '/includes/class-social-icon.php';
require_once __DIR__ . '/includes/class-settings-page.php';
require_once __DIR__ . '/includes/class-privacy.php';

add_action(
	'init',
	static function () {
		load_plugin_textdomain( 'kadenz', false, dirname( plugin_basename( KADENZ_PLUGIN_FILE ) ) . '/languages' );
	},
	5
);
add_action( 'init', array( \Kadenz\Embed\Renderer::class, 'register_assets' ) );
add_action( 'wp_enqueue_scripts', array( \Kadenz\Embed\Renderer::class, 'enqueue_early' ) );
add_action( \Kadenz\Embed\Pictures::HOOK, array( \Kadenz\Embed\Pictures::class, 'sweep' ) );
// Settings that no longer use copies remove them at once.
add_action( 'update_option_' . \Kadenz\Embed\Options::OPTION, array( \Kadenz\Embed\Pictures::class, 'sweep' ), 10, 0 );
// Nothing would delete the copies while the plugin is off.
register_deactivation_hook( __FILE__, array( \Kadenz\Embed\Pictures::class, 'deactivate' ) );
add_action( 'init', array( \Kadenz\Embed\Shortcode::class, 'register' ) );
add_action( 'init', array( \Kadenz\Embed\Block::class, 'register' ) );
add_filter( 'block_core_social_link_get_services', array( \Kadenz\Embed\Social_Icon::class, 'add_service' ) );
add_action( 'init', array( \Kadenz\Embed\Social_Icon::class, 'register_style' ) );
add_action( 'enqueue_block_editor_assets', array( \Kadenz\Embed\Social_Icon::class, 'enqueue_editor' ) );
add_action( 'admin_init', array( \Kadenz\Embed\Settings_Page::class, 'register_settings' ) );
add_action( 'admin_menu', array( \Kadenz\Embed\Settings_Page::class, 'register_menu' ) );
add_action( 'admin_init', array( \Kadenz\Embed\Privacy::class, 'register' ) );
