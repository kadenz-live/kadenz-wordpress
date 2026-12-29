<?php
/**
 * Tests of the [kadenz] shortcode.
 *
 * @package Kadenz
 */

use Kadenz\Embed\Shortcode;
use PHPUnit\Framework\TestCase;

class ShortcodeTest extends TestCase {

	protected function setUp(): void {
		Kadenz_Test_State::reset();
		Kadenz_Test_State::$option = array(
			'mode'  => 'script',
			'click' => false,
		);
	}

	public function test_without_attributes_it_uses_the_site_settings() {
		Kadenz_Test_State::$option = array(
			'mode'  => 'script',
			'click' => false,
			'slug'  => 'site-venue',
			'view'  => 'list',
		);

		$html = Shortcode::render( '' );

		$this->assertStringContainsString( '/account/site-venue.js?', $html );
		$this->assertStringContainsString( 'view=list', $html );
	}

	public function test_attributes_replace_the_site_settings() {
		Kadenz_Test_State::$option = array(
			'mode'  => 'script',
			'click' => false,
			'slug'  => 'site-venue',
			'view'  => 'list',
		);

		$html = Shortcode::render(
			array(
				'slug' => 'other-band',
				'view' => 'posters',
			)
		);

		$this->assertStringContainsString( '/account/other-band.js?', $html );
		$this->assertStringContainsString( 'view=posters', $html );
	}

	public function test_attributes_cannot_break_out_of_the_line() {
		$html = Shortcode::render(
			array(
				'slug'   => 'my-band',
				'accent' => '"></script><script>',
			)
		);

		$this->assertSame( 1, substr_count( $html, '<script' ) );
		$this->assertStringContainsString( 'accent=c9a86f', $html );
	}
}
