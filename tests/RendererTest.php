<?php
/**
 * Tests of the renderer.
 *
 * @package Kadenz
 */

use Kadenz\Embed\Options;
use Kadenz\Embed\Renderer;
use PHPUnit\Framework\TestCase;

class RendererTest extends TestCase {

	protected function setUp(): void {
		Kadenz_Test_State::reset();
		Kadenz_Test_State::$option = array(
			'mode'  => 'script',
			'click' => false,
		);
	}

	public function test_prints_the_complete_embed_line() {
		$query = 'lang=de&#038;show=events&#038;view=posters&#038;theme=dark&#038;accent=c9a86f&#038;radius=6&#038;count=4&#038;doors=1&#038;more=1&#038;v=1';

		$this->assertSame(
			'<div class="kadenz-wp"><script src="https://kadenz.live/api/v1/embed/account/my-band.js?' . $query . '" crossorigin="anonymous" referrerpolicy="no-referrer" async></script></div>',
			Renderer::render( array( 'slug' => 'my-band' ) )
		);
	}

	public function test_takes_allowed_values() {
		$values = Renderer::values(
			array(
				'show'   => 'slots',
				'view'   => 'list',
				'theme'  => 'site',
				'accent' => '#AABBCC',
				'radius' => '18',
				'count'  => '10',
				'doors'  => '0',
				'more'   => '0',
				'lang'   => 'en',
			),
			Options::defaults(),
			'de_DE'
		);

		$this->assertSame( array( 'en', 'slots', 'list', 'site', 'aabbcc', '18', '10', '0', '0' ), array_values( $values ) );
	}

	/**
	 * @dataProvider bad_values
	 */
	public function test_unknown_values_take_the_default( $key, $value ) {
		$expected = Options::defaults()[ $key ];
		$values   = Renderer::values( array( $key => $value ), Options::defaults(), 'de_DE' );

		$this->assertSame( 'lang' === $key ? 'de' : $expected, $values[ $key ] );
	}

	public function bad_values() {
		return array(
			array( 'show', 'everything' ),
			array( 'view', '"><b>' ),
			array( 'theme', array( 'dark' ) ),
			array( 'accent', 'red' ),
			array( 'accent', "aabbcc\n&x=1" ),
			array( 'radius', '7' ),
			array( 'count', '0' ),
			array( 'count', '11' ),
			array( 'doors', 'yes' ),
			array( 'lang', 'fr' ),
		);
	}

	public function test_language_follows_the_page() {
		$this->assertSame( 'en', Renderer::values( array(), Options::defaults(), 'fr_FR' )['lang'] );
		$this->assertSame( 'de', Renderer::values( array(), Options::defaults(), 'de_CH' )['lang'] );
	}

	public function test_an_invalid_slug_prints_no_script_and_does_not_fall_back() {
		Kadenz_Test_State::$option = array(
			'mode'  => 'script',
			'click' => false,
			'slug'  => 'site-band',
		);

		$this->assertSame( '', Renderer::render( array( 'slug' => '../x?a=1' ) ) );
	}

	public function test_editors_see_a_note_without_a_slug() {
		Kadenz_Test_State::$can_edit = true;

		$this->assertStringContainsString( 'kadenz-notice', Renderer::render( array() ) );
	}

	public function test_load_on_click_prints_no_script_tag_and_enqueues_the_loader() {
		Kadenz_Test_State::$option = array(
			'mode'  => 'script',
			'click' => true,
		);

		$html = Renderer::render( array( 'slug' => 'my-band' ) );

		$this->assertStringNotContainsString( '<script', $html );
		$this->assertStringContainsString( 'data-kadenz-src="https://kadenz.live/api/v1/embed/account/my-band.js?lang=de&amp;show=events', $html );
		$this->assertSame( array( 'kadenz-consent' ), Kadenz_Test_State::$enqueued );
	}

	public function test_no_loader_without_load_on_click() {
		Renderer::render( array( 'slug' => 'my-band' ) );

		$this->assertSame( array(), Kadenz_Test_State::$enqueued );
	}

	public function test_the_filter_can_wrap_the_output() {
		Kadenz_Test_State::$filter = static function ( $html ) {
			return '<div class="consent-tool">' . $html . '</div>';
		};

		$this->assertStringStartsWith( '<div class="consent-tool">', Renderer::render( array( 'slug' => 'my-band' ) ) );
	}

	public function test_nothing_in_feeds() {
		Kadenz_Test_State::$is_feed = true;

		$this->assertSame( '', Renderer::render( array( 'slug' => 'my-band' ) ) );
	}

