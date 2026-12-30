<?php
/**
 * Currency switcher for stores whose plugin doesn't ship one.
 *
 * Stackless for WooCommerce prints its own selector through [stackless_currency_selector]; the theme
 * places that in the header, the phone menu and the footer (stackless_theme_currency_switcher()).
 * When that shortcode is missing, the theme prints the same selector itself from a currency provider:
 * built in for Stackless for FluentCart's multi-currency checkout, or any plugin through the
 * stackless_theme_currency_provider filter. Same markup and classes, so the same styles apply.
 *
 * A provider is an array:
 * - currencies: code => sign, at least two.
 * - current:    the code to select before the script runs (page caches serve one copy to everyone).
 * - endpoint:   a REST URL. GET answers {"current":"EUR"} for this visitor; POST {"currency":"EUR"}
 *               switches it. The script selects the live value and reloads after a switch.
 * - prices:     optional. A CSS selector for what a page prints when it shows prices in the visitor's
 *               currency. With it, only those pages (and the store's own pages) ask the endpoint on
 *               load; every other page shows the last answer the browser got and asks when the visitor
 *               reaches for the switcher. Without it, every page load asks, as before.
 *
 * @package Stackless_Theme
 */

defined('ABSPATH') || exit;

/** The built-in provider for Stackless for FluentCart (multi-currency module on, two or more currencies). */
function stackless_theme_fluentcart_currency_provider(): array
{
    $settings_class = '\\GTExtensionsFluentCart\\Modules\\MultiCurrencyVariations\\Settings';
    if (!class_exists($settings_class) || !shortcode_exists('gtfc_currency_selector')) {
        return [];
    }
    $settings = (array) $settings_class::get();
    $codes = array_values(array_filter(array_map('strval', (array) ($settings['enabled_currencies'] ?? []))));
    if (count($codes) < 2) {
        return [];
    }
    $signs = [];
    $helper = '\\FluentCart\\App\\Helpers\\CurrenciesHelper';
    foreach ($codes as $code) {
        $sign = class_exists($helper) && method_exists($helper, 'getCurrencySign') ? (string) $helper::getCurrencySign($code) : '';
        $signs[$code] = html_entity_decode($sign, ENT_QUOTES, 'UTF-8');
    }
    $store = method_exists($settings_class, 'storeCurrency') ? (string) $settings_class::storeCurrency() : $codes[0];
    $cookie = isset($_COOKIE['gtfc_currency']) ? strtoupper(sanitize_key(wp_unslash($_COOKIE['gtfc_currency']))) : '';
    return [
        'currencies' => $signs,
        'current' => in_array($cookie, $codes, true) ? $cookie : (in_array($store, $codes, true) ? $store : $codes[0]),
        'endpoint' => rest_url('gt-extensions-fluentcart/v1/currency'),
        // The plugin prints this beside every product, pricing table and product grid it localizes.
        'prices' => '#gtfc-local-prices-config',
    ];
}

/** The active currency provider, or [] when there is none. Cached per request. */
function stackless_theme_currency_provider(): array
{
    static $provider = null;
    if ($provider !== null) {
        return $provider;
    }
    /**
     * Filters the currency provider the theme's own switcher uses (see the file header for its shape).
     *
     * @param array $provider The built-in Stackless for FluentCart provider, or [].
     */
    $provider = (array) apply_filters('stackless_theme_currency_provider', stackless_theme_fluentcart_currency_provider());
    $currencies = isset($provider['currencies']) && is_array($provider['currencies']) ? $provider['currencies'] : [];
    if (count($currencies) < 2 || empty($provider['endpoint'])) {
        $provider = [];
    }
    return $provider;
}

/** The theme's own selector, in the markup Stackless for WooCommerce uses. */
function stackless_theme_currency_selector(string $location): string
{
    static $count = 0;
    $provider = stackless_theme_currency_provider();
    if (!$provider) {
        return '';
    }
    $count++;
    $id = 'st-currency-' . sanitize_html_class($location) . '-' . $count;
    $show_label = $location === 'menu';
    $options = '';
    foreach ($provider['currencies'] as $code => $sign) {
        $code = (string) $code;
        $text = $location === 'header' || $sign === '' || $sign === $code ? $code : $code . ' (' . $sign . ')';
        $options .= '<option value="' . esc_attr($code) . '"' . selected($code, (string) ($provider['current'] ?? ''), false) . '>' . esc_html($text) . '</option>';
    }
    stackless_theme_enqueue_currency_script((string) $provider['endpoint']);
    return '<div class="stackless-currency-selector stackless-currency-selector--theme st-currency st-currency--' . esc_attr(sanitize_html_class($location)) . '" data-st-currency>'
        . '<form class="stackless-currency-selector__form" method="get" action="">'
        . '<label class="stackless-currency-selector__label' . ($show_label ? '' : ' screen-reader-text') . '" for="' . esc_attr($id) . '">' . esc_html__('Currency', 'stackless-theme') . '</label>'
        . '<select class="stackless-currency-selector__select" id="' . esc_attr($id) . '" data-st-currency-select aria-describedby="' . esc_attr($id) . '-status">' . $options . '</select>'
        . '</form>'
        . '<span class="stackless-currency-selector__status" id="' . esc_attr($id) . '-status" role="status" aria-live="polite"></span>'
        . '</div>';
}

function stackless_theme_enqueue_currency_script(string $endpoint): void
{
    if (wp_script_is('stackless-theme-currency', 'enqueued')) {
        return;
    }
    $path = stackless_theme_asset('assets/js/currency.js');
    wp_enqueue_script('stackless-theme-currency', STACKLESS_THEME_URI . '/' . $path, [], stackless_theme_asset_version($path), ['in_footer' => true, 'strategy' => 'defer']);
    $config = [
        'endpoint' => esc_url_raw($endpoint),
        'switching' => __('Updating prices…', 'stackless-theme'),
        'error' => __('The currency could not be changed. Please try again.', 'stackless-theme'),
    ];
    $provider = stackless_theme_currency_provider();
    $prices = isset($provider['prices']) && is_string($provider['prices']) ? trim($provider['prices']) : '';
    if ($prices !== '') {
        $config['prices'] = $prices;
        /**
         * Filters whether this page asks the currency endpoint on load, whatever it prints.
         *
         * @param bool $eager True on the store's own pages: products, shop, cart, checkout, receipt, account.
         */
        $config['eager'] = (bool) apply_filters(
            'stackless_theme_currency_sync_on_load',
            function_exists('stackless_theme_is_fluentcart_surface') && stackless_theme_is_fluentcart_surface()
        );
    }
    wp_add_inline_script('stackless-theme-currency', 'window.stacklessThemeCurrency=' . wp_json_encode($config) . ';', 'before');
}
