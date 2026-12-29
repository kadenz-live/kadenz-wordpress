<?php
/**
 * Pins the style rules that protect the widget against themes and layouts.
 * Whether they work shows only in a browser.
 *
 * @package Kadenz
 */

use PHPUnit\Framework\TestCase;

class CssTest extends TestCase {

	private function css() {
		return file_get_contents( dirname( __DIR__ ) . '/assets/widget.css' );
	}

	public function test_a_flex_row_cannot_shrink_the_widget() {
		$this->assertStringContainsString( 'min-width: min(100%, 18em);', $this->css() );
	}

	public function test_the_focus_ring_of_a_card_is_not_cut_off() {
		$this->assertStringContainsString( '.kadenz-wp .k .card:has(a:focus-visible)', $this->css() );
	}

	public function test_no_theme_can_hide_the_button_or_the_link_to_kadenz() {
		$css = $this->css();

		$this->assertStringContainsString( '.kadenz-wp .k .by { color: var(--mut) !important; }', $css );
		$this->assertStringContainsString( 'background: var(--acc) !important; color: var(--on) !important;', $css );
	}
}
