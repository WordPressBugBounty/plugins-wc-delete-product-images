<?php
/**
 * Plugin Name:          Delete product images for WooCommerce
 * Plugin URI:           https://uprise.ro/dezvoltari/dezvoltari-wp-woo/#wc-delete-product-images
 * Description:          Deletes a product's featured, gallery and variation images when the product is permanently deleted. Images still used elsewhere are kept.
 * Version:              3.1
 * Requires at least:    4.7
 * Requires PHP:         7.4
 * Author:               Eduard V. Doloc
 * Author URI:           https://uprise.ro
 * License:              GPLv2 or later
 * License URI:          https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:          wc-delete-product-images
 * Requires Plugins:     woocommerce
 * WC requires at least: 3.0
 * WC tested up to:      11.4
 *
 * @package wc-delete-product-images
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Define plugin constants.
define( 'UPRISE_WC_DELETE_IMAGES_VERSION', '3.1' );
define( 'UPRISE_WC_DELETE_IMAGES_MIN_WC_VERSION', '3.0.0' );

add_action( 'before_woocommerce_init', 'uprise_wc_delete_images_declare_hpos' );

// Initialize the plugin.
add_action( 'plugins_loaded', 'uprise_wc_delete_images_init' );

function uprise_wc_delete_images_declare_hpos() {
	if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
	}
}

/**
 * Get WooCommerce logger instance
 *
 * @return WC_Logger
 */
function uprise_get_wc_logger() {
	static $logger = null;

	if ( null === $logger ) {
		$logger = wc_get_logger();
	}

	return $logger;
}

/**
 * Log message to WooCommerce logs
 *
 * @param string $message Message to log.
 * @param string $level One of: emergency, alert, critical, error, warning, notice, info, debug.
 *
 * @return void
 */
function uprise_wc_log( $message, $level = 'error' ) {
	$logger  = uprise_get_wc_logger();
	$context = array( 'source' => 'wc-delete-product-images' );
	$logger->log( $level, $message, $context );
}

/**
 * Initialize plugin functionality
 *
 * @return void
 */
function uprise_wc_delete_images_init() {
	// Check if WooCommerce is active.
	if ( ! class_exists( 'WooCommerce' ) ) {
		return;
	}

	add_action( 'admin_notices', 'uprise_wc_delete_images_skipped_notice' );

	// Admin bar toggle.
	add_action( 'admin_bar_menu', 'uprise_wc_delete_images_admin_bar', 100 );

	// Handle toggle action.
	add_action( 'init', 'uprise_wc_delete_images_handle_toggle' );

	// Check WooCommerce version.
	if ( version_compare( WC_VERSION, UPRISE_WC_DELETE_IMAGES_MIN_WC_VERSION, '<' ) ) {
		add_action( 'admin_notices', 'uprise_wc_delete_images_wc_version_notice' );

		return;
	}

	// Hook into product deletion.
	add_action( 'before_delete_post', 'uprise_wc_delete_product_images', 10, 1 );
}

/**
 * Display admin notice for minimum WooCommerce version
 *
 * @return void
 */
function uprise_wc_delete_images_wc_version_notice() {
	?>
	<div class="error">
		<p>
		<?php
		echo esc_html(
			sprintf(
				/* translators: %s: minimum WooCommerce version. */
				__( 'Delete Product Images for WooCommerce requires WooCommerce %s or higher. Please update WooCommerce to use this plugin.', 'wc-delete-product-images' ),
				UPRISE_WC_DELETE_IMAGES_MIN_WC_VERSION
			)
		);
		?>
		</p>
	</div>
	<?php
}

