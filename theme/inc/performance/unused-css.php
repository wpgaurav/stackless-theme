<?php
/**
 * Remove unused CSS: Customize > Stackless Theme > Performance > Unused CSS.
 *
 *   off     Stylesheets print as they are.
 *   files   Each theme stylesheet on a page is swapped for a cached copy holding only the rules that
 *           can match something on that page.
 *   inline  The trimmed CSS prints in the page itself, so the theme layer costs no render-blocking
 *           request at all: what is left is, in effect, the page's critical CSS.
 *
 * Which stylesheets: the theme's, a child theme's and Stackless Theme Pro's files, the cached files
 * of uploads/stackless (bundles, block CSS, global styles), and the inline <style> blocks of those
 * handles and of WordPress' global and block styles. Other plugins' stylesheets are left alone.
 *
 * What counts as used: every class, id and element in the page, every word in the page's inline
 * scripts and in the scripts it loads from this site (classes a script adds later, like is-open,
 * appear there), and the classes the Interactivity API names in data-wp-class-- attributes. A rule
 * goes only when one of its selectors' class, id or element names appears nowhere in that list.
 * Attribute selectors, pseudo-classes, :not() and anything the parser is unsure about are kept.
 * At-rules nest (@media, @supports, @container, @layer); @font-face, @keyframes and @property stay.
 *
 * Files are named by the stylesheet and by only the names on the page that the stylesheet uses, so
 * pages built from the same parts share one file. Each stylesheet's list of names is read once and
 * kept as a transient until the stylesheet changes.
 *
 * Filters: stackless_theme_unused_css_mode, stackless_theme_unused_css_safelist (always-used class
 * names), stackless_theme_unused_css_handle (bool, element id, kind).
 *
 * @package Stackless_Theme
 */

defined('ABSPATH') || exit;

/** 'off', 'files' or 'inline'. */
function stackless_theme_sanitize_unused_css($value): string
{
    return in_array($value, ['off', 'files', 'inline'], true) ? $value : 'off';
}

/** The mode in effect on this request. Cached files need an uploads folder this site serves. */
function stackless_theme_unused_css_mode(): string
{
    $mode = stackless_theme_sanitize_unused_css(apply_filters('stackless_theme_unused_css_mode', stackless_theme_option('stackless_perf_unused_css')));
    if ($mode === 'files' && !stackless_theme_css_cache_usable()) {
        return 'off';
    }
    return $mode;
}

add_action('wp', static function (): void {
    if (stackless_theme_unused_css_mode() !== 'off' && !stackless_theme_unused_css_skipped()) {
        add_filter('stackless_theme_html', 'stackless_theme_unused_css', 200);
    }
});

/**
 * Pages left whole: the cart, checkout and account screens of WooCommerce, Easy Digital Downloads
 * and FluentCart, whose forms draw themselves with scripts, and the paths listed under "Leave these
 * pages whole" (one per line, * at the end for everything below a path).
 */
function stackless_theme_unused_css_skipped(): bool
{
    $skip = (function_exists('is_cart') && (is_cart() || is_checkout() || is_account_page()))
        || (function_exists('edd_is_checkout') && (edd_is_checkout() || (function_exists('edd_is_purchase_history_page') && edd_is_purchase_history_page())))
        || stackless_theme_unused_css_fluentcart_page();
    if (!$skip) {
        $path = '/' . ltrim((string) wp_parse_url(isset($_SERVER['REQUEST_URI']) ? (string) wp_unslash($_SERVER['REQUEST_URI']) : '/', PHP_URL_PATH), '/'); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- compared only.
        $home = rtrim((string) wp_parse_url(home_url(), PHP_URL_PATH), '/');
        if ($home !== '' && ($path === $home || strpos($path, $home . '/') === 0)) {
            $path = substr($path, strlen($home)) ?: '/';
        }
        foreach (array_filter(array_map('trim', explode("\n", (string) stackless_theme_option('stackless_perf_unused_css_skip')))) as $rule) {
            $rule = '/' . ltrim((string) (wp_parse_url($rule, PHP_URL_PATH) ?? $rule), '/');
            if (substr($rule, -2) === '/*') {
                $prefix = rtrim(substr($rule, 0, -2), '/');
                $matched = $prefix === '' || $path === $prefix || strpos($path, $prefix . '/') === 0;
            } elseif (substr($rule, -1) === '*') {
                $matched = strpos($path, substr($rule, 0, -1)) === 0;
            } else {
                $matched = untrailingslashit($path) === untrailingslashit($rule);
            }
            if ($matched) {
                $skip = true;
                break;
            }
        }
    }
    return (bool) apply_filters('stackless_theme_unused_css_skip', $skip);
}

