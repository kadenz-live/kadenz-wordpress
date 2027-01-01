<?php
/**
 * Minimal stand-ins for the WordPress functions the plugin calls.
 *
 * @package Kadenz
 */

define( 'ABSPATH', __DIR__ . '/' );
define( 'KADENZ_VERSION', '0.1.2' );
define( 'KADENZ_PLUGIN_FILE', dirname( __DIR__ ) . '/kadenz.php' );

/**
 * State the stubs read and write.
 */
class Kadenz_Test_State {
	public static $option   = array();
	public static $options  = array();
	public static $locale   = 'de_DE';
	public static $can_edit = false;
	public static $caps     = array();
	public static $is_feed  = false;
	public static $enqueued = array();
	public static $styles   = array();
	public static $version  = '7.2';

	public static $block_styles = array();
	public static $filter       = null;

	public static $transients = array();
	public static $response   = null;
	// Answers by address; an address not listed here gets $response.
	public static $responses  = array();
	public static $on_request = null;
	public static $requests   = array();
	public static $kses       = array();

	public static $uploads   = '';
	public static $scheduled = array();
	public static $actions   = array();
	public static $errors    = array();
	public static $post      = null;
	public static $privacy   = '';

	// Sites of a network; empty stands for a single site.
	public static $sites    = array();
	public static $site     = 1;
	public static $previous = array();

	public static function reset() {
		self::$option   = array();
		self::$options  = array();
		self::$locale   = 'de_DE';
		self::$can_edit = false;
		self::$caps     = array();
		self::$is_feed  = false;
		self::$enqueued = array();
		self::$styles   = array();
		self::$version  = '7.2';

		self::$block_styles = array();
		self::$filter       = null;

		self::$transients = array();
		self::$response   = null;
		self::$responses  = array();
		self::$on_request = null;
		self::$requests   = array();
		self::$kses       = array();

		self::$uploads   = sys_get_temp_dir() . '/kadenz-test-' . uniqid( '', true );
		self::$scheduled = array();
		self::$actions   = array();
		self::$errors    = array();
		self::$post      = null;
		self::$privacy   = '';

		self::$sites    = array();
		self::$site     = 1;
		self::$previous = array();
	}
}

function get_option( $name, $fallback = false ) {
	if ( 'kadenz_options' === $name ) {
		return Kadenz_Test_State::$option;
	}
	return array_key_exists( $name, Kadenz_Test_State::$options ) ? Kadenz_Test_State::$options[ $name ] : $fallback;
}
function update_option( $name, $value, $autoload = null ) {
	Kadenz_Test_State::$options[ $name ] = $value;
	return true;
}
function delete_option( $name ) {
	if ( 'kadenz_options' === $name ) {
		Kadenz_Test_State::$option = array();
	}
	unset( Kadenz_Test_State::$options[ $name ] );
	return true;
}
function determine_locale() {
	return Kadenz_Test_State::$locale;
}
function get_locale() {
	return Kadenz_Test_State::$locale;
}
function current_user_can( $capability ) {
	return 'edit_posts' === $capability ? Kadenz_Test_State::$can_edit : in_array( $capability, Kadenz_Test_State::$caps, true );
}
function is_feed() {
	return Kadenz_Test_State::$is_feed;
}
function wp_register_script( ...$args ) {}
function wp_register_style( ...$args ) {}
function wp_enqueue_script( $handle ) {
	Kadenz_Test_State::$enqueued[] = $handle;
}
function wp_enqueue_style( $handle ) {
	Kadenz_Test_State::$styles[] = $handle;
}
function wp_enqueue_block_style( $block, $args ) {
	Kadenz_Test_State::$block_styles[ $block ] = $args;
}
function get_bloginfo( $show ) {
	return 'version' === $show ? Kadenz_Test_State::$version : '';
}
function add_filter( $hook, $callback, $priority = 10, $args = 1 ) {
	add_action( $hook, $callback, $priority, $args );
}
function apply_filters( $hook, $value, ...$args ) {
	return Kadenz_Test_State::$filter ? call_user_func( Kadenz_Test_State::$filter, $value, ...$args ) : $value;
}
function add_action( $hook, $callback, $priority = 10, $args = 1 ) {
	Kadenz_Test_State::$actions[ $hook ][] = $callback;
}
function add_shortcode( $tag, $callback ) {}
function register_deactivation_hook( $file, $callback ) {
	Kadenz_Test_State::$actions['deactivate'][] = $callback;
}
function plugin_basename( $file ) {
	return 'kadenz/' . basename( $file );
}
function plugins_url( $path, $file ) {
	return 'https://band.example/wp-content/plugins/kadenz/' . $path;
}
function load_plugin_textdomain( ...$args ) {}
function __( $text, $domain = 'default' ) {
	return $text;
}
function esc_html( $text ) {
	return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8', false );
}
function esc_attr( $text ) {
	return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8', false );
}
function esc_url( $url ) {
	return str_replace( array( '&', "'" ), array( '&#038;', '&#039;' ), $url );
}
function esc_html__( $text, $domain = 'default' ) {
	return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8', false );
}
function wp_kses_post( $html ) {
	return $html;
}
function wp_add_privacy_policy_content( $name, $content ) {
	Kadenz_Test_State::$privacy = $content;
}
function add_settings_error( $setting, $code, $message ) {
	Kadenz_Test_State::$errors[] = $code;
}
function wp_get_script_tag( $attributes ) {
	$out = '<script';
	foreach ( $attributes as $name => $value ) {
		$out .= true === $value ? ' ' . $name : ' ' . $name . '="' . esc_url( $value ) . '"';
	}
	return $out . '></script>' . "\n";
}
function shortcode_atts( $pairs, $atts, $shortcode = '' ) {
	$atts = (array) $atts;
	$out  = array();
	foreach ( $pairs as $name => $fallback ) {
		$out[ $name ] = array_key_exists( $name, $atts ) ? $atts[ $name ] : $fallback;
	}
	return $out;
}
function is_singular() {
	return null !== Kadenz_Test_State::$post;
}
function get_post() {
	return Kadenz_Test_State::$post;
}
function has_block( $name, $post = null ) {
	return false !== strpos( $post->post_content, '<!-- wp:' . $name );
}
function has_shortcode( $content, $tag ) {
	return false !== strpos( $content, '[' . $tag );
}

