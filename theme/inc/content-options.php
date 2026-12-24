<?php
/**
 * Content options in Customize > Stackless Theme: Blog and archives, Single posts and Custom post
 * types. Every default reproduces the theme's output before these options existed.
 *
 * @package Stackless_Theme
 */

defined('ABSPATH') || exit;

/**
 * Public custom post types that use the theme's own single and archive templates. Store types
 * (WooCommerce products, EDD downloads, FluentCart products) have templates and options of their own.
 *
 * @return array<string, WP_Post_Type>
 */
function stackless_theme_custom_post_types(): array
{
    $types = get_post_types(['public' => true, '_builtin' => false], 'objects');
    foreach (['product', 'download', 'fluent-products'] as $store_type) {
        unset($types[$store_type]);
    }
    return (array) apply_filters('stackless_theme_custom_post_types', $types);
}

/** Defaults for a custom post type's options: off, which is how those singles looked before. */
function stackless_theme_cpt_option_defaults(string $post_type = ''): array
{
    return (array) apply_filters('stackless_theme_cpt_option_defaults', [
        'image' => false,
        'meta' => false,
        'nav' => false,
        'related' => 0,
        'layout' => 'centered',
        'archive_layout' => '',
    ], $post_type);
}

/** One option for a custom post type: 'image', 'meta', 'nav', 'related', 'layout' or 'archive_layout'. */
function stackless_theme_cpt_option(string $post_type, string $key)
{
    $defaults = stackless_theme_cpt_option_defaults($post_type);
    $default = $defaults[$key] ?? null;
    $value = get_theme_mod('stackless_cpt_' . $post_type . '_' . $key, $default);
    if (is_bool($default)) {
        $value = (bool) $value;
    } elseif (is_int($default)) {
        $value = (int) $value;
    } elseif (is_string($default)) {
        $value = is_scalar($value) ? (string) $value : $default;
    }
    return apply_filters('stackless_theme_cpt_option', $value, $post_type, $key);
}

/** Whether the single being shown is one of the customizable custom post types. */
function stackless_theme_is_custom_single(): bool
{
    return is_singular() && isset(stackless_theme_custom_post_types()[get_post_type()]);
}

/* ------------------------------------------------------------------ Single post layout */

/**
 * 'centered' (no sidebar), 'sidebar-right' or 'sidebar-left': the item's own Layout panel choice,
 * else the Customizer default for its type (Single posts, Layout > Default static page layout, or
 * Custom post types).
 */
function stackless_theme_single_layout(): string
{
    $own = function_exists('stackless_theme_layout_choice') ? stackless_theme_layout_choice('_stackless_single_layout') : '';
    if ($own !== '') {
        return stackless_theme_sanitize_single_layout($own);
    }
    if (is_singular('page')) {
        return stackless_theme_sanitize_single_layout(stackless_theme_option('stackless_page_layout'));
    }
    if (stackless_theme_is_custom_single()) {
        return stackless_theme_sanitize_single_layout((string) stackless_theme_cpt_option((string) get_post_type(), 'layout'));
    }
    if (is_singular() && !is_singular('post')) {
        return 'centered';
    }
    return stackless_theme_sanitize_single_layout(stackless_theme_option('stackless_single_layout'));
}

/** 'center', 'left' or 'image-first': the post's own choice, else the Customizer's. */
function stackless_theme_single_header(): string
{
    $own = function_exists('stackless_theme_layout_choice') ? stackless_theme_layout_choice('_stackless_single_header') : '';
    return stackless_theme_sanitize_single_header($own !== '' ? $own : stackless_theme_option('stackless_single_header'));
}

/**
 * Whether the post, page or custom post type item being viewed sits beside a sidebar. Never on a
 * page template that owns its layout (Full width, Canvas, Page Blocks Builder's templates).
 */
function stackless_theme_single_has_sidebar(): bool
{
    if (!is_singular() || stackless_theme_single_layout() === 'centered') {
        return false;
    }
    return !stackless_theme_single_owns_layout();
}

/** Whether the single being viewed uses a page template that brings its own layout. */
function stackless_theme_single_owns_layout(): bool
{
    $template = (string) get_page_template_slug((int) get_queried_object_id());
    return $template !== '' && function_exists('stackless_theme_layout_owning_templates') && in_array($template, stackless_theme_layout_owning_templates(), true);
}

/**
 * The header style a page or custom post type item picked in its Layout panel: 'center', 'left',
 * 'image-first', 'image-full', or '' when it has no choice and keeps its usual header. Posts use
 * stackless_theme_single_header(), which falls back to the Customizer.
 */
function stackless_theme_entry_header_style(): string
{
    if (!function_exists('stackless_theme_layout_choice') || !is_singular() || is_singular('post') || stackless_theme_single_owns_layout()) {
        return '';
    }
    return stackless_theme_layout_choice('_stackless_single_header');
}

/**
 * Where the category goes: 'above' the title, in the 'byline', 'below' the post, or 'hidden'.
 * Before this option a checkbox only showed or hid it above the title; a site that unticked it
 * keeps it hidden.
 */
function stackless_theme_single_category_position(): string
{
    $saved = get_theme_mod('stackless_single_category_position', null);
    if ($saved === null && !get_theme_mod('stackless_single_category', true)) {
        return 'hidden';
    }
    return stackless_theme_sanitize_category_position($saved ?? 'above');
}

/** Where the byline (author, date, reading time) goes: 'below' the title, 'above' it, or at the 'end'. */
function stackless_theme_single_byline_position(): string
{
    return stackless_theme_sanitize_byline_position(stackless_theme_option('stackless_single_byline_position'));
}

