<?php
/**
 * Tests of uninstall.php.
 *
 * @package Kadenz
 */

use Kadenz\Embed\Pictures;
use PHPUnit\Framework\TestCase;

if ( ! function_exists( 'is_multisite' ) ) {
	function is_multisite() {
		return false;
	}
}

/**
 * Records the queries.
 */
class Kadenz_Test_Wpdb {
	public $options = 'wp_options';
	public $queries = array();

	public function esc_like( $text ) {
		return addcslashes( $text, '_%\\' );
	}

	public function prepare( $query, ...$args ) {
		return vsprintf( str_replace( '%s', "'%s'", $query ), $args );
	}

	public function query( $query ) {
		$this->queries[] = $query;
	}
}

class UninstallTest extends TestCase {

	public function test_removes_settings_copies_task_and_cached_answers() {
		Kadenz_Test_State::reset();
		Kadenz_Test_State::$option                      = array( 'slug' => 'my-band' );
		Kadenz_Test_State::$options[ Pictures::OPTION ] = array();
		Kadenz_Test_State::$scheduled[ Pictures::HOOK ] = 1;
		mkdir( Kadenz_Test_State::$uploads . '/kadenz-pictures', 0777, true );
		file_put_contents( Kadenz_Test_State::$uploads . '/kadenz-pictures/a.png', 'x' );
		$GLOBALS['wpdb'] = new Kadenz_Test_Wpdb();

		defined( 'WP_UNINSTALL_PLUGIN' ) || define( 'WP_UNINSTALL_PLUGIN', true );
		require dirname( __DIR__ ) . '/uninstall.php';

		$this->assertSame( array(), Kadenz_Test_State::$option );
		$this->assertSame( array(), Kadenz_Test_State::$options );
		$this->assertSame( array(), Kadenz_Test_State::$scheduled );
		$this->assertDirectoryDoesNotExist( Kadenz_Test_State::$uploads . '/kadenz-pictures' );
		$this->assertStringContainsString( '\_transient\_kadenz\_%', $GLOBALS['wpdb']->queries[0] );
		$this->assertStringContainsString( '\_transient\_timeout\_kadenz\_%', $GLOBALS['wpdb']->queries[0] );
	}
}
