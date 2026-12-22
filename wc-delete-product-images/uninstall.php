<?php
/**
 * Removes the plugin's data when the plugin is deleted.
 *
 * @package wc-delete-product-images
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;

delete_option( 'uprise_wc_delete_images_enabled' );
delete_metadata( 'user', 0, $wpdb->get_blog_prefix() . 'uprise_delete_images_notices', '', true );
