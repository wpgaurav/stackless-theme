<?php
/**
 * Theme options in Appearance > Customize > Stackless Theme: one panel holding Colors, Typography,
 * Layout, Header, Blog, Store, the shop toolbars, Footer and Custom code. The store options follow
 * the store plugins that are active, so a FluentCart site sees FluentCart's choices and nothing
 * for WooCommerce or Easy Digital Downloads.
 *
 * Setting IDs are unchanged from earlier versions; only the sections they appear in moved.
 *
 * @package Stackless_Theme
 */

defined('ABSPATH') || exit;

const STACKLESS_THEME_RELATED_DEFAULT = 6;
const STACKLESS_THEME_RELATED_MAX = 12;
const STACKLESS_THEME_PANEL = 'stackless_theme_panel';

/**
 * Default for every on/off and choice option. Filter stackless_theme_option_defaults to ship a
 * site layout's defaults: they apply wherever the site owner has not saved a value of their own.
 */
function stackless_theme_option_defaults(): array
{
    return (array) apply_filters('stackless_theme_option_defaults', stackless_theme_core_option_defaults());
}

/** The theme's own defaults, before stackless_theme_option_defaults. */
function stackless_theme_core_option_defaults(): array
{
    return [
        'stackless_mobile_menu' => 'dropdown',
        'stackless_header_layout' => 'default',
        'stackless_header_sticky' => true,
        'stackless_header_hide_on_scroll' => false,
        'stackless_header_height' => 64,
        'stackless_header_width' => 'wide',
        'stackless_header_border' => true,
        'stackless_header_blur' => true,
        'stackless_header_nav_size' => 15,
        'stackless_header_nav_case' => 'none',
        'stackless_header_search' => true,
        'stackless_header_transparent' => 'off',
        'stackless_header_transparent_text' => 'light',
        'stackless_header_rail_width' => 280,
        'stackless_header_rail_collapse' => 'icons',
        'stackless_header_rail_default' => 'expanded',
        'stackless_header_rail_search' => true,
        'stackless_header_rail_list_title' => '',
        'stackless_header_lean_menus' => false,
        'stackless_header_account_in' => 'full',
        'stackless_header_account_role' => false,
        'stackless_header_account_dashboard' => false,
        'stackless_header_account_profile' => false,
        'stackless_header_account_extras' => false,
        'stackless_header_account_logout' => 'home',
        'stackless_header_account_out' => 'signin',
        'stackless_header_account_signin_url' => '',
        'stackless_header_account_signin_label' => '',
        'stackless_blog_sidebar' => true,
        'stackless_classic_widgets' => false,
        'stackless_archive_layout' => 'list',
        'stackless_archive_card_style' => 'card',
        'stackless_archive_image' => true,
        'stackless_archive_image_ratio' => '',
        'stackless_archive_category' => false,
        'stackless_archive_meta' => true,
        'stackless_archive_reading_time' => false,
        'stackless_archive_excerpt' => true,
        'stackless_excerpt_length' => 28,
        'stackless_archive_read_more' => true,
        'stackless_archive_read_more_text' => '',
        'stackless_archive_pagination' => 'numbers',
        'stackless_archive_prefix' => true,
        'stackless_archive_description' => true,
        'stackless_archive_subcategories' => false,
        'stackless_single_category' => true,
        'stackless_single_standfirst' => true,
        'stackless_single_author' => true,
        'stackless_single_date' => 'published',
        'stackless_single_original_date' => 'hidden',
        'stackless_single_original_date_text' => '',
        'stackless_single_reading_time' => true,
        'stackless_single_image' => 'wide',
        'stackless_single_image_ratio' => '',
        'stackless_single_tags' => true,
        'stackless_single_author_box' => true,
        'stackless_single_post_nav' => true,
        'stackless_related_title' => '',
        'stackless_related_columns' => 3,
        'stackless_related_date' => true,
        'stackless_single_layout' => 'centered',
        'stackless_page_layout' => 'centered',
        'stackless_single_sidebar_sticky' => true,
        'stackless_single_header' => 'center',
        'stackless_single_breadcrumbs' => false,
        'stackless_single_category_position' => 'above',
        'stackless_single_byline_position' => 'below',
        'stackless_footer_credit' => true,
        'stackless_footer_layout' => 'split',
        'stackless_footer_tone' => 'surface',
        'stackless_store_header_cart' => true,
        'stackless_store_header_account' => true,
        'stackless_store_breadcrumb' => true,
        'stackless_store_categories' => true,
        'stackless_store_related' => true,
        'stackless_store_sticky_summary' => true,
        'stackless_store_sale_badge' => true,
        'stackless_store_card_ratio' => '',
        'stackless_store_card_fit' => '',
        'stackless_store_live_search' => true,
        'stackless_store_search_results' => true,
        'stackless_store_search_links' => true,
    ];
}

/**
 * A theme option, with its default when it has never been saved. The value passes through core's
 * theme_mod_{$key} filter and then stackless_theme_option_{$key} and stackless_theme_option.
 */
function stackless_theme_option(string $key)
{
    $defaults = stackless_theme_option_defaults();
    $value = get_theme_mod($key, $defaults[$key] ?? null);
    $value = is_bool($defaults[$key] ?? null) ? (bool) $value : $value;
    $value = apply_filters("stackless_theme_option_{$key}", $value);
    return apply_filters('stackless_theme_option', $value, $key);
}

