<?php
/**
 * Tests of the settings form.
 *
 * @package Kadenz
 */

use Kadenz\Embed\Settings_Page;
use PHPUnit\Framework\TestCase;

class SettingsPageTest extends TestCase {

	protected function setUp(): void {
		Kadenz_Test_State::reset();
		Kadenz_Test_State::$option = array( 'slug' => 'my-band' );
	}

	public function test_a_wrong_name_keeps_the_stored_one() {
		$this->assertSame( 'my-band', Settings_Page::sanitize( array( 'slug' => 'My Band!' ) )['slug'] );
		$this->assertSame( array( 'kadenz_slug' ), Kadenz_Test_State::$errors );
	}

	public function test_takes_the_name_out_of_a_profile_address() {
		$this->assertSame( 'other-band', Settings_Page::sanitize( array( 'slug' => 'https://kadenz.live/artists/other-band' ) )['slug'] );
		$this->assertSame( array(), Kadenz_Test_State::$errors );
	}

	public function test_warns_about_page_caches() {
		$this->expectOutputRegex( '/page cache/' );
		Settings_Page::render_intro();
	}

	public function test_an_empty_field_removes_the_name() {
		$this->assertSame( '', Settings_Page::sanitize( array( 'slug' => '' ) )['slug'] );
	}
}
