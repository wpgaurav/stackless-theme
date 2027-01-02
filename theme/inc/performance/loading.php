<?php
/**
 * Loading options under Customize > Stackless Theme > Performance:
 *
 *   Comments when a visitor reaches them   comment-reply.js loads on the first touch of the comment
 *                                          section; its stylesheet stops blocking the first paint.
 *   Skip drawing what is far off screen    content-visibility: auto on the footer and comments.
 *   Image sizes from the layout            sizes attributes that match the column an image sits in.
 *   Fallback font metrics                  a system font sized like the web font while it loads.
 *   One SVG sprite for icons               each theme icon's drawing prints once and is reused.
 *
 * @package Stackless_Theme
 */

defined('ABSPATH') || exit;

/* ------------------------------------------------------------------ Comments on demand */

/**
 * comment-reply.js waits until the visitor touches the comment section (a press, focus or tap). A
 * click on a reply link that arrives first is held and replayed once the script has run, so the
 * form still moves under the comment. Without scripts the reply links work as plain links.
 */
add_action('wp_enqueue_scripts', 'stackless_theme_comments_on_demand', 100);
function stackless_theme_comments_on_demand(): void
{
    if (!stackless_theme_performance('comments_on_demand') || !wp_script_is('comment-reply', 'enqueued')) {
        return;
    }
    $script = wp_scripts()->registered['comment-reply'] ?? null;
    if (!$script || !$script->src) {
        return;
    }
    wp_dequeue_script('comment-reply');
    $src = $script->src;
    if (strpos($src, '/') === 0 && strpos($src, '//') !== 0) {
        $src = site_url($src);
    }
    $src = add_query_arg('ver', $script->ver ?: get_bloginfo('version'), $src);
    $js = '(function(){var u=' . wp_json_encode(esc_url_raw($src)) . ',p=null,ready=false;'
        . 'function load(){if(p)return p;p=new Promise(function(r){var s=document.createElement("script");s.src=u;s.onload=s.onerror=function(){ready=true;r();};document.body.appendChild(s);});return p;}'
        . 'function inside(e){return e.target&&e.target.closest&&e.target.closest("#comments,#respond,.comment-respond");}'
        . '["pointerdown","focusin","touchstart"].forEach(function(t){document.addEventListener(t,function(e){if(inside(e))load();},{passive:true,capture:true});});'
        . 'document.addEventListener("click",function(e){if(ready)return;var a=e.target&&e.target.closest?e.target.closest(".comment-reply-link"):null;if(!a)return;e.preventDefault();load().then(function(){a.click();});},true);'
        . '})();';
    wp_add_inline_script('stackless-theme', $js);
    if (!wp_script_is('stackless-theme', 'enqueued')) {
        wp_register_script('stackless-theme-comments', false, [], STACKLESS_THEME_VERSION, ['in_footer' => true]);
        wp_enqueue_script('stackless-theme-comments');
        wp_add_inline_script('stackless-theme-comments', $js);
    }
}

/** The comments stylesheet (when it is a file) stops blocking the first paint: comments sit below the fold. */
add_filter('style_loader_tag', 'stackless_theme_comments_style_tag', 10, 4);
function stackless_theme_comments_style_tag(string $tag, string $handle, string $href, string $media): string
{
    if ($handle !== 'stackless-theme-layout-comments' || is_admin() || !stackless_theme_performance('comments_on_demand') || !in_array($media, ['', 'all'], true)) {
        return $tag;
    }
    $async = stackless_theme_async_style_tag($tag);
    // Arriving at a comment link: the comments are on screen at once, so their styles apply straight away.
    $show = '<script>(function(l){if(l&&/^#(comments|respond|comment-\\d+)$/.test(location.hash))l.media="all";})(document.currentScript.previousElementSibling);</script>';
    return (string) preg_replace_callback('/<link\b[^>]*>/i', static function (array $m) use ($show): string {
        return $m[0] . $show;
    }, $async, 1);
}

