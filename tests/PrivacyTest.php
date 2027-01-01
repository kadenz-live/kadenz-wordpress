<?php
/**
 * Tests of the suggested privacy text.
 *
 * @package Kadenz
 */

use Kadenz\Embed\Privacy;
use PHPUnit\Framework\TestCase;

class PrivacyTest extends TestCase {

	protected function setUp(): void {
		Kadenz_Test_State::reset();
	}

	public function test_names_every_recipient_of_visitor_data() {
		foreach ( array( array( 'mode' => 'script' ), array( 'pictures' => 'click' ) ) as $option ) {
			Kadenz_Test_State::$option = $option;
			Privacy::register();

			$this->assertStringContainsString( 'Hetzner', Kadenz_Test_State::$privacy );
			$this->assertStringContainsString( 'Cloudflare', Kadenz_Test_State::$privacy );
		}
	}

	public function test_says_that_copies_come_from_this_website() {
		Privacy::register();

		$this->assertStringContainsString( 'stored on this website', Kadenz_Test_State::$privacy );
	}

	public function test_the_embed_line_names_the_address_of_the_website() {
		Kadenz_Test_State::$option = array( 'mode' => 'script' );

		Privacy::register();

		$this->assertStringContainsString( 'the address of this website', Kadenz_Test_State::$privacy );
	}
}
