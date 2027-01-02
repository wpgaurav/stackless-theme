<?php
/**
 * Theme stylesheets compiled into files: Customize > Stackless Theme > Performance > Theme stylesheets.
 *
 *   bundle   (default) Each run of theme stylesheets that print one after another, inline CSS and
 *            the Customizer's design CSS included, becomes one file: usually a single
 *            render-blocking request for the whole theme layer.
 *   files    The inline CSS moves into files: a stylesheet's inline additions join its own file, and
 *            each run of inline-only styles becomes one file. Pages carry no theme CSS in their HTML,
 *            so browsers cache all of it between pages.
 *   default  WordPress prints each stylesheet as it was queued, small ones and generated CSS inline.
 *
 * Compiled on save: the first view of each kind of page builds its file and notes what went into it
 * (stackless_theme_stylesheets_remember). Saving the Customizer, or anything else that changes a
 * theme setting, then writes the new version of each of those files in the same request, so no
 * visitor waits for one. A file the save could not foresee (a new kind of page, an updated theme, a
 * plugin's changed inline CSS) is still built on its first view.
 *
 * "Theme stylesheets" are the ones the theme, a child theme and Stackless Theme Pro queue in the
 * head. Anything else (WordPress' global styles, other plugins) ends a run and prints where it did,
 * so the cascade does not change: every rule keeps its position relative to every other rule. The
 * Stackless block stylesheets stay out, since they differ from page to page (see
 * inc/blocks/compiled-css.php). Files live in uploads/stackless/css, named by a hash of what went
 * into them, so an edited stylesheet or a changed setting gets a new file and old pages keep theirs.
 * A file no page has used for stackless_theme_css_cache_ttl() (30 days) goes in a daily prune.
 *
 * Front end only; the Customizer preview keeps the separate stylesheets so its live changes show.
 *
 * Filters: stackless_theme_stylesheets_mode, stackless_theme_stylesheets_in_scope (bool, handle).
 *
 * @package Stackless_Theme
 */

defined('ABSPATH') || exit;

/** 'default', 'files' or 'bundle'. */
function stackless_theme_sanitize_stylesheets($value): string
{
    return in_array($value, ['default', 'files', 'bundle'], true) ? $value : 'bundle';
}

/** The mode the site is set to, whatever this request is. */
function stackless_theme_stylesheets_setting(): string
{
    if (is_rtl() || !function_exists('stackless_theme_css_cache_usable') || !stackless_theme_css_cache_usable()) {
        return 'default';
    }
    $mode = function_exists('stackless_theme_option') ? stackless_theme_option('stackless_perf_stylesheets') : 'default';
    return stackless_theme_sanitize_stylesheets(apply_filters('stackless_theme_stylesheets_mode', $mode));
}

/** The mode in effect on this request. */
function stackless_theme_stylesheets_mode(): string
{
    if (is_admin() || is_customize_preview() || wp_doing_ajax() || (defined('REST_REQUEST') && REST_REQUEST)) {
        return 'default';
    }
    return stackless_theme_stylesheets_setting();
}

/** Where the cached files live: [directory, URL]. */
function stackless_theme_stylesheets_location(): array
{
    $uploads = wp_upload_dir(null, false);
    return [trailingslashit($uploads['basedir']) . 'stackless/css', trailingslashit($uploads['baseurl']) . 'stackless/css'];
}

/** URL prefix => directory for the places theme stylesheets come from. */
function stackless_theme_stylesheets_roots(): array
{
    $roots = [
        untrailingslashit(get_template_directory_uri()) . '/' => trailingslashit(get_template_directory()),
        untrailingslashit(get_stylesheet_directory_uri()) . '/' => trailingslashit(get_stylesheet_directory()),
    ];
    if (defined('STACKLESS_PRO_FILE')) {
        $roots[trailingslashit(plugin_dir_url(STACKLESS_PRO_FILE))] = trailingslashit(plugin_dir_path(STACKLESS_PRO_FILE));
    } elseif (defined('WP_PLUGIN_DIR') && is_dir(WP_PLUGIN_DIR . '/stackless-theme-pro')) {
        $roots[trailingslashit(plugins_url('stackless-theme-pro'))] = trailingslashit(WP_PLUGIN_DIR . '/stackless-theme-pro');
    }
    return $roots;
}

