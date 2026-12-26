<?php
/**
 * Stackless blocks: content and card blocks under the stackless/ namespace.
 *
 * The blocks are dynamic: they save only their attributes, and PHP renders the markup. Their
 * names, attributes and parent and child rules are a storage contract, so do not rename, add or
 * drop them.
 *
 * This folder is self-contained: it needs only stackless_theme_part(), stackless_theme_icon()
 * and the asset helpers from the theme.
 *
 * @package Stackless_Theme
 */

defined('ABSPATH') || exit;

require __DIR__ . '/icons.php';
require __DIR__ . '/helpers.php';
require __DIR__ . '/render.php';
require __DIR__ . '/section-trust.php';
require __DIR__ . '/cards.php';
require __DIR__ . '/toc.php';
require __DIR__ . '/query-loop.php';
require __DIR__ . '/slider.php';
require __DIR__ . '/coupon.php';
require __DIR__ . '/tabs.php';
require __DIR__ . '/timeline.php';
require __DIR__ . '/core-styles.php';

/**
 * Block definitions, keyed by the name after the slash.
 *
 * - callback:   the render callback.
 * - attributes: only for the blocks that declare them in PHP. The other blocks declare
 *               theirs in the editor script, and the callbacks rely on unset attributes staying
 *               unset, so do not add defaults here.
 * - style:      false when the block has no stylesheet of its own.
 * - style_deps: shared stylesheets (assets/css/blocks/<name>.css) the block's stylesheet needs.
 * - script:     true when the block has a front-end script (assets/js/blocks/<name>.js), or the
 *               name of a script it shares with other blocks.
 * - editor:     false for child blocks that are registered by their parent's editor script.
 *
 * @return array<string, array<string, mixed>>
 */
