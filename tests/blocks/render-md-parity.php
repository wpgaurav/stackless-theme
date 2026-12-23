<?php
/**
 * Render test for blocks converted from older content: FAQ and Steps in both their forms
 * (attribute and inner blocks), the page's single FAQPage schema with and without Rank Math,
 * affiliate rel on call-to-action links, step numbering and title level, hidden="until-found"
 * answers, the Section trust rule, and the layout classes of a Section with and without its own CSS.
 *
 * Usage (on a local site running the theme; it creates and deletes its own posts and users):
 *   studio wp --path <site> eval-file tests/blocks/render-md-parity.php
 *   wp eval-file tests/blocks/render-md-parity.php
 *
 * The Rank Math checks run when the seo-by-rank-math plugin is installed; the test activates it
 * for them and restores the plugin's previous state afterwards. Front-end checks fetch pages
 * from home_url(), so the site must be running.
 *
 * @package Stackless_Theme
 */

defined('ABSPATH') || exit;

$stb_failures = 0;
$stb_check = static function (bool $ok, string $message) use (&$stb_failures): void {
    echo ($ok ? 'PASS' : 'FAIL') . '  ' . $message . "\n";
    if (!$ok) {
        ++$stb_failures;
    }
};
$stb_fixture = static function (string $name): string {
    return (string) file_get_contents(__DIR__ . '/fixtures/' . $name); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local fixture.
};
$stb_count = static function (string $html, string $needle): int {
    return substr_count($html, $needle);
};
// The FAQPage scripts in a page: [count, decoded data of the first].
$stb_faq_schema = static function (string $html): array {
    $found = [];
    if (preg_match_all('#<script[^>]*type="application/ld\+json"[^>]*>(.*?)</script>#s', $html, $m)) {
        foreach ($m[1] as $json) {
            $data = json_decode(html_entity_decode($json), true);
            $nodes = isset($data['@graph']) ? $data['@graph'] : [$data];
            foreach ((array) $nodes as $node) {
                if (is_array($node) && in_array('FAQPage', (array) ($node['@type'] ?? []), true)) {
                    $found[] = $node;
                }
            }
        }
    }
    return [count($found), $found[0] ?? null];
};
// The post's page as a visitor gets it. A page that is not the post (a cold server's first
// answer, a cron redirect) is fetched once more, and reported when it still is not.
$stb_fetch = static function (int $post_id): string {
    $title = get_the_title($post_id);
    for ($try = 0; $try < 2; $try++) {
        $response = wp_remote_get(add_query_arg('stb', wp_rand(), get_permalink($post_id)), ['timeout' => 30, 'sslverify' => false]);
        $body = is_wp_error($response) ? '' : (string) wp_remote_retrieve_body($response);
        if ($body !== '' && strpos($body, esc_html($title)) !== false && strpos($body, 'class="faq-') !== false) {
            return $body;
        }
    }
    $code = is_wp_error($response) ? $response->get_error_message() : wp_remote_retrieve_response_code($response);
    preg_match('#<title>(.*?)</title>#s', $body, $m);
    echo 'NOTE  fetching "' . $title . '" gave ' . $code . ' "' . trim($m[1] ?? '') . '" (' . strlen($body) . " bytes)\n";
    return $body;
};
$stb_render_as = static function (int $post_id, string $content): string {
    $GLOBALS['post'] = get_post($post_id);
    setup_postdata($GLOBALS['post']);
    $html = do_blocks($content);
    wp_reset_postdata();
    return $html;
};

$admin = get_users(['role' => 'administrator', 'number' => 1, 'fields' => 'ID']);
$admin_id = (int) ($admin[0] ?? 0);
wp_set_current_user($admin_id);
$stb_posts = [];
$stb_users = [];

