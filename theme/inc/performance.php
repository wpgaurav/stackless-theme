<?php
/**
 * Performance: Customize > Stackless Theme > Performance.
 *
 * Each option takes out something WordPress adds to every page that a site on this theme may not
 * need. All are off by default, so updating the theme changes nothing until a box is ticked. Every
 * setting is a theme mod named stackless_perf_*, and every change is front end only: wp-admin, the
 * block editor and the Customizer pane keep what WordPress gives them.
 *
 * Stackless Theme Pro adds store and loading options to the same section.
 *
 * @package Stackless_Theme
 */

defined('ABSPATH') || exit;

const STACKLESS_THEME_PERFORMANCE_SECTION = 'stackless_theme_performance';

/**
 * Option => default. What removes something is off and waits for the site owner. Compiled CSS is on:
 * it prints the same rules in the same order, from files written when settings or posts are saved.
 */
function stackless_theme_performance_defaults(): array
{
    return [
        'stackless_perf_emoji' => false,
        'stackless_perf_head_links' => false,
        'stackless_perf_embeds' => false,
        'stackless_perf_body_classes' => false,
        'stackless_perf_post_classes' => false,
        'stackless_perf_feed_links' => false,
        'stackless_perf_dashicons' => false,
        'stackless_perf_jquery_migrate' => false,
        'stackless_perf_global_styles' => 'inline',
        'stackless_perf_block_css' => true,
        'stackless_perf_stylesheets' => 'bundle',
        'stackless_perf_search_on_demand' => false,
        'stackless_perf_unused_css' => 'off',
        'stackless_perf_unused_css_full' => true,
        'stackless_perf_unused_css_keep' => '',
        'stackless_perf_unused_css_skip' => '',
        'stackless_perf_delay_js_timeout' => 5,
        'stackless_perf_comments_on_demand' => false,
        'stackless_perf_content_visibility' => false,
        'stackless_perf_early_hints' => false,
        'stackless_perf_delay_js' => 'off',
        'stackless_perf_delay_js_add' => '',
        'stackless_perf_delay_js_skip' => '',
        'stackless_perf_image_sizes' => false,
        'stackless_perf_font_fallbacks' => false,
        'stackless_perf_svg_sprite' => false,
    ];
}

/** How WordPress' global styles (theme.json CSS) reach the page: 'inline', 'file' or 'preload'. */
function stackless_theme_sanitize_global_styles($value): string
{
    return in_array($value, ['inline', 'file', 'preload'], true) ? $value : 'inline';
}

add_filter('stackless_theme_option_defaults', static function (array $defaults): array {
    return $defaults + stackless_theme_performance_defaults();
});

/** Whether a performance option is on. Filter stackless_theme_option_{key} to force one. */
function stackless_theme_performance(string $key): bool
{
    return (bool) stackless_theme_option('stackless_perf_' . $key);
}

/* ------------------------------------------------------------------ Customizer */

