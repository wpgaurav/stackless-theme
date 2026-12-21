<?php
/**
 * Easy Digital Downloads integration: theme support, store body classes, the header cart and
 * account links, the single download and archive templates, and the EDD stylesheet, which loads
 * only on EDD surfaces.
 *
 * @package Stackless_Theme
 */

defined('ABSPATH') || exit;

add_action('after_setup_theme', 'stackless_theme_edd_setup', 20);
function stackless_theme_edd_setup(): void
{
    add_theme_support('stackless-edd');
    add_post_type_support('download', ['thumbnail', 'excerpt']);
}

/** EDD shortcodes and blocks that put store markup on a page. */
function stackless_theme_edd_markers(): array
{
    return [
        'shortcodes' => ['downloads', 'purchase_link', 'download_cart', 'download_checkout', 'edd_receipt', 'purchase_history', 'download_history', 'edd_profile_editor', 'edd_login', 'edd_register', 'download_discounts', 'purchase_collection', 'stackless_edd_account'],
        'blocks' => ['edd/downloads', 'edd/buy-button', 'edd/cart', 'edd/checkout', 'edd/receipt', 'edd/confirmation', 'edd/order-history', 'edd/user-downloads', 'edd/profile-editor', 'edd/login', 'edd/register', 'edd/terms'],
    ];
}

/** Whether a post's content carries EDD blocks or shortcodes. */
function stackless_theme_edd_content_has_store($post = null): bool
{
    $post = get_post($post);
    if (!$post instanceof WP_Post || $post->post_content === '') {
        return false;
    }
    $markers = stackless_theme_edd_markers();
    foreach ($markers['blocks'] as $block) {
        if (has_block($block, $post)) {
            return true;
        }
    }
    foreach ($markers['shortcodes'] as $shortcode) {
        if (has_shortcode($post->post_content, $shortcode)) {
            return true;
        }
    }
    // Stackless for EDD blocks and shortcodes (on-page checkout, wishlist, quotes, currency selector...).
    return strpos($post->post_content, '<!-- wp:stackless-edd/') !== false || strpos($post->post_content, '[stackless_edd_') !== false;
}

/** The Stackless for EDD account page, or 0. */
function stackless_theme_edd_account_page_id(): int
{
    return class_exists('\StacklessEDD\Core\Account') ? (int) \StacklessEDD\Core\Account::pageId() : 0;
}

/** True on downloads, download archives, EDD's own pages and any page with EDD blocks, shortcodes or the cart widget. */
function stackless_theme_is_edd_surface(): bool
{
    static $is = null;
    if ($is !== null) {
        return $is;
    }
    $is = is_singular('download') || is_post_type_archive('download') || is_tax(['download_category', 'download_tag'])
        || (is_search() && get_query_var('post_type') === 'download')
        || (function_exists('edd_is_checkout') && edd_is_checkout())
        || (function_exists('edd_is_success_page') && edd_is_success_page())
        || (function_exists('edd_is_failed_transaction_page') && edd_is_failed_transaction_page())
        || (function_exists('edd_is_purchase_history_page') && edd_is_purchase_history_page())
        || (is_singular() && stackless_theme_edd_content_has_store())
        || is_active_widget(false, false, 'edd_cart_widget')
        || is_active_widget(false, false, 'edd_categories_tags_widget')
        || is_active_widget(false, false, 'edd_product_details');
    $is = (bool) apply_filters('stackless_theme_is_edd_surface', $is);
    return $is;
}

/** Layout of the Checkout block on the current page ('full' unless the block sets another). */
function stackless_theme_edd_checkout_layout(): string
{
    $post = get_post();
    if (!$post instanceof WP_Post || !has_block('edd/checkout', $post)) {
        return '';
    }
    $find = static function (array $blocks) use (&$find): string {
        foreach ($blocks as $block) {
            if (($block['blockName'] ?? '') === 'edd/checkout') {
                return (string) ($block['attrs']['layout'] ?? 'full');
            }
            if (!empty($block['innerBlocks'])) {
                $layout = $find($block['innerBlocks']);
                if ($layout !== '') {
                    return $layout;
                }
            }
        }
        return '';
    };
    return $find(parse_blocks($post->post_content));
}

/**
 * Store pages use the wide container: the account page, pages with a downloads grid or category
 * grid, and a checkout whose block puts the cart beside the form. A one-column checkout keeps the
 * reading width so the form never stretches across the screen.
 */
