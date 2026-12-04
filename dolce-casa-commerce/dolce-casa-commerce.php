<?php
/**
 * Plugin Name: Dolce Casa WooCommerce Pickup
 * Description: INR tiramisu ordering, pickup checkout fields, and pickup details for Dolce Casa.
 * Version: 1.0.0
 * Requires Plugins: woocommerce
 * Text Domain: dolce-casa-commerce
 */

if (!defined('ABSPATH')) { exit; }

final class Dolce_Casa_Commerce {
	const OPTION = 'dolce_casa_commerce_settings';
	const PRODUCT_FLAG = '_dolce_casa_seeded_tiramisu';

	public static function init() {
		add_action('admin_notices', array(__CLASS__, 'dependency_notice'));
		if (!class_exists('WooCommerce')) { return; }
		add_filter('woocommerce_currency', array(__CLASS__, 'currency'));
		add_filter('template_include', array(__CLASS__, 'front_page_template'), 99);
		add_filter('woocommerce_cart_needs_shipping', '__return_false');
		add_filter('woocommerce_checkout_fields', array(__CLASS__, 'checkout_fields'));
		add_action('woocommerce_after_cart_table', array(__CLASS__, 'pickup_notice'));
		add_action('woocommerce_before_cart_totals', array(__CLASS__, 'pickup_notice'));
		add_action('woocommerce_review_order_before_submit', array(__CLASS__, 'pickup_notice'));
		add_action('woocommerce_checkout_process', array(__CLASS__, 'validate_pickup_datetime'));
		add_action('woocommerce_checkout_create_order', array(__CLASS__, 'save_pickup_datetime'), 10, 2);
		add_action('woocommerce_admin_order_data_after_billing_address', array(__CLASS__, 'show_order_pickup'));
		add_action('woocommerce_order_details_after_order_table', array(__CLASS__, 'show_order_pickup'));
		add_action('woocommerce_email_after_order_table', array(__CLASS__, 'email_pickup_details'), 20, 4);
		add_filter('woocommerce_email_styles', array(__CLASS__, 'email_styles'));
		add_filter('woocommerce_email_header_image', array(__CLASS__, 'email_header_image'));
		add_filter('woocommerce_email_footer_text', array(__CLASS__, 'email_footer'));
		add_action('admin_menu', array(__CLASS__, 'settings_menu'));
		add_action('admin_init', array(__CLASS__, 'register_settings'));
		add_action('admin_init', array(__CLASS__, 'maybe_seed_product'));
		add_shortcode('dolce_pickup_notice', array(__CLASS__, 'pickup_notice_shortcode'));
		add_action('woocommerce_thankyou', array(__CLASS__, 'whatsapp_links'), 30);
		add_action('woocommerce_email_after_order_table', array(__CLASS__, 'admin_whatsapp_link'), 30, 4);
	}

	public static function defaults() {
		return array(
			'pickup_hours' => '',
			'pickup_landmark' => 'Vanaz Corner',
			'admin_whatsapp' => '',
			'brand_color' => '#702d2b',
			'brand_logo' => '',
		);
	}

	public static function settings() { return wp_parse_args(get_option(self::OPTION, array()), self::defaults()); }
	public static function currency($currency) { return 'INR'; }

	public static function front_page_template($template) {
		$override = plugin_dir_path(__FILE__) . 'templates/front-page.php';
		return is_front_page() && file_exists($override) ? $override : $template;
	}

	public static function dependency_notice() {
		if (!current_user_can('activate_plugins') || class_exists('WooCommerce')) { return; }
		echo '<div class="notice notice-error"><p>' . esc_html__('Dolce Casa WooCommerce Pickup needs WooCommerce to be installed and active.', 'dolce-casa-commerce') . '</p></div>';
	}

	public static function settings_menu() {
		add_submenu_page('woocommerce', __('Pickup & notifications', 'dolce-casa-commerce'), __('Pickup & notifications', 'dolce-casa-commerce'), 'manage_woocommerce', 'dolce-casa-pickup', array(__CLASS__, 'settings_page'));
	}

