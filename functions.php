<?php
/** Theme setup and content model for Dolce Casa. */
if (!defined('ABSPATH')) { exit; }

function dolce_casa_setup() {
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('html5', array('search-form', 'gallery', 'caption', 'style', 'script'));
    add_theme_support('custom-logo', array('height' => 80, 'width' => 240, 'flex-height' => true, 'flex-width' => true));
    add_image_size('dolce-card', 800, 900, true);
    register_nav_menus(array('primary' => __('Primary navigation', 'dolce-casa')));
}
add_action('after_setup_theme', 'dolce_casa_setup');

function dolce_casa_assets() {
    $v = wp_get_theme()->get('Version') ?: '1.0.0';
    wp_enqueue_style('dolce-casa-fonts', 'https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@400;500;600;700&display=swap', array(), null);
    wp_enqueue_style('dolce-casa', get_stylesheet_uri(), array('dolce-casa-fonts'), $v);
    wp_enqueue_script('gsap', 'https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js', array(), '3.12.5', true);
    wp_enqueue_script('gsap-scrolltrigger', 'https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/ScrollTrigger.min.js', array('gsap'), '3.12.5', true);
    wp_enqueue_script('dolce-casa', get_template_directory_uri() . '/assets/js/theme.js', array('gsap', 'gsap-scrolltrigger'), $v, true);
    wp_localize_script('dolce-casa', 'dolceCasa', array('reduceMotion' => wp_is_mobile() ? false : (bool) get_option('dolce_reduce_motion', false)));
}
add_action('wp_enqueue_scripts', 'dolce_casa_assets');


function dolce_casa_product_type() {
    register_post_type('dolce_product', array(
        'labels' => array('name' => __('Products', 'dolce-casa'), 'singular_name' => __('Product', 'dolce-casa'), 'add_new_item' => __('Add a dessert', 'dolce-casa'), 'edit_item' => __('Edit dessert', 'dolce-casa')),
        'public' => true, 'has_archive' => true, 'show_in_rest' => true, 'menu_icon' => 'dashicons-food',
        'rewrite' => array('slug' => 'products'), 'supports' => array('title', 'editor', 'excerpt', 'thumbnail', 'revisions'),
    ));
    register_post_type('dolce_event', array(
        'labels' => array('name' => __('Events', 'dolce-casa'), 'singular_name' => __('Event', 'dolce-casa')),
        'public' => true, 'publicly_queryable' => true, 'show_in_rest' => true, 'menu_icon' => 'dashicons-calendar-alt',
        'rewrite' => array('slug' => 'events'), 'supports' => array('title', 'editor', 'excerpt', 'thumbnail', 'revisions'),
    ));
}
add_action('init', 'dolce_casa_product_type');

function dolce_casa_scf_fields() {
    if (!function_exists('acf_add_local_field_group')) { return; }
    acf_add_local_field_group(array(
        'key' => 'group_dolce_home', 'title' => __('Homepage story slides', 'dolce-casa'), 'style' => 'seamless',
        'fields' => array(array('key' => 'field_dolce_slides', 'label' => __('Hero slides', 'dolce-casa'), 'name' => 'hero_slides', 'type' => 'repeater', 'instructions' => __('Add a headline, a short line, a photo, and an optional destination for each slide.', 'dolce-casa'), 'layout' => 'row', 'button_label' => __('Add a slide', 'dolce-casa'), 'sub_fields' => array(
            array('key' => 'field_dolce_slide_title', 'label' => __('Headline', 'dolce-casa'), 'name' => 'headline', 'type' => 'text', 'required' => 1),
            array('key' => 'field_dolce_slide_text', 'label' => __('Smaller text', 'dolce-casa'), 'name' => 'subtext', 'type' => 'textarea', 'rows' => 2),
            array('key' => 'field_dolce_slide_image', 'label' => __('Photo', 'dolce-casa'), 'name' => 'image', 'type' => 'image', 'return_format' => 'array', 'preview_size' => 'medium'),
            array('key' => 'field_dolce_slide_link', 'label' => __('Linked page, product or event', 'dolce-casa'), 'name' => 'destination', 'type' => 'post_object', 'post_type' => array('page', 'dolce_product', 'dolce_event'), 'return_format' => 'id', 'allow_null' => 1),
            array('key' => 'field_dolce_slide_cta', 'label' => __('Link label', 'dolce-casa'), 'name' => 'cta_label', 'type' => 'text', 'default_value' => __('Discover more', 'dolce-casa')),
        ))),
        'location' => array(array(array('param' => 'post_type', 'operator' => '==', 'value' => 'page'))), 'show_in_rest' => 1,
    ));
    acf_add_local_field_group(array(
        'key' => 'group_dolce_product', 'title' => __('Dessert details', 'dolce-casa'), 'fields' => array(
            array('key' => 'field_dolce_price', 'label' => __('Price', 'dolce-casa'), 'name' => 'price', 'type' => 'text', 'prepend' => '$'),
            array('key' => 'field_dolce_tag', 'label' => __('Short label', 'dolce-casa'), 'name' => 'product_tag', 'type' => 'text', 'instructions' => __('For example: Weekend special or Made to order.', 'dolce-casa')),
            array('key' => 'field_dolce_flash', 'label' => __('Feature on homepage', 'dolce-casa'), 'name' => 'featured_product', 'type' => 'true_false', 'ui' => 1),
            array('key' => 'field_dolce_available_until', 'label' => __('Available until', 'dolce-casa'), 'name' => 'available_until', 'type' => 'date_picker', 'display_format' => 'F j, Y', 'return_format' => 'Y-m-d'),
        ), 'location' => array(array(array('param' => 'post_type', 'operator' => '==', 'value' => 'dolce_product'))), 'show_in_rest' => 1,
    ));
}
add_action('acf/init', 'dolce_casa_scf_fields');