add_action('customize_register', 'stackless_theme_performance_customize', 11);
function stackless_theme_performance_customize(WP_Customize_Manager $wp_customize): void
{
    require_once STACKLESS_THEME_DIR . '/inc/customizer-controls.php';
    $section = STACKLESS_THEME_PERFORMANCE_SECTION;
    $wp_customize->add_section($section, [
        'title' => __('Performance', 'stackless-theme'),
        'description' => __('Leave out what WordPress adds to every page that this site does not need, and load the rest sooner. All but compiled CSS start off, and none touch wp-admin. If something stops working, untick the last one you ticked.', 'stackless-theme'),
        'panel' => STACKLESS_THEME_PANEL,
        // After Custom code (100); without a store plugin the theme's last section sits lower still.
        'priority' => 110,
    ]);
    // Theme controls sit below 200; Stackless Theme Pro adds its own from 200.

    $heading = static function (string $id, int $priority, string $icon, string $label, string $help) use ($wp_customize, $section): void {
        $wp_customize->add_control(new Stackless_Theme_Heading_Control($wp_customize, 'stackless_perf_group_' . $id, [
            'label' => $label,
            'description' => $help,
            'icon' => $icon,
            'section' => $section,
            'settings' => [],
            'priority' => $priority,
        ]));
    };
    $checkbox = static function (string $id, int $priority, string $label, string $description) use ($wp_customize, $section): void {
        $wp_customize->add_setting($id, ['default' => stackless_theme_performance_defaults()[$id], 'sanitize_callback' => 'rest_sanitize_boolean']);
        $wp_customize->add_control($id, [
            'label' => $label,
            'description' => $description,
            'section' => $section,
            'type' => 'checkbox',
            'priority' => $priority,
        ]);
    };
    $radio = static function (string $id, int $priority, string $default, string $sanitize, string $label, string $description, array $choices) use ($wp_customize, $section): void {
        $wp_customize->add_setting($id, ['default' => $default, 'sanitize_callback' => $sanitize]);
        $wp_customize->add_control($id, [
            'label' => $label,
            'description' => $description,
            'section' => $section,
            'type' => 'radio',
            'priority' => $priority,
            'choices' => $choices,
        ]);
    };

    /* Leave out */
    $heading('trim', 5, 'eye-off', __('Leave out', 'stackless-theme'), __('Markup and files WordPress adds to every page.', 'stackless-theme'));
    $checkbox('stackless_perf_emoji', 10, __('Leave out the emoji script', 'stackless-theme'), __('Browsers draw emoji themselves. Saves a 23 KB script on every page.', 'stackless-theme'));
    $checkbox('stackless_perf_head_links', 15, __('Leave out extra head links', 'stackless-theme'), __('Old blog-editor links (RSD, Windows Live Writer), the shortlink, the REST API link and the WordPress version tag. The REST API itself keeps working.', 'stackless-theme'));
    $checkbox('stackless_perf_feed_links', 20, __('Leave out comment feed and next/previous post links', 'stackless-theme'), __('The head links to the comments feeds and the rel next/prev links between single posts, which search engines no longer use. The main RSS feed link and the feeds themselves stay.', 'stackless-theme'));
    $checkbox('stackless_perf_embeds', 25, __('Stop other sites embedding your posts as cards', 'stackless-theme'), __('Other WordPress sites show a plain link to your posts instead of a card. Your own YouTube, X and other embeds keep working.', 'stackless-theme'));
    $checkbox('stackless_perf_body_classes', 30, __('Shorter body class list', 'stackless-theme'), __('Drops classes that name one item, like postid-42 or category-news, the theme-name classes and the folder and file-name copies of a page template class. Classes the theme and store plugins use stay, and so does any class your Additional CSS or header and footer code mentions.', 'stackless-theme'));
    $checkbox('stackless_perf_post_classes', 35, __('Shorter post class list', 'stackless-theme'), __('Drops post-42, status-publish, format-standard, hentry and a class for every category and tag from each post and card. The post type, sticky and featured-image classes stay; store products keep all of theirs, and so does any class your Additional CSS or header and footer code mentions.', 'stackless-theme'));
    $checkbox('stackless_perf_dashicons', 40, __('Dashicons only for signed-in users', 'stackless-theme'), __('The 36 KB admin icon font is left off for visitors; signed-in users keep it for the admin bar. A plugin\'s front-end Dashicons disappear for visitors.', 'stackless-theme'));
    $checkbox('stackless_perf_jquery_migrate', 45, __('Leave out jQuery Migrate', 'stackless-theme'), __('A 13 KB helper for jQuery code from before 2016. The theme uses no jQuery. If a slider, form or popup breaks, untick this.', 'stackless-theme'));

    /* Stylesheets */
    $heading('css', 50, 'code', __('Stylesheets', 'stackless-theme'), __('How CSS reaches the page.', 'stackless-theme'));
    $radio('stackless_perf_global_styles', 55, 'inline', 'stackless_theme_sanitize_global_styles', __('Global styles', 'stackless-theme'), __('The CSS WordPress builds from theme.json (the global-styles-inline-css block). As a file, browsers cache it between pages; preloading asks for it early. The file is rebuilt by itself whenever the styles change.', 'stackless-theme'), [
        'inline' => __('Inline in every page (WordPress default)', 'stackless-theme'),
        'file' => __('A cached file', 'stackless-theme'),
        'preload' => __('A cached file, preloaded', 'stackless-theme'),
    ]);
    $checkbox('stackless_perf_block_css', 60, __('One stylesheet for each page\'s blocks', 'stackless-theme'), __('Each time a post or page is saved, the CSS of the Stackless blocks it uses is joined into one cached file, linked in the head in place of a separate style for every block. Posts saved before you tick this get their file on their next visit, and a theme update rebuilds them the same way. Blocks outside the content keep their own styles.', 'stackless-theme'));
    $radio('stackless_perf_stylesheets', 65, 'bundle', 'stackless_theme_sanitize_stylesheets', __('Theme stylesheets', 'stackless-theme'), __('How the theme\'s and Stackless Theme Pro\'s CSS reaches the page. Compiled files hold your Customizer settings too and are written again each time you save them. Other plugins\' styles print where they always did, so nothing changes order.', 'stackless-theme'), [
        'bundle' => __('One compiled stylesheet for the theme (default)', 'stackless-theme'),
        'files' => __('Separate files, with inline styles compiled into them', 'stackless-theme'),
        'default' => __('Separate files, small ones and settings inline (WordPress way)', 'stackless-theme'),
    ]);
    $radio('stackless_perf_unused_css', 70, 'off', 'stackless_theme_sanitize_unused_css', __('Unused CSS', 'stackless-theme'), __('Each page first gets only the theme rules that can match something on it: its classes, ids and elements, and every class its scripts can add. Works on the theme\'s and Stackless Theme Pro\'s stylesheets and WordPress\' global and block styles; other plugins\' CSS is untouched. Inline puts the trimmed CSS in the page, so the theme costs no render-blocking request. Cart, checkout and account pages are left whole.', 'stackless-theme'), [
        'off' => __('Keep every rule (default)', 'stackless-theme'),
        'files' => __('Trimmed cached files per page', 'stackless-theme'),
        'inline' => __('Trimmed and inline in the page (critical CSS)', 'stackless-theme'),
    ]);
    $active_unused = static function (): bool {
        return stackless_theme_sanitize_unused_css(get_theme_mod('stackless_perf_unused_css', 'off')) !== 'off';
    };
    $wp_customize->add_setting('stackless_perf_unused_css_full', ['default' => true, 'sanitize_callback' => 'rest_sanitize_boolean']);
    $wp_customize->add_control('stackless_perf_unused_css_full', [
        'label' => __('Then load the full stylesheets in the background', 'stackless-theme'),
        'description' => __('After the page shows, the complete stylesheets arrive without holding anything up and switch on together, so anything a script adds later (a popup, a lazy widget, another site\'s embed) is styled as before. Leave this on unless you have tested every page.', 'stackless-theme'),
        'section' => $section,
        'type' => 'checkbox',
        'priority' => 71,
        'active_callback' => $active_unused,
    ]);
    foreach ([
        'stackless_perf_unused_css_keep' => [72, __('Always keep these classes', 'stackless-theme'), __('One per line, without the dot: is-open, or a prefix with a star like slider-*. Start with # for an id. Rules that need them stay in every page.', 'stackless-theme'), 'stackless_theme_sanitize_word_list'],
        'stackless_perf_unused_css_skip' => [73, __('Leave these pages whole', 'stackless-theme'), __('One path per line, like /pricing/ or /docs/* for a whole section. These pages load every rule, as with Off.', 'stackless-theme'), 'stackless_theme_sanitize_word_list'],
    ] as $id => [$priority, $label, $description, $sanitize]) {
        $wp_customize->add_setting($id, ['default' => '', 'sanitize_callback' => $sanitize]);
        $wp_customize->add_control($id, [
            'label' => $label,
            'description' => $description,
            'section' => $section,
            'type' => 'textarea',
            'priority' => $priority,
            'input_attrs' => ['rows' => 3, 'spellcheck' => 'false'],
            'active_callback' => $active_unused,
        ]);
    }

    /* Loading */
    $heading('loading', 80, 'bolt', __('Loading', 'stackless-theme'), __('What waits until it is needed, and what starts early.', 'stackless-theme'));
    $checkbox('stackless_perf_search_on_demand', 85, __('Load search when a visitor reaches for it', 'stackless-theme'), __('The search overlay\'s styles and script load when the search button is hovered, focused or tapped (or Cmd/Ctrl+K pressed), instead of on every page. The first open waits a moment for them. Not used with the sidebar header, whose search field shows all the time.', 'stackless-theme'));
    $checkbox('stackless_perf_comments_on_demand', 90, __('Load comments when a visitor reaches them', 'stackless-theme'), __('The reply script loads on the first touch of the comment section, and the comments stylesheet stops holding up the first paint. A reply link pressed first still opens the form under its comment.', 'stackless-theme'));
    $checkbox('stackless_perf_content_visibility', 95, __('Skip drawing the footer and comments until they are near', 'stackless-theme'), __('The browser leaves the footer and comment section undrawn while they are far below the screen (content-visibility), so long pages show sooner. They are drawn normally a screen before they come into view, and at once when a link points into them.', 'stackless-theme'));
    $checkbox('stackless_perf_early_hints', 100, __('Send preload headers', 'stackless-theme'), __('The page\'s stylesheets, fonts and lead image also go out as a Link header, so browsers fetch them before reading the page. CDNs with Early Hints (Cloudflare) send them ahead of the page itself.', 'stackless-theme'));
    $radio('stackless_perf_delay_js', 105, 'off', 'stackless_theme_sanitize_delay_js', __('Third-party scripts', 'stackless-theme'), __('Scripts that wait run in page order on the first scroll, tap, click or key press, or a few seconds after the page has loaded, whichever comes first. Consent banners, payment and captcha scripts never wait.', 'stackless-theme'), [
        'off' => __('Load with the page (default)', 'stackless-theme'),
        'known' => __('Delay known trackers, pixels and chat widgets', 'stackless-theme'),
        'all' => __('Delay every script from another site', 'stackless-theme'),
    ]);
    $wp_customize->add_setting('stackless_perf_delay_js_timeout', ['default' => 5, 'sanitize_callback' => 'stackless_theme_sanitize_delay_timeout']);
    $wp_customize->add_control('stackless_perf_delay_js_timeout', [
        'label' => __('Run them anyway after', 'stackless-theme'),
        'description' => __('Seconds after the page has loaded. Analytics then count visitors who read without touching the page.', 'stackless-theme'),
        'section' => $section,
        'type' => 'select',
        'priority' => 107,
        'choices' => [
            0 => __('Never: wait for an interaction', 'stackless-theme'),
            2 => __('2 seconds', 'stackless-theme'),
            5 => __('5 seconds (default)', 'stackless-theme'),
            10 => __('10 seconds', 'stackless-theme'),
        ],
        'active_callback' => static function (): bool {
            return stackless_theme_sanitize_delay_js(get_theme_mod('stackless_perf_delay_js', 'off')) !== 'off';
        },
    ]);
    foreach ([
        'stackless_perf_delay_js_add' => [110, __('Also delay', 'stackless-theme'), __('One per line: a word from a script\'s address or code, like widget.example.com or initChat(.', 'stackless-theme')],
        'stackless_perf_delay_js_skip' => [115, __('Never delay', 'stackless-theme'), __('One per line. Wins over everything above.', 'stackless-theme')],
    ] as $id => [$priority, $label, $description]) {
        $wp_customize->add_setting($id, ['default' => '', 'sanitize_callback' => 'stackless_theme_sanitize_word_list']);
        $wp_customize->add_control($id, [
            'label' => $label,
            'description' => $description,
            'section' => $section,
            'type' => 'textarea',
            'priority' => $priority,
            'input_attrs' => ['rows' => 3, 'spellcheck' => 'false'],
            'active_callback' => static function (): bool {
                return stackless_theme_sanitize_delay_js(get_theme_mod('stackless_perf_delay_js', 'off')) !== 'off';
            },
        ]);
    }

    /* Images, fonts and icons */
    $heading('media', 120, 'photo', __('Images, fonts and icons', 'stackless-theme'), __('Fewer bytes for what every page shows.', 'stackless-theme'));
    $checkbox('stackless_perf_image_sizes', 125, __('Image sizes from the layout', 'stackless-theme'), __('Tells browsers how wide each image really shows: the content column, the wide width, a card in a grid. They download a smaller file instead of one sized for the whole screen.', 'stackless-theme'));
    $checkbox('stackless_perf_font_fallbacks', 130, __('Fallback font sized like the web font', 'stackless-theme'), __('While an included font loads, text shows in a system font stretched to take the same room, so lines do not jump when the font arrives.', 'stackless-theme'));
    $checkbox('stackless_perf_svg_sprite', 135, __('One SVG sprite for icons', 'stackless-theme'), __('Each theme icon\'s drawing prints once at the end of the page and every use points to it, so a page with many icons is lighter.', 'stackless-theme'));
}

