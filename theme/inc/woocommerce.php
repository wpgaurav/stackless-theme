<?php
/**
 * WooCommerce integration: supports, wrappers and the header cart count.
 *
 * @package Stackless_Theme
 */

defined('ABSPATH') || exit;

add_action('after_setup_theme', 'stackless_theme_woocommerce_setup');
function stackless_theme_woocommerce_setup(): void
{
    add_theme_support('woocommerce', [
        'thumbnail_image_width' => 600,
        'single_image_width' => 900,
        'product_grid' => [
            'default_rows' => 4,
            'min_rows' => 1,
            'default_columns' => 3,
            'min_columns' => 1,
            'max_columns' => 6,
        ],
    ]);
    add_theme_support('wc-product-gallery-zoom');
    add_theme_support('wc-product-gallery-lightbox');
    add_theme_support('wc-product-gallery-slider');
}

// One wrapper for every classic WooCommerce template, and no sidebar.
remove_action('woocommerce_before_main_content', 'woocommerce_output_content_wrapper', 10);
remove_action('woocommerce_after_main_content', 'woocommerce_output_content_wrapper_end', 10);
remove_action('woocommerce_sidebar', 'woocommerce_get_sidebar', 10);

add_action('woocommerce_before_main_content', 'stackless_theme_shop_open', 10);
function stackless_theme_shop_open(): void
{
    stackless_theme_before_content();
    echo '<main id="main" class="' . stackless_theme_class('main', ['site-main', 'site-main--shop', 'container'], ['template' => 'woocommerce', 'store' => 'woocommerce']) . '">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by the helper.
}

add_action('woocommerce_after_main_content', 'stackless_theme_shop_close', 10);
function stackless_theme_shop_close(): void
{
    echo '</main>';
    stackless_theme_after_content();
}

// Optional filters above the product grid.
add_action('woocommerce_before_shop_loop', 'stackless_theme_shop_widgets', 5);
function stackless_theme_shop_widgets(): void
{
    if (is_active_sidebar('shop')) {
        echo '<aside class="shop-widgets" aria-label="' . esc_attr__('Product filters', 'stackless-theme') . '">';
        dynamic_sidebar('shop');
        echo '</aside>';
    }
}

add_filter('woocommerce_breadcrumb_defaults', 'stackless_theme_breadcrumb_defaults');
function stackless_theme_breadcrumb_defaults(array $args): array
{
    $args['delimiter'] = '<span class="breadcrumb-sep" aria-hidden="true">/</span>';
    $args['wrap_before'] = '<nav class="woocommerce-breadcrumb" aria-label="' . esc_attr__('Breadcrumb', 'stackless-theme') . '">';
    return $args;
}

add_filter('woocommerce_output_related_products_args', 'stackless_theme_related_products');
function stackless_theme_related_products(array $args): array
{
    $args['posts_per_page'] = function_exists('stackless_theme_related_count') ? stackless_theme_related_count('products') : 6;
    $args['columns'] = 3;
    return $args;
}

/** A related-products count of 0 removes the section. */
add_action('woocommerce_after_single_product_summary', 'stackless_theme_maybe_hide_related', 1);
function stackless_theme_maybe_hide_related(): void
{
    if (function_exists('stackless_theme_related_count') && stackless_theme_related_count('products') === 0) {
        remove_action('woocommerce_after_single_product_summary', 'woocommerce_output_related_products', 20);
    }
}

/**
 * Up-sells and related products run the full width below the product, outside its two-column grid.
 * Inside it the sticky summary slid over them, and they covered its buttons. Sections that a plugin
 * or a child theme removed or moved are left as they are.
 */
add_action('woocommerce_after_single_product_summary', 'stackless_theme_move_related', 2);
function stackless_theme_move_related(): void
{
    foreach (['woocommerce_upsell_display' => 15, 'woocommerce_output_related_products' => 20] as $section => $priority) {
        if (has_action('woocommerce_after_single_product_summary', $section) === $priority) {
            remove_action('woocommerce_after_single_product_summary', $section, $priority);
            add_action('woocommerce_after_single_product', $section, $priority);
        }
    }
}

