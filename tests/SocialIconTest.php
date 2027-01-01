<?php
/**
 * Tests of Kadenz as a service of the core block "Social Icons".
 *
 * @package Kadenz
 */

use Kadenz\Embed\Social_Icon;
use PHPUnit\Framework\TestCase;

class SocialIconTest extends TestCase {

	protected function setUp(): void {
		Kadenz_Test_State::reset();
	}

	public function test_adds_kadenz_and_keeps_the_other_services() {
		$other    = array(
			'share' => array(
				'name' => 'Share',
				'icon' => '<svg></svg>',
			),
		);
		$services = Social_Icon::add_service( $other );

		$this->assertSame( $other['share'], $services['share'] );
		$this->assertSame( 'Kadenz', $services['kadenz']['name'] );
		$this->assertStringContainsString( '<path d="' . Social_Icon::PATH . '">', $services['kadenz']['icon'] );
		$this->assertStringContainsString( 'aria-hidden="true"', $services['kadenz']['icon'] );
	}

	public function test_leaves_an_unexpected_value_alone() {
		$this->assertNull( Social_Icon::add_service( null ) );
	}

	public function test_the_editor_offers_the_same_drawing() {
		$script = file_get_contents( dirname( __DIR__ ) . '/blocks/social-icon/editor.js' );

		$this->assertStringContainsString( "'" . Social_Icon::PATH . "'", $script );
		$this->assertStringContainsString( "attributes: { service: '" . Social_Icon::SERVICE . "' }", $script );
	}

	public function test_offers_nothing_before_wordpress_69() {
		Kadenz_Test_State::$version = '6.8.3';
		Social_Icon::enqueue_editor();
		Social_Icon::register_style();

		$this->assertSame( array(), Kadenz_Test_State::$enqueued );
		$this->assertSame( array(), Kadenz_Test_State::$block_styles );
	}

	/**
	 * @dataProvider versions
	 */
	public function test_loads_script_and_style_since_wordpress_69( $version ) {
		Kadenz_Test_State::$version = $version;
		Social_Icon::enqueue_editor();
		Social_Icon::register_style();

		$this->assertContains( 'kadenz-social-icon-editor', Kadenz_Test_State::$enqueued );
		$this->assertFileExists( Kadenz_Test_State::$block_styles['core/social-links']['path'] );
	}

	public function versions() {
		return array( array( '6.9' ), array( '7.2' ) );
	}
}