/** The local file a stylesheet URL points at, or '' when it is not under a theme root. */
function stackless_theme_stylesheets_file(string $src): string
{
    $src = (string) strtok($src, '?');
    if (strpos($src, '//') === 0) {
        $src = (is_ssl() ? 'https:' : 'http:') . $src;
    }
    foreach (stackless_theme_stylesheets_roots() as $url => $dir) {
        $plain = preg_replace('#^https?:#', '', $url);
        $candidate = preg_replace('#^https?:#', '', $src);
        if (strpos($candidate, (string) $plain) === 0) {
            $path = realpath($dir . substr($candidate, strlen((string) $plain)));
            $root = realpath($dir);
            if ($path !== false && $root !== false && strpos($path, $root . DIRECTORY_SEPARATOR) === 0 && substr($path, -4) === '.css' && is_readable($path)) {
                return $path;
            }
            return '';
        }
    }
    return '';
}

/**
 * Whether a queued handle belongs to the theme layer and can move into a cached file: its file is
 * under a theme root (or it has none and only inline CSS), it prints for all media, without
 * conditional comments or alternate titles, and its inline CSS has no relative URLs.
 */
function stackless_theme_stylesheets_in_scope(string $handle, WP_Styles $styles): bool
{
    $style = $styles->registered[$handle] ?? null;
    if (!$style || strpos($handle, 'stackless-block') === 0 || strpos($handle, 'stackless-core-') === 0) {
        return false;
    }
    $extra = (array) $style->extra;
    if (!empty($extra['conditional']) || !empty($extra['alt']) || !empty($extra['title'])) {
        return false;
    }
    $media = (string) ($style->args ?? 'all');
    if ($media !== '' && $media !== 'all') {
        return false;
    }
    $inline = implode("\n", array_merge((array) ($extra['before'] ?? []), (array) ($extra['after'] ?? [])));
    // A relative url() in inline CSS resolves against the page, so it cannot move to another folder.
    if ($inline !== '' && preg_match('/url\(\s*+(?:[\'"]\s*+)?+(?![\'"]|data:|https?:|\/|#)/i', $inline)) {
        return false;
    }
    if ($style->src) {
        $ours = stackless_theme_stylesheets_file((string) $style->src) !== '';
    } else {
        // A file-less handle: the theme's or Pro's own name, or a file WordPress inlined from a theme root.
        $path = (string) ($extra['path'] ?? '');
        $ours = strpos($handle, 'stackless-') === 0 || strpos($handle, 'stackless_') === 0
            || ($path !== '' && array_filter(stackless_theme_stylesheets_roots(), static function (string $dir) use ($path): bool {
                return strpos(wp_normalize_path($path), wp_normalize_path($dir)) === 0;
            }));
    }
    return (bool) apply_filters('stackless_theme_stylesheets_in_scope', $ours, $handle);
}

/** A stylesheet's CSS with its relative URLs made absolute, so it works from the uploads folder. */
function stackless_theme_stylesheets_read(string $path, string $src): string
{
    // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- a local theme file.
    $css = (string) file_get_contents($path);
    $base = (string) strtok($src, '?');
    if (function_exists('_wp_normalize_relative_css_links')) {
        return _wp_normalize_relative_css_links($css, $base);
    }
    return (string) preg_replace_callback('/url\(\s*([\'"]?)(?![\'"]|data:|https?:|\/|#)([^\'")]+)\1\s*\)/i', static function (array $m) use ($base): string {
        return 'url(' . $m[1] . trailingslashit(dirname($base)) . $m[2] . $m[1] . ')';
    }, $css);
}