/**
 * Whether this is one of FluentCart's cart, checkout, account or receipt pages: one its store
 * settings name, or any page that prints its cart, checkout, receipt or customer profile.
 */
function stackless_theme_unused_css_fluentcart_page(): bool
{
    if (!defined('FLUENTCART_VERSION') || !is_singular()) {
        return false;
    }
    $id = (int) get_queried_object_id();
    $settings = get_option('fluent_cart_store_settings');
    if (is_string($settings)) {
        $settings = json_decode($settings, true);
    }
    foreach (['checkout_page_id', 'cart_page_id', 'customer_profile_page_id', 'receipt_page_id'] as $key) {
        if (is_array($settings) && (int) ($settings[$key] ?? 0) === $id) {
            return true;
        }
    }
    $content = (string) get_post_field('post_content', $id);
    foreach (['fluent_cart_checkout', 'fluent_cart_cart', 'fluent_cart_receipt', 'fluent_cart_customer_profile'] as $shortcode) {
        if (has_shortcode($content, $shortcode)) {
            return true;
        }
    }
    return (bool) preg_match('/<!-- wp:fluent-cart\/(checkout|cart|customer-profile|receipt)\b/', $content);
}

/** Whether the full stylesheets follow the trimmed ones, loading after the page has shown. */
function stackless_theme_unused_css_full(): bool
{
    return (bool) stackless_theme_option('stackless_perf_unused_css_full') && stackless_theme_css_cache_usable();
}

/* ------------------------------------------------------------------ The page */

/**
 * Rewrites the page's stylesheets to the rules it can use. With the safety net on, each trimmed
 * stylesheet is followed by its full copy as a non-blocking link (media="print"); once every full
 * copy has arrived they switch on together, so a class that a script adds later (a lazy-loaded
 * widget, another site's embed) is styled too, and every rule ends up in its original order.
 */
