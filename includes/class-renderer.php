<?php
/**
 * Builds the HTML of a widget.
 *
 * @package Kadenz
 */

namespace Kadenz\Embed;

defined( 'ABSPATH' ) || exit;

/**
 * Turns settings into HTML: rendered on the server or as the embed line of Kadenz.
 */
class Renderer {

	const BASE = 'https://kadenz.live/api/v1/embed/account/';
	// Version of the markup this plugin is written for; Kadenz may ignore it.
	const CONTRACT = '1';
	const SCRIPT   = 'kadenz-consent';
	const WIDGET   = 'kadenz-widget';
	const QUERIED  = array( 'lang', 'show', 'view', 'theme', 'accent', 'radius', 'count', 'doors', 'more' );

	/**
	 * Registers the local files. They are enqueued only by render().
	 */
	public static function register_assets() {
		wp_register_script(
			self::SCRIPT,
			plugins_url( 'assets/consent.js', KADENZ_PLUGIN_FILE ),
			array(),
			KADENZ_VERSION,
			true
		);
		wp_register_script( self::WIDGET, plugins_url( 'assets/widget.js', KADENZ_PLUGIN_FILE ), array(), KADENZ_VERSION, true );
		wp_register_style( self::WIDGET, plugins_url( 'assets/widget.css', KADENZ_PLUGIN_FILE ), array(), KADENZ_VERSION );
	}

	/**
	 * Asks for the styles early, so that they are in the head of classic themes.
	 */
	public static function enqueue_early() {
		$post = is_singular() ? get_post() : null;
		if ( $post && ( has_block( 'kadenz/widget', $post ) || has_shortcode( $post->post_content, Shortcode::TAG ) ) ) {
			wp_enqueue_style( self::WIDGET );
		}
	}

	/**
	 * The complete query of one widget. Empty or unknown values take the site's setting.
	 *
	 * @param array<string,mixed> $atts     Values of this widget.
	 * @param array<string,mixed> $settings Normalised site settings.
	 * @param string              $locale   Locale of the page, e.g. de_DE.
	 * @return array<string,string>
	 */
	public static function values( array $atts, array $settings, $locale ) {
		$values = array();
		foreach ( self::QUERIED as $key ) {
			$clean          = isset( $atts[ $key ] ) ? Options::clean( $key, $atts[ $key ] ) : null;
			$values[ $key ] = null === $clean ? $settings[ $key ] : $clean;
		}
		if ( 'auto' === $values['lang'] ) {
			$values['lang'] = 0 === strpos( (string) $locale, 'de' ) ? 'de' : 'en';
		}
		return $values;
	}

	/**
	 * Address of the embed script.
	 *
	 * A slug that is given but invalid does not fall back to the site's slug,
	 * which would show another profile than the one asked for.
	 *
	 * @param array<string,mixed> $atts     Values of this widget.
	 * @param array<string,mixed> $settings Normalised site settings.
	 * @param string              $locale   Locale of the page.
	 * @return string Empty without a valid slug.
	 */
	public static function src( array $atts, array $settings, $locale ) {
		$asked = isset( $atts['slug'] ) && is_string( $atts['slug'] ) ? trim( $atts['slug'] ) : '';
		$slug  = Options::clean( 'slug', '' === $asked ? $settings['slug'] : $asked );
		if ( null === $slug ) {
			return '';
		}
		return self::BASE . $slug . '.js?' . http_build_query( self::values( $atts, $settings, $locale ) + array( 'v' => self::CONTRACT ), '', '&' );
	}

