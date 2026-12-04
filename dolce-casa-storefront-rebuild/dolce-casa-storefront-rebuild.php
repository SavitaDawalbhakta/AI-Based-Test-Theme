<?php

/**
 * Plugin Name: Dolce Casa Storefront Rebuild
 * Description: Mobile-first WooCommerce storefront, tiramisu catalogue, pickup cart and checkout presentation for Dolce Casa.
 * Version: 1.0.3
 * Requires Plugins: woocommerce
 * Text Domain: dolce-casa-storefront-rebuild
 */

if (!defined('ABSPATH')) {
	exit;
}

final class Dolce_Casa_Storefront_Rebuild
{
	public static function boot()
	{
		add_action('wp_enqueue_scripts', array(__CLASS__, 'assets'), 30);
		add_filter('template_include', array(__CLASS__, 'template'), 1000);
		add_filter('woocommerce_checkout_fields', array(__CLASS__, 'checkout_fields'), 30);
		add_filter('woocommerce_cart_needs_shipping', '__return_false', 30);
		if (class_exists('Dolce_Casa_Commerce')) {
			remove_action('woocommerce_after_cart_table', array('Dolce_Casa_Commerce', 'pickup_notice'));
			remove_action('woocommerce_before_cart_totals', array('Dolce_Casa_Commerce', 'pickup_notice'));
			remove_action('woocommerce_review_order_before_submit', array('Dolce_Casa_Commerce', 'pickup_notice'));
		}
	}

	public static function assets()
	{
		wp_enqueue_style('dolce-casa-storefront-rebuild', plugin_dir_url(__FILE__) . 'assets/storefront.css', array(), '1.0.3');
	}

	public static function template($template)
	{
		if (!class_exists('WooCommerce')) {
			return $template;
		}
		$managed = is_front_page() || is_page('products') || is_post_type_archive('dolce_product') || is_shop() || is_product() || is_cart() || is_checkout();
		if (!$managed) {
			return $template;
		}
		$file = plugin_dir_path(__FILE__) . 'templates/storefront.php';
		return file_exists($file) ? $file : $template;
	}

	public static function checkout_fields($fields)
	{
		foreach (array('billing_company', 'billing_last_name', 'billing_address_1', 'billing_address_2', 'billing_city', 'billing_state', 'billing_postcode', 'billing_country') as $key) {
			unset($fields['billing'][$key]);
		}
		if (isset($fields['billing']['billing_first_name'])) {
			$fields['billing']['billing_first_name']['label'] = __('Name', 'dolce-casa-storefront-rebuild');
			$fields['billing']['billing_first_name']['required'] = true;
			$fields['billing']['billing_first_name']['priority'] = 10;
		}
		if (isset($fields['billing']['billing_email'])) {
			$fields['billing']['billing_email']['priority'] = 20;
			$fields['billing']['billing_email']['required'] = true;
		}
		if (isset($fields['billing']['billing_phone'])) {
			$fields['billing']['billing_phone']['priority'] = 30;
			$fields['billing']['billing_phone']['required'] = true;
		}
		if (isset($fields['order']['order_comments'])) {
			$fields['order']['order_comments']['label'] = __('Order notes (optional)', 'dolce-casa-storefront-rebuild');
			$fields['order']['order_comments']['placeholder'] = __('Anything we should know about your order?', 'dolce-casa-storefront-rebuild');
		}
		if (empty($fields['order']['dolce_pickup_datetime'])) {
			$fields['order']['dolce_pickup_datetime'] = array(
				'type' => 'datetime-local',
				'label' => __('Preferred pickup date and time (optional)', 'dolce-casa-storefront-rebuild'),
				'required' => false,
				'class' => array('form-row-wide'),
				'priority' => 5,
				'custom_attributes' => array('min' => wp_date('Y-m-d\\TH:i', current_time('timestamp') + DAY_IN_SECONDS)),
				'description' => __('Please book at least 24 hours ahead. We will confirm your pickup slot by email.', 'dolce-casa-storefront-rebuild'),
			);
		}
		return $fields;
	}
}

