<?php
/**
 * Pins the markup of the widget the plugin depends on.
 *
 * The fixture has the form of the widget of Kadenz v1.41.0 and later, with
 * invented content; it is not a recorded answer.
 *
 * @package Kadenz
 */

use Kadenz\Embed\Fragment;
use PHPUnit\Framework\TestCase;

class ContractTest extends TestCase {

	protected function setUp(): void {
		Kadenz_Test_State::reset();
	}

	private function fixture() {
		return Fragment::sanitize( file_get_contents( __DIR__ . '/fixtures/widget-v1.41.0.html' ) );
	}

	public function test_the_widget_passes_the_filter() {
		$html = $this->fixture();

		$this->assertTrue( Fragment::is_widget( $html ) );
		$this->assertStringNotContainsString( '<style', $html );
		$this->assertStringNotContainsString( 'style=', $html );
		foreach ( array( '<ul class="posters">', '<li class="card gap" hidden>', '<img src="', '<time class="sr" datetime="', 'data-step="4"', 'rel="noopener"' ) as $part ) {
			$this->assertStringContainsString( $part, $html );
		}
	}

	public function test_every_class_of_the_widget_has_a_rule() {
		$css = file_get_contents( dirname( __DIR__ ) . '/assets/widget.css' );
		preg_match_all( '#class="([^"]+)"#', $this->fixture(), $matches );
		// Plain hooks without a rule of their own.
		$unstyled = array( 'row' );

		foreach ( array_diff( array_unique( explode( ' ', implode( ' ', $matches[1] ) ) ), $unstyled ) as $class ) {
			$this->assertMatchesRegularExpression( '/\.' . preg_quote( $class, '/' ) . '(?![\w-])/', $css, $class );
		}
	}
}