function stackless_theme_unused_css(string $html): string
{
    $mode = stackless_theme_unused_css_mode();
    $used = stackless_theme_unused_css_used($html);
    $full = stackless_theme_unused_css_full();
    $fulls = 0;
    $full_link = static function (string $href) use (&$fulls): string {
        $fulls++;
        return '<link rel="stylesheet" href="' . esc_url($href) . '" media="print" data-stackless-full onload="this.dataset.sl=1" onerror="this.dataset.sl=1">';
    };

    // Linked stylesheets anywhere in the page (block styles can print in the footer), skipping <noscript>.
    $html = preg_replace_callback('/<noscript\b[^>]*>.*?<\/noscript>|<link\b[^>]*>/is', static function (array $m) use ($mode, $used, $full, $full_link): string {
        if (stripos($m[0], '<noscript') === 0) {
            return $m[0];
        }
        $a = stackless_theme_html_attributes($m[0]);
        if (strtolower(trim($a['rel'] ?? '')) !== 'stylesheet' || empty($a['href']) || isset($a['data-stackless-full'])) {
            return $m[0];
        }
        $id = (string) ($a['id'] ?? '');
        $path = stackless_theme_unused_css_file((string) $a['href']);
        if ($path === '' || !apply_filters('stackless_theme_unused_css_handle', true, $id, 'link')) {
            return $m[0];
        }
        $media = strtolower(trim((string) ($a['media'] ?? 'all')));
        if (isset($a['onload']) || !in_array($media, ['', 'all', 'screen'], true)) {
            return $m[0]; // Already non-blocking, or for print: left as it is.
        }
        $css = stackless_theme_unused_css_prune_file($path, (string) $a['href'], $used);
        if ($css === null) {
            return $m[0];
        }
        $after = $full ? $full_link((string) $a['href']) : '';
        if (trim($css) === '') {
            return $after; // Nothing on this page uses it yet.
        }
        if ($mode === 'inline') {
            return '<style' . ($id !== '' ? ' id="' . esc_attr($id) . '"' : '') . ' data-stackless-trimmed>' . $css . '</style>' . $after;
        }
        $url = stackless_theme_stylesheets_write('trim-' . substr(md5($path . '|' . $css), 0, 16), static function () use ($css): string {
            return $css;
        });
        if ($url === '') {
            return $m[0];
        }
        return (string) preg_replace('/\shref\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', ' href="' . esc_url($url) . '"', $m[0], 1) . $after;
    }, $html) ?? $html;

    // Inline style blocks of the theme layer and of WordPress' global and block styles, skipping <noscript>.
    $html = preg_replace_callback('/<noscript\b[^>]*>.*?<\/noscript>|<style\b([^>]*)>(.*?)<\/style>/is', static function (array $m) use ($used, $full, $full_link): string {
        if (stripos($m[0], '<noscript') === 0) {
            return $m[0];
        }
        $a = stackless_theme_html_attributes('<style ' . $m[1] . '>');
        $id = (string) ($a['id'] ?? '');
        if (isset($a['data-stackless-trimmed']) || !preg_match('/^(stackless-[\w-]+|global-styles|wp-block-[\w-]+|core-block-supports(-[\w-]+)?|classic-theme-styles)-inline-css$/', $id)) {
            return $m[0];
        }
        if (!apply_filters('stackless_theme_unused_css_handle', true, $id, 'inline')) {
            return $m[0];
        }
        $css = stackless_theme_unused_css_prune($m[2], $used);
        $after = '';
        // Inline CSS with relative URLs resolves against the page, so it cannot move to a file.
        if ($full && strlen($css) < strlen($m[2]) && !preg_match('/url\(\s*+(?:[\'"]\s*+)?+(?![\'"]|data:|https?:|\/|#)/i', $m[2])) {
            $original = $m[2];
            $url = stackless_theme_stylesheets_write('full-' . substr(md5($original), 0, 16), static function () use ($original): string {
                return $original;
            });
            $after = $url !== '' ? $full_link($url) : '';
        }
        return (trim($css) === '' ? '' : '<style' . $m[1] . '>' . $css . '</style>') . $after;
    }, $html) ?? $html;

    if ($fulls > 0) {
        // Every full copy switches on at once when all have arrived, so the cascade never passes through a half state.
        $js = '(function(){var l=[].slice.call(document.querySelectorAll("link[data-stackless-full]")),done=false;'
            . 'function show(){if(done)return;done=true;l.forEach(function(e){e.media="all";});}'
            . 'Promise.all(l.map(function(e){return e.sheet||e.dataset.sl?1:new Promise(function(r){e.addEventListener("load",r,{once:true});e.addEventListener("error",r,{once:true});});}))'
            . '.then(show);setTimeout(show,5000);})();';
        $tag = wp_get_inline_script_tag($js, ['id' => 'stackless-full-css']);
        $end = strripos($html, '</body>');
        $html = $end === false ? $html . $tag : substr_replace($html, $tag, $end, 0);
    }
    return $html;
}