/* ------------------------------------------------------------------ Cached CSS files */

/**
 * How long a cached CSS file (uploads/stackless) stays after its last use. Pages a CDN or page
 * cache still serves keep linking the file names they were built with, so a file must outlive
 * any cached copy of a page that links it. Filter stackless_theme_css_cache_ttl (seconds).
 */
function stackless_theme_css_cache_ttl(): int
{
    return max(DAY_IN_SECONDS, (int) apply_filters('stackless_theme_css_cache_ttl', 90 * DAY_IN_SECONDS));
}

/**
 * Whether cached CSS files can be served from uploads: the folder's URL is on this site's own host.
 * An uploads URL on another host (offloaded media, a push CDN) may not serve files written here, so
 * the cached-file options then stand down and stylesheets load as usual. A pull CDN that mirrors
 * the site can opt in with the stackless_theme_css_cache_usable filter.
 */
function stackless_theme_css_cache_usable(): bool
{
    static $usable = null;
    if ($usable === null) {
        $uploads = (string) wp_parse_url((string) wp_upload_dir(null, false)['baseurl'], PHP_URL_HOST);
        $hosts = array_filter([(string) wp_parse_url(home_url(), PHP_URL_HOST), (string) wp_parse_url(site_url(), PHP_URL_HOST)]);
        $usable = (bool) apply_filters('stackless_theme_css_cache_usable', $uploads !== '' && in_array(strtolower($uploads), array_map('strtolower', $hosts), true));
    }
    return $usable;
}

