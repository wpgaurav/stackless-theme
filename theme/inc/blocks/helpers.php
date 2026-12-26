<?php
/**
 * Shared helpers for Stackless blocks.
 *
 * @package Stackless_Theme
 */

defined('ABSPATH') || exit;

/**
 * Wraps a block's render callback.
 *
 * The block renders as the theme part "block_<name>", so it gets the theme's standard hooks
 * (show, pre, before, _html, after). Inside the part, the empty stb-icon-* elements are filled
 * with their SVG and the block-support classes and styles are merged into the root element,
 * which also gives it the wp-block-stackless-<name> class.
 */
function stackless_theme_blocks_render(string $slug, callable $callback): callable
{
    return static function ($attributes = [], $content = '', $block = null) use ($slug, $callback): string {
        $attributes = (array) $attributes;
        $content = (string) $content;
        $context = ['block' => $slug, 'attributes' => $attributes, 'content' => $content];

        ob_start();
        stackless_theme_part(stackless_theme_blocks_part($slug), static function () use ($slug, $callback, $attributes, $content, $block): void {
            $html = (string) call_user_func($callback, $attributes, $content, $block);
            if ($html === '') {
                return;
            }
            $html = stackless_theme_blocks_inline_icons($html);
            echo stackless_theme_blocks_merge_wrapper($html, $attributes, $slug); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the block's callback.
        }, $context);
        $html = (string) ob_get_clean();

        if ($html !== '' && !is_admin()) {
            $handle = stackless_theme_blocks_style_handle($slug);
            if ($handle !== '') {
                wp_enqueue_style($handle);
            }
        }
        return $html;
    };
}

/**
 * Merges get_block_wrapper_attributes() into the first element the block printed. The templates
 * build their own markup, so without this the inspector's spacing, color and typography
 * controls would do nothing on the front end. Also sets the anchor as the id.
 */
function stackless_theme_blocks_merge_wrapper(string $html, array $attributes = [], string $slug = ''): string
{
    $trimmed = ltrim($html);
    if ($trimmed === '' || $trimmed[0] !== '<' || !class_exists('WP_HTML_Tag_Processor')) {
        return $html;
    }

    $anchor = isset($attributes['anchor']) ? trim((string) $attributes['anchor']) : '';
    $extra = class_exists('WP_Block_Supports') && !empty(WP_Block_Supports::$block_to_render) ? get_block_wrapper_attributes() : '';
    $class = $slug !== '' ? 'wp-block-stackless-' . $slug : '';
    $style = '';
    if ($extra !== '') {
        $parser = new WP_HTML_Tag_Processor('<div ' . $extra . '></div>');
        if ($parser->next_tag()) {
            $class .= ' ' . (string) $parser->get_attribute('class');
            $style = (string) $parser->get_attribute('style');
        }
    }

    // The root is the first element that renders; a block may print a <style> ahead of it.
    $processor = new WP_HTML_Tag_Processor($html);
    $found = false;
    while ($processor->next_tag()) {
        if (!in_array($processor->get_tag(), ['STYLE', 'SCRIPT', 'LINK', 'META'], true)) {
            $found = true;
            break;
        }
    }
    if (!$found) {
        return $html;
    }

    // The spacing a block has anyway is not printed as a class (see the function below).
    foreach (stackless_theme_blocks_default_classes($slug) as $name) {
        $processor->remove_class($name);
    }
    foreach (preg_split('/\s+/', trim($class)) as $name) {
        // A bare "align" is what the align support prints for an empty align attribute.
        if ($name !== '' && $name !== 'align') {
            $processor->add_class($name);
        }
    }
    if ($style !== '') {
        $existing = (string) $processor->get_attribute('style');
        $processor->set_attribute('style', $existing !== '' ? rtrim(trim($existing), ';') . ';' . $style : $style);
    }
    if ($anchor !== '' && !$processor->get_attribute('id')) {
        $processor->set_attribute('id', $anchor);
    }
    return $processor->get_updated_html();
}

/**
 * The utility classes a block's root element would carry at its default settings: its default
 * bottom margin and padding. They are left off the markup, and the block gets the same spacing
 * from bridge.css and its own stylesheet, so a block prints an mb-* or block-* class only when
 * its author picked another size. Return an empty array from the filter to print them again.
 *
 * @return string[]
 */