add_filter('body_class', 'stackless_theme_edd_body_class');
function stackless_theme_edd_body_class(array $classes): array
{
    if (!stackless_theme_is_edd_surface()) {
        return $classes;
    }
    $classes[] = 'is-edd-page';
    if (!is_singular() || is_singular('download')) {
        return $classes;
    }
    $post = get_post();
    $wide = (int) get_queried_object_id() === stackless_theme_edd_account_page_id() && stackless_theme_edd_account_page_id() > 0;
    if (!$wide && $post instanceof WP_Post) {
        $wide = has_block('edd/downloads', $post) || has_block('edd/terms', $post) || has_shortcode($post->post_content, 'downloads')
            || has_shortcode($post->post_content, 'stackless_edd_account') || has_block('stackless-edd/on-page-checkout', $post)
            || has_shortcode($post->post_content, 'stackless_edd_on_page_checkout');
        $layout = stackless_theme_edd_checkout_layout();
        if ($layout !== '' && $layout !== 'full') {
            $wide = true;
        }
    }
    if ($wide && !in_array('is-store-page', $classes, true)) {
        $classes[] = 'is-store-page';
    }
    return $classes;
}

/**
 * Stackless for EDD's Checkout Builder sets its body classes late (template_redirect). Its two-column
 * layouts need the wide container; Focused keeps the reading width.
 */
add_filter('body_class', 'stackless_theme_edd_checkout_builder_class', 20);
function stackless_theme_edd_checkout_builder_class(array $classes): array
{
    if (in_array('stackless-cb', $classes, true) && !in_array('stackless-cb-layout-focused', $classes, true) && !in_array('is-store-page', $classes, true)) {
        $classes[] = 'is-store-page';
    }
    return $classes;
}

/** The EDD layer loads after EDD's own stylesheet, and only where EDD prints markup. */
add_action('wp_enqueue_scripts', 'stackless_theme_edd_assets', 25);
function stackless_theme_edd_assets(): void
{
    if (!stackless_theme_is_edd_surface()) {
        return;
    }
    stackless_theme_edd_enqueue_style(stackless_theme_edd_parts());
}

/** The edd.css core, then the given parts (grid, single, cart, checkout, account) after it. */
function stackless_theme_edd_enqueue_style(array $parts = []): void
{
    if (!function_exists('stackless_theme_style')) {
        return;
    }
    if (!wp_style_is('stackless-theme-edd', 'enqueued')) {
        $deps = ['stackless-theme-layout'];
        foreach (['edd-styles', 'edd-blocks', 'stackless-edd-account'] as $handle) {
            if (wp_style_is($handle, 'registered')) {
                $deps[] = $handle;
            }
        }
        stackless_theme_style('stackless-theme-edd', 'assets/css/edd.css', $deps);
    }
    if ($parts) {
        stackless_theme_style_parts('edd', array_values(array_intersect(STACKLESS_THEME_EDD_PARTS, $parts)));
    }
}

/** Which edd.css parts an EDD block or shortcode needs. */
function stackless_theme_edd_parts_for(string $name): array
{
    $map = [
        'edd/downloads' => ['grid'], 'downloads' => ['grid'], 'edd/terms' => ['grid'],
        'edd/cart' => ['cart'], 'download_cart' => ['cart'],
        'edd/checkout' => ['cart', 'checkout'], 'download_checkout' => ['cart', 'checkout'],
        'edd/receipt' => ['account'], 'edd_receipt' => ['account'], 'edd/confirmation' => ['account'],
        'edd/order-history' => ['account'], 'purchase_history' => ['account'],
        'edd/user-downloads' => ['account'], 'download_history' => ['account'],
        'edd/profile-editor' => ['account'], 'edd_profile_editor' => ['account'],
        'stackless_edd_account' => ['account'],
    ];
    return $map[$name] ?? [];
}

/**
 * The edd.css parts this view needs: by page type (archive, single download, checkout, receipt,
 * history), by the EDD blocks and shortcodes in the content, and every part where Stackless for
 * EDD's own blocks or shortcodes are used.
 */