add_filter('woocommerce_upsell_display_args', 'stackless_theme_upsells');
function stackless_theme_upsells(array $args): array
{
    $args['posts_per_page'] = 3;
    $args['columns'] = 3;
    return $args;
}

/**
 * The product tabs already name each panel, so the panel's own "Description" and "Additional
 * information" headings only repeat the tab label above them.
 */
add_filter('woocommerce_product_description_heading', '__return_empty_string');
add_filter('woocommerce_product_additional_information_heading', '__return_empty_string');

add_filter('woocommerce_cross_sells_columns', static function (): int {
    return 3;
});

/** Keeps the header cart count current after classic AJAX add-to-cart. */
add_filter('woocommerce_add_to_cart_fragments', 'stackless_theme_cart_fragment');
function stackless_theme_cart_fragment(array $fragments): array
{
    $fragments['a.header-cart'] = stackless_theme_cart_link();
    return $fragments;
}

/** WooCommerce blocks that can mutate the Store API cart without firing classic fragments. */
function stackless_theme_woo_store_api_blocks(): array
{
    return [
        'woocommerce/cart',
        'woocommerce/checkout',
        'woocommerce/mini-cart',
        'woocommerce/all-products',
        'woocommerce/product-collection',
        'woocommerce/product-button',
        'woocommerce/add-to-cart-form',
        'woocommerce/handpicked-products',
        'woocommerce/product-best-sellers',
        'woocommerce/product-category',
        'woocommerce/product-new',
        'woocommerce/product-on-sale',
        'woocommerce/product-tag',
        'woocommerce/product-top-rated',
        'woocommerce/featured-product',
    ];
}

/** Enqueues the Store API header cart badge sync script with a full gettext plural map. */
function stackless_theme_woo_enqueue_cart_count(): void
{
    if (wp_script_is('stackless-theme-woo-cart', 'enqueued') || !wp_script_is('wc-blocks-data-store', 'registered')) {
        return;
    }
    $js = stackless_theme_asset('assets/js/woocommerce-cart.js');
    wp_enqueue_script('stackless-theme-woo-cart', STACKLESS_THEME_URI . '/' . $js, ['wc-blocks-data-store', 'wp-data'], stackless_theme_asset_version($js), ['in_footer' => true, 'strategy' => 'defer']);
    $forms = [];
    $map = [];
    for ($n = 0; $n < 200; $n++) {
        /* translators: %d: number of items in the cart */
        $form = _n('Cart, %d item', 'Cart, %d items', $n, 'stackless-theme');
        if (!in_array($form, $forms, true)) {
            $forms[] = $form;
        }
        $map[] = array_search($form, $forms, true);
    }
    wp_localize_script('stackless-theme-woo-cart', 'stacklessWooCart', [
        'forms' => $forms,
        'map' => implode('', $map),
    ]);
}

// Cart, Checkout, Mini-Cart and Product blocks update the Store API cart without refreshing classic fragments.
add_action('wp_enqueue_scripts', 'stackless_theme_woo_cart_count', 30);
function stackless_theme_woo_cart_count(): void
{
    if (!wp_script_is('wc-blocks-data-store', 'registered')) {
        return;
    }
    if (wp_script_is('wc-blocks-data-store', 'enqueued')) {
        stackless_theme_woo_enqueue_cart_count();
        return;
    }
    $post = get_post();
    if (!$post instanceof WP_Post || $post->post_content === '') {
        return;
    }
    foreach (stackless_theme_woo_store_api_blocks() as $block_name) {
        if (has_block($block_name, $post)) {
            stackless_theme_woo_enqueue_cart_count();
            return;
        }
    }
}

add_action('wp_footer', 'stackless_theme_woo_cart_count_late', 1);
function stackless_theme_woo_cart_count_late(): void
{
    if (wp_script_is('wc-blocks-data-store', 'enqueued')) {
        stackless_theme_woo_enqueue_cart_count();
    }
}

add_filter('body_class', 'stackless_theme_woocommerce_body_class');
function stackless_theme_woocommerce_body_class(array $classes): array
{
    if (is_cart() || is_checkout() || is_account_page()) {
        $classes[] = 'is-store-page';
    }
    return $classes;
}