/**
 * The store plugins Stackless styles that are active, keyed fluentcart, woocommerce and edd, each
 * with its display name. Empty when the site has no store.
 */
function stackless_theme_store_setup(): array
{
    return array_filter([
        'fluentcart' => defined('FLUENTCART_VERSION') ? 'FluentCart' : '',
        'woocommerce' => class_exists('WooCommerce') ? 'WooCommerce' : '',
        'edd' => class_exists('Easy_Digital_Downloads') ? 'Easy Digital Downloads' : '',
    ]);
}

/** How many related items to show for 'posts', 'products' or 'downloads'. 0 hides the section. */
function stackless_theme_related_count(string $type): int
{
    $count = (int) get_theme_mod('stackless_related_' . $type, STACKLESS_THEME_RELATED_DEFAULT);
    return max(0, min(STACKLESS_THEME_RELATED_MAX, $count));
}

function stackless_theme_sanitize_related_count($value): int
{
    return max(0, min(STACKLESS_THEME_RELATED_MAX, (int) $value));
}

function stackless_theme_sanitize_mobile_menu($value): string
{
    return in_array($value, ['dropdown', 'drawer'], true) ? $value : 'dropdown';
}

/** Header layout presets: 'default', 'centered' or 'split'. See stackless_theme_header_layout(). */
function stackless_theme_header_layout_choices(): array
{
    return [
        'default' => __('Logo and menu on the left, buttons on the right', 'stackless-theme'),
        'centered' => __('Centered logo, menu on the left, buttons on the right', 'stackless-theme'),
        'split' => __('Menu split around a centered logo (primary left, Header right menu right)', 'stackless-theme'),
        'sidebar' => __('Sidebar: a fixed side rail with the menus, and a slim top bar', 'stackless-theme'),
    ];
}

/** Sidebar layout rail width in pixels, 240 to 320. */
function stackless_theme_sanitize_rail_width($value): int
{
    return max(240, min(320, (int) $value ?: 280));
}

/** How the sidebar layout's rail collapses on desktops: to 'icons', 'hidden', or 'off' (never). */
function stackless_theme_sanitize_rail_collapse($value): string
{
    return in_array($value, ['icons', 'hidden', 'off'], true) ? $value : 'icons';
}

function stackless_theme_sanitize_rail_default($value): string
{
    return in_array($value, ['expanded', 'collapsed'], true) ? $value : 'expanded';
}

/** Signed-in account button: 'full' (avatar and name), 'avatar', 'name' or 'off'. */
function stackless_theme_sanitize_account_in($value): string
{
    return in_array($value, ['full', 'avatar', 'name', 'off'], true) ? $value : 'full';
}

/** Where Log out returns to: 'home', 'current' (the same page) or 'login'. */
function stackless_theme_sanitize_account_logout($value): string
{
    return in_array($value, ['home', 'current', 'login'], true) ? $value : 'home';
}

/** Signed-out account area: 'signin', 'both' (Sign in and Create account) or 'off'. */
function stackless_theme_sanitize_account_out($value): string
{
    return in_array($value, ['signin', 'both', 'off'], true) ? $value : 'signin';
}

function stackless_theme_sanitize_header_layout($value): string
{
    return is_string($value) && array_key_exists($value, stackless_theme_header_layout_choices()) ? $value : 'default';
}

/** Where the header sits over the first section: 'off', 'front', 'hero' or 'all'. */
function stackless_theme_sanitize_header_transparent($value): string
{
    return in_array($value, ['off', 'front', 'hero', 'all'], true) ? $value : 'off';
}

function stackless_theme_sanitize_header_transparent_text($value): string
{
    return in_array($value, ['light', 'dark'], true) ? $value : 'light';
}

function stackless_theme_sanitize_header_height($value): int
{
    $v = (int) $value;
    return $v === 0 ? 64 : max(48, min(96, $v));
}

function stackless_theme_sanitize_header_width($value): string
{
    return $value === 'full' ? 'full' : 'wide';
}

function stackless_theme_sanitize_header_nav_size($value): int
{
    $v = (int) $value;
    return $v === 0 ? 15 : max(13, min(18, $v));
}

function stackless_theme_sanitize_store_card_ratio($value): string
{
    return in_array((string) $value, ['1/1', '4/3', '3/4', '16/10'], true) ? (string) $value : '';
}

function stackless_theme_sanitize_store_card_fit($value): string
{
    return in_array((string) $value, ['cover', 'contain'], true) ? (string) $value : '';
}