/** A stylesheet link that loads without blocking the page: media="print" until it has arrived. */
function stackless_theme_async_style_tag(string $tag): string
{
    if (stripos($tag, ' onload=') !== false) {
        return $tag;
    }
    $async = (string) preg_replace('/\smedia=([\'"])[^\'"]*\1/i', '', $tag);
    $async = (string) preg_replace('/<link\b/i', '<link media="print" onload="this.media=\'all\';this.onload=null"', $async, 1);
    return $async . '<noscript>' . trim($tag) . "</noscript>\n";
}

/* ------------------------------------------------------------------ content-visibility */

/**
 * The browser skips laying out and painting the footer and the comment section while they are far
 * below the screen. Each keeps a placeholder height (remembered once drawn) so the scrollbar does
 * not jump. A small observer switches the section to normal drawing a screen before it comes into
 * view, so nothing inside it is ever clipped (content-visibility clips overflow, like a menu that
 * opens upward from the footer, while it applies). Without scripts nothing changes. Arriving at
 * #comments or a comment draws the section at once. Filter stackless_theme_content_visibility for
 * the selectors and placeholder heights.
 */
function stackless_theme_content_visibility_rules(): array
{
    return (array) apply_filters('stackless_theme_content_visibility', [
        '.site-footer' => 480,
        '.comments-area' => 800,
    ]);
}

add_action('wp_enqueue_scripts', 'stackless_theme_content_visibility', 30);
function stackless_theme_content_visibility(): void
{
    if (!stackless_theme_performance('content_visibility') || is_customize_preview()) {
        return;
    }
    $css = '';
    foreach (stackless_theme_content_visibility_rules() as $selector => $height) {
        $css .= '.js ' . $selector . ':not(.st-cv-shown):not(:target):not(:has(:target)){content-visibility:auto;contain-intrinsic-size:auto ' . max(1, (int) $height) . 'px}';
    }
    if ($css === '') {
        return;
    }
    wp_add_inline_style(wp_style_is('stackless-theme-layout', 'enqueued') ? 'stackless-theme-layout' : 'stackless-theme-base', $css);
    $selectors = implode(',', array_keys(stackless_theme_content_visibility_rules()));
    $js = '(function(){var s=' . wp_json_encode($selectors) . ';function show(e){e.classList.add("st-cv-shown");}'
        . 'function run(){var els=[].slice.call(document.querySelectorAll(s));if(!("IntersectionObserver" in window)){els.forEach(show);return;}'
        . 'var o=new IntersectionObserver(function(list){list.forEach(function(x){if(x.isIntersecting){show(x.target);o.unobserve(x.target);}});},{rootMargin:"100% 0px"});'
        . 'els.forEach(function(e){o.observe(e);});'
        . 'addEventListener("beforeprint",function(){els.forEach(show);});}'
        . 'if(document.readyState==="loading"){document.addEventListener("DOMContentLoaded",run);}else{run();}})();';
    wp_add_inline_script('stackless-theme', $js);
}

/* ------------------------------------------------------------------ Image sizes */

/** The layout's content and wide widths in pixels: [content, wide]. */
function stackless_theme_layout_widths(): array
{
    static $widths = null;
    if ($widths === null) {
        $layout = function_exists('wp_get_global_settings') ? (array) wp_get_global_settings(['layout']) : [];
        $px = static function ($value, int $default): int {
            $value = (string) $value;
            if (preg_match('/^([\d.]+)px$/', $value, $m)) {
                return (int) round((float) $m[1]);
            }
            if (preg_match('/^([\d.]+)r?em$/', $value, $m)) {
                return (int) round((float) $m[1] * 16);
            }
            return $default;
        };
        $widths = [$px($layout['contentSize'] ?? '', 720), $px($layout['wideSize'] ?? '', 1200)];
    }
    return $widths;
}