/** Price HTML safe to place inside a link: keeps sale markup, drops nested links and the sign-in prompt. */
function stackless_theme_price_without_links(string $html): string
{
    // Hide Price Until Login's prompt belongs on the product page only.
    if (strpos($html, 'stackless-login-to-see-price') !== false) {
        return '';
    }
    return wp_kses($html, [
        'span' => ['class' => true],
        'bdi' => [],
        'del' => ['aria-hidden' => true],
        'ins' => ['aria-hidden' => true],
        'small' => ['class' => true],
        'strong' => [],
    ]);
}

/** WooCommerce and Stackless shortcodes that put store markup on a page. */
function stackless_theme_woo_shortcodes(): array
{
    return ['products', 'product', 'product_page', 'product_category', 'product_categories', 'add_to_cart', 'recent_products', 'featured_products', 'sale_products', 'best_selling_products', 'top_rated_products', 'product_attribute', 'related_products', 'shop_messages', 'woocommerce_cart', 'woocommerce_checkout', 'woocommerce_my_account', 'woocommerce_order_tracking'];
}

/** Whether a post's content carries WooCommerce or Stackless blocks or shortcodes. */
function stackless_theme_woo_content_has_store($post = null): bool
{
    $post = get_post($post);
    if (!$post instanceof WP_Post || $post->post_content === '') {
        return false;
    }
    $content = $post->post_content;
    if (strpos($content, '<!-- wp:woocommerce/') !== false || strpos($content, '[stackless') !== false) {
        return true;
    }
    // Blocks from the Stackless plugin's store modules. The theme's own blocks share the stackless/
    // namespace (a table of contents, a plugin card) and are not store content.
    if (strpos($content, '<!-- wp:stackless') !== false && preg_match_all('#<!-- wp:(stackless[a-z0-9-]*)/([a-z0-9-]+)#', $content, $found, PREG_SET_ORDER)) {
        $own = function_exists('stackless_theme_blocks') ? stackless_theme_blocks() : [];
        foreach ($found as [, $namespace, $name]) {
            if ($namespace !== 'stackless' || !isset($own[$name])) {
                return true;
            }
        }
    }
    foreach (stackless_theme_woo_shortcodes() as $shortcode) {
        if (has_shortcode($content, $shortcode)) {
            return true;
        }
    }
    return false;
}

/**
 * True on WooCommerce screens, pages with store blocks or shortcodes, and wherever a WooCommerce
 * widget is active. Filter `stackless_theme_is_woo_surface` to force the layer on or off.
 */
function stackless_theme_is_woo_surface(): bool
{
    static $is = null;
    if ($is !== null) {
        return $is;
    }
    $is = (function_exists('is_woocommerce') && is_woocommerce())
        || (function_exists('is_cart') && is_cart())
        || (function_exists('is_checkout') && is_checkout())
        || (function_exists('is_account_page') && is_account_page())
        || (is_singular() && stackless_theme_woo_content_has_store());
    if (!$is) {
        foreach (['woocommerce_widget_cart', 'woocommerce_products', 'woocommerce_product_categories', 'woocommerce_product_search', 'woocommerce_top_rated_products', 'woocommerce_recently_viewed_products', 'woocommerce_recent_reviews', 'woocommerce_price_filter', 'woocommerce_layered_nav', 'woocommerce_layered_nav_filters', 'woocommerce_rating_filter', 'woocommerce_product_tag_cloud'] as $widget) {
            if (is_active_widget(false, false, $widget)) {
                $is = true;
                break;
            }
        }
    }
    $is = (bool) apply_filters('stackless_theme_is_woo_surface', $is);
    return $is;
}