function stackless_theme_blocks_default_classes(string $slug): array
{
    static $own = [
        'callout' => ['mb-double', 'block-mid', 'mt-double'],
        'content-upgrade' => ['mb-mid', 'block-single'],
        'share-notice' => ['mb-mid', 'block-mid'],
    ];
    static $margin_only = [
        'book-card', 'github-card', 'npm-card', 'plugin-card', 'podcast-card', 'theme-card', 'youtube-card',
        'faq', 'key-takeaway', 'pull-quote', 'quote', 'related-content', 'spoiler', 'steps',
    ];
    $classes = $own[$slug] ?? (in_array($slug, $margin_only, true) ? ['mb-double'] : []);
    return (array) apply_filters('stackless_theme_blocks_default_classes', $classes, $slug);
}

/** An attribute's value, or '' when it is unset or empty. */
function stackless_theme_blocks_field(array $attributes, string $field)
{
    return !empty($attributes[$field]) ? $attributes[$field] : '';
}

/** One line of author text: inline formatting and links only. */
function stackless_theme_blocks_text($text): string
{
    static $allowed = null;
    if ($allowed === null) {
        $allowed = [
            'a' => ['href' => true, 'title' => true, 'target' => true, 'rel' => true, 'class' => true, 'id' => true],
            'abbr' => ['title' => true],
            'b' => [], 'br' => [], 'cite' => [], 'code' => [], 'del' => [], 'em' => [], 'i' => ['class' => true],
            'ins' => [], 'kbd' => [], 'mark' => ['class' => true, 'style' => true], 's' => [], 'small' => [],
            'span' => ['class' => true, 'style' => true], 'strong' => [], 'sub' => [], 'sup' => [], 'u' => [],
        ];
    }
    return wp_kses((string) $text, $allowed);
}

/**
 * Whether rendered inner blocks show anything. A block whose body moved from an attribute to
 * inner blocks (FAQ Item, Step) prints the inner blocks when this is true and the old attribute
 * otherwise. An untouched editor template (one empty paragraph) shows nothing, so it is not a
 * body; an image, video or rule with no text is.
 */
function stackless_theme_blocks_has_visible_content(string $html): bool
{
    $html = trim($html);
    if ($html === '') {
        return false;
    }
    if (trim(str_replace(['&nbsp;', "\xC2\xA0"], ' ', wp_strip_all_tags($html))) !== '') {
        return true;
    }
    return (bool) preg_match('/<(?:img|picture|svg|video|audio|iframe|embed|object|canvas|hr)\b/i', $html);
}

/**
 * Whether a link is one of the site's affiliate redirects: a same-site path under /go/, or a
 * prefix added through stackless_theme_blocks_affiliate_prefixes. The final answer passes through
 * stackless_theme_blocks_is_affiliate_url.
 */
function stackless_theme_blocks_is_affiliate_url($url): bool
{
    $url = trim((string) $url);
    $host = (string) wp_parse_url($url, PHP_URL_HOST);
    $path = (string) wp_parse_url($url, PHP_URL_PATH);
    $home = (string) wp_parse_url(home_url(), PHP_URL_HOST);
    $base = rtrim((string) wp_parse_url(home_url(), PHP_URL_PATH), '/');
    $match = false;

    if ($path !== '' && ($host === '' || strcasecmp($host, $home) === 0)) {
        if ($base !== '' && strpos($path, $base . '/') === 0) {
            $path = substr($path, strlen($base));
        }
        foreach ((array) apply_filters('stackless_theme_blocks_affiliate_prefixes', ['/go/']) as $prefix) {
            if (is_string($prefix) && $prefix !== '' && strpos($path, $prefix) === 0) {
                $match = true;
                break;
            }
        }
    }

    return (bool) apply_filters('stackless_theme_blocks_is_affiliate_url', $match, $url);
}

/**
 * The rel attribute for a call-to-action link, with its leading space, or ''. An affiliate
 * redirect gets "sponsored nofollow"; a link that opens a new tab gets "noopener". $extra holds
 * relations the author chose; only sponsored, ugc, nofollow, me and author are kept from it.
 */
