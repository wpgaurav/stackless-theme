<?php
/**
 * Full-screen search: a large field, live product results, popular categories and best sellers.
 * Live results come from the WooCommerce Store API; without JavaScript the form submits normally.
 *
 * Parts: search_overlay, search_form, search_categories, search_best_sellers.
 * Filters: stackless_theme_search_terms, stackless_theme_search_popular (what Discover shows).
 *
 * @package Stackless_Theme
 */

defined('ABSPATH') || exit;

$stackless_theme_products = class_exists('WooCommerce');
$stackless_theme_terms = [];
$stackless_theme_popular = [];
if ($stackless_theme_products && function_exists('stackless_theme_woo_search_discover')) {
	$stackless_theme_woo_discover = stackless_theme_woo_search_discover();
	$stackless_theme_terms = $stackless_theme_woo_discover['terms'];
	$stackless_theme_popular = $stackless_theme_woo_discover['popular'];
} elseif ($stackless_theme_products) {
	$stackless_theme_terms = get_terms(['taxonomy' => 'product_cat', 'hide_empty' => true, 'parent' => 0, 'orderby' => 'count', 'order' => 'DESC', 'number' => 6, 'exclude' => [(int) get_option('default_product_cat')]]);
	$stackless_theme_popular = wc_get_products(['status' => 'publish', 'visibility' => 'catalog', 'limit' => 4, 'orderby' => 'popularity', 'order' => 'DESC']);
}
// Easy Digital Downloads (without WooCommerce): download categories and best-selling downloads.
$stackless_theme_downloads = !$stackless_theme_products && function_exists('stackless_theme_edd_search_discover');
if ($stackless_theme_downloads) {
	$stackless_theme_discover = stackless_theme_edd_search_discover();
	$stackless_theme_terms = $stackless_theme_discover['terms'];
}
$stackless_theme_store = $stackless_theme_products || $stackless_theme_downloads;
$stackless_theme_terms = apply_filters('stackless_theme_search_terms', $stackless_theme_terms);
$stackless_theme_popular = (array) apply_filters('stackless_theme_search_popular', $stackless_theme_popular);
$stackless_theme_has_popular_products = !empty($stackless_theme_popular) || ($stackless_theme_downloads && !empty($stackless_theme_discover['popular']));
$stackless_theme_latest_posts = [];
if (!$stackless_theme_has_popular_products) {
	if (is_wp_error($stackless_theme_terms) || empty($stackless_theme_terms)) {
		$stackless_theme_post_cats = get_terms([
			'taxonomy' => 'category',
			'hide_empty' => true,
			'orderby' => 'count',
			'order' => 'DESC',
			'number' => 6,
		]);
		if (!is_wp_error($stackless_theme_post_cats) && $stackless_theme_post_cats) {
			$stackless_theme_terms = $stackless_theme_post_cats;
		}
	}
	$stackless_theme_latest_posts = (array) apply_filters('stackless_theme_search_latest_posts', get_posts([
		'post_type' => 'post',
		'post_status' => 'publish',
		'numberposts' => 4,
		'ignore_sticky_posts' => true,
		'has_password' => false,
		'no_found_rows' => true,
	]));
}
?>
<?php if (stackless_theme_part_start('search_overlay')) : ?>
<div id="site-search" class="<?php echo stackless_theme_class('search_overlay', ['search-overlay']); ?>" role="dialog" aria-modal="true" aria-labelledby="search-overlay-title" hidden data-st-search>
	<div class="search-overlay__inner container">
		<div class="search-overlay__top">
			<p id="search-overlay-title" class="search-overlay__title"><?php echo esc_html($stackless_theme_store ? stackless_theme_text('search_store_title', __('Search the store', 'stackless-theme')) : stackless_theme_text('search', __('Search', 'stackless-theme'))); ?></p>
			<button type="button" class="search-overlay__close" data-st-close>
				<?php stackless_theme_the_icon('x', 22); ?>
				<span class="screen-reader-text"><?php esc_html_e('Close search', 'stackless-theme'); ?></span>
			</button>
		</div>

		<?php if (stackless_theme_part_start('search_form')) : ?>
		<form role="search" method="get" class="header-search" action="<?php echo esc_url(home_url('/')); ?>">
			<label class="screen-reader-text" for="header-search-field"><?php $stackless_theme_products ? esc_html_e('Search products', 'stackless-theme') : ($stackless_theme_downloads ? esc_html_e('Search downloads', 'stackless-theme') : esc_html_e('Search', 'stackless-theme')); ?></label>
			<span class="header-search__icon"><?php stackless_theme_the_icon('search', 24); ?></span>
			<input type="search" id="header-search-field" class="header-search__field" name="s" value="<?php echo esc_attr(get_search_query()); ?>" placeholder="<?php echo esc_attr($stackless_theme_store ? __('What are you looking for?', 'stackless-theme') : __('Search…', 'stackless-theme')); ?>" autocomplete="off" aria-controls="search-overlay-results">
			<?php if ($stackless_theme_products) : ?>
				<input type="hidden" name="post_type" value="product">
			<?php elseif ($stackless_theme_downloads) : ?>
				<input type="hidden" name="post_type" value="download">
			<?php endif; ?>
			<button type="submit" class="header-search__submit"><?php esc_html_e('Search', 'stackless-theme'); ?></button>
		</form>
		<?php stackless_theme_part_end(); endif; ?>

		<section id="search-overlay-results" class="search-results" aria-live="polite" hidden>
			<div class="search-results__head">
				<h2 class="search-overlay__heading" data-st-results-title><?php $stackless_theme_downloads ? esc_html_e('Downloads', 'stackless-theme') : esc_html_e('Products', 'stackless-theme'); ?></h2>
				<a class="search-results__all" href="#" data-st-results-all><?php esc_html_e('View all results', 'stackless-theme'); ?> <?php stackless_theme_the_icon('arrow-right', 16); ?></a>
			</div>
			<ul class="search-results__list" data-st-results-list></ul>
		</section>

		<div class="search-overlay__discover" data-st-discover>
			<?php if (!is_wp_error($stackless_theme_terms) && $stackless_theme_terms) : ?>
				<?php if (stackless_theme_part_start('search_categories')) : ?>
				<section class="search-overlay__section">
					<h2 class="search-overlay__heading"><?php echo esc_html(stackless_theme_text('popular_categories', __('Popular categories', 'stackless-theme'))); ?></h2>
					<div class="search-overlay__chips">
						<?php foreach ($stackless_theme_terms as $stackless_theme_term) : ?>
							<?php $stackless_theme_term_url = get_term_link($stackless_theme_term); ?>
							<?php if (!is_wp_error($stackless_theme_term_url)) : ?>
								<a class="chip" href="<?php echo esc_url($stackless_theme_term_url); ?>"><?php echo esc_html($stackless_theme_term->name); ?></a>
							<?php endif; ?>
						<?php endforeach; ?>
					</div>
				</section>
				<?php stackless_theme_part_end(); endif; ?>
			<?php endif; ?>

			<?php if ($stackless_theme_popular) : ?>
				<?php if (stackless_theme_part_start('search_best_sellers')) : ?>
