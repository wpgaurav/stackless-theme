<?php
/**
 * Coupon block: a deal with its discount, a code to copy, an expiry date and a button.
 *
 * The expiry is checked twice. PHP marks or hides a coupon that has ended when the page is built,
 * and coupon.js does the same in the browser, so a page served from a cache does not show a dead
 * coupon as live until the cache is cleared.
 *
 * @package Stackless_Theme
 */

defined('ABSPATH') || exit;

/**
 * The last second of a coupon's final day in the site's time zone, as a Unix timestamp, or 0
 * when the date is empty or not a real YYYY-MM-DD day.
 */
function stackless_theme_blocks_coupon_ends($date): int
{
    $date = is_scalar($date) ? trim((string) $date) : '';
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $m) || !checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
        return 0;
    }
    $end = date_create_immutable($date . ' 23:59:59', wp_timezone());
    return $end ? $end->getTimestamp() : 0;
}

function stackless_theme_blocks_render_coupon(array $attributes, string $content = ''): string
{
    $discount = trim(stackless_theme_blocks_text($attributes['discount'] ?? ''));
    $title = trim(stackless_theme_blocks_text($attributes['title'] ?? ''));
    $description = trim(stackless_theme_blocks_text($attributes['description'] ?? ''));
    $code = trim(wp_strip_all_tags((string) ($attributes['code'] ?? '')));
    $url = esc_url_raw(trim((string) ($attributes['url'] ?? '')), ['http', 'https']);
    if ($discount === '' && $title === '' && $code === '' && $url === '') {
        return '';
    }

    $ends = stackless_theme_blocks_coupon_ends($attributes['expires'] ?? '');
    $expired = $ends > 0 && time() > $ends;
    $hide = ($attributes['whenExpired'] ?? 'mark') === 'hide';
    if ($expired && $hide) {
        return '';
    }

    $button = trim(wp_strip_all_tags((string) ($attributes['buttonText'] ?? '')));
    if ($button === '') {
        $button = __('Get Deal', 'stackless-theme');
    }
    $new_tab = !isset($attributes['newTab']) || $attributes['newTab'];
    $rel = stackless_theme_blocks_cta_rel($url, $new_tab, !empty($attributes['sponsored']) ? 'sponsored nofollow' : '');

    $day = $ends > 0 ? wp_date((string) get_option('date_format'), $ends) : '';
    /* translators: %s: a date, e.g. December 31, 2026. */
    $expires_label = $ends > 0 ? sprintf(__('Expires %s', 'stackless-theme'), $day) : '';
    /* translators: %s: a date, e.g. December 31, 2026. */
    $expired_label = $ends > 0 ? sprintf(__('Expired %s', 'stackless-theme'), $day) : '';

    /* translators: %s: a coupon code. */
    $copy_label = sprintf(__('Copy the code %s', 'stackless-theme'), $code);

    $data = '';
    if ($ends > 0) {
        $data .= ' data-expires="' . esc_attr((string) $ends) . '"';
        if ($hide) {
            $data .= ' data-when-expired="hide"';
        }
    }

    ob_start();
    ?>
    <div class="stb-coupon<?php echo $expired ? ' is-expired' : ''; ?>"<?php echo $data; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?>>
        <?php if ($discount !== '') : ?>
            <div class="stb-coupon-discount"><?php echo $discount; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_kses in stackless_theme_blocks_text(). ?></div>
        <?php endif; ?>
        <div class="stb-coupon-body">
            <?php if ($title !== '') : ?>
                <p class="stb-coupon-title"><?php echo $title; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p>
            <?php endif; ?>
            <?php if ($description !== '') : ?>
                <p class="stb-coupon-desc"><?php echo $description; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p>
            <?php endif; ?>
            <?php if ($ends > 0) : ?>
                <p class="stb-coupon-expiry" data-expired-label="<?php echo esc_attr($expired_label); ?>"><span class="stb-icon-clock"></span> <time class="stb-coupon-expiry-text" datetime="<?php echo esc_attr(wp_date('Y-m-d', $ends)); ?>"><?php echo esc_html($expired ? $expired_label : $expires_label); ?></time></p>
            <?php endif; ?>
        </div>
        <?php if ($code !== '' || $url !== '') : ?>
            <div class="stb-coupon-actions">
                <?php if ($code !== '') : ?>
                    <div class="stb-coupon-code">
                        <code class="stb-coupon-code-text"><?php echo esc_html($code); ?></code>
                        <button type="button" class="stb-coupon-copy" data-code="<?php echo esc_attr($code); ?>" data-label="<?php esc_attr_e('Copy', 'stackless-theme'); ?>" data-copied="<?php esc_attr_e('Copied', 'stackless-theme'); ?>" aria-label="<?php echo esc_attr($copy_label); ?>"><span class="stb-icon-copy"></span> <span class="stb-coupon-copy-label" aria-live="polite"><?php esc_html_e('Copy', 'stackless-theme'); ?></span></button>
                    </div>
                <?php endif; ?>
                <?php if ($url !== '') : ?>
                    <a href="<?php echo esc_url($url); ?>" class="button stb-coupon-button"<?php echo $new_tab ? ' target="_blank"' : ''; ?><?php echo $rel; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the helper. ?>><?php echo esc_html($button); ?></a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
    <?php
    return (string) ob_get_clean();
}
