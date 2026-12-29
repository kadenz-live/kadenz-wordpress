<?php
/**
 * Pins how the editor script asks for previews; no browser runs here.
 *
 * @package Kadenz
 */

use PHPUnit\Framework\TestCase;

class EditorTest extends TestCase {

	public function test_the_name_is_taken_over_on_leaving_the_field() {
		$script = file_get_contents( dirname( __DIR__ ) . '/blocks/kadenz/editor.js' );

		$this->assertStringContainsString( 'onBlur: commit', $script );
		$this->assertStringNotContainsString( "text( 'slug'", $script );
		$this->assertStringContainsString( 'wp.serverSideRender.ServerSideRender || wp.serverSideRender', $script );
	}
}