function get_transient( $key ) {
	if ( ! isset( Kadenz_Test_State::$transients[ $key ] ) ) {
		return false;
	}
	return Kadenz_Test_State::$transients[ $key ]['value'];
}
function set_transient( $key, $value, $ttl ) {
	Kadenz_Test_State::$transients[ $key ] = array(
		'value' => $value,
		'ttl'   => $ttl,
	);
}
function delete_transient( $key ) {
	unset( Kadenz_Test_State::$transients[ $key ] );
}
function wp_safe_remote_get( $url, $args ) {
	Kadenz_Test_State::$requests[] = array( $url, $args );
	if ( Kadenz_Test_State::$on_request ) {
		call_user_func( Kadenz_Test_State::$on_request, $url );
	}
	return array_key_exists( $url, Kadenz_Test_State::$responses ) ? Kadenz_Test_State::$responses[ $url ] : Kadenz_Test_State::$response;
}
// No response configured stands for a failed connection.
function is_wp_error( $thing ) {
	return null === $thing;
}
function wp_remote_retrieve_response_code( $response ) {
	return $response['code'];
}
function wp_remote_retrieve_header( $response, $header ) {
	if ( 'content-type' === $header ) {
		return $response['type'];
	}
	return isset( $response[ $header ] ) ? $response[ $header ] : '';
}
function wp_remote_retrieve_body( $response ) {
	return $response['body'];
}
// Records the call and passes the text through: the tests then show what the
// plugin's own second pass does, not what WordPress does.
function wp_kses( $html, $allowed, $protocols ) {
	Kadenz_Test_State::$kses[] = array( $allowed, $protocols );
	return $html;
}

function wp_upload_dir( $time = null, $create = true ) {
	return array(
		'basedir' => Kadenz_Test_State::$uploads . ( 1 === Kadenz_Test_State::$site ? '' : '/sites/' . Kadenz_Test_State::$site ),
		'baseurl' => 'https://band.example/wp-content/uploads',
		'error'   => false,
	);
}
function is_multisite() {
	return array() !== Kadenz_Test_State::$sites;
}
function get_sites( $args ) {
	return Kadenz_Test_State::$sites;
}
function switch_to_blog( $site ) {
	Kadenz_Test_State::$previous[] = Kadenz_Test_State::$site;
	Kadenz_Test_State::$site       = $site;
}
function restore_current_blog() {
	Kadenz_Test_State::$site = array_pop( Kadenz_Test_State::$previous );
}
function set_url_scheme( $url ) {
	return $url;
}
function wp_mkdir_p( $path ) {
	return is_dir( $path ) || mkdir( $path, 0777, true );
}
function wp_delete_file( $file ) {
	return is_file( $file ) && unlink( $file );
}
function wp_get_image_mime( $file ) {
	$head = (string) file_get_contents( $file, false, null, 0, 12 );
	if ( 0 === strpos( $head, "\xFF\xD8\xFF" ) ) {
		return 'image/jpeg';
	}
	if ( 0 === strpos( $head, "\x89PNG" ) ) {
		return 'image/png';
	}
	return 'RIFF' === substr( $head, 0, 4 ) && 'WEBP' === substr( $head, 8, 4 ) ? 'image/webp' : false;
}
function wp_next_scheduled( $hook ) {
	return isset( Kadenz_Test_State::$scheduled[ $hook ] ) ? Kadenz_Test_State::$scheduled[ $hook ] : false;
}
function wp_schedule_event( $time, $recurrence, $hook ) {
	Kadenz_Test_State::$scheduled[ $hook ] = $time;
}
function wp_clear_scheduled_hook( $hook ) {
	unset( Kadenz_Test_State::$scheduled[ $hook ] );
}

foreach ( array( 'options', 'fragment', 'fetcher', 'pictures', 'renderer', 'shortcode', 'social-icon', 'settings-page', 'privacy' ) as $kadenz_file ) {
	$kadenz_path = dirname( __DIR__ ) . '/includes/class-' . $kadenz_file . '.php';
	if ( is_file( $kadenz_path ) ) {
		require_once $kadenz_path;
	}
}