function dolce_casa_image($name) { return get_template_directory_uri() . '/assets/' . $name; }
function dolce_casa_get_slides() {
    $slides = function_exists('get_field') ? get_field('hero_slides', get_option('page_on_front')) : array();
    if (is_array($slides) && $slides) { return $slides; }
    return array(
        array('headline' => __('A little slice of la dolce vita.', 'dolce-casa'), 'subtext' => __('Handmade tiramisu, layered slowly and made to make your day.', 'dolce-casa'), 'image' => array('url' => dolce_casa_image('tiramisu.jpg'), 'alt' => __('A generous slice of classic tiramisu', 'dolce-casa')), 'destination' => 0, 'cta_label' => __('Meet your new favourite', 'dolce-casa')),
        array('headline' => __('The sweetest kind of surprise.', 'dolce-casa'), 'subtext' => __('A little berry brightness, tucked into every dreamy layer.', 'dolce-casa'), 'image' => array('url' => dolce_casa_image('tiramisu-strawberry.jpg'), 'alt' => __('Strawberry tiramisu, made by hand', 'dolce-casa')), 'destination' => 0, 'cta_label' => __('Explore our flavours', 'dolce-casa')),
    );
}
function dolce_casa_slide_url($slide) {
    $dest = isset($slide['destination']) ? $slide['destination'] : 0;
    if (is_numeric($dest) && $dest) { $url = get_permalink((int) $dest); if ($url) { return get_post_type((int) $dest) === 'dolce_product' ? dolce_casa_product_url((int) $dest) : $url; } }
    if (is_object($dest) && !empty($dest->ID)) { return get_post_type($dest->ID) === 'dolce_product' ? dolce_casa_product_url($dest->ID) : get_permalink($dest->ID); }
    return get_post_type_archive_link('dolce_product') ?: home_url('/products/');
}
function dolce_casa_product_url($post_id) {
    $post = get_post($post_id);
    return $post ? add_query_arg(array('post_type' => 'dolce_product', 'name' => $post->post_name), home_url('/')) : home_url('/products/');
}
function dolce_casa_product_permalink($url, $post) {
    return $post->post_type === 'dolce_product' ? dolce_casa_product_url($post->ID) : $url;
}
add_filter('post_type_link', 'dolce_casa_product_permalink', 10, 2);
function dolce_casa_breadcrumbs($id = 0) {
    $id = $id ?: get_the_ID(); $trail = array_reverse(get_post_ancestors($id));
    echo '<nav class="breadcrumbs" aria-label="' . esc_attr__('Breadcrumb', 'dolce-casa') . '"><a href="' . esc_url(home_url('/')) . '">Home</a><span aria-hidden="true">/</span>';
    foreach ($trail as $ancestor) { echo '<a href="' . esc_url(get_permalink($ancestor)) . '">' . esc_html(get_the_title($ancestor)) . '</a><span aria-hidden="true">/</span>'; }
    echo '<span aria-current="page">' . esc_html(get_the_title($id)) . '</span></nav>';
}
function dolce_casa_section_pages($id = 0) {
    $id = $id ?: get_the_ID(); $ancestors = get_post_ancestors($id); $root = $ancestors ? end($ancestors) : $id;
    $children = get_pages(array('parent' => $root, 'sort_column' => 'menu_order,post_title', 'sort_order' => 'ASC'));
    if (!$children) { return; }
    echo '<aside class="section-nav"><p class="eyebrow">' . esc_html(get_the_title($root)) . '</p><nav aria-label="' . esc_attr__('About section', 'dolce-casa') . '">';
    echo '<a class="section-link ' . ($id == $root ? 'is-current' : '') . '" href="' . esc_url(get_permalink($root)) . '">' . esc_html(get_the_title($root)) . '<span>↗</span></a>';
    foreach ($children as $child) { echo '<a class="section-link ' . ($id == $child->ID ? 'is-current' : '') . '" href="' . esc_url(get_permalink($child->ID)) . '">' . esc_html(get_the_title($child->ID)) . '<span>↗</span></a>'; }
    echo '</nav></aside>';
}