/* ------------------------------------------------------------------ FAQ, inner blocks */
$html = do_blocks($stb_fixture('faq.html'));
$stb_check($stb_count($html, 'class="faq-item accordion-group') === 5, 'faq: five items across three FAQs');
$stb_check(strpos($html, 'within your allowance') !== false && strpos($html, 'cannot be resold') !== false, 'faq inner blocks: paragraph answers print');
$stb_check(strpos($html, '<li>Every VPS plan</li>') !== false && strpos($html, 'wp-block-button__link') !== false, 'faq inner blocks: list and buttons print');
$stb_check(strpos($html, 'dashboard.png') !== false, 'faq inner blocks: an image-only answer prints');
$stb_check(strpos($html, 'itemscope') === false && strpos($html, 'itemprop') === false, 'faq: no microdata');
$stb_check($stb_count($html, 'hidden="until-found"') === 3, 'faq: closed answers are hidden="until-found"; the first item of a firstOpen FAQ is open');
$stb_check((bool) preg_match('/id="faq-\d+_1_answer"[^>]*role="region"[^>]*aria-labelledby="faq-\d+_1_question">/', $html), 'faq: the first answer has no hidden attribute');
$stb_check(strpos($html, 'data-accordion-multi') !== false, 'faq: multiOpen kept');

/* ------------------------------------------------------------------ FAQ, attribute form */
$html = do_blocks($stb_fixture('legacy/faq-attributes.html'));
$stb_check($stb_count($html, 'class="faq-item accordion-group') === 5, 'faq attributes: five items');
$stb_check(strpos($html, '<p>New customers get GP Premium through GeneratePress One.') !== false, 'faq attributes: answer printed from the attribute, as a paragraph');
$stb_check($stb_count($html, 'hidden="until-found"') === 5, 'faq attributes: firstOpen false leaves every answer closed');

/* ------------------------------------------------------------------ Mixed */
$html = do_blocks($stb_fixture('legacy/mixed.html'));
$stb_check(strpos($html, 'The attribute answer shows') !== false, 'mixed: attribute answer shows beside an empty template paragraph');
$stb_check(strpos($html, 'The blocks win.') !== false && strpos($html, 'must not show') === false, 'mixed: blocks with text win over the attribute');
$stb_check(strpos($html, 'Attribute text shows next to an empty template paragraph.') !== false, 'mixed: step attribute text shows beside an empty template paragraph');

/* ------------------------------------------------------------------ Steps */
$html = do_blocks($stb_fixture('steps.html'));
$stb_check($stb_count($html, 'class="stb-step ') === 3, 'steps inner blocks: three steps');
$stb_check(strpos($html, 'so the sale price is already in the cart') !== false && strpos($html, '<li>Cloud suits a busy store.</li>') !== false && strpos($html, 'cart.png') !== false, 'steps inner blocks: paragraph, list and image bodies print');
$stb_check((bool) preg_match('#<div class="stb-step-text">\s*<p[ >][^>]*>?Start from#', $html), 'steps inner blocks: body in div.stb-step-text');
$stb_check($stb_count($html, '<h4 class="stb-step-title">') === 3 && strpos($html, '<h3') === false, 'steps: titles are h4');
$stb_check($stb_count($html, '<div class="stb-step-number"></div>') === 2 && strpos($html, '<div class="stb-step-number">1</div>') !== false, 'steps: a step without a number leaves the badge empty for the counter');

$html = do_blocks($stb_fixture('legacy/steps-attributes.html'));
$stb_check($stb_count($html, 'class="stb-step ') === 6, 'steps attributes: six steps');
$stb_check(strpos($html, '<p class="stb-step-text">Start from Hostinger&#8217;s coupons page') !== false || strpos($html, "<p class=\"stb-step-text\">Start from Hostinger's coupons page") !== false, 'steps attributes: text printed from the attribute');
$stb_check($stb_count($html, '<div class="stb-step-number"></div>') === 1, 'steps attributes: the step without a number has an empty badge');

$css = (string) file_get_contents(get_theme_file_path('assets/css/blocks/steps.css')); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local file.
$stb_check(strpos($css, 'counter-reset: stb-step') !== false && strpos($css, 'counter-increment: stb-step') !== false && strpos($css, '.stb-step-number:empty::before') !== false, 'steps.css: numbers empty badges with a counter');
$min = (string) file_get_contents(get_theme_file_path('assets/css/blocks/steps.min.css')); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local file.
$stb_check(strpos($min, 'counter(stb-step)') !== false, 'steps.min.css: rebuilt with the counter');

