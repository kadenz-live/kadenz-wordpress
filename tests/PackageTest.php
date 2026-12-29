<?php
/**
 * Tests of what goes into the package.
 *
 * @package Kadenz
 */

use PHPUnit\Framework\TestCase;

class PackageTest extends TestCase {

	private function read( $file ) {
		return file_get_contents( dirname( __DIR__ ) . '/' . $file );
	}

	public function test_only_listed_files_and_folders_are_packed() {
		$script = $this->read( 'bin/build.py' );

		$this->assertStringContainsString( "FILES = ('kadenz.php', 'uninstall.php', 'readme.txt', 'LICENSE')", $script );
		foreach ( array( "'tests'", "'docs'", "'vendor'" ) as $folder ) {
			$this->assertStringNotContainsString( $folder, $script );
		}
	}

	public function test_builds_every_german_variant_and_the_editor_translation() {
		$script = $this->read( 'bin/build.py' );

		foreach ( array( "'de_DE'", "'de_DE_formal'", "'de_AT'", "'de_CH'", "'de_CH_informal'", 'kadenz-widget-editor-script' ) as $part ) {
			$this->assertStringContainsString( $part, $script );
		}
	}

	public function test_every_text_of_the_code_is_translated() {
		$po    = $this->read( 'languages/kadenz-de_DE.po' );
		$files = array_merge( glob( dirname( __DIR__ ) . '/includes/*.php' ), array( dirname( __DIR__ ) . '/blocks/kadenz/editor.js' ) );

		foreach ( $files as $file ) {
			preg_match_all( "#(?:\\b__|esc_html__)\\(\\s*'((?:[^'\\\\]|\\\\.)*)'\\s*,\\s*'kadenz'#", file_get_contents( $file ), $matches );
			foreach ( $matches[1] as $text ) {
				$this->assertStringContainsString( 'msgid "' . addcslashes( stripslashes( $text ), '"' ) . '"', $po );
			}
		}
	}
}
