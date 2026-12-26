<?php
/**
 * Timeline and Timeline Item blocks: dated entries along a line.
 *
 * @package Stackless_Theme
 */

defined('ABSPATH') || exit;

function stackless_theme_blocks_render_timeline(array $attributes, string $content = ''): string
{
    if (trim($content) === '') {
        return '';
    }
    // A list for screen readers, in <div>s so no theme or plugin list style reaches it.
    return '<div class="stb-timeline" role="list">' . $content . '</div>';
}

function stackless_theme_blocks_render_timeline_item(array $attributes, string $content = ''): string
{
    $date = trim(stackless_theme_blocks_text($attributes['date'] ?? ''));
    $title = trim(stackless_theme_blocks_text($attributes['title'] ?? ''));
    $body = trim($content);
    $has_body = stackless_theme_blocks_has_visible_content($body);
    if ($date === '' && $title === '' && !$has_body) {
        return '';
    }

    /**
     * Filters the tag of a Timeline Item's title. h4 by default: an entry sits under the section's
     * own heading and stays out of the table of contents, which lists h2 and h3.
     *
     * @param string $tag        h2 to h6, p or div.
     * @param array  $attributes The block's attributes.
     */
    $tag = strtolower((string) apply_filters('stackless_theme_blocks_timeline_title_tag', 'h4', $attributes));
    if (!in_array($tag, ['h2', 'h3', 'h4', 'h5', 'h6', 'p', 'div'], true)) {
        $tag = 'h4';
    }

    ob_start();
    ?>
    <div class="stb-timeline-item" role="listitem">
        <span class="stb-timeline-marker" aria-hidden="true"></span>
        <div class="stb-timeline-content">
            <?php if ($date !== '') : ?>
                <p class="stb-timeline-date"><?php echo $date; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_kses in stackless_theme_blocks_text(). ?></p>
            <?php endif; ?>
            <?php if ($title !== '') : ?>
                <<?php echo $tag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- from a fixed list. ?> class="stb-timeline-title"><?php echo $title; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></<?php echo $tag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
            <?php endif; ?>
            <?php if ($has_body) : ?>
                <div class="stb-timeline-body"><?php echo $body; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- rendered inner blocks. ?></div>
            <?php endif; ?>
        </div>
    </div>
    <?php
    return (string) ob_get_clean();
}
