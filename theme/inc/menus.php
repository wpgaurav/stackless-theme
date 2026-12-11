<?php
/**
 * Menu item icons: an "Icon" field on every menu item in Appearance > Menus, picked from the
 * theme's bundled Tabler icons (assets/icons). The icon prints before the item's label in any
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
    $id = 'edit-menu-item-stackless-icon-' . (int) $item_id;
    ?>
	<p class="field-stackless-icon description description-wide">
		<label for="<?php echo esc_attr($id); ?>">
			<?php esc_html_e('Icon', 'stackless-theme'); ?><br>
			<select id="<?php echo esc_attr($id); ?>" class="widefat" name="menu-item-stackless-icon[<?php echo (int) $item_id; ?>]">
				<option value=""><?php esc_html_e('None', 'stackless-theme'); ?></option>
				<?php foreach (stackless_theme_menu_icons() as $icon) : ?>
				<option value="<?php echo esc_attr($icon); ?>"<?php selected($current, $icon); ?>><?php echo esc_html($icon); ?></option>
				<?php endforeach; ?>
			</select>
		</label>
	</p>
	<?php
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