/** Marks a cached file as in use: its modified time moves to now, at most once a day. */
function stackless_theme_css_cache_touch(string $path): void
{
    $modified = @filemtime($path);
    if ($modified !== false && $modified < time() - DAY_IN_SECONDS) {
        @touch($path); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- best effort.
    }
}

/** At most once a day, removes the cached files in $dir that no page has used for the TTL. */
function stackless_theme_css_cache_prune(string $dir): void
{
    $key = 'stackless_theme_css_pruned_' . substr(md5($dir), 0, 8);
    if ((int) get_option($key, 0) > time() - DAY_IN_SECONDS || !is_dir($dir)) {
        return;
    }
    // Autoloaded: it is read on every front-end view that links a cached file.
    update_option($key, time(), true);
    $cutoff = time() - stackless_theme_css_cache_ttl();
    foreach ((array) glob(trailingslashit($dir) . '*.css') as $file) {
        $modified = @filemtime((string) $file);
        if ($modified !== false && $modified < $cutoff) {
            wp_delete_file((string) $file);
        }
    }
}

/* ------------------------------------------------------------------ Front end */

/**
 * On `wp`, the first front-end action after the Customizer has applied its preview values and
 * before the head, the header links (template_redirect) or any style is printed.
 */
add_action('wp', 'stackless_theme_performance_init', 0);
function stackless_theme_performance_init(): void
{
    if (stackless_theme_performance('emoji')) {
        remove_action('wp_head', 'print_emoji_detection_script', 7);
        remove_action('wp_print_styles', 'print_emoji_styles');
        remove_action('wp_enqueue_scripts', 'wp_enqueue_emoji_styles');
        add_filter('emoji_svg_url', '__return_false');
        add_filter('wp_resource_hints', 'stackless_theme_performance_emoji_hints', 10, 2);
        // Feeds and email keep their emoji as images (wp_staticize_emoji): those readers may not draw them.
    }

    if (stackless_theme_performance('head_links')) {
        remove_action('wp_head', 'rsd_link');
        remove_action('wp_head', 'wlwmanifest_link');
        remove_action('wp_head', 'wp_shortlink_wp_head');
        remove_action('template_redirect', 'wp_shortlink_header', 11);
        remove_action('wp_head', 'wp_generator');
        remove_action('wp_head', 'rest_output_link_wp_head');
        remove_action('template_redirect', 'rest_output_link_header', 11);
        foreach (['rss2_head', 'atom_head', 'rdf_header', 'rss_head', 'comments_atom_head', 'commentsrss2_head', 'opml_head', 'app_head'] as $feed) {
            remove_action($feed, 'the_generator');
        }
    }

    if (stackless_theme_performance('feed_links')) {
        add_filter('feed_links_show_comments_feed', '__return_false');
        add_filter('feed_links_extra_show_post_comments_feed', '__return_false');
        remove_action('wp_head', 'adjacent_posts_rel_link_wp_head');
    }

    if (stackless_theme_performance('embeds')) {
        remove_action('wp_head', 'wp_oembed_add_discovery_links');
        remove_action('wp_head', 'wp_oembed_add_host_js');
        add_action('wp_enqueue_scripts', static function (): void {
            wp_dequeue_script('wp-embed');
        }, 100);
    }
}

