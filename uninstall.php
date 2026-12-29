<?php
/**
 * Removes everything the plugin has stored: settings, cached answers, picture
 * copies and the hourly task.
 *
 * @package Kadenz
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

require_once __DIR__ . '/includes/class-pictures.php';

if ( ! function_exists( 'kadenz_uninstall_site' ) ) {
	/**
	 * Cleans the current site.
	 */
	function kadenz_uninstall_site() {
		global $wpdb;

		\Kadenz\Embed\Pictures::delete_all();
		delete_option( 'kadenz_options' );

		// WordPress removes expired transients only now and then.
		$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
				$wpdb->esc_like( '_transient_kadenz_' ) . '%',
				$wpdb->esc_like( '_transient_timeout_kadenz_' ) . '%'
			)
		);
	}
}

if ( is_multisite() ) {
	$kadenz_sites = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);
	foreach ( $kadenz_sites as $kadenz_site ) {
		switch_to_blog( $kadenz_site );
		kadenz_uninstall_site();
		restore_current_blog();
	}
} else {
	kadenz_uninstall_site();
}
