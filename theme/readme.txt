=== Stackless ===
Contributors: gauravtiwari
Requires at least: 6.6
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 2.6.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A minimal classic theme for blogs, sites and stores. A store plugin is optional: WooCommerce, Easy Digital Downloads and FluentCart are styled when active.

== Description ==

Stackless is a quiet, fast classic theme. It styles every semantic HTML element and every form control, and works on its own for a blog or a business site with no plugin. When a store plugin is active it also styles WooCommerce's classic templates and its Cart and Checkout blocks, Easy Digital Downloads' downloads, checkout, receipts and account pages, and every Stackless for WooCommerce and Stackless for EDD module (wishlist, sold count, quotes, licenses, subscriptions, saved carts, order bumps and more).

* Classic PHP templates with full Block Editor support: theme.json palette, type scale, spacing, wide and full alignment, editor styles.
* System font stack by default and no jQuery. Eleven open-source fonts are included and load only when you pick them.
* Header with logo, two-level primary menu and full-screen search; with a store active, an account link and live cart count.
* With WooCommerce or Easy Digital Downloads, the search shows live product results, popular categories and best sellers.
* Single product pages with a sticky summary column; editorial single posts with author box, related posts, optional sidebar layouts and per-post layout choices.
* Footer widget area and footer menu. Optional "Shop" widget area above the product grid.
* One Customizer panel for colors, typography, widths, the header and mobile menu, blog and archives, single posts, custom post types, store elements, the footer line and header and footer code.
* Full width and Canvas templates, and per-page options to hide the title, header or footer or lay the header over the first section.
* Page Blocks Builder regions (header, hero, before and after content, sidebar, footer, 404, shop and store) and an edge-to-edge builder template.
* Settings export and import with backups.

== Installation ==

1. Appearance → Themes → Add New → Upload Theme, choose stackless-theme.zip, then Activate.
2. Appearance → Menus: assign menus to "Primary menu" and "Footer menu". Without a primary menu the header lists a few top-level pages, and the shop when a store plugin is active.
3. Appearance → Customize → Site Identity: add a logo.

== Copyright ==

Stackless theme, Copyright 2026 Gaurav Tiwari. Distributed under the terms of the GNU GPL v2 or later.

