<?php
/**
 * Render test for the Slider, Carousel, Coupon, Tabs, Timeline, Link Card, App Card and Person Card
 * blocks: parses each fixture in tests/blocks/fixtures/, renders it with do_blocks() and checks the
 * markup the front end and screen readers rely on.
 *
 * Usage (on a site running the theme):
 *   studio wp --path <site> eval-file tests/blocks/render-fixtures.php
 *   wp eval-file tests/blocks/render-fixtures.php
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

foreach (['slider', 'slide', 'carousel', 'coupon', 'tabs', 'tab', 'timeline', 'timeline-item', 'link-card', 'app-card', 'person-card'] as $stb_name) {
    $stb_check(WP_Block_Type_Registry::get_instance()->is_registered('stackless/' . $stb_name), "stackless/$stb_name is registered");
}

/* Slider */
$stb_html = do_blocks($stb_fixture('slider.html'));
$stb_check($stb_count($stb_html, 'aria-roledescription="carousel"') === 1, 'slider: one carousel region');
$stb_check((bool) preg_match('/<section [^>]*aria-label="New season"/', $stb_html), 'slider: labelled from the label attribute');
$stb_check($stb_count($stb_html, 'aria-roledescription="slide"') === 3, 'slider: three slides');
foreach (['1 of 3', '2 of 3', '3 of 3'] as $stb_label) {
    $stb_check(strpos($stb_html, 'aria-label="' . $stb_label . '"') !== false, "slider: a slide labelled \"$stb_label\"");
}
$stb_check($stb_count($stb_html, 'loading="eager"') === 1 && $stb_count($stb_html, 'loading="lazy"') === 2, 'slider: first photo eager, the rest lazy');
$stb_check(strpos($stb_html, 'data-autoplay="5"') !== false, 'slider: autoplay interval passed to the script');
$stb_check(strpos($stb_html, 'class="stb-scroller-pause') !== false, 'slider: pause button printed when autoplay is on');
$stb_check($stb_count($stb_html, 'stb-scroller-arrow') === 2 && $stb_count($stb_html, '<svg') >= 2, 'slider: two arrows with their icons');
$stb_check(strpos($stb_html, 'is-v-center is-h-left') !== false && strpos($stb_html, 'is-v-top is-h-right') !== false, 'slider: content positions');
$stb_check(strpos($stb_html, 'object-position:50% 30%') !== false, 'slider: focal point');
$stb_check(strpos($stb_html, 'alignfull') !== false, 'slider: full width by default');

/* Carousel of blocks */
$stb_html = do_blocks($stb_fixture('carousel.html'));
$stb_check($stb_count($stb_html, 'class="stb-carousel-item"') === 5, 'carousel: each block wrapped as an item');
$stb_check(strpos($stb_html, 'aria-label="5 of 5"') !== false, 'carousel: items labelled "x of n"');
$stb_check(strpos($stb_html, '--stb-per-view-phone:1.2') !== false && strpos($stb_html, '--stb-per-view:3') !== false, 'carousel: items per view as custom properties');
$stb_check(strpos($stb_html, 'class="stb-scroller-dots"') !== false && strpos($stb_html, 'stb-scroller-pause') === false, 'carousel: dots, and no pause button without autoplay');

/* Carousel around a single Query Loop */
$stb_html = do_blocks($stb_fixture('carousel-query.html'));
$stb_check((bool) preg_match('/<ul [^>]*class="[^"]*wp-block-post-template[^"]*stb-scroller-track/', $stb_html), 'carousel + Query Loop: the post list is the row');
$stb_check(strpos($stb_html, 'stb-carousel-item') === false && strpos($stb_html, 'is-list') !== false, 'carousel + Query Loop: no item wrappers');

/* Carousel around a Product Collection */
if (WP_Block_Type_Registry::get_instance()->is_registered('woocommerce/product-collection')) {
    $stb_html = do_blocks($stb_fixture('carousel-products.html'));
    $stb_check((bool) preg_match('/<ul [^>]*class="[^"]*wc-block-product-template[^"]*stb-scroller-track/', $stb_html), 'carousel + Product Collection: the product list is the row');
    $stb_check(strpos($stb_html, 'stb-scroller-progress-bar') !== false, 'carousel + Product Collection: progress bar');
} else {
    echo "SKIP  carousel + Product Collection: WooCommerce is not active\n";
}