/** Body classes for the header, footer, archive and store options. */
add_filter('body_class', 'stackless_theme_option_body_class');
function stackless_theme_option_body_class(array $classes): array
{
    if (stackless_theme_option('stackless_mobile_menu') === 'drawer') {
        $classes[] = 'has-menu-drawer';
    }
    if (function_exists('stackless_theme_header_has_rail') && stackless_theme_header_has_rail()) {
        // Sidebar layout: the rail and top bar are always in view, so Keep the header in view does
        // not apply; hide-on-scroll moves only the top bar.
        $classes[] = 'has-rail';
        $classes[] = 'rail-collapse-' . stackless_theme_sanitize_rail_collapse(stackless_theme_option('stackless_header_rail_collapse'));
        if (stackless_theme_option('stackless_header_hide_on_scroll')) {
            $classes[] = 'has-bar-autohide';
        }
    } else {
        if (!stackless_theme_option('stackless_header_sticky')) {
            $classes[] = 'has-static-header';
        } elseif (stackless_theme_option('stackless_header_hide_on_scroll')) {
            // theme.js hides the sticky header on the way down and brings it back on the way up.
            $classes[] = 'has-header-autohide';
        }
        if (stackless_theme_option('stackless_header_width') === 'full') {
            $classes[] = 'has-header-full';
        }
        if (!stackless_theme_option('stackless_header_border')) {
            $classes[] = 'has-header-borderless';
        }
        if (!stackless_theme_option('stackless_header_blur')) {
            $classes[] = 'has-header-solid';
        }
    }
    if (stackless_theme_option('stackless_footer_layout') === 'centered') {
        $classes[] = 'has-footer-centered';
    }
    if (stackless_theme_option('stackless_footer_tone') === 'dark') {
        $classes[] = 'has-footer-dark';
    }
    $card_style = (string) stackless_theme_option('stackless_archive_card_style');
    if (in_array($card_style, ['plain', 'elevated'], true)) {
        $classes[] = 'has-cards-' . $card_style;
    }
    if (stackless_theme_option('stackless_archive_image_ratio') === 'auto') {
        $classes[] = 'has-cards-original';
    }
    if (!stackless_theme_option('stackless_store_sticky_summary')) {
        $classes[] = 'has-static-product-summary';
    }
    if (!stackless_theme_option('stackless_store_sale_badge')) {
        $classes[] = 'has-no-sale-badge';
    }
    return $classes;
}

/** The blog sidebar follows its Blog option. */
add_filter('stackless_theme_blog_sidebar', static function ($show) {
    return $show && stackless_theme_option('stackless_blog_sidebar');
});

/** With live results off, the header search is a plain site search. Runs after the stores add their endpoint. */
add_filter('stackless_theme_search_config', static function (array $config): array {
    if (!stackless_theme_option('stackless_store_live_search')) {
        $config['productsApi'] = '';
    }
    return $config;
}, 99);

/** Search results show products as plain post summaries when that option is off. Runs after the stores fill it in. */
add_filter('stackless_theme_search_product', static function ($product) {
    return stackless_theme_option('stackless_store_search_results') ? $product : null;
}, 99);

/** Tells the Customizer preview whether Header over the first section laid this view's header over it. */
add_action('wp_enqueue_scripts', 'stackless_theme_header_preview_data', 20);
function stackless_theme_header_preview_data(): void
{
    if (is_customize_preview() && function_exists('stackless_theme_header_transparent_auto')) {
        wp_add_inline_script('stackless-theme-customize-preview', 'window.stacklessThemeHeaderAuto = ' . wp_json_encode(stackless_theme_header_transparent_auto()) . ';', 'before');
    }
}

