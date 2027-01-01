<?php
/**
 * Cleans the HTML fragment received from Kadenz.
 *
 * @package Kadenz
 */

namespace Kadenz\Embed;

defined( 'ABSPATH' ) || exit;

/**
 * The answer of Kadenz is treated as foreign input.
 */
class Fragment {

	const LINK_BASES = array( 'https://kadenz.live/' );
	// The storage host serves other customers too: only the bucket of Kadenz counts.
	const IMAGE_BASES = array( 'https://nbg1.your-objectstorage.com/kadenz-media/', 'https://kadenz.live/' );

	/**
	 * Tags and attributes of the widget fragment. No style, no event handlers.
	 *
	 * @return array<string,array<string,bool>>
	 */
	public static function allowed() {
		$class = array( 'class' => true );
		return array(
			'section' => array(
				'class'      => true,
				'lang'       => true,
				'aria-label' => true,
			),
			'div'     => $class,
			'p'       => $class,
			'ul'      => $class,
			'li'      => array(
				'class'  => true,
				'hidden' => true,
			),
			'a'       => array(
				'class' => true,
				'href'  => true,
				'rel'   => true,
			),
			'img'     => array(
				'src'            => true,
				'alt'            => true,
				'loading'        => true,
				'referrerpolicy' => true,
			),
			'span'    => array(
				'class'       => true,
				'aria-hidden' => true,
			),
			'b'       => array(),
			'time'    => array(
				'class'    => true,
				'datetime' => true,
			),
			'button'  => array(
				'type'      => true,
				'class'     => true,
				'data-step' => true,
			),
		);
	}

	/**
	 * HTML that may be printed.
	 *
	 * @param string $body Body of the answer.
	 * @return string Clean HTML.
	 */
	public static function sanitize( $body ) {
		// wp_kses removes these tags but would leave their content as text.
		$html = preg_replace( '#<!--.*?-->|<(style|script)\b[^>]*>.*?</\1\s*>#is', '', (string) $body );
		if ( null === $html ) {
			return '';
		}
		$html = self::rebuild( wp_kses( $html, self::allowed(), array( 'https' ) ) );
		// No line breaks, so that a theme's automatic paragraphs cannot get in.
		$html = trim( (string) preg_replace( '/\s*[\r\n]\s*/', ' ', $html ) );

		return $html;
	}

	/**
	 * Whether clean HTML is the finished widget (Kadenz v1.41.0 and later): its
	 * root element carries these classes. The plain list of earlier versions and
	 * any other page do not.
	 *
	 * @param string $html Clean HTML.
	 * @return bool
	 */
	public static function is_widget( $html ) {
		return 1 === preg_match( '#\A<section class="k k-(?:dark|light|site)"#', $html );
	}

	/**
	 * Whether an address is https and begins with one of the given bases.
	 *
	 * @param string   $url   Decoded address.
	 * @param string[] $bases Allowed beginnings, each ending with a slash.
	 * @return bool
	 */
	public static function is_allowed_url( $url, array $bases ) {
		$url = (string) $url;
		if ( ! preg_match( '~\Ahttps://[a-z0-9.-]+/[^\x00-\x20\x7f\\\\\[\]]*\z~', $url )
			// Browsers resolve dot segments, also encoded ones, after this check.
			|| preg_match( '~(?:/|%2f)(?:\.|%2e){1,2}(?:/|%2f|[?#]|\z)~i', $url ) ) {
			return false;
		}
		foreach ( $bases as $base ) {
			if ( 0 === strpos( $url, $base ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Writes every tag anew from the allow list and drops foreign addresses.
	 *
	 * @param string $html Output of wp_kses.
	 * @return string
	 */
	private static function rebuild( $html ) {
		$parts = preg_split( '#(</?[a-zA-Z][a-zA-Z0-9-]*(?:"[^"]*"|\'[^\']*\'|[^"\'<>])*>)#', $html, -1, PREG_SPLIT_DELIM_CAPTURE );
		if ( false === $parts ) {
			return '';
		}
		foreach ( $parts as $index => $part ) {
			// Odd entries are tags, even ones text.
			$parts[ $index ] = $index % 2 ? self::tag( $part ) : self::without_brackets( str_replace( array( '<', '>' ), array( '&lt;', '&gt;' ), $part ) );
		}
		return implode( '', $parts );
	}

	/**
	 * One tag.
	 *
	 * @param string $tag Tag as received.
	 * @return string
	 */
	private static function tag( $tag ) {
		$allowed = self::allowed();
		if ( ! preg_match( '#\A<(/?)([a-zA-Z0-9-]+)(.*)>\z#s', $tag, $match ) ) {
			return '';
		}
		$name = strtolower( $match[2] );
		if ( ! isset( $allowed[ $name ] ) ) {
			return '';
		}
		if ( '/' === $match[1] ) {
			return '</' . $name . '>';
		}

		preg_match_all( '#([^\s"\'<>/=]+)(?:\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s"\'<>]+)))?#', $match[3], $attributes, PREG_SET_ORDER );

		$seen = array();
		foreach ( $attributes as $attribute ) {
			$key = strtolower( $attribute[1] );
			if ( ! isset( $allowed[ $name ][ $key ] ) || isset( $seen[ $key ] ) ) {
				continue;
			}
			$seen[ $key ] = '';
			if ( count( $attribute ) < 3 ) {
				$seen[ $key ] = ' ' . $key;
				continue;
			}
			// Only one of the three value groups is filled.
			$raw   = implode( '', array_slice( $attribute, 2 ) );
			$value = html_entity_decode( $raw, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
			if ( 'href' === $key && ! self::is_allowed_url( $value, self::LINK_BASES ) ) {
				continue;
			}
			if ( 'src' === $key && ! self::is_allowed_url( $value, self::IMAGE_BASES ) ) {
				continue;
			}
			// Encodes everything again, so the browser reads exactly the value checked above.
			$seen[ $key ] = ' ' . $key . '="' . self::without_brackets( htmlspecialchars( $value, ENT_QUOTES, 'UTF-8' ) ) . '"';
		}

		// In the order of the allow list: wp_kses of WordPress 7.2 returns another
		// order, and the rest of the plugin looks for fixed beginnings.
		$out = '<' . $name;
		foreach ( array_keys( $allowed[ $name ] ) as $key ) {
			$out .= isset( $seen[ $key ] ) ? $seen[ $key ] : '';
		}
		return $out . '>';
	}

	/**
	 * WordPress looks for shortcodes in the finished page. As character
	 * references, square brackets are shown as text and start none.
	 *
	 * @param string $encoded Text or attribute value, already encoded.
	 * @return string
	 */
	private static function without_brackets( $encoded ) {
		return str_replace( array( '[', ']' ), array( '&#091;', '&#093;' ), $encoded );
	}
}