function uprise_wc_delete_images_used_elsewhere( $image_id, $post_id ) {
	global $wpdb;

	// Check featured image usage (ignore products in trash).
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Must reflect the database at the moment of deletion.
	$used_as_thumb = $wpdb->get_var(
		$wpdb->prepare(
			"SELECT pm.post_id FROM {$wpdb->postmeta} pm
			INNER JOIN {$wpdb->posts} p ON pm.post_id = p.ID
			WHERE pm.meta_key = '_thumbnail_id'
			AND pm.meta_value = %d
			AND pm.post_id != %d
			AND p.post_parent != %d
			AND p.post_status != 'trash'
			LIMIT 1",
			$image_id,
			$post_id,
			$post_id
		)
	);

	// Check gallery usage (ignore products in trash).
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Must reflect the database at the moment of deletion.
	$used_in_gallery = $wpdb->get_var(
		$wpdb->prepare(
			"SELECT pm.post_id FROM {$wpdb->postmeta} pm
			INNER JOIN {$wpdb->posts} p ON pm.post_id = p.ID
			WHERE pm.meta_key = '_product_image_gallery'
			AND pm.meta_value LIKE %s
			AND pm.post_id != %d
			AND p.post_status != 'trash'
			LIMIT 1",
			'%' . $wpdb->esc_like( $image_id ) . '%',
			$post_id
		)
	);

	return $used_as_thumb ? $used_as_thumb : $used_in_gallery;
}

/**
 * Deletes product featured and gallery images when a product is deleted.
 *
 * @param int $post_id The ID of the product being deleted.
 *
 * @return void
 */
function uprise_wc_delete_product_images( $post_id ) {
	try {
		uprise_wc_log( sprintf( 'START delete process for post ID %d', $post_id ), 'info' );

		// Check if feature is disabled.
		if ( 'yes' !== get_option( 'uprise_wc_delete_images_enabled', 'yes' ) ) {
			uprise_wc_log( 'Image deletion is disabled via admin toggle.', 'notice' );

			return;
		}

		// Verify it's a product.
		if ( 'product' !== get_post_type( $post_id ) ) {
			$parent_id = uprise_wc_delete_images_trashed_parent( $post_id );

			if ( $parent_id ) {
				$image_id = get_post_thumbnail_id( $post_id );

				uprise_wc_log( sprintf( 'Collected images for variation %d of product %d: %s', $post_id, $parent_id, $image_id ? $image_id : '' ), 'info' );

				uprise_wc_delete_images_process( $parent_id, $image_id ? array( $image_id ) : array() );

				return;
			}

			uprise_wc_log( sprintf( 'Skipping ID %d - not a product (type: %s)', $post_id, get_post_type( $post_id ) ), 'debug' );

			return;
		}

		// Extra safety: only continue when the product is already in Trash.
		if ( 'trash' !== get_post_status( $post_id ) ) {
			uprise_wc_log( sprintf( 'Skipping ID %d - not permanently deleted (status: %s)', $post_id, get_post_status( $post_id ) ), 'debug' );

			return;
		}

		uprise_wc_delete_images_parent_processed( $post_id, true );

		// Get product object.
		$product = wc_get_product( $post_id );

		uprise_wc_log( sprintf( 'Product object loaded for ID %d', $post_id ), 'info' );

		// Failsafe check.
		if ( ! $product ) {
			uprise_wc_log( sprintf( 'Failed to get product with ID: %d', absint( $post_id ) ) );

			return;
		}

		// Collect all image IDs (featured, gallery, variations).
		$featured_image_id   = $product->get_image_id();
		$image_galleries_id  = $product->get_gallery_image_ids();
		$variation_image_ids = array();

		if ( $product->is_type( 'variable' ) ) {
			$variation_ids = get_posts(
				array(
					'post_parent'    => $post_id,
					'post_type'      => 'product_variation',
					'post_status'    => get_post_stati(),
					'posts_per_page' => -1,
					'orderby'        => array(
						'menu_order' => 'ASC',
						'ID'         => 'ASC',
					),
					'fields'         => 'ids',
				)
			);

			foreach ( $variation_ids as $variation_id ) {
				$variation = wc_get_product( $variation_id );
				if ( $variation ) {
					$vid = $variation->get_image_id();
					if ( $vid ) {
						$variation_image_ids[] = $vid;
					}
				}
			}
		}

		$all_image_ids = array_unique(
			array_filter(
				array_merge(
					array( $featured_image_id ),
					$image_galleries_id,
					$variation_image_ids
				)
			)
		);

		uprise_wc_log( sprintf( 'Collected images for product %d: %s', $post_id, implode( ',', $all_image_ids ) ), 'info' );

		uprise_wc_delete_images_process( $post_id, $all_image_ids );
	} catch ( Exception $e ) {
		uprise_wc_log(
			sprintf(
				'Error deleting product images for product %d: %s',
				absint( $post_id ),
				esc_html( $e->getMessage() )
			)
		);

		return;
	}
}