	public static function register_settings() {
		register_setting('dolce_casa_commerce', self::OPTION, array(__CLASS__, 'sanitize_settings'));
		add_settings_section('dolce_pickup_main', __('Pickup details and message links', 'dolce-casa-commerce'), function () {
			echo '<p>' . esc_html__('The address is fixed to Indradhanu Apartment, Kothrud, Pune. Add your operating hours and WhatsApp number before opening orders.', 'dolce-casa-commerce') . '</p>';
		}, 'dolce-casa-pickup');
		$fields = array(
			'pickup_hours' => __('Pickup hours', 'dolce-casa-commerce'),
			'pickup_landmark' => __('Landmark', 'dolce-casa-commerce'),
			'admin_whatsapp' => __('Business WhatsApp number', 'dolce-casa-commerce'),
			'brand_color' => __('Email brand color', 'dolce-casa-commerce'),
			'brand_logo' => __('Email logo URL (optional)', 'dolce-casa-commerce'),
		);
		foreach ($fields as $key => $label) {
			add_settings_field('dolce_' . $key, $label, function () use ($key) {
				$value = self::settings()[$key];
				$placeholder = $key === 'pickup_hours' ? 'e.g. Daily, 12 pm–7 pm (please confirm by WhatsApp)' : ($key === 'admin_whatsapp' ? 'e.g. 919876543210' : '');
				$type = $key === 'brand_color' ? 'color' : 'text';
				echo '<input class="regular-text" type="' . esc_attr($type) . '" name="' . esc_attr(self::OPTION) . '[' . esc_attr($key) . ']" value="' . esc_attr($value) . '" placeholder="' . esc_attr($placeholder) . '">';
			}, 'dolce-casa-pickup', 'dolce_pickup_main');
		}
	}

	public static function sanitize_settings($input) {
		$clean = self::defaults();
		$clean['pickup_hours'] = sanitize_text_field($input['pickup_hours'] ?? '');
		$clean['pickup_landmark'] = sanitize_text_field($input['pickup_landmark'] ?? 'Vanaz Corner');
		$clean['admin_whatsapp'] = preg_replace('/\D+/', '', $input['admin_whatsapp'] ?? '');
		$clean['brand_color'] = sanitize_hex_color($input['brand_color'] ?? '') ?: '#702d2b';
		$clean['brand_logo'] = esc_url_raw($input['brand_logo'] ?? '');
		return $clean;
	}

	public static function settings_page() {
		if (!current_user_can('manage_woocommerce')) { return; }
		echo '<div class="wrap"><h1>' . esc_html__('Pickup & notifications', 'dolce-casa-commerce') . '</h1><form method="post" action="options.php">';
		settings_fields('dolce_casa_commerce'); do_settings_sections('dolce-casa-pickup'); submit_button();
		echo '</form><hr><h2>' . esc_html__('Tiramisu product setup', 'dolce-casa-commerce') . '</h2><p>' . esc_html__('A draft variable product is created once. Add INR prices to all nine variations, then publish it. Product → All Products → Tiramisu (Small / Medium / Large × Classic / Gulab Jamun Fusion / Strawberry).', 'dolce-casa-commerce') . '</p><p>' . esc_html__('A shop page is not created automatically. Add the WooCommerce Products block or the [products] shortcode to your order page.', 'dolce-casa-commerce') . '</p><p>' . esc_html__('To show the pickup panel in a block-based cart or checkout page, add the [dolce_pickup_notice] shortcode in a Shortcode block.', 'dolce-casa-commerce') . '</p></div>';
	}

	public static function maybe_seed_product() {
		if (!current_user_can('manage_woocommerce') || get_option('dolce_casa_seed_attempted')) { return; }
		if (!class_exists('WC_Product_Variable') || !class_exists('WC_Product_Attribute')) { return; }
		update_option('dolce_casa_seed_attempted', 1, false);
		$product = new WC_Product_Variable();
		$product->set_name(__('Tiramisu', 'dolce-casa-commerce'));
		$product->set_status('draft');
		$product->set_catalog_visibility('visible');
		$product->set_description(__('Handmade tiramisu, prepared for pickup in Kothrud, Pune. Select a size and flavour.', 'dolce-casa-commerce'));
		$attributes = array();
		foreach (array('Size' => array('Small', 'Medium', 'Large'), 'Flavor' => array('Classic Tiramisu', 'Fusion (GulabJamun) Tiramisu', 'Strawberry Tiramisu')) as $name => $values) {
			$attribute = new WC_Product_Attribute();
			$attribute->set_name($name); $attribute->set_options($values); $attribute->set_visible(true); $attribute->set_variation(true);
			$attributes[] = $attribute;
		}
		$product->set_attributes($attributes);
		$id = $product->save();
		if (!$id) { return; }
		update_post_meta($id, self::PRODUCT_FLAG, 1);
		foreach (array('Small', 'Medium', 'Large') as $size) {
			foreach (array('Classic Tiramisu', 'Fusion (GulabJamun) Tiramisu', 'Strawberry Tiramisu') as $flavor) {
				$variation = new WC_Product_Variation();
				$variation->set_parent_id($id);
				$variation->set_attributes(array('size' => $size, 'flavor' => $flavor));
				$variation->set_status('publish');
				$variation->save();
			}
		}
		wc_delete_product_transients($id);
	}