function stackless_theme_blocks(): array
{
    static $blocks = null;
    if ($blocks !== null) {
        return $blocks;
    }
    $blocks = [
        'arrow' => [
            'title' => __('Arrow', 'stackless-theme'),
            'description' => __('Show an icon to encourage scrolling or draw attention.', 'stackless-theme'),
            'icon' => 'arrow-down-alt2',
            'callback' => 'stackless_theme_blocks_render_arrow',
            'attributes' => [
                'icon' => ['type' => 'string'],
            ],
        ],
        'book-card' => [
            'title' => __('Book Card', 'stackless-theme'),
            'description' => __('Display book information. Fetch data automatically from Open Library.', 'stackless-theme'),
            'icon' => 'book-alt',
            'callback' => 'stackless_theme_blocks_render_book_card',
            'attributes' => [
                'isbn' => ['type' => 'string'],
                'title' => ['type' => 'string'],
                'authors' => ['type' => 'array'],
                'coverImage' => ['type' => 'string'],
                'publishYear' => ['type' => 'string'],
                'pageCount' => ['type' => 'number'],
                'publisher' => ['type' => 'string'],
                'subjects' => ['type' => 'array'],
                'description' => ['type' => 'string'],
                'openLibraryUrl' => ['type' => 'string'],
                'cardStyle' => ['type' => 'string'],
                'marginBottom' => ['type' => 'string'],
            ],
        ],
        'callout' => [
            'title' => __('Callout', 'stackless-theme'),
            'description' => __('Create a helpful callout with icon, bullet list, and text.', 'stackless-theme'),
            'icon' => 'megaphone',
            'callback' => 'stackless_theme_blocks_render_callout',
            'attributes' => [
                'title' => ['type' => 'string'],
                'text' => ['type' => 'string'],
                'list' => ['type' => 'string'],
                'icon' => ['type' => 'string'],
                'iconImage' => ['type' => 'string'],
                'url' => ['type' => 'string'],
                'buttonText' => ['type' => 'string'],
                'bgColor' => ['type' => 'string'],
                'bgColorClass' => ['type' => 'string'],
                'borderColor' => ['type' => 'string'],
                'iconColor' => ['type' => 'string'],
                'textColor' => ['type' => 'string'],
                'textColorClass' => ['type' => 'string'],
                'buttonColor' => ['type' => 'string'],
                'buttonColorClass' => ['type' => 'string'],
                'buttonTextColor' => ['type' => 'string'],
                'buttonTextColorClass' => ['type' => 'string'],
                'bgImage' => ['type' => 'string'],
                'align' => ['type' => 'string'],
                'alignment' => ['type' => 'string'],
                'popup' => ['type' => 'string'],
                'marginBottom' => ['type' => 'string'],
                'padding' => ['type' => 'string'],
                'shadow' => ['type' => 'boolean'],
                'preset' => ['type' => 'string'],
                'layoutStyle' => ['type' => 'string'],
            ],
        ],
        'content-upgrade' => [
            'title' => __('Content Upgrade', 'stackless-theme'),
            'description' => __('Display an offer box in your content with a link.', 'stackless-theme'),
            'icon' => 'awards',
            'callback' => 'stackless_theme_blocks_render_content_upgrade',
            'attributes' => [
                'title' => ['type' => 'string'],
                'text' => ['type' => 'string'],
                'url' => ['type' => 'string'],
                'icon' => ['type' => 'string'],
                'buttonText' => ['type' => 'string'],
                'bgColor' => ['type' => 'string'],
                'bgColorClass' => ['type' => 'string'],
                'textColor' => ['type' => 'string'],
                'textColorClass' => ['type' => 'string'],
                'buttonColor' => ['type' => 'string'],
                'buttonColorClass' => ['type' => 'string'],
                'buttonTextColor' => ['type' => 'string'],
                'buttonTextColorClass' => ['type' => 'string'],
                'bgImage' => ['type' => 'string'],
                'align' => ['type' => 'string'],
                'alignment' => ['type' => 'string'],
                'popup' => ['type' => 'string'],
                'marginBottom' => ['type' => 'string'],
                'padding' => ['type' => 'string'],
                'shadow' => ['type' => 'boolean'],
                'boxLeftRight' => ['type' => 'boolean'],
            ],
        ],
        'faq' => [
            'title' => __('FAQ', 'stackless-theme'),
            'description' => __('Create a schema-ready FAQ section with accordions.', 'stackless-theme'),
            'icon' => 'editor-help',
            'callback' => 'stackless_theme_blocks_render_faq',
            'script' => true,
            'attributes' => [
                'schemaEnabled' => ['type' => 'boolean', 'default' => true],
                'multiOpen' => ['type' => 'boolean', 'default' => false],
                'firstOpen' => ['type' => 'boolean', 'default' => true],
            ],
        ],
        'faq-item' => [
            'title' => __('FAQ Item', 'stackless-theme'),
            'description' => __('A single question and answer pair.', 'stackless-theme'),
            'icon' => 'editor-help',
            'parent' => ['stackless/faq'],
            'callback' => 'stackless_theme_blocks_render_faq_item',
            'style' => false,
            'editor' => false,
            // Declared here as well as in the editor script, so writers that keep only
            // server-registered attributes (Unblock, REST block parsers) keep the question.
            'attributes' => [
                'question' => ['type' => 'string'],
                'answer' => ['type' => 'string'],
            ],
        ],
        'github-card' => [
            'title' => __('GitHub Card', 'stackless-theme'),
            'description' => __('Display GitHub repository information. Fetch data automatically from GitHub.', 'stackless-theme'),
            'icon' => 'editor-code',
            'callback' => 'stackless_theme_blocks_render_github_card',
            'attributes' => [
                'repoSlug' => ['type' => 'string'],
                'name' => ['type' => 'string'],
                'description' => ['type' => 'string'],
                'language' => ['type' => 'string'],
                'stars' => ['type' => 'number'],
                'forks' => ['type' => 'number'],
                'openIssues' => ['type' => 'number'],
                'license' => ['type' => 'string'],
                'owner' => ['type' => 'string'],
                'ownerAvatar' => ['type' => 'string'],
                'lastUpdated' => ['type' => 'string'],
                'repoUrl' => ['type' => 'string'],
                'topics' => ['type' => 'array'],
                'cardStyle' => ['type' => 'string'],
                'marginBottom' => ['type' => 'string'],
            ],
        ],
        'key-takeaway' => [
            'title' => __('Key Takeaway', 'stackless-theme'),
            'description' => __('Highlight important points or TL;DR summaries.', 'stackless-theme'),
            'icon' => 'lightbulb',
            'callback' => 'stackless_theme_blocks_render_key_takeaway',
            'attributes' => [
                'label' => ['type' => 'string'],
                'content' => ['type' => 'string'],
                'blockStyle' => ['type' => 'string'],
                'icon' => ['type' => 'string'],
                'bgColor' => ['type' => 'string'],
                'borderColor' => ['type' => 'string'],
                'textColor' => ['type' => 'string'],
                'iconColor' => ['type' => 'string'],
                'marginBottom' => ['type' => 'string'],
                'shadow' => ['type' => 'boolean'],
            ],
        ],
        'npm-card' => [
            'title' => __('npm Package Card', 'stackless-theme'),
            'description' => __('Display npm package information. Fetch data automatically from the npm registry.', 'stackless-theme'),
            'icon' => 'editor-code',
            'callback' => 'stackless_theme_blocks_render_npm_card',
            'attributes' => [
                'packageName' => ['type' => 'string'],
                'description' => ['type' => 'string'],
                'version' => ['type' => 'string'],
                'license' => ['type' => 'string'],
                'weeklyDownloads' => ['type' => 'string'],
                'author' => ['type' => 'string'],
                'homepage' => ['type' => 'string'],
                'repository' => ['type' => 'string'],
                'npmUrl' => ['type' => 'string'],
                'keywords' => ['type' => 'array'],
                'lastPublished' => ['type' => 'string'],
                'cardStyle' => ['type' => 'string'],
                'marginBottom' => ['type' => 'string'],
            ],
        ],
        'plugin-card' => [
            'title' => __('Plugin Card', 'stackless-theme'),
            'description' => __('Display WordPress plugin information. Fetch data automatically from WordPress.org.', 'stackless-theme'),
            'icon' => 'admin-plugins',
            'callback' => 'stackless_theme_blocks_render_plugin_card',
            'attributes' => [
                'schemaEnabled' => ['type' => 'boolean'],
                'price' => ['type' => 'string'],
                'priceCurrency' => ['type' => 'string'],
                'authorType' => ['type' => 'string'],
                'name' => ['type' => 'string'],
                'slug' => ['type' => 'string'],
                'description' => ['type' => 'string'],
                'icon' => ['type' => 'string'],
                'banner' => ['type' => 'string'],
                'rating' => ['type' => 'number'],
                'ratingCount' => ['type' => 'number'],
                'activeInstalls' => ['type' => 'string'],
                'version' => ['type' => 'string'],
                'author' => ['type' => 'string'],
                'testedUpTo' => ['type' => 'string'],
                'requiresWP' => ['type' => 'string'],
                'requiresPHP' => ['type' => 'string'],
                'downloadUrl' => ['type' => 'string'],
                'wpUrl' => ['type' => 'string'],
                'cardStyle' => ['type' => 'string'],
                'showBanner' => ['type' => 'boolean'],
                'showRequirements' => ['type' => 'boolean'],
                'marginBottom' => ['type' => 'string'],
            ],
        ],
        'podcast-card' => [
            'title' => __('Podcast Card', 'stackless-theme'),
            'description' => __('Display a podcast episode card with artwork, metadata, and playback link. Fetches data from RSS feeds.', 'stackless-theme'),
            'icon' => 'microphone',
            'callback' => 'stackless_theme_blocks_render_podcast_card',
            'attributes' => [
                'feedUrl' => ['type' => 'string'],
                'episodeIndex' => ['type' => 'number'],
                'podcastTitle' => ['type' => 'string'],
                'episodeTitle' => ['type' => 'string'],
                'episodeDescription' => ['type' => 'string'],
                'artworkUrl' => ['type' => 'string'],
                'duration' => ['type' => 'string'],
                'publishDate' => ['type' => 'string'],
                'audioUrl' => ['type' => 'string'],
                'episodeUrl' => ['type' => 'string'],
                'cardStyle' => ['type' => 'string'],
                'marginBottom' => ['type' => 'string'],
            ],
        ],
        'pull-quote' => [
            'title' => __('Pull Quote', 'stackless-theme'),
            'description' => __('Highlight a key quote or statement from your content.', 'stackless-theme'),
            'icon' => 'format-quote',
            'callback' => 'stackless_theme_blocks_render_pull_quote',
            'attributes' => [
                'quote' => ['type' => 'string'],
                'citation' => ['type' => 'string'],
                'quoteStyle' => ['type' => 'string'],
                'alignment' => ['type' => 'string'],
                'blockWidth' => ['type' => 'string'],
                'quoteColor' => ['type' => 'string'],
                'citationColor' => ['type' => 'string'],
                'borderColor' => ['type' => 'string'],
                'bgColor' => ['type' => 'string'],
                'fontSize' => ['type' => 'number'],
                'marginBottom' => ['type' => 'string'],
                'shadow' => ['type' => 'boolean'],
            ],
        ],
        'query-loop' => [
            'title' => __('Query Loop', 'stackless-theme'),
            'description' => __('Display posts in a grid or list with a custom query.', 'stackless-theme'),
            'icon' => 'list-view',
            'callback' => 'stackless_theme_blocks_render_query_loop',
            'deps' => ['wp-server-side-render'],
            'attributes' => [
                'layout' => ['type' => 'string', 'default' => 'cards'],
                'postType' => ['type' => 'string', 'default' => 'post'],
                'postsPerPage' => ['type' => 'number', 'default' => 6],
                'columns' => ['type' => 'number', 'default' => 2],
                'orderBy' => ['type' => 'string', 'default' => 'date'],
                'order' => ['type' => 'string', 'default' => 'DESC'],
                'categories' => ['type' => 'string', 'default' => ''],
                'tags' => ['type' => 'string', 'default' => ''],
                'taxonomy' => ['type' => 'string', 'default' => ''],
                'terms' => ['type' => 'string', 'default' => ''],
                'offset' => ['type' => 'number', 'default' => 0],
                'excludeCurrent' => ['type' => 'boolean', 'default' => true],
                'showExcerpt' => ['type' => 'boolean', 'default' => true],
                'excerptLength' => ['type' => 'number', 'default' => 0],
                'postIn' => ['type' => 'string', 'default' => ''],
                'postNotIn' => ['type' => 'string', 'default' => ''],
                'author' => ['type' => 'string', 'default' => ''],
                'secondPostType' => ['type' => 'string', 'default' => ''],
                'secondTaxonomy' => ['type' => 'string', 'default' => ''],
                'secondTerms' => ['type' => 'string', 'default' => ''],
                'showImage' => ['type' => 'boolean', 'default' => true],
                'imageSize' => ['type' => 'string', 'default' => ''],
                'titleTag' => ['type' => 'string', 'default' => 'h2'],
                'showByline' => ['type' => 'boolean', 'default' => true],
                'showCategory' => ['type' => 'boolean', 'default' => true],
                'showAuthor' => ['type' => 'boolean', 'default' => true],
                'showDate' => ['type' => 'boolean', 'default' => true],
                'showAvatar' => ['type' => 'boolean', 'default' => true],
                'readMoreText' => ['type' => 'string', 'default' => ''],
                'featuredCount' => ['type' => 'number', 'default' => 0],
                'noResultsText' => ['type' => 'string', 'default' => ''],
                'classLoop' => ['type' => 'string', 'default' => ''],
                'classItem' => ['type' => 'string', 'default' => ''],
                'classImage' => ['type' => 'string', 'default' => ''],
                'classContent' => ['type' => 'string', 'default' => ''],
                'classTitle' => ['type' => 'string', 'default' => ''],
                'classExcerpt' => ['type' => 'string', 'default' => ''],
                'classByline' => ['type' => 'string', 'default' => ''],
                'classReadMore' => ['type' => 'string', 'default' => ''],
            ],
        ],
        'quote' => [
            'title' => __('Quote', 'stackless-theme'),
            'description' => __('Versatile quote block with blockquote styles, testimonials, callout quotes, and more.', 'stackless-theme'),
            'icon' => 'format-quote',
            'callback' => 'stackless_theme_blocks_render_quote',
            'attributes' => [
                'quote' => ['type' => 'string'],
                'citation' => ['type' => 'string'],
                'role' => ['type' => 'string'],
                'itemReviewed' => ['type' => 'string'],
                'itemType' => ['type' => 'string'],
                'avatarUrl' => ['type' => 'string'],
                'avatarId' => ['type' => 'number'],
                'rating' => ['type' => 'number'],
                'quoteStyle' => ['type' => 'string'],
                'fontFamily' => ['type' => 'string'],
                'quoteColor' => ['type' => 'string'],
                'citationColor' => ['type' => 'string'],
                'bgColor' => ['type' => 'string'],
                'borderColor' => ['type' => 'string'],
                'fontSize' => ['type' => 'number'],
                'marginBottom' => ['type' => 'string'],
                'shadow' => ['type' => 'boolean'],
            ],
        ],
        'related-content' => [
            'title' => __('Related Content', 'stackless-theme'),
            'description' => __('Link to related articles to keep readers engaged.', 'stackless-theme'),
            'icon' => 'admin-links',
            'callback' => 'stackless_theme_blocks_render_related_content',
            'attributes' => [
                'label' => ['type' => 'string'],
                'title' => ['type' => 'string'],
                'description' => ['type' => 'string'],
                'url' => ['type' => 'string'],
                'image' => ['type' => 'string'],
                'imageId' => ['type' => 'number'],
                'postId' => ['type' => 'number'],
                'cardStyle' => ['type' => 'string'],
                'ctaText' => ['type' => 'string'],
                'labelBgColor' => ['type' => 'string'],
                'labelTextColor' => ['type' => 'string'],
                'bgColor' => ['type' => 'string'],
                'borderColor' => ['type' => 'string'],
                'titleColor' => ['type' => 'string'],
                'descColor' => ['type' => 'string'],
                'ctaColor' => ['type' => 'string'],
                'marginBottom' => ['type' => 'string'],
                'shadow' => ['type' => 'boolean'],
                'newTab' => ['type' => 'boolean'],
                'posts' => ['type' => 'array'],
                'layout' => ['type' => 'string'],
                'columns' => ['type' => 'number'],
                'showExcerpts' => ['type' => 'boolean'],
                'showCta' => ['type' => 'boolean'],
            ],
        ],
        'section' => [
            'title' => __('Section', 'stackless-theme'),
            'description' => __('A flexible container with semantic HTML tags, layout controls, custom attributes, and CSS.', 'stackless-theme'),
            'icon' => 'editor-insertmore',
            'callback' => 'stackless_theme_blocks_render_section',
            'attributes' => [
                'htmlTag' => ['type' => 'string', 'default' => 'div'],
                'customTag' => ['type' => 'string', 'default' => ''],
                'sectionCSS' => ['type' => 'string', 'default' => ''],
                'htmlAttributes' => ['type' => 'string', 'default' => ''],
                'ariaHidden' => ['type' => 'boolean', 'default' => false],
                'ariaLabel' => ['type' => 'string', 'default' => ''],
                'ariaLabelledBy' => ['type' => 'string', 'default' => ''],
                'role' => ['type' => 'string', 'default' => ''],
                'customRole' => ['type' => 'string', 'default' => ''],
                'hidden' => ['type' => 'boolean', 'default' => false],
                'anchor' => ['type' => 'string', 'default' => ''],
                'className' => ['type' => 'string', 'default' => ''],
                'align' => ['type' => 'string', 'default' => ''],
            ],
        ],
        'share-notice' => [
            'title' => __('Share Notice', 'stackless-theme'),
            'description' => __('Display quoteable text with social media share buttons.', 'stackless-theme'),
            'icon' => 'networking',
            'callback' => 'stackless_theme_blocks_render_share_notice',
            'attributes' => [
                'text' => ['type' => 'string'],
                'socialMedia' => ['type' => 'string'],
                'blockStyle' => ['type' => 'string'],
                'boxStyle' => ['type' => 'string'],
                'buttonText' => ['type' => 'string'],
                'buttonStyle' => ['type' => 'string'],
                'align' => ['type' => 'string'],
                'alignment' => ['type' => 'string'],
                'marginBottom' => ['type' => 'string'],
                'padding' => ['type' => 'string'],
            ],
        ],
        'side-promotion' => [
            'title' => __('Side Promotion', 'stackless-theme'),
            'description' => __('Display promotional panels in the sidebar or content margins.', 'stackless-theme'),
            'icon' => 'megaphone',
            'callback' => 'stackless_theme_blocks_render_side_promotion',
            'attributes' => [
                'position' => ['type' => 'string'],
                'width' => ['type' => 'number'],
            ],
        ],
        'slider' => [
            'title' => __('Slider', 'stackless-theme'),
            'description' => __('Full-width photo slides with a heading, text and buttons on each.', 'stackless-theme'),
            'icon' => 'slides',
            'keywords' => ['slider', 'slideshow', 'hero', 'banner', 'carousel'],
            'callback' => 'stackless_theme_blocks_render_slider',
            'style_deps' => ['scroller'],
            'script' => 'scroller',
            'supports' => [
                'anchor' => true,
                'className' => true,
                'html' => false,
                'align' => ['wide', 'full'],
                'spacing' => ['margin' => ['top', 'bottom']],
            ],
            'attributes' => [
                'label' => ['type' => 'string', 'default' => ''],
                'height' => ['type' => 'string', 'default' => 'large'],
                'viewportHeight' => ['type' => 'number', 'default' => 100],
                'autoplay' => ['type' => 'boolean', 'default' => false],
                'interval' => ['type' => 'number', 'default' => 6],
                'arrows' => ['type' => 'boolean', 'default' => true],
                'dots' => ['type' => 'boolean', 'default' => true],
                'loop' => ['type' => 'boolean', 'default' => true],
                'align' => ['type' => 'string', 'default' => 'full'],
            ],
        ],
        'slide' => [
            'title' => __('Slide', 'stackless-theme'),
            'description' => __('One slide: a photo, an overlay, and blocks laid over it.', 'stackless-theme'),
            'icon' => 'format-image',
            'parent' => ['stackless/slider'],
            'callback' => 'stackless_theme_blocks_render_slide',
            'style' => false,
            'editor' => false,
            'supports' => [
                'anchor' => true,
                'className' => true,
                'html' => false,
                'reusable' => false,
                'color' => ['text' => true, 'background' => true, 'gradients' => true],
                'spacing' => ['padding' => true],
            ],
            'attributes' => [
                'mediaId' => ['type' => 'number', 'default' => 0],
                'mediaUrl' => ['type' => 'string', 'default' => ''],
                'focalPoint' => ['type' => 'object', 'default' => ['x' => 0.5, 'y' => 0.5]],
                'dimRatio' => ['type' => 'number', 'default' => 40],
                'contentPosition' => ['type' => 'string', 'default' => 'center center'],
            ],
        ],
        'carousel' => [
            'title' => __('Carousel', 'stackless-theme'),
            'description' => __('A row of cards, images, products or posts that scrolls sideways.', 'stackless-theme'),
            'icon' => 'images-alt2',
            'keywords' => ['carousel', 'scroller', 'products', 'cards', 'gallery'],
            'callback' => 'stackless_theme_blocks_render_carousel',
            'style_deps' => ['scroller'],
            'script' => 'scroller',
            'supports' => [
                'anchor' => true,
                'className' => true,
                'html' => false,
                'align' => ['wide', 'full'],
                'spacing' => ['margin' => ['top', 'bottom']],
            ],
            'attributes' => [
                'label' => ['type' => 'string', 'default' => ''],
                'perView' => ['type' => 'number', 'default' => 3],
                'perViewTablet' => ['type' => 'number', 'default' => 2],
                'perViewPhone' => ['type' => 'number', 'default' => 1],
                'gap' => ['type' => 'string', 'default' => 'medium'],
                'arrows' => ['type' => 'boolean', 'default' => true],
                'pagination' => ['type' => 'string', 'default' => 'dots'],
                'snap' => ['type' => 'boolean', 'default' => true],
                'loop' => ['type' => 'boolean', 'default' => false],
                'autoplay' => ['type' => 'boolean', 'default' => false],
                'interval' => ['type' => 'number', 'default' => 6],
                'listClass' => ['type' => 'string', 'default' => ''],
            ],
        ],
        'side-promotion-item' => [
            'title' => __('Promotion Item', 'stackless-theme'),
            'description' => __('A single promotional panel with image, title, and link.', 'stackless-theme'),
            'icon' => 'format-image',
            'parent' => ['stackless/side-promotion'],
            'callback' => 'stackless_theme_blocks_render_side_promotion_item',
            'style' => false,
            'editor' => false,
            'attributes' => [
                'image' => ['type' => 'string'],
                'imageId' => ['type' => 'number'],
                'title' => ['type' => 'string'],
                'url' => ['type' => 'string'],
                'newTab' => ['type' => 'boolean'],
            ],
        ],
        'spoiler' => [
            'title' => __('Spoiler', 'stackless-theme'),
            'description' => __('Click to reveal hidden content.', 'stackless-theme'),
            'icon' => 'hidden',
            'callback' => 'stackless_theme_blocks_render_spoiler',
            'script' => true,
            'attributes' => [
                'label' => ['type' => 'string'],
                'revealedLabel' => ['type' => 'string'],
                'blockStyle' => ['type' => 'string'],
                'bgColor' => ['type' => 'string'],
                'textColor' => ['type' => 'string'],
                'marginBottom' => ['type' => 'string'],
            ],
        ],
        'step' => [
            'title' => __('Step', 'stackless-theme'),
            'icon' => 'editor-ol',
            'parent' => ['stackless/steps'],
            'callback' => 'stackless_theme_blocks_render_step',
            'style' => false,
            'editor' => false,
            'attributes' => [
                'number' => ['type' => 'string'],
                'title' => ['type' => 'string'],
                'text' => ['type' => 'string'],
            ],
        ],
        'steps' => [
            'title' => __('Steps', 'stackless-theme'),
            'description' => __('Create a sequence of steps.', 'stackless-theme'),
            'icon' => 'editor-ol',
            'callback' => 'stackless_theme_blocks_render_steps',
        ],
        'theme-card' => [
            'title' => __('Theme Card', 'stackless-theme'),
            'description' => __('Display WordPress theme information. Fetch data automatically from WordPress.org.', 'stackless-theme'),
            'icon' => 'admin-appearance',
            'callback' => 'stackless_theme_blocks_render_theme_card',
            'attributes' => [
                'schemaEnabled' => ['type' => 'boolean'],
                'price' => ['type' => 'string'],
                'priceCurrency' => ['type' => 'string'],
                'authorType' => ['type' => 'string'],
                'name' => ['type' => 'string'],
                'slug' => ['type' => 'string'],
                'description' => ['type' => 'string'],
                'screenshot' => ['type' => 'string'],
                'rating' => ['type' => 'number'],
                'ratingCount' => ['type' => 'number'],
                'activeInstalls' => ['type' => 'string'],
                'version' => ['type' => 'string'],
                'author' => ['type' => 'string'],
                'requiresWP' => ['type' => 'string'],
                'requiresPHP' => ['type' => 'string'],
                'previewUrl' => ['type' => 'string'],
                'wpUrl' => ['type' => 'string'],
                'cardStyle' => ['type' => 'string'],
                'showRequirements' => ['type' => 'boolean'],
                'marginBottom' => ['type' => 'string'],
            ],
        ],
        'table-of-contents' => [
            'title' => __('Table of Contents', 'stackless-theme'),
            'description' => __('List the headings in this post, with links that jump to each section.', 'stackless-theme'),
            'icon' => 'list-view',
            'keywords' => ['table of contents', 'toc', 'outline', 'headings', 'jump links'],
            'callback' => 'stackless_theme_blocks_render_table_of_contents',
            'script' => true,
            'deps' => ['wp-data'],
            'attributes' => [
                'title' => ['type' => 'string', 'default' => ''],
                'levels' => ['type' => 'string', 'default' => ''],
                // No defaults on the three toggles: unset means "use the default" (see toc.php).
                'hierarchical' => ['type' => 'boolean'],
                'numbering' => ['type' => 'string', 'default' => ''],
                'collapsible' => ['type' => 'boolean'],
                'collapsed' => ['type' => 'boolean'],
                'exclude' => ['type' => 'string', 'default' => ''],
                'min' => ['type' => 'number', 'default' => 0],
            ],
        ],
        'youtube-card' => [
            'title' => __('YouTube Card', 'stackless-theme'),
            'description' => __('Display a YouTube video card. Fetch title and channel automatically from YouTube.', 'stackless-theme'),
            'icon' => 'video-alt3',
            'callback' => 'stackless_theme_blocks_render_youtube_card',
            'attributes' => [
                'videoUrl' => ['type' => 'string'],
                'videoId' => ['type' => 'string'],
                'title' => ['type' => 'string'],
                'channelName' => ['type' => 'string'],
                'thumbnailUrl' => ['type' => 'string'],
                'cardStyle' => ['type' => 'string'],
                'marginBottom' => ['type' => 'string'],
            ],
        ],
        'coupon' => [
            'title' => __('Coupon', 'stackless-theme'),
            'description' => __('A deal with its discount, a code to copy, an expiry date and a button.', 'stackless-theme'),
            'icon' => 'tickets-alt',
            'keywords' => ['coupon', 'deal', 'discount', 'promo code', 'offer'],
            'callback' => 'stackless_theme_blocks_render_coupon',
            'script' => true,
            'attributes' => [
                'discount' => ['type' => 'string', 'default' => ''],
                'title' => ['type' => 'string', 'default' => ''],
                'description' => ['type' => 'string', 'default' => ''],
                'code' => ['type' => 'string', 'default' => ''],
                'url' => ['type' => 'string', 'default' => ''],
                'buttonText' => ['type' => 'string', 'default' => ''],
                'expires' => ['type' => 'string', 'default' => ''],
                'whenExpired' => ['type' => 'string', 'default' => 'mark'],
                'newTab' => ['type' => 'boolean', 'default' => true],
                'sponsored' => ['type' => 'boolean', 'default' => false],
            ],
        ],
        'tabs' => [
            'title' => __('Tabs', 'stackless-theme'),
            'description' => __('Panels of content behind a row of tabs.', 'stackless-theme'),
            'icon' => 'category',
            'keywords' => ['tabs', 'tabbed', 'panels', 'switcher'],
            'callback' => 'stackless_theme_blocks_render_tabs',
            'script' => true,
            'supports' => [
                'anchor' => true,
                'className' => true,
                'html' => false,
                'align' => ['wide', 'full'],
                'spacing' => ['margin' => ['top', 'bottom']],
                'typography' => ['fontSize' => true, 'lineHeight' => true],
            ],
            'attributes' => [
                'label' => ['type' => 'string', 'default' => ''],
                'justify' => ['type' => 'string', 'default' => 'start'],
                'phone' => ['type' => 'string', 'default' => 'accordion'],
            ],
        ],
        'tab' => [
            'title' => __('Tab', 'stackless-theme'),
            'description' => __('One tab: its title and the blocks it shows.', 'stackless-theme'),
            'icon' => 'category',
            'parent' => ['stackless/tabs'],
            'callback' => 'stackless_theme_blocks_render_tab',
            'style' => false,
            'editor' => false,
            'supports' => [
                'anchor' => true,
                'className' => true,
                'html' => false,
                'reusable' => false,
                'spacing' => ['padding' => true],
                'typography' => ['fontSize' => true, 'lineHeight' => true],
                'color' => ['text' => true, 'background' => true],
            ],
            'attributes' => [
                'title' => ['type' => 'string', 'default' => ''],
            ],
        ],
        'timeline' => [
            'title' => __('Timeline', 'stackless-theme'),
            'description' => __('Dated entries along a line, for histories, changelogs and roadmaps.', 'stackless-theme'),
            'icon' => 'backup',
            'keywords' => ['timeline', 'history', 'changelog', 'roadmap', 'events'],
            'callback' => 'stackless_theme_blocks_render_timeline',
            'supports' => [
                'anchor' => true,
                'className' => true,
                'html' => false,
                'align' => ['wide', 'full'],
                'spacing' => ['margin' => ['top', 'bottom']],
                'typography' => ['fontSize' => true, 'lineHeight' => true],
                'color' => ['text' => true, 'background' => true],
            ],
        ],
        'timeline-item' => [
            'title' => __('Timeline Item', 'stackless-theme'),
            'description' => __('One entry: a date, a title and what happened.', 'stackless-theme'),
            'icon' => 'backup',
            'parent' => ['stackless/timeline'],
            'callback' => 'stackless_theme_blocks_render_timeline_item',
            'style' => false,
            'editor' => false,
            'supports' => [
                'anchor' => true,
                'className' => true,
                'html' => false,
                'reusable' => false,
                'spacing' => ['padding' => true],
                'typography' => ['fontSize' => true, 'lineHeight' => true],
                'color' => ['text' => true, 'background' => true],
            ],
            'attributes' => [
                'date' => ['type' => 'string', 'default' => ''],
                'title' => ['type' => 'string', 'default' => ''],
            ],
        ],
        'link-card' => [
            'title' => __('Link Card', 'stackless-theme'),
            'description' => __('Preview any web page as a card. Fetch its title, description and image automatically.', 'stackless-theme'),
            'icon' => 'admin-site-alt3',
            'keywords' => ['link', 'preview', 'bookmark', 'url', 'open graph'],
            'callback' => 'stackless_theme_blocks_render_link_card',
            'attributes' => [
                'url' => ['type' => 'string', 'default' => ''],
                'title' => ['type' => 'string', 'default' => ''],
                'description' => ['type' => 'string', 'default' => ''],
                'image' => ['type' => 'string', 'default' => ''],
                'imageId' => ['type' => 'number'],
                'siteName' => ['type' => 'string', 'default' => ''],
                'cardStyle' => ['type' => 'string', 'default' => 'card'],
                'newTab' => ['type' => 'boolean', 'default' => true],
                'nofollow' => ['type' => 'boolean', 'default' => false],
                'sponsored' => ['type' => 'boolean', 'default' => false],
            ],
        ],
        'app-card' => [
            'title' => __('App Card', 'stackless-theme'),
            'description' => __('Display a mobile app with its icon, rating, price and store buttons. Fetch data automatically from the App Store or Google Play.', 'stackless-theme'),
            'icon' => 'smartphone',
            'keywords' => ['app', 'ios', 'android', 'app store', 'google play'],
            'callback' => 'stackless_theme_blocks_render_app_card',
            'attributes' => [
                'appStoreUrl' => ['type' => 'string', 'default' => ''],
                'playStoreUrl' => ['type' => 'string', 'default' => ''],
                'name' => ['type' => 'string', 'default' => ''],
                'developer' => ['type' => 'string', 'default' => ''],
                'description' => ['type' => 'string', 'default' => ''],
                'icon' => ['type' => 'string', 'default' => ''],
                'iconId' => ['type' => 'number'],
                'category' => ['type' => 'string', 'default' => ''],
                'rating' => ['type' => 'number'],
                'ratingCount' => ['type' => 'number'],
                'price' => ['type' => 'string', 'default' => ''],
                'priceCurrency' => ['type' => 'string', 'default' => 'USD'],
                'schemaEnabled' => ['type' => 'boolean', 'default' => true],
                'cardStyle' => ['type' => 'string', 'default' => 'card'],
            ],
        ],
        'person-card' => [
            'title' => __('Person Card', 'stackless-theme'),
            'description' => __('Introduce a person with a photo, role, short bio and links.', 'stackless-theme'),
            'icon' => 'businessperson',
            'keywords' => ['person', 'author', 'team', 'bio', 'profile'],
            'callback' => 'stackless_theme_blocks_render_person_card',
            'deps' => ['wp-core-data'],
            'attributes' => [
                'name' => ['type' => 'string', 'default' => ''],
                'role' => ['type' => 'string', 'default' => ''],
                'organization' => ['type' => 'string', 'default' => ''],
                'bio' => ['type' => 'string', 'default' => ''],
                'image' => ['type' => 'string', 'default' => ''],
                'imageId' => ['type' => 'number'],
                'url' => ['type' => 'string', 'default' => ''],
                'links' => ['type' => 'array', 'default' => [], 'items' => ['type' => 'string']],
                'cardStyle' => ['type' => 'string', 'default' => 'card'],
                'schemaEnabled' => ['type' => 'boolean', 'default' => true],
            ],
        ],
    ];
    /**
     * Filters the block definitions. Stackless Pro and child plugins add blocks here.
     */
    $blocks = (array) apply_filters('stackless_theme_blocks', $blocks);
    return $blocks;
}