add_filter('stackless_theme_blocks_step_title_tag', $stb_tag = static function () { return 'h3'; });
$html = do_blocks('<!-- wp:stackless/steps --><!-- wp:stackless/step {"title":"T"} /--><!-- /wp:stackless/steps -->');
remove_filter('stackless_theme_blocks_step_title_tag', $stb_tag);
$stb_check(strpos($html, '<h3 class="stb-step-title">T</h3>') !== false, 'steps: title tag filterable');

/* ------------------------------------------------------------------ Affiliate rel */
$html = do_blocks('<!-- wp:stackless/side-promotion --><!-- wp:stackless/side-promotion-item {"url":"/go/hostinger/","title":"Host","newTab":true} /--><!-- wp:stackless/side-promotion-item {"url":"' . home_url('/go/kinsta/') . '","title":"Kinsta"} /--><!-- wp:stackless/side-promotion-item {"url":"https://example.org/","title":"Ext","newTab":true} /--><!-- wp:stackless/side-promotion-item {"url":"/guide/","title":"Guide"} /--><!-- /wp:stackless/side-promotion -->');
$stb_check((bool) preg_match('#href="/go/hostinger/"[^>]*target="_blank" rel="sponsored nofollow noopener"#', $html), 'side promotion: /go/ link in a new tab gets sponsored nofollow noopener');
$stb_check((bool) preg_match('#href="' . preg_quote(home_url('/go/kinsta/'), '#') . '"[^>]*rel="sponsored nofollow"#', $html), 'side promotion: absolute same-site /go/ link gets sponsored nofollow');
$stb_check((bool) preg_match('#href="https://example.org/"[^>]*target="_blank" rel="noopener"#', $html), 'side promotion: other new-tab link keeps noopener only');
$stb_check((bool) preg_match('#href="/guide/" class="side-promo-panel[^"]*">#', $html), 'side promotion: plain internal link gets no rel');
$html = do_blocks('<!-- wp:stackless/callout {"title":"Deal","buttonText":"Get it","url":"/go/hostinger/"} /-->');
$stb_check((bool) preg_match('#class="callout-button[^"]*"[^>]*rel="sponsored nofollow"#', $html), 'callout: affiliate button gets sponsored nofollow');
$html = do_blocks('<!-- wp:stackless/content-upgrade {"title":"Kit","url":"/go/kit/"} /-->');
$stb_check((bool) preg_match('#<a href="/go/kit/"[^>]*rel="sponsored nofollow"#', $html), 'content upgrade: affiliate button gets sponsored nofollow');
$html = do_blocks('<!-- wp:stackless/callout {"title":"Read","buttonText":"Read","url":"/guide/"} /-->');
$stb_check(strpos($html, 'rel=') === false, 'callout: ordinary link gets no rel');
add_filter('stackless_theme_blocks_affiliate_prefixes', $stb_prefix = static function ($p) { $p[] = '/recommends/'; return $p; });
$stb_check(stackless_theme_blocks_cta_rel('/recommends/x/') === ' rel="sponsored nofollow"', 'affiliate prefixes filterable');
remove_filter('stackless_theme_blocks_affiliate_prefixes', $stb_prefix);
$stb_check(stackless_theme_blocks_cta_rel('https://other.test/go/x/') === '', 'a /go/ path on another host is not an affiliate redirect');

/* ------------------------------------------------------------------ Schema owner (in process) */
$stb_check(stackless_theme_blocks_schema_owner('FAQPage') === (stackless_theme_blocks_has_seo_plugin() ? 'plugin' : 'theme'), 'schema owner: theme without an SEO plugin, plugin before its graph is seen');

/* ------------------------------------------------------------------ Schema on the front end */
$faq_page = wp_insert_post(['post_type' => 'post', 'post_status' => 'publish', 'post_title' => 'FAQ schema test', 'post_content' => wp_slash($stb_fixture('faq.html') . "\n\n" . $stb_fixture('legacy/faq-attributes.html'))]);
$stb_posts[] = $faq_page;
$rm_file = 'seo-by-rank-math/rank-math.php';
$rm_installed = file_exists(WP_PLUGIN_DIR . '/' . $rm_file);
$rm_was_active = is_plugin_active($rm_file);
if ($rm_was_active) {
    deactivate_plugins($rm_file, true);
}

