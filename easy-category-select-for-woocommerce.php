<?php
/**
 * Plugin Name: Easy Category Select for WooCommerce
 * Plugin URI: https://github.com/maikunari/easy-category-select-for-woocommerce
 * Description: Adds a search box to the WooCommerce product categories meta box for easier category selection.
 * Version: 1.0
 * Author: Sonic Pixel
 * Author URI: https://sonicpixel.io
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: easy-category-select-for-woocommerce
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Requires Plugins: woocommerce
 * WC requires at least: 7.0
 * WC tested up to:   11.3
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action(
	'before_woocommerce_init',
	function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
		}
	}
);

add_action( 'admin_footer', 'easy_category_select_for_woocommerce_add_search_box' );

/**
 * Print a category search box on the product edit screen.
 */
function easy_category_select_for_woocommerce_add_search_box() {
	global $post_type;
	if ( $post_type !== 'product' ) {
		return;
	}

	// Get all product categories with hierarchy.
	$categories = get_terms(
		array(
			'taxonomy'     => 'product_cat',
			'hide_empty'   => false,
			'hierarchical' => true,
		)
	);

	// Build a map of category IDs to their full path.
	$category_paths = array();
	if ( ! is_wp_error( $categories ) ) {
		foreach ( $categories as $category ) {
			$path    = array();
			$current = $category;
			while ( $current->parent != 0 ) {
				$parent = get_term( $current->parent, 'product_cat' );
				if ( is_wp_error( $parent ) || ! $parent ) {
					break;
				}
				array_unshift( $path, $parent->name );
				$current = $parent;
			}
			array_unshift( $path, $current->name );
			$category_paths[ $category->term_id ] = implode( ' > ', $path );
		}
	}

	?>
	<script>
		jQuery(document).ready(function($) {
			// Add search box at the top of the 'All categories' tab content panel so it shows only when this tab is active
			var searchBox = '<div style="margin-bottom: 10px; margin-top: 10px; position: sticky; top: 0; background: #fff; z-index: 10; padding: 5px 0; border-bottom: 1px solid #ddd;">' +
				'<input type="text" id="product_cat_search" placeholder="<?php echo esc_js( esc_attr__( 'Search categories...', 'easy-category-select-for-woocommerce' ) ); ?>" style="width: 100%; padding: 5px;" />' +
				'<div id="category_path" style="margin-top: 5px; font-style: italic; color: #555;"></div>' +
			'</div>';
			var $target = $('#product_cat-all');
			if ($target.length) {
				$target.prepend(searchBox); // Place it at the top of the 'All categories' tab content
				$target.css('min-height', 'calc(350px)'); // Set min-height to 350px
			} else {
				$('#taxonomy-product_cat .tabs-panel').prepend(searchBox); // Fallback to the top of any tab content panel
			}

			// Prevent page reload on Enter key in search field
			$('#product_cat_search').on('keypress', function(e) {
				if (e.which === 13) { // Enter key
					e.preventDefault(); // Prevent form submission/page reload
				}
			});

			// Store category paths
			var categoryPaths = <?php echo wp_json_encode( $category_paths ); ?>;

			// Filter categories as you type
			$('#product_cat_search').on('keyup', function() {
				var searchTerm = $(this).val().toLowerCase();
				$('#product_catchecklist li').each(function() {
					var label = $(this).find('label').text().toLowerCase();
					if (label.indexOf(searchTerm) === -1) {
						$(this).hide();
					} else {
						$(this).show();
					}
				});
			});

			// Show category path when a category is checked
			$('#product_catchecklist input[type="checkbox"]').on('change', function() {
				var catId = $(this).val();
				if ($(this).is(':checked') && categoryPaths[catId]) {
					$('#category_path').text('<?php echo esc_js( __( 'Path:', 'easy-category-select-for-woocommerce' ) ); ?> ' + categoryPaths[catId]);
				} else {
					$('#category_path').text('');
				}
			});
		});
	</script>
	<?php
}
