<?php
/**
 * Small template helpers.
 *
 * @package Stackless_Theme
 */

defined('ABSPATH') || exit;

function stackless_theme_site_brand(): void
{
    $is_blog_front = is_front_page() && is_home();
    if (has_custom_logo()) {
        the_custom_logo();
        // Logo and name together, for a mark that is not a full wordmark (Site Identity setting).
        if (!get_theme_mod('stackless_logo_title', false)) {
            if ($is_blog_front) {
                printf('<h1 class="screen-reader-text">%s</h1>', esc_html(get_bloginfo('name')));
            }
            return;
        }
    }
    $tag = $is_blog_front ? 'h1' : 'p';
    printf(
        '<%1$s class="site-title"><a href="%2$s" rel="home">%3$s</a></%1$s>',
        tag_escape($tag),
        esc_url(home_url('/')),
        esc_html(get_bloginfo('name'))
    );
}

/**
 * The header parts a layout can place, by slug. Each maps to a part in template-parts/site-header.php:
 * branding (header_brand), navigation (header_nav), navigation_right (header_nav_right, the Header
 * right menu), currency (the header currency switcher), search (header_search_button),
 * account (header_account), cart (header_cart), menu_toggle (header_menu_toggle), and for the
 * sidebar layout search_field (header_search_field), rail_list (header_rail_list),
 * rail_toggle (header_rail_toggle) and account_menu (header_account_menu).
 */
function stackless_theme_header_part_slugs(): array
{
    return ['branding', 'navigation', 'navigation_right', 'currency', 'search', 'account', 'cart', 'menu_toggle', 'search_field', 'rail_list', 'rail_toggle', 'account_menu'];
}

/** The groups a header layout has: the top header's start, center and end, and the sidebar layout's rail and bar. */
function stackless_theme_header_layout_slots(): array
{
    return ['start', 'center', 'end', 'rail_top', 'rail_nav', 'rail_list', 'rail_bottom', 'bar'];
}

/**
 * The layout a Header and menu > Header layout preset stands for: 'default' (logo and menu on the
 * left), 'centered' (menu left, logo centered, buttons right), 'split' (primary menu left, logo
 * centered, the Header right menu and the buttons right) or 'sidebar' (a fixed rail with the logo,
 * search, primary menu, list menu and account menu, and a slim top bar with the buttons).
 *
 * @return array<string, string[]>
 */
function stackless_theme_header_layout_preset(string $preset): array
{
    $end = ['currency', 'search', 'account', 'cart', 'menu_toggle'];
    $rail = ['rail_top' => [], 'rail_nav' => [], 'rail_list' => [], 'rail_bottom' => [], 'bar' => []];
    switch ($preset) {
        case 'centered':
            return ['start' => ['navigation'], 'center' => ['branding'], 'end' => $end] + $rail;
        case 'split':
            return ['start' => ['navigation'], 'center' => ['branding'], 'end' => array_merge(['navigation_right'], $end)] + $rail;
        case 'sidebar':
            return [
                'start' => [],
                'center' => [],
                'end' => [],
                'rail_top' => ['branding', 'rail_toggle'],
                'rail_nav' => ['search_field', 'navigation'],
                'rail_list' => ['rail_list'],
                'rail_bottom' => ['account_menu'],
                'bar' => ['currency', 'search', 'cart'],
            ];
        default:
            return ['start' => ['branding', 'navigation'], 'center' => [], 'end' => $end] + $rail;
    }
}

/**
 * Whether the header is the sidebar layout's rail and top bar: some part sits in a rail group,
 * the site header shows, no Page Blocks header region replaces it, and the page did not pick
 * "Top header" in its Layout panel.
 */
function stackless_theme_header_has_rail(): bool
{
    if (!stackless_theme_shows('header') || (function_exists('stackless_theme_has_region') && stackless_theme_has_region('header'))) {
        return false;
    }
    $layout = stackless_theme_header_layout();
    return (bool) array_merge($layout['rail_top'], $layout['rail_nav'], $layout['rail_list'], $layout['rail_bottom']);
}

/**
 * Where each header part sits: ['start' => [...], 'center' => [...], 'end' => [...]], plus the
 * sidebar layout's 'rail_top', 'rail_nav', 'rail_list', 'rail_bottom' and 'bar', each a list of
 * slugs from stackless_theme_header_part_slugs(). A filter that returns only start, center and end
 * gets empty rail groups, so it keeps the top header. The Header layout option picks the starting
 * layout (stackless_theme_header_layout_preset()); filter stackless_theme_header_layout to move
 * parts, and the filter wins. Unknown slugs are dropped, and a slug placed twice keeps its first
 * place. A part left out does not print. The 'end' group sits in the header actions row; a
 * non-empty 'center' gives the header the site-header--has-center class and wraps 'start' and
 * 'center' in their own elements.
 *
 * @return array{start: string[], center: string[], end: string[], rail_top: string[], rail_nav: string[], rail_list: string[], rail_bottom: string[], bar: string[]}
 */
