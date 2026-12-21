<?php
/**
 * Which Section block code may print unfiltered.
 *
 * A Section can carry raw code that only users with the unfiltered_html capability may publish:
 * its CSS (sectionCSS), a custom tag outside the safe list (customTag), and attribute names and
 * inline styles outside the safe set (htmlAttributes). Deciding by the post author alone dropped
 * that code from every post whose author lacks the capability (a contributor's post an
 * administrator styled, a post imported under another user), so the decision is recorded when
 * the post is saved instead.
 *
 * The rule. A Section value prints unfiltered when any of these holds:
 *
 * 1. The post has a _stackless_section_trust record and the value's hash is in it. On every save
 *    the theme stores a hash of each Section value in _stackless_section_trust: all of them when
 *    the user saving has unfiltered_html; otherwise only the ones that were already trusted and
 *    are still in the post. A user without the capability can edit the rest of the post and keep
 *    a trusted value, but a value they add or change is not trusted even if the original author
 *    had unfiltered_html.
 * 2. The post has never been saved under this rule (no _stackless_section_trust meta), and its
 *    author or the last user who edited it (_edit_last) has unfiltered_html. This covers content
 *    saved before the record existed, until it is next saved.
 *
 * Synced Patterns (core/block -> wp_block) are checked against the wp_block post itself, not the
 * outer post that embeds them. Outside a post, the current user's capability decides. The answer
 * passes through stackless_theme_blocks_section_trusted. A value that is not trusted is not
 * printed raw: the CSS is left out, the custom tag falls back to the safe list, and attributes
 * keep the safe set.
 *
 * Content written straight to the database (an importer or migration that bypasses
 * wp_insert_post()) can record its trust by calling stackless_theme_blocks_trust_sections() as a
 * user with the capability.
 *
 * @package Stackless_Theme
 */

defined('ABSPATH') || exit;

/** The post meta that holds the hashes of a post's trusted Section values. */
const STACKLESS_THEME_SECTION_TRUST_META = '_stackless_section_trust';

/** The hash a Section value is recorded under. $kind is 'css', 'tag' or 'attributes'. */
function stackless_theme_blocks_section_hash(string $kind, string $value): string
{
    return md5($kind . "\0" . $value);
}

/**
 * Hashes of every Section value in some block content that needs trust to print raw.
 *
 * @return string[]
 */
function stackless_theme_blocks_section_hashes(string $content): array
{
    if ($content === '' || strpos($content, 'wp:stackless/section') === false) {
        return [];
    }
    $hashes = [];
    $walk = static function (array $blocks) use (&$walk, &$hashes): void {
        foreach ($blocks as $block) {
            if (($block['blockName'] ?? '') === 'stackless/section') {
                $attrs = is_array($block['attrs'] ?? null) ? $block['attrs'] : [];
                $css = isset($attrs['sectionCSS']) && is_string($attrs['sectionCSS']) ? $attrs['sectionCSS'] : '';
                $tag = isset($attrs['customTag']) && is_string($attrs['customTag']) ? sanitize_key($attrs['customTag']) : '';
                $html = isset($attrs['htmlAttributes']) && is_string($attrs['htmlAttributes']) ? $attrs['htmlAttributes'] : '';
                if ($css !== '') {
                    $hashes[] = stackless_theme_blocks_section_hash('css', $css);
                }
                if ($tag !== '') {
                    $hashes[] = stackless_theme_blocks_section_hash('tag', $tag);
                }
                if ($html !== '') {
                    $hashes[] = stackless_theme_blocks_section_hash('attributes', $html);
                }
            }
            if (!empty($block['innerBlocks']) && is_array($block['innerBlocks'])) {
                $walk($block['innerBlocks']);
            }
        }
    };
    $walk(parse_blocks($content));
    return array_values(array_unique($hashes));
}

/** Whether a user may publish unfiltered code. */
function stackless_theme_blocks_user_can_unfiltered_html(int $user_id): bool
{
    return $user_id > 0 && user_can($user_id, 'unfiltered_html');
}

/**
 * The legacy rule for a post saved before trust was recorded: its author, or the last user who
 * edited it, has unfiltered_html.
 */
function stackless_theme_blocks_section_legacy_trust(WP_Post $post): bool
{
    return stackless_theme_blocks_user_can_unfiltered_html((int) $post->post_author)
        || stackless_theme_blocks_user_can_unfiltered_html((int) get_post_meta($post->ID, '_edit_last', true));
}

/**
 * Tracks the active synced-pattern (wp_block) post ID stack while core/block renders, so a
 * Section inside a synced pattern is checked against the wp_block post instead of the outer post.
 */
