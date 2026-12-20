<?php
/**
 * Tabler Icons (MIT) bundled as SVG files in assets/icons/.
 *
 * @package Stackless_Theme
 */

defined('ABSPATH') || exit;

/**
 * Returns an inline SVG icon. Decorative by default; pass a label to expose it to screen readers.
 */
function stackless_theme_icon(string $name, int $size = 20, string $label = ''): string
{
    static $cache = [];
    $name = sanitize_key($name);
    if (!isset($cache[$name])) {
        $file = STACKLESS_THEME_DIR . '/assets/icons/' . $name . '.svg';
        $cache[$name] = is_readable($file) ? (string) file_get_contents($file) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local theme file.
    }
    if ($cache[$name] === '') {
        return '';
    }
    // Feed readers render inline SVG unstyled; keep only a meaningful label.
    if (is_feed()) {
        return $label !== '' ? esc_html($label) : '';
    }
    $a11y = $label !== ''
        ? 'role="img" aria-label="' . esc_attr($label) . '"'
        : 'aria-hidden="true" focusable="false"';
    $svg = preg_replace('/width="24" height="24"/', 'width="' . $size . '" height="' . $size . '"', $cache[$name], 1);
    $svg = (string) preg_replace('/<svg /', '<svg class="st-icon st-icon--' . esc_attr($name) . '" ' . $a11y . ' ', (string) $svg, 1);
    /**
     * Filters an icon's markup (Performance > One SVG sprite for icons swaps the drawing for a reference).
     *
     * @param string $svg  The icon's markup.
     * @param string $name The icon's file name.
     */
    return (string) apply_filters('stackless_theme_icon_svg', $svg, $name);
}

/** Echoes stackless_theme_icon(). Output is a trusted local SVG. */
function stackless_theme_the_icon(string $name, int $size = 20, string $label = ''): void
{
    echo stackless_theme_icon($name, $size, $label); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted local SVG.
}