function stackless_theme_edd_parts(): array
{
    if (!function_exists('stackless_theme_split_css') || !stackless_theme_split_css()) {
        $parts = STACKLESS_THEME_EDD_PARTS;
    } else {
        $parts = [];
        if (is_post_type_archive('download') || is_tax(['download_category', 'download_tag']) || (is_search() && get_query_var('post_type') === 'download')) {
            $parts[] = 'grid';
        }
        if (is_singular('download')) {
            // Related downloads use the grid cards.
            array_push($parts, 'single', 'grid');
        }
        if (function_exists('edd_is_checkout') && edd_is_checkout()) {
            array_push($parts, 'cart', 'checkout');
        }
        if ((function_exists('edd_is_success_page') && edd_is_success_page())
            || (function_exists('edd_is_purchase_history_page') && edd_is_purchase_history_page())
            || (stackless_theme_edd_account_page_id() > 0 && is_page(stackless_theme_edd_account_page_id()))) {
            $parts[] = 'account';
        }
        if (is_active_widget(false, false, 'edd_cart_widget')) {
            $parts[] = 'cart';
        }
        $post = is_singular() ? get_queried_object() : null;
        if ($post instanceof WP_Post && $post->post_content !== '') {
            if (strpos($post->post_content, '<!-- wp:stackless-edd/') !== false || strpos($post->post_content, '[stackless_edd_') !== false) {
                $parts = STACKLESS_THEME_EDD_PARTS;
            }
            $markers = stackless_theme_edd_markers();
            foreach ($markers['blocks'] as $block) {
                if (has_block($block, $post)) {
                    $parts = array_merge($parts, stackless_theme_edd_parts_for($block));
                }
            }
            foreach ($markers['shortcodes'] as $shortcode) {
                if (has_shortcode($post->post_content, $shortcode)) {
                    $parts = array_merge($parts, stackless_theme_edd_parts_for($shortcode));
                }
            }
        }
    }
    /**
     * Filters the edd.css parts a view loads: grid, single, cart, checkout, account.
     *
     * @param string[] $parts
     */
    $parts = (array) apply_filters('stackless_theme_edd_parts', $parts);
    return array_values(array_intersect(STACKLESS_THEME_EDD_PARTS, $parts));
}

/**
 * EDD blocks and shortcodes placed somewhere the checks above cannot see (a widget, a template part,
 * a page builder) still get the layer and the parts they need; those then print in the footer.
 */
add_filter('render_block', 'stackless_theme_edd_late_block_style', 10, 2);
function stackless_theme_edd_late_block_style($content, array $block)
{
    if (!is_admin() && isset($block['blockName']) && strpos((string) $block['blockName'], 'edd/') === 0) {
        stackless_theme_edd_enqueue_style(stackless_theme_edd_parts_for((string) $block['blockName']));
    }
    return $content;
}

add_filter('do_shortcode_tag', 'stackless_theme_edd_late_shortcode_style', 10, 2);
function stackless_theme_edd_late_shortcode_style($output, string $tag)
{
    if (!is_admin() && in_array($tag, stackless_theme_edd_markers()['shortcodes'], true)) {
        stackless_theme_edd_enqueue_style(stackless_theme_edd_parts_for($tag));
    }
    return $output;
}

/** Header cart link: count of items, linking to checkout. EDD's AJAX keeps .edd-cart-quantity current. */
add_filter('stackless_theme_cart_link', 'stackless_theme_edd_cart_link');
function stackless_theme_edd_cart_link(string $html): string
{
    if ($html !== '' || !function_exists('edd_get_cart_quantity') || !function_exists('edd_get_checkout_uri')) {
        return $html;
    }
    $count = (int) edd_get_cart_quantity();
    stackless_theme_edd_cart_count_script();
    /* translators: %d: number of items in the cart */
    $label = sprintf(_n('Cart, %d item', 'Cart, %d items', $count, 'stackless-theme'), $count);
    return sprintf(
        '<a class="header-action header-cart" href="%1$s" aria-label="%2$s">%3$s<span class="header-cart__count edd-cart-quantity%4$s" aria-hidden="true">%5$d</span></a>',
        esc_url(edd_get_checkout_uri()),
        esc_attr($label),
        stackless_theme_icon('shopping-bag', 22),
        $count ? '' : ' is-empty',
        $count
    );
}

