<?php
/**
 * The finished page, before it leaves the server.
 *
 * Options that need the whole page (Remove unused CSS, Delay third-party scripts, Preload headers)
 * hook the stackless_theme_html filter. The page is buffered only when one of them does, and only
 * for a front-end HTML view: not feeds, embeds, REST, AJAX, cron, the Customizer preview, sitemaps
 * or robots.txt. A page cache that buffers earlier receives the finished page, so it caches the
 * result once instead of the theme redoing it on every view.
 *
 * If anything goes wrong while a filter runs, the page goes out as WordPress built it.
 *
 * @package Stackless_Theme
 */

defined('ABSPATH') || exit;

/** Whether this request gets the page-level options. Filter stackless_theme_html_buffer to opt out. */
function stackless_theme_html_buffer_wanted(): bool
{
    $method = isset($_SERVER['REQUEST_METHOD']) ? strtoupper((string) $_SERVER['REQUEST_METHOD']) : 'GET'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- compared only.
    $wanted = has_filter('stackless_theme_html')
        && in_array($method, ['GET', 'HEAD'], true)
        && !is_admin() && !wp_doing_ajax() && !wp_doing_cron() && !wp_is_serving_rest_request()
        && !is_feed() && !is_embed() && !is_robots() && !is_trackback() && !is_customize_preview()
        && !get_query_var('sitemap') && !get_query_var('sitemap-stylesheet')
        && !(defined('XMLRPC_REQUEST') && XMLRPC_REQUEST)
        && !stackless_theme_performance_bypassed();
    return (bool) apply_filters('stackless_theme_html_buffer', $wanted);
}

/** Last on template_redirect, after redirects and anything that sends its own response. */
add_action('template_redirect', 'stackless_theme_html_buffer_start', PHP_INT_MAX);
function stackless_theme_html_buffer_start(): void
{
    if (stackless_theme_html_buffer_wanted()) {
        ob_start('stackless_theme_html_buffer_end');
    }
}

/**
 * The buffer's handler. A mid-page flush only adds to what is held; the page is changed once, when
 * the buffer closes, so a filter always sees the whole document.
 */
function stackless_theme_html_buffer_end(string $chunk, int $phase): string
{
    static $held = '';
    if ($phase & PHP_OUTPUT_HANDLER_CLEAN) {
        $held = '';
        return '';
    }
    $held .= $chunk;
    if (!($phase & PHP_OUTPUT_HANDLER_FINAL)) {
        return '';
    }
    $html = $held;
    $held = '';
    if (stripos($html, '<html') === false || stripos($html, '</head>') === false || stripos($html, '</body>') === false) {
        return $html;
    }
    if (function_exists('http_response_code') && (int) http_response_code() >= 300 && (int) http_response_code() !== 404) {
        return $html;
    }
    foreach (headers_list() as $header) {
        if (stripos($header, 'content-type:') === 0 && stripos($header, 'text/html') === false) {
            return $html;
        }
    }
    try {
        /**
         * Filters the finished page before it is sent.
         *
         * @param string $html The whole document.
         */
        $out = apply_filters('stackless_theme_html', $html);
    } catch (Throwable $e) {
        return $html;
    }
    return is_string($out) && $out !== '' ? $out : $html;
}

/**
 * Views rendered for the Performance report's "before" column carry a short-lived token that turns
 * every Performance option off for that one request.
 */