/** The hook part name of a block: "key-takeaway" is the part "block_key_takeaway". */
function stackless_theme_blocks_part(string $slug): string
{
    return 'block_' . str_replace('-', '_', $slug);
}

/** Whether WordPress prints a block's stylesheet only on pages that render the block. */
function stackless_theme_blocks_on_demand(): bool
{
    if (function_exists('wp_should_load_block_assets_on_demand')) {
        return wp_should_load_block_assets_on_demand();
    }
    return function_exists('wp_should_load_separate_core_block_assets') && wp_should_load_separate_core_block_assets();
}

/** A block asset's theme-relative path, or '' when the file does not exist. */
function stackless_theme_blocks_asset(string $type, string $name): string
{
    $path = 'assets/' . $type . '/blocks/' . $name . '.' . $type;
    return is_readable(STACKLESS_THEME_DIR . '/' . $path) ? stackless_theme_asset($path) : '';
}

/**
 * WordPress drops a declared attribute whose stored value fails its type before the block renders.
 * Attributes declared without a default (the ones the editor scripts also declare, registered here
 * so writers that keep only server-registered attributes keep them) accept any scalar, so a value
 * a script or AI writer stored as 1 instead of "1" still reaches the render callback, as it did
 * before they were declared. The callbacks already read these values loosely.
 */