/** The woocommerce.css parts this view needs: single, checkout, account. */
function stackless_theme_woo_parts(): array
{
    if (!function_exists('stackless_theme_split_css') || !stackless_theme_split_css()) {
        $parts = STACKLESS_THEME_WOO_PARTS;
    } else {
        $parts = [];
        if (function_exists('is_product') && is_product()) {
            $parts[] = 'single';
        }
        if ((function_exists('is_cart') && is_cart()) || (function_exists('is_checkout') && is_checkout())) {
            $parts[] = 'checkout';
        }
        if (function_exists('is_account_page') && is_account_page()) {
            $parts[] = 'account';
        }
        $post = is_singular() ? get_queried_object() : null;
        if ($post instanceof WP_Post && $post->post_content !== '') {
            if (has_shortcode($post->post_content, 'product_page')) {
                $parts[] = 'single';
            }
            if (has_shortcode($post->post_content, 'woocommerce_cart') || has_shortcode($post->post_content, 'woocommerce_checkout')
                || has_shortcode($post->post_content, 'woocommerce_order_tracking')
                || has_block('woocommerce/cart', $post) || has_block('woocommerce/checkout', $post)) {
                $parts[] = 'checkout';
            }
            if (has_shortcode($post->post_content, 'woocommerce_my_account')) {
                $parts[] = 'account';
            }
        }
    }
    /**
     * Filters the woocommerce.css parts a view loads: single, checkout, account.
     *
     * @param string[] $parts
     */
    $parts = (array) apply_filters('stackless_theme_woo_parts', $parts);
    return array_values(array_intersect(STACKLESS_THEME_WOO_PARTS, $parts));
}

function stackless_theme_woo_enqueue_style(?array $parts = null): void
{
    if (!function_exists('stackless_theme_style')) {
        return;
    }
    if (!wp_style_is('stackless-theme-woocommerce', 'enqueued')) {
        $deps = ['stackless-theme-layout'];
        foreach (['woocommerce-general', 'wc-blocks-style'] as $handle) {
            if (wp_style_is($handle, 'registered')) {
                $deps[] = $handle;
            }
        }
        stackless_theme_style('stackless-theme-woocommerce', 'assets/css/woocommerce.css', $deps);
    }
    $parts = $parts === null ? stackless_theme_woo_parts() : array_values(array_intersect(STACKLESS_THEME_WOO_PARTS, $parts));
    if ($parts && function_exists('stackless_theme_style_parts')) {
        stackless_theme_style_parts('woocommerce', $parts);
    }
}

/**
 * WooCommerce blocks add some of their CSS to its blocks stylesheet while they render, such as the
 * width of the Mini-Cart drawer. This theme prints that stylesheet in the head, so what is added
 * later never arrived and the drawer opened outside the window. It is printed in the footer.
 */
add_action('wp_head', 'stackless_theme_woo_inline_printed', PHP_INT_MAX);
function stackless_theme_woo_inline_printed(): void
{
    if (wp_style_is('wc-blocks-style', 'done')) {
        $GLOBALS['stackless_theme_woo_inline'] = count((array) (wp_styles()->get_data('wc-blocks-style', 'after') ?: []));
    }
}

add_action('wp_footer', 'stackless_theme_woo_inline_late', 100);
function stackless_theme_woo_inline_late(): void
{
    if (!isset($GLOBALS['stackless_theme_woo_inline'])) {
        return;
    }
    $late = array_slice((array) (wp_styles()->get_data('wc-blocks-style', 'after') ?: []), (int) $GLOBALS['stackless_theme_woo_inline']);
    $css = trim(implode("\n", array_unique(array_filter($late, 'is_string'))));
    if ($css !== '') {
        echo '<style id="stackless-theme-wc-blocks-late">' . wp_strip_all_tags($css) . "</style>\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the blocks' own CSS, printed as WordPress prints inline styles.
    }
}

/**
 * WooCommerce blocks and shortcodes placed where the checks above cannot see (a block widget, a
 * Page Blocks section, a template part) still get the layer; it then prints in the footer.
 */
add_filter('render_block', 'stackless_theme_woo_late_block_style', 10, 2);
function stackless_theme_woo_late_block_style($content, array $block)
{
    if (!is_admin() && isset($block['blockName']) && strpos((string) $block['blockName'], 'woocommerce/') === 0) {
        $name = (string) $block['blockName'];
        $parts = in_array($name, ['woocommerce/cart', 'woocommerce/checkout'], true) ? ['checkout'] : [];
        stackless_theme_woo_enqueue_style($parts);
        if (wp_script_is('wc-blocks-data-store', 'enqueued') || in_array($name, stackless_theme_woo_store_api_blocks(), true)) {
            stackless_theme_woo_enqueue_cart_count();
        }
    }
    return $content;
}

