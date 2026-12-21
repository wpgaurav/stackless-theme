<?php
/**
 * Performance report on Appearance > Stackless: what a visitor downloads on a few typical pages,
 * with every Performance option off (WordPress and the theme as they ship) and as the site is set
 * up now. The site fetches its own pages as a signed-out visitor would; the "before" requests carry
 * a token, valid for a few minutes, that turns the theme's Performance options off for them alone.
 * Stackless Theme Pro's own options stay as they are in both columns.
 *
 * Sizes are as sent (before compression) and gzipped, so they compare whatever the server does.
 *
 * @package Stackless_Theme
 */

defined('ABSPATH') || exit;

const STACKLESS_THEME_PERF_REPORT_OPTION = 'stackless_theme_perf_report';

add_action('admin_post_stackless_perf_report', 'stackless_theme_perf_report_action');
function stackless_theme_perf_report_action(): void
{
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('You are not allowed to do that.', 'stackless-theme'), 403);
    }
    check_admin_referer('stackless_perf_report');
    if (function_exists('set_time_limit')) {
        @set_time_limit(120); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- best effort.
    }
    $report = stackless_theme_perf_report_run();
    update_option(STACKLESS_THEME_PERF_REPORT_OPTION, $report, false);
    wp_safe_redirect(stackless_theme_tools_url(['notice' => $report['pages'] ? 'measured' : 'measure-failed']) . '#stackless-performance-title');
    exit;
}

/** The pages measured: the front page, the newest post, a page, and the posts archive. */
function stackless_theme_perf_report_urls(): array
{
    $urls = [__('Front page', 'stackless-theme') => home_url('/')];
    $post = get_posts(['numberposts' => 1, 'post_type' => 'post', 'post_status' => 'publish', 'has_password' => false, 'fields' => 'ids']);
    if ($post) {
        $urls[__('Newest post', 'stackless-theme')] = get_permalink((int) $post[0]);
    }
    $page = get_posts(['numberposts' => 1, 'post_type' => 'page', 'post_status' => 'publish', 'has_password' => false, 'fields' => 'ids', 'exclude' => array_filter([(int) get_option('page_on_front'), (int) get_option('page_for_posts')]), 'orderby' => 'menu_order', 'order' => 'ASC']);
    if ($page) {
        $urls[__('A page', 'stackless-theme')] = get_permalink((int) $page[0]);
    }
    if ((int) get_option('page_for_posts')) {
        $urls[__('Blog', 'stackless-theme')] = get_permalink((int) get_option('page_for_posts'));
    }
    return (array) apply_filters('stackless_theme_perf_report_urls', array_filter($urls));
}

/** Measures every page twice. */
function stackless_theme_perf_report_run(): array
{
    $token = wp_generate_password(20, false);
    set_transient('stackless_theme_perf_report_token', strtolower($token), 10 * MINUTE_IN_SECONDS);
    $assets = [];
    $pages = [];
    foreach (stackless_theme_perf_report_urls() as $label => $url) {
        $before = stackless_theme_perf_report_measure(add_query_arg('stackless-perf-off', strtolower($token), $url), $assets);
        $after = stackless_theme_perf_report_measure(add_query_arg('stackless-perf-fresh', wp_generate_password(6, false, false), $url), $assets);
        if ($before && $after) {
            $pages[] = ['label' => $label, 'url' => $url, 'before' => $before, 'after' => $after];
        }
    }
    delete_transient('stackless_theme_perf_report_token');
    return ['time' => time(), 'pages' => $pages];
}

/** A GET of this site, as a signed-out visitor. */
function stackless_theme_perf_report_get(string $url): ?string
{
    $response = wp_remote_get($url, [
        'timeout' => 20,
        'redirection' => 3,
        'sslverify' => (bool) apply_filters('https_local_ssl_verify', false),
        'headers' => ['Cache-Control' => 'no-cache', 'Accept' => 'text/html,*/*'],
        'user-agent' => 'Mozilla/5.0 (compatible; Stackless performance report)',
    ]);
    if (is_wp_error($response) || (int) wp_remote_retrieve_response_code($response) !== 200) {
        return null;
    }
    return (string) wp_remote_retrieve_body($response);
}