/**
 * Where an updated post shows the day it was first published: 'hidden', 'byline-before' or
 * 'byline-after' the updated date, at the end of the post ('content'), or in the 'footer' after
 * the tags and author box.
 */
function stackless_theme_single_original_date_position(): string
{
    return stackless_theme_sanitize_original_date(stackless_theme_option('stackless_single_original_date'));
}

add_action('widgets_init', static function (): void {
    register_sidebar([
        'name' => __('Single post', 'stackless-theme'),
        'id' => 'single',
        'description' => __('Beside a blog post when Single posts > Layout has a sidebar. Leave empty to show the Blog sidebar there.', 'stackless-theme'),
        'before_widget' => '<section id="%1$s" class="widget %2$s">',
        'after_widget' => '</section>',
        'before_title' => '<h2 class="widget-title">',
        'after_title' => '</h2>',
    ]);
});

/* ------------------------------------------------------------------ Full-width featured image */

/** Whether the post being viewed opens with a full-width featured image above the post and sidebar. */
function stackless_theme_single_has_hero(): bool
{
    $chosen = is_singular('post')
        ? stackless_theme_single_header() === 'image-full' && stackless_theme_option('stackless_single_image') !== 'hidden'
        : stackless_theme_entry_header_style() === 'image-full';
    return $chosen && has_post_thumbnail((int) get_queried_object_id()) && !post_password_required((int) get_queried_object_id());
}

/** Prints that image: the post_hero part. */
function stackless_theme_single_hero(): void
{
    if (!stackless_theme_single_has_hero()) {
        return;
    }
    $context = ['post_id' => (int) get_queried_object_id(), 'layout' => stackless_theme_single_layout()];
    stackless_theme_part('post_hero', static function (array $context): void {
        printf(
            '<figure class="%1$s">%2$s</figure>',
            stackless_theme_class('post_hero', ['post-hero'], $context), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by the helper.
            get_the_post_thumbnail($context['post_id'], (string) apply_filters('stackless_theme_post_hero_size', 'full', $context), ['fetchpriority' => 'high', 'class' => 'post-hero__image']) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core thumbnail markup.
        );
    }, $context);
}

add_filter('body_class', static function (array $classes): array {
    if (stackless_theme_single_has_hero()) {
        $classes[] = 'has-post-hero';
    }
    return $classes;
});

/* ------------------------------------------------------------------ Breadcrumbs */

/**
 * SEO and breadcrumb plugins that print a breadcrumb trail, in the order they are tried. Each
 * entry is [name, callable returning the trail's HTML]. The first active one with output wins.
 */
function stackless_theme_breadcrumb_providers(): array
{
    $capture = static function (callable $print): string {
        ob_start();
        $print();
        return (string) ob_get_clean();
    };
    $providers = [];
    if (function_exists('yoast_breadcrumb')) {
        $providers['yoast'] = ['Yoast SEO', static function (): string {
            return (string) yoast_breadcrumb('<nav class="yoast-breadcrumbs" aria-label="' . esc_attr__('Breadcrumb', 'stackless-theme') . '">', '</nav>', false);
        }];
    }
    if (function_exists('rank_math_the_breadcrumbs')) {
        $providers['rank-math'] = ['Rank Math', static function () use ($capture): string {
            return $capture('rank_math_the_breadcrumbs');
        }];
    }
    if (function_exists('seopress_display_breadcrumbs')) {
        $providers['seopress'] = ['SEOPress', static function () use ($capture): string {
            return $capture('seopress_display_breadcrumbs');
        }];
    }
    if (function_exists('aioseo_breadcrumbs')) {
        $providers['aioseo'] = ['All in One SEO', static function () use ($capture): string {
            return $capture('aioseo_breadcrumbs');
        }];
    }
    if (shortcode_exists('tsf_breadcrumb')) {
        $providers['tsf'] = ['The SEO Framework', static function (): string {
            return do_shortcode('[tsf_breadcrumb]');
        }];
    }
    if (shortcode_exists('slim_seo_breadcrumbs')) {
        $providers['slim-seo'] = ['Slim SEO', static function (): string {
            return do_shortcode('[slim_seo_breadcrumbs]');
        }];
    }
    if (function_exists('bcn_display')) {
        $providers['navxt'] = ['Breadcrumb NavXT', static function (): string {
            return '<nav class="breadcrumb-navxt" aria-label="' . esc_attr__('Breadcrumb', 'stackless-theme') . '">' . bcn_display(true) . '</nav>';
        }];
    }
    return (array) apply_filters('stackless_theme_breadcrumb_providers', $providers);
}

/** Yoast and Rank Math print their trail from a theme only when the theme says it supports them. */
add_action('after_setup_theme', static function (): void {
    add_theme_support('yoast-seo-breadcrumbs');
    add_theme_support('rank-math-breadcrumbs');
});

/**
 * Where the breadcrumb trail lines up: 'center' over a centered title, 'left' over a left-aligned
 * one or beside a sidebar. Pages and custom post types follow their Layout panel's header style.
 */
function stackless_theme_breadcrumbs_align(): string
{
    if (is_singular('post')) {
        $align = stackless_theme_single_header() === 'left' || stackless_theme_single_has_sidebar() ? 'left' : 'center';
    } else {
        $align = stackless_theme_entry_header_style() === 'center' && !stackless_theme_single_has_sidebar() ? 'center' : 'left';
    }
    return (string) apply_filters('stackless_theme_breadcrumbs_align', $align) === 'left' ? 'left' : 'center';
}