/** Header account link: the Stackless account page, else EDD's purchase history or login page. */
add_filter('stackless_theme_account_url', 'stackless_theme_edd_account_url');
function stackless_theme_edd_account_url(string $url): string
{
    if ($url !== '') {
        return $url;
    }
    $page = stackless_theme_edd_account_page_id();
    if ($page < 1 && function_exists('edd_get_option')) {
        $page = (int) edd_get_option(is_user_logged_in() ? 'purchase_history_page' : 'login_page', 0)
            ?: (int) edd_get_option('purchase_history_page', 0);
    }
    return $page > 0 ? (string) get_permalink($page) : '';
}

/**
 * Shows the header count and updates the link's accessible label once EDD's AJAX changes the
 * quantity (the server marks an empty cart is-empty). Queued by the header cart link.
 */
function stackless_theme_edd_cart_count_script(): void
{
    if (wp_script_is('stackless-theme-edd-cart', 'enqueued')) {
        return;
    }
    wp_register_script('stackless-theme-edd-cart', false, [], STACKLESS_THEME_VERSION, ['in_footer' => true]);
    wp_enqueue_script('stackless-theme-edd-cart');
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
    $labels = wp_json_encode(['forms' => $forms, 'map' => implode('', $map)], JSON_HEX_TAG | JSON_HEX_AMP);
    wp_add_inline_script(
        'stackless-theme-edd-cart',
        "(function(l){var cs=document.querySelectorAll('.header-cart__count.edd-cart-quantity');if(!cs.length){return;}function sync(c){var n=parseInt(c.textContent,10)||0,f=l.forms[+l.map.charAt(n<200?n:100+n%100)];c.classList.toggle('is-empty',n<1);if(f&&c.parentNode&&c.parentNode.setAttribute){c.parentNode.setAttribute('aria-label',f.replace(/%(1\\$)?d/,n));}}cs.forEach(function(c){sync(c);if(window.MutationObserver){new MutationObserver(function(){sync(c);}).observe(c,{childList:true,characterData:true,subtree:true});}});})(" . $labels . ");"
    );
}

/** The fallback menu skips EDD's checkout, receipt, history and account pages. */
add_filter('stackless_theme_menu_fallback_exclude', 'stackless_theme_edd_menu_exclude');
function stackless_theme_edd_menu_exclude(array $exclude): array
{
    if (function_exists('edd_get_option')) {
        foreach (['purchase_page', 'success_page', 'failure_page', 'purchase_history_page', 'confirmation_page', 'login_page'] as $option) {
            $exclude[] = (int) edd_get_option($option, 0);
        }
    }
    $exclude[] = stackless_theme_edd_account_page_id();
    return array_values(array_filter($exclude));
}

/** Downloads, download categories and download tags share one archive template. */
add_filter('taxonomy_template', 'stackless_theme_edd_taxonomy_template');
function stackless_theme_edd_taxonomy_template(string $template): string
{
    if (is_tax(['download_category', 'download_tag'])) {
        $archive = locate_template('archive-download.php');
        if ($archive) {
            return $archive;
        }
    }
    return $template;
}

/** Twelve downloads per archive page, three rows of four or four rows of three. */
add_action('pre_get_posts', 'stackless_theme_edd_archive_query');
function stackless_theme_edd_archive_query(WP_Query $query): void
{
    if (is_admin() || !$query->is_main_query()) {
        return;
    }
    if ($query->is_post_type_archive('download') || $query->is_tax(['download_category', 'download_tag'])) {
        $query->set('posts_per_page', (int) apply_filters('stackless_theme_downloads_per_page', 12));
    }
}

/**
 * The single download template prints the purchase form in its summary column, so EDD's copy under
 * the content is removed there. Everything else hooked to edd_after_download_content still runs.
 */
add_action('template_redirect', 'stackless_theme_edd_single_hooks');
function stackless_theme_edd_single_hooks(): void
{
    if (is_singular('download') && locate_template('single-download.php')) {
        remove_action('edd_after_download_content', 'edd_append_purchase_link');
        $GLOBALS['stackless_theme_edd_summary_callbacks'] = stackless_theme_edd_take_summary_callbacks();
    }
}