/** The local file of a stylesheet this option trims, or ''. */
function stackless_theme_unused_css_file(string $href): string
{
    $path = stackless_theme_stylesheets_file($href);
    if ($path !== '') {
        return $path;
    }
    $uploads = wp_upload_dir(null, false);
    $dir = realpath(trailingslashit($uploads['basedir']) . 'stackless');
    $base = preg_replace('#^https?:#i', '', trailingslashit($uploads['baseurl']) . 'stackless/');
    $plain = preg_replace('#^https?:#i', '', html_entity_decode((string) strtok($href, '?'), ENT_QUOTES));
    if ($dir === false || strpos((string) $plain, (string) $base) !== 0) {
        return '';
    }
    $path = realpath($dir . '/' . substr((string) $plain, strlen((string) $base)));
    if ($path === false || strpos($path, $dir . DIRECTORY_SEPARATOR) !== 0 || substr($path, -4) !== '.css' || strpos(basename($path), 'trim-') === 0) {
        return '';
    }
    return is_readable($path) ? $path : '';
}

/* ------------------------------------------------------------------ What the page uses */

/**
 * The names the page can match: ['class' => [name => true], 'id' => [...], 'tag' => [...]]. Words
 * from scripts count as classes and ids, since a script may add any of them later.
 */
function stackless_theme_unused_css_used(string $html): array
{
    $used = ['class' => [], 'id' => [], 'tag' => ['html' => true, 'head' => true, 'body' => true]];

    // Element names, and the class and id values of every element.
    if (preg_match_all('/<([a-zA-Z][a-zA-Z0-9-]*)\b/', $html, $tags)) {
        foreach ($tags[1] as $tag) {
            $used['tag'][strtolower($tag)] = true;
        }
    }
    if (preg_match_all('/\s(class|id)\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>"\']+))/i', $html, $attrs, PREG_SET_ORDER)) {
        foreach ($attrs as $attr) {
            $kind = strtolower($attr[1]);
            $value = html_entity_decode(($attr[2] ?? '') . ($attr[3] ?? '') . ($attr[4] ?? ''), ENT_QUOTES | ENT_HTML5);
            foreach (preg_split('/\s+/', trim($value)) ?: [] as $name) {
                if ($name !== '') {
                    $used[$kind][$name] = true;
                }
            }
        }
    }
    // Classes the Interactivity API toggles: data-wp-class--is-open="...".
    if (preg_match_all('/\sdata-wp-class--([\w-]+)/i', $html, $wp_classes)) {
        foreach ($wp_classes[1] as $name) {
            $used['class'][$name] = true;
        }
    }

    // Words in inline scripts and in this site's scripts the page loads.
    $words = [];
    if (preg_match_all('/<script\b([^>]*)>(.*?)<\/script>/is', $html, $scripts, PREG_SET_ORDER)) {
        $files = [];
        foreach ($scripts as $script) {
            $a = stackless_theme_html_attributes('<script ' . $script[1] . '>');
            $type = strtolower((string) ($a['type'] ?? ''));
            if ($type === 'application/ld+json') {
                continue;
            }
            $src = (string) ($a['src'] ?? ($a['data-stackless-src'] ?? ''));
            if ($src !== '') {
                $file = stackless_theme_local_file($src, 'js');
                if ($file !== '') {
                    $files[] = $file;
                }
            } elseif ($type === 'importmap') {
                $map = json_decode((string) $script[2], true);
                foreach ((array) (is_array($map) ? ($map['imports'] ?? []) : []) as $module) {
                    $file = is_string($module) ? stackless_theme_local_file($module, 'js') : '';
                    if ($file !== '') {
                        $files[] = $file;
                    }
                }
            } else {
                $words += stackless_theme_unused_css_words((string) $script[2]);
            }
        }
        foreach (stackless_theme_html_tags($html, 'link') as [, $a]) {
            if (strtolower($a['rel'] ?? '') === 'modulepreload' && !empty($a['href'])) {
                $file = stackless_theme_local_file((string) $a['href'], 'js');
                if ($file !== '') {
                    $files[] = $file;
                }
            }
        }
        $words += stackless_theme_unused_css_file_words(array_values(array_unique($files)));
    }
    $used['class'] += $words;
    $used['id'] += $words;
    foreach (stackless_theme_unused_css_keep() as $name) {
        $kind = $name[0] === '#' ? 'id' : 'class';
        $name = ltrim($name, '.#');
        if (substr($name, -1) === '*') {
            $used['prefix'][] = [$kind, substr($name, 0, -1)];
        } elseif ($name !== '') {
            $used[$kind][$name] = true;
        }
    }
    return $used;
}