	public static function checkout_fields($fields) {
		foreach (array('billing_company', 'billing_address_1', 'billing_address_2', 'billing_city', 'billing_state', 'billing_postcode', 'billing_country') as $key) { unset($fields['billing'][$key]); }
		$fields['billing']['billing_first_name']['label'] = __('Name', 'dolce-casa-commerce');
		$fields['billing']['billing_first_name']['required'] = true;
		$fields['billing']['billing_last_name']['required'] = false;
		$fields['billing']['billing_email']['priority'] = 30;
		$fields['billing']['billing_phone']['required'] = true;
		$fields['billing']['billing_phone']['priority'] = 40;
		$fields['order']['order_comments']['label'] = __('Order notes (optional)', 'dolce-casa-commerce');
		$fields['order']['order_comments']['placeholder'] = __('Anything we should know about your order?', 'dolce-casa-commerce');
		$fields['order']['order_comments']['required'] = false;
		$fields['order']['dolce_pickup_datetime'] = array(
			'type' => 'datetime-local', 'label' => __('Preferred pickup date and time (optional)', 'dolce-casa-commerce'),
			'required' => false, 'class' => array('form-row-wide'), 'priority' => 5,
			'custom_attributes' => array('min' => gmdate('Y-m-d\TH:i', time() + DAY_IN_SECONDS)),
			'description' => __('Please book at least 24 hours ahead. We will confirm your pickup slot by email.', 'dolce-casa-commerce'),
		);
		return $fields;
	}

	public static function validate_pickup_datetime() {
		$value = isset($_POST['dolce_pickup_datetime']) ? sanitize_text_field(wp_unslash($_POST['dolce_pickup_datetime'])) : '';
		if ($value !== '' && strtotime($value) < current_time('timestamp') + DAY_IN_SECONDS) {
			wc_add_notice(__('Please choose a pickup time at least 24 hours from now.', 'dolce-casa-commerce'), 'error');
		}
	}

	public static function save_pickup_datetime($order, $data) {
		$value = isset($_POST['dolce_pickup_datetime']) ? sanitize_text_field(wp_unslash($_POST['dolce_pickup_datetime'])) : '';
		if ($value !== '' && strtotime($value) >= current_time('timestamp') + DAY_IN_SECONDS) {
			$order->update_meta_data('_dolce_pickup_datetime', $value);
		}
	}

	public static function pickup_html() {
		$s = self::settings();
		$address = 'Indradhanu Apartment, ' . ($s['pickup_landmark'] ?: 'Vanaz Corner') . ', Kothrud, Pune 411038';
		$map = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($address);
		$html = '<section class="dolce-pickup-notice" style="margin:20px 0;padding:18px;border:1px solid #e3dbcf;background:#fbf9f5;border-radius:8px">';
		$html .= '<strong>' . esc_html__('Pickup only — no delivery', 'dolce-casa-commerce') . '</strong><br>' . esc_html($address) . '<br>';
		if ($s['pickup_hours']) { $html .= '<span>' . esc_html__('Pickup hours:', 'dolce-casa-commerce') . ' ' . esc_html($s['pickup_hours']) . '</span><br>'; }
		$html .= '<a href="' . esc_url($map) . '" target="_blank" rel="noopener">' . esc_html__('Open in Google Maps', 'dolce-casa-commerce') . '</a></section>';
		return $html;
	}