	public function test_server_mode_prints_the_fragment_without_a_script_tag() {
		Kadenz_Test_State::$option   = array();
		Kadenz_Test_State::$response = array(
			'code' => 200,
			'type' => 'text/html; charset=utf-8',
			'body' => '<section class="k k-dark"><p>Hi</p></section>',
		);

		$html = Renderer::render( array( 'slug' => 'my-band' ) );

		$this->assertStringContainsString( '<section class="k k-dark"><p>Hi</p></section>', $html );
		$this->assertStringContainsString( '--acc:#c9a86f;--on:#000000', $html );
		$this->assertStringNotContainsString( '<script', $html );
		$this->assertStringContainsString( '/account/my-band.html?lang=de&show=events', Kadenz_Test_State::$requests[0][0] );
	}

	public function test_normalize_drops_unknown_keys_and_bad_values() {
		$settings = Options::normalize(
			array(
				'slug'  => 'Bad Slug',
				'count' => '99',
				'extra' => 'x',
			)
		);

		$this->assertSame( Options::defaults(), $settings );
	}

	public function test_editors_are_told_when_kadenz_does_not_offer_the_widget() {
		Kadenz_Test_State::$response = array(
			'code' => 200,
			'type' => 'text/html',
			'body' => '<section class="kadenz-embed"></section>',
		);

		foreach ( array( 'server', 'script' ) as $mode ) {
			Kadenz_Test_State::$option     = array(
				'mode'  => $mode,
				'click' => false,
			);
			Kadenz_Test_State::$transients = array();

			Kadenz_Test_State::$can_edit = true;
			$this->assertStringContainsString( 'not available', Renderer::render( array( 'slug' => 'my-band' ) ) );
			Kadenz_Test_State::$can_edit = false;
			$this->assertStringNotContainsString( 'kadenz', strip_tags( Renderer::render( array( 'slug' => 'my-band' ) ) ) );
		}
	}

	public function test_editors_see_why_loading_failed_and_visitors_see_nothing() {
		Kadenz_Test_State::$option   = array();
		Kadenz_Test_State::$response = array(
			'code' => 503,
			'type' => 'text/html',
			'body' => '',
		);

		Kadenz_Test_State::$can_edit = true;
		$this->assertStringContainsString( 'HTTP 503', Renderer::render( array( 'slug' => 'my-band' ) ) );
		// The pause keeps the reason.
		$this->assertStringContainsString( 'HTTP 503', Renderer::render( array( 'slug' => 'my-band' ) ) );
		Kadenz_Test_State::$can_edit = false;
		$this->assertSame( '', Renderer::render( array( 'slug' => 'my-band' ) ) );
	}

	public function test_load_on_click_is_the_default_of_the_embed_line() {
		Kadenz_Test_State::$option = array( 'mode' => 'script' );

		$this->assertStringNotContainsString( '<script', Renderer::render( array( 'slug' => 'my-band' ) ) );
		$this->assertFalse( Options::normalize( array( 'click' => '0' ) )['click'] );
	}

	public function test_the_consent_box_links_the_privacy_policy() {
		Kadenz_Test_State::$option = array( 'mode' => 'script' );

		$html = Renderer::render( array( 'slug' => 'my-band' ) );

		$this->assertStringContainsString( 'href="https://kadenz.live/legal/datenschutz"', $html );
		$this->assertStringContainsString( 'IP address', $html );
		$this->assertStringContainsString( 'the address of this website', $html );
	}

	public function test_the_consent_box_can_report_a_failure() {
		Kadenz_Test_State::$option = array( 'mode' => 'script' );

		$this->assertStringContainsString( 'role="alert" data-kadenz-error="', Renderer::render( array( 'slug' => 'my-band' ) ) );
	}

	public function test_without_javascript_every_entry_shows() {
		Kadenz_Test_State::$option   = array();
		Kadenz_Test_State::$response = array(
			'code' => 200,
			'type' => 'text/html',
			'body' => '<section class="k k-dark"><ul><li class="row" hidden>x</li></ul><p class="more"><button data-step="1">m</button></p></section>',
		);

		$html = Renderer::render( array( 'slug' => 'my-band' ) );

		$this->assertStringContainsString( '<li class="row" data-kadenz-more>', $html );
		$this->assertStringContainsString( '<p class="more" hidden>', $html );
	}

	public function test_styles_are_asked_for_early_and_in_every_mode() {
		Kadenz_Test_State::$post = (object) array( 'post_content' => 'Text [kadenz]' );
		Renderer::enqueue_early();
		$this->assertSame( array( 'kadenz-widget' ), Kadenz_Test_State::$styles );

		Kadenz_Test_State::$styles = array();
		Renderer::render( array( 'slug' => 'my-band' ) );
		$this->assertSame( array( 'kadenz-widget' ), Kadenz_Test_State::$styles );
	}
}