add_action('customize_register', 'stackless_theme_customize_register');
function stackless_theme_customize_register(WP_Customize_Manager $wp_customize): void
{
    $description = stackless_theme_store_setup()
        ? __('Colors, type, header, store and footer options for the Stackless theme.', 'stackless-theme')
        : __('Colors, type, header and footer options for the Stackless theme.', 'stackless-theme');
    // One line about Pro, only while Pro is not active.
    if (!defined('STACKLESS_PRO_VERSION')) {
        $description .= '<br>' . sprintf(
            /* translators: %s: "Stackless Theme Pro", linked to its product page */
            esc_html__('More header layouts, design presets and modules come with %s.', 'stackless-theme'),
            '<a href="' . esc_url('https://gauravtiwari.org/product/stackless-theme-pro/') . '" target="_blank" rel="noopener">' . esc_html__('Stackless Theme Pro', 'stackless-theme') . '</a>'
        );
    }
    $wp_customize->add_panel(STACKLESS_THEME_PANEL, [
        'title' => __('Stackless Theme', 'stackless-theme'),
        'description' => $description,
        'priority' => 25,
    ]);

    $sections = [
        'stackless_theme_colors' => [__('Colors', 'stackless-theme'), __('Leave a color empty to keep the theme default.', 'stackless-theme')],
        'stackless_theme_typography' => [__('Typography', 'stackless-theme'), __('Fonts, sizes and spacing for text and headings. The preview updates as you change them.', 'stackless-theme')],
        'stackless_theme_layout' => [__('Layout', 'stackless-theme'), __('Widths, spacing, sidebars, corners and shadows. The preview updates as you change them; the arrow beside a setting puts it back to the default.', 'stackless-theme')],
        'stackless_theme_header' => [__('Header and menu', 'stackless-theme'), __('The bar at the top of every page and the menu on phones and tablets.', 'stackless-theme')],
        'stackless_theme' => [__('Blog and archives', 'stackless-theme'), __('The blog page, category, tag, author and date archives, custom post type archives and search results.', 'stackless-theme')],
        'stackless_theme_single' => [__('Single posts', 'stackless-theme'), __('What a blog post shows around its content.', 'stackless-theme')],
    ];
    $store = stackless_theme_store_setup();
    if ($store) {
        $sections['stackless_theme_store'] = [
            __('Store', 'stackless-theme'),
            /* translators: %s: store plugin names, e.g. "FluentCart" */
            sprintf(__('Store elements the theme adds. Detected: %s. Options for store plugins that are not active stay hidden.', 'stackless-theme'), implode(', ', $store)),
        ];
    }
    $sections['stackless_theme_footer'] = [__('Footer', 'stackless-theme'), ''];
    $sections['stackless_theme_widgets'] = [__('Widgets', 'stackless-theme'), __('How widgets are edited in wp-admin. Nothing here changes what visitors see.', 'stackless-theme')];
    $sections['stackless_theme_code'] = [__('Custom code', 'stackless-theme'), __('Analytics, verification tags and similar snippets. Printed on every front-end page.', 'stackless-theme')];

    $priority = 10;
    foreach ($sections as $id => [$title, $description]) {
        $wp_customize->add_section($id, [
            'title' => $title,
            'description' => $description,
            'panel' => STACKLESS_THEME_PANEL,
            'priority' => $priority,
        ]);
        // Custom post types (content-options.php) sit at 65; the shop toolbars (store.php) after Store at 75.
        $priority += $id === 'stackless_theme_store' ? 20 : 10;
    }

    require_once STACKLESS_THEME_DIR . '/inc/customizer-controls.php';

    $group = static function (string $id, string $section, string $icon, string $label, string $help = '', ?callable $active = null) use ($wp_customize): void {
        $wp_customize->add_control(new Stackless_Theme_Heading_Control($wp_customize, 'stackless_group_' . $id, array_filter([
            'label' => $label,
            'description' => $help,
            'icon' => $icon,
            'section' => $section,
            'settings' => [],
            'active_callback' => $active,
        ], static function ($v): bool {
            return $v !== null;
        })));
    };

    $checkbox = static function (string $id, string $section, string $label, string $description = '', ?callable $active = null) use ($wp_customize): void {
        $wp_customize->add_setting($id, ['default' => stackless_theme_option_defaults()[$id], 'sanitize_callback' => 'rest_sanitize_boolean']);
        $wp_customize->add_control($id, array_filter([
            'label' => $label,
            'description' => $description,
            'section' => $section,
            'type' => 'checkbox',
            'active_callback' => $active,
        ]));
    };

    /* Header and menu */
    $rail = static function () use ($wp_customize): bool {
        return $wp_customize->get_setting('stackless_header_layout')->value() === 'sidebar';
    };
    $top_bar = static function () use ($rail): bool {
        return !$rail();
    };

    $group('header_bar', 'stackless_theme_header', 'layout-navbar', __('Header bar', 'stackless-theme'), __('Layout, height, width and scrolling behavior.', 'stackless-theme'));
    $wp_customize->add_setting('stackless_header_layout', ['default' => stackless_theme_option_defaults()['stackless_header_layout'], 'sanitize_callback' => 'stackless_theme_sanitize_header_layout']);
    $wp_customize->add_control('stackless_header_layout', [
        'label' => __('Header layout', 'stackless-theme'),
        'description' => __('Split needs a menu in the Header right menu location. On phones and tablets both menus open from the Menu button.', 'stackless-theme'),
        'section' => 'stackless_theme_header',
        'type' => 'radio',
        'choices' => stackless_theme_header_layout_choices(),
    ]);
    $wp_customize->add_setting('stackless_header_height', ['default' => 64, 'sanitize_callback' => 'stackless_theme_sanitize_header_height', 'transport' => 'postMessage']);
    $wp_customize->add_control(new Stackless_Theme_Range_Control($wp_customize, 'stackless_header_height', [
        'label' => __('Header height', 'stackless-theme'),
        'description' => __('Default 64 px.', 'stackless-theme'),
        'section' => 'stackless_theme_header',
        'unit' => 'px',
        'start' => '64',
        'input_attrs' => ['min' => 48, 'max' => 96, 'step' => 2, 'placeholder' => '64'],
        'active_callback' => $top_bar,
    ]));
    $wp_customize->add_setting('stackless_header_width', ['default' => 'wide', 'sanitize_callback' => 'stackless_theme_sanitize_header_width']);
    $wp_customize->add_control(new Stackless_Theme_Choice_Control($wp_customize, 'stackless_header_width', [
        'label' => __('Header width', 'stackless-theme'),
        'section' => 'stackless_theme_header',
        'choices' => [
            'wide' => __('Wide container', 'stackless-theme'),
            'full' => __('Full width', 'stackless-theme'),
        ],
        'active_callback' => $top_bar,
    ]));
    $checkbox('stackless_header_sticky', 'stackless_theme_header', __('Keep the header in view while scrolling', 'stackless-theme'), __('Off, the header scrolls away with the page.', 'stackless-theme'), $top_bar);
    $checkbox('stackless_header_hide_on_scroll', 'stackless_theme_header', __('Hide the header while scrolling down', 'stackless-theme'), __('It slides back as soon as the visitor scrolls up, and stays while the menu or search is open. In the sidebar layout it hides only the top bar.', 'stackless-theme'), static function () use ($wp_customize): bool {
        $sticky = $wp_customize->get_setting('stackless_header_sticky');
        return !$sticky || (bool) $sticky->value() || $wp_customize->get_setting('stackless_header_layout')->value() === 'sidebar';
    });
    $checkbox('stackless_header_border', 'stackless_theme_header', __('Bottom hairline border', 'stackless-theme'), '', $top_bar);
    $checkbox('stackless_header_blur', 'stackless_theme_header', __('Translucent blur backdrop', 'stackless-theme'), __('Off uses a solid header background.', 'stackless-theme'), $top_bar);

    $group('header_nav', 'stackless_theme_header', 'menu-2', __('Navigation and mobile', 'stackless-theme'), __('Menu typography, search and small-screen behavior.', 'stackless-theme'));
    $wp_customize->add_setting('stackless_header_nav_size', ['default' => 15, 'sanitize_callback' => 'stackless_theme_sanitize_header_nav_size', 'transport' => 'postMessage']);
    $wp_customize->add_control(new Stackless_Theme_Range_Control($wp_customize, 'stackless_header_nav_size', [
        'label' => __('Menu link size', 'stackless-theme'),
        'description' => __('Default 15 px.', 'stackless-theme'),
        'section' => 'stackless_theme_header',
        'unit' => 'px',
        'start' => '15',
        'input_attrs' => ['min' => 13, 'max' => 18, 'step' => 1, 'placeholder' => '15'],
    ]));
    $wp_customize->add_setting('stackless_header_nav_case', ['default' => 'none', 'sanitize_callback' => 'stackless_theme_sanitize_heading_case', 'transport' => 'postMessage']);
    $wp_customize->add_control(new Stackless_Theme_Choice_Control($wp_customize, 'stackless_header_nav_case', [
        'label' => __('Menu link case', 'stackless-theme'),
        'section' => 'stackless_theme_header',
        'choices' => [
            'none' => [__('As written', 'stackless-theme'), 'letter-case'],
            'uppercase' => [__('Capitals', 'stackless-theme'), 'letter-case-upper'],
        ],
    ]));
    $wp_customize->add_setting('stackless_mobile_menu', ['default' => 'dropdown', 'sanitize_callback' => 'stackless_theme_sanitize_mobile_menu']);
    $wp_customize->add_control(new Stackless_Theme_Choice_Control($wp_customize, 'stackless_mobile_menu', [
        'label' => __('Mobile menu style', 'stackless-theme'),
        'description' => __('How the menu opens below 1080px wide.', 'stackless-theme'),
        'section' => 'stackless_theme_header',
        'choices' => [
            'dropdown' => __('Dropdown', 'stackless-theme'),
            'drawer' => __('Full-screen drawer', 'stackless-theme'),
        ],
    ]));
    $checkbox('stackless_header_search', 'stackless_theme_header', __('Search button', 'stackless-theme'), __('Opens full-screen search from the header.', 'stackless-theme'));
    $checkbox('stackless_header_lean_menus', 'stackless_theme_header', __('Lean menu markup', 'stackless-theme'), __('Drops the id and the generated classes WordPress gives every menu item (menu-item-123, menu-item-type-..., menu-item-object-...). Keeps menu-item, menu-item-has-children, the current-menu classes and any CSS classes you add to an item. Custom CSS aimed at the dropped ones stops matching.', 'stackless-theme'));

    $group('header_rail', 'stackless_theme_header', 'layout-sidebar-right', __('Sidebar rail', 'stackless-theme'), __('Width, collapse behavior and sidebar search.', 'stackless-theme'), $rail);
    $wp_customize->add_setting('stackless_header_rail_width', ['default' => stackless_theme_option_defaults()['stackless_header_rail_width'], 'sanitize_callback' => 'stackless_theme_sanitize_rail_width', 'transport' => 'postMessage']);
    $wp_customize->add_control(new Stackless_Theme_Range_Control($wp_customize, 'stackless_header_rail_width', [
        'label' => __('Sidebar width', 'stackless-theme'),
        'description' => __('In pixels, 240 to 320. Default 280 px.', 'stackless-theme'),
        'section' => 'stackless_theme_header',
        'unit' => 'px',
        'start' => '280',
        'input_attrs' => ['min' => 240, 'max' => 320, 'step' => 4, 'placeholder' => '280'],
        'active_callback' => $rail,
    ]));
    $wp_customize->add_setting('stackless_header_rail_collapse', ['default' => stackless_theme_option_defaults()['stackless_header_rail_collapse'], 'sanitize_callback' => 'stackless_theme_sanitize_rail_collapse']);
    $wp_customize->add_control(new Stackless_Theme_Choice_Control($wp_customize, 'stackless_header_rail_collapse', [
        'label' => __('Sidebar collapse button', 'stackless-theme'),
        'description' => __('On screens 1080px and wider. Each visitor\'s choice is remembered in their browser.', 'stackless-theme'),
        'section' => 'stackless_theme_header',
        'choices' => [
            'icons' => __('Icons', 'stackless-theme'),
            'hidden' => __('Hide', 'stackless-theme'),
            'off' => __('Off', 'stackless-theme'),
        ],
        'active_callback' => $rail,
    ]));
    $wp_customize->add_setting('stackless_header_rail_default', ['default' => stackless_theme_option_defaults()['stackless_header_rail_default'], 'sanitize_callback' => 'stackless_theme_sanitize_rail_default']);
    $wp_customize->add_control(new Stackless_Theme_Choice_Control($wp_customize, 'stackless_header_rail_default', [
        'label' => __('Sidebar on a first visit', 'stackless-theme'),
        'section' => 'stackless_theme_header',
        'choices' => [
            'expanded' => __('Expanded', 'stackless-theme'),
            'collapsed' => __('Collapsed', 'stackless-theme'),
        ],
        'active_callback' => static function () use ($wp_customize, $rail): bool {
            return $rail() && $wp_customize->get_setting('stackless_header_rail_collapse')->value() !== 'off';
        },
    ]));
    $checkbox('stackless_header_rail_search', 'stackless_theme_header', __('Search field in the sidebar', 'stackless-theme'), '', $rail);
    $wp_customize->add_setting('stackless_header_rail_list_title', ['default' => stackless_theme_option_defaults()['stackless_header_rail_list_title'], 'sanitize_callback' => 'sanitize_text_field']);
    $wp_customize->add_control('stackless_header_rail_list_title', [
        'label' => __('Sidebar list title', 'stackless-theme'),
        'description' => __('A heading over the Sidebar list menu. Give a menu item the CSS class has-dot for a small dot beside it.', 'stackless-theme'),
        'section' => 'stackless_theme_header',
        'type' => 'text',
        'active_callback' => $rail,
    ]);

    $group('header_account', 'stackless_theme_header', 'user-circle', __('Sidebar account area', 'stackless-theme'), __('Signed-in and signed-out controls at the bottom of the rail.', 'stackless-theme'), $rail);
    $account = static function () use ($rail, $wp_customize): bool {
        return $rail() && $wp_customize->get_setting('stackless_header_account_in')->value() !== 'off';
    };
    $wp_customize->add_setting('stackless_header_account_in', ['default' => stackless_theme_option_defaults()['stackless_header_account_in'], 'sanitize_callback' => 'stackless_theme_sanitize_account_in']);
    $wp_customize->add_control(new Stackless_Theme_Choice_Control($wp_customize, 'stackless_header_account_in', [
        'label' => __('Account button for signed-in users', 'stackless-theme'),
        'description' => __('At the bottom of the sidebar. It opens the Account menu, or the links below when no menu is set.', 'stackless-theme'),
        'section' => 'stackless_theme_header',
        'choices' => [
            'full' => __('Both', 'stackless-theme'),
            'avatar' => __('Avatar', 'stackless-theme'),
            'name' => __('Name', 'stackless-theme'),
            'off' => __('Hidden', 'stackless-theme'),
        ],
        'active_callback' => $rail,
    ]));
    $checkbox('stackless_header_account_role', 'stackless_theme_header', __('Show the user\'s role under the name', 'stackless-theme'), __('Such as Administrator or Customer.', 'stackless-theme'), static function () use ($account, $wp_customize): bool {
        return $account() && $wp_customize->get_setting('stackless_header_account_in')->value() !== 'avatar';
    });
    $checkbox('stackless_header_account_dashboard', 'stackless_theme_header', __('Dashboard link', 'stackless-theme'), __('Only for users who can write posts.', 'stackless-theme'), $account);
    $checkbox('stackless_header_account_profile', 'stackless_theme_header', __('Edit profile link', 'stackless-theme'), '', $account);
    $checkbox('stackless_header_account_extras', 'stackless_theme_header', __('Add these links and Log out after the Account menu', 'stackless-theme'), __('Without an Account menu they always show.', 'stackless-theme'), $account);
    $wp_customize->add_setting('stackless_header_account_logout', ['default' => stackless_theme_option_defaults()['stackless_header_account_logout'], 'sanitize_callback' => 'stackless_theme_sanitize_account_logout']);
    $wp_customize->add_control('stackless_header_account_logout', [
        'label' => __('After logging out', 'stackless-theme'),
        'section' => 'stackless_theme_header',
        'type' => 'radio',
        'choices' => [
            'home' => __('Go to the home page', 'stackless-theme'),
            'current' => __('Stay on the same page', 'stackless-theme'),
            'login' => __('Go to the sign-in page', 'stackless-theme'),
        ],
        'active_callback' => $account,
    ]);
    $wp_customize->add_setting('stackless_header_account_out', ['default' => stackless_theme_option_defaults()['stackless_header_account_out'], 'sanitize_callback' => 'stackless_theme_sanitize_account_out']);
    $wp_customize->add_control(new Stackless_Theme_Choice_Control($wp_customize, 'stackless_header_account_out', [
        'label' => __('Account area for signed-out visitors', 'stackless-theme'),
        'description' => __('Create account shows only when the site accepts registrations or a store plugin handles them on its account page.', 'stackless-theme'),
        'section' => 'stackless_theme_header',
        'choices' => [
            'signin' => __('Sign in', 'stackless-theme'),
            'both' => __('Both', 'stackless-theme'),
            'off' => __('Hidden', 'stackless-theme'),
        ],
        'active_callback' => $rail,
    ]));
    $signed_out = static function () use ($rail, $wp_customize): bool {
        return $rail() && $wp_customize->get_setting('stackless_header_account_out')->value() !== 'off';
    };
    $wp_customize->add_setting('stackless_header_account_signin_label', ['default' => '', 'sanitize_callback' => 'sanitize_text_field']);
    $wp_customize->add_control('stackless_header_account_signin_label', [
        'label' => __('Sign in label', 'stackless-theme'),
        'section' => 'stackless_theme_header',
        'type' => 'text',
        'input_attrs' => ['placeholder' => __('Sign in', 'stackless-theme')],
        'active_callback' => $signed_out,
    ]);
    $wp_customize->add_setting('stackless_header_account_signin_url', ['default' => '', 'sanitize_callback' => 'esc_url_raw']);
    $wp_customize->add_control('stackless_header_account_signin_url', [
        'label' => __('Sign in link', 'stackless-theme'),
        'description' => __('Empty uses the store account page, or the WordPress sign-in page that returns visitors to where they were.', 'stackless-theme'),
        'section' => 'stackless_theme_header',
        'type' => 'url',
        'active_callback' => $signed_out,
    ]);

    $group('header_transparent', 'stackless_theme_header', 'eye', __('Transparent header', 'stackless-theme'), __('Overlay the header over a full-width Cover block or hero.', 'stackless-theme'), $top_bar);
    $wp_customize->add_setting('stackless_header_transparent', ['default' => stackless_theme_option_defaults()['stackless_header_transparent'], 'sanitize_callback' => 'stackless_theme_sanitize_header_transparent']);
    $wp_customize->add_control('stackless_header_transparent', [
        'label' => __('Header over the first section', 'stackless-theme'),
        'description' => __('A clear header over a full-width Cover block, featured image or hero. Pages that open with a title keep the solid header. A page can also turn it on from its own Layout panel.', 'stackless-theme'),
        'section' => 'stackless_theme_header',
        'type' => 'select',
        'choices' => [
            'off' => __('Off', 'stackless-theme'),
            'front' => __('Front page only', 'stackless-theme'),
            'hero' => __('Pages that open with a Cover block or hero', 'stackless-theme'),
            'all' => __('Every page that opens with a full-width section', 'stackless-theme'),
        ],
        'active_callback' => $top_bar,
    ]);
    $wp_customize->add_setting('stackless_header_transparent_text', ['default' => stackless_theme_option_defaults()['stackless_header_transparent_text'], 'sanitize_callback' => 'stackless_theme_sanitize_header_transparent_text', 'transport' => 'postMessage']);
    $wp_customize->add_control(new Stackless_Theme_Choice_Control($wp_customize, 'stackless_header_transparent_text', [
        'label' => __('Header text over the first section', 'stackless-theme'),
        'description' => __('Logo text, menu and buttons while the header is clear. They take the usual colors once it turns solid.', 'stackless-theme'),
        'section' => 'stackless_theme_header',
        'choices' => [
            'light' => [__('Light', 'stackless-theme'), 'sun'],
            'dark' => [__('Dark', 'stackless-theme'), 'moon'],
        ],
        'active_callback' => static function () use ($wp_customize, $rail): bool {
            $mode = $wp_customize->get_setting('stackless_header_transparent');
            return $mode && $mode->value() !== 'off' && !$rail();
        },
    ]));

    /* Blog */
    $checkbox('stackless_classic_widgets', 'stackless_theme_widgets', __('Classic widgets', 'stackless-theme'), __('Edit widgets under Appearance > Widgets and in the Customizer with the classic widget forms instead of the block editor. Block widgets already in a widget area keep working and show as Block widgets. Save, then reload the Customizer.', 'stackless-theme'));
    $checkbox('stackless_blog_sidebar', 'stackless_theme', __('Sidebar on the blog, archives and search', 'stackless-theme'), __('Shows the Blog widget area, or search, recent posts and categories until widgets are added.', 'stackless-theme'));
    $related = [
        'posts' => [
            'section' => 'stackless_theme_single',
            'label' => __('Related posts', 'stackless-theme'),
            'description' => __('How many to show below the post, from the same category first. 0 hides them.', 'stackless-theme'),
            'priority' => 200,
        ],
    ];

    /* Store: only what the active store plugins can use. */
    if ($store) {
        $group('store_header', 'stackless_theme_store', 'shopping-bag', __('Header and product page', 'stackless-theme'), __('Store buttons, product metadata and sticky summary.', 'stackless-theme'));
        $checkbox('stackless_store_header_cart', 'stackless_theme_store', __('Cart button in the header', 'stackless-theme'), __('With the item count. Hide it for stores that only sell through Buy Now.', 'stackless-theme'));
        $checkbox('stackless_store_header_account', 'stackless_theme_store', __('Account button in the header', 'stackless-theme'), __('Links to the customer account page, or sign-in for visitors.', 'stackless-theme'));
        $checkbox('stackless_store_breadcrumb', 'stackless_theme_store', __('Breadcrumb on product pages', 'stackless-theme'));
        $checkbox('stackless_store_categories', 'stackless_theme_store', __('Category line on product pages', 'stackless-theme'));
        $checkbox('stackless_store_sticky_summary', 'stackless_theme_store', __('Sticky purchase summary on product pages', 'stackless-theme'), __('Keeps the price and buy buttons in view beside the gallery on wide screens.', 'stackless-theme'));
        $checkbox('stackless_store_sale_badge', 'stackless_theme_store', __('Show sale badges', 'stackless-theme'), __('Off hides automatic sale badges on cards and single products.', 'stackless-theme'));

        $group('store_cards', 'stackless_theme_store', 'layout-grid', __('Product cards and related items', 'stackless-theme'), __('Thumbnail aspect ratio, fit and related product counts.', 'stackless-theme'));
        $wp_customize->add_setting('stackless_store_card_ratio', ['default' => '', 'sanitize_callback' => 'stackless_theme_sanitize_store_card_ratio', 'transport' => 'postMessage']);
        $wp_customize->add_control(new Stackless_Theme_Choice_Control($wp_customize, 'stackless_store_card_ratio', [
            'label' => __('Product card image ratio', 'stackless-theme'),
            'description' => __('Keeps product grids aligned even when photos have different dimensions.', 'stackless-theme'),
            'section' => 'stackless_theme_store',
            'choices' => [
                '' => __('Default', 'stackless-theme'),
                '1/1' => '1:1',
                '4/3' => '4:3',
                '3/4' => '3:4',
                '16/10' => '16:10',
            ],
        ]));
        $wp_customize->add_setting('stackless_store_card_fit', ['default' => '', 'sanitize_callback' => 'stackless_theme_sanitize_store_card_fit', 'transport' => 'postMessage']);
        $wp_customize->add_control(new Stackless_Theme_Choice_Control($wp_customize, 'stackless_store_card_fit', [
            'label' => __('Product card image fit', 'stackless-theme'),
            'description' => __('Contain shows full book covers or packaging without cropping.', 'stackless-theme'),
            'section' => 'stackless_theme_store',
            'choices' => [
                '' => __('Default', 'stackless-theme'),
                'cover' => __('Fill (cover)', 'stackless-theme'),
                'contain' => __('Fit (contain)', 'stackless-theme'),
            ],
        ]));
        if (isset($store['fluentcart'])) {
            $checkbox('stackless_store_related', 'stackless_theme_store', __('Related products on FluentCart product pages', 'stackless-theme'), __('Also needs "Show Relevant In Single Page" on in FluentCart store settings, under Product Page.', 'stackless-theme'));
            $related['fluentcart'] = [
                'section' => 'stackless_theme_store',
                'label' => __('Related FluentCart products', 'stackless-theme'),
                'description' => __('How many to show below a product, from the same category first. 0 hides them.', 'stackless-theme'),
            ];
        }
        if (isset($store['woocommerce'])) {
            $related['products'] = [
                'section' => 'stackless_theme_store',
                'label' => __('Related WooCommerce products', 'stackless-theme'),
                'description' => __('Shown below a single product. 0 hides them.', 'stackless-theme'),
            ];
        }
        if (isset($store['edd'])) {
            $related['downloads'] = [
                'section' => 'stackless_theme_store',
                'label' => __('Related downloads', 'stackless-theme'),
                'description' => __('Shown below a single download, from the same category first. 0 hides them.', 'stackless-theme'),
            ];
        }
        $group('store_search', 'stackless_theme_store', 'search', __('Store search', 'stackless-theme'), __('How products appear in header search and search results.', 'stackless-theme'));
        if (isset($store['woocommerce']) || isset($store['edd'])) {
            $checkbox('stackless_store_live_search', 'stackless_theme_store', __('Live product results in header search', 'stackless-theme'), __('Products appear while typing. Off, search goes straight to the results page.', 'stackless-theme'));
        }
        $checkbox('stackless_store_search_results', 'stackless_theme_store', __('Products in search results show image and price', 'stackless-theme'), __('Off, products are listed like posts, with an excerpt.', 'stackless-theme'));
        $checkbox('stackless_store_search_links', 'stackless_theme_store', __('Shop links when a search finds nothing', 'stackless-theme'), __('Browse all products and the product categories that have products.', 'stackless-theme'));
    }

    foreach ($related as $type => $control) {
        $wp_customize->add_setting('stackless_related_' . $type, [
            'default' => STACKLESS_THEME_RELATED_DEFAULT,
            'sanitize_callback' => 'stackless_theme_sanitize_related_count',
        ]);
        $wp_customize->add_control(new Stackless_Theme_Range_Control($wp_customize, 'stackless_related_' . $type, $control + [
            'start' => (string) STACKLESS_THEME_RELATED_DEFAULT,
            'input_attrs' => ['min' => 0, 'max' => STACKLESS_THEME_RELATED_MAX, 'step' => 1, 'placeholder' => (string) STACKLESS_THEME_RELATED_DEFAULT],
        ]));
    }
}

/**
 * Fires once the theme has registered its own sections and controls (here at 10, content options at
 * 12, design at 15, the shop toolbars at 20), so an add-on's sections sort predictably among them.
 *
 * Section priorities in the Stackless Theme panel: Colors 10, Typography 20, Layout 30, Header and
 * menu 40, Blog and archives 50, Single posts 60, Custom post types 65, Store 70, the shop toolbars
 * 75 (WooCommerce) and 76 (EDD), Footer 90 and Custom code 100. Without a store plugin there is no
 * Store section or toolbar, and Footer and Custom code move up to 70 and 80.
 */
add_action('customize_register', 'stackless_theme_customize_sections_action', 50);
function stackless_theme_customize_sections_action(WP_Customize_Manager $wp_customize): void
{
    /**
     * Add sections to the Stackless Theme panel, or change the theme's.
     *
     * @param WP_Customize_Manager $wp_customize The Customizer.
     * @param string               $panel_id     The Stackless Theme panel ID (STACKLESS_THEME_PANEL).
     */
    do_action('stackless_theme_customize_sections', $wp_customize, STACKLESS_THEME_PANEL);
}
