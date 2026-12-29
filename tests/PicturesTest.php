<?php
/**
 * Tests of the picture copies.
 *
 * @package Kadenz
 */

use Kadenz\Embed\Pictures;
use Kadenz\Embed\Renderer;
use PHPUnit\Framework\TestCase;

class PicturesTest extends TestCase {

	const SOURCE = 'https://nbg1.your-objectstorage.com/kadenz-media/abc';
	const PNG    = "\x89PNG\r\n\x1a\nxxxx";

	protected function setUp(): void {
		Kadenz_Test_State::reset();
		Pictures::$spent             = 0.0;
		Kadenz_Test_State::$response = $this->answer( 'text/html', $this->widget( self::SOURCE ) );
		$this->picture( self::PNG );
	}

	protected function tearDown(): void {
		Pictures::delete_all();
	}

	private function answer( $type, $body, $code = 200 ) {
		return array(
			'code' => $code,
			'type' => $type,
			'body' => $body,
		);
	}

	private function widget( $source ) {
		return '<section class="k k-dark"><img src="' . $source . '" alt=""></section>';
	}

	private function picture( $bytes ) {
		Kadenz_Test_State::$responses[ self::SOURCE ] = $this->answer( 'image/png', $bytes );
	}

	private function copy() {
		return Kadenz_Test_State::$uploads . '/kadenz-pictures/' . md5( self::SOURCE ) . '.png';
	}

	// The next page view asks Kadenz again.
	private function expire_answers() {
		Kadenz_Test_State::$transients = array();
	}

	private function render() {
		return Renderer::render( array( 'slug' => 'my-band' ) );
	}

	public function test_visitors_get_the_copy_which_is_fetched_once() {
		$html = $this->render();
		$this->render();

		$this->assertStringContainsString( 'https://band.example/wp-content/uploads/kadenz-pictures/' . md5( self::SOURCE ) . '.png', $html );
		$this->assertStringNotContainsString( 'your-objectstorage', $html );
		$this->assertFileExists( $this->copy() );
		$this->assertCount( 2, Kadenz_Test_State::$requests );
		$this->assertArrayHasKey( Pictures::HOOK, Kadenz_Test_State::$scheduled );
	}

	/**
	 * @dataProvider unusable
	 */
	public function test_a_picture_without_a_copy_is_left_out( $bytes ) {
		$this->picture( $bytes );

		$html = $this->render();

		$this->assertStringNotContainsString( '<img', $html );
		$this->assertFileDoesNotExist( $this->copy() );
	}

	public function unusable() {
		return array(
			'not a picture' => array( '<svg onload="x()"></svg>' ),
			'empty'         => array( '' ),
			'too large'     => array( self::PNG . str_repeat( 'x', Pictures::MAX_BYTES ) ),
		);
	}

	public function test_a_picture_that_left_the_widget_is_deleted() {
		$this->render();
		$this->expire_answers();
		Kadenz_Test_State::$response = $this->answer( 'text/html', '<section class="k k-dark"></section>' );

		$this->render();

		$this->assertFileDoesNotExist( $this->copy() );
	}

	public function test_the_hourly_task_deletes_without_a_visitor() {
		$this->render();
		$this->expire_answers();
		Kadenz_Test_State::$response = $this->answer( 'text/html', '<section class="k k-dark"></section>' );

		Pictures::sweep();

		$this->assertFileDoesNotExist( $this->copy() );
	}

	public function test_a_profile_that_is_gone_takes_its_pictures_with_it() {
		$this->render();
		$this->expire_answers();
		Kadenz_Test_State::$response = $this->answer( 'text/html', '', 404 );

		$this->render();

		$this->assertFileDoesNotExist( $this->copy() );
	}

	public function test_copies_expire_when_kadenz_cannot_confirm_them() {
		$this->render();
		$this->expire_answers();
		Kadenz_Test_State::$response = null;
		foreach ( Kadenz_Test_State::$options[ Pictures::OPTION ] as &$entry ) {
			$entry['confirmed'] -= Pictures::EXPIRY + 1;
		}
		unset( $entry );

		Pictures::sweep();

		$this->assertFileDoesNotExist( $this->copy() );
	}

	public function test_on_click_stores_nothing_and_prints_no_address_to_load() {
		Kadenz_Test_State::$option = array( 'pictures' => 'click' );

		$html = $this->render();

		$this->assertStringContainsString( 'data-kadenz-img="' . self::SOURCE . '"', $html );
		$this->assertStringNotContainsString( ' src="', $html );
		$this->assertStringContainsString( 'data-kadenz-pictures', $html );
		$this->assertCount( 1, Kadenz_Test_State::$requests );
	}

	public function test_delete_all_removes_folder_list_and_task() {
		$this->render();

		Pictures::delete_all();

		$this->assertDirectoryDoesNotExist( Kadenz_Test_State::$uploads . '/kadenz-pictures' );
		$this->assertArrayNotHasKey( Pictures::OPTION, Kadenz_Test_State::$options );
		$this->assertSame( array(), Kadenz_Test_State::$scheduled );
	}
}