function uprise_wc_delete_images_process( $post_id, $all_image_ids ) {
	// Check if any image is used elsewhere.
	foreach ( $all_image_ids as $image_id ) {
		uprise_wc_log( sprintf( 'Checking usage for image ID %d (product %d)', $image_id, $post_id ), 'debug' );

		$used_by = uprise_wc_delete_images_used_elsewhere( $image_id, $post_id );

		if ( $used_by ) {
			uprise_wc_delete_images_queue_notice( $post_id, $image_id, $used_by );

			uprise_wc_log(
				sprintf(
					'Skipped deletion for product %d because image %d is used elsewhere (product %d)',
					$post_id,
					$image_id,
					$used_by
				),
				'warning'
			);

			continue;
		}
	}

	// Re-check and collect skipped images before deletion.
	$skipped_images = array();
	// Collect skipped images again (same logic but store IDs).
	foreach ( $all_image_ids as $image_id ) {
		if ( uprise_wc_delete_images_used_elsewhere( $image_id, $post_id ) ) {
			$skipped_images[] = $image_id;
		}
	}

	// Delete all collected images safely, skipping shared images.
	foreach ( $all_image_ids as $image_id ) {
		if ( in_array( $image_id, $skipped_images, true ) ) {
			uprise_wc_log( sprintf( 'Skipping delete for shared image ID %d (product %d)', $image_id, $post_id ), 'warning' );
			continue;
		}
		uprise_wc_log( sprintf( 'Attempting to delete image ID %d for product %d', $image_id, $post_id ), 'info' );
		if ( wp_attachment_is_image( $image_id ) ) {
			$result = wp_delete_attachment( $image_id, true );

			if ( is_wp_error( $result ) ) {
				uprise_wc_log(
					sprintf(
						'Failed to delete image (ID: %d) for product %d: %s',
						$image_id,
						$post_id,
						$result->get_error_message()
					)
				);
			} else {
				uprise_wc_log(
					sprintf(
						'Deleted image (ID: %d) for product %d',
						$image_id,
						$post_id
					),
					'info'
				);
			}
		}
	}
}

function uprise_wc_delete_images_parent_processed( $product_id, $mark = false ) {
	static $processed = array();

	if ( $mark ) {
		$processed[ $product_id ] = true;
	}

	return isset( $processed[ $product_id ] );
}

function uprise_wc_delete_images_trashed_parent( $post_id ) {
	if ( 'product_variation' !== get_post_type( $post_id ) || 'trash' !== get_post_status( $post_id ) ) {
		return 0;
	}

	$parent_id = wp_get_post_parent_id( $post_id );

	if ( ! $parent_id || 'product' !== get_post_type( $parent_id ) || 'trash' !== get_post_status( $parent_id ) || uprise_wc_delete_images_parent_processed( $parent_id ) ) {
		return 0;
	}

	return $parent_id;
}

function uprise_wc_delete_images_queue_notice( $post_id, $image_id, $used_by ) {
	$user_id = get_current_user_id();

	if ( ! $user_id ) {
		return;
	}

	$queue = get_user_option( 'uprise_delete_images_notices', $user_id );

	if ( ! is_array( $queue ) || ! isset( $queue['items'], $queue['more'] ) || ! is_array( $queue['items'] ) ) {
		$queue = array(
			'items' => array(),
			'more'  => 0,
		);
	}

	if ( count( $queue['items'] ) < 10 ) {
		$queue['items'][] = array( (int) $post_id, (int) $image_id, (int) $used_by );
	} else {
		$queue['more'] = (int) $queue['more'] + 1;
	}

	update_user_option( $user_id, 'uprise_delete_images_notices', $queue );
}