add_action('plugins_loaded', array('Dolce_Casa_Storefront_Rebuild', 'boot'), 40);

function dc_rebuild_asset($filename)
{
	$theme_file = get_stylesheet_directory() . '/assets/' . $filename;
	if (file_exists($theme_file)) {
		return get_stylesheet_directory_uri() . '/assets/' . rawurlencode($filename);
	}
	return plugins_url('assets/' . rawurlencode($filename), __FILE__);
}

function dc_rebuild_pickup_panel()
{
	if (shortcode_exists('dolce_pickup_notice')) {
		return do_shortcode('[dolce_pickup_notice]');
	}
	$address = 'E-1106 Indradhanu Apartment, Vanaz Corner, Kothrud, Pune 411038';
	$map = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($address);
	return '<section class="dc-pickup"><strong>Pickup only — no delivery</strong><p>' . esc_html($address) . '</p><p>Pickup hours: Daily, 12 pm–6 pm</p><a href="' . esc_url($map) . '" target="_blank" rel="noopener">Open in Google Maps ↗</a></section>';
}

function dc_rebuild_header($eyebrow = 'Handmade tiramisu, made with amore')
{
	$cart_count = function_exists('WC') && WC()->cart ? WC()->cart->get_cart_contents_count() : 0;
?>
	<!doctype html>
	<html <?php language_attributes(); ?>>

	<head>
		<meta charset="<?php bloginfo('charset'); ?>">
		<meta name="viewport" content="width=device-width, initial-scale=1"><?php wp_head(); ?>
	</head>

	<body <?php body_class('dc-storefront-body'); ?>><?php wp_body_open(); ?>
		<div class="dc-announcement"><span>SMALL BATCH · BIG AMORE</span><span>Pickup in Kothrud, Pune</span></div>
		<header class="dc-header"><a class="dc-brand" href="<?php echo esc_url(home_url('/')); ?>" aria-label="Dolce Casa home"><span class="dc-brand-mark">d<span>·</span>c</span><span><strong>dolce casa</strong><small>MADE WITH AMORE</small></span></a>
			<nav class="dc-nav" aria-label="Main navigation"><a href="<?php echo esc_url(home_url('/products/')); ?>">Our tiramisu</a><a href="<?php echo esc_url(wc_get_cart_url()); ?>">Cart<?php if ($cart_count) {
																																																	echo ' (' . esc_html($cart_count) . ')';
																																																} ?></a></nav><a class="dc-header-cta" href="<?php echo esc_url(home_url('/products/')); ?>">Order tiramisu <span>↗</span></a>
		</header>
		<div class="dc-page-kicker"><?php echo esc_html($eyebrow); ?></div>
	<?php
}