add_filter('do_shortcode_tag', 'stackless_theme_woo_late_shortcode_style', 10, 2);
function stackless_theme_woo_late_shortcode_style($output, string $tag)
{
    if (!is_admin() && in_array($tag, stackless_theme_woo_shortcodes(), true)) {
        $map = [
            'product_page' => ['single'],
            'woocommerce_cart' => ['checkout'],
            'woocommerce_checkout' => ['checkout'],
            'woocommerce_order_tracking' => ['checkout'],
            'woocommerce_my_account' => ['account'],
        ];
        stackless_theme_woo_enqueue_style($map[$tag] ?? []);
    }
    return $output;
}

/** A product in search results shows its image and price, not a blog teaser. */
add_filter('stackless_theme_search_product', 'stackless_theme_woo_search_product', 10, 2);
function stackless_theme_woo_search_product($product, WP_Post $post)
{
    if ($product !== null || $post->post_type !== 'product' || !function_exists('wc_get_product')) {
        return $product;
    }
    $item = wc_get_product($post->ID);
    if (!$item) {
        return $product;
    }
    return [
        'image' => $item->get_image_id() ? $item->get_image('woocommerce_thumbnail', ['loading' => 'lazy', 'alt' => '']) : '',
        'price' => stackless_theme_price_without_links((string) $item->get_price_html()),
    ];
}

/** Store options: WooCommerce prints its breadcrumb and category line from its own hooks. */
add_action('wp', 'stackless_theme_woo_store_options');
function stackless_theme_woo_store_options(): void
{
    if (!stackless_theme_option('stackless_store_breadcrumb')) {
        remove_action('woocommerce_before_main_content', 'woocommerce_breadcrumb', 20);
    }
    if (!stackless_theme_option('stackless_store_categories')) {
        remove_action('woocommerce_single_product_summary', 'woocommerce_template_single_meta', 40);
    }
}

/**
 * Popular categories and best sellers for the header search overlay.
 * Term IDs and best-selling product IDs are cached for an hour so the popularity sort does not
 * run on every page load; products are hydrated per request so dynamic prices stay accurate.
 *
 * @return array{terms: WP_Term[], popular: WC_Product[]}
 */
function stackless_theme_woo_search_discover(): array
{
    $cached = get_transient('stackless_woo_search_discover_ids');
    if (!is_array($cached) || !isset($cached['term_ids'], $cached['product_ids'])) {
        $terms = get_terms([
            'taxonomy' => 'product_cat',
            'hide_empty' => true,
            'parent' => 0,
            'orderby' => 'count',
            'order' => 'DESC',
            'number' => 6,
            'exclude' => [(int) get_option('default_product_cat')],
            'fields' => 'ids',
        ]);
        $product_ids = wc_get_products([
            'status' => 'publish',
            'visibility' => 'catalog',
            'limit' => 4,
            'orderby' => 'popularity',
            'order' => 'DESC',
            'return' => 'ids',
        ]);
        $cached = [
            'term_ids' => is_array($terms) ? array_map('intval', $terms) : [],
            'product_ids' => is_array($product_ids) ? array_map('intval', $product_ids) : [],
        ];
        set_transient('stackless_woo_search_discover_ids', $cached, HOUR_IN_SECONDS);
    }
    $terms = $cached['term_ids'] ? get_terms([
        'taxonomy' => 'product_cat',
        'include' => $cached['term_ids'],
        'orderby' => 'include',
        'hide_empty' => false,
    ]) : [];
    $popular = $cached['product_ids'] ? wc_get_products([
        'include' => $cached['product_ids'],
        'orderby' => 'include',
        'status' => 'publish',
        'limit' => count($cached['product_ids']),
    ]) : [];
    return [
        'terms' => is_array($terms) ? $terms : [],
        'popular' => is_array($popular) ? $popular : [],
    ];
}

add_action('transition_post_status', 'stackless_theme_woo_search_discover_flush', 10, 3);
function stackless_theme_woo_search_discover_flush(string $new_status, string $old_status, $post): void
{
    if ($new_status !== $old_status && $post instanceof WP_Post && $post->post_type === 'product' && ($new_status === 'publish' || $old_status === 'publish')) {
        delete_transient('stackless_woo_search_discover_ids');
    }
}
