<?php
/**
 * Theme stylesheets as cached files: Customize > Stackless Theme > Performance > Theme stylesheets.
 *
 *   default  WordPress prints each stylesheet as it was queued, small ones and generated CSS inline.
 *   files    The inline CSS moves into cached files: a stylesheet's inline additions join its own
 *            file, and each run of inline-only styles becomes one file. Pages carry no theme CSS
 *            in their HTML, so browsers cache all of it between pages.
 *   bundle   Each run of theme stylesheets that print one after another, inline CSS included, becomes
 *            one cached file: usually a single render-blocking request for the whole theme layer.
 *
 * "Theme stylesheets" are the ones the theme, a child theme and Stackless Theme Pro queue in the
 * head. Anything else (WordPress' global styles, other plugins) ends a run and prints where it did,
 * so the cascade does not change: every rule keeps its position relative to every other rule. The
 * Stackless block stylesheets stay out, since they differ from page to page (see
 * inc/blocks/compiled-css.php). Files live in uploads/stackless/css, named by a hash of what went
 * into them, so an edited stylesheet or a changed setting gets a new file and old pages keep theirs.
 *
 * Front end only; the Customizer preview keeps the separate stylesheets so its live changes show.
 *
 * Filters: stackless_theme_stylesheets_mode, stackless_theme_stylesheets_in_scope (bool, handle).
 *
 * @package Stackless_Theme
 */

defined('ABSPATH') || exit;

/** Keep at most this many cached files; the oldest go first. */
const STACKLESS_THEME_STYLESHEETS_KEEP = 300;

/** 'default', 'files' or 'bundle'. */
function stackless_theme_sanitize_stylesheets($value): string
{
    return in_array($value, ['default', 'files', 'bundle'], true) ? $value : 'default';
}

/** The mode in effect on this request. */
function stackless_theme_stylesheets_mode(): string
{
    if (is_admin() || is_customize_preview() || is_rtl() || wp_doing_ajax() || (defined('REST_REQUEST') && REST_REQUEST)) {
        return 'default';
    }
    $mode = function_exists('stackless_theme_option') ? stackless_theme_option('stackless_perf_stylesheets') : 'default';
    return stackless_theme_sanitize_stylesheets(apply_filters('stackless_theme_stylesheets_mode', $mode));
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
    if (!is_file($path)) {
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
        stackless_theme_stylesheets_prune($dir, $name);
    }
    return $url . '/' . $name;
}

/** Keeps the folder to STACKLESS_THEME_STYLESHEETS_KEEP files, oldest out first. */
function stackless_theme_stylesheets_prune(string $dir, string $keep): void
{
    $files = (array) glob($dir . '/*.css');
    if (count($files) <= STACKLESS_THEME_STYLESHEETS_KEEP) {
        return;
    }
    usort($files, static function ($a, $b): int {
        return (int) @filemtime((string) $a) <=> (int) @filemtime((string) $b);
    });
    foreach (array_slice($files, 0, count($files) - STACKLESS_THEME_STYLESHEETS_KEEP) as $file) {
        if (basename((string) $file) !== $keep) {
            wp_delete_file((string) $file);
        }
    }
}

/**
 * The cache key of a group of handles: their files' paths, sizes and modified times, and a hash of
 * their inline CSS. No file is read unless the key is new.
 */
function stackless_theme_stylesheets_key(array $handles, WP_Styles $styles, string $mode): string
{
    $parts = [$mode, STACKLESS_THEME_VERSION, 1];
    foreach ($handles as $handle) {
        $style = $styles->registered[$handle];
        $path = $style->src ? stackless_theme_stylesheets_file((string) $style->src) : '';
        $parts[] = $handle . ':' . $path . ':' . ($path !== '' ? (int) filesize($path) . '.' . (int) filemtime($path) : '')
            . ':' . md5(stackless_theme_stylesheets_inline($style, 'before') . "\0" . stackless_theme_stylesheets_inline($style, 'after'));
    }
    return substr(md5(implode('|', $parts)), 0, 16);
}

/** The CSS of a group of handles in print order: each one's before, file and after. */
function stackless_theme_stylesheets_css(array $handles, WP_Styles $styles): string
{
    $css = '';
    foreach ($handles as $handle) {
        $style = $styles->registered[$handle];
        $chunks = [stackless_theme_stylesheets_inline($style, 'before')];
        if ($style->src) {
            $path = stackless_theme_stylesheets_file((string) $style->src);
            $chunks[] = $path !== '' ? stackless_theme_stylesheets_read($path, (string) $style->src) : '';
        }
        $chunks[] = stackless_theme_stylesheets_inline($style, 'after');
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
            $key = stackless_theme_stylesheets_key($group, $styles, $mode);
            $url = stackless_theme_stylesheets_write($key, static function () use ($group, $styles): string {
                return stackless_theme_stylesheets_css($group, $styles);
            });
            if ($url !== '') {
                stackless_theme_stylesheets_apply($group, $url, $styles);
            }
        }
    }
}

/** Turning the setting back to default removes the cached files. */
add_action('customize_save_after', static function (): void {
    if (stackless_theme_sanitize_stylesheets(function_exists('stackless_theme_option') ? stackless_theme_option('stackless_perf_stylesheets') : 'default') !== 'default') {
        return;
    }
    [$dir] = stackless_theme_stylesheets_location();
    foreach ((array) glob($dir . '/*.css') as $file) {
        wp_delete_file((string) $file);
    }
});