/** A handle's inline CSS (before and after), as WordPress would print it. */
function stackless_theme_stylesheets_inline(_WP_Dependency $style, string $where): string
{
    $parts = array_filter((array) ($style->extra[$where] ?? []), static function ($part): bool {
        return is_string($part) && trim($part) !== '';
    });
    return $parts ? implode("\n", $parts) : '';
}

/** Writes $css to a cached file named $key and returns its URL, or '' when it cannot be written. */
function stackless_theme_stylesheets_write(string $key, callable $build): string
{
    [$dir, $url] = stackless_theme_stylesheets_location();
    $name = $key . '.css';
    $path = $dir . '/' . $name;
    if (is_file($path)) {
        stackless_theme_css_cache_touch($path);
    } else {
        $css = (string) $build();
        if ($css === '' || !wp_mkdir_p($dir) || !is_writable($dir)) {
            return '';
        }
        $temp = $path . '.' . wp_generate_password(6, false) . '.tmp';
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- a plain cache file.
        if (file_put_contents($temp, $css) === false || !rename($temp, $path)) {
            wp_delete_file($temp);
            return '';
        }
    }
    stackless_theme_css_cache_prune($dir);
    return $url . '/' . $name;
}

/** A group of handles as plain data, in print order: [handle, file URL or '', CSS before, CSS after]. */
function stackless_theme_stylesheets_parts(array $handles, WP_Styles $styles): array
{
    return array_map(static function (string $handle) use ($styles): array {
        $style = $styles->registered[$handle];
        return [$handle, $style->src ? (string) $style->src : '', stackless_theme_stylesheets_inline($style, 'before'), stackless_theme_stylesheets_inline($style, 'after')];
    }, $handles);
}

/**
 * The cache key of a group: its files' paths, sizes and modified times, and a hash of its inline
 * CSS. No file is read unless the key is new.
 */
function stackless_theme_stylesheets_key(array $parts, string $mode): string
{
    $key = [$mode, STACKLESS_THEME_VERSION, 2];
    foreach ($parts as [$handle, $src, $before, $after]) {
        $path = $src !== '' ? stackless_theme_stylesheets_file($src) : '';
        $key[] = $handle . ':' . $path . ':' . ($path !== '' ? (int) filesize($path) . '.' . (int) filemtime($path) : '')
            . ':' . md5($before . "\0" . $after);
    }
    return substr(md5(implode('|', $key)), 0, 16);
}

/** The CSS of a group in print order: each part's before, file and after. */
function stackless_theme_stylesheets_css(array $parts): string
{
    $css = '';
    foreach ($parts as [, $src, $before, $after]) {
        $chunks = [$before];
        if ($src !== '') {
            $path = stackless_theme_stylesheets_file($src);
            $chunks[] = $path !== '' ? stackless_theme_stylesheets_read($path, $src) : '';
        }
        $chunks[] = $after;
        // A @charset rule is only valid at the very start of a file, so joined files drop theirs.
        $chunks = array_filter(array_map(static function (string $chunk): string {
            return trim((string) preg_replace('/@charset\s+["\'][^"\']*["\']\s*;/i', '', $chunk));
        }, $chunks), 'strlen');
        if ($chunks) {
            $css .= implode("\n", $chunks) . "\n";
        }
    }
    return $css;
}

/** Points the first handle of a group at its cached file and marks the rest as printed. */
function stackless_theme_stylesheets_apply(array $group, string $url, WP_Styles $styles): void
{
    $first = $styles->registered[$group[0]];
    $first->src = $url;
    $first->ver = null;
    unset($first->extra['before'], $first->extra['after'], $first->extra['path']);
    foreach (array_slice($group, 1) as $handle) {
        if (!in_array($handle, $styles->done, true)) {
            $styles->done[] = $handle;
        }
    }
}

/**
 * Queues the head's stylesheets in the order they were going to print, compiled files included.
 * WordPress works the order out from who needs whom, and skips a printed handle without looking at
 * what it needs, so a group that some plugin's stylesheet pulled in early would otherwise print
 * where its first handle was queued. $order is the plain order; groups are collapsed onto their
 * first handle by being marked as printed.
 */