/** A sizes value for an image that fills a column of $width px, or the screen below it. */
function stackless_theme_sizes_for(int $width): string
{
    // The page gutter is at most 2rem a side, 4vw a side on narrow screens.
    return '(max-width: ' . ($width + 64) . 'px) 92vw, ' . $width . 'px';
}

/** Keeps WordPress' "auto, " prefix (lazy images sized by the browser) in front of a new value. */
function stackless_theme_sizes_replace(string $current, string $sizes): string
{
    return preg_match('/^\s*auto\s*,/i', $current) ? 'auto, ' . $sizes : $sizes;
}

/**
 * Image blocks in content: a column-wide image is at most the content width, a wide one the wide
 * width, a full one the screen. An image resized smaller in the editor keeps its own width.
 */
add_filter('render_block_core/image', 'stackless_theme_image_block_sizes', 20, 2);
function stackless_theme_image_block_sizes(string $html, array $block): string
{
    if (is_admin() || !stackless_theme_performance('image_sizes') || stripos($html, ' srcset=') === false) {
        return $html;
    }
    [$content, $wide] = stackless_theme_layout_widths();
    $align = (string) ($block['attrs']['align'] ?? '');
    if ($align === 'full') {
        $sizes = '100vw';
    } else {
        $column = $align === 'wide' ? $wide : $content;
        $set = (string) ($block['attrs']['width'] ?? '');
        if (preg_match('/^(\d+)(px)?$/', $set, $m) && (int) $m[1] < $column) {
            $column = (int) $m[1];
        }
        $sizes = stackless_theme_sizes_for($column);
    }
    return (string) preg_replace_callback('/(<img\b[^>]*\ssizes=)(["\'])([^"\']*)\2/i', static function (array $m) use ($sizes): string {
        return $m[1] . $m[2] . esc_attr(stackless_theme_sizes_replace($m[3], $sizes)) . $m[2];
    }, $html, 1);
}

/** Whether the current render call is inside the theme's related-posts section. */
function stackless_theme_in_related_posts(): bool
{
    if (!empty($GLOBALS['stackless_theme_in_related_posts'])) {
        return true;
    }
    foreach ((array) ($GLOBALS['stackless_theme_open_parts'] ?? []) as $part) {
        if (is_array($part) && ($part[0] ?? '') === 'related_posts') {
            return true;
        }
    }
    return false;
}

/**
 * Featured images and cards printed by the theme's templates: the post hero fills the screen, the
 * single post's media the wide width, archive grids one column of their grid, list cards 16rem
 * beside the text (the full column on phones), related posts one of their columns.
 */
add_filter('wp_get_attachment_image_attributes', 'stackless_theme_thumbnail_sizes', 20, 3);
function stackless_theme_thumbnail_sizes(array $attr, $attachment, $size): array
{
    if (is_admin() || empty($attr['sizes']) || empty($attr['srcset']) || !stackless_theme_performance('image_sizes') || wp_is_serving_rest_request()) {
        return $attr;
    }
    $class = (string) ($attr['class'] ?? '');
    if (
        preg_match('/(?:^|\s)(?:custom-logo|stb-[^\s]+)(?:\s|$)/', $class)
        || preg_match('/^(?:auto\s*,\s*)?100vw$/i', trim((string) $attr['sizes']))
    ) {
        return $attr;
    }
    [$content, $wide] = stackless_theme_layout_widths();
    $post = get_post();
    $queried = (int) get_queried_object_id();
    $is_thumb = strpos($class, 'wp-post-image') !== false;
    $sizes = '';
    if (strpos($class, 'post-hero__image') !== false) {
        $sizes = '100vw';
    } elseif (is_singular() && stackless_theme_in_related_posts() && $is_thumb) {
        $columns = max(1, (int) stackless_theme_option('stackless_related_columns') ?: 3);
        $sizes = '(max-width: 640px) 92vw, (max-width: 1024px) 46vw, ' . (int) round($wide / $columns) . 'px';
    } elseif (is_singular() && $is_thumb && $post && (int) $post->ID === $queried && in_the_loop()) {
        $sizes = stackless_theme_sizes_for($wide);
    } elseif ((is_home() || is_archive() || is_search()) && $is_thumb && in_the_loop()) {
        $list = function_exists('stackless_theme_post_list_class') ? stackless_theme_post_list_class() : '';
        if (strpos($list, 'grid-3') !== false) {
            $sizes = '(max-width: 640px) 92vw, (max-width: 1024px) 46vw, ' . (int) round($wide / 3) . 'px';
        } elseif (strpos($list, 'grid-2') !== false) {
            $sizes = '(max-width: 640px) 92vw, ' . (int) round($wide / 2) . 'px';
        } else {
            $sizes = '(max-width: 719px) 92vw, 256px';
        }
    }
    $sizes = (string) apply_filters('stackless_theme_image_sizes', $sizes, $attr, $attachment, $size);
    if ($sizes !== '') {
        $attr['sizes'] = stackless_theme_sizes_replace((string) $attr['sizes'], $sizes);
    }
    return $attr;
}