function dc_rebuild_footer()
{
	?><footer class="dc-footer">
			<div class="dc-footer-brand"><a class="dc-brand dc-brand-light" href="<?php echo esc_url(home_url('/')); ?>"><span class="dc-brand-mark">d<span>·</span>c</span><span><strong>dolce casa</strong><small>MADE WITH AMORE</small></span></a>
				<p>A little sweetness, made slowly and shared generously!</p>
			</div>
			<div><strong>Pickup in Pune</strong>
				<p>E-1106 Indradhanu Apartment, Vanaz Corner,<br>Kothrud, Pune 411038</p><a href="<?php echo esc_url('https://www.google.com/maps/search/?api=1&query=' . rawurlencode('Indradhanu Apartment, Vanaz Corner, Kothrud, Pune 411038')); ?>" target="_blank" rel="noopener">Open Google Maps ↗</a>
			</div><small class="dc-copyright">© <?php echo esc_html(wp_date('Y')); ?> Dolce Casa · Made with amore.</small>
		</footer><?php wp_footer(); ?>
	</body>

	</html><?php
		}

		function dc_rebuild_flavor_key($product)
		{
			$name = strtolower($product instanceof WC_Product ? $product->get_name() : (string) $product);
			if (strpos($name, 'classic') !== false) {
				return 'classic';
			}
			if (strpos($name, 'gulab') !== false || strpos($name, 'fusion') !== false) {
				return 'fusion';
			}
			if (strpos($name, 'strawberry') !== false) {
				return 'strawberry';
			}
			return '';
		}

		function dc_rebuild_flavor_image($flavor)
		{
			$images = array('classic' => 'tiramisu.jpg', 'fusion' => 'gulab-jamun-tiramisu.png', 'strawberry' => 'tiramisu-strawberry.jpg');
			return dc_rebuild_asset(isset($images[$flavor]) ? $images[$flavor] : 'tiramisu.jpg');
		}

		function dc_rebuild_products()
		{
			$products = wc_get_products(array('status' => 'publish', 'limit' => 24, 'orderby' => 'menu_order title', 'order' => 'ASC'));
			$products = array_values(array_filter($products, function ($item) {
				return dc_rebuild_flavor_key($item) !== '';
			}));
			if (!$products) {
				echo '<p class="dc-empty">Our tiramisu menu is being prepared. Please check back soon.</p>';
				return;
			}
			foreach ($products as $product) {
				if (!$product instanceof WC_Product || !$product->is_visible()) {
					continue;
				}
				$flavor = dc_rebuild_flavor_key($product);
				$image = '<img src="' . esc_url(dc_rebuild_flavor_image($flavor)) . '" alt="' . esc_attr($product->get_name()) . '" loading="lazy">';
				$flavor_prices = array();
				if ($product->is_type('variable')) {
					foreach ($product->get_available_variations() as $variation) {
						$attributes = strtolower(implode(' ', $variation['attributes']));
						$matches_flavor = ($flavor === 'classic' && strpos($attributes, 'classic') !== false) || ($flavor === 'fusion' && (strpos($attributes, 'gulab') !== false || strpos($attributes, 'fusion') !== false)) || ($flavor === 'strawberry' && strpos($attributes, 'strawberry') !== false);
						if ($matches_flavor) {
							$flavor_prices[] = array('attributes' => $variation['attributes'], 'price' => (float) $variation['display_price']);
						}
					}
				}
				$prices = array_column($flavor_prices, 'price');
			?><article class="dc-product-card"><a class="dc-card-image" href="<?php echo esc_url(get_permalink($product->get_id())); ?>"><?php echo wp_kses_post($image); ?></a>
			<div class="dc-card-copy">
				<p class="dc-eyebrow">Made fresh in small batches</p>
				<h2><a href="<?php echo esc_url(get_permalink($product->get_id())); ?>"><?php echo esc_html($product->get_name()); ?></a></h2>
				<p class="dc-card-price"><?php echo $prices ? wp_kses_post(wc_price(min($prices))) . ' – ' . wp_kses_post(wc_price(max($prices))) : wp_kses_post($product->get_price_html()); ?></p>
				<p class="dc-card-description">Choose Small, Medium, or Large. Prepared fresh for pickup in Kothrud.</p>
				<div class="dc-variant-tags"><span>Available sizes</span><span>Small · Medium · Large</span></div><a class="dc-button" href="<?php echo esc_url(get_permalink($product->get_id())); ?>">Choose your size <span>↗</span></a>
				<?php if ($flavor_prices): ?><details class="dc-price-details">
						<summary>See size prices</summary>
						<ul><?php foreach ($flavor_prices as $entry): $size = '';
								foreach ($entry['attributes'] as $key => $value) {
									if (strpos($key, 'size') !== false) {
										$size = ucwords(str_replace(array('-', '_'), ' ', $value));
										break;
									}
								}
								if ($size): ?><li><span><?php echo esc_html($size); ?></span><strong><?php echo wp_kses_post(wc_price($entry['price'])); ?></strong></li><?php endif;
																																									endforeach; ?></ul>
					</details><?php endif; ?>
			</div>
		</article><?php
				}
			}

			function dc_rebuild_single_product()
			{
				global $post, $product;
				$product = wc_get_product(get_queried_object_id());
				if (!$product) {
					echo '<p class="dc-empty">This tiramisu is not available right now.</p>';
					return;
				}
				$post = get_post($product->get_id());
				setup_postdata($post);
				$flavor = dc_rebuild_flavor_key($product);
				$image = '<img src="' . esc_url(dc_rebuild_flavor_image($flavor)) . '" alt="' . esc_attr($product->get_name()) . ', handmade in Pune" loading="eager">';
				$flavor_name = $flavor === 'classic' ? 'Classic Tiramisu' : ($flavor === 'fusion' ? 'Fusion (GulabJamun) Tiramisu' : 'Strawberry Tiramisu');
				$size_prices = array();
				if ($product->is_type('variable')) {
					foreach ($product->get_available_variations() as $variation) {
						$attributes = strtolower(implode(' ', $variation['attributes']));
						$matches_flavor = ($flavor === 'classic' && strpos($attributes, 'classic') !== false) || ($flavor === 'fusion' && (strpos($attributes, 'gulab') !== false || strpos($attributes, 'fusion') !== false)) || ($flavor === 'strawberry' && strpos($attributes, 'strawberry') !== false);
						if (!$matches_flavor) {
							continue;
						}
						foreach ($variation['attributes'] as $attribute_key => $attribute_value) {
							if (strpos($attribute_key, 'size') !== false) {
								$size = ucwords(str_replace(array('-', '_'), ' ', $attribute_value));
								$size_prices[$size] = (float) $variation['display_price'];
							}
						}
					}
				}
				$size_price_text = array();
				foreach (array('Small', 'Medium', 'Large') as $size) {
					if (isset($size_prices[$size])) {
						$size_price_text[] = $size . ' ' . wp_strip_all_tags(wc_price($size_prices[$size]));
					}
				}
					?><main class="dc-main dc-single">
		<nav class="dc-breadcrumb"><a href="<?php echo esc_url(home_url('/')); ?>">Home</a><span>›</span><a href="<?php echo esc_url(home_url('/products/')); ?>">Our tiramisu</a><span>›</span><span><?php echo esc_html($product->get_name()); ?></span></nav>
		<div class="dc-single-grid">
			<div class="dc-single-image"><?php echo wp_kses_post($image); ?></div>
			<section class="dc-single-info">
				<p class="dc-eyebrow">Fresh from our kitchen · Pickup only</p>
				<h1><?php echo esc_html($product->get_name()); ?></h1>
				<p class="dc-single-description">Handmade tiramisu, layered with care. Choose your size.</p>
				<div class="dc-price-range"><?php echo $size_price_text ? esc_html(implode(' · ', $size_price_text)) : 'Choose a size to see the price'; ?></div>
				<div class="dc-product-form"><?php woocommerce_template_single_add_to_cart(); ?></div>
				<p class="dc-small-note">Prices are in INR. Choose Small, Medium, or Large.</p>
			</section>
		</div>
		<section class="dc-detail-row">
			<div>
				<p class="dc-eyebrow">Choose your moment</p>
				<h2>Made to be <em>shared.</em></h2>
				<p>Pick your size above. Every order is made fresh and collected from our Kothrud pickup point.</p>
			</div><?php echo dc_rebuild_pickup_panel(); ?>
		</section><?php if ($flavor): ?><script>
				document.addEventListener('DOMContentLoaded', function() {
					var form = document.querySelector('form.variations_form');
					if (!form) return;
					var select = form.querySelector('select#flavor,select[name*="flavor"]');
					if (!select) return;
					var target = <?php echo wp_json_encode($flavor_name); ?>;
					var option = Array.from(select.options).find(function(item) {
						return item.text.trim().toLowerCase() === target.toLowerCase();
					});
					if (option) {
						select.value = option.value;
						if (window.jQuery) {
							window.jQuery(select).trigger('change');
						} else {
							select.dispatchEvent(new Event('change', {
								bubbles: true
							}));
						}
						var row = select.closest('tr');
						if (row) row.hidden = true;
					}
				});
			</script><?php endif; ?>
	</main><?php wp_reset_postdata();
			}

			function dc_rebuild_screen()
			{
				if (is_front_page()) {
					dc_rebuild_header();
					$products = wc_get_products(array('status' => 'publish', 'limit' => 1));
					$product = $products ? $products[0] : null;
					$image = $product && $product->get_image_id() ? wp_get_attachment_image_url($product->get_image_id(), 'full') : dc_rebuild_asset('tiramisu.jpg');
			?><main class="dc-main">
			<section class="dc-hero" style="--dc-hero:url('<?php echo esc_url($image); ?>')">
				<div class="dc-hero-shade"></div>
				<div class="dc-hero-copy">
					<p class="dc-eyebrow dc-eyebrow-light">A little bit of Italy, made in Pune</p>
					<h1>Tiramisu made<br><em>with amore.</em></h1>
					<p>Slow layers, lovely flavours, and something sweet to take home. Handmade in small batches in Kothrud.</p><a class="dc-button dc-button-light" href="<?php echo esc_url(home_url('/products/')); ?>">Explore the tiramisu menu <span>↗</span></a>
					<div class="dc-hero-meta">PICKUP ONLY <span>·</span> KOTHRUD, PUNE</div>
				</div>
			</section>
			<section class="dc-section dc-menu-intro">
				<p class="dc-eyebrow">The Dolce Casa menu</p>
				<h2>Three flavours.<br><em>Your kind of sweet.</em></h2>
				<p>Classic Tiramisu · Gulab Jamun Fusion · Strawberry Tiramisu</p>
			</section>
			<section class="dc-catalog-grid dc-featured"><?php dc_rebuild_products(); ?></section>
			<section class="dc-home-pickup">
				<div>
					<p class="dc-eyebrow">Made fresh, picked up nearby</p>
					<h2>A little sweetness,<br><em>just around the corner.</em></h2>
					<p>Choose your tiramisu online, then collect it from Indradhanu Apartment at Vanaz Corner in Kothrud.</p><a class="dc-button" href="<?php echo esc_url(home_url('/products/')); ?>">Order for pickup <span>↗</span></a>
				</div><?php echo dc_rebuild_pickup_panel(); ?>
			</section>
		</main><?php
				} elseif (is_product()) {
					dc_rebuild_header('Choose your size and flavour');
					dc_rebuild_single_product();
				} elseif (is_cart()) {
					dc_rebuild_header('Your tiramisu order');
				?><main class="dc-main dc-order-page">
			<p class="dc-eyebrow">Almost something sweet</p>
			<h1>Your cart</h1><?php echo dc_rebuild_pickup_panel(); ?><?php echo do_shortcode('[woocommerce_cart]'); ?>
		</main><?php
				} elseif (is_checkout()) {
					dc_rebuild_header('Pickup in Kothrud, Pune');
				?><main class="dc-main dc-order-page">
			<p class="dc-eyebrow">A few details, then your tiramisu is on its way to the kitchen</p>
			<h1><?php echo is_order_received_page() ? 'Thank you for your order' : 'Checkout'; ?></h1><?php echo dc_rebuild_pickup_panel(); ?><?php echo do_shortcode('[woocommerce_checkout]'); ?>
		</main><?php
				} else {
					dc_rebuild_header('Made by hand, just for you');
				?><main class="dc-main dc-catalog">
			<nav class="dc-breadcrumb"><a href="<?php echo esc_url(home_url('/')); ?>">Home</a><span>›</span><span>Our tiramisu</span></nav>
			<section class="dc-section dc-catalog-heading">
				<p class="dc-eyebrow">Made by hand, just for you</p>
				<h1>Our tiramisu <em>menu</em></h1>
				<p>Small batches, lovely layers, and a little amore in every spoonful. Choose your size and flavour, then collect in Kothrud.</p>
			</section>
			<section class="dc-catalog-grid"><?php dc_rebuild_products(); ?></section>
			<section class="dc-catalog-pickup"><?php echo dc_rebuild_pickup_panel(); ?></section>
		</main><?php
				}
				dc_rebuild_footer();
			}
