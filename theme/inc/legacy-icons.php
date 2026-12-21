<?php
/**
 * Marketers Delight icon classes (md-icon-<name>) in content and menus, drawn with the theme's
 * Tabler icons by assets/css/legacy-icons.css.
 *
 * The stylesheet loads only where the classes are used: from the head when the singular post's
 * content or a menu item has one, otherwise from the footer when anything rendered on the page
 * (a block, a Page Blocks Builder section, a widget, a menu) printed one.
 *
 * Filter: stackless_theme_legacy_icons (false turns the stylesheet off everywhere).
 *
 * @package Stackless_Theme
 */

defined('ABSPATH') || exit;

/** Whether the legacy icon stylesheet may load at all. */
function stackless_theme_legacy_icons_enabled(): bool
{
    return (bool) apply_filters('stackless_theme_legacy_icons', true);
}

function stackless_theme_enqueue_legacy_icons(): void
{
    if (!wp_style_is('stackless-theme-legacy-icons', 'enqueued')) {
        stackless_theme_style('stackless-theme-legacy-icons', 'assets/css/legacy-icons.css');
    }
}

/** Whether any menu item in a registered location carries an md-icon class. Cached per request. */
function stackless_theme_menus_use_legacy_icons(): bool
{
    static $uses = null;
    if ($uses !== null) {
        return $uses;
    }
    $uses = false;
    foreach (array_unique(array_filter(array_map('intval', (array) get_nav_menu_locations()))) as $menu_id) {
        $items = wp_get_nav_menu_items($menu_id, ['update_post_term_cache' => false]);
        if (!is_array($items)) {
            continue;
        }
        foreach ($items as $item) {
            if (!is_object($item)) {
                continue;
            }
            $classes = isset($item->classes) ? implode(' ', (array) $item->classes) : '';
            $title = isset($item->title) ? (string) $item->title : '';
            if (strpos($classes . ' ' . $title, 'md-icon-') !== false) {
                $uses = true;
                return $uses;
            }
        }
    }
    return $uses;
}

add_action('wp_enqueue_scripts', static function (): void {
    if (!stackless_theme_legacy_icons_enabled()) {
        return;
    }
    $post = is_singular() ? get_queried_object() : null;
    if (($post instanceof WP_Post && strpos((string) $post->post_content, 'md-icon-') !== false) || stackless_theme_menus_use_legacy_icons()) {
        stackless_theme_enqueue_legacy_icons();
    }
}, 30);

/** Anything else that prints the classes loads the stylesheet from the footer. */
function stackless_theme_flag_legacy_icons($html)
{
    if (is_string($html) && strpos($html, 'md-icon-') !== false) {
        $GLOBALS['stackless_theme_legacy_icons_used'] = true;
    }
    return $html;
}
add_filter('render_block', 'stackless_theme_flag_legacy_icons', 99);
add_filter('the_content', 'stackless_theme_flag_legacy_icons', 99);
add_filter('widget_text_content', 'stackless_theme_flag_legacy_icons', 99);
add_filter('walker_nav_menu_start_el', 'stackless_theme_flag_legacy_icons', 99);

add_action('wp_footer', static function (): void {
    if (!empty($GLOBALS['stackless_theme_legacy_icons_used']) && stackless_theme_legacy_icons_enabled()) {
        stackless_theme_enqueue_legacy_icons();
    }
}, 1);