/** Price, or price range, for a download, as plain markup safe inside a card. */
function stackless_theme_edd_price_html(int $download_id): string
{
    if (!function_exists('edd_price')) {
        return '';
    }
    if (edd_has_variable_prices($download_id)) {
        return '<span class="edd_price edd_price_range">' . wp_kses_post(edd_price_range($download_id)) . '</span>';
    }
    $html = (string) edd_price($download_id, false);
    // EDD prints $0.00 for a free download unless a plugin (Stackless's Free Price Text) labels it.
    if (function_exists('edd_is_free_download') && edd_is_free_download($download_id) && (float) edd_get_download_price($download_id) <= 0 && strpos($html, 'stackless-free-price') === false
        && wp_strip_all_tags($html) === wp_strip_all_tags((string) edd_currency_filter(edd_format_amount(0)))) {
        $html = '<span class="edd_price" id="edd_price_' . absint($download_id) . '">' . esc_html__('Free', 'stackless-theme') . '</span>';
    }
    return $html;
}

/** The purchase form for a download, unless its "hide purchase link" option is on. */
function stackless_theme_edd_purchase_form(int $download_id, array $args = []): string
{
    if (!function_exists('edd_get_purchase_link') || get_post_meta($download_id, '_edd_hide_purchase_link', true)) {
        return '';
    }
    return (string) edd_get_purchase_link(['download_id' => $download_id] + $args);
}

/** True when a purchase form asks for more than a click: price options, a price to name or add-on fields. */
function stackless_theme_edd_form_needs_page(string $form): bool
{
    return (bool) preg_match('/edd_price_options|stackless-pwyl|stackless-addons|stackless-addon\b/', $form);
}

/**
 * Moves hooked product-page actions from under the description into the summary column, where the
 * purchase form is: Stackless's "Request a quote" button. Filter `stackless_theme_edd_summary_callbacks`
 * to add others (class::method or function names).
 */
function stackless_theme_edd_summary_callbacks(): array
{
    return (array) apply_filters('stackless_theme_edd_summary_callbacks', ['StacklessEDD\\Modules\\RequestQuotes\\Form::productButton']);
}

function stackless_theme_edd_take_summary_callbacks(): array
{
    global $wp_filter;
    $taken = [];
    $wanted = stackless_theme_edd_summary_callbacks();
    if (empty($wp_filter['edd_after_download_content'])) {
        return $taken;
    }
    foreach ($wp_filter['edd_after_download_content']->callbacks as $priority => $callbacks) {
        foreach ($callbacks as $callback) {
            $fn = $callback['function'];
            $name = is_array($fn) && is_object($fn[0]) ? get_class($fn[0]) . '::' . $fn[1] : (is_array($fn) ? implode('::', $fn) : (is_string($fn) ? $fn : ''));
            if ($name !== '' && in_array($name, $wanted, true)) {
                remove_action('edd_after_download_content', $fn, $priority);
                $taken[] = $fn;
            }
        }
    }
    return $taken;
}

/**
 * Inside download grids (the Downloads block and [downloads]), a purchase form with price options or
 * fields becomes a "Choose an option" link to the product page, as WooCommerce does for variable
 * products. The wishlist button stays. Filter `stackless_theme_edd_grid_options_link` to keep the forms.
 */
$GLOBALS['stackless_theme_edd_in_grid'] = 0;
add_filter('render_block_data', static function ($block) {
    if (($block['blockName'] ?? '') === 'edd/downloads') {
        $GLOBALS['stackless_theme_edd_in_grid']++;
    }
    return $block;
});
add_filter('render_block_edd/downloads', static function ($content) {
    $GLOBALS['stackless_theme_edd_in_grid'] = max(0, $GLOBALS['stackless_theme_edd_in_grid'] - 1);
    return $content;
});
add_filter('pre_do_shortcode_tag', static function ($out, $tag) {
    if ($out === false && $tag === 'downloads') {
        $GLOBALS['stackless_theme_edd_in_grid']++;
    }
    return $out;
}, PHP_INT_MAX, 2);
add_filter('do_shortcode_tag', static function ($out, $tag) {
    if ($tag === 'downloads') {
        $GLOBALS['stackless_theme_edd_in_grid'] = max(0, $GLOBALS['stackless_theme_edd_in_grid'] - 1);
    }
    return $out;
}, 10, 2);