Design tokens follow Tabler (https://tabler.io), Copyright (c) 2018-2026 codecalm.net, MIT License.
Icons: Tabler Icons 3.47.0 (https://tabler.io/icons), Copyright (c) 2020-2026 Paweł Kuna, MIT License.

Fonts in assets/fonts, each under the SIL Open Font License 1.1 (OFL.txt beside each font), subset to Latin and converted to WOFF2:
Gatilab Sans, Copyright 2026 The Gatilab Sans Project Authors (https://github.com/gatilab/gatilab-sans), portions Copyright 2016-2020 The Inter Project Authors.
Inter, Copyright 2016 The Inter Project Authors (https://github.com/rsms/inter).
Geist and Geist Serif, Copyright 2024-2026 The Geist Project Authors (https://github.com/vercel/geist-font).
Allo, Copyright 2026 Josh Puckett (https://joshpuckett.me), portions Copyright 2016 The Inter Project Authors.
Intern, Copyright 2016 The Inter Project Authors, Copyright 2026 Luke.
Newsreader, Copyright 2020 The Newsreader Project Authors (https://github.com/productiontype/Newsreader).
Anton, Copyright 2020 The Anton Project Authors (https://github.com/googlefonts/AntonFont).
Bebas Neue, Copyright 2019 The Bebas Neue Project Authors (https://github.com/dharmatype/Bebas-Neue).
Oswald, Copyright 2016 The Oswald Project Authors (https://github.com/googlefonts/OswaldFont).
Archivo Black, Copyright 2017 The Archivo Black Project Authors (https://github.com/Omnibus-Type/ArchivoBlack).

== Changelog ==

= 2.6.0 =
* New: one text size sets your typography. Choose it in Customize > Stackless Theme > Typography > Text size, and headings, the post title and the post intro keep their proportion to it. Phones get smaller sizes by themselves. Empty size fields show the size they will get, and a size you type for one heading level still wins.
* New: theme CSS compiles into one stylesheet, with your Customizer settings in it, each time you save. Pages load far fewer files, and every rule keeps its order. It is on by default; to go back, pick another option under Performance > Theme stylesheets.
* New: the styles of the Stackless blocks in a post are joined into one file when the post is saved. This is now on by default too, under Performance.
* Fix: Text size and Line height now reach posts and pages. Before, posts stayed at 18 px and pages at 17 px whatever you chose. If you have set a text size, your posts, pages and headings change to match it. Sites without typography settings look the same.
* Fix: the post title follows the heading line height and the H1 letter spacing, tables follow the paragraph spacing, and the block editor shows the same sizes as the site.
* Fix: an included font downloads once on sites with a CDN plugin that changes file addresses. Before, browsers could fetch it twice.
* Change: the included fonts are up to 40% smaller and look the same. Gatilab Sans goes from 95 to 68 KB and Inter from 62 to 37 KB. Alternate letter shapes and automatic fractions are no longer in the files, so custom CSS that turns them on has no effect.
* Change: the currency switcher asks your site for the visitor's currency only on pages that show prices, or when someone reaches for the switcher. Before, it asked on every page.

= 2.5.0 =
* New: the Section block converts to and from the core Group block, and can be ungrouped like a Group. Inner blocks, the HTML tag and shared settings carry over. Section CSS, custom attributes and ARIA settings have no place on a Group and are dropped on the way there.
* New: card styles for the Section block under Styles (Card, Raised Card, Outline Card, Muted Card and Accent Card), and two new variations in the inserter, Section Card and Section Card Grid. Translated into German, French, Spanish and Italian.
* New: more blocks convert to and from core blocks. Quote, Pull Quote, Spoiler and Steps convert back to Quote, Pullquote, Details and List. FAQ converts with Details and Accordion, Share Notice with Quote, YouTube Card with a YouTube Embed, and Carousel with Gallery. Paragraphs become a Callout or Key Takeaway, and Callout and Content Upgrade become a Group. Spoiler and Carousel can be ungrouped.
* New: six blocks. Coupon shows a deal with its discount, a code to copy, an expiry date and a button, and marks or hides itself after its last day, on cached pages too. Tabs holds any blocks behind a row of tabs, works from the keyboard, becomes an accordion on phones and shows every panel when scripts are off. Timeline lists dated entries along a line, with an alternating style. Link Card previews any web page from its link, App Card fills itself in from an App Store or Google Play link, and Person Card introduces someone with a photo, role, bio and links. Tabs convert with Details and Accordion, Timeline with List, and an Embed becomes a Link Card. All are translated into German, French, Spanish and Italian.
* Change: blocks at their default settings print fewer classes. Their default spacing and text styles now come from each block's stylesheet instead of utility classes such as mb-double, and pages look the same. Custom CSS that targets a block through one of those classes (for example .callout.mt-double) needs the block's own class instead. Developers can change which classes are dropped with the stackless_theme_blocks_default_classes filter.

= 2.4.8 =
* New: a post updated after the day it was published can show its original publish date: at the end of the post, after the author box, or beside the updated date in the byline. Choose the place and edit the sentence in Customize > Stackless Theme > Single posts. It is off by default and translated into German, French, Spanish and Italian.
* Fix: in the list layout, featured images further down the page no longer stretch their cards to about 1,500 pixels tall on WordPress 6.7 and later. Cards with the Original image ratio are fixed in grids too. Portrait and square images now show in their own shape there, so those cards are taller than the rest; pick a fixed ratio for cards of the same height.

= 2.4.7 =
* Fix: on phones, tables with fixed width cells and Comparison tables give every column enough room and scroll sideways. Before, words broke in half and headings ran into each other.

= 2.4.6 =
* Fix: a Section block with its own CSS keeps its layout. Its content width, block spacing, grid and row settings now apply on the site, as they do in the editor. The space around headings and paragraphs inside these sections can change a little.
* Fix: on the Full width and Canvas templates, text above or below a section with its own CSS keeps its usual space.
* Fix: the Slider is full width by default on WordPress 6.6.
* Change: at the Easy Digital Downloads checkout, corners follow the Corner radius setting of Checkout Builder in Stackless for EDD. If you never changed that setting, corners go from the theme's small ones (2px by default) to 4px.

= 2.4.5 =
* Fix: at the WooCommerce Cart and Checkout blocks, a new error stops below the sticky header. Before, the header covered it, so a refused order looked like a button that did nothing.
* Fix: shipping options at the Checkout block fill their column.
* Fix: the classic editor no longer shows a blue line while you type.

= 2.4.4 =
* Fix: the currency selector in the header, phone menu and footer shows its dropdown arrow again with Stackless for WooCommerce 2.7 and Stackless for EDD 2.7.

= 2.4.3 =
* Fix: on WooCommerce product pages, related products and up-sells no longer slide over the product summary and its buy buttons.
* Fix: country and state fields at the Checkout block keep the height of the other fields.
* Fix: the WooCommerce Mini-Cart drawer opens inside the window.
* Improved: a product summary taller than the window scrolls to its end before it stays in place, so its buttons are always in reach.
* Improved: the comment form's consent checkbox is larger, and its whole label can be tapped.

= 2.4.2 =
* Improved: on WooCommerce product pages, up-sells and related products run the full width below the gallery and summary, so a short summary no longer leaves half the page empty beside them.
* Improved: product tabs no longer repeat their label as a heading inside the panel ("Description", "Additional information").
* Improved: an open FAQ item is marked by its border color alone, without the glow.
* Fix: the phone menu drawer starts below the header wherever the header sits, so an announcement bar or a scrolled page no longer puts the first menu item under the logo.

= 2.4.1 =
* Improved: password-protected downloads and FluentCart products hide their price, image, excerpt, sale badge and buy buttons until the password is entered. Protected posts also stay out of Query Loop excerpts, the block editor's post search, live download search, and popular and related downloads.
* Improved: Section blocks are stricter about custom CSS and tags. A value added or changed by a user without the unfiltered_html capability is no longer trusted just because the post's author has it, Sections inside synced patterns are checked against the pattern, and a custom tag can't be script or style. Callout and Content Upgrade background images accept only http and https links.
* Improved: importing a settings file or restoring a backup keeps the settings that need the unfiltered_html capability when the person doing it lacks that capability.
* Improved: screen readers hear the star rating and rating count on plugin and theme cards, and the star and fork counts on GitHub cards. Focus inside dialogs and drawers skips hidden, disabled and inert controls.
* Fix: the Easy Digital Downloads store toolbar's sort menu keeps the search term and category page, a search keeps the chosen sort, and downloads without a price or sales record stay in the list when sorting by price or popularity. Cards for downloads with variable prices keep their wishlist button and respect a hidden purchase button.
* Fix: the header cart count stays current with WooCommerce's Mini-Cart and product blocks, not only on the Cart and Checkout pages, and its spoken label uses the right plural in every language. With Easy Digital Downloads and FluentCart, every cart count on the page updates from the start.
* Fix: dark mode colors win over the Customizer's border and shadow settings, WooCommerce's country and state dropdowns follow the theme's colors in light and dark, and focus outlines on FluentCart buttons stay visible on dark pages.
* Fix: product card image ratio and fit, hiding sale badges and turning off the sticky purchase summary now work on WooCommerce shop and product pages, and the sticky summary clears the header at any header height.
* Fix: the sidebar header's width previews live in the Customizer, the phone drawer sits at the top of the screen below 600 pixels when logged in, and a tap outside the open drawer closes it without also pressing what was underneath. Opening the menu, search or drawer closes whichever one was already open.
* Fix: "Unused CSS" turns the full stylesheets on within 5 seconds even if one never reports loading, and a "Leave these pages whole" rule such as /shop/* matches /shop and its subpages but not /shopping. Delayed third-party scripts skip legacy nomodule scripts, and one that fails to load no longer holds up the rest.
* Fix: icons in cached Query Loop blocks keep their drawings when the SVG sprite is on, cached global styles stay in place for cached pages until they expire, the per-page block stylesheet loads when block styles are not loaded on demand, and Measure performance counts render-blocking files more accurately, including on sites installed in a subfolder.
* Fix: the currency switcher only picks currencies it offers and catches up after the Back button, Table of Contents anchors no longer clash with ids already on headings, the first slider image loads with high priority when it comes from a link, an SVG logo containing $ or backslashes shows correctly, the heading font option for quotes covers post standfirsts, and an empty store search shows the normal archive title.

= 2.4.0 =
* New: Customize > Stackless Theme > Performance is grouped under Leave out, Stylesheets, Loading, and Images, fonts and icons.
* New: "Unused CSS" gives each page only the theme rules it can use, as trimmed cached files or inline in the page (critical CSS, no render-blocking theme requests). The full stylesheets follow in the background, so anything a script adds later is styled. "Always keep these classes" and "Leave these pages whole" fine-tune it; cart, checkout and account pages of WooCommerce, Easy Digital Downloads and FluentCart are always left whole.
* New: "Third-party scripts" delays known trackers, pixels and chat widgets, or every script from another site, until the first interaction or a few seconds after load. Consent, payment and captcha scripts never wait.
* New: comments that load when a visitor reaches them, off-screen drawing for the footer and comments, preload headers (103 Early Hints on Cloudflare), image sizes from the layout, fallback font metrics for the included fonts, and one SVG sprite for icons.
* New: shorter post class lists, and comment feed and next/previous post links can be left out. Shorter class lists keep any class your Additional CSS or header and footer code uses.
* New: Appearance > Stackless > Measure performance compares a few pages with every option off and as set now.
* New: with GT Performance active, each asset is optimized once: GT Performance leaves the theme's CSS and scripts to the theme's own options when they are on.
* New: menu items get a searchable icon picker with keyboard navigation and a preview of the label with its icon, in light and dark. 432 more Tabler icons ship with the theme (599 in all), including about 90 brand logos.
* New: the blog sidebar's tag cloud shows a # before each topic, and Fluent Player videos and playlists get matching layout and dark mode styles.
* New: FluentCart products can use the Full width and Canvas templates without FluentCart's automatic header, and Full width, Canvas and Page Blocks templates span the block editor canvas.
* Fix: the desktop header keeps its menu on one row and folds it before it wraps, including between 1080 and 1320 pixels wide.
* Fix: the currency switcher stops waiting after 10 seconds when a rate request stalls and no longer wraps its label, and details blocks with a custom summary toggle open and close correctly.
* Fix: the WooCommerce Cart and Checkout blocks keep the header cart count and its accessible label in step.
* Fix: footer widget and search overlay titles are paragraphs rather than headings, so the page outline stays clean.

= 2.3.5 =
* New: Customize > Stackless Theme > Performance > "One stylesheet for each page's blocks" joins the Stackless block styles a page uses into one cached file, rebuilt when the page is saved. Pages without Stackless blocks skip the work, and unused files are cleaned up after 90 days.
* New: "Theme stylesheets" in the same section loads the theme's own styles as cached files, or as one bundle per type of page, instead of inline style tags.
* New: "Load search when a visitor reaches for it" loads the search styles, and Stackless Theme Pro's search, only when a visitor hovers, taps or presses Cmd/Ctrl+K. The first tap opens search as soon as it loads and keeps the phone keyboard open.
* Fix: tools that save blocks on the server, such as Unblock, no longer drop FAQ questions, step titles and other Stackless block settings. Every block attribute is now registered in PHP.

= 2.3.4 =
* Fix: RSS and Atom feeds get plain content. The Table of Contents block, the Section block's custom CSS and inline icons stay out of feeds, and each FAQ item prints its question as a heading with the answer below it instead of an accordion button with a hidden answer. Pages are unchanged.

= 2.3.3 =
* Fix: the columns-2 to columns-6 utility classes no longer turn GT ACF Blocks wrappers into a grid. The Feature Grid block, which uses columns-N to size the grid inside it, shows its heading above its items again.

= 2.3.2 =
* New: The theme draws FluentCart's product cards itself (shop grids in either card template, related products, carousels and product lists) with the same layout FluentCart uses, in place of FluentCart's product-card.css. Cards follow the theme's colors, corners and dark mode. Add a filter to stackless_theme_fluentcart_own_cards returning false to keep FluentCart's stylesheet.
* Improved: the Product Rating block stays hidden until a product has a review, instead of five empty stars and "(0)" on every new product. Filter stackless_theme_fluentcart_hide_empty_ratings to show empty ratings.
* Fix: external products from Stackless for FluentCart (a book sold on Amazon, say) no longer show FluentCart's disabled "Not Available" button under their outbound link on shop cards, including cards loaded by pagination and filters.

= 2.3.1 =
* New: Added 10 curated WCAG-AA color palettes in Customizer > Colors (Harbor Navy, Ocean Teal, Royal Indigo, Journal Crimson, Rose Editorial, Plum Berry, Olive Studio, Espresso, Nordic Slate and Charcoal & Brass), bringing the total to 16 palettes in a compact scrollable grid.
* New: Complete German (de_DE), French (fr_FR), Spanish (es_ES) and Italian (it_IT) translations covering all 1,389 theme, Customizer and block editor strings (.po, .mo, WP 6.5+ .l10n.php and script .json bundles), plus an updated stackless-theme.pot template.
* Fixed: Custom text weight in Customizer > Typography now updates live in the Customizer preview and overrides the preset Text weight even when set to 400.

= 2.3.0 =
* New: Customizer > Colors adds one-click Color Palettes, live WCAG 2.1 contrast readouts, separate Link, Muted text, Border, Header background and Footer background swatches, plus a Reset colors button and Stackless Tools shortcut.
* New: Customizer > Typography adds one-click Font Pairings from the bundled fonts, button/input height and letter case controls, an option to set blockquotes and standfirsts in the heading font, a slider for custom variable text weight and Reset typography.
* New: Customizer > Layout adds Grid and utility spacing density (Compact, Default, Roomy), Borders style (Borderless, Hairline, Defined), Default static page layout (Centered or Sidebar) and Reset layout.
* New: Customizer > Header and menu adds Header height, Full-width vs Wide header bar, bottom border and blur toggles, navigation link size and letter case, and groups every control under icon headings with instant conditional visibility.
* New: Customizer > Footer adds Split vs Centered bar alignment, Dark inverted footer tone, live selective refresh for footer text, and a Social links menu location with automatic Tabler brand SVG icons.
* New: Customizer > Blog and archives, Single posts, Custom post types and Store add card style (Card, Plain, Elevated), featured image aspect ratios, archive category badge, reading time, custom "Read more" label, Previous/Next pagination, related posts columns and date toggle, per-CPT single and archive layouts, and store product card image ratio, fit, sticky summary and sale badge toggles.
* Improved: Sliders with reset buttons and segmented icon choices now cover Site Identity (live-preview logo width), Header and menu, Blog and archives, Single posts, Custom post types and Store.

= 2.2.8 =
* New: Stackless Section block gains full WordPress layout controls (Constrained, Flex Row, Flex Stack and CSS Grid with child column/row spans for Bento layouts), blockGap, border, shadow, min-height, aspect-ratio and sticky positioning, plus one-click Band, Grid, Split, Row and Stack inserter variations and responsive mobile collapse.
* New: Utility classes for spacing (block-*, mt-*, mb-*, mr/ml-*), responsive grids (grid-2 to grid-6, grid-n, asymmetric splits, spans), gaps, widths and visibility.
* Improved: FluentCart blocks (Pricing Table, Product & Media Carousels, Categories List, Mini Cart, Customer Dashboard Button, Search Bar, Badges, Stock, Rating, Reviews, Order Review and Quick View) now inherit the theme's neutral surfaces, hairline borders, 4px corners, 44px controls and dark mode tokens.
* Improved: Latin-first font subsetting, custom text weight, global styles file, leaner menus and account options.
* Fixed: Quick Download button now matches the theme's flat 44px store buttons without glossy sheen, and no longer prints a duplicate button inside the sticky add-to-cart bar's price slot.

= 2.2.7 =
* New: Customizer > Stackless Theme > Typography sets each heading level's size, weight, line height and letter spacing (pick H1 to H6, a dot marks levels you changed), plus paragraph spacing, body text weight, bold weight, a code font and links in post text underlined always or on hover. Everything previews as you change it.
* New: Customizer > Stackless Theme > Layout adds side spacing, space above and below the content, sidebar width and gap, corner style (Square, Default, Rounded, Soft) and shadow depth (None, Default, Deeper). Reading and wide widths are sliders now.
* Improved: Typography and Layout are grouped under icon headings, number settings are sliders with a reset button, short choices are segmented buttons, and every section of the Stackless Theme panel shows an icon. Plugins can add icons for their own sections.
* Improved: the Table of Contents block shows how many sections it lists, marks the section being read and has a clearer list. A heading jumped to from any table of contents lands below the sticky header.
* Fixed: on phones the byline's date, reading time and category wrap as whole parts instead of breaking into narrow columns.

= 2.2.6 =
* Improved: the shared Stackless blocks stylesheet now holds only the design tokens and icons (2 KB instead of 13 KB). The utility classes and the extra palette colors load only on pages whose blocks use them. The block editor still loads everything.
* Fixed: a summary that brings its own icon or toggle no longer shows the theme's chevron as well.

= 2.2.5 =
* Improved: author archives open with an author panel beside the bio: experience, article count and start date, the topics the author writes about (their own list or their most used categories), a search of their posts and profile links. Author archives have no blog sidebar, posts run three across, cards show the category instead of the author's name, excerpts clamp to three lines, and on phones a long bio folds behind Read more.
* New: Customizer > Stackless Theme > Widgets > Classic widgets switches Appearance > Widgets and the Customizer back to the classic widget forms. Block widgets already in place keep working.

= 2.2.4 =
* New: author profiles. The author box under a post shows the author's role, credentials and profile links, and author archives open with a profile header: photo, name, role, bio, credentials, topics, profile links and post count. Plugins fill in the details through the stackless_theme_author_profile filter, as Stackless Pro's Author enhancements module does.
* New: Customizer > Store > Related FluentCart products sets how many related products show below a FluentCart product, from the same category first. 0 hides them.

= 2.2.3 =
* New: the theme sets the browser's address bar color (theme-color) to match the page, and keeps it matched as the visitor switches dark mode, the header changes or a dark hero scrolls by.
* New: the blog and single post sidebars keep their last widget in view below the header while the visitor scrolls, on screens tall enough for it. It needs no script and moves up when the header hides.
* Improved: Latest Posts block widgets in the blog sidebar show square thumbnails beside the titles, and Tag Cloud block widgets show their terms as chips.

= 2.2.2 =
* Improved: on phones, WooCommerce's My account and Easy Digital Downloads' account pages run full width with a sticky row of section tabs under the header that scrolls sideways and keeps the current tab in view, like the FluentCart customer portal.
* Fixed: Easy Digital Downloads' pending, failed, cancelled and revoked statuses in purchase history use the theme's badge colors, so they're readable in light and dark mode.

= 2.2.1 =
* New: FluentCart stores get a currency switcher in the header, the phone menu and the footer, in the same simple style as the WooCommerce one. It appears when Stackless for FluentCart's multi-currency checkout has two or more currencies, or when a plugin supplies them through the stackless_theme_currency_provider filter.
* Improved: the dark colors also apply when a page marks dark mode with html[data-theme="dark"], alongside the stackless-dark class.
* Improved: the FluentCart customer portal uses a My account layout at a readable width on wider screens, and on phones runs full width with sticky section tabs that keep the current tab in view.
* Improved: in dark mode the customer portal tabs use the link color, status badges are tinted, and FluentAffiliate's affiliate area uses the theme's dark colors.
* Improved: the FluentCart receipt header shows as a card in the theme's colors and stays readable in dark mode.
* Fixed: in dark mode, PayPal's white button frame at checkout sits in a padded white card with readable text.

= 2.2.0 =
* New: category archives can list their subcategories as links under the title, with the current one marked. Turn it on in Customizer > Blog and archives > Subcategories on category archives. Off by default.
* New: icons from older content (md-icon classes) show again, drawn with the theme's Tabler icons in the text color. The icon styles load only on pages that use them.
* Improved: a clear header with no text color chosen for it reads the section under it and switches to light text over a dark hero, or to dark text over a light section in dark mode. The current menu item stays readable over a dark section.
* Improved: the FluentCart checkout and customer portal follow dark mode, the portal uses the site's wide width, the sign-in card is centered, and the On Hold badge, the Log out button and table headings are easier to read.
* Fixed: headings and form labels inside a colored section, such as a dark Page Blocks Builder band, a newsletter panel or a dark footer, keep that section's text color instead of the theme's heading color.
* Fixed: product pages built on a Page Blocks Builder template no longer show FluentCart's automatic product header and related products a second time.

= 2.1.0 =
* Improved: FAQ answers and Steps now hold any content you need, such as paragraphs, lists, images, buttons, tables and quotes. FAQs and Steps you made before keep their text, and it moves into regular blocks the first time you edit them.
* Improved: a page with several FAQ blocks now gets one FAQ schema with all its questions. When Rank Math or Yoast already adds FAQ schema to the page, the theme adds none, so search engines never see the questions twice.
* Improved: closed FAQ answers can be found with your browser's find-in-page and opened by links that point to their text.
* New: buttons and links in Callout, Content Upgrade and Side Promotion blocks that point to your /go/ affiliate links are marked sponsored and nofollow on their own.
* Improved: Steps without a number you typed are numbered in order automatically, and step titles are now h4 headings, so they stay out of your table of contents.
* Fixed: custom CSS, tags and attributes an administrator adds to a Section block keep working when an author without that permission later edits the post. Code the author adds is still filtered.

= 2.0.1 =
* New: added a clean Tabler crescent moon icon (`assets/icons/moon.svg`) for dark mode toggles.
* Improved: the full-screen search overlay now falls back to Latest posts and post categories when no products exist or when a live search returns zero product matches.
* Fixed: checkboxes and radio inputs placed inside `<label>` tags now maintain crisp spacing between the control and its label text.

= 2.0.0 =
* New: Gatilab Sans (variable sans-serif, upright and italic, weights 300-900) is now included under Customize > Stackless Theme > Typography.
* Security: hardened Stackless blocks and settings tools. Inline color attributes in Callout, Content Upgrade, Key Takeaway, Pull Quote, Quote, Related Content and Spoiler are validated; Section block custom CSS and privileged HTML attributes require unfiltered_html; settings backup restore now re-sanitizes mods and preserves unfiltered HTML fields for non-privileged users; card block remote requests enforce response size limits, HTTP status checks and XXE protection; inline SVG logos only allow internal fragment references on <use> elements and respect multisite paths; live product search now renders price markup through a tag allowlist instead of raw HTML.
* Performance: split WooCommerce and FluentCart stylesheets into page-specific parts (single product, cart/checkout, account, and FluentCart store screens), reducing store CSS loaded on general catalog pages. Cached WooCommerce and EDD header search discovery queries in transients with automatic invalidation on publish, memoized first-block parsing per post, avoided glob() calls on front-end menu icons, scoped the FluentCart MutationObserver to pages with FluentCart markup, removed hardcoded lazy loading on archive thumbnails so WordPress handles LCP fetchpriority automatically, and skipped unnecessary inline scripts when features are off.
* Accessibility & Design: added automatic WCAG 2.1 contrast tokens (--st-on-primary and --st-on-primary-hover) so primary buttons, badges, pagination and navigation CTAs stay legible even with light brand colors, with live Customizer preview support. Added Escape dismissal for desktop dropdown menus (WCAG 1.4.13), inert background isolation and complete Tab/Shift+Tab trapping for the search overlay and mobile menu, aria-controls linking on Spoiler toggles, an accessible H1 for logo-only blog home pages, and aria-label cart count updates for EDD.
* Internationalization, RTL & Print: added a complete translation template (languages/stackless-theme.pot), wired wp_set_script_translations() for all block editor scripts and the Layout panel, fixed a foreign text domain in EDD templates, improved reading time word counting for Unicode and CJK scripts, added RTL logical properties and mirrored chevrons/sidebar rails, and added clean print styles.
* Fixed: 3-character hex primary colors broke focus ring RGBA output; unbalanced quotes in custom font stacks could break CSS; Callout bullet lists nested <p> inside <ul>; Share Notice migration mapped style to the wrong attribute and lacked rel="noopener noreferrer" and URL-encoded Twitter handles; Related Content double-escaped style attributes; Query Loop cache did not bust on trash/delete; related posts cache invalidated on every save and missed term changes; single posts ignored the Hide Title layout option; related-posts.php could print an empty section; sidebar layout top bar ignored the Show site title next to logo setting; FluentCart products appeared in page template listings; and several get_term_link() calls were not guarded against WP_Error.

= 1.9.5 =
* New: in the download from GauravTiwari.org, new theme versions show under Dashboard > Updates and Appearance > Themes on every site. Installing one needs your free license key; without it the update row says so and links to Appearance > Stackless License.
* Changed: Appearance > Stackless License has a new look, with a status badge, the installed and latest version, what's new in the latest one, a Check for Updates button, and links to the changelog, your licenses, support and the Stackless community.
* New: with Stackless Theme Pro active, its license key sits on the same screen, next to the theme key.

= 1.9.4 =
* Changed: breadcrumbs line up with the post title, centered over a centered title and left-aligned over a left one or beside a sidebar. Every trail, the theme's own or an SEO plugin's, uses one small chevron between items, and the current page stays quiet and short. On phones the trail ends at the section, since the title shows right below it.
* Fixed: in the block editor, a Callout ignored its preset and layout, so an accent-bar or colored callout looked like the default card while you edited it. The preview now matches the published block.
* Fixed: the buttons in the Callout, Content Upgrade and Share Notice previews were unstyled or greyed out, and Share Notice showed its default label instead of your button text.
* Fixed: blocks with an older icon name (such as alert, edit or youtube-play) showed no icon. Those names now show the matching icon.

= 1.9.3 =
* New: a Performance section under Customize > Stackless Theme. Six options, all off until ticked: leave out the emoji script, leave out extra head links (RSD, shortlink, REST link, version tag), stop other sites showing your posts as embed cards, a shorter body class list (classes the theme and store plugins use stay), Dashicons only for signed-in users, and leave out jQuery Migrate. None of them touch wp-admin.
* Changed: the layout and Easy Digital Downloads stylesheets load in parts, so each page gets only the styles for what it shows. Pages load 12 to 59 KB less CSS, most on EDD pages.
* Changed: Appearance > Stackless tools has a new look in the style of the WordPress 7 admin: cards, tabs between the Stackless screens, a backups list and a summary of the Performance options.
* Fixed: a Stackless block such as a table of contents or a plugin card counted as store content, so WooCommerce's styles (about 60 KB) loaded on ordinary posts.

= 1.9.2 =
* New: Site Identity has "Show the site title next to the logo", for a logo that is a mark or icon rather than the full name.
* Fixed: the Logo width setting was ignored, and an SVG logo saved with only a viewBox disappeared from the header.
* Fixed: an SVG logo drawn with currentColor showed black and vanished on a dark header. It now prints inline and takes the header's text color, in dark mode too.
* Fixed: a menu item given the CSS class "button" showed its text in the same color as the button. It now shows as a call-to-action button, in the mobile menu too.
* Fixed: an author photo that is not square showed as an oval in the byline, the author box and comments. Avatars are now cropped round.

= 1.9.1 =
* Changed: a Step's title is an h3 instead of an h4, so steps under a section heading no longer skip a heading level. It looks the same.

= 1.9.0 =
* New: a Linked tile style for the Cover block. The cover's link opens from anywhere on it, for photo category tiles and similar cards, and the photo zooms a little on hover (not with reduced motion).
* Changed: the Query Loop styles are named Cards, Magazine and List.

= 1.8.1 =
* Fixed: a long word in a large heading wrapped onto the next line only after widening the page on phones.
* Fixed: Carousel arrows could sit off the page edge beside a post sidebar or on narrower screens; they now sit outside the items only from 1280px and never beside a sidebar.
* Fixed: a Carousel whose items all fit showed dots, a progress bar and a pause button that did nothing.
* Fixed: Play on an autoplaying Slider or Carousel waited until the pointer left the button.
* Fixed: a Carousel list with its own anchor lost the link between it and its arrows for screen readers.
* Fixed: in the icons-only sidebar header, screen readers could not read the menu labels.
* Fixed: the Header right menu was printed twice with the same ids in the split layout.
* Fixed: a Slider opening a page did not count as a hero for the see-through header unless its alignment was saved.
* Fixed: Side Promotion panels did not line up with the text column and could widen the page.

= 1.8.0 =
* New: Stackless blocks. Callout, Content Upgrade, FAQ, Steps, Key Takeaway, Pull Quote, Quote, Related Content, Share Notice, Spoiler, Section, Query Loop, Side Promotion, Arrow and Table of Contents are in the editor under Stackless. Each block loads its own small stylesheet only on pages that use it, and only the FAQ, Spoiler, Table of Contents, Slider and Carousel have a script.
* New: card blocks. Plugin Card, Theme Card, GitHub Card, npm Package Card, Book Card, YouTube Card and Podcast Card fill themselves in from a slug, a repository, a package name, an ISBN, a video link or a feed. Each card saves its data in the post, so a page view waits on no outside service, and none of them loads a script. Plugin and theme images are copied into the media library. The YouTube card links to the video and loads no player.
* New: the Plugin, Theme, GitHub and npm cards keep their ratings, installs, stars and versions up to date. The numbers are fetched in the background at most once a day and are never waited for on a page view.
* New: style variations for core blocks: paragraphs, headings, lists, buttons, images, tables, groups, covers, videos, separators and the query loop. A variation's stylesheet loads only on pages that use it.
* Removed: the one-off settings importer for sites moving from another theme. The theme's own settings export, import and backups are unchanged.
* New: icons chosen in a block are drawn as Tabler icons, and each block can be hidden, replaced or filtered through the theme's hooks.
* New: colors, fonts and heading letter case in Customize > Stackless Theme now update the preview as you change them, without reloading it. A bundled font still loads only once it is picked.
* New: plugins can rearrange the header. A filter places the logo, menu, search, account, cart and menu button at the start, center or end of the bar, so a centered logo or a centered menu needs no template copy. The default header is unchanged.
* New: pages and custom post types can sit beside a sidebar and pick a header style in the editor's Layout panel, like posts. Without a choice they look as before.
* New: add-ons can add their own sections to the Stackless Theme panel in the Customizer, in a set order among the theme's.
* New: the Stackless Theme panel in the Customizer mentions Stackless Theme Pro in one line, which goes away once Pro is active.
* Fixed: a post with no tags showed an empty tag after it.
* Fixed: on store pages where a plugin loads its own .container styles (FluentCart does on some pages), the header and footer could be narrower than the page at some screen widths.
* New: a shared focus trap for drawers, dialogs and popups (the stackless-theme-focus script, window.StacklessFocus). The FluentCart cart drawer and mobile filters now use it and behave as before.
* New: a dark set of the theme's colors, used when the page's html element has the stackless-dark class. The theme never adds the class itself, and declares theme support for stackless-dark-mode so a plugin can tell the colors are there. Links stay at 4.5:1 or more in dark whatever the primary color, and the store layers' leftover light colors (overlays, the zoom button, loading spinners, the Buy now button and the store notice) now follow the theme's colors.
* New: a Sale badge on FluentCart product cards and product pages when a product's compare-at price is above its price, drawn like WooCommerce's. EDD has no sale price, so its cards and download pages show the badge only when the stackless_theme_product_on_sale filter says so.
* Changed: the Callout block's Tip, Info, Warning, Success and Error presets take their colors from the theme instead of fixed light colors in the markup, so they follow the site's colors and stay readable in dark. They look the same as before on a light page.
* Changed: a store plugin is optional. The theme was checked with no store active (front page, blog, posts, pages, search, 404 and the Customizer), and the description and Customizer panel no longer assume a store. A post with no author no longer shows an empty byline.
* New: Header layout in Customize > Stackless Theme > Header and menu. Centered puts the logo in the middle with the menu on the left. Split puts the primary menu on the left of a centered logo and a new Header right menu on its right. On phones and tablets both menus open from the Menu button. Default looks as before.
* New: a Sidebar header layout for app-style sites. A fixed side rail holds the logo, a search field, the primary menu, a Sidebar list menu and an account menu, with a slim top bar for search and cart. Visitors can collapse it to icons or hide it, and the choice is remembered in their browser. Below 1080px the rail is a drawer. A page can switch back to the top header from its Layout panel. The stylesheet loads only with this layout.
* New: menu items can have an icon, picked from the theme's icons in Appearance > Menus. It shows before the label in any menu.
* New: Header over the first section, for the whole site. Choose the front page, pages that open with a Cover block or hero, or every page that opens with a full-width section, and light or dark header text. Pages that open with a title keep the solid header, and a page's own Layout choice still works.
* New: Hide the header while scrolling down. It comes back on any scroll up, and never hides while the menu or search is open or keyboard focus is in it.
* New: the --st-header-height CSS property holds the header's real height, for blocks that have to clear it.
* New: Slider block. Full-width photo slides with a heading, text and buttons laid over each, a focal point and an overlay per slide, and small, medium, large or screen-height sizes. Arrows, dots and looping are options, and autoplay (off by default) adds a pause button, stops while the pointer or keyboard is on the slider, and never runs for visitors who ask for reduced motion. Under a header laid over the first section, the slides leave room for the header and the header switches to light text.
* New: Carousel block. A sideways row of any blocks (cards, columns, images, product and post blocks), with items in view set for desktop, tablet and phone, a gap, arrows, dots or a progress bar, and snapping. With a single Query Loop, Product Collection, product grid, Columns or Gallery inside, it scrolls that block's own list.
* New: the Slider and Carousel move with CSS scroll snap and share one small script for the arrows, dots, arrow keys and autoplay, loaded only on pages that use them. Without the script they are plain horizontal scrollers. Both are labelled for screen readers ("2 of 5"), follow the site's colors and dark colors, keep their space while loading, and lazy-load every photo but the first slide's.
* Fixed: with the header over the first section, a dropdown menu could show white text on a white panel, and menu hover backgrounds were too light to see.
* Fixed: a Cover block at the top of a page with the header over it started 32px down, leaving a strip of page background under the header.
* Changed: the "Built with Stackless" footer link points to wpstackless.com.
* New: the --st-header-offset CSS property moves the header over the first section down, so a bar printed above the header (Pro's announcement bar, for one) stays visible.
* Fixed: a full-width Group with its own content or wide size kept the theme's reading width instead.
* Fixed: on phones, pages jumped about 78px on first load while the menu switched from its no-JavaScript state. The page is now marked as scripted before it draws.
* New: more Typography settings: heading sizes (four scales), heading weight, body text size, line height and letter spacing, and heading line height and letter spacing. Each previews live and stays at the theme default until you set it.

= 1.7.0 =
* New: one Stackless Theme panel in the Customizer, with sections for colors, typography, layout, header and menu, blog and archives, single posts, custom post types, store, footer and custom code. Store options appear only for the store plugin that is active. Saved settings carry over.
* New: single post layouts. A post can sit beside a sidebar that stays in view, open with a centered or left-aligned title, the featured image above the title, or a full-width featured image, and show breadcrumbs from Yoast SEO, Rank Math, SEOPress, All in One SEO, The SEO Framework, Slim SEO or Breadcrumb NavXT. The category and byline can sit above the title, below it or after the post, and each post can pick its own layout in the editor's Layout panel.
* New: blog and archive options. List or two- and three-column grids, switches for images, dates, excerpts and Read more, excerpt length, and options for each custom post type's single pages.
* New: ten fonts are included: Inter, Geist, Intern, Allo, Newsreader and Geist Serif for text, and Anton, Bebas Neue, Oswald and Archivo Black for headings. Only the fonts you pick are loaded, and headings can be set in capitals.
* New: the mobile menu can open as a full-screen drawer, the header can scroll away with the page, and the header search, cart and account buttons, product breadcrumbs and category lines can be switched off.
* New: products in search results show their image and price, and a search with no results offers the shop and its categories.
* New: every part of the theme can be hidden, replaced or added to through hooks, option defaults can be filtered, and template parts can be served from a plugin.
* Improved: Page Blocks Builder. Products and posts on a Page Blocks template get that template edge to edge, and a new region sits at the top of the post sidebar.
* Improved: FluentCart stores. On phones the product name and price come before the gallery, the shop grid fills the row on tablets, list view rows are compact, and the price filter's fields look and work like fields.
* Fixed: buttons with a filled background lost their label on hover.
* Fixed: keyboard use of the mobile menu, FluentCart's cart drawer, mobile filters and checkout order summary. Focus moves into an open panel, stays there, and returns when it closes.

= 1.6.1 =
* New: FluentCart product pages use the same layout as WooCommerce products and EDD downloads: a breadcrumb, the gallery beside a summary that stays in view, the price, options and one buy row with quantity, Buy Now and Add to Cart, the category, then the description and related products.

= 1.6.0 =
* New: FluentCart support. The shop, product, cart, checkout, receipt, account and cart drawer use the theme's colors, with 4px corners on buttons, fields and standard product cards, and flat primary buttons replace the dark gradient ones. FluentCart's optional card layouts keep their own shapes. Colors chosen in FluentCart's settings still win.
* New: FluentCart store pages use the wide container, so titles line up with the store, products sit in two columns and reviews share their edge.
* New: header cart and account links for FluentCart stores.
* Fixed: license notices in the licensed download are tinted boxes without a thick left border.

= 1.5.0 =
* New: design settings under Appearance > Customize > Stackless: Design. Primary, text, heading, background and card colors, the reading and wide widths, body and heading fonts (system stacks or your own), logo width and an optional fade between pages. Only changed values print, as a few custom properties, and the editor and theme.json palette follow them.
* New: a footer text field with {year} and {site}, and fields for code in the head and before the closing body tag (administrators who may post unfiltered HTML only), under Stackless: Footer and code.
* New: Full width (no title) and Canvas (no header or footer) templates for pages, posts and other public post types (not WooCommerce products or EDD downloads, which keep their store layouts). Full-width blocks, covers, background groups and raw HTML sections run edge to edge; text and other blocks keep the reading width with space around them.
* New: a Layout panel in the editor to hide the title, the site header or the site footer, or to lay the header over the first section until the page scrolls. Over a dark cover the header switches to light text (filter stackless_theme_header_on_dark for other heroes). Products and other classic-editor screens get the same options in a side box.
* New: Page Blocks Builder support. Blocks placed in the header or footer regions replace the theme's own (filter stackless_theme_region_mode to keep both); the hero, before content, after content, sidebar and 404 regions print in place, and two theme regions sit above the WooCommerce shop grid and the download grid. The builder template runs edge to edge and the builder preview uses the theme's type and colors.
* New: Appearance > Stackless tools. Export the theme settings as JSON, import them on another site, and restore one of the last three backups taken before each import.
* Improved: the WooCommerce stylesheet (46 KB) loads only on store screens, pages with WooCommerce or Stackless blocks and shortcodes, and pages with WooCommerce widgets, instead of on every page. Blocks and shortcodes it cannot see in advance still pull it in.
* Improved: the Stackless module layer loads on store screens or when a Stackless module queues its own styles, and the EDD header-cart script only where the header cart prints.
* Improved: related posts are cached per post and refresh when any post is published, edited or unpublished.
* Fixed: headings inside a group or column with its own text color take that color, and full-width groups, columns and covers with a background run square to the screen edges.
* Changed: the site header and footer markup moved to template-parts/site-header.php and template-parts/site-footer.php. Child themes that copied header.php or footer.php keep working; override the new parts to change the markup.

= 1.4.2 =
* Fixed: below 920px the WooCommerce checkout's order summary no longer sits in a card. WooCommerce lays it out flush there, so the card showed an empty strip above the title, text against its edge and a blank band under the totals on phones and in narrow embedded checkouts.
* Fixed: the store notice stays a bar at the bottom of the screen for logged-in users. With the admin bar showing it stretched over the whole page.

= 1.4.1 =
* Changed: one look across WooCommerce, Easy Digital Downloads and the rest of the theme. Corners are 4px on controls and cards and 2px on badges, chips and tags.
* Changed: WooCommerce notices are tinted boxes with a thin border in their color (blue for information, green for success, red for errors) instead of a white box with a colored stripe.
* Changed: small buttons and links that act as controls (notice and account table buttons, pagination, the cart's remove button, the currency switcher) are at least 40px tall, so they are easier to tap.

= 1.4.0 =
* New: Easy Digital Downloads support. Download grids and archives, single downloads with a sticky summary, the checkout (shortcode and block), receipts, order and download history, profile, login and register forms, and the Stackless for EDD account page all match the WooCommerce design. The EDD styles load only on EDD pages.
* New: a store toolbar on the downloads store page and archives with search, sorting, category chips, a currency switcher, quick links and a promo line, set under Appearance > Customize > Store (Easy Digital Downloads). The section shows only while EDD is active.
* New: the header search suggests downloads as you type, with thumbnail, category and price.
* Improved: account tables turn into cards on phones, Free Price Text labels show on free downloads, and downloads with options show "Choose an option" in grids.

= 1.3.1 =
* Fixed: the order received page. The order summary strip keeps its dividers clear of the text and wraps cleanly; the order details table has one line per row with totals aligned right; Additional information and Checkout consents show as matching cards; and every receipt section has even spacing.

= 1.3.0 =
* New: theme options under Appearance > Customize > Stackless to set how many related posts and related products show (0 to 12; 0 hides the section).
* Changed: 6 related posts and 6 related products show by default, in two rows of three. Related posts come from the same category first and are topped up with recent posts.

= 1.2.3 =
* Fix: My Account pages show the navigation beside the account content again. WooCommerce's clearfix pseudo-elements had become grid items, which pushed the menu into the content column and squeezed the content underneath.

= 1.2.2 =
* New: the currency switcher also sits at the bottom of the mobile menu on screens under 600px, where the header switcher is hidden.

= 1.2.1 =
* New: a compact currency switcher in the header and footer when Stackless for WooCommerce's Storefront Currency Selector is on and at least two currencies are enabled. The header shows the currency code (hidden on screens under 600px to keep the header buttons in one row); the footer shows the code and symbol. Hide either with the stackless_theme_currency_switcher filter.

= 1.2.0 =
* New: a Blog sidebar beside the post list on the blog, post archives and search results. Add widgets under Appearance > Widgets > Blog; until then it shows search, recent posts and categories. It stacks below the posts on screens under 960px. Turn it off with the stackless_theme_blog_sidebar filter.

= 1.1.2 =
* Fixed: in the Cart block's totals card, the coupon, subtotal, shipping and total rows line up with the card title instead of touching its border.

= 1.1.1 =
* Improved: the theme loads minified stylesheets and script (about 18% smaller in total, 42% for the script). Define SCRIPT_DEBUG to load the readable sources.

= 1.1.0 =
* New: the download from GauravTiwari.org now receives updates with a free lifetime license key, activated under Appearance > Stackless License. Unlimited websites per key.

= 1.0.2 =
* Fixed: on small phones the header fits the logo and all four header buttons without clipping the menu button.

= 1.0.1 =
* Fixed: blocks with a border color no longer turn their text light gray.
* Fixed: the WooCommerce store notice sits at the bottom of the screen instead of covering the header.

= 1.0.0 =
* Initial release: classic templates with Block Editor support, Tabler-based design tokens and icons, full styling for WooCommerce (classic templates and Cart/Checkout blocks) and every Stackless for WooCommerce module.