function uprise_wc_delete_images_skipped_notice() {
	$user_id = get_current_user_id();
	$queue   = get_user_option( 'uprise_delete_images_notices', $user_id );

	if ( false === $queue ) {
		return;
	}

	delete_user_option( $user_id, 'uprise_delete_images_notices' );

	if ( ! is_array( $queue ) || empty( $queue['items'] ) || ! is_array( $queue['items'] ) ) {
		return;
	}

	echo '<div class="notice notice-warning">';

	foreach ( $queue['items'] as $item ) {
		if ( ! is_array( $item ) || ! isset( $item[0], $item[1], $item[2] ) ) {
			continue;
		}

		echo '<p>' . esc_html(
			sprintf(
				/* translators: 1: image ID, 2: ID of the product that still uses the image, 3: ID of the deleted product. */
				__( 'Image #%1$d was kept because product #%2$d still uses it. It belonged to the deleted product #%3$d.', 'wc-delete-product-images' ),
				$item[1],
				$item[2],
				$item[0]
			)
		) . '</p>';
	}

	if ( ! empty( $queue['more'] ) ) {
		echo '<p>' . esc_html(
			sprintf(
				/* translators: %s: number of images. */
				_n(
					'%s more shared image was kept. Every skipped image is listed in WooCommerce > Status > Logs.',
					'%s more shared images were kept. Every skipped image is listed in WooCommerce > Status > Logs.',
					(int) $queue['more'],
					'wc-delete-product-images'
				),
				number_format_i18n( (int) $queue['more'] )
			)
		) . '</p>';
	}

	echo '</div>';
}

function uprise_wc_delete_images_admin_bar( $wp_admin_bar ) {

	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$enabled = get_option( 'uprise_wc_delete_images_enabled', 'yes' );

	$title = 'yes' === $enabled
		? '🟢 ' . esc_html__( 'Delete Product Images: ON', 'wc-delete-product-images' )
		: '🔴 ' . esc_html__( 'Delete Product Images: OFF', 'wc-delete-product-images' );

	$url = wp_nonce_url(
		admin_url( '?uprise_delete_images=' . ( 'yes' === $enabled ? 'off' : 'on' ) ),
		'uprise_toggle_delete_images'
	);

	$wp_admin_bar->add_node(
		array(
			'id'    => 'uprise_delete_images_toggle',
			'title' => $title,
			'href'  => $url,
		)
	);
}

function uprise_wc_delete_images_handle_toggle() {

	if ( ! isset( $_GET['uprise_delete_images'] ) ) {
		return;
	}

	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	if ( ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'uprise_toggle_delete_images' ) ) {
		add_action( 'admin_notices', 'uprise_wc_delete_images_expired_link_notice' );

		return;
	}

	$states = array(
		'on'  => 'yes',
		'off' => 'no',
	);
	$state  = sanitize_key( wp_unslash( $_GET['uprise_delete_images'] ) );

	if ( ! isset( $states[ $state ] ) ) {
		return;
	}

	update_option( 'uprise_wc_delete_images_enabled', $states[ $state ] );

	$redirect = wp_get_referer();

	if ( ! $redirect ) {
		$redirect = admin_url();
	}

	wp_safe_redirect( remove_query_arg( array( 'uprise_delete_images', '_wpnonce' ), $redirect ) );
	exit;
}

function uprise_wc_delete_images_expired_link_notice() {
	echo '<div class="notice notice-warning"><p>' . esc_html__( 'The link you followed has expired, so image deletion was left as it was. Click the toggle in the admin bar again.', 'wc-delete-product-images' ) . '</p></div>';
}