/* ------------------------------------------------------------------ Fallback font metrics */

/**
 * How far each bundled font's fallback is adjusted to take the same room: [local font, size-adjust,
 * ascent-override, descent-override, line-gap-override]. Measured from the fonts' own Latin files
 * against Arial (sans and display) and Times New Roman (serif), weighting each letter by how often
 * it appears in English text.
 */
function stackless_theme_font_fallback_metrics(): array
{
    return (array) apply_filters('stackless_theme_font_fallback_metrics', [
        'gatilab-sans' => ['Arial', '100.53%', '93.21%', '20.74%', '0%'],
        'inter' => ['Arial', '107.31%', '90.27%', '22.48%', '0%'],
        'geist' => ['Arial', '105.49%', '95.27%', '27.97%', '0%'],
        'intern' => ['Arial', '107.31%', '90.27%', '22.48%', '0%'],
        'allo' => ['Arial', '105.41%', '91.90%', '22.88%', '0%'],
        'newsreader' => ['Times New Roman', '100.48%', '73.15%', '26.37%', '0%'],
        'geist-serif' => ['Times New Roman', '116.43%', '86.32%', '25.34%', '0%'],
        'anton' => ['Arial', '92.14%', '127.66%', '35.72%', '0%'],
        'bebas-neue' => ['Arial', '77.46%', '116.19%', '38.73%', '0%'],
        'oswald' => ['Arial', '82.01%', '145.46%', '35.24%', '0%'],
        'archivo-black' => ['Arial', '124.88%', '70.31%', '16.82%', '0%'],
    ]);
}

/** A bundled font's stack with its metric-matched fallback straight after it. */
add_filter('stackless_theme_font_stacks', 'stackless_theme_font_fallback_stacks', 20);
function stackless_theme_font_fallback_stacks(array $stacks): array
{
    // Saving settings runs in wp-admin but compiles the CSS visitors get (inc/stylesheets.php).
    if ((is_admin() && empty($GLOBALS['stackless_theme_compiling'])) || !stackless_theme_performance('font_fallbacks')) {
        return $stacks;
    }
    $fonts = stackless_theme_bundled_fonts();
    $metrics = stackless_theme_font_fallback_metrics();
    foreach ($fonts as $slug => $font) {
        $key = 'font-' . $slug;
        if (isset($stacks[$key], $metrics[$slug]) && strpos((string) $stacks[$key][1], ' Fallback"') === false) {
            $stacks[$key][1] = (string) preg_replace('/^"' . preg_quote($font['name'], '/') . '"/', '"' . $font['name'] . '", "' . $font['name'] . ' Fallback"', (string) $stacks[$key][1], 1);
        }
    }
    return $stacks;
}

