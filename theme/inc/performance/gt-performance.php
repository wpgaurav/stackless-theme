<?php
/**
 * GT Performance: one optimizer for each asset.
 *
 * GT Performance (gauravtiwari.org's performance plugin) trims unused CSS into its own artifacts and
 * defers or delays scripts. Its page buffer opens at template_redirect -9999 and the theme's at
 * PHP_INT_MAX, so the theme rewrites the page first and GT Performance works on the result. When a
 * theme option already handles something on this request, GT Performance is told to leave it alone,
 * so nothing is trimmed or delayed twice:
 *
 *   Unused CSS (theme)       GT Performance leaves the theme's, child theme's and Stackless Theme
 *                            Pro's stylesheets, the theme's cached files and the inline styles the
 *                            theme trims where they are. Everything else is still its to trim.
 *   Third-party scripts      GT Performance leaves the theme's and Pro's own scripts in place, and
 *   (theme)                  never delays what the theme deliberately keeps running: consent,
 *                            payment and captcha scripts and the "Never delay" list.
 *   Always keep these        The theme's list is passed to GT Performance's safelist too, so one
 *   classes                  field protects a class whichever plugin trims the CSS.
 *
 * Where a theme option is off, or the theme leaves a page whole (cart, checkout, account),
 * GT Performance handles the page as it would without the theme. Nothing here runs without it.
 *
 * @package Stackless_Theme
 */

defined('ABSPATH') || exit;

/** Whether GT Performance is active. */
function stackless_theme_gt_performance(): bool
{
    return defined('GTPERF_VERSION');
}

/** Whether the theme's Unused CSS trims this request. */
function stackless_theme_unused_css_active(): bool
{
    return !is_admin() && function_exists('stackless_theme_unused_css_mode')
        && stackless_theme_unused_css_mode() !== 'off' && !stackless_theme_unused_css_skipped()
        && !stackless_theme_performance_bypassed();
}

/** A URL without its scheme, for GT Performance's "fragment" matching. */
function stackless_theme_gt_fragment(string $url): string
{
    return (string) preg_replace('#^https?:#i', '', untrailingslashit($url)) . '/';
}

/** The URL fragments of the theme layer's files: theme, child theme, Stackless Theme Pro and uploads/stackless. */
function stackless_theme_gt_asset_fragments(): array
{
    $fragments = [];
    foreach (array_keys(stackless_theme_stylesheets_roots()) as $url) {
        $fragments[] = stackless_theme_gt_fragment((string) $url);
    }
    $uploads = wp_upload_dir(null, false);
    $fragments[] = stackless_theme_gt_fragment(trailingslashit((string) $uploads['baseurl']) . 'stackless');
    return array_values(array_unique($fragments));
}

add_filter('gt_performance_css_stylesheet_exclusions', 'stackless_theme_gt_css_exclusions', 20);
function stackless_theme_gt_css_exclusions($exclusions)
{
    if (!is_array($exclusions) || !stackless_theme_unused_css_active()) {
        return $exclusions;
    }
    return array_values(array_unique(array_merge($exclusions, stackless_theme_gt_asset_fragments(), [
        // Inline <style> ids the theme trims (its own handles, WordPress' global and block styles).
        'stackless-',
        'global-styles-inline-css',
        'core-block-supports',
        'classic-theme-styles-inline-css',
        'wp-block-',
    ])));
}

add_filter('gt_performance_javascript_exclusions', 'stackless_theme_gt_javascript_exclusions', 20);
function stackless_theme_gt_javascript_exclusions($exclusions)
{
    if (!is_array($exclusions) || is_admin() || !function_exists('stackless_theme_sanitize_delay_js')
        || stackless_theme_sanitize_delay_js(stackless_theme_option('stackless_perf_delay_js')) === 'off') {
        return $exclusions;
    }
    return array_values(array_unique(array_merge(
        $exclusions,
        stackless_theme_gt_asset_fragments(),
        array_map('strval', stackless_theme_delay_js_safe()),
        stackless_theme_delay_js_words('stackless_perf_delay_js_skip')
    )));
}

add_filter('gt_performance_css_safelist', 'stackless_theme_gt_css_safelist', 20);
function stackless_theme_gt_css_safelist($safelist)
{
    if (!is_array($safelist) || is_admin()) {
        return $safelist;
    }
    foreach (preg_split('/[\s,]+/', (string) stackless_theme_option('stackless_perf_unused_css_keep')) ?: [] as $name) {
        $name = trim((string) $name);
        if ($name === '') {
            continue;
        }
        $prefix = $name[0] === '#' ? '#' : '.';
        // GT Performance matches fragments of selectors: ".slider-" keeps every .slider-* rule.
        $safelist[] = $prefix . rtrim(ltrim($name, '.#'), '*');
    }
    return array_values(array_unique($safelist));
}