/**
 * The body classes WordPress adds that name one object (an ID or a slug), plus the default-template,
 * post-format "standard" and theme-name classes. Built from the query rather than matched by
 * pattern, so a plugin's own class that happens to look similar is never touched.
 */
function stackless_theme_performance_noisy_body_classes(): array
{
    $drop = ['wp-theme-' . sanitize_html_class(get_template()), 'theme-' . sanitize_html_class(get_template())];
    if (is_child_theme()) {
        $drop[] = 'wp-child-theme-' . sanitize_html_class(get_stylesheet());
    }

    $object = get_queried_object();
    $id = (int) get_queried_object_id();
    if (is_singular() && $object instanceof WP_Post) {
        $type = sanitize_html_class($object->post_type);
        $drop[] = 'postid-' . $id;
        $drop[] = 'page-id-' . $id;
        $drop[] = 'attachmentid-' . $id;
        $drop[] = $type . '-template-default';
        $drop[] = 'page-template-default';
        $drop[] = 'single-format-standard';
        if ($object->post_parent) {
            $drop[] = 'parent-pageid-' . (int) $object->post_parent;
        }
        // A template in a folder gets a class per folder and one for its whole path on top of
        // {type}-template and {type}-template-{file}; only those two stay.
        $template = (string) get_page_template_slug($object);
        if ($template !== '' && is_page_template($template)) {
            $parts = explode('/', $template);
            array_pop($parts);
            foreach ($parts as $part) {
                $drop[] = $type . '-template-' . sanitize_html_class(str_replace(['.', '/'], '-', basename($part, '.php')));
            }
            $drop[] = $type . '-template-' . sanitize_html_class(str_replace('.', '-', $template));
        }
    } elseif ($object instanceof WP_Term) {
        $tax = $object->taxonomy === 'post_tag' ? 'tag' : ($object->taxonomy === 'category' ? 'category' : 'term');
        $slug = sanitize_html_class($object->slug, (string) $object->term_id);
        $drop[] = $tax . '-' . $slug;
        $drop[] = $tax . '-' . $object->term_id;
    } elseif ($object instanceof WP_User) {
        $drop[] = 'author-' . sanitize_html_class($object->user_nicename, (string) $object->ID);
        $drop[] = 'author-' . $object->ID;
    }

    $paged = (int) get_query_var('paged');
    if ($paged > 1) {
        $drop[] = 'paged-' . $paged;
        foreach (['single', 'page', 'category', 'tag', 'date', 'author', 'search', 'attachment'] as $where) {
            $drop[] = $where . '-paged-' . $paged;
        }
        if (is_post_type_archive()) {
            $pt = get_query_var('post_type');
            $pt = is_array($pt) ? (string) reset($pt) : (string) $pt;
            if ($pt !== '') {
                $drop[] = sanitize_html_class($pt) . '-paged-' . $paged;
            }
        }
    }

    return (array) apply_filters('stackless_theme_performance_body_classes_removed', $drop);
}