$page = $stb_fetch($faq_page);
[$n, $node] = $stb_faq_schema($page);
$stb_check($page !== '', 'front end: the FAQ post loads');
$stb_check($n === 1, "no SEO plugin: exactly one FAQPage ($n)");
$names = $node ? array_column((array) $node['mainEntity'], 'name') : [];
$stb_check(count($names) === 3 && in_array('Is there a refund window?', $names, true) && !in_array('Is this question left out of the schema?', $names, true), 'no SEO plugin: the FAQPage holds the questions of every FAQ with schema on (' . count($names) . ')');
$stb_check(strpos($page, 'itemtype="https://schema.org/FAQPage"') === false, 'no SEO plugin: no FAQPage microdata');
$by_name = $node ? array_column((array) $node['mainEntity'], 'acceptedAnswer', 'name') : [];
$stack = (string) ($by_name['Which plans include staging?']['text'] ?? '');
$stb_check(strpos($stack, '<li>Every VPS plan</li>') !== false && strpos($stack, 'See the plans') === false, 'schema answer from blocks keeps the list and drops the button');
$stb_check(!isset($by_name['What does the dashboard look like?']), 'schema: an image-only answer has no text, so it is left out');
$stb_check(strpos($page, 'id="faq-') !== false && strpos($page, 'stackless-block-faq-js') !== false, 'front end: FAQ markup and script on the page');

// The attribute-form FAQ in the fixture has schema off (as saved on the live site), so turn it on.
$legacy_on = str_replace('"schemaEnabled":false,', '', $stb_fixture('legacy/faq-attributes.html'));
$faq_legacy = wp_insert_post(['post_type' => 'post', 'post_status' => 'publish', 'post_title' => 'FAQ legacy schema', 'post_content' => wp_slash($legacy_on . "\n\n" . $legacy_on)]);
$stb_posts[] = $faq_legacy;
[$n, $node] = $stb_faq_schema($stb_fetch($faq_legacy));
$stb_check($n === 1 && count((array) ($node['mainEntity'] ?? [])) === 5, 'attribute form: two identical FAQs give one FAQPage with five questions');

// Another post's FAQ rendered on this page does not count: an archive lists none.
$archive = wp_remote_get(add_query_arg('stb', wp_rand(), home_url('/')), ['timeout' => 30]);
[$n] = $stb_faq_schema(is_wp_error($archive) ? '' : (string) wp_remote_retrieve_body($archive));
$stb_check($n === 0, 'archive: no FAQPage from posts listed on it');

if ($rm_installed) {
    activate_plugin($rm_file, '', false, true);
    // Rank Math prints nothing on the front end until it is connected or its wizard skipped.
    $rm_skip = get_option('rank_math_registration_skip', null);
    update_option('rank_math_registration_skip', 1);
    $page = $stb_fetch($faq_page);
    [$n, $node] = $stb_faq_schema($page);
    $stb_check(strpos($page, '"@graph"') !== false, 'Rank Math prints its graph on the front end');
    $stb_check($n === 1 && in_array('Is there a refund window?', array_column((array) ($node['mainEntity'] ?? []), 'name'), true), "Rank Math without its own FAQ: exactly one FAQPage, the theme's ($n)");

    // Rank Math's own FAQ block puts a FAQPage in its graph; the theme then prints none.
    $rm_faq = '<!-- wp:rank-math/faq-block {"questions":[{"id":"faq-question-1","title":"Rank Math question?","content":"Rank Math answer.","visible":true}]} -->' . "\n"
        . '<div class="wp-block-rank-math-faq-block"><div class="rank-math-faq-item"><h3 class="rank-math-question">Rank Math question?</h3><div class="rank-math-answer">Rank Math answer.</div></div></div>' . "\n"
        . '<!-- /wp:rank-math/faq-block -->';
    $rm_page = wp_insert_post(['post_type' => 'post', 'post_status' => 'publish', 'post_title' => 'FAQ with Rank Math FAQ', 'post_content' => wp_slash($rm_faq . "\n\n" . $stb_fixture('faq.html'))]);
    $stb_posts[] = $rm_page;
    $page = $stb_fetch($rm_page);
    [$n, $node] = $stb_faq_schema($page);
    $names = $node ? array_column((array) $node['mainEntity'], 'name') : [];
    $stb_check($n === 1 && in_array('Rank Math question?', $names, true) && !in_array('Is there a refund window?', $names, true), "Rank Math owns FAQPage: exactly one, Rank Math's ($n)");

    if ($rm_skip === null) {
        delete_option('rank_math_registration_skip');
    } else {
        update_option('rank_math_registration_skip', $rm_skip);
    }
    if (!$rm_was_active) {
        deactivate_plugins($rm_file, true);
    }
} else {
    echo "SKIP  Rank Math checks: seo-by-rank-math is not installed\n";
}
if ($rm_was_active && !is_plugin_active($rm_file)) {
    activate_plugin($rm_file, '', false, true);
}

