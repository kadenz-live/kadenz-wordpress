<?php
/**
 * Server mode: asks Kadenz for the widget and keeps the answer briefly.
 *
 * @package Kadenz
 */

namespace Kadenz\Embed;

defined( 'ABSPATH' ) || exit;

/**
 * The request carries the slug and the display settings, nothing about a visitor or the site.
 */
class Fetcher {

	const FRESH     = 300;   // Short, so that something taken down at Kadenz disappears quickly.
	const STALE     = 3600;  // Longest life of the last good copy during errors.
	const PAUSE     = 60;    // No new request for this long after an error.
	const MAX_PAUSE = 900;   // Longest pause a Retry-After of Kadenz can ask for.
	const TIMEOUT   = 3;     // Seconds a page may wait for Kadenz.
	const PAUSE_KEY = 'kadenz_pause'; // While it exists, no widget asks Kadenz.
	const MAX_BYTES = 307200;

	const UNSUPPORTED = 'unsupported'; // Kadenz answered, but not with the widget.

	/**
	 * Cache key of one widget.
	 *
	 * @param string $url Address including slug and query.
	 * @return string
	 */
	public static function cache_key( $url ) {
		return 'kadenz_' . md5( KADENZ_VERSION . '|' . $url );
	}

	/**
	 * The fragment of one widget.
	 *
	 * @param string $url Address of the .html endpoint.
	 * @return array{status:string,html:string,reason:string} Status is ok, missing or error.
	 */
	public static function get( $url ) {
		if ( ! Fragment::is_allowed_url( $url, Fragment::LINK_BASES ) ) {
			return self::result( 'error' );
		}

		$key   = self::cache_key( $url );
		$now   = time();
		$entry = get_transient( $key );
		$entry = is_array( $entry ) && isset( $entry['status'], $entry['html'], $entry['time'], $entry['retry'] ) ? $entry : null;

		if ( $entry ) {
			if ( 'error' !== $entry['status'] && $now - $entry['time'] < self::FRESH ) {
				return self::result( $entry['status'], $entry['html'] );
			}
			if ( $now < $entry['retry'] ) {
				return self::stale( $entry, $now );
			}
		}

		$paused = get_transient( self::PAUSE_KEY );
		if ( $paused ) {
			return $entry ? self::stale( $entry, $now ) : self::result( 'error', '', (string) $paused );
		}

		// Others get the last copy (or nothing) while this request is running.
		$hold          = $entry ? $entry : self::result( 'error' ) + array( 'time' => $now );
		$hold['retry'] = $now + self::TIMEOUT + 1;
		set_transient( $key, $hold, 'ok' === $hold['status'] ? max( 1, self::STALE - ( $now - $hold['time'] ) ) : self::TIMEOUT + 1 );

		$answer = self::request( $url );

		if ( 'error' !== $answer['status'] ) {
			set_transient(
				$key,
				$answer + array(
					'time'  => $now,
					'retry' => 0,
				),
				'ok' === $answer['status'] ? self::STALE : self::FRESH
			);
			return $answer;
		}

		if ( ! $entry || 'ok' !== $entry['status'] || $now - $entry['time'] >= self::STALE ) {
			$entry = self::result( 'error' ) + array( 'time' => $now );
		}
		$entry['reason'] = $answer['reason'];
		$entry['retry']  = $now + self::PAUSE;
		// The remaining lifetime only: an error never extends the life of a copy.
		set_transient( $key, $entry, 'ok' === $entry['status'] ? self::STALE - ( $now - $entry['time'] ) : self::PAUSE );

		return self::stale( $entry, $now );
	}

	/**
	 * What is shown while Kadenz cannot be asked.
	 *
	 * @param array<string,mixed> $entry Cached entry.
	 * @param int                 $now   Current time.
	 * @return array{status:string,html:string,reason:string}
	 */
	private static function stale( array $entry, $now ) {
		if ( 'ok' === $entry['status'] && $now - $entry['time'] < self::STALE ) {
			return self::result( 'ok', $entry['html'] );
		}
		return self::result( 'error', '', isset( $entry['reason'] ) ? $entry['reason'] : '' );
	}

	/**
	 * One request, without redirects so that it cannot leave the host.
	 *
	 * @param string $url Checked address.
	 * @return array{status:string,html:string,reason:string}
	 */
	private static function request( $url ) {
		$response = wp_safe_remote_get(
			$url,
			array(
				'timeout'             => self::TIMEOUT,
				'redirection'         => 0,
				'limit_response_size' => self::MAX_BYTES + 1,
				// The default of WordPress would name this site.
				'user-agent'          => 'Kadenz-WordPress/' . KADENZ_VERSION,
				'headers'             => array( 'Accept' => 'text/html' ),
			)
		);
		if ( is_wp_error( $response ) ) {
			return self::pause( 'connection failed', self::PAUSE );
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		if ( 404 === $code ) {
			return self::result( 'missing' );
		}

		// Kadenz is busy or down: every widget waits, not only this one.
		if ( 429 === $code || $code >= 500 ) {
			$after = (int) wp_remote_retrieve_header( $response, 'retry-after' );
			return self::pause( 'HTTP ' . $code, min( self::MAX_PAUSE, max( self::PAUSE, $after ) ) );
		}

		$type = wp_remote_retrieve_header( $response, 'content-type' );
		$body = wp_remote_retrieve_body( $response );
		if ( 200 !== $code ) {
			return self::result( 'error', '', 'HTTP ' . $code );
		}
		if ( ! is_string( $type ) || 0 !== stripos( $type, 'text/html' ) || strlen( $body ) > self::MAX_BYTES ) {
			return self::result( 'error', '', 'unexpected answer' );
		}

		$html = Fragment::sanitize( $body );
		// An older or unknown answer counts as not available, never as success.
		return Fragment::is_widget( $html ) ? self::result( 'ok', $html ) : self::result( 'error', '', self::UNSUPPORTED );
	}

	/**
	 * Stops all requests for a while.
	 *
	 * @param string $reason  Why.
	 * @param int    $seconds How long.
	 * @return array{status:string,html:string,reason:string}
	 */
	private static function pause( $reason, $seconds ) {
		set_transient( self::PAUSE_KEY, $reason, $seconds );
		return self::result( 'error', '', $reason );
	}

	/**
	 * A result.
	 *
	 * @param string $status ok, missing or error.
	 * @param string $html   Clean HTML.
	 * @param string $reason Why there is an error.
	 * @return array{status:string,html:string,reason:string}
	 */
	private static function result( $status, $html = '', $reason = '' ) {
		return array(
			'status' => $status,
			'html'   => $html,
			'reason' => $reason,
		);
	}
}