function stackless_theme_blocks_loose_attributes(array $attributes): array
{
    foreach ($attributes as $name => $schema) {
        if (!is_array($schema) || array_key_exists('default', $schema) || isset($schema['enum'])) {
            continue;
        }
        $type = $schema['type'] ?? null;
        if (in_array($type, ['string', 'number', 'integer', 'boolean'], true)) {
            $attributes[$name]['type'] = ['string', 'number', 'boolean'];
        }
    }
    return $attributes;
}

add_action('init', 'stackless_theme_blocks_register');
function stackless_theme_blocks_register(): void
{
    // The token bridge and the utility classes the block markup uses. Every block stylesheet
    // depends on it, so it loads with the first block on a page and never without one.
    // Its utility and palette parts register on their own; the editor loads both with the bridge,
    // the front end adds each one only when a rendered block uses it (stackless_theme_blocks_bridge_parts).
    $bridge = stackless_theme_blocks_asset('css', 'bridge');
    if ($bridge !== '') {
        $parts = [];
        foreach (array_keys(stackless_theme_blocks_bridge_part_map()) as $part) {
            $part_css = stackless_theme_blocks_asset('css', 'bridge-' . $part);
            if ($part_css !== '') {
                wp_register_style('stackless-blocks-' . $part, STACKLESS_THEME_URI . '/' . $part_css, [], stackless_theme_asset_version($part_css));
                $parts[] = 'stackless-blocks-' . $part;
            }
        }
        wp_register_style('stackless-blocks', STACKLESS_THEME_URI . '/' . $bridge, (is_admin() || !stackless_theme_split_css()) ? $parts : [], stackless_theme_asset_version($bridge));
    }

    // In the editor every block's stylesheet loads, since any block can be inserted. On the
    // front end WordPress prints a registered block style on demand when the site loads block
    // assets that way; where it would print them all on every page, the handle stays off the
    // block type and the render callback enqueues it instead (see stackless_theme_blocks_render).
    $attach = is_admin() || stackless_theme_blocks_on_demand();

    foreach (stackless_theme_blocks() as $slug => $block) {
        $args = [
            'api_version' => 3,
            'title' => $block['title'] ?? $slug,
            'category' => 'stackless',
            'textdomain' => 'stackless-theme',
            'supports' => stackless_theme_blocks_supports((string) $slug, $block),
        ];
        foreach (['description', 'icon', 'parent', 'keywords', 'attributes'] as $key) {
            if (isset($block[$key])) {
                $args[$key] = $block[$key];
            }
        }
        if (!empty($args['attributes'])) {
            $args['attributes'] = stackless_theme_blocks_loose_attributes((array) $args['attributes']);
        }
        if (!empty($block['callback']) && is_callable($block['callback'])) {
            $args['render_callback'] = stackless_theme_blocks_render((string) $slug, $block['callback']);
        }

        $handle = 'stackless-block-' . $slug;
        $css = ($block['style'] ?? true) ? stackless_theme_blocks_asset('css', (string) $slug) : '';
        if ($css !== '') {
            $style_deps = ['stackless-blocks'];
            foreach ((array) ($block['style_deps'] ?? []) as $shared) {
                $shared_css = stackless_theme_blocks_asset('css', (string) $shared);
                if ($shared_css === '') {
                    continue;
                }
                if (!wp_style_is('stackless-block-' . $shared, 'registered')) {
                    wp_register_style('stackless-block-' . $shared, STACKLESS_THEME_URI . '/' . $shared_css, ['stackless-blocks'], stackless_theme_asset_version($shared_css));
                }
                $style_deps[] = 'stackless-block-' . $shared;
            }
            wp_register_style($handle, STACKLESS_THEME_URI . '/' . $css, $style_deps, stackless_theme_asset_version($css));
            if ($attach) {
                $args['style_handles'] = [$handle];
            }
        } elseif ($attach && $bridge !== '') {
            // No stylesheet of its own: the block still needs the utility classes.
            $args['style_handles'] = ['stackless-blocks'];
        }

        // A shared script (the Slider's and Carousel's) registers once under its own name.
        $script = !empty($block['script']) ? (is_string($block['script']) ? $block['script'] : (string) $slug) : '';
        $js = $script !== '' ? stackless_theme_blocks_asset('js', $script) : '';
        if ($js !== '') {
            $script_handle = 'stackless-block-' . $script;
            if (!wp_script_is($script_handle, 'registered')) {
                wp_register_script($script_handle, STACKLESS_THEME_URI . '/' . $js, [], stackless_theme_asset_version($js), ['in_footer' => true, 'strategy' => 'defer']);
            }
            $args['view_script_handles'] = [$script_handle];
        }

        register_block_type('stackless/' . $slug, $args);
    }
}