/**
 * One page's numbers: html, css and js bytes (as sent and gzipped), the requests it makes for
 * stylesheets, scripts and images, and how many of them hold up the first paint.
 */
function stackless_theme_perf_report_measure(string $url, array &$assets): ?array
{
    $html = stackless_theme_perf_report_get($url);
    if ($html === null || stripos($html, '</html>') === false) {
        return null;
    }
    $host = strtolower((string) wp_parse_url(home_url(), PHP_URL_HOST));
    $size = static function (string $text): array {
        return [strlen($text), function_exists('gzencode') ? strlen((string) gzencode($text, 6)) : strlen($text)];
    };
    $add = static function (array $a, array $b): array {
        return [$a[0] + $b[0], $a[1] + $b[1]];
    };
    $fetch = static function (string $src) use (&$assets, $size, $host): array {
        $src = html_entity_decode($src, ENT_QUOTES | ENT_HTML5);
        if (strpos($src, '//') === 0) {
            $src = (is_ssl() ? 'https:' : 'http:') . $src;
        } elseif ($src !== '' && $src[0] === '/') {
            // Root-relative: resolve against scheme and host only, so subfolder installs don't double the path.
            $home = wp_parse_url(home_url());
            $src = ($home['scheme'] ?? 'https') . '://' . ($home['host'] ?? '') . (isset($home['port']) ? ':' . $home['port'] : '') . $src;
        }
        if (!isset($assets[$src])) {
            $assets[$src] = [0, 0];
            // Third-party files are counted as requests, not fetched.
            if (strtolower((string) wp_parse_url($src, PHP_URL_HOST)) === $host && count($assets) < 120) {
                $body = stackless_theme_perf_report_get($src);
                $assets[$src] = $body === null ? [0, 0] : $size($body);
            }
        }
        return $assets[$src];
    };

    $clean_html = (string) preg_replace('/<noscript\b[^>]*>.*?<\/noscript>/is', '', $html);
    $head_end = stripos($clean_html, '</head>');
    $head = $head_end === false ? '' : substr($clean_html, 0, $head_end);
    $css = [0, 0];
    $js = [0, 0];
    $requests = 0;
    $blocking = 0;

    if (preg_match_all('/<style\b[^>]*>(.*?)<\/style>/is', $clean_html, $styles)) {
        foreach ($styles[1] as $style) {
            $css = $add($css, $size($style));
        }
    }
    foreach (stackless_theme_html_tags($head, 'link') as [, $a]) {
        if (strtolower(trim($a['rel'] ?? '')) === 'stylesheet' && !empty($a['href']) && !isset($a['disabled']) && in_array(strtolower(trim($a['media'] ?? 'all')), ['', 'all', 'screen'], true)) {
            $blocking++;
        }
    }
    foreach (stackless_theme_html_tags($head, 'script') as [, $a]) {
        $type = strtolower(trim((string) ($a['type'] ?? '')));
        if (in_array($type, ['', 'text/javascript', 'application/javascript'], true) && !empty($a['src']) && !isset($a['async']) && !isset($a['defer']) && !isset($a['nomodule'])) {
            $blocking++;
        }
    }
    foreach (stackless_theme_html_tags($clean_html, 'link') as [, $a]) {
        if (strtolower(trim($a['rel'] ?? '')) !== 'stylesheet' || empty($a['href'])) {
            continue;
        }
        $requests++;
        $css = $add($css, $fetch((string) $a['href']));
    }
    if (preg_match_all('/<script\b([^>]*)>(.*?)<\/script>/is', $clean_html, $scripts, PREG_SET_ORDER)) {
        foreach ($scripts as $script) {
            $a = stackless_theme_html_attributes('<script ' . $script[1] . '>');
            $type = strtolower(trim((string) ($a['type'] ?? '')));
            if (!in_array($type, ['', 'text/javascript', 'application/javascript', 'module'], true)) {
                continue; // JSON, import maps, delayed scripts (they load after the first interaction).
            }
            if (!empty($a['src'])) {
                $requests++;
                $js = $add($js, $fetch((string) $a['src']));
            } else {
                $js = $add($js, $size((string) $script[2]));
            }
        }
    }
    $images = preg_match_all('/<img\b[^>]*>/i', $html, $imgs) ? count(array_filter($imgs[0], static function (string $img): bool {
        return stripos($img, 'loading="lazy"') === false && stripos($img, "loading='lazy'") === false;
    })) : 0;

    return [
        'html' => $size($html),
        'css' => $css,
        'js' => $js,
        'requests' => $requests + $images,
        'blocking' => $blocking,
    ];
}