/**
 * Class names (and #ids) always kept: the Customizer list "Always keep" (one per line, a * at the
 * end for every name that starts the same) and the stackless_theme_unused_css_safelist filter.
 */
function stackless_theme_unused_css_keep(): array
{
    $list = array_merge(
        ['js', 'no-js', 'admin-bar', 'is-dark', 'is-light', 'stackless-dark', 'screen-reader-text'],
        preg_split('/[\s,]+/', (string) stackless_theme_option('stackless_perf_unused_css_keep')) ?: []
    );
    return array_values(array_unique(array_filter(array_map('strval', (array) apply_filters('stackless_theme_unused_css_safelist', $list)))));
}

/** The words in some script text, as [word => true]. */
function stackless_theme_unused_css_words(string $text): array
{
    if (!preg_match_all('/-?[A-Za-z_][\w-]*/', $text, $m)) {
        return [];
    }
    return array_fill_keys($m[0], true);
}

/** The words in some script files, cached by their names, sizes and modified times. */
function stackless_theme_unused_css_file_words(array $files): array
{
    if (!$files) {
        return [];
    }
    $key = '';
    foreach ($files as $file) {
        $key .= $file . ':' . (int) @filesize($file) . ':' . (int) @filemtime($file) . '|';
    }
    $key = 'stackless_theme_js_words_' . md5($key);
    $cached = wp_cache_get($key, 'stackless_theme');
    if (!is_array($cached)) {
        $cached = get_transient($key);
    }
    if (is_array($cached)) {
        return array_fill_keys($cached, true);
    }
    $words = [];
    foreach ($files as $file) {
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- a local script.
        $words += stackless_theme_unused_css_words((string) file_get_contents($file));
    }
    $list = array_map('strval', array_keys($words));
    set_transient($key, $list, WEEK_IN_SECONDS);
    wp_cache_set($key, $list, 'stackless_theme', WEEK_IN_SECONDS);
    return $words;
}

/* ------------------------------------------------------------------ Trimming */

/**
 * A stylesheet file's CSS, trimmed to the page, with its relative URLs made absolute. Null when the
 * file cannot be read. Kept per file and per the names it uses that the page has, so the work is
 * done once for each combination.
 */
function stackless_theme_unused_css_prune_file(string $path, string $href, array $used): ?string
{
    $source = md5($path . ':' . (int) @filesize($path) . ':' . (int) @filemtime($path));
    $index = stackless_theme_unused_css_index($source, $path, $href);
    if ($index === null) {
        return null;
    }
    // The names this file mentions that the page has: the file's trimmed copy depends on nothing else.
    $relevant = [];
    foreach (['class', 'id', 'tag'] as $kind) {
        $relevant[$kind] = array_keys(array_intersect_key($index[$kind], $used[$kind]));
        sort($relevant[$kind]);
    }
    $key = 'stackless_theme_trim_' . md5($source . wp_json_encode($relevant) . wp_json_encode($used['prefix'] ?? []));
    $css = wp_cache_get($key, 'stackless_theme');
    if (is_string($css)) {
        return $css;
    }
    $css = stackless_theme_unused_css_prune(stackless_theme_stylesheets_read($path, $href), $used);
    wp_cache_set($key, $css, 'stackless_theme', HOUR_IN_SECONDS);
    return $css;
}

/** The class, id and element names a stylesheet's selectors mention: ['class' => [name => true], ...]. */
function stackless_theme_unused_css_index(string $source, string $path, string $href): ?array
{
    $key = 'stackless_theme_css_index_' . $source;
    $index = get_transient($key);
    if (is_array($index) && isset($index['class'], $index['id'], $index['tag'])) {
        return $index;
    }
    if (!is_readable($path)) {
        return null;
    }
    $index = ['class' => [], 'id' => [], 'tag' => []];
    stackless_theme_unused_css_walk(stackless_theme_stylesheets_read($path, $href), static function (string $selector) use (&$index): void {
        $needs = stackless_theme_unused_css_needs($selector);
        if ($needs !== null) {
            stackless_theme_unused_css_names($needs, $index);
        }
    });
    set_transient($key, $index, 30 * DAY_IN_SECONDS);
    return $index;
}

