<?php
/**
 * Tests of the plugin file and the block.
 *
 * @package Kadenz
 */

use Kadenz\Embed\Block;
use Kadenz\Embed\Pictures;
use PHPUnit\Framework\TestCase;

if ( ! function_exists( 'register_block_type' ) ) {
	function register_block_type( $path, $args ) {
		return (object) array(
			'path'                  => $path,
			'editor_script_handles' => array( 'kadenz-widget-editor-script' ),
		);
	}
	function wp_set_script_translations( $handle, $domain, $path ) {}
	function wp_add_inline_script( $handle, $code, $position ) {}
	function wp_json_encode( $value ) {
		return json_encode( $value );
	}
	function get_block_wrapper_attributes() {
		return 'class="wp-block-kadenz-widget"';
	}
}

class PluginTest extends TestCase {

	public function test_loading_the_plugin_hooks_every_part() {
		Kadenz_Test_State::reset();

		// The bootstrap has defined the constants already; only that warning is silenced.
		@require dirname( __DIR__ ) . '/kadenz.php'; // phpcs:ignore WordPress.PHP.NoSilencedErrors

		foreach ( array( 'init', 'admin_init', 'admin_menu', 'wp_enqueue_scripts', 'deactivate', Pictures::HOOK, 'update_option_kadenz_options', 'block_core_social_link_get_services', 'enqueue_block_editor_assets' ) as $hook ) {
			$this->assertArrayHasKey( $hook, Kadenz_Test_State::$actions, $hook );
		}
		foreach ( Kadenz_Test_State::$actions as $callbacks ) {
			foreach ( $callbacks as $callback ) {
				$this->assertIsCallable( $callback );
			}
		}
	}

	public function test_the_block_wraps_the_widget_and_stays_empty_without_one() {
		Kadenz_Test_State::reset();
		Kadenz_Test_State::$option = array(
			'mode'  => 'script',
			'click' => false,
		);
		require_once dirname( __DIR__ ) . '/includes/class-block.php';

		$this->assertStringStartsWith( '<div class="wp-block-kadenz-widget">', Block::render( array( 'slug' => 'my-band' ) ) );
		$this->assertSame( '', Block::render( array() ) );
	}

	public function test_updates_are_not_taken_from_the_directory() {
		$this->assertMatchesRegularExpression(
			'#^ \* Update URI:\s+https://github\.com/kadenz-live/kadenz-wordpress$#m',
			file_get_contents( dirname( __DIR__ ) . '/kadenz.php' )
		);
	}

	public function test_the_version_is_the_same_everywhere() {
		$root = dirname( __DIR__ ) . '/';

		foreach (
			array(
				'kadenz.php'                     => ' * Version:           ' . KADENZ_VERSION,
				'readme.txt'                     => 'Stable tag: ' . KADENZ_VERSION,
				'blocks/kadenz/block.json'       => '"version": "' . KADENZ_VERSION . '"',
				'blocks/kadenz/editor.asset.php' => "'" . KADENZ_VERSION . "'",
			) as $file => $expected
		) {
			$this->assertStringContainsString( $expected, file_get_contents( $root . $file ), $file );
		}
		$this->assertStringContainsString( "define( 'KADENZ_VERSION', '" . KADENZ_VERSION . "' );", file_get_contents( $root . 'kadenz.php' ) );
	}
}