/* Nesting: a Carousel inside a Carousel item counts its own items. */
$stb_inner = '<!-- wp:stackless/carousel {"label":"Inner"} --><!-- wp:paragraph --><p>a</p><!-- /wp:paragraph --><!-- wp:paragraph --><p>b</p><!-- /wp:paragraph --><!-- /wp:stackless/carousel -->';
$stb_html = do_blocks('<!-- wp:stackless/carousel {"label":"Outer"} -->' . $stb_inner . '<!-- wp:paragraph --><p>c</p><!-- /wp:paragraph --><!-- wp:paragraph --><p>d</p><!-- /wp:paragraph --><!-- /wp:stackless/carousel -->');
$stb_check($stb_count($stb_html, 'aria-label="1 of 3"') === 1 && $stb_count($stb_html, 'aria-label="3 of 3"') === 1 && $stb_count($stb_html, 'aria-label="2 of 2"') === 1, 'nested carousels number their own items');

/* Two sliders on one page: only the first photo of the first gets fetchpriority. */
$stb_html = do_blocks($stb_fixture('slider.html') . $stb_fixture('slider.html'));
$stb_check($stb_count($stb_html, 'fetchpriority="high"') <= 1, 'two sliders: at most one high-priority photo');
$stb_check($stb_count($stb_html, 'aria-label="1 of 3"') === 2, 'two sliders: each numbers its slides from 1');

/* An empty Slider or Carousel prints nothing. */
$stb_check(trim(do_blocks('<!-- wp:stackless/slider /-->')) === '' && trim(do_blocks('<!-- wp:stackless/carousel /-->')) === '', 'empty blocks print nothing');

/* Coupon */
$stb_html = do_blocks($stb_fixture('coupon.html'));
$stb_check($stb_count($stb_html, 'wp-block-stackless-coupon') === 3, 'coupon: three print; the one set to hide after its last day does not');
$stb_check($stb_count($stb_html, 'is-expired') === 1 && strpos($stb_html, 'Expired ') !== false, 'coupon: the one that ended is marked as expired');
$stb_check(strpos($stb_html, 'data-expires="' . stackless_theme_blocks_coupon_ends('2099-12-31') . '"') !== false && stackless_theme_blocks_coupon_ends('2099-02-30') === 0, 'coupon: ends on the last second of a real day, in the site\'s time zone');
$stb_check(strpos($stb_html, 'data-code="SAVE40"') !== false && strpos($stb_html, '<code class="stb-coupon-code-text">SAVE40</code>') !== false, 'coupon: the code and its copy button');
$stb_check(strpos($stb_html, '<a href="/go/example/" class="button stb-coupon-button" rel="sponsored nofollow">Start free</a>') !== false, 'coupon: an affiliate link gets rel="sponsored nofollow" and its own button text');
$stb_check(strpos($stb_html, 'target="_blank" rel="noopener">Get Deal</a>') !== false, 'coupon: a new tab by default, and "Get Deal"');
$stb_check(strpos($stb_html, 'is-style-ticket') !== false && strpos($stb_html, 'is-style-compact') !== false && !preg_match('/class="(?:[^"]* )?(?:mb|mt|block)-/', $stb_html), 'coupon: style classes, and no utility class');
$stb_check(trim(do_blocks('<!-- wp:stackless/coupon /-->')) === '', 'coupon: an empty one prints nothing');

/* Tabs */
$stb_html = do_blocks($stb_fixture('tabs.html'));
$stb_check($stb_count($stb_html, 'role="tablist"') === 1 && strpos($stb_html, 'role="tablist" aria-label="Plans"') !== false, 'tabs: one row of tabs, labelled from the label attribute');
$stb_check($stb_count($stb_html, 'role="tab"') === 3 && $stb_count($stb_html, 'role="tabpanel"') === 3, 'tabs: three tabs and three panels');
$stb_check($stb_count($stb_html, 'aria-selected="true"') === 1 && $stb_count($stb_html, ' hidden>') === 2 && $stb_count($stb_html, 'tabindex="-1"') === 2, 'tabs: the first is open, the others hidden and out of the tab order');
$stb_check($stb_count($stb_html, 'Yearly &amp; more') === 2 && strpos($stb_html, '&amp;amp;') === false, 'tabs: a title is escaped once, on the tab and on the accordion button');
$stb_check($stb_count($stb_html, '>Tab 3<') === 2, 'tabs: an untitled tab is named by its position');
preg_match_all('/aria-controls="([^"]+)"/', $stb_html, $stb_m);
$stb_ok = count($stb_m[1]) === 6;
foreach (array_unique($stb_m[1]) as $stb_id) {
    $stb_ok = $stb_ok && $stb_count($stb_html, ' id="' . $stb_id . '"') === 1;
}
$stb_check($stb_ok, 'tabs: every tab and accordion button controls a panel that exists once');
preg_match_all('/aria-labelledby="([^"]+)"/', $stb_html, $stb_m);
$stb_ok = count($stb_m[1]) === 3;
foreach ($stb_m[1] as $stb_id) {
    $stb_ok = $stb_ok && $stb_count($stb_html, ' id="' . $stb_id . '"') === 1;
}
$stb_check($stb_ok, 'tabs: every panel is labelled by its tab');
$stb_check(strpos($stb_html, 'is-phone-accordion') !== false, 'tabs: an accordion on phones by default');