/** Removes the rules of some CSS whose selectors cannot match anything in $used. */
function stackless_theme_unused_css_prune(string $css, array $used): string
{
    return stackless_theme_unused_css_walk($css, static function (string $selector) use ($used): bool {
        $needs = stackless_theme_unused_css_needs($selector);
        return $needs === null || stackless_theme_unused_css_satisfied($needs, $used);
    });
}

/**
 * Walks a stylesheet's rules, asking $keep about each selector of each style rule, and returns the
 * CSS with the rules (and selectors) it turned down removed. Block at-rules that hold rules are
 * walked into and dropped when they end up empty; every other at-rule is kept as it is.
 */
function stackless_theme_unused_css_walk(string $css, callable $keep): string
{
    // Comments out, strings kept whole.
    $css = (string) preg_replace('~("(?:\\\\.|[^"\\\\])*+"|\'(?:\\\\.|[^\'\\\\])*+\')|/\*.*?\*/~s', '$1', $css);
    return stackless_theme_unused_css_block($css, $keep);
}

function stackless_theme_unused_css_block(string $css, callable $keep): string
{
    $out = '';
    $length = strlen($css);
    $i = 0;
    while ($i < $length) {
        // The prelude runs to the next { or ; outside strings, brackets and parentheses.
        $start = $i;
        $depth = 0;
        while ($i < $length) {
            $c = $css[$i];
            if ($c === '"' || $c === "'") {
                $i = stackless_theme_unused_css_skip_string($css, $i);
                continue;
            }
            if ($c === '(' || $c === '[') {
                $depth++;
            } elseif ($c === ')' || $c === ']') {
                $depth--;
            } elseif ($depth <= 0 && ($c === '{' || $c === ';' || $c === '}')) {
                break;
            }
            $i++;
        }
        $prelude = trim(substr($css, $start, $i - $start));
        if ($i >= $length) {
            $out .= $prelude;
            break;
        }
        $c = $css[$i];
        if ($c === ';' || $c === '}') {
            // An at-statement (@import, @charset, @layer a, b;) or a stray token: kept.
            if ($prelude !== '') {
                $out .= $prelude . ($c === ';' ? ';' : '');
            }
            $i++;
            continue;
        }
        // A block: find its matching close.
        $open = $i;
        $level = 0;
        while ($i < $length) {
            $c = $css[$i];
            if ($c === '"' || $c === "'") {
                $i = stackless_theme_unused_css_skip_string($css, $i);
                continue;
            }
            if ($c === '{') {
                $level++;
            } elseif ($c === '}') {
                $level--;
                if ($level === 0) {
                    break;
                }
            }
            $i++;
        }
        $body = substr($css, $open + 1, $i - $open - 1);
        $i++;

        if ($prelude !== '' && $prelude[0] === '@') {
            $name = strtolower((string) preg_replace('/^@(-\w+-)?([\w-]+).*$/s', '$2', $prelude));
            if (in_array($name, ['media', 'supports', 'container', 'layer', 'document', 'scope', 'starting-style'], true)) {
                $inner = stackless_theme_unused_css_block($body, $keep);
                if (trim($inner) !== '') {
                    $out .= $prelude . '{' . $inner . '}';
                }
            } else {
                $out .= $prelude . '{' . $body . '}';
            }
            continue;
        }

        $kept = [];
        foreach (stackless_theme_unused_css_split($prelude) as $selector) {
            if ($selector !== '' && $keep($selector) !== false) {
                $kept[] = $selector;
            }
        }
        if ($kept) {
            $out .= implode(',', $kept) . '{' . $body . '}';
        }
    }
    return $out;
}