// Yoast's graph, as the theme sees it through wpseo_schema_graph (in process).
stackless_theme_blocks_schema_graph_seen([['@type' => 'WebPage'], ['@type' => ['FAQPage', 'WebPage']]]);
$stb_check(!empty(stackless_theme_blocks_schema_graph_types()['FAQPage']), 'a plugin graph with FAQPage is recorded (Yoast pieces, Rank Math entities)');

/* ------------------------------------------------------------------ Section trust */
$author_id = wp_insert_user(['user_login' => 'stb_author_' . wp_rand(), 'user_pass' => wp_generate_password(), 'role' => 'author', 'user_email' => 'stb' . wp_rand() . '@example.test']);
$stb_users[] = $author_id;
$stb_check(!user_can($author_id, 'unfiltered_html') && user_can($admin_id, 'unfiltered_html'), 'trust: the author lacks unfiltered_html, the admin has it');
$section = static function (string $css, string $tag = 'dialog', string $attrs = 'onclick="x()" contenteditable="true" data-x="1"'): string {
    return '<!-- wp:stackless/section ' . wp_json_encode(['htmlTag' => 'custom', 'customTag' => $tag, 'sectionCSS' => $css, 'htmlAttributes' => $attrs]) . ' --><!-- wp:paragraph --><p>Body</p><!-- /wp:paragraph --><!-- /wp:stackless/section -->';
};
$css_a = '.promo{color:red}';
$css_b = '.promo{color:blue}';

// Saved by the admin, authored by the author: trusted.
$id = wp_insert_post(['post_type' => 'post', 'post_status' => 'publish', 'post_author' => $author_id, 'post_title' => 'Trust A', 'post_content' => wp_slash($section($css_a))]);
$stb_posts[] = $id;
$html = $stb_render_as($id, get_post($id)->post_content);
$stb_check(strpos($html, '<style>' . $css_a . '</style>') !== false, 'trust: CSS saved by an admin prints on a post whose author lacks the capability');
$stb_check(strpos($html, '<dialog') !== false && strpos($html, 'contenteditable="true"') !== false, 'trust: custom tag and trusted attributes print');
$stb_check(strpos($html, 'onclick') === false, 'trust: event handlers never print');

// Edited by the author without touching the CSS: still trusted. Changing it: not trusted.
wp_set_current_user($author_id);
wp_update_post(['ID' => $id, 'post_content' => wp_slash(str_replace('<p>Body</p>', '<p>Body edited</p>', get_post($id)->post_content))]);
$html = $stb_render_as($id, get_post($id)->post_content);
$stb_check(strpos($html, 'Body edited') !== false && strpos($html, '<style>' . $css_a . '</style>') !== false, 'trust: an edit elsewhere by the author keeps the trusted CSS');
wp_update_post(['ID' => $id, 'post_content' => wp_slash(str_replace(wp_json_encode($css_a), wp_json_encode($css_b), get_post($id)->post_content))]);
$html = $stb_render_as($id, get_post($id)->post_content);
$stb_check(strpos(get_post($id)->post_content, 'color:blue') !== false && strpos($html, '<style>') === false, 'trust: CSS the author changes is not trusted');
$stb_check(strpos($html, '<dialog') !== false, 'trust: the unchanged custom tag stays trusted');