$stb_html = do_blocks($stb_fixture('tabs-nested.html'));
preg_match_all('/ id="([^"]+)"/', $stb_html, $stb_m);
$stb_check($stb_count($stb_html, 'role="tablist"') === 2 && count($stb_m[1]) === 8 && count(array_unique($stb_m[1])) === 8, 'nested tabs: two rows of tabs and eight different IDs');
$stb_check((bool) preg_match('/is-justify-fill is-phone-scroll [^"]*is-style-pills/', $stb_html) && strpos($stb_html, 'is-style-boxed') !== false, 'nested tabs: alignment, phone form and styles');
$stb_check((bool) preg_match('/>Outer one<\/button><button[^>]*>Outer two<\/button><\/div>/', $stb_html), 'nested tabs: the outer row lists only its own tabs');
$stb_check(stackless_theme_blocks_tabs_stack() === [], 'tabs: nothing is left on the stack');
$stb_html = do_blocks('<!-- wp:stackless/tab {"title":"Alone"} --><!-- wp:paragraph --><p>Kept</p><!-- /wp:paragraph --><!-- /wp:stackless/tab -->');
$stb_check(strpos($stb_html, '>Kept</p>') !== false && strpos($stb_html, 'role="tabpanel"') === false && strpos($stb_html, ' hidden') === false, 'tab: outside a Tabs block its blocks still show');
$stb_check(trim(do_blocks('<!-- wp:stackless/tabs /-->')) === '', 'tabs: an empty one prints nothing');

/* Timeline */
$stb_html = do_blocks($stb_fixture('timeline.html'));
$stb_check($stb_count($stb_html, 'role="list"') === 2 && $stb_count($stb_html, 'role="listitem"') === 5, 'timeline: two lists with five entries');
$stb_check($stb_count($stb_html, '<h4 class="stb-timeline-title">') === 5 && $stb_count($stb_html, 'class="stb-timeline-date"') === 4, 'timeline: h4 titles, and no date line for an entry without one');
$stb_check(strpos($stb_html, 'is-style-alternating') !== false && $stb_count($stb_html, 'class="stb-timeline-marker" aria-hidden="true"') === 5, 'timeline: the alternating style, and markers hidden from screen readers');
$stb_h3 = static fn(): string => 'h3';
add_filter('stackless_theme_blocks_timeline_title_tag', $stb_h3);
$stb_check($stb_count(do_blocks($stb_fixture('timeline.html')), '<h3 class="stb-timeline-title">') === 5, 'timeline: the title tag filter');
remove_filter('stackless_theme_blocks_timeline_title_tag', $stb_h3);
$stb_check(trim(do_blocks('<!-- wp:stackless/timeline --><!-- wp:stackless/timeline-item /--><!-- /wp:stackless/timeline -->')) === '', 'timeline: an empty one prints nothing');
$stb_check(strpos(do_blocks('<!-- wp:stackless/timeline --><!-- wp:stackless/timeline-item {"title":"Only a title"} /--><!-- /wp:stackless/timeline -->'), 'Only a title</h4>') !== false, 'timeline: an entry with only a title prints');