add_filter('edd_purchase_download_form', 'stackless_theme_edd_grid_purchase_form', 200, 2);
function stackless_theme_edd_grid_purchase_form($form, $args = [])
{
    if (empty($GLOBALS['stackless_theme_edd_in_grid']) || !is_string($form) || !stackless_theme_edd_form_needs_page($form)
        || !apply_filters('stackless_theme_edd_grid_options_link', true)) {
        return $form;
    }
    $id = isset($args['download_id']) ? absint($args['download_id']) : 0;
    if ($id < 1) {
        return $form;
    }
    $wishlist = preg_match('#<form[^>]*stackless-wishlist-form.*?</form>#s', $form, $m) ? $m[0] : '';
    return '<a class="button st-download-card__choose" href="' . esc_url(get_permalink($id)) . '">' . esc_html__('Choose an option', 'stackless-theme')
        . '<span class="screen-reader-text">: ' . esc_html(get_the_title($id)) . '</span></a>' . $wishlist;
}

/* ------------------------------------------------------------------ Header search: live download results */

/**
 * GET /wp-json/stackless-theme/v1/downloads?search=font returns up to eight published downloads in
 * the shape the header search already reads from WooCommerce's Store API: name, permalink, images,
 * price_html, plus the first category. Public read of public data, so no nonce.
 */
add_action('rest_api_init', 'stackless_theme_edd_search_route');
function stackless_theme_edd_search_route(): void
{
    register_rest_route('stackless-theme/v1', '/downloads', [
        'methods' => 'GET',
        'permission_callback' => '__return_true',
        'args' => [
            'search' => ['type' => 'string', 'required' => true, 'sanitize_callback' => 'sanitize_text_field'],
            'per_page' => ['type' => 'integer', 'default' => 8, 'minimum' => 1, 'maximum' => 12],
        ],
        'callback' => 'stackless_theme_edd_search_downloads',
    ]);
}

/** Whether the live download search response can be publicly cached across visitors. */
function stackless_theme_edd_search_cacheable(): bool
{
    $cacheable = !is_user_logged_in();
    if ($cacheable && !empty($_COOKIE) && is_array($_COOKIE)) {
        foreach ($_COOKIE as $name => $value) {
            if ($value !== '' && stripos((string) $name, 'currency') !== false) {
                $cacheable = false;
                break;
            }
        }
    }
    if ($cacheable && function_exists('stackless_edd_module_active')) {
        foreach (['currency_selector', 'hide_price_until_login', 'dynamic_pricing', 'role_pricing', 'member_pricing'] as $module) {
            if (stackless_edd_module_active($module)) {
                $cacheable = false;
                break;
            }
        }
    }
    if ($cacheable && (class_exists('EDD_Multi_Currency') || defined('EDD_MC_VERSION'))) {
        $cacheable = false;
    }
    return (bool) apply_filters('stackless_theme_edd_search_cacheable', $cacheable);
}

function stackless_theme_edd_search_downloads(WP_REST_Request $request): WP_REST_Response
{
    $term = trim((string) $request->get_param('search'));
    if (mb_strlen($term) < 2) {
        return new WP_REST_Response([], 200);
    }
    $ids = get_posts([
        'post_type' => 'download',
        'post_status' => 'publish',
        'has_password' => false,
        's' => $term,
        'posts_per_page' => (int) $request->get_param('per_page'),
        'fields' => 'ids',
        'no_found_rows' => true,
        'suppress_filters' => false,
    ]);
    $out = [];
    foreach ($ids as $id) {
        $out[] = stackless_theme_edd_search_item((int) $id);
    }
    $response = new WP_REST_Response($out, 200);
    $response->header('Cache-Control', stackless_theme_edd_search_cacheable() ? 'public, max-age=300' : 'private, no-store');
    return $response;
}

/** One download for the search overlay. */
function stackless_theme_edd_search_item(int $id): array
{
    $thumb = get_the_post_thumbnail_url($id, 'thumbnail');
    $terms = get_the_terms($id, 'download_category');
    return [
        'id' => $id,
        'name' => esc_html(get_the_title($id)),
        'permalink' => (string) get_permalink($id),
        'images' => $thumb ? [['thumbnail' => $thumb, 'src' => $thumb]] : [],
        'price_html' => stackless_theme_edd_price_html($id),
        'category' => is_array($terms) && $terms ? $terms[0]->name : '',
    ];
}