/** The index just past a quoted string that starts at $i. */
function stackless_theme_unused_css_skip_string(string $css, int $i): int
{
    $quote = $css[$i];
    $length = strlen($css);
    for ($i++; $i < $length; $i++) {
        if ($css[$i] === '\\') {
            $i++;
        } elseif ($css[$i] === $quote) {
            return $i + 1;
        }
    }
    return $length;
}

/** A selector list split on its top-level commas. */
function stackless_theme_unused_css_split(string $list): array
{
    $parts = [];
    $depth = 0;
    $current = '';
    $length = strlen($list);
    for ($i = 0; $i < $length; $i++) {
        $c = $list[$i];
        if ($c === '\\' && $i + 1 < $length) {
            $current .= $c . $list[++$i];
            continue;
        }
        if ($c === '"' || $c === "'") {
            $end = stackless_theme_unused_css_skip_string($list, $i);
            $current .= substr($list, $i, $end - $i);
            $i = $end - 1;
            continue;
        }
        if ($c === '(' || $c === '[') {
            $depth++;
        } elseif ($c === ')' || $c === ']') {
            $depth--;
        } elseif ($c === ',' && $depth === 0) {
            $parts[] = trim($current);
            $current = '';
            continue;
        }
        $current .= $c;
    }
    $parts[] = trim($current);
    return $parts;
}

/**
 * The class, id and element names a selector needs on the page to match anything:
 * ['class' => [...], 'id' => [...], 'tag' => [...]], or null to keep it whatever the page holds
 * (nesting, a selector the parser does not follow).
 *
 * :is(), :where(), :has(), :matches() and :-webkit-any() need any one of their own selectors; one
 * that cannot match removes the selector, one that can adds nothing. :not() and the other
 * functional pseudo-classes add nothing. Attribute selectors add nothing.
 */
function stackless_theme_unused_css_needs(string $selector): ?array
{
    if ($selector === '' || strpos($selector, '&') !== false || strpos($selector, '|') !== false) {
        return null;
    }
    $needs = ['class' => [], 'id' => [], 'tag' => []];

    // Functional pseudo-classes, innermost first by walking their balanced parentheses.
    $plain = '';
    $length = strlen($selector);
    for ($i = 0; $i < $length; $i++) {
        $c = $selector[$i];
        if ($c === '\\' && $i + 1 < $length) {
            $plain .= $c . $selector[++$i];
            continue;
        }
        if ($c === '[') {
            // Attribute selectors: skipped whole (their values may hold anything).
            $depth = 1;
            for ($i++; $i < $length && $depth > 0; $i++) {
                if ($selector[$i] === '"' || $selector[$i] === "'") {
                    $i = stackless_theme_unused_css_skip_string($selector, $i) - 1;
                } elseif ($selector[$i] === '[') {
                    $depth++;
                } elseif ($selector[$i] === ']') {
                    $depth--;
                }
            }
            $i--;
            continue;
        }
        if ($c === ':' && preg_match('/\G::?(-?[\w-]+)\(/', $selector, $m, 0, $i)) {
            $name = strtolower($m[1]);
            $open = $i + strlen($m[0]) - 1;
            $depth = 0;
            for ($j = $open; $j < $length; $j++) {
                if ($selector[$j] === '"' || $selector[$j] === "'") {
                    $j = stackless_theme_unused_css_skip_string($selector, $j) - 1;
                } elseif ($selector[$j] === '(') {
                    $depth++;
                } elseif ($selector[$j] === ')') {
                    $depth--;
                    if ($depth === 0) {
                        break;
                    }
                }
            }
            $args = substr($selector, $open + 1, $j - $open - 1);
            if (in_array($name, ['is', 'where', 'has', 'matches', '-webkit-any', '-moz-any'], true)) {
                $group = [];
                foreach (stackless_theme_unused_css_split($args) as $alternative) {
                    // :has() takes relative selectors (> .a, + .b).
                    $inner = stackless_theme_unused_css_needs(ltrim($alternative, " \t\n>+~"));
                    if ($inner === null) {
                        return null;
                    }
                    $group[] = $inner;
                }
                if ($group) {
                    $needs['any'][] = $group;
                }
            }
            $plain .= ' ';
            $i = $j;
            continue;
        }
        $plain .= $c;
    }

    // Plain pseudo-classes and pseudo-elements carry no names.
    $plain = (string) preg_replace('/(?<!\\\\)::?-?[\w-]+/', '', $plain);
    if (preg_match_all('/([.#]?)((?:\\\\[0-9a-fA-F]{1,6}\s?|\\\\.|[\w-]|[^\x00-\x7F])+)/u', $plain, $tokens, PREG_SET_ORDER)) {
        foreach ($tokens as $token) {
            $name = stackless_theme_unused_css_unescape($token[2]);
            if ($token[1] === '.') {
                $needs['class'][] = $name;
            } elseif ($token[1] === '#') {
                $needs['id'][] = $name;
            } elseif (preg_match('/^[a-zA-Z][\w-]*$/', $name)) {
                $needs['tag'][] = strtolower($name);
            }
        }
    }

    return $needs;
}