function stackless_theme_header_layout(): array
{
    $preset = (string) stackless_theme_option('stackless_header_layout');
    // A page's "Top header" Layout choice drops the sidebar layout's rail for that page.
    if ($preset === 'sidebar' && stackless_theme_layout_flag('top_header')) {
        $preset = 'default';
    }
    $default = stackless_theme_header_layout_preset($preset);
    $layout = apply_filters('stackless_theme_header_layout', $default);
    $layout = is_array($layout) ? $layout : $default;
    $known = stackless_theme_header_part_slugs();
    $placed = [];
    $clean = [];
    foreach (stackless_theme_header_layout_slots() as $slot) {
        $clean[$slot] = [];
        foreach ((array) ($layout[$slot] ?? []) as $slug) {
            $slug = is_string($slug) ? $slug : '';
            if (!in_array($slug, $known, true) || isset($placed[$slug])) {
                continue;
            }
            $placed[$slug] = true;
            $clean[$slot][] = $slug;
        }
    }
    return $clean;
}

/** Fallback for the primary menu: the shop plus a few top-level pages, never the cart/checkout/account pages. */
function stackless_theme_menu_fallback(): void
{
    $exclude = [];
    if (function_exists('wc_get_page_id')) {
        foreach (['shop', 'cart', 'checkout', 'myaccount'] as $page) {
            $id = wc_get_page_id($page);
            if ($id > 0) {
                $exclude[] = $id;
            }
        }
    }
    /** Store pages (checkout, account and the like) that never belong in the fallback menu. */
    $exclude = array_map('intval', (array) apply_filters('stackless_theme_menu_fallback_exclude', $exclude));
    $pages = get_pages(['parent' => 0, 'exclude' => $exclude, 'number' => 4, 'sort_column' => 'menu_order,post_title']);
    echo '<ul id="primary-menu" class="menu">';
    if (function_exists('wc_get_page_permalink') && wc_get_page_id('shop') > 0) {
        printf('<li class="menu-item%s"><a href="%s"%s>%s</a></li>', function_exists('is_shop') && is_shop() ? ' current-menu-item' : '', esc_url(wc_get_page_permalink('shop')), function_exists('is_shop') && is_shop() ? ' aria-current="page"' : '', esc_html(get_the_title(wc_get_page_id('shop'))));
    }
    foreach ($pages as $page) {
        $current = is_page($page->ID);
        printf('<li class="menu-item%s"><a href="%s"%s>%s</a></li>', $current ? ' current-menu-item' : '', esc_url(get_permalink($page)), $current ? ' aria-current="page"' : '', esc_html(get_the_title($page)));
    }
    echo '</ul>';
}

function stackless_theme_posted_on(): void
{
    $time = sprintf(
        '<time class="entry-date published" datetime="%1$s">%2$s</time>',
        esc_attr(get_the_date(DATE_W3C)),
        esc_html(get_the_date())
    );
    echo '<span class="posted-on">';
    stackless_theme_the_icon('calendar', 16);
    echo ' <a href="' . esc_url(get_permalink()) . '" rel="bookmark">' . $time . '</a></span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
    // On an author archive every card is by the same person: show the post's category instead.
    if (is_author() && !is_singular()) {
        $category = get_the_category();
        if ($category) {
            echo '<span class="cat-links">';
            stackless_theme_the_icon('folder', 16);
            echo ' <a href="' . esc_url(get_category_link($category[0])) . '">' . esc_html($category[0]->name) . '</a></span>';
        }
        return;
    }
    // A post with no author (imported, or its user deleted) gets no empty byline.
    if ((string) get_the_author() === '') {
        return;
    }
    echo '<span class="byline">';
    stackless_theme_the_icon('user-circle', 16);
    echo ' <a class="url fn n" href="' . esc_url(get_author_posts_url((int) get_the_author_meta('ID'))) . '">' . esc_html(get_the_author()) . '</a></span>';
}

function stackless_theme_entry_footer(): void
{
    if (get_post_type() !== 'post') {
        return;
    }
    $categories = get_the_category_list(', ');
    $tags = get_the_tag_list('', ', ');
    if ($categories) {
        echo '<span class="cat-links">';
        stackless_theme_the_icon('folder', 16);
        echo ' <span class="screen-reader-text">' . esc_html__('Categories:', 'stackless-theme') . '</span>' . wp_kses_post($categories) . '</span>';
    }
    if ($tags) {
        echo '<span class="tags-links">';
        stackless_theme_the_icon('tag', 16);
        echo ' <span class="screen-reader-text">' . esc_html__('Tags:', 'stackless-theme') . '</span>' . wp_kses_post($tags) . '</span>';
    }
    if (!is_single() && !post_password_required() && (comments_open() || get_comments_number())) {
        echo '<span class="comments-link">';
        stackless_theme_the_icon('message-circle', 16);
        echo ' ';
        comments_popup_link(esc_html__('Leave a comment', 'stackless-theme'));
        echo '</span>';
    }
}

function stackless_theme_pagination(): void
{
    if (function_exists('stackless_theme_option') && stackless_theme_option('stackless_archive_pagination') === 'prev-next') {
        the_posts_navigation([
            'prev_text' => stackless_theme_icon('arrow-left', 16) . ' <span>' . esc_html__('Older posts', 'stackless-theme') . '</span>',
            'next_text' => '<span>' . esc_html__('Newer posts', 'stackless-theme') . '</span> ' . stackless_theme_icon('arrow-right', 16),
        ]);
        return;
    }
    the_posts_pagination([
        'mid_size' => 1,
        'prev_text' => stackless_theme_icon('chevron-left', 16) . '<span class="screen-reader-text">' . esc_html__('Previous page', 'stackless-theme') . '</span>',
        'next_text' => '<span class="screen-reader-text">' . esc_html__('Next page', 'stackless-theme') . '</span>' . stackless_theme_icon('chevron-right', 16),
    ]);
}