/** The fallback @font-face rules for the bundled fonts in use, printed with the font's own. */
add_filter('stackless_theme_font_face_css', 'stackless_theme_font_fallback_faces');
function stackless_theme_font_fallback_faces(string $css): string
{
    // Saving settings runs in wp-admin but compiles the CSS visitors get (inc/stylesheets.php).
    if ((is_admin() && empty($GLOBALS['stackless_theme_compiling'])) || !stackless_theme_performance('font_fallbacks')) {
        return $css;
    }
    $fonts = stackless_theme_bundled_fonts();
    $metrics = stackless_theme_font_fallback_metrics();
    foreach (array_unique(array_filter([stackless_theme_design_bundled_font('body'), stackless_theme_design_bundled_font('heading')])) as $slug) {
        if (!isset($metrics[$slug], $fonts[$slug])) {
            continue;
        }
        [$local, $size, $ascent, $descent, $gap] = $metrics[$slug];
        // Arial's metric twins on systems without it (Linux, Android, ChromeOS), likewise for Times.
        $twins = $local === 'Times New Roman' ? ['Times New Roman', 'Times', 'Liberation Serif', 'Tinos'] : ['Arial', 'Helvetica', 'Liberation Sans', 'Arimo'];
        $local = implode(',', array_map(static function (string $font): string {
            return 'local("' . $font . '")';
        }, $twins));
        $css .= sprintf(
            '@font-face{font-family:"%1$s Fallback";src:%2$s;size-adjust:%3$s;ascent-override:%4$s;descent-override:%5$s;line-gap-override:%6$s}',
            $fonts[$slug]['name'],
            $local,
            $size,
            $ascent,
            $descent,
            $gap
        );
    }
    return $css;
}

/* ------------------------------------------------------------------ SVG sprite */

/** Whether theme icons print as references to one sprite on this request. */
function stackless_theme_icon_sprite_on(): bool
{
    if (!did_action('wp')) {
        return false;
    }
    static $on = null;
    if ($on === null) {
        $on = !is_admin() && !wp_doing_ajax() && !wp_is_serving_rest_request() && !is_feed() && !is_customize_preview()
            && stackless_theme_performance('svg_sprite');
    }
    return $on;
}

/** Loads a local theme icon and registers its symbol in the sprite map, if not already registered. */
function stackless_theme_icon_sprite_register(string $name): bool
{
    $name = sanitize_key($name);
    if ($name === '') {
        return false;
    }
    if (isset($GLOBALS['stackless_theme_icon_sprite'][$name])) {
        return true;
    }
    $file = STACKLESS_THEME_DIR . '/assets/icons/' . $name . '.svg';
    if (!is_readable($file)) {
        return false;
    }
    $svg = (string) file_get_contents($file); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local theme file.
    if (!preg_match('/^(<svg\b[^>]*>)(.*)<\/svg>\s*$/s', trim($svg), $m)) {
        return false;
    }
    $inner = trim($m[2]);
    if ($inner === '' || preg_match('/\sid=|<style|<script|<foreignObject/i', $inner)) {
        return false;
    }
    $GLOBALS['stackless_theme_icon_sprite'][$name] = [preg_match('/\sviewBox="([^"]*)"/', $m[1], $box) ? $box[1] : '0 0 24 24', $inner];
    return true;
}

/** Registers symbols for any cached <use href="#st-i-NAME"> icon references found in a fragment. */
function stackless_theme_icon_sprite_scan(string $html): void
{
    if ($html === '' || strpos($html, '#st-i-') === false || !stackless_theme_icon_sprite_on()) {
        return;
    }
    if (preg_match_all('/\bhref=["\']#st-i-([a-z0-9_-]+)["\']/i', $html, $matches)) {
        foreach (array_unique($matches[1]) as $name) {
            stackless_theme_icon_sprite_register((string) $name);
        }
    }
}