/** Runs last, after the theme, store plugins and Pro have added theirs. */
add_filter('body_class', 'stackless_theme_performance_body_class', PHP_INT_MAX);
function stackless_theme_performance_body_class(array $classes): array
{
    if (!stackless_theme_performance('body_classes') || is_admin()) {
        return $classes;
    }
    $drop = array_diff(stackless_theme_performance_noisy_body_classes(), stackless_theme_performance_own_class_names());
    return array_values(array_diff(array_unique($classes), $drop));
}

/**
 * Class names the site's own code mentions: Additional CSS and the theme's header and footer code.
 * The shorter class lists never take one of these, so CSS or a script written for postid-42 or
 * category-news keeps working. Filter stackless_theme_performance_own_class_names to add more.
 */
function stackless_theme_performance_own_class_names(): array
{
    static $names = null;
    if ($names === null) {
        $code = (function_exists('wp_get_custom_css') ? wp_get_custom_css() : '') . "\n"
            . (string) get_theme_mod('stackless_header_code', '') . "\n" . (string) get_theme_mod('stackless_footer_code', '');
        $found = [];
        // .name in CSS and selectors; "name" or 'name' in scripts and classList calls.
        if (preg_match_all('/\.(-?[A-Za-z_][\w-]*)|[\'"\s](-?[A-Za-z_][\w-]*-\w[\w-]*)[\'"\s]/', $code, $m)) {
            $found = array_filter(array_merge($m[1], $m[2]));
        }
        $names = array_values(array_unique((array) apply_filters('stackless_theme_performance_own_class_names', $found)));
    }
    return $names;
}

