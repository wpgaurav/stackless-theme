<?php
/**
 * A download in a grid: image, title, price and one action. Downloads with price options link to
 * their page, where the options are; the rest add to the cart in place.
 *
 * @package Stackless_Theme
 */

defined('ABSPATH') || exit;

$stackless_theme_id = get_the_ID();
$stackless_theme_locked = post_password_required();
$stackless_theme_variable = !$stackless_theme_locked && function_exists('edd_has_variable_prices') && edd_has_variable_prices($stackless_theme_id);
$stackless_theme_ctx = ['store' => 'edd', 'post_id' => (int) $stackless_theme_id, 'variable' => $stackless_theme_variable];
if (!stackless_theme_part_start('product_card', $stackless_theme_ctx)) {
	return;
}
?>
<article id="download-<?php the_ID(); ?>" <?php post_class(stackless_theme_class_list('product_card', ['st-download-card'], $stackless_theme_ctx)); ?>>
	<?php if (!$stackless_theme_locked) : ?>
		<?php stackless_theme_sale_badge($stackless_theme_ctx + ['placement' => 'card']); ?>
	<?php endif; ?>
	<a class="st-download-card__media" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
		<?php if (!$stackless_theme_locked && has_post_thumbnail()) : ?>
			<?php the_post_thumbnail('medium_large', ['loading' => 'lazy', 'alt' => '']); ?>
		<?php else : ?>
			<span class="st-download-card__placeholder"><?php stackless_theme_the_icon('shopping-bag', 32); ?></span>
		<?php endif; ?>
	</a>
	<div class="st-download-card__body">
		<?php the_title('<h2 class="st-download-card__title"><a href="' . esc_url(get_permalink()) . '">', '</a></h2>'); ?>
		<?php if (!$stackless_theme_locked) : ?>
			<p class="st-download-card__price"><?php echo stackless_theme_edd_price_html($stackless_theme_id); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the helper. ?></p>
		<?php endif; ?>
	</div>
	<?php if (!$stackless_theme_locked) : ?>
	<div class="st-download-card__action">
		<?php
		$stackless_theme_form = stackless_theme_edd_purchase_form($stackless_theme_id, ['price' => false]);
		$stackless_theme_wishlist = preg_match('#<form[^>]*stackless-wishlist-form.*?</form>#s', $stackless_theme_form, $stackless_theme_match) ? $stackless_theme_match[0] : '';
		if ($stackless_theme_variable) :
			if (!get_post_meta($stackless_theme_id, '_edd_hide_purchase_link', true)) :
				?>
				<a class="button st-download-card__choose" href="<?php the_permalink(); ?>">
					<?php echo esc_html(stackless_theme_text('choose_option', __('Choose an option', 'stackless-theme'), $stackless_theme_ctx)); ?><span class="screen-reader-text">: <?php the_title(); ?></span>
				</a>
				<?php
				echo $stackless_theme_wishlist; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- plugin escapes its wishlist form.
			endif;
		elseif (stackless_theme_edd_form_needs_page($stackless_theme_form)) :
			?>
			<a class="button st-download-card__choose" href="<?php the_permalink(); ?>">
				<?php echo esc_html(stackless_theme_text('choose_options', __('Choose options', 'stackless-theme'), $stackless_theme_ctx)); ?><span class="screen-reader-text">: <?php the_title(); ?></span>
			</a>
			<?php
			echo $stackless_theme_wishlist; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- plugin escapes its wishlist form.
		else :
			echo $stackless_theme_form; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- EDD escapes its purchase form.
		endif;
		?>
	</div>
	<?php endif; ?>
</article>
<?php stackless_theme_part_end(); ?>