/**
 * Turns one icon's markup into a reference to its sprite symbol, recording the drawing for the
 * sprite. Icons with ids, styles or scripts inside are left whole.
 */
add_filter('stackless_theme_icon_svg', 'stackless_theme_icon_sprite_use', 10, 2);
function stackless_theme_icon_sprite_use(string $svg, string $name): string
{
    if ($svg === '' || !empty($GLOBALS['stackless_theme_icon_sprite_suspend']) || !stackless_theme_icon_sprite_on() || !preg_match('/^(<svg\b[^>]*>)(.*)<\/svg>\s*$/s', trim($svg), $m)) {
        return $svg;
    }
    $inner = trim($m[2]);
    if ($inner === '' || preg_match('/\sid=|<style|<script|<foreignObject/i', $inner)) {
        return $svg;
    }
    $GLOBALS['stackless_theme_icon_sprite'][$name] = [preg_match('/\sviewBox="([^"]*)"/', $m[1], $box) ? $box[1] : '0 0 24 24', $inner];
    return $m[1] . '<use href="#st-i-' . esc_attr($name) . '"></use></svg>';
}

/** Picks up <use href="#st-i-NAME"> from cached blocks before wp_footer prints the sprite. */
add_filter('render_block', 'stackless_theme_icon_sprite_scan_block', 20);
function stackless_theme_icon_sprite_scan_block($html)
{
    if (is_string($html) && strpos($html, '#st-i-') !== false) {
        stackless_theme_icon_sprite_scan($html);
    }
    return $html;
}

/** When the full-page HTML pass is active, ensures no cached <use> is left without its <symbol>. */
add_action('template_redirect', static function (): void {
    if (has_filter('stackless_theme_html') && stackless_theme_icon_sprite_on()) {
        add_filter('stackless_theme_html', 'stackless_theme_icon_sprite_complete_html', 50);
    }
}, PHP_INT_MAX - 1);

function stackless_theme_icon_sprite_complete_html(string $html): string
{
    if (strpos($html, '#st-i-') === false || !preg_match_all('/\bhref=["\']#st-i-([a-z0-9_-]+)["\']/i', $html, $matches)) {
        return $html;
    }
    $missing = '';
    foreach (array_unique($matches[1]) as $raw) {
        $name = sanitize_key((string) $raw);
        if ($name === '' || strpos($html, 'id="st-i-' . $name . '"') !== false) {
            continue;
        }
        if (stackless_theme_icon_sprite_register($name) && isset($GLOBALS['stackless_theme_icon_sprite'][$name])) {
            [$box, $inner] = $GLOBALS['stackless_theme_icon_sprite'][$name];
            $missing .= '<symbol id="st-i-' . esc_attr($name) . '" viewBox="' . esc_attr((string) $box) . '">' . $inner . '</symbol>';
        }
    }
    if ($missing === '') {
        return $html;
    }
    $sprite = '<svg xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false" style="position:absolute;width:0;height:0;overflow:hidden">' . $missing . '</svg>';
    $end = strripos($html, '</body>');
    return $end === false ? $html . $sprite : substr_replace($html, $sprite, $end, 0);
}

/** The sprite, last in the page, after every icon has asked for its symbol. */
add_action('wp_footer', 'stackless_theme_icon_sprite_print', PHP_INT_MAX);
function stackless_theme_icon_sprite_print(): void
{
    $icons = (array) ($GLOBALS['stackless_theme_icon_sprite'] ?? []);
    if (!$icons || !stackless_theme_icon_sprite_on()) {
        return;
    }
    $out = '<svg xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false" style="position:absolute;width:0;height:0;overflow:hidden">';
    foreach ($icons as $name => [$box, $inner]) {
        $out .= '<symbol id="st-i-' . esc_attr((string) $name) . '" viewBox="' . esc_attr((string) $box) . '">' . $inner . '</symbol>';
    }
    echo $out . '</svg>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the theme's own icon files.
}
