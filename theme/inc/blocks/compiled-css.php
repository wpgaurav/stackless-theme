<?php
/**
 * Compiled block CSS: Customize > Stackless Theme > Performance > "One stylesheet for each page's blocks".
 *
 * On by default. When a post, page or other public item is saved, the stylesheets of the Stackless blocks it uses
 * are joined into one cached file in uploads/stackless/blocks, in the order they would print: the
 * token bridge's utility part, its palette part where the content calls for it, the bridge, then each
 * block's shared and own stylesheet. Synced patterns the content places are followed. The core-block
 * variation stylesheets (is-style-*) stay out: they print after the theme's stylesheets, and moving
 * them ahead of those would change which rule wins.
 *
 * The front end links that file where the block styles printed (before global styles and the
 * theme's stylesheets) and marks every handle it holds as printed, so none
 * prints a second time. Anything the file does not hold still loads its own stylesheet exactly as
 * before: a block in a widget or template part, or one a synced pattern gained after the item was
 * last saved. A file that no longer matches the theme's block stylesheets (after a theme update)
 * or has gone missing is rebuilt on the next visit, which also covers items saved before the
 * option was ticked. The Customizer preview and post previews keep the separate stylesheets.
 * A file no page has used for stackless_theme_css_cache_ttl() (30 days) is removed by a daily prune,
 * never sooner, since cached copies of a page keep linking the file they were built with.
 *
 * Filters: stackless_theme_block_css_handles (the handles one item's file holds, in order).
 *
 * @package Stackless_Theme
 */

defined('ABSPATH') || exit;

/** Post meta naming an item's compiled file: v, file, handles, sig. */
const STACKLESS_THEME_BLOCK_CSS_META = '_stackless_block_css';

/** Bumped when the file format or what goes into it changes, so older files rebuild. */
const STACKLESS_THEME_BLOCK_CSS_FORMAT = 3;

/** Whether the option is on (front end and saves alike). */
function stackless_theme_block_css_on(): bool
{
    return function_exists('stackless_theme_performance') && stackless_theme_performance('block_css');
}

/** Where the compiled files live: [directory, URL], in uploads/stackless/blocks. */
function stackless_theme_block_css_location(): array
{
    $uploads = wp_upload_dir(null, false);
    return [trailingslashit($uploads['basedir']) . 'stackless/blocks', trailingslashit($uploads['baseurl']) . 'stackless/blocks'];
}

/* ------------------------------------------------------------------ What an item needs */

/**
 * The stylesheet handles an item's content needs, in print order.
 *
 * @return string[]
 */
function stackless_theme_block_css_handles(WP_Post $post): array
{
    $state = ['blocks' => [], 'parts' => [], 'refs' => []];
    stackless_theme_block_css_walk(parse_blocks((string) $post->post_content), $state, 0);

    $handles = [];
    if ($state['blocks']) {
        // Render callbacks add utility classes of their own (default margins and the like) that no
        // saved attribute shows, and nearly every block page uses them, so that part always goes in.
        // The palette part follows the color-class attributes the scan found.
        $state['parts']['utilities'] = true;
        // A part is a dependency of the bridge, so it prints just before it.
        foreach (array_keys(stackless_theme_blocks_bridge_part_map()) as $part) {
            if (isset($state['parts'][$part])) {
                $handles[] = 'stackless-blocks-' . $part;
            }
        }
        $handles[] = 'stackless-blocks';
        $styles = wp_styles();
        foreach (array_keys($state['blocks']) as $slug) {
            $handle = stackless_theme_blocks_style_handle((string) $slug);
            if ($handle === '' || $handle === 'stackless-blocks') {
                continue;
            }
            // Shared stylesheets (the cards' base) print before the block's own.
            foreach ((array) ($styles->registered[$handle]->deps ?? []) as $dep) {
                if ($dep !== 'stackless-blocks' && strpos($dep, 'stackless-block-') === 0) {
                    $handles[] = $dep;
                }
            }
            $handles[] = $handle;
        }
    }

    $handles = array_values(array_unique(array_filter($handles, static function (string $handle): bool {
        return wp_style_is($handle, 'registered');
    })));

    /**
     * Filters the stylesheet handles an item's compiled file holds, in print order.
     *
     * @param string[] $handles
     * @param WP_Post  $post
     */
    return array_values(array_filter((array) apply_filters('stackless_theme_block_css_handles', $handles, $post), 'is_string'));
}