	public static function pickup_notice() { echo self::pickup_html(); }
	public static function pickup_notice_shortcode() { return self::pickup_html(); }

	public static function show_order_pickup($order) {
		if (!$order instanceof WC_Order) { return; }
		$value = $order->get_meta('_dolce_pickup_datetime');
		if ($value) { echo '<p><strong>' . esc_html__('Preferred pickup:', 'dolce-casa-commerce') . '</strong> ' . esc_html(wp_date(get_option('date_format') . ' ' . get_option('time_format'), strtotime($value))) . '</p>'; }
		echo self::pickup_html();
	}

	public static function email_pickup_details($order, $sent_to_admin, $plain_text, $email) {
		if (!$order instanceof WC_Order) { return; }
		$value = $order->get_meta('_dolce_pickup_datetime');
		if ($plain_text) {
			$s = self::settings(); $address = 'Indradhanu Apartment, ' . ($s['pickup_landmark'] ?: 'Vanaz Corner') . ', Kothrud, Pune 411038';
			echo "\n" . __('PICKUP ONLY', 'dolce-casa-commerce') . "\n" . $address . "\n" . __('Google Maps:', 'dolce-casa-commerce') . ' https://www.google.com/maps/search/?api=1&query=' . rawurlencode($address) . "\n";
			if ($s['pickup_hours']) { echo __('Pickup hours:', 'dolce-casa-commerce') . ' ' . $s['pickup_hours'] . "\n"; }
			if ($value) { echo __('Preferred pickup:', 'dolce-casa-commerce') . ' ' . wp_date(get_option('date_format') . ' ' . get_option('time_format'), strtotime($value)) . "\n"; }
			return;
		}
		self::pickup_notice();
		if ($value) { echo '<p><strong>' . esc_html__('Preferred pickup:', 'dolce-casa-commerce') . '</strong> ' . esc_html(wp_date(get_option('date_format') . ' ' . get_option('time_format'), strtotime($value))) . '</p>'; }
	}

	public static function email_styles($css) {
		$s = self::settings(); $color = $s['brand_color'];
		return $css . "\n#template_header { background-color: {$color}; } #template_header h1, #template_header h1 a { color:#fffaf2; } #template_footer { color:#766c61; } a { color:{$color}; }";
	}
	public static function email_header_image($image) {
		$s = self::settings();
		return $s['brand_logo'] ?: $image;
	}
	public static function email_footer($text) { return __('Thank you for choosing Dolce Casa. Your order is for pickup in Kothrud, Pune.', 'dolce-casa-commerce'); }

	public static function whatsapp_links($order_id) {
		$order = wc_get_order($order_id); $s = self::settings();
		if (!$order || !$s['admin_whatsapp']) { return; }
		$message = sprintf(__('Hi Dolce Casa, I placed order #%1$s and would like to confirm my pickup details.', 'dolce-casa-commerce'), $order->get_order_number());
		echo '<p><a class="button" style="background:#25d366;color:#fff" target="_blank" rel="noopener" href="' . esc_url('https://wa.me/' . $s['admin_whatsapp'] . '?text=' . rawurlencode($message)) . '">' . esc_html__('Confirm pickup on WhatsApp', 'dolce-casa-commerce') . '</a></p>';
	}

	public static function admin_whatsapp_link($order, $sent_to_admin, $plain_text, $email) {
		$s = self::settings();
		if (!$sent_to_admin || !$s['admin_whatsapp'] || !$order instanceof WC_Order) { return; }
		$message = sprintf(__('New Dolce Casa order #%1$s (%2$s). Please review pickup details in WooCommerce.', 'dolce-casa-commerce'), $order->get_order_number(), wp_strip_all_tags($order->get_formatted_order_total()));
		$url = 'https://wa.me/' . $s['admin_whatsapp'] . '?text=' . rawurlencode($message);
		if ($plain_text) { echo "\n" . __('Send WhatsApp alert:', 'dolce-casa-commerce') . ' ' . $url . "\n"; }
		else { echo '<p><a href="' . esc_url($url) . '">' . esc_html__('Open WhatsApp order alert', 'dolce-casa-commerce') . '</a></p>'; }
	}
}

add_action('plugins_loaded', array('Dolce_Casa_Commerce', 'init'), 20);