/**
 * The bridge's optional parts and the class names that call for each: the utility classes the
 * block markup carries, and the extra palette slugs of the *ColorClass attributes.
 *
 * @return array<string, string> part => regex matched against one class name
 */
function stackless_theme_blocks_bridge_part_map(): array
{
    return [
        'utilities' => '/^(?:m[bt]-(?:none|small|half|single|mid|double|triple)|mr-single|pb-single|block-(?:half|half-tb|single|mid|double|triple)'
            . '|text-(?:center|left|right|sec|warning|small)|small|small-text|bold|caps|lh-tight|(?:large|med|small)-title|grid-[23]|gap-half'
            . '|flex-(?:column|row|wrap)|shadow|shadow-small|image-overlay|button-(?:arrow|outline|pill)|white)$/',
        'palette' => '/^has-(?:secondary|action|button-sec|accent|links|button|tertiary|offwhite|background|bordered|text|text-sec|headline'
            . '|button-text|button-sec-text|electric-indigo|cyber-lime|hot-coral|rose|amber|teal|sky|violet|slate|midnight|charcoal'
            . '|lavender|mint|peach|blush)(?:-background)?-color$/',
    ];
}

/**
 * Adds the bridge parts a rendered Stackless block needs. A part becomes a dependency of the bridge,
 * so it prints just before it, where its rules sat when they were one file; once the bridge has
 * printed, the part is queued on its own.
 */