function stackless_theme_blocks_section_trust_context(string $op, int $post_id = 0): int
{
    static $stack = [];
    if ($op === 'push') {
        $stack[] = $post_id;
        return $post_id;
    }
    if ($op === 'pop') {
        array_pop($stack);
        return 0;
    }
    return $stack ? (int) end($stack) : 0;
}

add_filter('render_block_data', 'stackless_theme_blocks_section_trust_enter', 99);
function stackless_theme_blocks_section_trust_enter($parsed_block)
{
    if (is_array($parsed_block) && ($parsed_block['blockName'] ?? '') === 'core/block') {
        $ref = isset($parsed_block['attrs']['ref']) ? (int) $parsed_block['attrs']['ref'] : 0;
        if ($ref > 0) {
            stackless_theme_blocks_section_trust_context('push', $ref);
            $parsed_block['stackless_section_trust_ref'] = $ref;
        }
    }
    return $parsed_block;
}

add_filter('render_block', 'stackless_theme_blocks_section_trust_leave', 1, 2);
function stackless_theme_blocks_section_trust_leave($block_content, $parsed_block)
{
    if (is_array($parsed_block) && !empty($parsed_block['stackless_section_trust_ref'])) {
        stackless_theme_blocks_section_trust_context('pop');
    }
    return $block_content;
}

/** Whether a Section value may print unfiltered on the current post (or active synced pattern). */
function stackless_theme_blocks_section_trusted(string $kind, string $value): bool
{
    $ref = stackless_theme_blocks_section_trust_context('current');
    if ($ref > 0) {
        $post = get_post($ref);
        if (!$post instanceof WP_Post || $post->post_type !== 'wp_block') {
            return (bool) apply_filters('stackless_theme_blocks_section_trusted', false, $kind, $value, null);
        }
    } else {
        $post = get_post();
    }

    if (!$post instanceof WP_Post) {
        $trusted = current_user_can('unfiltered_html');
    } elseif (metadata_exists('post', $post->ID, STACKLESS_THEME_SECTION_TRUST_META)) {
        $trusted = in_array(stackless_theme_blocks_section_hash($kind, $value), (array) get_post_meta($post->ID, STACKLESS_THEME_SECTION_TRUST_META, true), true);
    } else {
        $trusted = stackless_theme_blocks_section_legacy_trust($post);
    }
    return (bool) apply_filters('stackless_theme_blocks_section_trusted', $trusted, $kind, $value, $post);
}

/**
 * Records which Section values in a post are trusted, after it is saved. See the rule at the top
 * of this file.
 */
add_action('wp_after_insert_post', 'stackless_theme_blocks_record_section_trust', 10, 4);
function stackless_theme_blocks_record_section_trust($post_id, $post, $update = false, $post_before = null): void
{
    if (!$post instanceof WP_Post || wp_is_post_revision($post) || wp_is_post_autosave($post)) {
        return;
    }
    $hashes = stackless_theme_blocks_section_hashes((string) $post->post_content);
    $has_meta = metadata_exists('post', $post->ID, STACKLESS_THEME_SECTION_TRUST_META);

    if (stackless_theme_blocks_user_can_unfiltered_html(get_current_user_id())) {
        $trusted = $hashes;
    } else {
        if ($has_meta) {
            $before = (array) get_post_meta($post->ID, STACKLESS_THEME_SECTION_TRUST_META, true);
        } elseif ($post_before instanceof WP_Post && stackless_theme_blocks_section_legacy_trust($post_before)) {
            // First save under this rule: what the legacy rule trusted before the save stays trusted.
            $before = stackless_theme_blocks_section_hashes((string) $post_before->post_content);
        } else {
            $before = [];
        }
        $trusted = array_values(array_intersect($hashes, $before));
    }

    // Nothing to record on a post that never had a Section.
    if (!$trusted && !$hashes && !$has_meta) {
        return;
    }
    update_post_meta($post->ID, STACKLESS_THEME_SECTION_TRUST_META, $trusted);
}

/**
 * Trusts every Section value in a post's current content, as a save by the current user would.
 * Does nothing unless the current user has unfiltered_html. For importers and migrations that
 * write post content without wp_insert_post(). Returns whether trust was recorded.
 */
function stackless_theme_blocks_trust_sections(int $post_id): bool
{
    $post = get_post($post_id);
    if (!$post instanceof WP_Post || !current_user_can('unfiltered_html')) {
        return false;
    }
    update_post_meta($post->ID, STACKLESS_THEME_SECTION_TRUST_META, stackless_theme_blocks_section_hashes((string) $post->post_content));
    return true;
}