/** Collects the Stackless blocks and the bridge parts they call for in a block list. */
function stackless_theme_block_css_walk(array $blocks, array &$state, int $depth): void
{
    $part_map = stackless_theme_blocks_bridge_part_map();

    foreach ($blocks as $block) {
        $name = (string) ($block['blockName'] ?? '');
        $attrs = (array) ($block['attrs'] ?? []);

        if ($name === 'core/block') {
            $ref = (int) ($attrs['ref'] ?? 0);
            if ($ref > 0 && $depth < 5 && !isset($state['refs'][$ref])) {
                $state['refs'][$ref] = true;
                $pattern = get_post($ref);
                if ($pattern instanceof WP_Post && $pattern->post_type === 'wp_block' && $pattern->post_status === 'publish') {
                    stackless_theme_block_css_walk(parse_blocks((string) $pattern->post_content), $state, $depth + 1);
                }
            }
        } elseif (strpos($name, 'stackless/') === 0) {
            $state['blocks'][substr($name, 10)] = true;
            // The bridge parts follow the class names the block will carry: its attribute values
            // (marginBottom, the *ColorClass pickers, className) and any saved markup.
            $tokens = stackless_theme_block_css_tokens($attrs, (string) ($block['innerHTML'] ?? ''));
            foreach ($part_map as $part => $pattern) {
                if (isset($state['parts'][$part])) {
                    continue;
                }
                foreach ($tokens as $token) {
                    if ($token !== 'has-text-color' && preg_match($pattern, $token)) {
                        $state['parts'][$part] = true;
                        break;
                    }
                }
            }
        }

        if (!empty($block['innerBlocks'])) {
            stackless_theme_block_css_walk((array) $block['innerBlocks'], $state, $depth);
        }
    }
}

/**
 * The class-like words in a block's attribute values and saved class attributes.
 *
 * @return string[]
 */
function stackless_theme_block_css_tokens(array $attrs, string $html): array
{
    $words = [];
    array_walk_recursive($attrs, static function ($value) use (&$words): void {
        if (is_string($value) && $value !== '' && strlen($value) < 200) {
            foreach (preg_split('/\s+/', $value, -1, PREG_SPLIT_NO_EMPTY) as $word) {
                $words[$word] = true;
            }
        }
    });
    if ($html !== '' && preg_match_all('/\bclass="([^"]*)"/', $html, $m)) {
        foreach (preg_split('/\s+/', implode(' ', $m[1]), -1, PREG_SPLIT_NO_EMPTY) as $word) {
            $words[$word] = true;
        }
    }
    return array_keys($words);
}

/* ------------------------------------------------------------------ Building the file */

/** The file a registered stylesheet handle points at, or '' when it is not a theme file. */
function stackless_theme_block_css_path(string $handle): string
{
    $style = wp_styles()->registered[$handle] ?? null;
    if (!$style || !is_string($style->src) || $style->src === '') {
        return '';
    }
    $src = (string) strtok($style->src, '?');
    if (strpos($src, '//') === 0) {
        $src = (is_ssl() ? 'https:' : 'http:') . $src;
    }
    $plain = (string) preg_replace('#^https?:#i', '', untrailingslashit(STACKLESS_THEME_URI) . '/');
    $candidate = (string) preg_replace('#^https?:#i', '', $src);
    if (strpos($candidate, $plain) !== 0) {
        return '';
    }
    $path = realpath(STACKLESS_THEME_DIR . '/' . substr($candidate, strlen($plain)));
    $root = realpath(STACKLESS_THEME_DIR);
    if ($path === false || $root === false || strpos($path, $root . DIRECTORY_SEPARATOR) !== 0 || substr($path, -4) !== '.css' || !is_readable($path)) {
        return '';
    }
    return $path;
}

/** A fingerprint of the stylesheets behind the handles: their versions carry each file's modified time. */
function stackless_theme_block_css_signature(array $handles): string
{
    $styles = wp_styles();
    $parts = [STACKLESS_THEME_BLOCK_CSS_FORMAT, STACKLESS_THEME_VERSION];
    foreach ($handles as $handle) {
        $style = $styles->registered[$handle] ?? null;
        // Path and version only: the scheme of src follows is_ssl(), which can differ between requests.
        $src = $style ? (string) preg_replace('#^(?:https?:)?//[^/]+#', '', (string) $style->src) : '';
        $parts[] = $handle . '@' . ($style ? $src . '#' . (string) $style->ver : '-');
    }
    return md5(implode('|', $parts));
}