	/**
	 * The HTML of one widget.
	 *
	 * @param array<string,mixed> $atts Values of this widget.
	 * @return string
	 */
	public static function render( array $atts ) {
		// Feed readers do not run scripts.
		if ( is_feed() ) {
			return '';
		}

		$settings = Options::all();
		// The editor preview is asked for in the editor's own language.
		$locale = defined( 'REST_REQUEST' ) && REST_REQUEST ? get_locale() : determine_locale();
		$src    = self::src( $atts, $settings, $locale );

		if ( '' === $src ) {
			if ( ! current_user_can( 'edit_posts' ) ) {
				return '';
			}
			return '<p class="kadenz-notice">' . esc_html__( 'Kadenz: enter a valid profile name (slug). Only people who can edit this site see this note.', 'kadenz' ) . '</p>';
		}

		$values = self::values( $atts, $settings, $locale );
		$style  = '';
		$click  = 'script' === $settings['mode'] && $settings['click'];
		$note   = '';

		if ( 'server' === $settings['mode'] ) {
			$answer = Fetcher::get( str_replace( '.js?', '.html?', $src ) );
			if ( 'missing' === $answer['status'] ) {
				if ( preg_match( '#/account/([a-z0-9-]+)\.js\?#', $src, $match ) ) {
					Pictures::forget_slug( $match[1] );
				}
				if ( ! current_user_can( 'edit_posts' ) ) {
					return '';
				}
				return '<p class="kadenz-notice">' . esc_html__( 'Kadenz: there is no public profile with this name. Only people who can edit this site see this note.', 'kadenz' ) . '</p>';
			}
			if ( 'ok' !== $answer['status'] ) {
				if ( ! current_user_can( 'edit_posts' ) ) {
					return '';
				}
				if ( Fetcher::UNSUPPORTED === $answer['reason'] ) {
					return self::unsupported_note();
				}
				/* translators: %s: technical reason, for example HTTP 429. */
				$text = __( 'Kadenz: the content could not be loaded (%s). Visitors see nothing here. Only people who can edit this site see this note.', 'kadenz' );
				return '<p class="kadenz-notice">' . esc_html( sprintf( $text, '' === $answer['reason'] ? 'another request is still running' : $answer['reason'] ) ) . '</p>';
			}
			wp_enqueue_script( self::WIDGET );
			if ( 'copy' === $settings['pictures'] ) {
				$inner = Pictures::localize( $answer['html'], str_replace( '.js?', '.html?', $src ) );
			} else {
				$click = true;
				$inner = self::held_back( $answer['html'] );
			}
			$inner = self::without_script( $inner );
			$style = ' style="' . esc_attr( self::style( $values ) ) . '"';
		} elseif ( $click ) {
			wp_enqueue_script( self::SCRIPT );
			$inner = self::consent( $src );
		} else {
			// The script is Kadenz's embed line and stands where the widget appears.
			$inner = trim(
				wp_get_script_tag(
					array(
						'src'            => $src,
						'crossorigin'    => 'anonymous',
						'referrerpolicy' => 'no-referrer',
						'async'          => true,
					)
				)
			);
		}

		// The embed line runs in the visitor's browser; editors are still told
		// when Kadenz does not offer the widget yet.
		if ( 'script' === $settings['mode'] && current_user_can( 'edit_posts' ) ) {
			$answer = Fetcher::get( str_replace( '.js?', '.html?', $src ) );
			$note   = Fetcher::UNSUPPORTED === $answer['reason'] ? self::unsupported_note() : '';
		}

		// Every mode: the styles also give the widget its width.
		wp_enqueue_style( self::WIDGET );

		/**
		 * Filters the HTML of a widget, e.g. so that a consent plugin can wrap it.
		 * What the filter returns is printed as it is.
		 *
		 * @param string               $html   HTML of the widget.
		 * @param array<string,string> $values Query values of this widget.
		 * @param bool                 $click  Whether "load on click" is in effect.
		 * @param string               $mode   server or script.
		 */
		return $note . (string) apply_filters(
			'kadenz_embed_html',
			'<div class="kadenz-wp"' . $style . '>' . $inner . '</div>',
			$values,
			$click,
			$settings['mode']
		);
	}

	/**
	 * Note for editors: Kadenz answered with something this version does not know.
	 *
	 * @return string
	 */
	private static function unsupported_note() {
		return '<p class="kadenz-notice">' . esc_html__( 'Kadenz: the widget is not available. Kadenz answered in a form this version of the plugin does not know. Only people who can edit this site see this note.', 'kadenz' ) . '</p>';
	}

	/**
	 * Colours and corners of a server rendered widget, computed here from checked
	 * values so that no style of the answer is needed. Same rules as at Kadenz.
	 *
	 * @param array<string,string> $values Checked values.
	 * @return string
	 */
	public static function style( array $values ) {
		$accent = $values['accent'];
		$on     = self::contrast( $accent, '000000' ) >= self::contrast( $accent, 'ffffff' ) ? '#000000' : '#ffffff';

		return '--acc:#' . $accent
			. ';--on:' . $on
			. ';--acc-text:' . self::readable( $accent, $values['theme'], 4.5 )
			. ';--acc-line:' . self::readable( $accent, $values['theme'], 3.0 )
			. ';--rad:' . $values['radius'] . 'px';
	}