function stackless_theme_stylesheets_keep_order(array $order, WP_Styles $styles): void
{
    $styles->queue = array_values(array_unique(array_merge(array_diff($order, $styles->done), $styles->queue)));
}

/**
 * Rewrites the head's stylesheet queue just before it prints (wp_print_styles runs at wp_head 8,
 * after WordPress has inlined the small files at wp_head 1).
 */
add_action('wp_print_styles', 'stackless_theme_stylesheets_rewrite', PHP_INT_MAX);
function stackless_theme_stylesheets_rewrite(): void
{
    if (did_action('wp_head') === 0 || doing_action('wp_footer') || did_action('wp_footer')) {
        return;
    }
    $mode = stackless_theme_stylesheets_mode();
    if ($mode === 'default') {
        return;
    }
    $styles = wp_styles();

    // The order WordPress is about to print in, worked out on a copy so its own pass is untouched.
    $copy = clone $styles;
    $copy->to_do = [];
    $copy->all_deps($copy->queue);
    $order = array_values(array_diff($copy->to_do, $styles->done));

    // Runs of consecutive theme-layer handles.
    $runs = [];
    $run = [];
    foreach ($order as $handle) {
        if (stackless_theme_stylesheets_in_scope((string) $handle, $styles)) {
            $run[] = (string) $handle;
            continue;
        }
        if ($run) {
            $runs[] = $run;
        }
        $run = [];
    }
    if ($run) {
        $runs[] = $run;
    }

    foreach ($runs as $run) {
        // Split each run into the groups this mode turns into one file.
        $groups = [];
        if ($mode === 'bundle') {
            $groups[] = $run;
        } else {
            $inline = [];
            foreach ($run as $handle) {
                $style = $styles->registered[$handle];
                if ($style->src) {
                    if ($inline) {
                        $groups[] = $inline;
                        $inline = [];
                    }
                    // A file with inline additions becomes one file; a plain file stays as it is.
                    if (stackless_theme_stylesheets_inline($style, 'before') !== '' || stackless_theme_stylesheets_inline($style, 'after') !== '') {
                        $groups[] = [$handle];
                    }
                } elseif (stackless_theme_stylesheets_inline($style, 'before') !== '' || stackless_theme_stylesheets_inline($style, 'after') !== '') {
                    $inline[] = $handle;
                }
            }
            if ($inline) {
                $groups[] = $inline;
            }
        }

        foreach ($groups as $group) {
            $first = $styles->registered[$group[0]];
            // One plain file on its own gains nothing from a copy.
            if (count($group) === 1 && $first->src && stackless_theme_stylesheets_inline($first, 'before') === '' && stackless_theme_stylesheets_inline($first, 'after') === '') {
                continue;
            }
            $parts = stackless_theme_stylesheets_parts($group, $styles);
            $url = stackless_theme_stylesheets_write(stackless_theme_stylesheets_key($parts, $mode), static function () use ($parts, $mode): string {
                stackless_theme_stylesheets_remember($parts, $mode);
                return stackless_theme_stylesheets_css($parts);
            });
            if ($url !== '') {
                stackless_theme_stylesheets_apply($group, $url, $styles);
            }
        }
    }
    stackless_theme_stylesheets_keep_order($order, $styles);
}

/* ------------------------------------------------------------------ Compiled on save */

/** What went into the compiled files, newest first: id => [mode, parts]. Read only when a file is built or settings are saved. */
const STACKLESS_THEME_STYLESHEETS_OPTION = 'stackless_theme_compiled_css';

/** Stands in for the Customizer's design CSS in a remembered group. */
const STACKLESS_THEME_STYLESHEETS_DESIGN = '/*stackless-design*/';

/**
 * Notes the parts of a group that carries the design CSS, with a marker where that CSS sits, so a
 * save can write its next version. Keeps the 20 newest groups.
 */