/** Post types whose post classes stay whole: store plugins style and script against them. */
function stackless_theme_performance_full_post_class_types(): array
{
    return (array) apply_filters('stackless_theme_performance_full_post_class_types', ['product', 'product_variation', 'download', 'fluent-products']);
}

/**
 * Post classes that name one item: post-{id}, status-*, format-standard, hentry and one class per
 * term (category-news, tag-guides, {taxonomy}-{slug}). Built from the post rather than matched by
 * pattern, so a class the theme or a plugin added is never taken.
 */
add_filter('post_class', 'stackless_theme_performance_post_class', PHP_INT_MAX, 3);
function stackless_theme_performance_post_class(array $classes, array $extra, $post_id): array
{
    if (!stackless_theme_performance('post_classes') || is_admin() || wp_is_serving_rest_request()) {
        return $classes;
    }
    $post = get_post($post_id);
    if (!$post || in_array($post->post_type, stackless_theme_performance_full_post_class_types(), true)) {
        return $classes;
    }

    $drop = ['post-' . $post->ID, 'status-' . sanitize_html_class($post->post_status), 'format-standard', 'hentry'];
    foreach ((array) get_object_taxonomies($post, 'objects') as $taxonomy) {
        if (!$taxonomy->public || $taxonomy->name === 'post_format') {
            continue;
        }
        $prefix = $taxonomy->name === 'post_tag' ? 'tag' : sanitize_html_class($taxonomy->name, 'taxonomy');
        foreach ((array) get_the_terms($post, $taxonomy->name) as $term) {
            if ($term instanceof WP_Term) {
                $drop[] = $prefix . '-' . sanitize_html_class($term->slug, (string) $term->term_id);
            }
        }
    }
    // Classes passed to post_class() itself are the template's own, and the site's own code may use some: never dropped.
    $drop = array_diff((array) apply_filters('stackless_theme_performance_post_classes_removed', $drop, $post), $extra, stackless_theme_performance_own_class_names());

    return array_values(array_diff(array_unique($classes), $drop));
}

/**
 * Dashicons for signed-out visitors: off the queue and out of other stylesheets' dependencies, so
 * a stylesheet that lists it still prints, without the icon font.
 */
add_action('wp_print_styles', 'stackless_theme_performance_dashicons', 100);
function stackless_theme_performance_dashicons(): void
{
    if (!stackless_theme_performance('dashicons') || is_user_logged_in() || is_customize_preview() || is_admin_bar_showing()) {
        return;
    }
    $styles = wp_styles();
    $styles->dequeue('dashicons');
    foreach ($styles->registered as $handle => $style) {
        if ($handle !== 'dashicons' && in_array('dashicons', (array) $style->deps, true)) {
            $style->deps = array_values(array_diff($style->deps, ['dashicons']));
        }
    }
}

/**
 * jQuery without Migrate on the front end; wp-admin keeps it. Done when the page's scripts are
 * queued rather than when they are registered, so a Customizer preview sees the box it is showing.
 */