	/**
	 * The accent, if it is strong enough against the theme's background.
	 *
	 * @param string $accent  Colour as rrggbb.
	 * @param string $theme   dark, light or site.
	 * @param float  $minimum Contrast ratio.
	 * @return string
	 */
	private static function readable( $accent, $theme, $minimum ) {
		if ( 'site' === $theme ) {
			return 'currentColor';
		}
		$background = 'dark' === $theme ? '1c1c1c' : 'ffffff';
		$text       = 'dark' === $theme ? 'f3f1ec' : '1f1d19';
		return '#' . ( self::contrast( $accent, $background ) >= $minimum ? $accent : $text );
	}

	/**
	 * WCAG 2.x contrast ratio of two colours.
	 *
	 * @param string $one   Colour as rrggbb.
	 * @param string $other Colour as rrggbb.
	 * @return float
	 */
	private static function contrast( $one, $other ) {
		$first  = self::luminance( $one );
		$second = self::luminance( $other );
		return ( max( $first, $second ) + 0.05 ) / ( min( $first, $second ) + 0.05 );
	}

	/**
	 * Relative luminance.
	 *
	 * @param string $hex Colour as rrggbb.
	 * @return float
	 */
	private static function luminance( $hex ) {
		$weights = array( 0.2126, 0.7152, 0.0722 );
		$sum     = 0.0;
		foreach ( str_split( $hex, 2 ) as $index => $pair ) {
			$channel = hexdec( $pair ) / 255;
			$linear  = $channel <= 0.04045 ? $channel / 12.92 : pow( ( $channel + 0.055 ) / 1.055, 2.4 );
			$sum    += $weights[ $index ] * $linear;
		}
		return $sum;
	}

	/**
	 * Without JavaScript every entry shows and there is no dead button;
	 * assets/widget.js hides the further ones and shows the button.
	 *
	 * @param string $html Clean fragment.
	 * @return string
	 */
	private static function without_script( $html ) {
		$html = (string) preg_replace( '#(<li class="[^"]*") hidden>#', '$1 data-kadenz-more>', $html );
		return str_replace( '<p class="more">', '<p class="more" hidden>', $html );
	}

	/**
	 * Pictures without an address until the visitor asks; assets/widget.js
	 * restores it.
	 *
	 * @param string $html Clean fragment.
	 * @return string
	 */
	private static function held_back( $html ) {
		$held = (string) preg_replace( '#(<img\b[^>]*?)\ssrc="#', '$1 data-kadenz-img="', $html, -1, $count );
		if ( ! $count ) {
			return $held;
		}
		return $held . '<div class="kadenz-consent kadenz-consent-pictures">'
			. '<p>' . esc_html__( 'The pictures come from Kadenz (kadenz.live) and its storage provider Hetzner. When you load them, your IP address and details about your browser go to these providers.', 'kadenz' ) . ' '
			. '<a href="https://kadenz.live/legal/datenschutz">' . esc_html__( 'Privacy policy of Kadenz', 'kadenz' ) . '</a></p>'
			. '<button type="button" data-kadenz-pictures>' . esc_html__( 'Load pictures', 'kadenz' ) . '</button>'
			. '</div>';
	}

	/**
	 * Placeholder with a button; assets/consent.js adds the script after a click.
	 *
	 * @param string $src Address of the embed script.
	 * @return string
	 */
	private static function consent( $src ) {
		return '<div class="kadenz-consent" data-kadenz-src="' . esc_attr( $src ) . '">'
			. '<p>' . esc_html__( 'This content comes from kadenz.live. When you load it, your IP address, details about your browser and the address of this website go to Kadenz and its providers (Hetzner, Cloudflare).', 'kadenz' ) . ' '
			. '<a href="https://kadenz.live/legal/datenschutz">' . esc_html__( 'Privacy policy of Kadenz', 'kadenz' ) . '</a></p>'
			. '<button type="button" data-kadenz-load>' . esc_html__( 'Load content', 'kadenz' ) . '</button>'
			// Filled by assets/consent.js, so that screen readers announce it.
			. '<p role="alert" data-kadenz-error="' . esc_attr( __( 'The content could not be loaded.', 'kadenz' ) ) . '"></p>'
			. '</div>';
	}
}