/** Removes an item's compiled files, keeping $keep. */
function stackless_theme_block_css_clear(int $post_id, string $keep = ''): void
{
    [$dir] = stackless_theme_block_css_location();
    foreach ((array) glob($dir . '/post-' . $post_id . '-*.css') as $file) {
        if (basename((string) $file) !== $keep) {
            wp_delete_file((string) $file);
        }
    }
}

/**
 * Builds (or reuses) an item's compiled file and records it in post meta.
 *
 * @return array{v:int,file:string,handles:string[],sig:string}|array{} Empty when the item needs
 *         no Stackless block stylesheet or the uploads folder cannot be written.
 */
function stackless_theme_block_css_compile(int $post_id): array
{
    $post = get_post($post_id);
    if (!$post instanceof WP_Post) {
        return [];
    }

    $css = '';
    $kept = [];
    foreach (stackless_theme_block_css_handles($post) as $handle) {
        $path = stackless_theme_block_css_path($handle);
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- a local theme file.
        $chunk = $path !== '' ? file_get_contents($path) : false;
        if ($chunk === false || trim($chunk) === '') {
            continue;
        }
        // The file is served from uploads, so relative url() references must point back at the theme.
        if (function_exists('_wp_normalize_relative_css_links')) {
            $chunk = _wp_normalize_relative_css_links($chunk, (string) strtok((string) wp_styles()->registered[$handle]->src, '?'));
        }
        $css .= trim($chunk) . "\n";
        $kept[] = $handle;
    }

    if (!$kept) {
        // Nothing to compile: remember that for this revision of the content, so uncached views of a
        // page without Stackless blocks do not parse it again. Older files stay until the daily prune.
        update_post_meta($post_id, STACKLESS_THEME_BLOCK_CSS_META, [
            'v' => STACKLESS_THEME_BLOCK_CSS_FORMAT,
            'none' => (string) $post->post_modified_gmt,
        ]);
        return [];
    }

    if (!function_exists('stackless_theme_css_cache_usable') || !stackless_theme_css_cache_usable()) {
        return [];
    }
    [$dir] = stackless_theme_block_css_location();
    $name = 'post-' . $post_id . '-' . substr(md5($css), 0, 12) . '.css';
    $path = $dir . '/' . $name;
    if (!is_file($path)) {
        if (!wp_mkdir_p($dir) || !is_writable($dir)) {
            return [];
        }
        $temp = $path . '.' . wp_generate_password(6, false) . '.tmp';
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- a plain cache file.
        if (file_put_contents($temp, $css) === false || !rename($temp, $path)) {
            wp_delete_file($temp);
            return [];
        }
    }
    // The previous file stays: a CDN or page cache may still serve the page linking it. Files no
    // page has used for stackless_theme_css_cache_ttl() go in the daily prune.

    $meta = [
        'v' => STACKLESS_THEME_BLOCK_CSS_FORMAT,
        'file' => $name,
        'handles' => $kept,
        'sig' => stackless_theme_block_css_signature($kept),
    ];
    update_post_meta($post_id, STACKLESS_THEME_BLOCK_CSS_META, $meta);
    return $meta;
}

/** Whether a recorded file still matches the theme's stylesheets and is on disk. */
function stackless_theme_block_css_current($meta): bool
{
    if (!is_array($meta) || (int) ($meta['v'] ?? 0) !== STACKLESS_THEME_BLOCK_CSS_FORMAT || empty($meta['handles']) || !is_array($meta['handles'])) {
        return false;
    }
    $name = (string) ($meta['file'] ?? '');
    [$dir] = stackless_theme_block_css_location();
    return preg_match('/^post-\d+-[0-9a-f]{12}\.css$/', $name) === 1
        && is_file($dir . '/' . $name)
        && hash_equals((string) ($meta['sig'] ?? ''), stackless_theme_block_css_signature($meta['handles']));
}

/* ------------------------------------------------------------------ When to build */

/** Every save of a public item builds its file. */
add_action('wp_after_insert_post', 'stackless_theme_block_css_saved', 20, 2);
function stackless_theme_block_css_saved(int $post_id, $post): void
{
    if (!$post instanceof WP_Post || !stackless_theme_block_css_on() || wp_is_post_revision($post_id) || wp_is_post_autosave($post_id)) {
        return;
    }
    if (!in_array($post->post_status, ['publish', 'private', 'future'], true) || !is_post_type_viewable($post->post_type)) {
        return;
    }
    stackless_theme_block_css_compile($post_id);
}