<section class="search-overlay__section">
					<h2 class="search-overlay__heading"><?php echo esc_html(stackless_theme_text('best_sellers', __('Best sellers', 'stackless-theme'))); ?></h2>
					<ul class="search-results__list search-results__list--grid">
						<?php foreach ($stackless_theme_popular as $stackless_theme_product) : ?>
							<li>
								<a class="search-result" href="<?php echo esc_url($stackless_theme_product->get_permalink()); ?>">
									<span class="search-result__image"><?php echo wp_kses_post($stackless_theme_product->get_image('woocommerce_thumbnail', ['loading' => 'lazy', 'alt' => ''])); ?></span>
									<span class="search-result__text">
										<span class="search-result__name"><?php echo esc_html($stackless_theme_product->get_name()); ?></span>
										<span class="search-result__price"><?php echo function_exists('stackless_theme_price_without_links') ? stackless_theme_price_without_links($stackless_theme_product->get_price_html()) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- kses-filtered in the helper. ?></span>
									</span>
								</a>
							</li>
						<?php endforeach; ?>
					</ul>
				</section>
<?php stackless_theme_part_end(); endif; ?>
			<?php endif; ?>

			<?php if ($stackless_theme_downloads && !empty($stackless_theme_discover['popular'])) : ?>
				<?php if (stackless_theme_part_start('search_best_sellers')) : ?>