/** "123 KB" for a byte count. */
function stackless_theme_perf_report_kb(int $bytes): string
{
    /* translators: %s: size in kilobytes */
    return sprintf(__('%s KB', 'stackless-theme'), number_format_i18n($bytes / 1024, $bytes < 10240 ? 1 : 0));
}

/** "before → after", with the change when there is one. */
function stackless_theme_perf_report_cell(int $before, int $after, bool $bytes = true): string
{
    $format = static function (int $n) use ($bytes): string {
        return $bytes ? stackless_theme_perf_report_kb($n) : number_format_i18n($n);
    };
    $out = esc_html($format($before)) . ' &rarr; <strong>' . esc_html($format($after)) . '</strong>';
    if ($before > 0 && $after !== $before) {
        $change = (int) round(($after - $before) / $before * 100);
        $out .= ' <span class="stackless-perf-change ' . ($change < 0 ? 'is-less' : 'is-more') . '">' . esc_html(($change > 0 ? '+' : '') . $change . '%') . '</span>';
    }
    return $out;
}

/** The report table, or a line saying none has been run. */
function stackless_theme_perf_report_render(): void
{
    $report = get_option(STACKLESS_THEME_PERF_REPORT_OPTION);
    $pages = is_array($report) ? (array) ($report['pages'] ?? []) : [];
    if (!$pages) {
        echo '<p class="stackless-help">' . esc_html__('Measure what visitors download with the Performance options off and as they are set now. The site fetches a few of its own pages; it takes a few seconds.', 'stackless-theme') . '</p>';
        return;
    }
    ?>
    <p class="stackless-help">
        <?php
        /* translators: %s: date and time */
        echo esc_html(sprintf(__('Measured %s. Every option off, then as set now; gzipped sizes, signed out. Delayed scripts are not counted: they load after the first interaction.', 'stackless-theme'), wp_date(get_option('date_format') . ' ' . get_option('time_format'), (int) $report['time'])));
        ?>
    </p>
    <style>.stackless-perf-table td{white-space:nowrap}.stackless-perf-change{font-size:12px;font-weight:600}.stackless-perf-change.is-less{color:#00753a}.stackless-perf-change.is-more{color:#b32d2e}</style>
    <div style="overflow-x:auto">
        <table class="widefat striped stackless-perf-table">
            <thead>
                <tr>
                    <th scope="col"><?php esc_html_e('Page', 'stackless-theme'); ?></th>
                    <th scope="col"><?php esc_html_e('HTML', 'stackless-theme'); ?></th>
                    <th scope="col"><?php esc_html_e('CSS', 'stackless-theme'); ?></th>
                    <th scope="col"><?php esc_html_e('JavaScript', 'stackless-theme'); ?></th>
                    <th scope="col"><?php esc_html_e('Requests', 'stackless-theme'); ?></th>
                    <th scope="col"><?php esc_html_e('Render-blocking', 'stackless-theme'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($pages as $page) : $b = $page['before']; $a = $page['after']; ?>
                    <tr>
                        <th scope="row"><a href="<?php echo esc_url((string) $page['url']); ?>" target="_blank" rel="noopener"><?php echo esc_html((string) $page['label']); ?></a></th>
                        <td><?php echo stackless_theme_perf_report_cell((int) $b['html'][1], (int) $a['html'][1]); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the helper. ?></td>
                        <td><?php echo stackless_theme_perf_report_cell((int) $b['css'][1], (int) $a['css'][1]); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></td>
                        <td><?php echo stackless_theme_perf_report_cell((int) $b['js'][1], (int) $a['js'][1]); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></td>
                        <td><?php echo stackless_theme_perf_report_cell((int) $b['requests'], (int) $a['requests'], false); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></td>
                        <td><?php echo stackless_theme_perf_report_cell((int) $b['blocking'], (int) $a['blocking'], false); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php
}