add_action('before_delete_post', static function (int $post_id): void {
    stackless_theme_block_css_clear($post_id);
});


/* ------------------------------------------------------------------ Front end */

/**
 * Marks the handles the item's compiled file holds as printed, early (before any block renders and
 * queues its own stylesheet), and remembers the file. The file itself is queued once the post's
 * content has rendered (stackless_theme_block_css_queue), which is where the block stylesheets it
 * replaces used to print: after WordPress' core block styles, before global styles.
 */
add_action('wp_enqueue_scripts', 'stackless_theme_block_css_enqueue', 9);
function stackless_theme_block_css_enqueue(): void
{
    if (!stackless_theme_block_css_on() || !is_singular() || is_preview() || is_customize_preview() || !function_exists('stackless_theme_css_cache_usable') || !stackless_theme_css_cache_usable()) {
        return;
    }
    $post_id = (int) get_queried_object_id();
    if ($post_id <= 0 || post_password_required($post_id)) {
        return;
    }
    $post = get_post($post_id);
    if (!$post instanceof WP_Post) {
        return;
    }

    $meta = get_post_meta($post_id, STACKLESS_THEME_BLOCK_CSS_META, true);
    // Content known to need no file, unchanged since: nothing to do.
    if (is_array($meta) && (int) ($meta['v'] ?? 0) === STACKLESS_THEME_BLOCK_CSS_FORMAT && isset($meta['none']) && $meta['none'] === (string) $post->post_modified_gmt) {
        return;
    }
    if (!stackless_theme_block_css_current($meta)) {
        if (!in_array($post->post_status, ['publish', 'private'], true)) {
            return;
        }
        $meta = stackless_theme_block_css_compile($post_id);
        if (empty($meta['file'])) {
            return;
        }
    }

    [$dir, $url] = stackless_theme_block_css_location();
    stackless_theme_css_cache_touch($dir . '/' . $meta['file']);
    stackless_theme_css_cache_prune($dir);
    // The file name carries its content hash, so no version query is needed.
    wp_register_style('stackless-blocks-compiled', $url . '/' . $meta['file'], [], null);
    $GLOBALS['stackless_theme_block_css_post'] = $post_id;
    if (stackless_theme_blocks_on_demand()) {
        stackless_theme_block_css_claim_slot();
    } else {
        wp_enqueue_style('stackless-blocks-compiled');
    }

    $styles = wp_styles();
    foreach ($meta['handles'] as $handle) {
        if (!in_array($handle, $styles->done, true)) {
            $styles->done[] = $handle;
        }
    }
}

/**
 * WordPress prints a late block stylesheet where block styles belong (its block styles placeholder,
 * before global styles and the theme's own sheets) only when some block type lists the handle in
 * its style_handles; any other late sheet goes to the end of the head. List the compiled file on
 * one Stackless block type so it lands where the stylesheets it replaces would have.
 */
function stackless_theme_block_css_claim_slot(): void
{
    foreach (WP_Block_Type_Registry::get_instance()->get_all_registered() as $block_type) {
        if (!str_starts_with($block_type->name, 'stackless/')) {
            continue;
        }
        if (!in_array('stackless-blocks-compiled', $block_type->style_handles, true)) {
            $block_type->style_handles[] = 'stackless-blocks-compiled';
        }
        return;
    }
}

/** Queues the compiled file once the queried post's own content has rendered. */
add_filter('the_content', 'stackless_theme_block_css_queue', PHP_INT_MAX);
function stackless_theme_block_css_queue($content)
{
    $post_id = (int) ($GLOBALS['stackless_theme_block_css_post'] ?? 0);
    if ($post_id > 0 && (int) get_the_ID() === $post_id && wp_style_is('stackless-blocks-compiled', 'registered') && !wp_style_is('stackless-blocks-compiled')) {
        wp_enqueue_style('stackless-blocks-compiled');
    }
    return $content;
}

/** The content rendered some other way (a builder, a template block): queue the file before late styles print. */
add_action('wp_footer', static function (): void {
    if ((int) ($GLOBALS['stackless_theme_block_css_post'] ?? 0) > 0 && wp_style_is('stackless-blocks-compiled', 'registered') && !wp_style_is('stackless-blocks-compiled')) {
        wp_enqueue_style('stackless-blocks-compiled');
    }
}, 0);