// Saved by the author from the start: not trusted.
$id2 = wp_insert_post(['post_type' => 'post', 'post_status' => 'publish', 'post_author' => $author_id, 'post_title' => 'Trust B', 'post_content' => wp_slash($section($css_a))]);
$stb_posts[] = $id2;
$html = $stb_render_as($id2, get_post($id2)->post_content);
$stb_check(strpos($html, '<style>') === false && strpos($html, '<dialog') === false && strpos($html, 'contenteditable') === false && strpos($html, 'data-x="1"') !== false, 'trust: code an author saves is filtered (no CSS, safe tag, safe attributes)');
wp_set_current_user($admin_id);

// Saved before the record existed: the last editor decides.
$id3 = wp_insert_post(['post_type' => 'post', 'post_status' => 'publish', 'post_author' => $author_id, 'post_title' => 'Trust C', 'post_content' => wp_slash($section($css_a))]);
$stb_posts[] = $id3;
delete_post_meta($id3, STACKLESS_THEME_SECTION_TRUST_META);
update_post_meta($id3, '_edit_last', $admin_id);
$html = $stb_render_as($id3, get_post($id3)->post_content);
$stb_check(strpos($html, '<style>' . $css_a . '</style>') !== false, 'trust: legacy post last edited by an admin prints its CSS');
update_post_meta($id3, '_edit_last', $author_id);
$html = $stb_render_as($id3, get_post($id3)->post_content);
$stb_check(strpos($html, '<style>') === false, 'trust: legacy post last edited by the author does not');
// A save with no user (a scheduled publish) keeps what the legacy rule trusted.
update_post_meta($id3, '_edit_last', $admin_id);
wp_set_current_user(0);
wp_update_post(['ID' => $id3, 'post_title' => 'Trust C2']);
wp_set_current_user($admin_id);
$html = $stb_render_as($id3, get_post($id3)->post_content);
$stb_check(metadata_exists('post', $id3, STACKLESS_THEME_SECTION_TRUST_META) && strpos($html, '<style>' . $css_a . '</style>') !== false, 'trust: a save with no user carries legacy trust into the record');

// The helper for importers.
delete_post_meta($id2, STACKLESS_THEME_SECTION_TRUST_META);
update_post_meta($id2, '_edit_last', $author_id);
$stb_check(stackless_theme_blocks_trust_sections($id2) && strpos($stb_render_as($id2, get_post($id2)->post_content), '<style>') !== false, 'trust: stackless_theme_blocks_trust_sections() records trust as an admin');
wp_set_current_user($author_id);
$stb_check(!stackless_theme_blocks_trust_sections($id2), 'trust: stackless_theme_blocks_trust_sections() refuses without the capability');
wp_set_current_user($admin_id);