function stackless_theme_blocks_cta_rel($url, bool $new_tab = false, string $extra = ''): string
{
    $relations = array_intersect(
        preg_split('/\s+/', trim($extra . (stackless_theme_blocks_is_affiliate_url($url) ? ' sponsored nofollow' : ''))),
        ['sponsored', 'ugc', 'nofollow', 'me', 'author']
    );
    if ($new_tab) {
        $relations[] = 'noopener';
    }
    $rel = implode(' ', array_unique($relations));
    return $rel !== '' ? ' rel="' . esc_attr($rel) . '"' : '';
}

/** Class names from an attribute, each sanitized, as a list. */
function stackless_theme_blocks_classes($value): array
{
    $classes = [];
    foreach (preg_split('/\s+/', trim((string) $value)) as $name) {
        $name = sanitize_html_class($name);
        if ($name !== '') {
            $classes[] = $name;
        }
    }
    return $classes;
}

/**
 * A CSS color value safe for an inline style declaration: hex, rgb/rgba/hsl/hsla, var(--token),
 * or a plain CSS color keyword. Returns '' for anything that could inject another property.
 */
function stackless_theme_blocks_sanitize_color($value): string
{
    if (!is_scalar($value)) {
        return '';
    }
    $color = trim((string) $value);
    if ($color === '' || strlen($color) > 100) {
        return '';
    }
    if (preg_match('/^#([0-9a-f]{3}|[0-9a-f]{4}|[0-9a-f]{6}|[0-9a-f]{8})$/i', $color)) {
        return $color;
    }
    if (preg_match('/^(?:rgba?|hsla?)\(\s*[0-9.%\s,\/deg+-]+\s*\)$/i', $color)) {
        return $color;
    }
    if (preg_match('/^var\(\s*--[a-z0-9-]+(?:\s*,\s*(?:#[0-9a-f]{3,8}|[a-z]+))?\s*\)$/i', $color)) {
        return $color;
    }
    if (preg_match('/^[a-z]{3,24}$/i', $color)) {
        return strtolower($color);
    }
    return '';
}

/** Removes microdata attributes and <meta itemprop> tags, for a block with its schema off. */
function stackless_theme_blocks_strip_microdata(string $html): string
{
    $html = (string) preg_replace('/<meta\b[^>]*\bitemprop=[^>]*>/i', '', $html);
    if (!class_exists('WP_HTML_Tag_Processor')) {
        return $html;
    }
    $tags = new WP_HTML_Tag_Processor($html);
    while ($tags->next_tag()) {
        foreach (['itemprop', 'itemscope', 'itemtype', 'itemid'] as $attribute) {
            $tags->remove_attribute($attribute);
        }
    }
    return $tags->get_updated_html();
}

/** An <img> for a URL: the media library's responsive image when the URL is an attachment. */
function stackless_theme_blocks_image(string $url, string $size = 'large', array $attributes = []): string
{
    static $ids = [];
    if ($url === '') {
        return '';
    }
    if (!array_key_exists($url, $ids)) {
        $ids[$url] = (int) attachment_url_to_postid($url);
    }
    if ($ids[$url]) {
        return wp_get_attachment_image($ids[$url], $size, false, $attributes);
    }
    $html = '<img src="' . esc_url($url) . '"';
    foreach (array_merge(['alt' => '', 'decoding' => 'async'], $attributes) as $key => $value) {
        if (in_array($key, ['alt', 'class', 'width', 'height', 'loading', 'decoding'], true) && $value !== false) {
            $html .= ' ' . $key . '="' . esc_attr((string) $value) . '"';
        }
    }
    return $html . ' />';
}

/**
 * Palette slugs and colors for the blocks' color-class pickers: the theme's editor palette.
 * The class a picker stores is has-<slug>-color or has-<slug>-background-color. WordPress styles
 * those for the theme's own slugs; bridge.css styles the blocks' extra slugs.
 *
 * @return array<string, string>
 */
function stackless_theme_blocks_palette(): array
{
    $palette = [];
    $settings = function_exists('wp_get_global_settings') ? (array) wp_get_global_settings(['color', 'palette']) : [];
    foreach ((array) ($settings['theme'] ?? []) as $entry) {
        if (!empty($entry['slug']) && !empty($entry['color'])) {
            $palette[(string) $entry['slug']] = (string) $entry['color'];
        }
    }
    return (array) apply_filters('stackless_theme_blocks_palette', $palette);
}