function stackless_theme_stylesheets_remember(array $parts, string $mode): void
{
    $base = array_search('stackless-theme-base', array_column($parts, 0), true);
    if ($base === false) {
        return;
    }
    $design = stackless_theme_design_css_parts()[1];
    if ($design === '') {
        // Nothing customized yet: the design CSS will be the first thing after base.css.
        $parts[$base][3] = STACKLESS_THEME_STYLESHEETS_DESIGN . ($parts[$base][3] !== '' ? "\n" . $parts[$base][3] : '');
    } elseif (strpos($parts[$base][3], $design) !== false) {
        $parts[$base][3] = str_replace($design, STACKLESS_THEME_STYLESHEETS_DESIGN, $parts[$base][3]);
    } else {
        return;
    }
    $groups = (array) get_option(STACKLESS_THEME_STYLESHEETS_OPTION, []);
    $id = md5($mode . wp_json_encode($parts));
    if (array_key_first($groups) === $id) {
        return;
    }
    unset($groups[$id]);
    update_option(STACKLESS_THEME_STYLESHEETS_OPTION, array_slice([$id => [$mode, $parts]] + $groups, 0, 20, true), false);
}

/** Writes each remembered group's file for the settings as they are now. Returns how many files are ready. */
function stackless_theme_stylesheets_compile(): int
{
    $mode = stackless_theme_stylesheets_setting();
    if ($mode === 'default') {
        return 0;
    }
    // A Customizer save counts as a preview, where the design CSS leaves out what the preview draws
    // itself. The settings are saved by now, so the Customizer steps aside while the CSS is built.
    $customizer = $GLOBALS['wp_customize'] ?? null;
    $GLOBALS['wp_customize'] = null; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- put back below.
    $GLOBALS['stackless_theme_compiling'] = true;
    try {
        $design = stackless_theme_design_css_parts()[1];
    } finally {
        unset($GLOBALS['stackless_theme_compiling']);
        $GLOBALS['wp_customize'] = $customizer; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
    }
    $ready = 0;
    foreach ((array) get_option(STACKLESS_THEME_STYLESHEETS_OPTION, []) as $group) {
        if (!is_array($group) || ($group[0] ?? '') !== $mode || !is_array($group[1] ?? null)) {
            continue;
        }
        $parts = array_map(static function (array $part) use ($design): array {
            // An empty design CSS leaves no blank line behind, as WordPress would not print one.
            $part[3] = $design !== ''
                ? str_replace(STACKLESS_THEME_STYLESHEETS_DESIGN, $design, $part[3])
                : trim(str_replace([STACKLESS_THEME_STYLESHEETS_DESIGN . "\n", STACKLESS_THEME_STYLESHEETS_DESIGN], '', $part[3]), "\n");
            return $part;
        }, $group[1]);
        foreach ($parts as [, $src]) {
            if ($src !== '' && stackless_theme_stylesheets_file($src) === '') {
                continue 2; // A stylesheet that is gone since.
            }
        }
        $url = stackless_theme_stylesheets_write(stackless_theme_stylesheets_key($parts, $mode), static function () use ($parts): string {
            return stackless_theme_stylesheets_css($parts);
        });
        $ready += $url !== '' ? 1 : 0;
    }
    return $ready;
}

/**
 * Any change to the theme's settings compiles once, as the request ends: a Customizer save, the
 * settings import, a restored backup, WP-CLI or a plugin's set_theme_mod().
 */
add_action('after_setup_theme', static function (): void {
    $option = 'theme_mods_' . get_option('stylesheet');
    foreach (['update_option_', 'add_option_'] as $hook) {
        add_action($hook . $option, 'stackless_theme_stylesheets_compile_later', 10, 0);
    }
});
function stackless_theme_stylesheets_compile_later(): void
{
    if (!has_action('shutdown', 'stackless_theme_stylesheets_compile')) {
        add_action('shutdown', 'stackless_theme_stylesheets_compile', 5);
    }
}