/** Popular categories and best sellers for the empty search overlay. Popular IDs are cached for an hour. */
function stackless_theme_edd_search_discover(): array
{
    $terms = function_exists('stackless_theme_store_terms') ? stackless_theme_store_terms('edd') : get_terms(['taxonomy' => 'download_category', 'hide_empty' => true, 'parent' => 0]);
    if (!is_wp_error($terms) && $terms) {
        usort($terms, static function ($a, $b) {
            return (int) $b->count <=> (int) $a->count;
        });
        $terms = array_slice($terms, 0, 6);
    }
    $popular = get_transient('stackless_edd_search_discover_ids');
    if (!is_array($popular)) {
        $popular = get_posts([
            'post_type' => 'download',
            'post_status' => 'publish',
            'has_password' => false,
            'posts_per_page' => 4,
            'meta_key' => '_edd_download_sales', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
            'orderby' => 'meta_value_num',
            'order' => 'DESC',
            'fields' => 'ids',
            'no_found_rows' => true,
        ]);
        $popular = array_map('intval', $popular);
        set_transient('stackless_edd_search_discover_ids', $popular, HOUR_IN_SECONDS);
    }
    $items = [];
    foreach ($popular as $download_id) {
        $download = get_post((int) $download_id);
        if ($download instanceof WP_Post && $download->post_status === 'publish' && $download->post_password === '') {
            $items[] = stackless_theme_edd_search_item((int) $download_id);
        }
    }
    return [
        'terms' => is_wp_error($terms) ? [] : (array) $terms,
        'popular' => $items,
    ];
}

add_action('transition_post_status', 'stackless_theme_edd_search_discover_flush', 10, 3);
function stackless_theme_edd_search_discover_flush(string $new_status, string $old_status, $post): void
{
    if ($new_status !== $old_status && $post instanceof WP_Post && $post->post_type === 'download' && ($new_status === 'publish' || $old_status === 'publish')) {
        delete_transient('stackless_edd_search_discover_ids');
    }
}

/** The header search reads downloads when EDD is the store (WooCommerce keeps the Store API). */
add_filter('stackless_theme_search_config', 'stackless_theme_edd_search_config');
function stackless_theme_edd_search_config(array $config): array
{
    if (!empty($config['productsApi'])) {
        return $config;
    }
    $config['productsApi'] = esc_url_raw(rest_url('stackless-theme/v1/downloads'));
    $config['postType'] = 'download';
    $config['i18n']['noResults'] = __('No downloads match "%s". Try a shorter or different word.', 'stackless-theme');
    $config['i18n']['results'] = __('Downloads for "%s"', 'stackless-theme');
    return $config;
}

/** Related downloads for the single download page: same category first, then tag, then newest. */
function stackless_theme_edd_related_downloads(int $download_id, int $count): array
{
    if ($count < 1) {
        return [];
    }
    $ids = [];
    foreach (['download_category', 'download_tag'] as $taxonomy) {
        $terms = wp_get_post_terms($download_id, $taxonomy, ['fields' => 'ids']);
        if (is_wp_error($terms) || !$terms || count($ids) >= $count) {
            continue;
        }
        $ids = array_merge($ids, get_posts([
            'post_type' => 'download',
            'post_status' => 'publish',
            'has_password' => false,
            'posts_per_page' => $count - count($ids),
            'post__not_in' => array_merge([$download_id], $ids),
            'tax_query' => [['taxonomy' => $taxonomy, 'terms' => $terms]], // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
            'fields' => 'ids',
            'no_found_rows' => true,
        ]));
    }
    if (count($ids) < $count) {
        $ids = array_merge($ids, get_posts([
            'post_type' => 'download',
            'post_status' => 'publish',
            'has_password' => false,
            'posts_per_page' => $count - count($ids),
            'post__not_in' => array_merge([$download_id], $ids),
            'fields' => 'ids',
            'no_found_rows' => true,
        ]));
    }
    return array_map('intval', $ids);
}

/** A download in search results shows its image and price, not a blog teaser. */
add_filter('stackless_theme_search_product', 'stackless_theme_edd_search_product', 10, 2);
function stackless_theme_edd_search_product($product, WP_Post $post)
{
    if ($product !== null || $post->post_type !== 'download' || !function_exists('edd_price') || post_password_required($post)) {
        return $product;
    }
    return [
        'image' => has_post_thumbnail($post) ? get_the_post_thumbnail($post, 'medium', ['loading' => 'lazy', 'alt' => '']) : '',
        'price' => stackless_theme_edd_price_html((int) $post->ID),
    ];
}
