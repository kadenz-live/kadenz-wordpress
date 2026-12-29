<?php
/**
 * The one option row and the allow lists of every value.
 *
 * @package Kadenz
 */

namespace Kadenz\Embed;

defined( 'ABSPATH' ) || exit;

/**
 * Settings of the site: defaults for every widget.
 */
class Options {

	const OPTION = 'kadenz_options';

	const CHOICES = array(
		'mode'     => array( 'server', 'script' ),
		'pictures' => array( 'copy', 'click' ),
		'show'     => array( 'events', 'slots', 'profile' ),
		'view'     => array( 'posters', 'list' ),
		'theme'    => array( 'dark', 'light', 'site' ),
		'radius'   => array( '0', '6', '18' ),
		'doors'    => array( '1', '0' ),
		'more'     => array( '1', '0' ),
		'lang'     => array( 'auto', 'de', 'en' ),
	);

	/**
	 * Default values.
	 *
	 * @return array<string,mixed>
	 */
	public static function defaults() {
		return array(
			'mode'     => 'server',
			// Server mode: own copies, or load from Kadenz after a click.
			'pictures' => 'copy',
			'slug'     => '',
			'show'     => 'events',
			'view'     => 'posters',
			'theme'    => 'dark',
			'accent'   => 'c9a86f',
			'radius'   => '6',
			'count'    => '4',
			'doors'    => '1',
			'more'     => '1',
			'lang'     => 'auto',
			// Embed line: on, so that nothing is contacted without a click.
			'click'    => true,
		);
	}

	/**
	 * Checks one value against its allow list or strict format.
	 *
	 * @param string $key   Name of the value.
	 * @param mixed  $value Value as received.
	 * @return string|null The clean value, or null if it is not allowed.
	 */
	public static function clean( $key, $value ) {
		if ( is_bool( $value ) ) {
			$value = $value ? '1' : '0';
		}
		if ( ! is_scalar( $value ) ) {
			return null;
		}
		$value = trim( (string) $value );

		if ( 'slug' === $key ) {
			$value = strtolower( $value );
			return preg_match( '/\A[a-z0-9](?:[a-z0-9-]{0,198}[a-z0-9])?\z/', $value ) ? $value : null;
		}
		if ( 'accent' === $key ) {
			$value = strtolower( ltrim( $value, '#' ) );
			return preg_match( '/\A[0-9a-f]{6}\z/', $value ) ? $value : null;
		}
		if ( 'count' === $key ) {
			return preg_match( '/\A(?:[1-9]|10)\z/', $value ) ? $value : null;
		}
		if ( isset( self::CHOICES[ $key ] ) && in_array( $value, self::CHOICES[ $key ], true ) ) {
			return $value;
		}
		return null;
	}

	/**
	 * A complete, clean set of settings from any input.
	 *
	 * @param mixed $input Stored or submitted data.
	 * @return array<string,mixed>
	 */
	public static function normalize( $input ) {
		$input  = is_array( $input ) ? $input : array();
		$result = self::defaults();

		foreach ( $result as $key => $fallback ) {
			if ( 'click' === $key ) {
				$result[ $key ] = isset( $input[ $key ] ) ? ! empty( $input[ $key ] ) : $fallback;
				continue;
			}
			$clean          = isset( $input[ $key ] ) ? self::clean( $key, $input[ $key ] ) : null;
			$result[ $key ] = null === $clean ? $fallback : $clean;
		}
		return $result;
	}

	/**
	 * The stored settings.
	 *
	 * @return array<string,mixed>
	 */
	public static function all() {
		return self::normalize( get_option( self::OPTION, array() ) );
	}
}