/** Matches a social profile URL to one of the theme's bundled Tabler brand icons. */
function stackless_theme_social_icon_for_url(string $url): string
{
    $url = strtolower($url);
    if (strpos($url, 'mailto:') === 0) {
        return 'mail';
    }
    $map = [
        'x.com' => 'brand-x',
        'twitter.com' => 'brand-x',
        'github.com' => 'brand-github',
        'youtube.com' => 'brand-youtube',
        'youtu.be' => 'brand-youtube',
        'linkedin.com' => 'brand-linkedin',
        'instagram.com' => 'brand-instagram',
        'facebook.com' => 'brand-facebook',
        'reddit.com' => 'brand-reddit',
        'pinterest.com' => 'brand-pinterest',
        'tiktok.com' => 'brand-tiktok',
        't.me' => 'brand-telegram',
        'telegram.me' => 'brand-telegram',
        'wa.me' => 'brand-whatsapp',
        'whatsapp.com' => 'brand-whatsapp',
        'wordpress.org' => 'brand-wordpress',
        'amazon.' => 'brand-amazon',
        '/feed' => 'rss',
    ];
    foreach ($map as $needle => $icon) {
        if (strpos($url, $needle) !== false) {
            return $icon;
        }
    }
    return 'world';
}

/** Prints the Social links footer menu with automatic brand SVG icons. */
function stackless_theme_social_links(): void
{
    if (!has_nav_menu('social')) {
        return;
    }
    $locations = get_nav_menu_locations();
    $menu_id = (int) ($locations['social'] ?? 0);
    if ($menu_id < 1) {
        return;
    }
    $items = wp_get_nav_menu_items($menu_id);
    if (!is_array($items) || !$items) {
        return;
    }
    echo '<nav class="footer-social" aria-label="' . esc_attr__('Social links', 'stackless-theme') . '"><ul>';
    foreach ($items as $item) {
        if ((int) $item->menu_item_parent !== 0 || empty($item->url)) {
            continue;
        }
        $icon = stackless_theme_social_icon_for_url((string) $item->url);
        $target = !empty($item->target) ? ' target="' . esc_attr((string) $item->target) . '"' : '';
        $rel = !empty($item->xfn) ? (string) $item->xfn : ($item->target === '_blank' ? 'noopener noreferrer' : '');
        $rel_attr = $rel !== '' ? ' rel="' . esc_attr($rel) . '"' : '';
        printf(
            '<li><a href="%1$s" aria-label="%2$s"%3$s%4$s>%5$s</a></li>',
            esc_url((string) $item->url),
            esc_attr(wp_strip_all_tags((string) $item->title)),
            $target, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
            $rel_attr, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
            stackless_theme_icon($icon, 18) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- bundled inline SVG.
        );
    }
    echo '</ul></nav>';
}

/**
 * Header cart link; the count is refreshed by WooCommerce cart fragments. Without WooCommerce,
 * `stackless_theme_cart_link` lets another store (Easy Digital Downloads) supply the link.
 */
function stackless_theme_cart_link(): string
{
    if (!function_exists('WC') || !WC()->cart || !function_exists('wc_get_cart_url')) {
        return (string) apply_filters('stackless_theme_cart_link', '');
    }
    $count = (int) WC()->cart->get_cart_contents_count();
    /* translators: %d: number of items in the cart */
    $label = sprintf(_n('Cart, %d item', 'Cart, %d items', $count, 'stackless-theme'), $count);
    return sprintf(
        '<a class="header-action header-cart" href="%1$s" aria-label="%2$s">%3$s<span class="header-cart__count%4$s" aria-hidden="true">%5$d</span></a>',
        esc_url(wc_get_cart_url()),
        esc_attr($label),
        stackless_theme_icon('shopping-bag', 22),
        $count ? '' : ' is-empty',
        $count
    );
}

/** Header account link: WooCommerce's My Account page, else whatever `stackless_theme_account_url` returns. */
function stackless_theme_account_url(): string
{
    if (function_exists('wc_get_page_permalink') && wc_get_page_id('myaccount') > 0) {
        return (string) wc_get_page_permalink('myaccount');
    }
    return (string) apply_filters('stackless_theme_account_url', '');
}

/** The address of the page being shown, for sign-in and log-out redirects back to it. */
function stackless_theme_account_current_url(): string
{
    $host = isset($_SERVER['HTTP_HOST']) ? sanitize_text_field(wp_unslash($_SERVER['HTTP_HOST'])) : '';
    $path = isset($_SERVER['REQUEST_URI']) ? esc_url_raw(wp_unslash($_SERVER['REQUEST_URI'])) : '/';
    $url = $host !== '' ? set_url_scheme('//' . $host . $path) : home_url('/');
    // Only an address on this site; anything else returns home.
    return wp_validate_redirect($url, home_url('/'));
}

/** Where Log out returns to (Header and menu > After logging out). */
function stackless_theme_account_logout_redirect(): string
{
    switch (stackless_theme_sanitize_account_logout(stackless_theme_option('stackless_header_account_logout'))) {
        case 'current':
            return stackless_theme_account_current_url();
        case 'login':
            return wp_login_url();
        default:
            return home_url('/');
    }
}

