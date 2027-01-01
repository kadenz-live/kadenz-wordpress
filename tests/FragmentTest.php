<?php
/**
 * Tests of the fragment filter and the host check.
 *
 * @package Kadenz
 */

use Kadenz\Embed\Fragment;
use PHPUnit\Framework\TestCase;

class FragmentTest extends TestCase {

	protected function setUp(): void {
		Kadenz_Test_State::reset();
	}

	private function clean( $inner ) {
		return Fragment::sanitize( '<section class="k">' . $inner . '</section>' );
	}

	public function test_passes_the_allow_list_and_https_to_wp_kses() {
		$this->clean( '' );

		$this->assertSame( array( array( Fragment::allowed(), array( 'https' ) ) ), Kadenz_Test_State::$kses );
		$this->assertArrayNotHasKey( 'style', Fragment::allowed() );
		$this->assertArrayNotHasKey( 'script', Fragment::allowed() );
	}

	public function test_drops_styles_scripts_handlers_and_style_attributes() {
		$html = $this->clean( '<style>.k{}</style><script>x()</script><!-- c --><p onclick="x()" style="color:red" class="a">t</p><iframe src="https://kadenz.live/"></iframe>' );

		$this->assertSame( '<section class="k"><p class="a">t</p></section>', $html );
	}

	public function test_keeps_kadenz_links_pictures_and_hidden_entries() {
		$inner = '<li class="row" hidden><a href="https://kadenz.live/events/x"><img src="https://nbg1.your-objectstorage.com/kadenz-media/k" alt=""></a></li>';

		$this->assertSame( '<section class="k">' . $inner . '</section>', $this->clean( $inner ) );
	}

	/**
	 * @dataProvider foreign_addresses
	 */
	public function test_drops_foreign_addresses( $url ) {
		$this->assertFalse( Fragment::is_allowed_url( $url, Fragment::LINK_BASES ) );
		$this->assertSame( '<section class="k"><a>x</a></section>', $this->clean( '<a href="' . $url . '">x</a>' ) );
	}

	public function foreign_addresses() {
		return array(
			array( 'http://kadenz.live/' ),
			array( '//kadenz.live/' ),
			array( '/events/x' ),
			array( 'https://kadenz.live.example.com/' ),
			array( 'https://example.com/https://kadenz.live/' ),
			array( 'https://kadenz.live@example.com/' ),
			array( 'https://kadenz.live:8443/' ),
			array( 'https://kadenz.live\\@example.com/' ),
			array( 'javascript:void(0)' ),
		);
	}

	public function test_only_the_finished_widget_is_accepted() {
		$this->assertTrue( Fragment::is_widget( Fragment::sanitize( '<section class="k k-dark" lang="de">x</section>' ) ) );
		$this->assertFalse( Fragment::is_widget( Fragment::sanitize( '<section class="kadenz-embed"><ul></ul></section>' ) ) );
		$this->assertFalse( Fragment::is_widget( Fragment::sanitize( '<html><body><section>Maintenance</section></body></html>' ) ) );
		$this->assertFalse( Fragment::is_widget( Fragment::sanitize( '<html><body>Sign in to the network</body></html>' ) ) );
	}

	/**
	 * @dataProvider foreign_pictures
	 */
	public function test_pictures_come_only_from_the_bucket_of_kadenz( $url ) {
		$this->assertFalse( Fragment::is_allowed_url( $url, Fragment::IMAGE_BASES ) );
	}

	public function foreign_pictures() {
		return array(
			array( 'https://nbg1.your-objectstorage.com/other/k' ),
			array( 'https://nbg1.your-objectstorage.com/kadenz/k' ),
			array( 'https://nbg1.your-objectstorage.com/kadenz-media/../other/k' ),
			array( 'https://nbg1.your-objectstorage.com/kadenz-media/%2e%2e/other/k' ),
			array( 'https://nbg1.your-objectstorage.com/kadenz-media/.%2E%2Fother/k' ),
			array( 'https://assets.kadenz.live/k' ),
		);
	}

	public function test_pictures_of_the_own_bucket_and_of_kadenz_pass() {
		$this->assertTrue( Fragment::is_allowed_url( 'https://nbg1.your-objectstorage.com/kadenz-media/abc', Fragment::IMAGE_BASES ) );
		$this->assertTrue( Fragment::is_allowed_url( 'https://kadenz.live/rails/active_storage/x', Fragment::IMAGE_BASES ) );
	}

	public function test_the_order_of_the_attributes_does_not_matter() {
		// The way wp_kses of WordPress 7.2 returns them.
		$sorted = '<section aria-label="Dates" class="k k-dark" lang="en"><ul class="list"><li hidden class="row"><a href="https://kadenz.live/events/x">X</a></li></ul></section>';
		$html   = Fragment::sanitize( $sorted );

		$this->assertTrue( Fragment::is_widget( $html ) );
		$this->assertStringStartsWith( '<section class="k k-dark" lang="en" aria-label="Dates">', $html );
		$this->assertStringContainsString( '<li class="row" hidden>', $html );
	}

	public function test_square_brackets_are_shown_as_text() {
		$html = $this->clean( '<p class="[a]">[gallery] &#091;kept&#093;</p><img src="https://kadenz.live/k" alt="[audio] &#91;video&#93;">' );

		$this->assertStringNotContainsString( '[', $html );
		$this->assertStringNotContainsString( ']', $html );
		$this->assertStringContainsString( '<p class="&#091;a&#093;">&#091;gallery&#093; &#091;kept&#093;</p>', $html );
		$this->assertStringContainsString( 'alt="&#091;audio&#093; &#091;video&#093;"', $html );
	}

	public function test_addresses_with_square_brackets_are_refused() {
		foreach ( array( 'https://kadenz.live/[x', 'https://kadenz.live/x]' ) as $url ) {
			$this->assertFalse( Fragment::is_allowed_url( $url, Fragment::LINK_BASES ), $url );
			$this->assertSame( '<section class="k"><a>x</a></section>', $this->clean( '<a href="' . $url . '">x</a>' ) );
		}
		$this->assertSame( '<section class="k"><a>x</a></section>', $this->clean( '<a href="https://kadenz.live/&#91;x&#93;">x</a>' ) );
	}
}