<section class="search-overlay__section">
					<h2 class="search-overlay__heading"><?php echo esc_html(stackless_theme_text('best_sellers', __('Best sellers', 'stackless-theme'))); ?></h2>
					<ul class="search-results__list search-results__list--grid">
						<?php foreach ($stackless_theme_discover['popular'] as $stackless_theme_download) : ?>
							<li>
								<a class="search-result" href="<?php echo esc_url($stackless_theme_download['permalink']); ?>">
									<span class="search-result__image"><?php if (!empty($stackless_theme_download['images'][0]['thumbnail'])) : ?><img src="<?php echo esc_url($stackless_theme_download['images'][0]['thumbnail']); ?>" alt="" loading="lazy"><?php endif; ?></span>
									<span class="search-result__text">
										<span class="search-result__name"><?php echo $stackless_theme_download['name']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped when built. ?></span>
										<?php if ($stackless_theme_download['category'] !== '') : ?>
											<span class="search-result__meta"><?php echo esc_html($stackless_theme_download['category']); ?></span>
										<?php endif; ?>
										<span class="search-result__price"><?php echo wp_kses_post(preg_replace('#</?a\b[^>]*>#', '', $stackless_theme_download['price_html'])); ?></span>
									</span>
								</a>
							</li>
						<?php endforeach; ?>
					</ul>
				</section>
<?php stackless_theme_part_end(); endif; ?>
			<?php endif; ?>
			<?php if (!$stackless_theme_has_popular_products && $stackless_theme_latest_posts) : ?>
				<?php if (stackless_theme_part_start('search_latest_posts')) : ?>
				<section class="search-overlay__section">
					<h2 class="search-overlay__heading"><?php echo esc_html(stackless_theme_text('latest_posts', __('Latest posts', 'stackless-theme'))); ?></h2>
					<ul class="search-results__list search-results__list--grid">
						<?php foreach ($stackless_theme_latest_posts as $stackless_theme_item) : ?>
							<?php
							if (!$stackless_theme_item instanceof WP_Post) {
								continue;
							}
							$stackless_theme_item_cats = get_the_category($stackless_theme_item->ID);
							$stackless_theme_item_cat = (!empty($stackless_theme_item_cats) && !is_wp_error($stackless_theme_item_cats)) ? $stackless_theme_item_cats[0]->name : '';
							?>
							<li>
								<a class="search-result" href="<?php echo esc_url(get_permalink($stackless_theme_item)); ?>">
									<span class="search-result__image"><?php echo has_post_thumbnail($stackless_theme_item) ? get_the_post_thumbnail($stackless_theme_item, 'thumbnail', ['loading' => 'lazy', 'alt' => '']) : ''; ?></span>
									<span class="search-result__text">
										<span class="search-result__name"><?php echo esc_html(get_the_title($stackless_theme_item)); ?></span>
										<span class="search-result__meta"><?php echo esc_html($stackless_theme_item_cat !== '' ? $stackless_theme_item_cat : get_the_date('', $stackless_theme_item)); ?></span>
									</span>
								</a>
							</li>
						<?php endforeach; ?>
					</ul>
				</section>
				<?php stackless_theme_part_end(); endif; ?>
			<?php endif; ?>
		</div>
	</div>
</div>
<?php stackless_theme_part_end(); endif; ?>
