<?php
/**
 * Tests of the fetcher: cache key, request and error cases.
 *
 * @package Kadenz
 */

use Kadenz\Embed\Fetcher;
use PHPUnit\Framework\TestCase;

class FetcherTest extends TestCase {

	const URL  = 'https://kadenz.live/api/v1/embed/account/my-band.html?lang=de';
	const BODY = '<section class="k k-dark">ok</section>';

	protected function setUp(): void {
		Kadenz_Test_State::reset();
	}

	private function answer( $code = 200, $type = 'text/html', $body = self::BODY ) {
		Kadenz_Test_State::$response = array(
			'code' => $code,
			'type' => $type,
			'body' => $body,
		);
	}

	private function age( $seconds ) {
		$key = Fetcher::cache_key( self::URL );

		Kadenz_Test_State::$transients[ $key ]['value']['time'] -= $seconds;
		Kadenz_Test_State::$transients[ $key ]['value']['retry'] = 0;
	}

	public function test_the_cache_key_depends_on_slug_and_query() {
		$this->assertSame( Fetcher::cache_key( self::URL ), Fetcher::cache_key( self::URL ) );
		$this->assertNotSame( Fetcher::cache_key( self::URL ), Fetcher::cache_key( self::URL . '&count=2' ) );
		$this->assertNotSame( Fetcher::cache_key( self::URL ), Fetcher::cache_key( str_replace( 'my-band', 'other', self::URL ) ) );
		$this->assertLessThanOrEqual( 172, strlen( Fetcher::cache_key( self::URL ) ) );
	}

	public function test_requests_once_in_five_minutes_without_naming_the_site() {
		$this->answer();

		Fetcher::get( self::URL );
		$second = Fetcher::get( self::URL );

		$this->assertSame( self::BODY, $second['html'] );
		$this->assertCount( 1, Kadenz_Test_State::$requests );
		$args = Kadenz_Test_State::$requests[0][1];
		$this->assertSame( 'Kadenz-WordPress/' . KADENZ_VERSION, $args['user-agent'] );
		$this->assertSame( 3, $args['timeout'] );
		$this->assertSame( 0, $args['redirection'] );
	}

	public function test_never_requests_another_host() {
		$this->assertSame( 'error', Fetcher::get( 'https://example.com/x' )['status'] );
		$this->assertSame( 'error', Fetcher::get( 'http://kadenz.live/x' )['status'] );
		$this->assertSame( array(), Kadenz_Test_State::$requests );
	}

	/**
	 * @dataProvider bad_answers
	 */
	public function test_refuses_other_answers( $code, $type, $body ) {
		$this->answer( $code, $type, $body );

		$this->assertSame( 'error', Fetcher::get( self::URL )['status'] );
	}

	public function bad_answers() {
		return array(
			array( 500, 'text/html', self::BODY ),
			array( 302, 'text/html', self::BODY ),
			array( 200, 'application/json', self::BODY ),
			array( 200, 'text/html', self::BODY . str_repeat( 'x', Fetcher::MAX_BYTES ) ),
		);
	}

	public function test_a_404_replaces_the_copy() {
		$this->answer();
		Fetcher::get( self::URL );
		$this->age( Fetcher::FRESH );
		$this->answer( 404 );

		$this->assertSame( 'missing', Fetcher::get( self::URL )['status'] );
	}

	public function test_an_error_shows_the_last_copy_without_extending_it() {
		$this->answer();
		Fetcher::get( self::URL );
		$this->age( 600 );
		Kadenz_Test_State::$response = null;

		$this->assertSame( self::BODY, Fetcher::get( self::URL )['html'] );
		$this->assertLessThanOrEqual( Fetcher::STALE - 600, Kadenz_Test_State::$transients[ Fetcher::cache_key( self::URL ) ]['ttl'] );
	}

	public function test_after_one_hour_an_error_shows_nothing() {
		$this->answer();
		Fetcher::get( self::URL );
		$this->age( Fetcher::STALE );
		Kadenz_Test_State::$response = null;

		$this->assertSame( '', Fetcher::get( self::URL )['html'] );
	}

	public function test_no_new_request_right_after_an_error() {
		Fetcher::get( self::URL );
		Fetcher::get( self::URL );

		$this->assertCount( 1, Kadenz_Test_State::$requests );
	}

	public function test_the_list_of_an_older_kadenz_is_not_a_success() {
		$this->answer( 200, 'text/html', '<section class="kadenz-embed"><ul></ul></section>' );

		$answer = Fetcher::get( self::URL );

		$this->assertSame( 'error', $answer['status'] );
		$this->assertSame( Fetcher::UNSUPPORTED, $answer['reason'] );
	}

	public function test_others_do_not_wait_while_one_request_runs() {
		$this->answer();
		Fetcher::get( self::URL );
		$this->age( Fetcher::FRESH );

		$second                        = null;
		Kadenz_Test_State::$on_request = static function () use ( &$second ) {
			Kadenz_Test_State::$on_request = null;
			$second                        = Fetcher::get( self::URL );
		};
		Fetcher::get( self::URL );

		$this->assertSame( self::BODY, $second['html'] );
		$this->assertCount( 2, Kadenz_Test_State::$requests );
	}

	/**
	 * @dataProvider outages
	 */
	public function test_an_outage_pauses_every_widget( $response ) {
		Kadenz_Test_State::$response = $response;

		Fetcher::get( self::URL );
		Fetcher::get( self::URL . '&count=2' );

		$this->assertCount( 1, Kadenz_Test_State::$requests );
	}

	public function outages() {
		$answer = array(
			'type' => 'text/html',
			'body' => '',
		);
		return array(
			'no connection' => array( null ),
			'busy'          => array( array( 'code' => 429 ) + $answer ),
			'down'          => array( array( 'code' => 503 ) + $answer ),
		);
	}

	public function test_retry_after_lengthens_the_pause_up_to_a_limit() {
		Kadenz_Test_State::$response = array(
			'code'        => 429,
			'type'        => 'text/html',
			'body'        => '',
			'retry-after' => '99999',
		);

		Fetcher::get( self::URL );

		$this->assertSame( Fetcher::MAX_PAUSE, Kadenz_Test_State::$transients[ Fetcher::PAUSE_KEY ]['ttl'] );
	}
}