add_filter('render_block', 'stackless_theme_blocks_bridge_parts', 10, 2);
function stackless_theme_blocks_bridge_parts($content, array $block)
{
    static $added = [];
    if (is_admin() || !is_string($content) || $content === '' || strpos((string) ($block['blockName'] ?? ''), 'stackless/') !== 0) {
        return $content;
    }
    $map = array_diff_key(stackless_theme_blocks_bridge_part_map(), $added);
    if (!$map || !preg_match_all('/\bclass="([^"]*)"/', $content, $m)) {
        return $content;
    }
    $classes = array_unique(preg_split('/\s+/', implode(' ', $m[1]), -1, PREG_SPLIT_NO_EMPTY));
    $styles = wp_styles();
    foreach ($map as $part => $pattern) {
        $handle = 'stackless-blocks-' . $part;
        if (!wp_style_is($handle, 'registered')) {
            continue;
        }
        foreach ($classes as $class) {
            if ($class === 'has-text-color' || !preg_match($pattern, $class)) {
                continue;
            }
            $added[$part] = true;
            $bridge = $styles->registered['stackless-blocks'] ?? null;
            if ($bridge && !wp_style_is('stackless-blocks', 'done')) {
                if (!in_array($handle, $bridge->deps, true)) {
                    $bridge->deps[] = $handle;
                }
            } else {
                wp_enqueue_style($handle);
            }
            break;
        }
    }
    return $content;
}