function stackless_theme_performance_bypassed(): bool
{
    static $bypassed = null;
    if ($bypassed === null) {
        $token = isset($_GET['stackless-perf-off']) ? sanitize_key(wp_unslash($_GET['stackless-perf-off'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- checked against a stored token.
        $stored = (string) get_transient('stackless_theme_perf_report_token');
        $bypassed = $token !== '' && $stored !== '' && hash_equals($stored, $token);
    }
    return $bypassed;
}

add_filter('stackless_theme_option', static function ($value, string $key) {
    if (!stackless_theme_performance_bypassed()) {
        return $value;
    }
    // Compiled CSS is on by default, so its two options are named here to count as off.
    $off = ['stackless_header_lean_menus' => false, 'stackless_perf_block_css' => false, 'stackless_perf_stylesheets' => 'default'] + stackless_theme_performance_defaults();
    return array_key_exists($key, $off) ? $off[$key] : $value;
}, PHP_INT_MAX, 2);

/* ------------------------------------------------------------------ Shared helpers */

/**
 * The opening tags of an element in the page: [[full tag, [attribute => value]], ...]. Values are
 * decoded; attributes without a value are ''.
 */
function stackless_theme_html_tags(string $html, string $tag): array
{
    $found = [];
    if (preg_match_all('/<' . preg_quote($tag, '/') . '\b[^>]*>/i', $html, $matches)) {
        foreach ($matches[0] as $full) {
            $found[] = [$full, stackless_theme_html_attributes($full)];
        }
    }
    return $found;
}

/** The attributes of one opening tag, names lower-cased, values decoded. */
function stackless_theme_html_attributes(string $tag): array
{
    $attributes = [];
    if (preg_match_all('/([^\s=\/>"\']+)(?:\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>]+)))?/', (string) preg_replace('/^<[^\s>]+/', '', $tag), $matches, PREG_SET_ORDER)) {
        foreach ($matches as $match) {
            $value = $match[2] ?? '';
            if (($match[3] ?? '') !== '') {
                $value = $match[3];
            } elseif (($match[4] ?? '') !== '') {
                $value = $match[4];
            }
            $attributes[strtolower($match[1])] = html_entity_decode($value, ENT_QUOTES | ENT_HTML5);
        }
    }
    return $attributes;
}

/** The local file a URL on this site points at (any folder under ABSPATH), or ''. */
function stackless_theme_local_file(string $url, string $extension): string
{
    $url = html_entity_decode((string) strtok($url, '?#'), ENT_QUOTES | ENT_HTML5);
    if ($url === '') {
        return '';
    }
    if (strpos($url, '//') === 0) {
        $url = (is_ssl() ? 'https:' : 'http:') . $url;
    } elseif ($url[0] === '/') {
        $url = home_url($url);
    }
    $roots = [
        [content_url(), WP_CONTENT_DIR],
        [includes_url(), ABSPATH . WPINC],
        [site_url(), ABSPATH],
        [home_url(), ABSPATH],
    ];
    $plain = preg_replace('#^https?:#i', '', $url);
    foreach ($roots as [$base, $dir]) {
        $base = untrailingslashit((string) preg_replace('#^https?:#i', '', $base)) . '/';
        if (stripos((string) $plain, $base) !== 0) {
            continue;
        }
        $relative = wp_normalize_path(rawurldecode(substr((string) $plain, strlen($base))));
        // No way out of the folder: a symlinked theme or plugin still resolves, a ../ path does not.
        if ($relative === '' || preg_match('#(^|/)\.\.(/|$)#', $relative) || strpos($relative, "\0") !== false) {
            return '';
        }
        $path = trailingslashit(wp_normalize_path($dir)) . ltrim($relative, '/');
        return strtolower(pathinfo($path, PATHINFO_EXTENSION)) === $extension && is_file($path) && is_readable($path) ? $path : '';
    }
    return '';
}

/* ------------------------------------------------------------------ Preload headers */

/**
 * Preload headers (Performance > Send preload headers). The page's render-blocking stylesheets and
 * its preloaded fonts and images go out as a Link header too. Browsers start them before the HTML
 * is read, and CDNs that support 103 Early Hints (Cloudflare among them) remember the header and
 * send it ahead of the page on the next visit, while the server is still building it.
 */
add_action('wp', static function (): void {
    if (stackless_theme_performance('early_hints')) {
        add_filter('stackless_theme_html', 'stackless_theme_preload_headers', 900);
    }
});

function stackless_theme_preload_headers(string $html): string
{
    if (headers_sent()) {
        return $html;
    }
    $head = (string) substr($html, 0, (int) stripos($html, '</head>'));
    $head = (string) preg_replace('/<noscript\b[^>]*>.*?<\/noscript>/is', '', $head);
    $host = (string) wp_parse_url(home_url(), PHP_URL_HOST);
    $links = [];
    foreach (stackless_theme_html_tags($head, 'link') as [, $a]) {
        $rel = strtolower(trim($a['rel'] ?? ''));
        $href = trim($a['href'] ?? '');
        if ($href === '' || isset($a['disabled'])) {
            continue;
        }
        $href_host = (string) wp_parse_url($href, PHP_URL_HOST);
        if ($href_host !== '' && strcasecmp($href_host, $host) !== 0) {
            continue;
        }
        $raw_path = (string) wp_parse_url($href, PHP_URL_PATH);
        $raw_query = (string) wp_parse_url($href, PHP_URL_QUERY);
        $path = str_replace(["\r", "\n", '<', '>', ';', '"'], '', $raw_path . ($raw_query !== '' ? '?' . $raw_query : ''));
        if ($path === '' || $path[0] !== '/') {
            continue;
        }
        $as = strtolower(trim($a['as'] ?? ''));
        if ($rel === 'stylesheet' && in_array(strtolower(trim($a['media'] ?? 'all')), ['', 'all', 'screen'], true)) {
            $links[] = '<' . $path . '>; rel=preload; as=style';
        } elseif ($rel === 'preload' && in_array($as, ['font', 'image', 'style', 'script'], true)) {
            $entry = '<' . $path . '>; rel=preload; as=' . $as;
            if (!empty($a['type'])) {
                $type = str_replace(["\r", "\n", '<', '>', ';', '"'], '', trim((string) $a['type']));
                if ($type !== '') {
                    $entry .= '; type="' . $type . '"';
                }
            }
            if (isset($a['crossorigin']) || $as === 'font') {
                $entry .= '; crossorigin';
            }
            if (!empty($a['fetchpriority'])) {
                $priority = sanitize_key((string) $a['fetchpriority']);
                if ($priority !== '') {
                    $entry .= '; fetchpriority=' . $priority;
                }
            }
            $links[] = $entry;
        }
    }
    $links = array_slice(array_values(array_unique($links)), 0, (int) apply_filters('stackless_theme_preload_headers_limit', 8));
    $links = array_values(array_filter(array_map(static function ($entry): string {
        return str_replace(["\r", "\n"], '', (string) $entry);
    }, (array) apply_filters('stackless_theme_preload_headers', $links))));
    if ($links) {
        header('Link: ' . implode(', ', $links), false);
    }
    return $html;
}