/**
 * The Create account link for signed-out visitors: the WordPress registration page when the site
 * accepts registrations, else the WooCommerce account page when it registers customers, else ''.
 * Filter stackless_theme_account_register_url for another store's sign-up page.
 */
function stackless_theme_account_register_url(): string
{
    $url = '';
    if (get_option('users_can_register')) {
        $url = wp_registration_url();
    } elseif (function_exists('wc_get_page_permalink') && get_option('woocommerce_enable_myaccount_registration') === 'yes') {
        $url = (string) wc_get_page_permalink('myaccount');
    }
    return (string) apply_filters('stackless_theme_account_register_url', $url);
}

/** "4 min read", from the post's word count at about 220 words a minute (Unicode-safe). */
function stackless_theme_reading_time(): string
{
    $text = wp_strip_all_tags(strip_shortcodes((string) get_post_field('post_content', get_the_ID())));
    $words = (int) preg_match_all('/[\p{L}\p{M}\p{N}]+/u', $text);
    // CJK scripts have no word spaces; count ideographs at ~500 characters per minute (~2.25 chars per word).
    $cjk = (int) preg_match_all('/[\x{4E00}-\x{9FFF}\x{3040}-\x{30FF}\x{AC00}-\x{D7AF}]/u', $text);
    $effective = $cjk > 0 ? max($words, (int) round($cjk / 2.25)) : $words;
    $minutes = max(1, (int) ceil($effective / 220));
    /* translators: %d: minutes */
    return sprintf(_n('%d min read', '%d min read', $minutes, 'stackless-theme'), $minutes);
}

/**
 * Compact currency switcher from Stackless for WooCommerce's Storefront Currency Selector.
 * Renders nothing unless that module is on and at least two currencies are enabled.
 * Filter `stackless_theme_currency_switcher` (bool, $location) to hide it per location.
 */
function stackless_theme_currency_switcher(string $location): void
{
    if (!apply_filters('stackless_theme_currency_switcher', true, $location)) {
        return;
    }
    if (!shortcode_exists('stackless_currency_selector')) {
        // No store plugin selector: the theme's own, from a currency provider (inc/currency.php).
        echo stackless_theme_currency_selector($location); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped while built.
        return;
    }
    $format = $location === 'header' ? 'code' : 'code_symbol';
    echo do_shortcode(sprintf(
        '[stackless_currency_selector show_label="%s" label="%s" format="%s" class="st-currency st-currency--%s"]',
        $location === 'menu' ? 'yes' : 'no',
        esc_attr__('Currency', 'stackless-theme'),
        $format,
        sanitize_html_class($location)
    ));
}

/**
 * IDs of related items of a post type: for posts, same-category posts first; for other types,
 * items sharing a term in the type's first taxonomy first. Topped up with recent items. Cached per
 * item for a day; publishing, editing or unpublishing any of them bumps the version and refreshes all.
 */
function stackless_theme_related_post_ids(int $post_id, int $count, string $post_type = 'post'): array
{
    $version = (string) get_option('stackless_theme_related_version', '1');
    $key = 'stackless_related_' . $post_id;
    $cached = get_transient($key);
    if (is_array($cached) && ($cached['v'] ?? '') === $version && (int) ($cached['n'] ?? 0) === $count) {
        return array_map('intval', (array) $cached['ids']);
    }

    $args = [
        'post_type' => $post_type,
        'posts_per_page' => $count,
        'post__not_in' => [$post_id],
        'ignore_sticky_posts' => true,
        'no_found_rows' => true,
        'fields' => 'ids',
    ];
    $first = [];
    if ($post_type === 'post') {
        $first = ['category__in' => wp_get_post_categories($post_id)];
    } else {
        $taxonomies = get_object_taxonomies($post_type);
        $taxonomy = $taxonomies ? (string) reset($taxonomies) : '';
        $terms = $taxonomy !== '' ? wp_get_post_terms($post_id, $taxonomy, ['fields' => 'ids']) : [];
        if ($terms && !is_wp_error($terms)) {
            $first = ['tax_query' => [['taxonomy' => $taxonomy, 'terms' => $terms]]];
        }
    }
    $ids = $first ? get_posts($args + $first) : [];
    if (count($ids) < $count) {
        $ids = array_merge($ids, get_posts(array_merge($args, [
            'posts_per_page' => $count - count($ids),
            'post__not_in' => array_merge([$post_id], $ids),
        ])));
    }
    $ids = array_map('intval', $ids);
    set_transient($key, ['v' => $version, 'n' => $count, 'ids' => $ids], DAY_IN_SECONDS);
    return $ids;
}

add_action('transition_post_status', 'stackless_theme_related_bump', 10, 3);
function stackless_theme_related_bump(string $new_status, string $old_status, $post): void
{
    if ($new_status === $old_status) {
        return;
    }
    $types = array_merge(['post'], function_exists('stackless_theme_custom_post_types') ? array_keys(stackless_theme_custom_post_types()) : []);
    if ($post instanceof WP_Post && in_array($post->post_type, $types, true) && ($new_status === 'publish' || $old_status === 'publish')) {
        update_option('stackless_theme_related_version', (string) time(), true);
    }
}

add_action('set_object_terms', 'stackless_theme_related_bump_terms', 10, 6);
function stackless_theme_related_bump_terms(int $object_id, array $terms, array $tt_ids, string $taxonomy, bool $append, array $old_tt_ids): void
{
    if ($tt_ids === $old_tt_ids || get_post_status($object_id) !== 'publish') {
        return;
    }
    $types = array_merge(['post'], function_exists('stackless_theme_custom_post_types') ? array_keys(stackless_theme_custom_post_types()) : []);
    if (in_array((string) get_post_type($object_id), $types, true)) {
        update_option('stackless_theme_related_version', (string) time(), true);
    }
}