/** The breadcrumb trail for the current single: the first SEO plugin's, else Home / Category / Title. */
function stackless_theme_breadcrumbs(): string
{
    $wrap = '<div class="st-breadcrumbs st-breadcrumbs--' . stackless_theme_breadcrumbs_align() . '">';
    foreach (stackless_theme_breadcrumb_providers() as [, $render]) {
        $html = trim((string) $render());
        if (wp_strip_all_tags($html) !== '') {
            return $wrap . $html . '</div>';
        }
    }

    $sep = '<span class="breadcrumb-sep" aria-hidden="true">/</span>';
    $parts = ['<a href="' . esc_url(home_url('/')) . '">' . esc_html__('Home', 'stackless-theme') . '</a>'];
    $type = get_post_type_object((string) get_post_type());
    if (is_singular('post')) {
        $blog = (int) get_option('page_for_posts');
        if ($blog > 0) {
            $parts[] = '<a href="' . esc_url((string) get_permalink($blog)) . '">' . esc_html(get_the_title($blog)) . '</a>';
        }
        $categories = get_the_category();
        if ($categories) {
            $parts[] = '<a href="' . esc_url(get_category_link($categories[0])) . '">' . esc_html($categories[0]->name) . '</a>';
        }
    } elseif ($type && $type->has_archive) {
        $parts[] = '<a href="' . esc_url((string) get_post_type_archive_link($type->name)) . '">' . esc_html($type->labels->name) . '</a>';
    }
    $parts[] = '<span aria-current="page">' . esc_html(get_the_title()) . '</span>';
    return $wrap . '<nav class="st-breadcrumb" aria-label="' . esc_attr__('Breadcrumb', 'stackless-theme') . '">' . implode($sep, $parts) . '</nav></div>';
}