/** The stylesheet handle a block needs on the front end, or '' when it needs none. */
function stackless_theme_blocks_style_handle(string $slug): string
{
    if (wp_style_is('stackless-block-' . $slug, 'registered')) {
        return 'stackless-block-' . $slug;
    }
    return wp_style_is('stackless-blocks', 'registered') ? 'stackless-blocks' : '';
}

add_filter('block_categories_all', 'stackless_theme_blocks_category');
function stackless_theme_blocks_category(array $categories): array
{
    return array_merge([['slug' => 'stackless', 'title' => __('Stackless', 'stackless-theme')]], $categories);
}

/**
 * Supports. Keep the baseline as it is: the inspector controls write these attributes, and
 * stored content depends on them.
 */
function stackless_theme_blocks_supports(string $slug, array $block = []): array
{
    if (isset($block['supports']) && is_array($block['supports'])) {
        $supports = $block['supports'];
    } elseif (in_array($slug, ['faq-item', 'step', 'side-promotion-item'], true)) {
        $supports = [
            'anchor' => true,
            'className' => true,
            'spacing' => ['padding' => true],
            'typography' => ['fontSize' => true, 'lineHeight' => true],
            'color' => ['text' => true, 'background' => true],
        ];
    } else {
        $supports = [
            'anchor' => true,
            'className' => true,
            'spacing' => ['margin' => ['top', 'bottom'], 'padding' => true],
            'typography' => ['fontSize' => true, 'lineHeight' => true, '__experimentalFontFamily' => true],
            'color' => ['text' => true, 'background' => true],
            'background' => ['backgroundImage' => true, 'gradient' => true],
            'dimensions' => ['minWidth' => true],
        ];
    }

    $extras = [
        'callout' => ['align' => true],
        'content-upgrade' => ['align' => true],
        'share-notice' => ['align' => true],
        'pull-quote' => ['align' => ['wide', 'full']],
        'quote' => ['align' => ['wide', 'full']],
        'query-loop' => ['align' => ['wide', 'full']],
        'section' => [
            'align' => ['wide', 'full'],
            'anchor' => true,
            'html' => false,
            'className' => true,
            'layout' => [
                'allowSwitching' => true,
                'allowInheriting' => true,
                'allowEditing' => true,
                'allowSizingOnChildren' => true,
                'default' => ['type' => 'default'],
            ],
            'spacing' => [
                'margin' => ['top', 'bottom'],
                'padding' => true,
                'blockGap' => true,
            ],
            'color' => [
                'text' => true,
                'background' => true,
                'gradients' => true,
                'link' => true,
                'heading' => true,
            ],
            'background' => [
                'backgroundImage' => true,
                'backgroundSize' => true,
            ],
            'border' => [
                'color' => true,
                'radius' => true,
                'style' => true,
                'width' => true,
            ],
            'shadow' => true,
            'dimensions' => [
                'minHeight' => true,
                'minWidth' => true,
                'aspectRatio' => true,
            ],
            'position' => [
                'sticky' => true,
            ],
        ],
        'faq' => ['html' => false],
        'faq-item' => ['html' => false],
        'steps' => ['html' => false],
        'step' => ['html' => false],
    ];
    if (isset($extras[$slug])) {
        $supports = array_merge($supports, $extras[$slug]);
    }

    // These blocks own textColor, or fontSize and fontFamily, as attributes that hold raw CSS
    // values. The core support of the same name would write a preset slug into them.
    if (in_array($slug, ['callout', 'content-upgrade', 'key-takeaway', 'spoiler'], true)) {
        unset($supports['color']);
    }
    if (in_array($slug, ['pull-quote', 'quote'], true)) {
        $supports['typography'] = ['lineHeight' => true];
    }

    return (array) apply_filters('stackless_theme_blocks_supports', $supports, $slug);
}

