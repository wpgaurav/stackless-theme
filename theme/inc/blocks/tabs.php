<?php
/**
 * Tabs and Tab blocks.
 *
 * WordPress renders inner blocks first, so each Tab prints its own panel before the Tabs block
 * knows anything about it. A stack carries what they share: the Tabs block pushes an entry before
 * its tabs render, each Tab adds its title and IDs to the top entry, and the Tabs callback takes
 * the entry off and builds the row of tabs from it. The stack keeps Tabs inside a Tab apart.
 *
 * Every panel also carries a button with its title. tabs.css shows those buttons instead of the
 * row of tabs on a phone (the accordion form) and when scripts are off, where every panel is open.
 *
 * @package Stackless_Theme
 */

defined('ABSPATH') || exit;

/** The Tabs blocks being rendered, innermost last. */
function &stackless_theme_blocks_tabs_stack(): array
{
    static $stack = [];
    return $stack;
}

add_filter('pre_render_block', 'stackless_theme_blocks_tabs_context', 10, 2);
function stackless_theme_blocks_tabs_context($pre_render, $parsed_block)
{
    if (isset($parsed_block['blockName']) && $parsed_block['blockName'] === 'stackless/tabs') {
        $stack = &stackless_theme_blocks_tabs_stack();
        $stack[] = ['id' => wp_unique_id('stb-tabs-'), 'tabs' => []];
    }
    return $pre_render;
}

function stackless_theme_blocks_render_tab(array $attributes, string $content = ''): string
{
    $stack = &stackless_theme_blocks_tabs_stack();
    $top = count($stack) - 1;
    // Rendered outside a Tabs block: there is nothing to switch, so the blocks print as they are.
    if ($top < 0) {
        return trim($content) === '' ? '' : '<div class="stb-tab is-active"><div class="stb-tab-panel">' . $content . '</div></div>';
    }

    $index = count($stack[$top]['tabs']);
    // A title is plain text: it sits inside a button.
    $title = trim(wp_kses((string) ($attributes['title'] ?? ''), []));
    if ($title === '') {
        /* translators: %d: the tab's position, starting at 1. */
        $title = esc_html(sprintf(__('Tab %d', 'stackless-theme'), $index + 1));
    }
    $base = $stack[$top]['id'] . '-' . ($index + 1);
    $stack[$top]['tabs'][] = ['title' => $title, 'tab' => $base . '-tab', 'panel' => $base . '-panel'];
    $active = $index === 0;

    return '<div class="stb-tab' . ($active ? ' is-active' : '') . '">'
        . '<button type="button" class="stb-tab-toggle" aria-expanded="' . ($active ? 'true' : 'false') . '" aria-controls="' . esc_attr($base . '-panel') . '">'
        . '<span class="stb-tab-toggle-title">' . $title . '</span><span class="stb-icon-angle-down"></span></button>'
        . '<div class="stb-tab-panel" id="' . esc_attr($base . '-panel') . '" role="tabpanel" aria-labelledby="' . esc_attr($base . '-tab') . '" tabindex="0"' . ($active ? '' : ' hidden') . '>'
        . $content
        . '</div></div>';
}

function stackless_theme_blocks_render_tabs(array $attributes, string $content = ''): string
{
    $stack = &stackless_theme_blocks_tabs_stack();
    $state = $stack ? array_pop($stack) : ['id' => '', 'tabs' => []];
    if (!$state['tabs']) {
        return '';
    }

    $list = '';
    foreach ($state['tabs'] as $index => $tab) {
        $list .= '<button type="button" class="stb-tabs-tab' . ($index === 0 ? ' is-active' : '') . '" role="tab" id="' . esc_attr($tab['tab']) . '"'
            . ' aria-controls="' . esc_attr($tab['panel']) . '" aria-selected="' . ($index === 0 ? 'true' : 'false') . '"' . ($index === 0 ? '' : ' tabindex="-1"') . '>'
            . $tab['title'] . '</button>';
    }

    $classes = ['stb-tabs'];
    $justify = (string) ($attributes['justify'] ?? 'start');
    if (in_array($justify, ['center', 'fill'], true)) {
        $classes[] = 'is-justify-' . $justify;
    }
    // On a phone the panels stack as an accordion, unless the author kept the row of tabs.
    $classes[] = ($attributes['phone'] ?? 'accordion') === 'scroll' ? 'is-phone-scroll' : 'is-phone-accordion';

    $label = trim(wp_strip_all_tags((string) ($attributes['label'] ?? '')));

    return '<div class="' . esc_attr(implode(' ', $classes)) . '" data-stb-tabs>'
        . '<div class="stb-tabs-list" role="tablist"' . ($label !== '' ? ' aria-label="' . esc_attr($label) . '"' : '') . '>' . $list . '</div>'
        . '<div class="stb-tabs-panels">' . $content . '</div>'
        . '</div>';
}