/** Breadcrumbs above a post or custom post type single, when switched on. */
function stackless_theme_maybe_breadcrumbs(): void
{
    if (!stackless_theme_option('stackless_single_breadcrumbs') || !(is_singular('post') || stackless_theme_is_custom_single())) {
        return;
    }
    stackless_theme_part('post_breadcrumbs', static function (): void {
        echo stackless_theme_breadcrumbs(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the SEO plugin's own markup, or escaped above.
    }, ['post_id' => (int) get_the_ID()]);
}

/* ------------------------------------------------------------------ Sanitizers */

function stackless_theme_sanitize_single_layout($value): string
{
    return in_array($value, ['centered', 'sidebar-right', 'sidebar-left'], true) ? $value : 'centered';
}

function stackless_theme_sanitize_single_header($value): string
{
    return in_array($value, ['center', 'left', 'image-first', 'image-full'], true) ? $value : 'center';
}

function stackless_theme_sanitize_category_position($value): string
{
    return in_array($value, ['above', 'byline', 'below', 'hidden'], true) ? $value : 'above';
}

function stackless_theme_sanitize_byline_position($value): string
{
    return in_array($value, ['below', 'above', 'end'], true) ? $value : 'below';
}

function stackless_theme_sanitize_archive_layout($value): string
{
    return in_array($value, ['list', 'grid-2', 'grid-3'], true) ? $value : 'list';
}

function stackless_theme_sanitize_single_date($value): string
{
    return in_array($value, ['published', 'updated', 'hidden'], true) ? $value : 'published';
}

function stackless_theme_sanitize_original_date($value): string
{
    return in_array($value, ['hidden', 'byline-before', 'byline-after', 'content', 'footer'], true) ? $value : 'hidden';
}

function stackless_theme_sanitize_single_image($value): string
{
    return in_array($value, ['wide', 'content', 'hidden'], true) ? $value : 'wide';
}

function stackless_theme_sanitize_excerpt_length($value): int
{
    return max(10, min(80, (int) $value ?: 28));
}

function stackless_theme_sanitize_archive_card_style($value): string
{
    return in_array((string) $value, ['card', 'plain', 'elevated'], true) ? (string) $value : 'card';
}

function stackless_theme_sanitize_archive_image_ratio($value): string
{
    return in_array((string) $value, ['16/9', '4/3', '3/2', '1/1', 'auto'], true) ? (string) $value : '';
}

function stackless_theme_sanitize_archive_pagination($value): string
{
    return $value === 'prev-next' ? 'prev-next' : 'numbers';
}

function stackless_theme_sanitize_single_image_ratio($value): string
{
    return in_array((string) $value, ['16/9', '21/9', '4/3', '3/2'], true) ? (string) $value : '';
}

function stackless_theme_sanitize_related_columns($value): int
{
    $n = (int) $value;
    return in_array($n, [2, 3, 4], true) ? $n : 3;
}

function stackless_theme_sanitize_cpt_archive_layout($value): string
{
    return in_array((string) $value, ['list', 'grid-2', 'grid-3'], true) ? (string) $value : '';
}

/* ------------------------------------------------------------------ Front end */

add_filter('excerpt_length', static function (): int {
    return stackless_theme_sanitize_excerpt_length(stackless_theme_option('stackless_excerpt_length'));
}, 20);

/** "Category: Design" becomes "Design" when the prefix is switched off. */
add_filter('get_the_archive_title_prefix', static function ($prefix) {
    return stackless_theme_option('stackless_archive_prefix') ? $prefix : '';
});

/** Archive layout classes on the post list. */
function stackless_theme_post_list_class(): string
{
    $layout = stackless_theme_option('stackless_archive_layout');
    if (is_post_type_archive()) {
        $pt = get_query_var('post_type');
        $pt = is_array($pt) ? (string) reset($pt) : (string) $pt;
        if ($pt !== '' && isset(stackless_theme_custom_post_types()[$pt])) {
            $cpt_layout = (string) stackless_theme_cpt_option($pt, 'archive_layout');
            if ($cpt_layout !== '') {
                $layout = $cpt_layout;
            }
        }
    }
    $author = is_author() ? ' post-list--author' : '';
    if ($layout === 'list') {
        return 'post-list' . $author;
    }
    // An author archive has no sidebar, so a two-column grid widens to three: 12 posts fill four rows.
    if ($author !== '' && $layout === 'grid-2' && !(function_exists('stackless_theme_has_blog_sidebar') && stackless_theme_has_blog_sidebar())) {
        $layout = (string) apply_filters('stackless_theme_author_archive_layout', 'grid-3');
    }
    return 'post-list post-list--grid post-list--' . sanitize_html_class($layout) . $author;
}

/**
 * Subcategory links for a category archive (Blog and archives > Subcategories on category
 * archives): the category's own children with "All" for the category itself, or, on a category
 * with none, its siblings with "All" for the parent. Empty categories are left out. Returns
 * ['all' => WP_Term, 'terms' => WP_Term[]] or null when there is nothing to show.
 */
function stackless_theme_archive_subcategories(): ?array
{
    if (!is_category() || !stackless_theme_option('stackless_archive_subcategories')) {
        return null;
    }
    $current = get_queried_object();
    if (!$current instanceof WP_Term) {
        return null;
    }
    $args = [
        'taxonomy' => 'category',
        'hide_empty' => true,
        'orderby' => 'name',
        'order' => 'ASC',
    ];
    $all = $current;
    $terms = get_terms(['parent' => (int) $current->term_id] + $args);
    if ((!is_array($terms) || !$terms) && $current->parent) {
        $parent = get_term((int) $current->parent, 'category');
        if ($parent instanceof WP_Term) {
            $all = $parent;
            $terms = get_terms(['parent' => (int) $parent->term_id] + $args);
        }
    }
    $terms = is_array($terms) ? $terms : [];
    $result = (array) apply_filters('stackless_theme_archive_subcategories', ['all' => $all, 'terms' => $terms], $current);
    return empty($result['terms']) || !($result['all'] ?? null) instanceof WP_Term ? null : $result;
}

/** Prints the subcategory chips for a category archive, or nothing. */
function stackless_theme_the_archive_subcategories(): void
{
    $links = stackless_theme_archive_subcategories();
    if (!$links) {
        return;
    }
    $current = (int) get_queried_object_id();
    $items = array_merge([['term' => $links['all'], 'label' => __('All', 'stackless-theme')]], array_map(static function (WP_Term $term): array {
        return ['term' => $term, 'label' => $term->name];
    }, $links['terms']));
    echo '<nav class="archive-subcategories" aria-label="' . esc_attr__('Subcategories', 'stackless-theme') . '">';
    foreach ($items as $item) {
        $url = get_term_link($item['term']);
        if (is_wp_error($url)) {
            continue;
        }
        $is = (int) $item['term']->term_id === $current;
        printf(
            '<a class="chip%1$s" href="%2$s"%3$s>%4$s</a>',
            $is ? ' is-current' : '',
            esc_url($url),
            $is ? ' aria-current="page"' : '',
            esc_html($item['label'])
        );
    }
    echo '</nav>';
}

/** The date a single post shows: '' when hidden, else the published or last updated date as <time>. */
function stackless_theme_single_date(): string
{
    $mode = stackless_theme_option('stackless_single_date');
    if ($mode === 'hidden') {
        return '';
    }
    if ($mode === 'updated' && get_the_modified_date('U') > get_the_date('U')) {
        return sprintf(
            '<time datetime="%1$s">%2$s</time>',
            esc_attr(get_the_modified_date(DATE_W3C)),
            /* translators: %s: date the post was last updated */
            esc_html(sprintf(__('Updated %s', 'stackless-theme'), get_the_modified_date()))
        );
    }
    return sprintf('<time datetime="%1$s">%2$s</time>', esc_attr(get_the_date(DATE_W3C)), esc_html(get_the_date()));
}

/** Whether the current post was updated on a later day than it was published, by the site's calendar. */
function stackless_theme_post_was_updated(): bool
{
    $updated = (int) get_post_modified_time('Ymd') > (int) get_post_time('Ymd');
    return (bool) apply_filters('stackless_theme_post_was_updated', $updated, (int) get_the_ID());
}

/**
 * The dates in a single post's byline, in order: 'date' (see stackless_theme_single_date()) and,
 * when Original publish date is placed beside the updated date, 'published'.
 *
 * @return array<string, string>
 */
function stackless_theme_single_dates(): array
{
    $dates = ['date' => stackless_theme_single_date()];
    $position = stackless_theme_single_original_date_position();
    if (!in_array($position, ['byline-before', 'byline-after'], true) || stackless_theme_option('stackless_single_date') !== 'updated' || !stackless_theme_post_was_updated()) {
        return $dates;
    }
    $published = ['published' => sprintf(
        '<time datetime="%1$s">%2$s</time>',
        esc_attr(get_the_date(DATE_W3C)),
        /* translators: %s: date the post was first published */
        esc_html(sprintf(__('Published %s', 'stackless-theme'), get_the_date()))
    )];
    return $position === 'byline-before' ? $published + $dates : $dates + $published;
}

/** The original publish date sentence used while its Customizer text is empty. */
function stackless_theme_original_date_default_text(): string
{
    /* translators: keep {published} as it is: the theme puts the date there. {updated} works too, for the date of the last update. */
    return __('This post was originally published on {published}.', 'stackless-theme');
}

/** The sentence with an updated post's original publish date, escaped, or '' for a post that was not updated. */
function stackless_theme_original_date_html(array $context = []): string
{
    if (!stackless_theme_post_was_updated()) {
        return '';
    }
    $text = trim((string) stackless_theme_option('stackless_single_original_date_text'))
        ?: stackless_theme_text('original_date', stackless_theme_original_date_default_text(), $context);
    return strtr(esc_html($text), [
        '{published}' => sprintf('<time datetime="%1$s">%2$s</time>', esc_attr(get_the_date(DATE_W3C)), esc_html(get_the_date())),
        '{updated}' => sprintf('<time datetime="%1$s">%2$s</time>', esc_attr(get_the_modified_date(DATE_W3C)), esc_html(get_the_modified_date())),
    ]);
}

/** Related items below a custom post type single, when its count is above 0. */
add_action('stackless_theme_after_singular', 'stackless_theme_cpt_related');
function stackless_theme_cpt_related(): void
{
    if (!stackless_theme_is_custom_single()) {
        return;
    }
    $type = (string) get_post_type();
    $count = min(STACKLESS_THEME_RELATED_MAX, stackless_theme_cpt_option($type, 'related'));
    if ($count < 1) {
        return;
    }
    $object = get_post_type_object($type);
    $prev = !empty($GLOBALS['stackless_theme_in_related_posts']);
    $GLOBALS['stackless_theme_in_related_posts'] = true;
    try {
        stackless_theme_template_part('template-parts/related', 'posts', [
            'post_type' => $type,
            'count' => $count,
            /* translators: %s: post type name, e.g. "Case studies" */
            'title' => sprintf(__('More %s', 'stackless-theme'), $object ? (string) $object->labels->name : ''),
        ]);
    } finally {
        $GLOBALS['stackless_theme_in_related_posts'] = $prev;
    }
}

/* ------------------------------------------------------------------ Customizer */

add_action('customize_register', 'stackless_theme_content_customize_register', 12);
function stackless_theme_content_customize_register(WP_Customize_Manager $wp_customize): void
{
    require_once STACKLESS_THEME_DIR . '/inc/customizer-controls.php';
    $defaults = stackless_theme_option_defaults();
    $group = static function (string $id, string $section, int $priority, string $icon, string $label, string $help = '') use ($wp_customize): void {
        $wp_customize->add_control(new Stackless_Theme_Heading_Control($wp_customize, 'stackless_group_' . $id, [
            'label' => $label,
            'description' => $help,
            'icon' => $icon,
            'section' => $section,
            'settings' => [],
            'priority' => $priority,
        ]));
    };
    $add = static function (string $id, string $section, array $control, string $sanitize, string $transport = 'refresh') use ($wp_customize, $defaults): void {
        $wp_customize->add_setting($id, ['default' => $defaults[$id], 'sanitize_callback' => $sanitize, 'transport' => $transport]);
        if (isset($control['class'])) {
            $class = $control['class'];
            unset($control['class']);
            $wp_customize->add_control(new $class($wp_customize, $id, ['section' => $section] + $control));
        } else {
            $wp_customize->add_control($id, ['section' => $section] + $control);
        }
    };
    $check = static function (string $id, string $section, string $label, string $description = '', int $priority = 10) use ($add): void {
        $add($id, $section, array_filter(['label' => $label, 'description' => $description, 'type' => 'checkbox', 'priority' => $priority]), 'rest_sanitize_boolean');
    };

    /* Blog and archives (the section is registered in customizer.php). */
    $blog = 'stackless_theme';
    $group('blog_layout', $blog, 1, 'layout-grid', __('Layout and cards', 'stackless-theme'), __('Grid columns, card style and image ratio.', 'stackless-theme'));
    if ($ctrl = $wp_customize->get_control('stackless_blog_sidebar')) {
        $ctrl->priority = 2;
    }
    $add('stackless_archive_layout', $blog, [
        'class' => 'Stackless_Theme_Choice_Control',
        'label' => __('Post list layout', 'stackless-theme'),
        'priority' => 3,
        'choices' => [
            'list' => __('List', 'stackless-theme'),
            'grid-2' => __('2 columns', 'stackless-theme'),
            'grid-3' => __('3 columns', 'stackless-theme'),
        ],
        'description' => __('Grids drop to fewer columns on smaller screens and beside the sidebar.', 'stackless-theme'),
    ], 'stackless_theme_sanitize_archive_layout');
    $add('stackless_archive_card_style', $blog, [
        'class' => 'Stackless_Theme_Choice_Control',
        'label' => __('Card style', 'stackless-theme'),
        'priority' => 4,
        'choices' => [
            'card' => __('Card', 'stackless-theme'),
            'plain' => __('Plain', 'stackless-theme'),
            'elevated' => __('Elevated', 'stackless-theme'),
        ],
    ], 'stackless_theme_sanitize_archive_card_style');
    $add('stackless_archive_image_ratio', $blog, [
        'class' => 'Stackless_Theme_Choice_Control',
        'label' => __('Featured image ratio', 'stackless-theme'),
        'description' => __('Keeps grid cards even when images have mixed dimensions.', 'stackless-theme'),
        'priority' => 5,
        'choices' => [
            '' => __('Default', 'stackless-theme'),
            '16/9' => '16:9',
            '4/3' => '4:3',
            '3/2' => '3:2',
            '1/1' => '1:1',
            'auto' => __('Original', 'stackless-theme'),
        ],
    ], 'stackless_theme_sanitize_archive_image_ratio', 'postMessage');

    $group('blog_card', $blog, 20, 'list-details', __('Card content', 'stackless-theme'), __('What each post card displays.', 'stackless-theme'));
    $check('stackless_archive_image', $blog, __('Featured images', 'stackless-theme'), '', 21);
    $check('stackless_archive_category', $blog, __('Category label', 'stackless-theme'), __('Shows the primary category above the card title.', 'stackless-theme'), 22);
    $check('stackless_archive_meta', $blog, __('Date and author', 'stackless-theme'), '', 23);
    $check('stackless_archive_reading_time', $blog, __('Reading time', 'stackless-theme'), '', 24);
    $check('stackless_archive_excerpt', $blog, __('Excerpts', 'stackless-theme'), '', 25);
    $add('stackless_excerpt_length', $blog, [
        'class' => 'Stackless_Theme_Range_Control',
        'label' => __('Excerpt length', 'stackless-theme'),
        'description' => __('Words for generated excerpts. A handwritten excerpt shows in full. Default 28.', 'stackless-theme'),
        'priority' => 26,
        'start' => '28',
        'input_attrs' => ['min' => 10, 'max' => 80, 'step' => 1, 'placeholder' => '28'],
    ], 'stackless_theme_sanitize_excerpt_length');
    $check('stackless_archive_read_more', $blog, __('"Read more" link', 'stackless-theme'), '', 27);
    $add('stackless_archive_read_more_text', $blog, [
        'label' => __('"Read more" label', 'stackless-theme'),
        'priority' => 28,
        'type' => 'text',
        'input_attrs' => ['placeholder' => __('Read more', 'stackless-theme')],
        'active_callback' => static function (): bool {
            return (bool) stackless_theme_option('stackless_archive_read_more');
        },
    ], 'sanitize_text_field');

    $group('blog_header', $blog, 40, 'news', __('Archive header and pagination', 'stackless-theme'), __('Titles, descriptions, subcategories and page links.', 'stackless-theme'));
    $check('stackless_archive_prefix', $blog, __('Archive type before the title', 'stackless-theme'), __('"Category: Design" instead of "Design".', 'stackless-theme'), 41);
    $check('stackless_archive_description', $blog, __('Category and tag descriptions', 'stackless-theme'), __('Shown under the archive title when the term has one.', 'stackless-theme'), 42);
    $check('stackless_archive_subcategories', $blog, __('Subcategories on category archives', 'stackless-theme'), __('Links to the subcategories under the title. A subcategory shows the others beside it and a link back to its parent. Empty categories stay hidden.', 'stackless-theme'), 43);
    $add('stackless_archive_pagination', $blog, [
        'class' => 'Stackless_Theme_Choice_Control',
        'label' => __('Pagination style', 'stackless-theme'),
        'priority' => 44,
        'choices' => [
            'numbers' => __('Page numbers', 'stackless-theme'),
            'prev-next' => __('Previous / Next', 'stackless-theme'),
        ],
    ], 'stackless_theme_sanitize_archive_pagination');

    /* Single posts */
    $single = 'stackless_theme_single';
    $group('single_layout', $single, 1, 'article', __('Layout and header', 'stackless-theme'), __('Sidebar placement and how the post opens.', 'stackless-theme'));
    $add('stackless_single_layout', $single, [
        'class' => 'Stackless_Theme_Choice_Control',
        'label' => __('Layout', 'stackless-theme'),
        'priority' => 2,
        'choices' => [
            'centered' => __('Centered', 'stackless-theme'),
            'sidebar-right' => __('Sidebar right', 'stackless-theme'),
            'sidebar-left' => __('Sidebar left', 'stackless-theme'),
        ],
        'description' => __('The sidebar shows the Single post widget area, or the Blog one while that is empty. It moves below the post on phones.', 'stackless-theme'),
    ], 'stackless_theme_sanitize_single_layout');
    $wp_customize->add_setting('stackless_single_sidebar_sticky', ['default' => true, 'sanitize_callback' => 'rest_sanitize_boolean']);
    $wp_customize->add_control('stackless_single_sidebar_sticky', [
        'label' => __('Keep the sidebar in view while scrolling', 'stackless-theme'),
        'description' => __('The last widget stays in view below the header on screens tall enough for it; the widgets above it scroll normally.', 'stackless-theme'),
        'section' => $single,
        'priority' => 3,
        'type' => 'checkbox',
        'active_callback' => static function (): bool {
            return stackless_theme_single_layout() !== 'centered' || stackless_theme_option('stackless_single_layout') !== 'centered';
        },
    ]);
    $add('stackless_single_header', $single, [
        'class' => 'Stackless_Theme_Choice_Control',
        'label' => __('Header style', 'stackless-theme'),
        'priority' => 4,
        'choices' => [
            'center' => __('Centered', 'stackless-theme'),
            'left' => __('Left', 'stackless-theme'),
            'image-first' => __('Image first', 'stackless-theme'),
            'image-full' => __('Full hero', 'stackless-theme'),
        ],
        'description' => __('With a sidebar the title is always left-aligned.', 'stackless-theme'),
    ], 'stackless_theme_sanitize_single_header');

    $group('single_meta', $single, 20, 'list-details', __('Meta and featured image', 'stackless-theme'), __('Breadcrumbs, byline, date and featured media.', 'stackless-theme'));
    $providers = array_map(static function (array $provider): string {
        return $provider[0];
    }, stackless_theme_breadcrumb_providers());
    $check(
        'stackless_single_breadcrumbs',
        $single,
        __('Breadcrumbs', 'stackless-theme'),
        $providers
            /* translators: %s: SEO plugin name, e.g. "Rank Math" */
            ? sprintf(__('Uses the breadcrumb trail from %s, with its own settings and schema. Also shown on custom post type singles.', 'stackless-theme'), reset($providers))
            : __('Home / Category / Post title. With Yoast SEO, Rank Math, SEOPress, All in One SEO, The SEO Framework, Slim SEO or Breadcrumb NavXT active, their trail is used instead. Also shown on custom post type singles.', 'stackless-theme'),
        21
    );
    $add('stackless_single_category_position', $single, [
        'label' => __('Category', 'stackless-theme'),
        'priority' => 22,
        'type' => 'select',
        'choices' => [
            'above' => __('Above the title, as a label', 'stackless-theme'),
            'byline' => __('In the byline, with the author and date', 'stackless-theme'),
            'below' => __('After the post, with the tags', 'stackless-theme'),
            'hidden' => __('Hidden', 'stackless-theme'),
        ],
    ], 'stackless_theme_sanitize_category_position');
    $add('stackless_single_byline_position', $single, [
        'label' => __('Byline (author, date and reading time)', 'stackless-theme'),
        'priority' => 23,
        'type' => 'select',
        'choices' => [
            'below' => __('Below the title', 'stackless-theme'),
            'above' => __('Above the title', 'stackless-theme'),
            'end' => __('After the post', 'stackless-theme'),
        ],
        'description' => __('Pick "In the byline" for the category to keep the two together, or place them apart.', 'stackless-theme'),
    ], 'stackless_theme_sanitize_byline_position');
    $check('stackless_single_standfirst', $single, __('Excerpt under the title', 'stackless-theme'), __('Only for posts with a handwritten excerpt.', 'stackless-theme'), 24);
    $check('stackless_single_author', $single, __('Author photo and name', 'stackless-theme'), '', 25);
    $add('stackless_single_date', $single, [
        'class' => 'Stackless_Theme_Choice_Control',
        'label' => __('Date', 'stackless-theme'),
        'priority' => 26,
        'choices' => [
            'published' => __('Published', 'stackless-theme'),
            'updated' => __('Updated', 'stackless-theme'),
            'hidden' => __('Hidden', 'stackless-theme'),
        ],
        'description' => __('"Updated" shows the published date until the post is edited.', 'stackless-theme'),
    ], 'stackless_theme_sanitize_single_date');
    $add('stackless_single_original_date', $single, [
        'label' => __('Original publish date', 'stackless-theme'),
        'priority' => 26,
        'type' => 'select',
        'choices' => [
            'hidden' => __('Hidden', 'stackless-theme'),
            'content' => __('At the end of the post', 'stackless-theme'),
            'footer' => __('After the tags and author box', 'stackless-theme'),
            'byline-before' => __('In the byline, before the updated date', 'stackless-theme'),
            'byline-after' => __('In the byline, after the updated date', 'stackless-theme'),
        ],
        'description' => __('Only for posts updated on a later day than they were published. The byline choices need Date set to "Updated".', 'stackless-theme'),
    ], 'stackless_theme_sanitize_original_date');
    $add('stackless_single_original_date_text', $single, [
        'label' => __('Original publish date text', 'stackless-theme'),
        'priority' => 26,
        'type' => 'textarea',
        'input_attrs' => ['placeholder' => stackless_theme_original_date_default_text()],
        'description' => __('{published} and {updated} are filled in with the dates. Leave empty for the default text in the site language.', 'stackless-theme'),
        'active_callback' => static function (): bool {
            return in_array(stackless_theme_single_original_date_position(), ['content', 'footer'], true);
        },
    ], 'sanitize_text_field');
    $check('stackless_single_reading_time', $single, __('Reading time', 'stackless-theme'), '', 27);
    $add('stackless_single_image', $single, [
        'class' => 'Stackless_Theme_Choice_Control',
        'label' => __('Featured image', 'stackless-theme'),
        'priority' => 28,
        'choices' => [
            'wide' => __('Wide', 'stackless-theme'),
            'content' => __('Text width', 'stackless-theme'),
            'hidden' => __('Hidden', 'stackless-theme'),
        ],
    ], 'stackless_theme_sanitize_single_image');
    $add('stackless_single_image_ratio', $single, [
        'class' => 'Stackless_Theme_Choice_Control',
        'label' => __('Featured image ratio', 'stackless-theme'),
        'description' => __('Caps tall images so the opening paragraph stays in view.', 'stackless-theme'),
        'priority' => 29,
        'choices' => [
            '' => __('Original', 'stackless-theme'),
            '16/9' => '16:9',
            '21/9' => '21:9',
            '4/3' => '4:3',
            '3/2' => '3:2',
        ],
    ], 'stackless_theme_sanitize_single_image_ratio', 'postMessage');

    $group('single_after', $single, 180, 'tags', __('After the post', 'stackless-theme'), __('Tags, author bio, navigation and related posts.', 'stackless-theme'));
    $check('stackless_single_tags', $single, __('Tags', 'stackless-theme'), '', 181);
    $check('stackless_single_author_box', $single, __('Author box', 'stackless-theme'), __('Photo, name and the biographical info from the user profile.', 'stackless-theme'), 182);
    $check('stackless_single_post_nav', $single, __('Previous and next post links', 'stackless-theme'), '', 183);
    $add('stackless_related_title', $single, [
        'label' => __('Related posts heading', 'stackless-theme'),
        'type' => 'text',
        'input_attrs' => ['placeholder' => __('More from the journal', 'stackless-theme')],
        'priority' => 210,
    ], 'sanitize_text_field', 'postMessage');
    if (isset($wp_customize->selective_refresh)) {
        $wp_customize->selective_refresh->add_partial('stackless_related_title', [
            'selector' => '#related-posts-title',
            'settings' => ['stackless_related_title'],
            'render_callback' => static function (): string {
                return esc_html(trim((string) stackless_theme_option('stackless_related_title')) ?: stackless_theme_text('related_posts_title', __('More from the journal', 'stackless-theme')));
            },
            'fallback_refresh' => true,
        ]);
    }
    $add('stackless_related_columns', $single, [
        'class' => 'Stackless_Theme_Choice_Control',
        'label' => __('Related posts columns', 'stackless-theme'),
        'priority' => 211,
        'choices' => [
            '2' => '2',
            '3' => '3',
            '4' => '4',
        ],
    ], 'stackless_theme_sanitize_related_columns', 'postMessage');
    $check('stackless_related_date', $single, __('Show dates on related posts', 'stackless-theme'), '', 212);

    /* Custom post types: a group of options per type. */
    $types = stackless_theme_custom_post_types();
    $wp_customize->add_section('stackless_theme_cpt', [
        'title' => __('Custom post types', 'stackless-theme'),
        'description' => $types
            ? __('Single and archive layouts for custom post types. Store products have options of their own.', 'stackless-theme')
            : __('No custom post types are registered. Post types added by a plugin, for example portfolio items or case studies, get options here.', 'stackless-theme'),
        'panel' => STACKLESS_THEME_PANEL,
        'priority' => 65,
    ]);
    $cpt_defaults = stackless_theme_cpt_option_defaults();
    $cpt_priority = 10;
    foreach ($types as $type => $object) {
        $name = $object->labels->name;
        $prefix = 'stackless_cpt_' . $type . '_';
        $group('cpt_' . $type, 'stackless_theme_cpt', $cpt_priority++, 'files', $name);
        $wp_customize->add_setting($prefix . 'layout', ['default' => $cpt_defaults['layout'], 'sanitize_callback' => 'stackless_theme_sanitize_single_layout']);
        $wp_customize->add_control(new Stackless_Theme_Choice_Control($wp_customize, $prefix . 'layout', [
            /* translators: %s: post type name */
            'label' => sprintf(__('%s: single layout', 'stackless-theme'), $name),
            'section' => 'stackless_theme_cpt',
            'priority' => $cpt_priority++,
            'choices' => [
                'centered' => __('Centered', 'stackless-theme'),
                'sidebar-right' => __('Sidebar right', 'stackless-theme'),
                'sidebar-left' => __('Sidebar left', 'stackless-theme'),
            ],
        ]));
        if ($object->has_archive) {
            $wp_customize->add_setting($prefix . 'archive_layout', ['default' => $cpt_defaults['archive_layout'], 'sanitize_callback' => 'stackless_theme_sanitize_cpt_archive_layout']);
            $wp_customize->add_control(new Stackless_Theme_Choice_Control($wp_customize, $prefix . 'archive_layout', [
                /* translators: %s: post type name */
                'label' => sprintf(__('%s: archive layout', 'stackless-theme'), $name),
                'section' => 'stackless_theme_cpt',
                'priority' => $cpt_priority++,
                'choices' => [
                    '' => __('Blog default', 'stackless-theme'),
                    'list' => __('List', 'stackless-theme'),
                    'grid-2' => __('2 cols', 'stackless-theme'),
                    'grid-3' => __('3 cols', 'stackless-theme'),
                ],
            ]));
        }
        $labels = [
            /* translators: %s: post type name */
            'image' => sprintf(__('%s: featured image', 'stackless-theme'), $name),
            /* translators: %s: post type name */
            'meta' => sprintf(__('%s: date and author', 'stackless-theme'), $name),
            /* translators: %s: post type name */
            'nav' => sprintf(__('%s: previous and next links', 'stackless-theme'), $name),
        ];
        foreach ($labels as $key => $label) {
            $wp_customize->add_setting($prefix . $key, ['default' => $cpt_defaults[$key], 'sanitize_callback' => 'rest_sanitize_boolean']);
            $wp_customize->add_control($prefix . $key, ['label' => $label, 'section' => 'stackless_theme_cpt', 'priority' => $cpt_priority++, 'type' => 'checkbox']);
        }
        $wp_customize->add_setting($prefix . 'related', ['default' => 0, 'sanitize_callback' => 'stackless_theme_sanitize_related_count']);
        $wp_customize->add_control(new Stackless_Theme_Range_Control($wp_customize, $prefix . 'related', [
            /* translators: %s: post type name */
            'label' => sprintf(__('%s: related items', 'stackless-theme'), $name),
            'description' => __('Shown below each single, sharing a category or term first. 0 hides them.', 'stackless-theme'),
            'section' => 'stackless_theme_cpt',
            'priority' => $cpt_priority++,
            'start' => '0',
            'input_attrs' => ['min' => 0, 'max' => STACKLESS_THEME_RELATED_MAX, 'step' => 1, 'placeholder' => '0'],
        ]));
    }
}