/**
 * The store's main product listing: the WooCommerce shop, the download archive, or whatever
 * `stackless_theme_shop_url` returns (FluentCart's shop page). Empty when there is no store.
 */
function stackless_theme_shop_url(): string
{
    if (function_exists('wc_get_page_id') && wc_get_page_id('shop') > 0) {
        return (string) wc_get_page_permalink('shop');
    }
    if (class_exists('Easy_Digital_Downloads') && post_type_exists('download')) {
        return (string) get_post_type_archive_link('download');
    }
    return (string) apply_filters('stackless_theme_shop_url', '');
}

/** The store's product category taxonomy, when it exists. */
function stackless_theme_store_taxonomy(): string
{
    foreach (['product_cat', 'download_category', 'product-categories'] as $taxonomy) {
        if (taxonomy_exists($taxonomy)) {
            return (string) apply_filters('stackless_theme_store_taxonomy', $taxonomy);
        }
    }
    return (string) apply_filters('stackless_theme_store_taxonomy', '');
}

/** Product categories that hold at least one product, most used first. */
function stackless_theme_store_terms_with_products(int $limit = 8): array
{
    $taxonomy = stackless_theme_store_taxonomy();
    if ($taxonomy === '') {
        return [];
    }
    $terms = get_terms(['taxonomy' => $taxonomy, 'hide_empty' => true, 'orderby' => 'count', 'order' => 'DESC', 'number' => $limit]);
    return is_array($terms) ? $terms : [];
}

/**
 * A product in search results: its image and price markup, from whichever store owns the post
 * type. Null for posts and pages, which keep the post summary.
 *
 * @return array{image: string, price: string}|null
 */
function stackless_theme_search_product(WP_Post $post): ?array
{
    $product = apply_filters('stackless_theme_search_product', null, $post);
    if (!is_array($product)) {
        return null;
    }
    return ['image' => (string) ($product['image'] ?? ''), 'price' => (string) ($product['price'] ?? '')];
}

/**
 * Whether a FluentCart product or EDD download is on sale, through stackless_theme_product_on_sale
 * ($on_sale, $post_id, $store). FluentCart answers from its prices; EDD has no sale price, so a
 * download is never on sale unless a filter says so.
 */
function stackless_theme_product_on_sale(int $post_id, string $store): bool
{
    return (bool) apply_filters('stackless_theme_product_on_sale', false, $post_id, $store);
}

/**
 * The sale badge on a store card or product page, like WooCommerce's .onsale. Part:
 * product_sale_badge, with $context['store'], ['post_id'] and ['placement'] ('card' or 'single').
 * Prints nothing, and fires no hooks, when the product is not on sale.
 */
function stackless_theme_sale_badge(array $context): void
{
    if (!stackless_theme_product_on_sale((int) ($context['post_id'] ?? 0), (string) ($context['store'] ?? ''))) {
        return;
    }
    stackless_theme_part('product_sale_badge', static function (array $context): void {
        printf(
            '<span class="%1$s">%2$s</span>',
            stackless_theme_class('product_sale_badge', ['stackless-sale-badge'], $context), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the helper.
            esc_html(stackless_theme_text('sale_badge', __('Sale', 'stackless-theme'), $context))
        );
    }, $context);
}

/**
 * An SVG logo drawn with `currentColor` takes the color of the text around it only when it is
 * inline: as an <img> it renders black and disappears on a dark header. Such a logo is printed
 * inline, so it follows the header's text color and dark mode. Other logos stay as images.
 */
add_filter('get_custom_logo', 'stackless_theme_inline_svg_logo', 10, 2);
function stackless_theme_inline_svg_logo(string $html, $blog_id = 0): string
{
    $switched = false;
    if (is_multisite() && (int) $blog_id > 0 && (int) $blog_id !== get_current_blog_id()) {
        switch_to_blog((int) $blog_id);
        $switched = true;
    }
    $id = (int) get_theme_mod('custom_logo');
    $svg = ($html !== '' && $id && get_post_mime_type($id) === 'image/svg+xml') ? stackless_theme_logo_svg_markup($id) : '';
    $name = get_bloginfo('name');
    if ($switched) {
        restore_current_blog();
    }
    if ($svg === '') {
        return $html;
    }
    $inline = preg_replace_callback('/<img\b[^>]*>/i', static function () use ($svg): string {
        return $svg;
    }, $html, 1);
    if (!is_string($inline)) {
        return $html;
    }
    if (stripos($inline, 'aria-label=') === false) {
        $label = esc_attr($name);
        $inline = preg_replace_callback('/<a\b/i', static function (array $m) use ($label): string {
            return $m[0] . ' aria-label="' . $label . '"';
        }, $inline, 1);
    }
    return (string) $inline;
}