/* ------------------------------------------------------------------ Section layout classes */
// WordPress adds a block's layout classes to the first tag of its markup, so a <style> ahead of
// the section must not be there yet when it does. Outside a post the current user, an admin, is
// what makes the CSS trusted.
$GLOBALS['post'] = null;
$section_with = static function (array $attrs, string $inner = '<!-- wp:paragraph --><p>Body</p><!-- /wp:paragraph -->'): string {
    return '<!-- wp:stackless/section ' . wp_json_encode($attrs + ['className' => 'promo']) . ' -->' . $inner . '<!-- /wp:stackless/section -->';
};
// The classes of the first Section in some markup, sorted, without core's per-block numbers and hashes.
$section_classes = static function (string $html): array {
    $tags = new WP_HTML_Tag_Processor($html);
    $classes = $tags->next_tag(['class_name' => 'wp-block-stackless-section']) ? preg_split('/\s+/', trim((string) $tags->get_attribute('class'))) : [];
    $classes = preg_replace('/^(wp-container|wp-elements)-.*$/', '$1', $classes);
    sort($classes);
    return $classes;
};
$layouts = [
    'none' => [[], 'flow'],
    'default' => [['layout' => ['type' => 'default']], 'flow'],
    'constrained' => [['layout' => ['type' => 'constrained']], 'constrained'],
    'constrained, own width and gap' => [['layout' => ['type' => 'constrained', 'contentSize' => '480px'], 'style' => ['spacing' => ['blockGap' => '40px']]], 'constrained'],
    'flex' => [['layout' => ['type' => 'flex']], 'flex'],
    'grid' => [['layout' => ['type' => 'grid', 'columnCount' => 3]], 'grid'],
    'link color' => [['layout' => ['type' => 'constrained'], 'style' => ['elements' => ['link' => ['color' => ['text' => '#cc0000']]]]], 'constrained'],
];
// WordPress 6.6 leaves the namespace out of the second class.
foreach ($layouts as $name => [$attrs, $type]) {
    $plain = do_blocks($section_with($attrs));
    $styled = do_blocks($section_with($attrs + ['sectionCSS' => $css_a]));
    foreach (['without CSS' => $plain, 'with CSS' => $styled] as $case => $html) {
        $classes = $section_classes($html);
        $stb_check(in_array('is-layout-' . $type, $classes, true) && (bool) preg_grep('/^wp-block-(?:stackless-)?section-is-layout-' . $type . '$/', $classes), "section layout ($name), $case: the section has the $type classes");
    }
    $stb_check($section_classes($plain) === $section_classes($styled), "section layout ($name): the same classes with and without CSS");
    $stb_check(strpos($styled, '<style>' . $css_a . '</style><div ') === 0 && strpos($plain, '<style') === false, "section layout ($name): the CSS prints ahead of the section, on a bare <style>");
}

// Its own CSS makes the section a grid or a flex row: no flow margins on its items.
$own_layout = [
    'grid' => ['.promo{gap:1rem;display:grid}', true],
    'in a media query' => ['@media (min-width:800px){.promo{display:grid;gap:1rem}}', true],
    'one of several selectors' => ['.other, section.promo:not(.x) {display: inline-flex}', true],
    'nested CSS' => ['.promo{color:red;.card{margin:0} @media (width > 800px){display:grid}}', true],
    'by its anchor' => ['#deals{display:flex}', true],
    'a child is the grid' => ['.promo .card{display:grid} .promo > ul{display:flex}', false],
    'a class that only starts the same' => ['.promo-list{display:grid}', false],
    'in a comment' => ['/* .promo{display:grid} */.promo{color:red}', false],
    'not a grid' => ['.promo{display:block}', false],
];
foreach ($own_layout as $name => [$css, $own]) {
    $classes = $section_classes(do_blocks($section_with(['anchor' => 'deals', 'sectionCSS' => $css])));
    $stb_check(in_array('is-layout-flow', $classes, true) !== $own && (bool) preg_grep('/section-is-layout-flow$/', $classes), "section laid out by its own CSS ($name): " . ($own ? 'no flow margins' : 'keeps the flow class'));
}
$classes = $section_classes(do_blocks($section_with(['layout' => ['type' => 'constrained'], 'sectionCSS' => '.promo{display:grid}'])));
$stb_check(in_array('is-layout-constrained', $classes, true), 'section laid out by its own CSS: a layout chosen in the editor stays');

// A Section in a Section: each keeps its own classes and CSS, outer CSS first.
$html = do_blocks($section_with(['layout' => ['type' => 'constrained'], 'sectionCSS' => $css_a], $section_with(['layout' => ['type' => 'grid'], 'sectionCSS' => $css_b])));
$stb_check((bool) preg_match('#^<style>\.promo\{color:red\}</style><div class="[^"]*\bis-layout-constrained\b[^"]*">\s*<style>\.promo\{color:blue\}</style><div class="[^"]*\bis-layout-grid\b[^"]*">#', $html), 'section layout: a nested section keeps its own classes and CSS');

$html = do_blocks($section_with(['sectionCSS' => '.promo{color:red}</style><script>x()</script><sty</style>le>']));
$stb_check($stb_count(strtolower($html), '</style') === 1 && strpos($html, '</style><div ') !== false, 'section CSS cannot close its <style>');

