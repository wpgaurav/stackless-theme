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
    if (stackless_theme_unused_css_mode() !== 'off') {
        add_filter('stackless_theme_html', 'stackless_theme_unused_css', 200);
    }
});

/* ------------------------------------------------------------------ The page */

/** Rewrites the page's stylesheets to the rules it can use. */
function stackless_theme_unused_css(string $html): string
{
    $mode = stackless_theme_unused_css_mode();
    $used = stackless_theme_unused_css_used($html);

    // Linked stylesheets anywhere in the page (block styles can print in the footer).
    $html = (string) preg_replace_callback('/<link\b[^>]*>/i', static function (array $m) use ($mode, $used): string {
        $a = stackless_theme_html_attributes($m[0]);
        if (strtolower(trim($a['rel'] ?? '')) !== 'stylesheet' || empty($a['href'])) {
            return $m[0];
        }
        $id = (string) ($a['id'] ?? '');
        $path = stackless_theme_unused_css_file((string) $a['href']);
        if ($path === '' || !apply_filters('stackless_theme_unused_css_handle', true, $id, 'link')) {
            return $m[0];
        }
        $media = strtolower(trim((string) ($a['media'] ?? 'all')));
        $css = stackless_theme_unused_css_prune_file($path, (string) $a['href'], $used);
        if ($css === null) {
            return $m[0];
        }
        if (trim($css) === '' && !isset($a['onload'])) {
            return ''; // Nothing on this page uses it.
        }
        if ($mode === 'inline' && in_array($media, ['', 'all'], true) && !isset($a['onload'])) {
            return '<style' . ($id !== '' ? ' id="' . esc_attr($id) . '"' : '') . ' data-stackless-trimmed>' . $css . '</style>';
        }
        $url = stackless_theme_stylesheets_write('trim-' . substr(md5($path . '|' . $css), 0, 16), static function () use ($css): string {
            return $css;
        });
        if ($url === '') {
            return $m[0];
        }
        return (string) preg_replace('/\shref\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', ' href="' . esc_url($url) . '"', $m[0], 1);
    }, $html);

    // Inline style blocks of the theme layer and of WordPress' global and block styles.
    $html = (string) preg_replace_callback('/<style\b([^>]*)>(.*?)<\/style>/is', static function (array $m) use ($used): string {
        $a = stackless_theme_html_attributes('<style ' . $m[1] . '>');
        $id = (string) ($a['id'] ?? '');
        if (isset($a['data-stackless-trimmed']) || !preg_match('/^(stackless-[\w-]+|global-styles|wp-block-[\w-]+|core-block-supports(-[\w-]+)?|classic-theme-styles)-inline-css$/', $id)) {
            return $m[0];
        }
        if (!apply_filters('stackless_theme_unused_css_handle', true, $id, 'inline')) {
            return $m[0];
        }
        $css = stackless_theme_unused_css_prune($m[2], $used);
        return trim($css) === '' ? '' : '<style' . $m[1] . '>' . $css . '</style>';
    }, $html);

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
    foreach ((array) apply_filters('stackless_theme_unused_css_safelist', ['js', 'no-js', 'admin-bar', 'is-dark', 'is-light', 'stackless-dark', 'screen-reader-text']) as $name) {
        $words[(string) $name] = true;
    }
    $used['class'] += $words;
    $used['id'] += $words;
    return $used;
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
    $key = 'stackless_theme_trim_' . md5($source . wp_json_encode($relevant));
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
            if (!isset($used[$kind][$name])) {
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
        return ctype_xdigit($hex) ? (string) mb_chr((int) hexdec($hex), 'UTF-8') : $m[1];
    }, $name);
}