/** The logo file as safe inline SVG, or '' when it is unreadable, too large or not drawn with currentColor. */
function stackless_theme_logo_svg_markup(int $id): string
{
    $file = (string) get_attached_file($id);
    if ($file === '' || !is_readable($file) || filesize($file) > 51200) {
        return '';
    }
    $svg = (string) file_get_contents($file); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local attachment file.
    if (stripos($svg, 'currentcolor') === false || !preg_match('/<svg\b.*<\/svg>/is', $svg, $m)) {
        return '';
    }
    $common = array_fill_keys(['id', 'class', 'viewbox', 'xmlns', 'fill', 'fill-rule', 'clip-rule', 'clip-path', 'mask', 'stroke', 'stroke-width', 'stroke-linecap', 'stroke-linejoin', 'stroke-miterlimit', 'opacity', 'fill-opacity', 'stroke-opacity', 'd', 'cx', 'cy', 'r', 'rx', 'ry', 'x', 'y', 'x1', 'y1', 'x2', 'y2', 'width', 'height', 'points', 'transform', 'offset', 'stop-color', 'stop-opacity', 'gradientunits', 'gradienttransform', 'preserveaspectratio', 'role', 'aria-labelledby', 'aria-hidden', 'focusable', 'font-size', 'font-family', 'font-weight', 'text-anchor'], true);
    $allowed = [];
    foreach (['svg', 'g', 'path', 'circle', 'ellipse', 'rect', 'line', 'polyline', 'polygon', 'title', 'desc', 'defs', 'lineargradient', 'radialgradient', 'stop', 'use', 'clippath', 'mask', 'symbol', 'text', 'tspan'] as $tag) {
        $allowed[$tag] = $common;
    }
    $allowed['use']['href'] = true;
    $allowed['use']['xlink:href'] = true;
    $svg = wp_kses($m[0], $allowed);
    // Strip external references from <use> so inline SVGs can only reference local #ids.
    $svg = (string) preg_replace('/\s(?:xlink:)?href="(?!#)[^"]*"/i', '', $svg);
    // The link carries the accessible name, as the <img> alt did: the graphic itself is decorative here.
    $svg = (string) preg_replace_callback('/^<svg\b[^>]*>/i', static function (array $m): string {
        $open = (string) preg_replace('/\s(?:role|aria-labelledby|aria-hidden|focusable|class|width|height)=(?:"[^"]*"|\'[^\']*\')/i', '', $m[0]);
        return (string) preg_replace('/^<svg\b/i', '<svg class="custom-logo" aria-hidden="true" focusable="false"', $open, 1);
    }, $svg, 1);
    $svg = (string) preg_replace('/<(title|desc)\b[^>]*>.*?<\/\1>/is', '', $svg);
    return $svg;
}

/* ------------------------------------------------------------------ Author profile */

/**
 * An author's public profile, used by the author box, the author archive header and anything else
 * that shows an author. The theme fills in what WordPress stores (name, biographical info, website);
 * a plugin adds the rest through the stackless_theme_author_profile filter, as Stackless Pro's
 * Author enhancements module does.
 *
 * Keys: id, name, url (the author archive), bio, title (job title), organization, organization_url,
 * experience (a short line such as "12 years in finance"), credentials (string[]), expertise (string[]), links (list of [network, label, url]; network is a
 * slug such as x, linkedin, github, youtube, website or email).
 *
 * @return array Empty for a user that does not exist.
 */
function stackless_theme_author_profile(int $user_id): array
{
    static $cache = [];
    if (isset($cache[$user_id])) {
        return $cache[$user_id];
    }
    $user = $user_id > 0 ? get_userdata($user_id) : false;
    if (!$user) {
        return $cache[$user_id] = [];
    }
    $links = [];
    // An author's website that is this site adds nothing to a profile on this site.
    $host = static function (string $url): string {
        return (string) preg_replace('/^www\./', '', strtolower((string) wp_parse_url($url, PHP_URL_HOST)));
    };
    if ((string) $user->user_url !== '' && $host((string) $user->user_url) !== $host(home_url())) {
        $links[] = ['network' => 'website', 'label' => __('Website', 'stackless-theme'), 'url' => (string) $user->user_url];
    }
    $profile = [
        'id' => $user_id,
        'name' => (string) $user->display_name,
        'url' => get_author_posts_url($user_id),
        'bio' => (string) $user->description,
        'title' => '',
        'organization' => '',
        'organization_url' => '',
        'experience' => '',
        'credentials' => [],
        'expertise' => [],
        'links' => $links,
    ];
    /**
     * Filters an author's public profile.
     *
     * @param array $profile The keys above.
     * @param int   $user_id
     */
    $filtered = apply_filters('stackless_theme_author_profile', $profile, $user_id);
    $profile = array_merge($profile, is_array($filtered) ? $filtered : []);
    foreach (['name', 'url', 'bio', 'title', 'organization', 'organization_url', 'experience'] as $key) {
        $profile[$key] = trim((string) $profile[$key]);
    }
    foreach (['credentials', 'expertise'] as $key) {
        $profile[$key] = array_values(array_filter(array_map(static function ($item): string {
            return trim(wp_strip_all_tags((string) $item));
        }, (array) $profile[$key]), 'strlen'));
    }
    $seen = [];
    $profile['links'] = array_values(array_filter(array_map(static function ($link) use (&$seen) {
        $link = is_array($link) ? $link : [];
        $url = trim((string) ($link['url'] ?? ''));
        $key = rtrim((string) preg_replace('#^https?://(www\.)?#', '', strtolower($url)), '/');
        if ($url === '' || isset($seen[$key])) {
            return null;
        }
        $seen[$key] = true;
        $network = sanitize_key((string) ($link['network'] ?? 'link'));
        return ['network' => $network !== '' ? $network : 'link', 'label' => trim((string) ($link['label'] ?? '')) ?: $url, 'url' => $url];
    }, (array) $profile['links'])));
    return $cache[$user_id] = $profile;
}