/* ------------------------------------------------------------------ Editor */

add_action('enqueue_block_editor_assets', 'stackless_theme_blocks_editor_assets');
function stackless_theme_blocks_editor_assets(): void
{
    $common = stackless_theme_blocks_asset('js', 'editor/common');
    if ($common === '') {
        return;
    }
    $base = ['wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n', 'wp-data'];
    wp_enqueue_script('stackless-blocks-editor', STACKLESS_THEME_URI . '/' . $common, $base, stackless_theme_asset_version($common), ['in_footer' => true]);
    wp_add_inline_script('stackless-blocks-editor', 'window.StacklessBlocks = Object.assign(window.StacklessBlocks || {}, ' . wp_json_encode(stackless_theme_blocks_editor_data()) . ');', 'before');
    wp_add_inline_script('stackless-blocks-editor', 'window.StacklessTocDefaults = ' . wp_json_encode(stackless_theme_blocks_toc_defaults()) . ';', 'before');
    wp_add_inline_script('stackless-blocks-editor', 'window.StacklessCardImages = ' . wp_json_encode(stackless_theme_blocks_card_editor_data()) . ';', 'before');
    wp_add_inline_script('stackless-blocks-editor', 'window.StacklessRelatedContent = ' . wp_json_encode([
        'ajaxUrl' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('stackless_search_posts'),
    ]) . ';', 'before');

    $post_types = [];
    foreach (get_post_types(['public' => true], 'objects') as $type) {
        $post_types[] = ['label' => $type->label, 'value' => $type->name];
    }
    $taxonomies = [];
    foreach (get_taxonomies(['public' => true], 'objects') as $taxonomy) {
        $taxonomies[] = ['label' => $taxonomy->label, 'value' => $taxonomy->name];
    }
    wp_add_inline_script('stackless-blocks-editor', 'window.StacklessQueryLoop = ' . wp_json_encode(['postTypes' => $post_types, 'taxonomies' => $taxonomies]) . ';', 'before');

    $translate = function_exists('wp_set_script_translations');
    $languages = STACKLESS_THEME_DIR . '/languages';
    if ($translate) {
        wp_set_script_translations('stackless-blocks-editor', 'stackless-theme', $languages);
    }
    foreach (stackless_theme_blocks() as $slug => $block) {
        if (($block['editor'] ?? true) === false) {
            continue;
        }
        $js = stackless_theme_blocks_asset('js', 'editor/' . $slug);
        if ($js === '') {
            continue;
        }
        $handle = 'stackless-block-editor-' . $slug;
        $deps = array_merge(['stackless-blocks-editor'], (array) ($block['deps'] ?? []));
        wp_enqueue_script($handle, STACKLESS_THEME_URI . '/' . $js, $deps, stackless_theme_asset_version($js), ['in_footer' => true]);
        if ($translate) {
            wp_set_script_translations($handle, 'stackless-theme', $languages);
        }
    }
}

/** Editor-only styles. Loaded through enqueue_block_assets so they reach the editor's iframe. */
add_action('enqueue_block_assets', 'stackless_theme_blocks_editor_styles');
function stackless_theme_blocks_editor_styles(): void
{
    if (!is_admin()) {
        return;
    }
    $css = stackless_theme_blocks_asset('css', 'editor');
    if ($css !== '') {
        wp_enqueue_style('stackless-blocks-editor', STACKLESS_THEME_URI . '/' . $css, ['stackless-blocks'], stackless_theme_asset_version($css));
    }
}

/**
 * Data for the editor scripts: the palette for the color-class pickers, the icon picker's
 * options with their SVG, the card blocks' small icons, and the popup list (empty until
 * Stackless Pro's Popups module fills it through the filter).
 */
function stackless_theme_blocks_editor_data(): array
{
    $colors = ['slug' => [], 'hex' => []];
    foreach (stackless_theme_blocks_palette() as $slug => $color) {
        $colors['slug'][$slug] = $color;
        $colors['hex'][$color] = $slug;
    }
    $icons = stackless_theme_blocks_icon_options();
    $svg = [];
    foreach ($icons as $icon) {
        $svg[$icon['value']] = stackless_theme_blocks_icon($icon['value']);
    }
    // Older names in converted content draw in the preview too, without joining the picker.
    foreach (array_keys(stackless_theme_blocks_icon_aliases()) as $alias) {
        $svg['stb-icon-' . $alias] = $svg['stb-icon-' . $alias] ?? stackless_theme_blocks_icon($alias);
    }
    $data = [
        'colors' => $colors,
        'icons' => $icons,
        'iconSvg' => $svg,
        'cardIcons' => stackless_theme_blocks_card_icons(),
        'person' => stackless_theme_blocks_card_person_editor_data(),
        'popups' => [['label' => __('None', 'stackless-theme'), 'value' => '']],
    ];
    return (array) apply_filters('stackless_theme_blocks_editor_data', $data);
}

/** Post search for the Related Content block's picker. */
add_action('wp_ajax_stackless_search_posts', 'stackless_theme_blocks_search_posts');
function stackless_theme_blocks_search_posts(): void
{
    check_ajax_referer('stackless_search_posts', 'nonce');
    if (!current_user_can('edit_posts')) {
        wp_send_json_error(__('You do not have permission to search posts.', 'stackless-theme'), 403);
    }
    $search = isset($_GET['search']) ? sanitize_text_field(wp_unslash($_GET['search'])) : '';
    if (strlen($search) < 2) {
        wp_send_json_success([]);
    }
    $query = new WP_Query([
        'post_type' => get_post_types(['public' => true]),
        'post_status' => 'publish',
        'has_password' => false,
        's' => $search,
        'posts_per_page' => 5,
        'no_found_rows' => true,
    ]);
    $results = [];
    foreach ($query->posts as $post) {
        $thumb = get_the_post_thumbnail_url($post, 'thumbnail');
        $source = post_password_required($post)
            ? ''
            : ($post->post_excerpt !== '' ? $post->post_excerpt : strip_shortcodes(excerpt_remove_blocks($post->post_content)));
        $type = get_post_type_object($post->post_type);
        $results[] = [
            'id' => $post->ID,
            'title' => get_the_title($post),
            'excerpt' => wp_trim_words(wp_strip_all_tags($source), 20, '&hellip;'),
            'url' => get_permalink($post),
            'thumbnail' => $thumb ? $thumb : '',
            'type' => $type ? $type->labels->singular_name : $post->post_type,
        ];
    }
    wp_send_json_success($results);
}