add_action('wp_enqueue_scripts', 'stackless_theme_performance_jquery_migrate', 0);
function stackless_theme_performance_jquery_migrate(): void
{
    $scripts = wp_scripts();
    if (!stackless_theme_performance('jquery_migrate') || !isset($scripts->registered['jquery'])) {
        return;
    }
    $scripts->registered['jquery']->deps = array_values(array_diff($scripts->registered['jquery']->deps, ['jquery-migrate']));
}

/** Drops the s.w.org emoji DNS prefetch hint when the emoji script is disabled. */
function stackless_theme_performance_emoji_hints(array $urls, string $relation_type): array
{
    if ($relation_type !== 'dns-prefetch') {
        return $urls;
    }
    return array_values(array_filter($urls, static function ($url): bool {
        $href = is_array($url) ? (string) ($url['href'] ?? '') : (string) $url;
        return strpos($href, 's.w.org/images/core/emoji') === false;
    }));
}

/* ------------------------------------------------------------------ Global styles as a file */

/** Where the global styles file lives: [directory, URL], in uploads/stackless. */
function stackless_theme_global_styles_location(): array
{
    $uploads = wp_upload_dir(null, false);
    return [trailingslashit($uploads['basedir']) . 'stackless', trailingslashit($uploads['baseurl']) . 'stackless'];
}

/**
 * Writes the CSS to uploads/stackless/global-styles-{hash}.css once per distinct stylesheet and
 * returns its URL, or '' when uploads cannot be used or written (the styles then stay inline).
 * Active files are touched and old copies are removed by the daily prune after the cache TTL,
 * and the name is remembered for the preload link.
 */
function stackless_theme_global_styles_file(string $css): string
{
    if (!stackless_theme_css_cache_usable()) {
        return '';
    }
    [$dir, $url] = stackless_theme_global_styles_location();
    $name = 'global-styles-' . substr(md5($css), 0, 12) . '.css';
    $path = $dir . '/' . $name;
    if (is_file($path)) {
        stackless_theme_css_cache_touch($path);
    } else {
        if (!wp_mkdir_p($dir) || !is_writable($dir)) {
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
    if (get_option('stackless_theme_global_styles_file') !== $name) {
        update_option('stackless_theme_global_styles_file', $name, true);
    }
    return $url . '/' . $name;
}

/**
 * Swaps the inline global styles for a link to the cached file. WordPress registers them at
 * wp_enqueue_scripts or, for classic themes loading block styles on demand (the default since 6.9),
 * at wp_footer priority 1 and then moves them into the head; either way the link takes their place.
 * The Customizer preview keeps them inline so its live changes show.
 */
add_action('wp_enqueue_scripts', 'stackless_theme_performance_global_styles', 20);
add_action('wp_footer', 'stackless_theme_performance_global_styles', 2);
function stackless_theme_performance_global_styles(): void
{
    if (stackless_theme_sanitize_global_styles(stackless_theme_option('stackless_perf_global_styles')) === 'inline' || is_customize_preview() || !stackless_theme_css_cache_usable()) {
        return;
    }
    $style = wp_styles()->registered['global-styles'] ?? null;
    if (!$style || $style->src || empty($style->extra['after'])) {
        return;
    }
    $url = stackless_theme_global_styles_file(implode("\n", (array) $style->extra['after']));
    if ($url === '') {
        return;
    }
    $style->src = $url;
    $style->ver = null;
    unset($style->extra['after']);
}

/** Preloads the global styles file named on the last page built, before any stylesheet link. */
add_action('wp_head', 'stackless_theme_performance_global_styles_preload', 1);
function stackless_theme_performance_global_styles_preload(): void
{
    if (stackless_theme_sanitize_global_styles(stackless_theme_option('stackless_perf_global_styles')) !== 'preload' || is_customize_preview() || !stackless_theme_css_cache_usable()) {
        return;
    }
    $name = (string) get_option('stackless_theme_global_styles_file', '');
    [$dir, $url] = stackless_theme_global_styles_location();
    if ($name === '' || !preg_match('/^global-styles-[0-9a-f]{12}\.css$/', $name) || !is_file($dir . '/' . $name)) {
        return;
    }
    printf('<link rel="preload" href="%s" as="style">' . "\n", esc_url($url . '/' . $name));
}