$GLOBALS['wp_query']->is_feed = true;
$html = do_blocks($section_with(['layout' => ['type' => 'constrained'], 'sectionCSS' => $css_a]));
$GLOBALS['wp_query']->is_feed = false;
$stb_check(strpos($html, 'color:red') === false && in_array('is-layout-constrained', $section_classes($html), true), 'section CSS stays out of feeds, the layout classes do not');

// In a synced pattern the pattern's own trust decides, whoever wrote the post around it.
foreach (['admin' => $admin_id, 'author' => $author_id] as $role => $user) {
    wp_set_current_user($user);
    $pattern = wp_insert_post(['post_type' => 'wp_block', 'post_status' => 'publish', 'post_author' => $user, 'post_title' => "Pattern $role", 'post_content' => wp_slash($section_with(['layout' => ['type' => 'constrained'], 'sectionCSS' => $css_a]))]);
    $stb_posts[] = $pattern;
    $html = $stb_render_as($role === 'admin' ? $id2 : $id, '<!-- wp:block {"ref":' . $pattern . '} /-->');
    $stb_check((strpos($html, '<style>' . $css_a . '</style>') !== false) === ($role === 'admin') && in_array('is-layout-constrained', $section_classes($html), true), "section in a synced pattern saved by an $role: " . ($role === 'admin' ? 'prints its CSS' : 'no CSS') . ', keeps the classes');
}
wp_set_current_user($admin_id);

// No Stackless block may hand WordPress markup that starts with a tag that is not its element.
$GLOBALS['post'] = null;
$stb_heads = [];
$stb_seen = [];
$stb_first_tag = static function ($html, $parsed) use (&$stb_heads, &$stb_seen) {
    $name = (string) ($parsed['blockName'] ?? '');
    $tags = new WP_HTML_Tag_Processor((string) $html);
    if (strpos($name, 'stackless/') === 0 && $tags->next_tag()) {
        $stb_seen[$name] = true;
        if (in_array($tags->get_tag(), ['STYLE', 'SCRIPT', 'LINK', 'META'], true)) {
            $stb_heads[$name] = $tags->get_tag();
        }
    }
    return $html;
};
add_filter('render_block', $stb_first_tag, 0, 2);
$stb_samples = ['url' => 'https://example.test/', 'number' => 1, 'integer' => 1, 'boolean' => true];
foreach (WP_Block_Type_Registry::get_instance()->get_all_registered() as $name => $type) {
    if (strpos($name, 'stackless/') !== 0) {
        continue;
    }
    $attrs = [];
    foreach ((array) $type->attributes as $key => $schema) {
        $kind = ((array) ($schema['type'] ?? ''))[0];
        if ($kind === 'string' && empty($schema['enum']) && empty($schema['default'])) {
            $attrs[$key] = preg_match('/url|image|link|avatar/i', $key) ? $stb_samples['url'] : 'sample';
        } elseif (isset($stb_samples[$kind]) && !array_key_exists('default', $schema)) {
            $attrs[$key] = $stb_samples[$kind];
        }
    }
    unset($attrs['lock'], $attrs['metadata']);
    do_blocks('<!-- wp:' . $name . ' ' . wp_json_encode($attrs, JSON_UNESCAPED_SLASHES) . ' --><!-- wp:paragraph --><p>Body</p><!-- /wp:paragraph --><!-- /wp:' . $name . ' -->');
}
remove_filter('render_block', $stb_first_tag, 0);
$stb_check(!$stb_heads && isset($stb_seen['stackless/section']), 'no block prints a <style>, <script>, <link> or <meta> ahead of its element (' . count($stb_seen) . ' checked' . ($stb_heads ? '; ' . wp_json_encode($stb_heads) : '') . ')');

/* ------------------------------------------------------------------ Clean up */
foreach ($stb_posts as $stb_post) {
    wp_delete_post((int) $stb_post, true);
}
require_once ABSPATH . 'wp-admin/includes/user.php';
foreach ($stb_users as $stb_user) {
    wp_delete_user((int) $stb_user);
}

echo $stb_failures ? "\n$stb_failures failed\n" : "\nAll passed\n";
