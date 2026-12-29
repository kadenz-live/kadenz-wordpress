<?php
/**
 * Suggested text for the privacy policy.
 *
 * @package Kadenz
 */

namespace Kadenz\Embed;

defined( 'ABSPATH' ) || exit;

/**
 * Shown under Settings > Privacy > Policy guide.
 */
class Privacy {

	/**
	 * Hands the text to WordPress.
	 */
	public static function register() {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}
		$settings = Options::all();
		$intro    = __( 'Some pages of this website show content of Kadenz (kadenz.live), for example dates, open slots or a profile.', 'kadenz' );
		if ( 'server' === $settings['mode'] ) {
			$paragraphs = array( $intro . ' ' . __( 'The server of this website fetches this content from Kadenz; no data about you is sent with that request.', 'kadenz' ) );
			if ( 'copy' === $settings['pictures'] ) {
				$paragraphs[] = __( 'Pictures in this content are stored on this website and delivered by it. Your browser contacts Kadenz only when you follow a link.', 'kadenz' );
			} else {
				$paragraphs[] = __( 'Pictures are loaded only after you click the button. Your browser then transfers your IP address and details about your browser (user agent) to Kadenz and its providers: Hetzner (storage of the pictures, Germany) and Cloudflare (delivery of kadenz.live).', 'kadenz' );
			}
		} else {
			$paragraphs = array( $intro . ' ' . __( 'When such content is loaded, your browser connects to Kadenz and transfers your IP address, details about your browser (user agent) and, depending on your browser and this website, the address of this website (referrer). Recipients are Kadenz and its providers: Hetzner (hosting and storage of the pictures, Germany) and Cloudflare (delivery of kadenz.live).', 'kadenz' ) );
			if ( $settings['click'] ) {
				$paragraphs[] = __( 'This happens only after you click the button.', 'kadenz' );
			}
		}
		$content = '';
		foreach ( $paragraphs as $paragraph ) {
			$content .= '<p>' . esc_html( $paragraph ) . '</p>';
		}
		$content .= '<p><a href="https://kadenz.live/legal/datenschutz">https://kadenz.live/legal/datenschutz</a></p>';

		wp_add_privacy_policy_content( 'Kadenz', wp_kses_post( $content ) );
	}
}