/** The job title line ("Founder · Gatilab"), or '' when the profile has neither. */
function stackless_theme_author_role_html(array $profile, string $class = 'author-role'): string
{
    $title = (string) ($profile['title'] ?? '');
    $org = (string) ($profile['organization'] ?? '');
    if ($org !== '' && $title !== '' && stripos($title, $org) !== false) {
        $org = '';
    }
    if ($title === '' && $org === '') {
        return '';
    }
    $org_html = $org;
    if ($org !== '') {
        $org_html = esc_html($org);
        if ((string) ($profile['organization_url'] ?? '') !== '') {
            $org_html = '<a href="' . esc_url($profile['organization_url']) . '">' . $org_html . '</a>';
        }
    }
    $parts = array_filter([$title !== '' ? esc_html($title) : '', $org_html]);
    return '<p class="' . esc_attr($class) . '">' . implode(' <span aria-hidden="true">&middot;</span> ', $parts) . '</p>';
}

/** Credentials as a list with an award icon, or ''. */
function stackless_theme_author_credentials_html(array $profile, string $class = 'author-credentials'): string
{
    if (empty($profile['credentials'])) {
        return '';
    }
    $items = '';
    foreach ((array) $profile['credentials'] as $credential) {
        $items .= '<li>' . stackless_theme_icon('award', 16) . '<span>' . esc_html($credential) . '</span></li>';
    }
    return '<ul class="' . esc_attr($class) . '" aria-label="' . esc_attr(stackless_theme_text('author_credentials', __('Credentials', 'stackless-theme'))) . '">' . $items . '</ul>';
}

/** Areas of expertise as chips, or ''. */
function stackless_theme_author_expertise_html(array $profile, string $class = 'author-expertise'): string
{
    if (empty($profile['expertise'])) {
        return '';
    }
    $items = '';
    foreach ((array) $profile['expertise'] as $topic) {
        $items .= '<li class="chip">' . esc_html($topic) . '</li>';
    }
    return '<ul class="' . esc_attr($class) . '" aria-label="' . esc_attr(stackless_theme_text('author_expertise', __('Writes about', 'stackless-theme'))) . '">' . $items . '</ul>';
}

/** Profile links as icon buttons (website, social profiles, email), or ''. */
function stackless_theme_author_links_html(array $profile, string $class = 'author-links', int $size = 18): string
{
    if (empty($profile['links'])) {
        return '';
    }
    $icons = (array) apply_filters('stackless_theme_author_link_icons', [
        'website' => 'world', 'email' => 'mail', 'x' => 'brand-x', 'twitter' => 'brand-x', 'linkedin' => 'brand-linkedin',
        'github' => 'brand-github', 'youtube' => 'brand-youtube', 'instagram' => 'brand-instagram', 'facebook' => 'brand-facebook',
        'pinterest' => 'brand-pinterest', 'tiktok' => 'brand-tiktok', 'wikipedia' => 'brand-wikipedia', 'wordpress' => 'brand-wordpress',
        'telegram' => 'brand-telegram', 'whatsapp' => 'brand-whatsapp', 'reddit' => 'brand-reddit', 'rss' => 'rss',
    ]);
    $items = '';
    foreach ((array) $profile['links'] as $link) {
        $icon = stackless_theme_icon((string) ($icons[$link['network']] ?? 'link'), $size);
        $is_mail = strpos($link['url'], 'mailto:') === 0;
        $items .= sprintf(
            '<li><a href="%1$s"%2$s>%3$s<span class="screen-reader-text">%4$s</span></a></li>',
            esc_url($link['url'], $is_mail ? ['mailto'] : null),
            $is_mail ? '' : ' rel="me noopener" target="_blank"',
            $icon,
            esc_html($link['label'])
        );
    }
    return '<ul class="' . esc_attr($class) . '" aria-label="' . esc_attr(stackless_theme_text('author_links', __('Profiles', 'stackless-theme'))) . '">' . $items . '</ul>';
}

/**
 * Topics for an author: the profile's own list when it has one, else the author's most used
 * categories (linked), up to $limit. Cached for 12 hours per author.
 *
 * @return array<int, array{label: string, url: string}>
 */
function stackless_theme_author_topics(array $profile, int $limit = 6): array
{
    if (!empty($profile['expertise'])) {
        return array_map(static function (string $topic): array {
            return ['label' => $topic, 'url' => ''];
        }, array_slice((array) $profile['expertise'], 0, $limit));
    }
    $key = 'stackless_author_topics_' . (int) $profile['id'];
    $counts = get_transient($key);
    if (!is_array($counts)) {
        $ids = get_posts(['author' => (int) $profile['id'], 'post_type' => 'post', 'post_status' => 'publish', 'numberposts' => 300, 'fields' => 'ids', 'no_found_rows' => true]);
        $counts = [];
        foreach ($ids as $id) {
            foreach ((array) get_the_category((int) $id) as $term) {
                $counts[(int) $term->term_id] = ($counts[(int) $term->term_id] ?? 0) + 1;
            }
        }
        arsort($counts);
        set_transient($key, $counts, 12 * HOUR_IN_SECONDS);
    }
    $out = [];
    foreach (array_keys($counts) as $term_id) {
        $term = get_term((int) $term_id, 'category');
        if ($term instanceof WP_Term && (int) $term_id !== (int) get_option('default_category')) {
            $out[] = ['label' => $term->name, 'url' => (string) get_category_link($term)];
        }
        if (count($out) >= $limit) {
            break;
        }
    }
    return $out;
}

