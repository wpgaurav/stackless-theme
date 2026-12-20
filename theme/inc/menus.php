<?php
/**
 * Menu item icons: an "Icon" field on every menu item in Appearance > Menus, picked in a searchable
 * modal with a live preview from the theme's bundled Tabler icons (assets/icons; scripts/add-icons.py
 * adds more). The icon prints before the item's label in any
 * menu; such items get the menu-item-has-icon class and their label a menu-item-label span.
 *
 * In the sidebar layout's rail every label is wrapped, so the rail can hide labels when it
 * collapses to icons, and an item without an icon shows its first letter there instead.
 *
 * @package Stackless_Theme
 */

defined('ABSPATH') || exit;

const STACKLESS_THEME_MENU_ICON = '_stackless_menu_icon';

/** Icon names the field offers: every SVG in assets/icons, filterable with stackless_theme_menu_icons. */
function stackless_theme_menu_icons(): array
{
    static $icons = null;
    if ($icons === null) {
        $icons = array_map(static function (string $file): string {
            return basename($file, '.svg');
        }, (array) glob(STACKLESS_THEME_DIR . '/assets/icons/*.svg'));
        sort($icons);
        $icons = array_values(array_filter((array) apply_filters('stackless_theme_menu_icons', $icons), 'is_string'));
    }
    return $icons;
}

/** A menu item's icon name, or '' when it has none (or the icon no longer exists). */
function stackless_theme_menu_item_icon($item): string
{
    $id = is_object($item) && isset($item->ID) ? (int) $item->ID : 0;
    $icon = $id ? sanitize_key((string) get_post_meta($id, STACKLESS_THEME_MENU_ICON, true)) : '';
    if ($icon === '') {
        return '';
    }
    if (has_filter('stackless_theme_menu_icons')) {
        return in_array($icon, stackless_theme_menu_icons(), true) ? $icon : '';
    }
    return is_readable(STACKLESS_THEME_DIR . '/assets/icons/' . $icon . '.svg') ? $icon : '';
}

add_action('wp_nav_menu_item_custom_fields', 'stackless_theme_menu_icon_field', 10, 2);
function stackless_theme_menu_icon_field($item_id, $item): void
{
    $current = stackless_theme_menu_item_icon($item);
    $item_id = (int) $item_id;
    ?>
	<div class="field-stackless-icon description description-wide" data-st-icon-field>
		<span class="field-stackless-icon__title" id="edit-menu-item-stackless-icon-label-<?php echo $item_id; ?>"><?php esc_html_e('Icon', 'stackless-theme'); ?></span>
		<input type="hidden" name="menu-item-stackless-icon[<?php echo $item_id; ?>]" value="<?php echo esc_attr($current); ?>" data-st-icon-input>
		<span class="field-stackless-icon__row">
			<span class="field-stackless-icon__preview" data-st-icon-preview><?php echo $current !== '' ? stackless_theme_icon($current, 20) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted local SVG. ?></span>
			<span class="field-stackless-icon__name" data-st-icon-name><?php echo $current !== '' ? esc_html($current) : esc_html__('None', 'stackless-theme'); ?></span>
			<button type="button" class="button" data-st-icon-open aria-haspopup="dialog" aria-describedby="edit-menu-item-stackless-icon-label-<?php echo $item_id; ?>"><?php echo $current !== '' ? esc_html__('Change icon', 'stackless-theme') : esc_html__('Choose icon', 'stackless-theme'); ?></button>
			<button type="button" class="button-link button-link-delete" data-st-icon-clear<?php echo $current === '' ? ' hidden' : ''; ?>><?php esc_html_e('Remove', 'stackless-theme'); ?></button>
		</span>
	</div>
	<?php
}

/** The picker's script, styles and icons, on Appearance > Menus only. */
add_action('admin_enqueue_scripts', 'stackless_theme_menu_icon_assets');
function stackless_theme_menu_icon_assets(string $hook): void
{
    if ($hook !== 'nav-menus.php') {
        return;
    }
    $css = stackless_theme_asset('assets/css/menu-icons.css');
    $js = stackless_theme_asset('assets/js/menu-icons.js');
    wp_enqueue_style('stackless-theme-menu-icons', STACKLESS_THEME_URI . '/' . $css, [], stackless_theme_asset_version($css));
    wp_enqueue_script('stackless-theme-menu-icons', STACKLESS_THEME_URI . '/' . $js, [], stackless_theme_asset_version($js), true);
    $icons = [];
    foreach (stackless_theme_menu_icons() as $name) {
        $svg = stackless_theme_icon($name, 24);
        if ($svg !== '' && preg_match('#<svg[^>]*>(.*)</svg>#s', $svg, $m)) {
            $icons[$name] = trim($m[1]);
        }
    }
    wp_add_inline_script('stackless-theme-menu-icons', 'window.stacklessMenuIcons=' . wp_json_encode([
        'icons' => (object) $icons,
        'i18n' => [
            'title' => __('Choose an icon', 'stackless-theme'),
            'search' => __('Search icons', 'stackless-theme'),
            'none' => __('No icon', 'stackless-theme'),
            'noneName' => __('None', 'stackless-theme'),
            'preview' => __('Preview in the menu', 'stackless-theme'),
            'item' => __('Menu item', 'stackless-theme'),
            'use' => __('Use this icon', 'stackless-theme'),
            'remove' => __('Use no icon', 'stackless-theme'),
            'cancel' => __('Cancel', 'stackless-theme'),
            'close' => __('Close', 'stackless-theme'),
            'choose' => __('Choose icon', 'stackless-theme'),
            'change' => __('Change icon', 'stackless-theme'),
            /* translators: %d: number of icons shown. */
            'count' => __('%d icons', 'stackless-theme'),
            'empty' => __('No icons match.', 'stackless-theme'),
        ],
    ]) . ';', 'before');
}