/* Link Card */
$stb_html = do_blocks($stb_fixture('link-card.html'));
$stb_check($stb_count($stb_html, 'class="stb-link-card-link"') === 3 && $stb_count($stb_html, '<img') === 2, 'link card: three cards, and no image on the compact one');
$stb_check($stb_count($stb_html, '>example.org<') === 1 && (bool) preg_match('~</svg>\s*example\.org</span>~', $stb_html), 'link card: a card without a title or site name shows the host, without "www."');
$stb_check(strpos($stb_html, 'href="https://www.example.org/" class="stb-link-card-link" rel="nofollow"') !== false, 'link card: nofollow, and the same tab when new tab is off');
$stb_check(strpos($stb_html, 'href="/go/partner/" class="stb-link-card-link" target="_blank" rel="sponsored nofollow noopener"') !== false, 'link card: an affiliate link gets rel="sponsored nofollow"');
$stb_check(strpos($stb_html, 'stb-link-card-large has-image') !== false && !preg_match('/class="(?:[^"]* )?(?:mb|mt|block)-/', $stb_html), 'link card: style classes, and no utility class');
$stb_check(trim(do_blocks('<!-- wp:stackless/link-card {"title":"No address"} /-->')) === '', 'link card: one without an address prints nothing');

/* App Card */
$stb_html = do_blocks($stb_fixture('app-card.html'));
$stb_check($stb_count($stb_html, '"@type":"MobileApplication"') === 1 && strpos($stb_html, '"operatingSystem":"iOS, Android"') !== false && strpos($stb_html, '"price":"0","priceCurrency":"USD"') !== false, 'app card: structured data once, with both systems and the offer');
$stb_check(strpos($stb_html, '<span class="stb-app-card-price">Free</span>') !== false && strpos($stb_html, '4.99 EUR') !== false, 'app card: a price of 0 reads "Free", another shows with its currency');
$stb_check($stb_count($stb_html, 'stb-app-card-button') === 3 && $stb_count($stb_html, 'st-icon--brand-apple') === 1 && $stb_count($stb_html, 'st-icon--brand-google-play') === 2, 'app card: a button with its icon for each store link');
$stb_check($stb_count($stb_html, 'stb-icon-star-full') === 7 && $stb_count($stb_html, 'stb-icon-star-half') === 1 && strpos($stb_html, 'text-warning') === false && strpos($stb_html, 'Rated 4.7 out of 5') !== false, 'app card: stars for 4.7 and 3, colored by the stylesheet, and the rating in words');
$stb_check(trim(do_blocks('<!-- wp:stackless/app-card {"appStoreUrl":"https://apps.apple.com/us/app/x/id1"} /-->')) === '', 'app card: one without a name prints nothing');

/* Person Card */
$stb_html = do_blocks($stb_fixture('person-card.html'));
$stb_check($stb_count($stb_html, '"@type":"Person"') === 1 && strpos($stb_html, '"jobTitle":"Mathematician"') !== false && strpos($stb_html, '"worksFor":{"@type":"Organization","name":"Analytical Engines"}') !== false, 'person card: structured data once, with the role and organization');
$stb_check(strpos($stb_html, '"sameAs":["https://x.com/ada","https://www.linkedin.com/in/ada","https://mastodon.social/@ada","https://ada.example.net/"]') !== false, 'person card: sameAs lists the links, not the email address');
foreach (['brand-x' => 'X (Ada Lovelace)', 'brand-linkedin' => 'LinkedIn (Ada Lovelace)', 'brand-mastodon' => 'Mastodon (Ada Lovelace)', 'mail' => 'Email (Ada Lovelace)', 'world' => 'Website (Ada Lovelace)'] as $stb_icon => $stb_label) {
    $stb_check((bool) preg_match('/aria-label="' . preg_quote($stb_label, '/') . '"[^>]*><svg class="st-icon st-icon--' . $stb_icon . '"/', $stb_html), "person card: a link named \"$stb_label\" with the $stb_icon icon");
}
$stb_check(strpos($stb_html, 'href="mailto:ada@example.com" class="stb-person-card-link" aria-label="Email (Ada Lovelace)">') !== false, 'person card: an email link opens no new tab');
$stb_check(strpos($stb_html, 'had <em>not</em> been built') !== false && strpos($stb_html, 'Mathematician, Analytical Engines') !== false, 'person card: inline formatting in the bio, and the role with the organization');
$stb_check(strpos($stb_html, 'stb-person-card-centered') !== false && $stb_count($stb_html, 'stb-person-card-photo') === 1, 'person card: the centered style, and no photo frame without a photo');

echo $stb_failures ? "\n$stb_failures failed\n" : "\nAll passed\n";