/** The oldest published post's date for an author, or ''. */
function stackless_theme_author_since(int $user_id): string
{
    $first = get_posts(['author' => $user_id, 'post_type' => 'post', 'post_status' => 'publish', 'numberposts' => 1, 'orderby' => 'date', 'order' => 'ASC', 'fields' => 'ids', 'no_found_rows' => true]);
    return $first ? (string) get_the_date('F Y', (int) $first[0]) : '';
}

/**
 * The profile header at the top of an author archive: photo, name, role, bio and credentials,
 * beside an author panel with stats, topics, a search of the author's posts and profile links.
 */
function stackless_theme_the_author_profile(array $profile): void
{
    $user_id = (int) $profile['id'];
    $count = (int) count_user_posts($user_id, 'post', true);
    $since = $count > 0 ? stackless_theme_author_since($user_id) : '';
    $first_name = (string) get_the_author_meta('first_name', $user_id);
    $first_name = $first_name !== '' ? $first_name : (string) $profile['name'];

    echo '<div class="author-header">';
    echo '<div class="author-header__main">';
    echo '<div class="author-header__id">';
    echo get_avatar($user_id, 112, '', '', ['class' => 'author-header__avatar']); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core markup.
    echo '<div><h1 class="page-title">' . esc_html($profile['name']) . '</h1>';
    echo stackless_theme_author_role_html($profile, 'author-role author-header__role'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where built.
    echo '</div></div>';
    if ($profile['bio'] !== '' && stackless_theme_option('stackless_archive_description')) {
        $bio_id = wp_unique_id('author-bio-');
        echo '<div class="archive-description author-header__bio" id="' . esc_attr($bio_id) . '" data-author-bio>' . wpautop(esc_html($profile['bio'])) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped first.
        echo '<button type="button" class="author-header__more" aria-expanded="false" aria-controls="' . esc_attr($bio_id) . '" hidden>' . esc_html(stackless_theme_text('author_read_more', __('Read more', 'stackless-theme'))) . '</button>';
    }
    echo stackless_theme_author_credentials_html($profile); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where built.
    echo '</div>';

    echo '<aside class="author-panel" aria-label="' . esc_attr(sprintf(/* translators: %s: author name */ __('About %s', 'stackless-theme'), $profile['name'])) . '">';
    $stats = [];
    if ((string) ($profile['experience'] ?? '') !== '') {
        $stats[] = ['value' => (string) $profile['experience'], 'label' => ''];
    }
    if ($count > 0) {
        /* translators: %s: number of posts */
        $stats[] = ['value' => number_format_i18n($count), 'label' => _n('article', 'articles', $count, 'stackless-theme')];
    }
    if ($since !== '') {
        $stats[] = ['value' => $since, 'label' => __('writing since', 'stackless-theme'), 'before' => true];
    }
    if ($stats) {
        echo '<ul class="author-panel__stats">';
        foreach ($stats as $stat) {
            $label = $stat['label'] !== '' ? '<span>' . esc_html($stat['label']) . '</span>' : '';
            echo '<li>' . (!empty($stat['before']) ? $label . '<b>' . esc_html($stat['value']) . '</b>' : '<b>' . esc_html($stat['value']) . '</b>' . $label) . '</li>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped parts.
        }
        echo '</ul>';
    }
    $topics = stackless_theme_author_topics($profile);
    if ($topics) {
        echo '<p class="author-panel__title">' . esc_html(stackless_theme_text('author_expertise', __('Writes about', 'stackless-theme'))) . '</p><ul class="author-expertise">';
        foreach ($topics as $topic) {
            echo '<li>' . ($topic['url'] !== '' ? '<a class="chip" href="' . esc_url($topic['url']) . '">' . esc_html($topic['label']) . '</a>' : '<span class="chip">' . esc_html($topic['label']) . '</span>') . '</li>';
        }
        echo '</ul>';
    }
    if ($count > 1) {
        $search_id = wp_unique_id('author-search-');
        $user = get_userdata($user_id);
        echo '<form role="search" method="get" class="search-form author-panel__search" action="' . esc_url(home_url('/')) . '">';
        /* translators: %s: author's first name */
        $placeholder = sprintf(__('Search %s\'s posts', 'stackless-theme'), $first_name);
        echo '<label class="screen-reader-text" for="' . esc_attr($search_id) . '">' . esc_html($placeholder) . '</label>';
        echo '<span class="search-form__icon">' . stackless_theme_icon('search', 18) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- theme SVG.
        echo '<input type="search" id="' . esc_attr($search_id) . '" class="search-field" name="s" placeholder="' . esc_attr(stackless_theme_text('author_search_placeholder', __('Search these posts', 'stackless-theme'))) . '">';
        echo '<input type="hidden" name="author_name" value="' . esc_attr($user ? $user->user_nicename : '') . '">';
        echo '<button type="submit" class="search-submit">' . esc_html(stackless_theme_text('search', __('Search', 'stackless-theme'))) . '</button></form>';
    }
    echo stackless_theme_author_links_html($profile); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where built.
    echo '</aside>';
    echo '</div>';
}