/** Whether the page has every name a selector needs, and one alternative of each :is()/:has() group. */
function stackless_theme_unused_css_satisfied(array $needs, array $used): bool
{
    foreach (['class', 'id', 'tag'] as $kind) {
        foreach ($needs[$kind] as $name) {
            if (!isset($used[$kind][$name]) && !stackless_theme_unused_css_prefixed($used, $kind, (string) $name)) {
                return false;
            }
        }
    }
    foreach ($needs['any'] ?? [] as $group) {
        $met = false;
        foreach ($group as $alternative) {
            if (stackless_theme_unused_css_satisfied($alternative, $used)) {
                $met = true;
                break;
            }
        }
        if (!$met) {
            return false;
        }
    }
    return true;
}

/** Whether a name matches one of the "Always keep" patterns that end in *. */
function stackless_theme_unused_css_prefixed(array $used, string $kind, string $name): bool
{
    foreach ($used['prefix'] ?? [] as [$prefix_kind, $prefix]) {
        if ($prefix_kind === $kind && strpos($name, $prefix) === 0) {
            return true;
        }
    }
    return false;
}

/** Every name a selector mentions, :is()/:has() alternatives included, for a stylesheet's index. */
function stackless_theme_unused_css_names(array $needs, array &$index): void
{
    foreach (['class', 'id', 'tag'] as $kind) {
        foreach ($needs[$kind] as $name) {
            $index[$kind][$name] = true;
        }
    }
    foreach ($needs['any'] ?? [] as $group) {
        foreach ($group as $alternative) {
            stackless_theme_unused_css_names($alternative, $index);
        }
    }
}

/** A CSS identifier with its escapes resolved (md\:flex => md:flex). */
function stackless_theme_unused_css_unescape(string $name): string
{
    if (strpos($name, '\\') === false) {
        return $name;
    }
    return (string) preg_replace_callback('/\\\\([0-9a-fA-F]{1,6}\s?|.)/u', static function (array $m): string {
        $hex = rtrim($m[1]);
        if (!ctype_xdigit($hex)) {
            return $m[1];
        }
        $code = (int) hexdec($hex);
        if ($code === 0 || $code > 0x10FFFF || ($code >= 0xD800 && $code <= 0xDFFF)) {
            return "\xEF\xBF\xBD";
        }
        if (function_exists('mb_chr')) {
            return (string) mb_chr($code, 'UTF-8');
        }
        if ($code < 0x80) {
            return chr($code);
        }
        if ($code < 0x800) {
            return chr(0xC0 | ($code >> 6)) . chr(0x80 | ($code & 0x3F));
        }
        if ($code < 0x10000) {
            return chr(0xE0 | ($code >> 12)) . chr(0x80 | (($code >> 6) & 0x3F)) . chr(0x80 | ($code & 0x3F));
        }
        return chr(0xF0 | ($code >> 18)) . chr(0x80 | (($code >> 12) & 0x3F)) . chr(0x80 | (($code >> 6) & 0x3F)) . chr(0x80 | ($code & 0x3F));
    }, $name);
}