/** Saved with the menu; core has checked the nonce and the edit_theme_options capability by now. */
add_action('wp_update_nav_menu_item', 'stackless_theme_menu_icon_save', 10, 2);
function stackless_theme_menu_icon_save(int $menu_id, int $item_id): void
{
    // phpcs:disable WordPress.Security.NonceVerification.Missing -- core verified update-nav_menu.
    if (!current_user_can('edit_theme_options') || !isset($_POST['menu-item-stackless-icon']) || !is_array($_POST['menu-item-stackless-icon'])) {
        return;
    }
    $icon = isset($_POST['menu-item-stackless-icon'][$item_id]) ? sanitize_key(wp_unslash($_POST['menu-item-stackless-icon'][$item_id])) : '';
    // phpcs:enable
    if ($icon !== '' && in_array($icon, stackless_theme_menu_icons(), true)) {
        update_post_meta($item_id, STACKLESS_THEME_MENU_ICON, $icon);
    } else {
        delete_post_meta($item_id, STACKLESS_THEME_MENU_ICON);
    }
}

add_filter('nav_menu_css_class', 'stackless_theme_menu_icon_class', 10, 2);
function stackless_theme_menu_icon_class(array $classes, $item): array
{
    if (stackless_theme_menu_item_icon($item) !== '') {
        $classes[] = 'menu-item-has-icon';
    }
    return $classes;
}

/** Header and menu > Lean menu markup, on the front end only. */
function stackless_theme_lean_menus(): bool
{
    return !is_admin() && (bool) stackless_theme_option('stackless_header_lean_menus');
}

/**
 * A second copy of a menu on the page (the merged Header right menu) prints no item ids, and with
 * lean menu markup no menu item prints one.
 */
add_filter('nav_menu_item_id', 'stackless_theme_menu_item_id', 10, 3);
function stackless_theme_menu_item_id($id, $item, $args)
{
    return (is_object($args) && !empty($args->stackless_no_item_ids)) || stackless_theme_lean_menus() ? '' : $id;
}

/**
 * Lean menu markup: drops the classes WordPress generates for every item: menu-item-123,
 * menu-item-type-*, menu-item-object-*, menu-item-home, page_item, page-item-123, and
 * current_page_item and current_page_ancestor, which repeat current-menu-*. current_page_parent
 * stays: it is what marks the posts page while a post is open. Classes typed into an item's CSS
 * Classes field and those plugins add stay too. Runs last, after the theme, Pro and plugins.
 */
add_filter('nav_menu_css_class', 'stackless_theme_lean_menu_classes', PHP_INT_MAX, 2);
function stackless_theme_lean_menu_classes(array $classes, $item): array
{
    if (!stackless_theme_lean_menus()) {
        return $classes;
    }
    // $item->classes already holds the generated classes; the item's own CSS Classes live in its meta.
    $own = is_object($item) && !empty($item->ID) ? array_filter((array) get_post_meta((int) $item->ID, '_menu_item_classes', true)) : [];
    $pattern = '/^(menu-item-(type|object)-.+|menu-item-\d+|menu-item-home|page_item|page-item-\d+|current_page_(item|ancestor))$/';
    return array_values(array_unique(array_filter($classes, static function ($class) use ($own, $pattern): bool {
        return $class !== '' && (in_array($class, $own, true) || !preg_match($pattern, (string) $class));
    })));
}

add_filter('nav_menu_item_title', 'stackless_theme_menu_icon_title', 10, 4);
function stackless_theme_menu_icon_title(string $title, $item, $args, int $depth): string
{
    $icon = stackless_theme_menu_item_icon($item);
    $rail = is_object($args) && !empty($args->stackless_rail);
    if ($icon === '' && !$rail) {
        return $title;
    }
    $before = $icon !== '' ? stackless_theme_icon($icon, 18) : '';
    if ($before === '' && $rail && $depth === 0) {
        // Shown in place of an icon while the rail is collapsed to icons.
        $plain = trim(html_entity_decode(wp_strip_all_tags($title), ENT_QUOTES, 'UTF-8'));
        $letter = function_exists('mb_substr') ? mb_substr($plain, 0, 1) : substr($plain, 0, 1);
        $before = '<span class="menu-item-initial" aria-hidden="true">' . esc_html($letter) . '</span>';
    }
    return $before . '<span class="menu-item-label">' . $title . '</span>';
}
