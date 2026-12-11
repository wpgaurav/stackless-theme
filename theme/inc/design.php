<?php
/**
 * Design settings (colors, widths, fonts, logo), the footer text, header and footer code, and view
 * transitions. Everything lives in theme mods and prints only when it differs from the defaults,
 * so an untouched site gets no extra markup.
 *
 * @package Stackless_Theme
 */

defined('ABSPATH') || exit;

/** Color settings: theme mod suffix => [label, CSS custom property, base.css default]. */
function stackless_theme_design_colors(): array
{
    return (array) apply_filters('stackless_theme_design_colors', [
        'primary' => [__('Primary (links and buttons)', 'stackless-theme'), '--st-primary', '#066fd1'],
        'text' => [__('Text', 'stackless-theme'), '--st-text', '#262626'],
        'heading' => [__('Headings', 'stackless-theme'), '--st-heading', '#171717'],
        'bg' => [__('Page background', 'stackless-theme'), '--st-bg', '#fafafa'],
        'surface' => [__('Cards and header', 'stackless-theme'), '--st-surface', '#ffffff'],
    ]);
}

/**
 * Fonts that ship with the theme in assets/fonts, each under the SIL Open Font License 1.1 (see
 * the OFL.txt beside it), subset to Latin and Latin Extended. Nothing loads until a font is picked
 * in Typography; then only that family's @font-face rules print.
 *
 * slug => [
 *   name     CSS family name,
 *   fallback generic stack after it,
 *   use      'both' (body or headings) or 'heading' (display faces),
 *   faces    [file, weight or weight range, style],
 *   heading  optional heading weight and letter spacing that suit the face,
 * ]
 */
function stackless_theme_bundled_fonts(): array
{
    $sans = 'system-ui, -apple-system, "Segoe UI", Roboto, sans-serif';
    $serif = 'Charter, "Bitstream Charter", Cambria, Georgia, serif';
    $display = 'Impact, "Arial Narrow Bold", "Helvetica Neue", sans-serif';
    return (array) apply_filters('stackless_theme_bundled_fonts', [
        'gatilab-sans' => ['name' => 'Gatilab Sans', 'fallback' => $sans, 'use' => 'both', 'faces' => [['GatilabSans.woff2', '300 900', 'normal'], ['GatilabSans-Italic.woff2', '300 900', 'italic']]],
        'inter' => ['name' => 'Inter', 'fallback' => $sans, 'use' => 'both', 'faces' => [['Inter.woff2', '100 900', 'normal'], ['Inter-Italic.woff2', '100 900', 'italic']]],
        'geist' => ['name' => 'Geist', 'fallback' => $sans, 'use' => 'both', 'faces' => [['Geist-Regular.woff2', '400', 'normal'], ['Geist-Italic.woff2', '400', 'italic'], ['Geist-Medium.woff2', '500', 'normal'], ['Geist-SemiBold.woff2', '600', 'normal'], ['Geist-Bold.woff2', '700', 'normal']]],
        'intern' => ['name' => 'Intern', 'fallback' => $sans, 'use' => 'both', 'faces' => [['Intern-Regular.woff2', '400', 'normal'], ['Intern-Medium.woff2', '500', 'normal'], ['Intern-SemiBold.woff2', '600', 'normal'], ['Intern-Bold.woff2', '700', 'normal']]],
        'allo' => ['name' => 'Allo', 'fallback' => $sans, 'use' => 'both', 'faces' => [['Allo.woff2', '100 900', 'normal']]],
        'newsreader' => ['name' => 'Newsreader', 'fallback' => $serif, 'use' => 'both', 'faces' => [['Newsreader.woff2', '200 800', 'normal'], ['Newsreader-Italic.woff2', '200 800', 'italic']], 'heading' => ['weight' => 500, 'tracking' => '-.015em']],
        'geist-serif' => ['name' => 'Geist Serif', 'fallback' => $serif, 'use' => 'both', 'faces' => [['GeistSerif-Regular.woff2', '400', 'normal']], 'heading' => ['weight' => 400, 'tracking' => '-.02em']],
        'anton' => ['name' => 'Anton', 'fallback' => $display, 'use' => 'heading', 'faces' => [['Anton-Regular.woff2', '400', 'normal']], 'heading' => ['weight' => 400, 'tracking' => '.005em']],
        'bebas-neue' => ['name' => 'Bebas Neue', 'fallback' => $display, 'use' => 'heading', 'faces' => [['BebasNeue-Regular.woff2', '400', 'normal']], 'heading' => ['weight' => 400, 'tracking' => '.02em']],
        'oswald' => ['name' => 'Oswald', 'fallback' => $display, 'use' => 'heading', 'faces' => [['Oswald.woff2', '200 700', 'normal']], 'heading' => ['weight' => 600, 'tracking' => '0']],
        'archivo-black' => ['name' => 'Archivo Black', 'fallback' => $display, 'use' => 'heading', 'faces' => [['ArchivoBlack-Regular.woff2', '400', 'normal']], 'heading' => ['weight' => 400, 'tracking' => '-.01em']],
    ]);
}

/** Font stacks offered for body and headings. '' keeps the theme's system sans. */
function stackless_theme_font_stacks(): array
{
    $bundled = [];
    foreach (stackless_theme_bundled_fonts() as $slug => $font) {
        $bundled['font-' . $slug] = [
            /* translators: %s: font name, e.g. Inter */
            sprintf($font['use'] === 'heading' ? __('%s (included, headings)', 'stackless-theme') : __('%s (included)', 'stackless-theme'), $font['name']),
            '"' . $font['name'] . '", ' . $font['fallback'],
        ];
    }
    return (array) apply_filters('stackless_theme_font_stacks', [
        '' => [__('System sans (default)', 'stackless-theme'), ''],
        'serif' => [__('System serif', 'stackless-theme'), 'Charter, "Bitstream Charter", "Sitka Text", Cambria, Georgia, serif'],
        'humanist' => [__('Humanist sans', 'stackless-theme'), 'Seravek, "Gill Sans Nova", Ubuntu, Calibri, "DejaVu Sans", source-sans-pro, sans-serif'],
        'geometric' => [__('Geometric sans', 'stackless-theme'), 'Avenir, Montserrat, Corbel, "URW Gothic", source-sans-pro, sans-serif'],
        'rounded' => [__('Rounded sans', 'stackless-theme'), 'ui-rounded, "Hiragino Maru Gothic ProN", Quicksand, Comfortaa, Manjari, "Arial Rounded MT", Calibri, source-sans-pro, sans-serif'],
        'mono' => [__('Monospace', 'stackless-theme'), 'ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", monospace'],
    ] + $bundled + [
        'custom' => [__('Custom stack', 'stackless-theme'), ''],
    ]);
}

/** The bundled font chosen for 'body' or 'heading': its slug, or '' for a system or custom stack. */
function stackless_theme_design_bundled_font(string $where): string
{
    $choice = stackless_theme_sanitize_font_choice(get_theme_mod('stackless_font_' . $where, ''));
    if (strpos($choice, 'font-') !== 0) {
        return '';
    }
    $slug = substr($choice, 5);
    $fonts = stackless_theme_bundled_fonts();
    // A heading-only display face never sets body text.
    return isset($fonts[$slug]) && ($where === 'heading' || $fonts[$slug]['use'] === 'both') ? $slug : '';
}

/**
 * Each bundled face ships as a Latin file and, when the font has more, a Latin Extended file
 * (scripts/split-fonts.py): 'slug/File.woff2' => the extended file's unicode-range, '' when there
 * is none. A face missing here (one a filter added) loads its single file as before.
 */
function stackless_theme_font_subsets(): array
{
    static $subsets = null;
    if ($subsets === null) {
        $subsets = (array) require STACKLESS_THEME_DIR . '/inc/font-subsets.php';
    }
    return $subsets;
}

/** Font character sets: 'latin' (default) or 'extended'. */
function stackless_theme_sanitize_font_charsets($value): string
{
    return $value === 'extended' ? 'extended' : 'latin';
}

/**
 * The files a bundled face loads: [[url, unicode-range or ''], ...]. Latin always; Latin Extended
 * too when Typography > Font character sets asks for it. Each carries its unicode-range, so the
 * browser fetches the extended file only for a page that uses those characters.
 */
function stackless_theme_font_face_files(string $slug, string $file): array
{
    $base = STACKLESS_THEME_URI . '/assets/fonts/' . $slug . '/';
    $subsets = stackless_theme_font_subsets();
    $key = $slug . '/' . $file;
    if (!array_key_exists($key, $subsets)) {
        return [[$base . $file, '']];
    }
    $stem = substr($file, 0, -strlen('.woff2'));
    $files = [[$base . $stem . '-Latin.woff2', STACKLESS_THEME_FONT_LATIN]];
    if ($subsets[$key] !== '' && stackless_theme_sanitize_font_charsets(get_theme_mod('stackless_font_charsets', 'latin')) === 'extended') {
        $files[] = [$base . $stem . '-LatinExt.woff2', $subsets[$key]];
    }
    return $files;
}

/** @font-face rules for the bundled fonts in use, and nothing for the rest. */
function stackless_theme_font_face_css(): string
{
    $fonts = stackless_theme_bundled_fonts();
    $css = '';
    foreach (array_unique(array_filter([stackless_theme_design_bundled_font('body'), stackless_theme_design_bundled_font('heading')])) as $slug) {
        foreach ($fonts[$slug]['faces'] as [$file, $weight, $style]) {
            foreach (stackless_theme_font_face_files($slug, $file) as [$url, $range]) {
                $css .= sprintf(
                    '@font-face{font-family:"%1$s";src:url("%2$s") format("woff2");font-weight:%3$s;font-style:%4$s;font-display:swap%5$s}',
                    $fonts[$slug]['name'],
                    esc_url($url),
                    $weight,
                    $style,
                    $range !== '' ? ';unicode-range:' . $range : ''
                );
            }
        }
    }
    return $css;
}

/** The face a role reads first, to preload: the upright face that covers the weight it is set in. */
function stackless_theme_font_preload_url(string $slug, int $weight): string
{
    $font = stackless_theme_bundled_fonts()[$slug] ?? null;
    if (!$font) {
        return '';
    }
    foreach ($font['faces'] as [$file, $range, $style]) {
        $bounds = array_map('intval', explode(' ', $range));
        if ($style === 'normal' && $weight >= $bounds[0] && $weight <= ($bounds[1] ?? $bounds[0])) {
            return stackless_theme_font_face_files($slug, $file)[0][0];
        }
    }
    return stackless_theme_font_face_files($slug, $font['faces'][0][0])[0][0];
}

/** Preloads the bundled fonts in use, so text does not swap late. */
add_action('wp_head', 'stackless_theme_font_preload', 2);
function stackless_theme_font_preload(): void
{
    $urls = [];
    $body = stackless_theme_design_bundled_font('body');
    if ($body !== '') {
        $urls[] = stackless_theme_font_preload_url($body, 400);
    }
    $heading = stackless_theme_design_bundled_font('heading');
    if ($heading !== '') {
        $urls[] = stackless_theme_font_preload_url($heading, (int) (stackless_theme_bundled_fonts()[$heading]['heading']['weight'] ?? 600));
    }
    foreach (array_unique(array_filter($urls)) as $url) {
        printf('<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n", esc_url($url));
    }
}

/** Heading letter case: 'none' or 'uppercase'. */
function stackless_theme_sanitize_heading_case($value): string
{
    return $value === 'uppercase' ? 'uppercase' : 'none';
}

/**
 * Numeric type settings in Typography: key (theme mod stackless_type_{key}) => [
 *   CSS custom property, min, max, step, theme default (null: the heading font's own), unit,
 *   label, description, fluid (optional: a px size that shrinks on phones), icon (optional),
 *   group (optional: 'body' or 'headings'),
 * ]. An empty value keeps the default and prints nothing.
 */
function stackless_theme_type_settings(): array
{
    $size = __('Empty follows Heading sizes.', 'stackless-theme');
    return (array) apply_filters('stackless_theme_type_settings', [
        'body_size' => ['--st-text-base', 14, 22, 1, 16, 'px', __('Text size', 'stackless-theme'), __('Default 16 px.', 'stackless-theme'), false, 'text-size', 'body'],
        'body_leading' => ['--st-leading', 1.3, 2, .05, 1.6, '', __('Line height', 'stackless-theme'), __('Space between lines, as a multiple of the text size. Default 1.6.', 'stackless-theme'), false, 'line-height', 'body'],
        'body_tracking' => ['--st-tracking', -.02, .08, .005, 0, 'em', __('Letter spacing', 'stackless-theme'), __('Default 0. Small steps: 0.01 is already visible.', 'stackless-theme'), false, 'letter-spacing', 'body'],
        'paragraph_spacing' => ['--st-paragraph-space', .5, 2.5, .05, 1.25, 'em', __('Paragraph spacing', 'stackless-theme'), __('Space after paragraphs, lists, quotes and tables, as a multiple of the text size. Default 1.25.', 'stackless-theme'), false, 'spacing-vertical', 'body'],
        'h1_size' => ['--st-h1', 24, 80, 1, 40, 'px', __('Size', 'stackless-theme'), __('Shrinks a little on phones.', 'stackless-theme') . ' ' . $size, true, 'text-size', 'levels'],
        'h2_size' => ['--st-h2', 20, 60, 1, 28, 'px', __('Size', 'stackless-theme'), __('Shrinks a little on phones.', 'stackless-theme') . ' ' . $size, true, 'text-size', 'levels'],
        'h3_size' => ['--st-h3', 16, 44, 1, 20, 'px', __('Size', 'stackless-theme'), $size, false, 'text-size', 'levels'],
        'h4_size' => ['--st-h4', 14, 36, 1, 19, 'px', __('Size', 'stackless-theme'), $size, false, 'text-size', 'levels'],
        'h5_size' => ['--st-h5', 12, 30, 1, 16, 'px', __('Size', 'stackless-theme'), __('Default 16 px.', 'stackless-theme'), false, 'text-size', 'levels'],
        'h6_size' => ['--st-h6', 11, 24, 1, 14, 'px', __('Size', 'stackless-theme'), __('Default 14 px.', 'stackless-theme'), false, 'text-size', 'levels'],
        'post_title_size' => ['--st-post-title', 24, 96, 1, 48, 'px', __('Post title size', 'stackless-theme'), __('The title at the top of a single post. Shrinks a little on phones.', 'stackless-theme'), true, 'article', 'headings'],
        'heading_leading' => ['--st-heading-leading', 1, 1.6, .05, 1.25, '', __('Heading line height', 'stackless-theme'), __('Default 1.25. Tighter suits large and condensed headings.', 'stackless-theme'), false, 'line-height', 'headings'],
        'heading_tracking' => ['--st-heading-tracking', -.05, .1, .005, null, 'em', __('Heading letter spacing', 'stackless-theme'), __('Empty keeps the heading font\'s own spacing.', 'stackless-theme'), false, 'letter-spacing', 'headings'],
    ] + stackless_theme_type_level_settings());
}

/** Line height and letter spacing for each heading level (h1_leading, h1_tracking ... h6_tracking). Empty follows All headings. */
function stackless_theme_type_level_settings(): array
{
    $settings = [];
    foreach (range(1, 6) as $n) {
        $settings['h' . $n . '_leading'] = ['--st-h' . $n . '-leading', 1, 2, .05, null, '', __('Line height', 'stackless-theme'), '', false, 'line-height', 'levels', '1.25'];
        $settings['h' . $n . '_tracking'] = ['--st-h' . $n . '-tracking', -.05, .15, .005, null, 'em', __('Letter spacing', 'stackless-theme'), '', false, 'letter-spacing', 'levels', $n === 6 ? '0.04' : ($n === 1 ? '-0.02' : '-0.01')];
    }
    return $settings;
}

/**
 * A px size as a fluid clamp(): the full size from a 1280px wide screen up, three quarters of it on
 * a 390px phone, and a straight line between the two.
 */
function stackless_theme_fluid_size(float $px): string
{
    $rem = static function (float $value): string {
        return stackless_theme_css_number($value / 16) . 'rem';
    };
    if ($px <= 16) {
        return $rem($px);
    }
    $min = max(16, $px * .75);
    $slope = ($px - $min) / (1280 - 390);
    return 'clamp(' . $rem($min) . ', ' . $rem($min - $slope * 390) . ' + ' . stackless_theme_css_number($slope * 100) . 'vw, ' . $rem($px) . ')';
}

/** Weights for body text, bold text and each heading level: setting => [property, allowed values]. */
function stackless_theme_type_weights(): array
{
    $weights = [
        'body_weight' => ['--st-body-weight', ['300', '400', '500']],
        'bold_weight' => ['--st-bold-weight', ['500', '600', '700', '800']],
    ];
    foreach (range(1, 6) as $n) {
        $weights['h' . $n . '_weight'] = ['--st-h' . $n . '-weight', ['300', '400', '500', '600', '700', '800', '900']];
    }
    return $weights;
}

/** A custom text weight: '' or a whole number from 100 to 900, for variable fonts. */
function stackless_theme_sanitize_custom_weight($value): string
{
    $value = trim((string) $value);
    if ($value === '' || !is_numeric($value)) {
        return '';
    }
    return (string) max(100, min(900, (int) round((float) $value)));
}

/** A body or bold weight: '' (theme default) or one of the allowed values. */
function stackless_theme_sanitize_type_weight($value, $setting = null): string
{
    $key = $setting instanceof WP_Customize_Setting ? substr($setting->id, strlen('stackless_type_')) : '';
    $allowed = stackless_theme_type_weights()[$key][1] ?? [];
    return in_array((string) $value, $allowed, true) ? (string) $value : '';
}

/** Underline on links in post and page text: 'always' (default) or 'hover'. */
function stackless_theme_sanitize_link_underline($value): string
{
    return $value === 'hover' ? 'hover' : 'always';
}

/** Heading size scales: slug => [label, ratio between heading levels]. */
function stackless_theme_type_scales(): array
{
    return (array) apply_filters('stackless_theme_type_scales', [
        'compact' => [__('Compact', 'stackless-theme'), 1.2],
        'balanced' => [__('Balanced', 'stackless-theme'), 1.25],
        'large' => [__('Large', 'stackless-theme'), 1.333],
        'dramatic' => [__('Dramatic', 'stackless-theme'), 1.414],
    ]);
}

/** A number for CSS: at most three decimals, no trailing zeros. */
function stackless_theme_css_number(float $value): string
{
    return rtrim(rtrim(number_format($value, 3, '.', ''), '0'), '.');
}

/** --st-h1 to --st-h4 and --st-post-title for a scale slug, or [] for the theme's own sizes. h1 and h2 shrink on narrow screens. */
function stackless_theme_type_scale_vars(string $scale): array
{
    $scales = stackless_theme_type_scales();
    if (!isset($scales[$scale])) {
        return [];
    }
    $r = (float) $scales[$scale][1];
    $rem = static function (float $value): string {
        return stackless_theme_css_number($value) . 'rem';
    };
    $h1 = $r ** 4;
    $h2 = $r ** 3;
    return [
        '--st-h1' => 'clamp(' . $rem(max($h2, $h1 * .78)) . ', ' . $rem($h1 * .6) . ' + 1.6vw, ' . $rem($h1) . ')',
        '--st-h2' => 'clamp(' . $rem(max($r * $r, $h2 * .82)) . ', ' . $rem($h2 * .7) . ' + .9vw, ' . $rem($h2) . ')',
        '--st-h3' => $rem($r * $r),
        '--st-h4' => $rem($r),
        // A single post's title runs a step above h1.
        '--st-post-title' => 'clamp(' . $rem($h1 * .85) . ', ' . $rem($h1 * .6) . ' + 2.2vw, ' . $rem($h1 * $r) . ')',
    ];
}

/** A numeric type setting: '' (default) or the value clamped to its range. */
function stackless_theme_sanitize_type_value($value, $setting = null): string
{
    $key = $setting instanceof WP_Customize_Setting ? substr($setting->id, strlen('stackless_type_')) : '';
    $range = stackless_theme_type_settings()[$key] ?? null;
    $value = trim((string) $value);
    if ($range === null || $value === '' || !is_numeric($value)) {
        return '';
    }
    return stackless_theme_css_number(max((float) $range[1], min((float) $range[2], (float) $value)));
}

function stackless_theme_sanitize_type_scale($value): string
{
    return isset(stackless_theme_type_scales()[(string) $value]) ? (string) $value : '';
}

/** Heading weight: '' (the heading font's own) or 300 to 900. */
function stackless_theme_sanitize_heading_weight($value): string
{
    return in_array((string) $value, ['300', '400', '500', '600', '700', '800', '900'], true) ? (string) $value : '';
}

/** The type custom properties the saved settings ask for, after the heading font's tuning. */
function stackless_theme_type_vars(): array
{
    $vars = [];
    foreach (stackless_theme_type_settings() as $key => $setting) {
        [$property, $min, $max, , $default, $unit] = $setting;
        $value = (string) get_theme_mod('stackless_type_' . $key, '');
        if ($value === '' || !is_numeric($value)) {
            continue;
        }
        $value = max((float) $min, min((float) $max, (float) $value));
        if ($default !== null && abs($value - (float) $default) < .0001) {
            continue;
        }
        $vars[$property] = !empty($setting[8]) && $unit === 'px' ? stackless_theme_fluid_size($value) : stackless_theme_css_number($value) . $unit;
    }
    foreach (stackless_theme_type_weights() as $key => [$property, $allowed]) {
        $weight = (string) get_theme_mod('stackless_type_' . $key, '');
        if (in_array($weight, $allowed, true)) {
            $vars[$property] = $weight;
        }
    }
    // A custom text weight wins over the Light / Medium buttons.
    $custom = stackless_theme_sanitize_custom_weight(get_theme_mod('stackless_type_body_weight_custom', ''));
    if ($custom !== '' && $custom !== '400') {
        $vars['--st-body-weight'] = $custom;
    }
    $mono = stackless_theme_sanitize_font_stack(get_theme_mod('stackless_font_mono_custom', ''));
    if ($mono !== '') {
        $vars['--st-font-mono'] = $mono;
    }
    $weight = stackless_theme_sanitize_heading_weight(get_theme_mod('stackless_type_heading_weight', ''));
    if ($weight !== '') {
        $vars['--st-heading-weight'] = $weight;
    }
    return $vars + stackless_theme_type_scale_vars(stackless_theme_sanitize_type_scale(get_theme_mod('stackless_type_heading_scale', '')));
}

/** Width limits in px: setting => [min, max, default]. */
function stackless_theme_design_widths(): array
{
    return (array) apply_filters('stackless_theme_design_widths', [
        'content' => [560, 960, 720],
        'wide' => [960, 1600, 1200],
    ]);
}

/** A width in px clamped to its range; 0 keeps the default. */
function stackless_theme_clamp_width(string $type, $value): int
{
    $value = absint($value);
    if ($value === 0 || !isset(stackless_theme_design_widths()[$type])) {
        return 0;
    }
    [$min, $max] = stackless_theme_design_widths()[$type];
    return max($min, min($max, $value));
}

function stackless_theme_sanitize_width_content($value): int
{
    return stackless_theme_clamp_width('content', $value);
}

function stackless_theme_sanitize_width_wide($value): int
{
    return stackless_theme_clamp_width('wide', $value);
}

/** A width setting as the Customizer stores it: '' (default) or the clamped width. */
function stackless_theme_sanitize_width_setting($value, $setting = null): string
{
    $type = $setting instanceof WP_Customize_Setting ? substr($setting->id, strlen('stackless_width_')) : '';
    $width = stackless_theme_clamp_width($type, $value);
    return $width > 0 ? (string) $width : '';
}

/**
 * Number settings in Layout: key (theme mod stackless_layout_{key}) => [
 *   CSS custom property, min, max, step, theme default (null: the theme's own), unit, label,
 *   description, mode ('', 'fluid': shrinks on phones, 'gutter': less on narrow screens), icon,
 *   slider start,
 * ]. An empty value keeps the default and prints nothing.
 */
function stackless_theme_layout_settings(): array
{
    return (array) apply_filters('stackless_theme_layout_settings', [
        'gutter' => ['--st-gutter', 8, 64, 1, 32, 'px', __('Side spacing', 'stackless-theme'), __('Space between the content and the screen edges. Narrow screens use less. Default 32 px.', 'stackless-theme'), 'gutter', 'box-padding', '32'],
        'main_space' => ['--st-main-space', 0, 160, 4, 56, 'px', __('Space above and below content', 'stackless-theme'), __('Between the header, the page content and the footer. Phones use about three quarters. Default 56 px.', 'stackless-theme'), 'fluid', 'spacing-vertical', '56'],
        'sidebar_width' => ['--st-sidebar-width', 200, 420, 4, 288, 'px', __('Sidebar width', 'stackless-theme'), __('The blog sidebar and the sidebar beside posts. Default 288 px.', 'stackless-theme'), '', 'layout-sidebar-right', '288'],
        'sidebar_space' => ['--st-sidebar-space', 16, 128, 4, null, 'px', __('Space beside the sidebar', 'stackless-theme'), __('Empty keeps 48 px on the blog and 64 px beside posts.', 'stackless-theme'), '', 'arrows-horizontal', '64'],
    ]);
}

/** A layout number setting: '' (default) or the value clamped to its range. */
function stackless_theme_sanitize_layout_value($value, $setting = null): string
{
    $key = $setting instanceof WP_Customize_Setting ? substr($setting->id, strlen('stackless_layout_')) : '';
    $range = stackless_theme_layout_settings()[$key] ?? null;
    $value = trim((string) $value);
    if ($range === null || $value === '' || !is_numeric($value)) {
        return '';
    }
    return stackless_theme_css_number(max((float) $range[1], min((float) $range[2], (float) $value)));
}

/** Corner styles: slug => [label, properties]. The theme default (4px corners) is ''. */
function stackless_theme_layout_corners(): array
{
    return (array) apply_filters('stackless_theme_layout_corners', [
        'square' => [__('Square', 'stackless-theme'), ['--st-radius-sm' => '0', '--st-radius' => '0', '--st-radius-lg' => '0', '--st-radius-xl' => '0', '--st-radius-pill' => '0']],
        'rounded' => [__('Rounded', 'stackless-theme'), ['--st-radius-sm' => '4px', '--st-radius' => '8px', '--st-radius-lg' => '12px', '--st-radius-xl' => '16px', '--st-radius-pill' => '999px']],
        'soft' => [__('Soft', 'stackless-theme'), ['--st-radius-sm' => '6px', '--st-radius' => '12px', '--st-radius-lg' => '18px', '--st-radius-xl' => '24px', '--st-radius-pill' => '999px']],
    ]);
}

/** Shadow depths: slug => [label, properties]. The theme default is ''. */
function stackless_theme_layout_shadows(): array
{
    return (array) apply_filters('stackless_theme_layout_shadows', [
        'none' => [__('None', 'stackless-theme'), ['--st-shadow-sm' => 'none', '--st-shadow' => 'none', '--st-shadow-lg' => 'none']],
        'strong' => [__('Deeper', 'stackless-theme'), [
            '--st-shadow-sm' => '0 1px 3px 0 rgba(23, 23, 23, .1)',
            '--st-shadow' => '0 4px 8px -2px rgba(23, 23, 23, .1), 0 8px 16px -4px rgba(23, 23, 23, .12)',
            '--st-shadow-lg' => '0 12px 24px -6px rgba(23, 23, 23, .14), 0 24px 48px -12px rgba(23, 23, 23, .16)',
        ]],
    ]);
}

function stackless_theme_sanitize_layout_corners($value): string
{
    return isset(stackless_theme_layout_corners()[(string) $value]) ? (string) $value : '';
}

function stackless_theme_sanitize_layout_shadows($value): string
{
    return isset(stackless_theme_layout_shadows()[(string) $value]) ? (string) $value : '';
}

/** A layout number as CSS for its mode. */
function stackless_theme_layout_css_value(float $value, string $unit, string $mode): string
{
    if ($mode === 'fluid' && $unit === 'px') {
        return stackless_theme_fluid_size($value);
    }
    if ($mode === 'gutter' && $unit === 'px') {
        return 'clamp(' . stackless_theme_css_number(min(16, $value)) . 'px, 4vw, ' . stackless_theme_css_number($value) . 'px)';
    }
    return stackless_theme_css_number($value) . $unit;
}

/** The layout custom properties the saved settings ask for. */
function stackless_theme_layout_vars(): array
{
    $vars = [];
    foreach (stackless_theme_layout_settings() as $key => $setting) {
        [$property, $min, $max, , $default, $unit] = $setting;
        $value = (string) get_theme_mod('stackless_layout_' . $key, '');
        if ($value === '' || !is_numeric($value)) {
            continue;
        }
        $value = max((float) $min, min((float) $max, (float) $value));
        if ($default !== null && abs($value - (float) $default) < .0001) {
            continue;
        }
        $vars[$property] = stackless_theme_layout_css_value($value, (string) $unit, (string) ($setting[8] ?? ''));
    }
    $corners = stackless_theme_sanitize_layout_corners(get_theme_mod('stackless_layout_corners', ''));
    if ($corners !== '') {
        $vars += stackless_theme_layout_corners()[$corners][1];
    }
    $shadows = stackless_theme_sanitize_layout_shadows(get_theme_mod('stackless_layout_shadows', ''));
    if ($shadows !== '') {
        $vars += stackless_theme_layout_shadows()[$shadows][1];
    }
    return $vars;
}

function stackless_theme_sanitize_font_choice($value): string
{
    return array_key_exists((string) $value, stackless_theme_font_stacks()) ? (string) $value : '';
}

/** A CSS font-family list: names, balanced quotes, commas, spaces and hyphens only. */
function stackless_theme_sanitize_font_stack($value): string
{
    $value = trim((string) preg_replace('/[^A-Za-z0-9 ,"\'_-]/', '', (string) $value));
    if (substr_count($value, '"') % 2 !== 0) {
        $value = str_replace('"', '', $value);
    }
    if (substr_count($value, "'") % 2 !== 0) {
        $value = str_replace("'", '', $value);
    }
    return substr(trim($value), 0, 300);
}

function stackless_theme_sanitize_logo_width($value): int
{
    $value = absint($value);
    return $value === 0 ? 0 : max(40, min(400, $value));
}

/** Footer line: a little inline markup and the {year} and {site} tokens. */
function stackless_theme_sanitize_footer_text($value): string
{
    return wp_kses(trim((string) $value), [
        'a' => ['href' => true, 'rel' => true, 'target' => true],
        'strong' => [],
        'em' => [],
        'br' => [],
        'span' => ['class' => true],
    ]);
}

/** Code fields keep their markup only for users who may post unfiltered HTML. */
function stackless_theme_sanitize_code($value, $setting = null): string
{
    if (current_user_can('unfiltered_html')) {
        return (string) $value;
    }
    $id = $setting instanceof WP_Customize_Setting ? $setting->id : '';
    return $id !== '' ? (string) get_theme_mod($id, '') : '';
}

/** A theme mod hex color, or '' when unset or invalid. */
function stackless_theme_design_color(string $key): string
{
    return (string) sanitize_hex_color((string) get_theme_mod('stackless_color_' . $key, ''));
}

/**
 * Browser chrome color: a <meta name="theme-color"> with the page background, which theme.js then
 * keeps matched to the color at the top of the screen (header, hero, dark mode). The
 * stackless_theme_browser_chrome_color filter changes the first color; '' leaves the meta out.
 */
add_action('wp_head', static function (): void {
    $color = (string) apply_filters('stackless_theme_browser_chrome_color', stackless_theme_design_color('bg') ?: '#fafafa');
    $color = (string) sanitize_hex_color($color);
    if ($color !== '') {
        printf('<meta name="theme-color" content="%s">' . "\n", esc_attr($color));
    }
}, 1);

/** Parses a 3- or 6-digit hex color into [r, g, b], or [0, 0, 0] if invalid. */
function stackless_theme_hex_to_rgb(string $hex): array
{
    $hex = ltrim($hex, '#');
    if (strlen($hex) === 3) {
        $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
    }
    if (strlen($hex) !== 6 || !ctype_xdigit($hex)) {
        return [0, 0, 0];
    }
    return [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];
}

/** Accessible foreground color (#ffffff or #171717) on a given hex background (WCAG 2.1 luminance). */
function stackless_theme_contrast_color(string $hex): string
{
    [$r, $g, $b] = stackless_theme_hex_to_rgb($hex);
    $linear = static function (int $channel): float {
        $c = $channel / 255;
        return $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
    };
    $lum = 0.2126 * $linear($r) + 0.7152 * $linear($g) + 0.0722 * $linear($b);
    $on_white = (1.0 + 0.05) / ($lum + 0.05);
    $on_dark = ($lum + 0.05) / (0.0086 + 0.05);
    return $on_white >= $on_dark ? '#ffffff' : '#171717';
}

/** Mixes two hex colors; $weight is the share of $a (0-1). */
function stackless_theme_mix_hex(string $a, string $b, float $weight): string
{
    [$r1, $g1, $b1] = stackless_theme_hex_to_rgb($a);
    [$r2, $g2, $b2] = stackless_theme_hex_to_rgb($b);
    $mix = static function (int $x, int $y) use ($weight): int {
        return (int) round($x * $weight + $y * (1 - $weight));
    };
    return sprintf('#%02x%02x%02x', $mix($r1, $r2), $mix($g1, $g2), $mix($b1, $b2));
}

/** The font stack chosen for 'body' or 'heading', or ''. */
function stackless_theme_design_font(string $where): string
{
    $choice = stackless_theme_sanitize_font_choice(get_theme_mod('stackless_font_' . $where, ''));
    if ($choice === 'custom') {
        return stackless_theme_sanitize_font_stack(get_theme_mod('stackless_font_' . $where . '_custom', ''));
    }
    if (strpos($choice, 'font-') === 0 && stackless_theme_design_bundled_font($where) === '') {
        return '';
    }
    return $choice === '' ? '' : stackless_theme_font_stacks()[$choice][1];
}

/** Custom properties that differ from base.css, as [property => value]. */
function stackless_theme_design_vars(): array
{
    $vars = [];
    foreach (stackless_theme_design_colors() as $key => [, $property, $default]) {
        $color = stackless_theme_design_color($key);
        if ($color !== '' && strtolower($color) !== $default) {
            $vars[$property] = $color;
        }
    }
    if (isset($vars['--st-primary'])) {
        $primary = $vars['--st-primary'];
        $hover = stackless_theme_mix_hex($primary, '#000000', .85);
        $vars['--st-primary-hover'] = $hover;
        $vars['--st-primary-light'] = stackless_theme_mix_hex($primary, '#ffffff', .1);
        $vars['--st-primary-text'] = stackless_theme_mix_hex($primary, '#000000', .65);
        $vars['--st-on-primary'] = stackless_theme_contrast_color($primary);
        $vars['--st-on-primary-hover'] = stackless_theme_contrast_color($hover);
        [$r, $g, $b] = stackless_theme_hex_to_rgb($primary);
        $vars['--st-ring'] = sprintf('0 0 0 3px rgba(%d, %d, %d, .25)', $r, $g, $b);
    }
    if (isset($vars['--st-surface'])) {
        $vars['--st-surface-muted'] = stackless_theme_mix_hex($vars['--st-surface'], '#000000', .965);
    }
    foreach (stackless_theme_design_widths() as $key => [, , $default]) {
        $width = absint(get_theme_mod('stackless_width_' . $key, 0));
        if ($width > 0 && $width !== $default) {
            $vars['--st-' . $key] = $width . 'px';
        }
    }
    $body = stackless_theme_design_font('body');
    if ($body !== '') {
        $vars['--st-font'] = $body;
    }
    $heading = stackless_theme_design_font('heading');
    if ($heading !== '') {
        $vars['--st-font-heading'] = $heading;
    }
    $heading_font = stackless_theme_design_bundled_font('heading');
    $tuning = $heading_font !== '' ? (stackless_theme_bundled_fonts()[$heading_font]['heading'] ?? []) : [];
    if (isset($tuning['weight'])) {
        $vars['--st-heading-weight'] = (string) (int) $tuning['weight'];
    }
    if (isset($tuning['tracking'])) {
        $vars['--st-heading-tracking'] = preg_replace('/[^0-9.em-]/', '', (string) $tuning['tracking']);
    }
    if (stackless_theme_sanitize_heading_case(get_theme_mod('stackless_heading_case', 'none')) === 'uppercase') {
        $vars['--st-heading-transform'] = 'uppercase';
    }
    // The type settings win over the heading font's own weight and spacing.
    $vars = stackless_theme_type_vars() + stackless_theme_layout_vars() + $vars;
    return (array) apply_filters('stackless_theme_design_vars', $vars);
}

/**
 * Custom properties the Customizer preview redraws live, without reloading, as the color and font
 * settings change (assets/js/customize-preview.js). In the preview they print on their own.
 */
function stackless_theme_design_live_properties(): array
{
    $properties = ['--st-primary-hover', '--st-primary-light', '--st-primary-text', '--st-on-primary', '--st-on-primary-hover', '--st-ring', '--st-surface-muted', '--st-font', '--st-font-heading', '--st-heading-weight', '--st-heading-tracking', '--st-heading-transform', '--st-h1', '--st-h2', '--st-h3', '--st-h4', '--st-h5', '--st-h6', '--st-post-title', '--st-font-mono'];
    foreach (stackless_theme_type_weights() as [$property]) {
        $properties[] = $property;
    }
    foreach (stackless_theme_layout_settings() as [$property]) {
        $properties[] = $property;
    }
    foreach (array_merge(stackless_theme_layout_corners(), stackless_theme_layout_shadows()) as [, $set]) {
        $properties = array_merge($properties, array_keys($set));
    }
    $properties[] = '--st-content';
    $properties[] = '--st-wide';
    foreach (stackless_theme_type_settings() as [$property]) {
        $properties[] = $property;
    }
    foreach (stackless_theme_design_colors() as [, $property]) {
        $properties[] = $property;
    }
    return $properties;
}

/** A :root rule for [property => value], or '' when there is nothing to set. */
function stackless_theme_design_root_css(array $vars, string $selector = ':root'): string
{
    if (!$vars) {
        return '';
    }
    $css = $selector . '{';
    foreach ($vars as $property => $value) {
        $css .= $property . ':' . $value . ';';
    }
    return $css . '}';
}

/**
 * Splits the Layout properties (spacing, sidebars, corners, shadows) from the rest. They print as
 * :root:root, so a choice made in Layout wins over a starter site's or plugin's own :root tokens.
 *
 * @return array{0: array, 1: array} [other properties, layout properties]
 */
function stackless_theme_design_split_layout(array $vars): array
{
    $keys = [];
    foreach (stackless_theme_layout_settings() as [$property]) {
        $keys[$property] = true;
    }
    foreach (array_merge(stackless_theme_layout_corners(), stackless_theme_layout_shadows()) as [, $set]) {
        $keys += array_fill_keys(array_keys($set), true);
    }
    return [array_diff_key($vars, $keys), array_intersect_key($vars, $keys)];
}

/** The design overrides as CSS, or '' when nothing is customized. */
function stackless_theme_design_css(): string
{
    $vars = stackless_theme_design_vars();
    if (is_customize_preview()) {
        // The font faces and live properties print in stackless-theme-live-design instead.
        $css = stackless_theme_design_root_css(array_diff_key($vars, array_flip(stackless_theme_design_live_properties())));
    } else {
        [$vars, $layout] = stackless_theme_design_split_layout($vars);
        $css = stackless_theme_font_face_css() . stackless_theme_design_root_css($vars) . stackless_theme_design_root_css($layout, ':root:root');
    }
    $logo = stackless_theme_sanitize_logo_width(get_theme_mod('stackless_logo_width', 0));
    if ($logo > 0) {
        // Two classes, so the rule beats layout.css's `.custom-logo{width:auto}`, which prints after
        // this inline CSS. Without it an SVG logo that has only a viewBox collapses to 0px.
        $css .= '.custom-logo-link .custom-logo{width:min(' . $logo . 'px,60vw);max-height:none;height:auto}';
    }
    if (!is_customize_preview()) {
        // In the preview it prints with the live properties, which customize-preview.js redraws.
        $css .= stackless_theme_link_underline_css(stackless_theme_sanitize_link_underline(get_theme_mod('stackless_type_link_underline', 'always')));
    }
    $css = (string) apply_filters('stackless_theme_design_css', $css);
    // Strip anything that could close the style element; values are sanitized above.
    return str_replace(['<', '>'], '', $css);
}

/** Links in post and page text underlined only on hover and keyboard focus, or '' for always. */
function stackless_theme_link_underline_css(string $mode): string
{
    if ($mode !== 'hover') {
        return '';
    }
    $link = ':where(.entry-content) a:where(:not(.wp-element-button, .wp-block-button__link, .button))';
    return $link . '{text-decoration-line:none}' . $link . ':is(:hover, :focus-visible){text-decoration-line:underline}';
}

add_action('wp_enqueue_scripts', 'stackless_theme_design_inline_css', 21);
function stackless_theme_design_inline_css(): void
{
    $css = stackless_theme_design_css();
    if ($css !== '') {
        wp_add_inline_style('stackless-theme-base', $css);
    }
    if (is_customize_preview()) {
        // Redrawn by customize-preview.js; holds the live properties and the font faces in use.
        wp_register_style('stackless-theme-live-design', false, ['stackless-theme-base'], STACKLESS_THEME_VERSION);
        wp_enqueue_style('stackless-theme-live-design');
        wp_add_inline_style('stackless-theme-live-design', stackless_theme_design_live_css());
    }
}

/**
 * The live part of the design CSS in the Customizer preview: the font faces in use, the live
 * properties, and the block palette pointed at them so palette colors follow along.
 */
function stackless_theme_design_live_css(): string
{
    [$vars, $layout] = stackless_theme_design_split_layout(array_intersect_key(stackless_theme_design_vars(), array_flip(stackless_theme_design_live_properties())));
    $palette = [];
    foreach (stackless_theme_design_palette_map() as $property => $slug) {
        $palette['--wp--preset--color--' . $slug] = 'var(' . $property . ')';
    }
    $links = stackless_theme_link_underline_css(stackless_theme_sanitize_link_underline(get_theme_mod('stackless_type_link_underline', 'always')));
    return str_replace(['<', '>'], '', stackless_theme_font_face_css() . stackless_theme_design_root_css($vars) . stackless_theme_design_root_css($layout, ':root:root') . stackless_theme_design_root_css($palette) . $links);
}

/** Design properties that set a theme.json palette color: property => palette slug. */
function stackless_theme_design_palette_map(): array
{
    return ['--st-primary' => 'primary', '--st-primary-light' => 'primary-light', '--st-heading' => 'dark', '--st-text' => 'body', '--st-surface-muted' => 'surface'];
}

/** Redraws the colors and fonts in the preview as they change, so those settings skip the reload. */
add_action('customize_preview_init', 'stackless_theme_design_preview_script');
function stackless_theme_design_preview_script(): void
{
    $js = stackless_theme_asset('assets/js/customize-preview.js');
    wp_enqueue_script('stackless-theme-customize-preview', STACKLESS_THEME_URI . '/' . $js, ['customize-preview'], stackless_theme_asset_version($js), ['in_footer' => true]);

    $fonts = [];
    foreach (stackless_theme_bundled_fonts() as $slug => $font) {
        $fonts[$slug] = [
            'name' => $font['name'],
            'use' => $font['use'],
            'faces' => array_merge(...array_map(static function (array $face) use ($slug): array {
                return array_map(static function (array $file) use ($face): array {
                    return [esc_url_raw($file[0]), $face[1], $face[2], $file[1]];
                }, stackless_theme_font_face_files($slug, $face[0]));
            }, $font['faces'])),
            'heading' => $font['heading'] ?? (object) [],
        ];
    }
    $colors = [];
    foreach (stackless_theme_design_colors() as $key => [, $property, $default]) {
        $colors[$key] = [$property, strtolower($default)];
    }
    $data = [
        'colors' => $colors,
        'stacks' => array_map(static function (array $stack): string {
            return $stack[1];
        }, stackless_theme_font_stacks()),
        'fonts' => $fonts,
        'palette' => stackless_theme_design_palette_map(),
        'type' => array_map(static function (array $setting): array {
            return [$setting[0], (float) $setting[1], (float) $setting[2], $setting[4] === null ? null : (float) $setting[4], $setting[5], !empty($setting[8])];
        }, stackless_theme_type_settings()),
        'weights' => array_map(static function (array $weight): array {
            return ['property' => $weight[0], 'allowed' => $weight[1]];
        }, stackless_theme_type_weights()),
        'linkUnderline' => stackless_theme_link_underline_css('hover'),
        'layout' => array_map(static function (array $setting): array {
            return [$setting[0], (float) $setting[1], (float) $setting[2], $setting[4] === null ? null : (float) $setting[4], $setting[5], (string) ($setting[8] ?? '')];
        }, stackless_theme_layout_settings()),
        'widths' => array_map(static function (array $width): array {
            return [(int) $width[0], (int) $width[1], (int) $width[2]];
        }, stackless_theme_design_widths()),
        'layoutProperties' => array_keys(stackless_theme_design_split_layout(array_fill_keys(stackless_theme_design_live_properties(), ''))[1]),
        'corners' => (object) array_map(static function (array $corner): array {
            return $corner[1];
        }, stackless_theme_layout_corners()),
        'shadows' => (object) array_map(static function (array $shadow): array {
            return $shadow[1];
        }, stackless_theme_layout_shadows()),
        'scales' => (object) array_map('stackless_theme_type_scale_vars', array_combine(array_keys(stackless_theme_type_scales()), array_keys(stackless_theme_type_scales()))),
    ];
    wp_add_inline_script('stackless-theme-customize-preview', 'window.stacklessThemePreview = ' . wp_json_encode($data) . ';', 'before');
}

/** Shows the custom stack fields as soon as "Custom stack" is picked, without waiting on the preview. */
add_action('customize_controls_enqueue_scripts', 'stackless_theme_design_controls_script');
function stackless_theme_design_controls_script(): void
{
    $js = stackless_theme_asset('assets/js/customize-controls.js');
    wp_enqueue_script('stackless-theme-customize-controls', STACKLESS_THEME_URI . '/' . $js, ['customize-controls'], stackless_theme_asset_version($js), ['in_footer' => true]);
    $css = stackless_theme_asset('assets/css/customize-controls.css');
    wp_enqueue_style('stackless-theme-customize-controls', STACKLESS_THEME_URI . '/' . $css, ['customize-controls'], stackless_theme_asset_version($css));
    wp_add_inline_style('stackless-theme-customize-controls', stackless_theme_customizer_section_icons_css());
}

/**
 * Section id => icon for the Stackless Theme panel: an icon name in assets/icons/, or the full path
 * to an SVG file (24px, stroke icons such as Tabler's), so a plugin can add icons for its sections.
 */
function stackless_theme_customizer_section_icons(): array
{
    return (array) apply_filters('stackless_theme_customizer_section_icons', [
        'stackless_theme_colors' => 'palette',
        'stackless_theme_typography' => 'typography',
        'stackless_theme_layout' => 'layout',
        'stackless_theme_header' => 'layout-navbar',
        'stackless_theme' => 'layout-grid',
        'stackless_theme_single' => 'article',
        'stackless_theme_store' => 'shopping-bag',
        'stackless_theme_footer' => 'layout-bottombar',
        'stackless_theme_widgets' => 'apps',
        'stackless_theme_code' => 'code',
        'stackless_theme_cpt' => 'files',
        'stackless_theme_performance' => 'gauge',
        'stackless_theme_store_edd' => 'building-store',
        'stackless_theme_store_woo' => 'building-store',
    ]);
}

/**
 * The section icons: each icon's SVG as a mask image, drawn in the title's text color before the
 * title. WordPress 6.7 and later put a button inside the title; older versions do not.
 */
function stackless_theme_customizer_section_icons_css(): string
{
    $css = '';
    $titles = [];
    foreach (stackless_theme_customizer_section_icons() as $section => $icon) {
        $icon = (string) $icon;
        $file = substr($icon, -4) === '.svg' && strpos($icon, '/') !== false
            ? $icon
            : STACKLESS_THEME_DIR . '/assets/icons/' . sanitize_key($icon) . '.svg';
        if (!is_readable($file)) {
            continue;
        }
        $id = '#accordion-section-' . sanitize_html_class((string) $section);
        $svg = trim((string) preg_replace('/\s+/', ' ', (string) file_get_contents($file))); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local theme file.
        $svg = str_replace('stroke="currentColor"', 'stroke="#000"', $svg);
        $css .= $id . '{--stl-icon:url("data:image/svg+xml,' . rawurlencode($svg) . '")}';
        $titles[] = $id . '>.accordion-section-title:not(:has(>.accordion-trigger))';
        $titles[] = $id . '>.accordion-section-title>.accordion-trigger';
    }
    if (!$titles) {
        return '';
    }
    $list = implode(',', $titles);
    return $css . $list . '{display:flex;align-items:center;gap:10px}'
        . str_replace(',', '::before,', $list) . '::before{content:"";flex:none;width:18px;height:18px;background:currentColor;-webkit-mask:var(--stl-icon) center/18px no-repeat;mask:var(--stl-icon) center/18px no-repeat;opacity:.75}';
}

/** The editor gets the same overrides, so blocks preview in the site's colors, fonts and widths. */
add_filter('block_editor_settings_all', 'stackless_theme_design_editor_css');
function stackless_theme_design_editor_css(array $settings): array
{
    $css = stackless_theme_design_css();
    if ($css !== '') {
        $settings['styles'][] = ['css' => $css];
    }
    return $settings;
}

/** Keeps the theme.json palette and layout widths in step with the design settings. */
add_filter('wp_theme_json_data_theme', 'stackless_theme_design_theme_json');
function stackless_theme_design_theme_json($theme_json)
{
    $vars = stackless_theme_design_vars();
    $map = stackless_theme_design_palette_map();
    $data = $theme_json->get_data();
    $palette = $data['settings']['color']['palette']['theme'] ?? $data['settings']['color']['palette'] ?? [];
    $changed = false;
    foreach ($palette as $i => $entry) {
        foreach ($map as $property => $slug) {
            if (($entry['slug'] ?? '') === $slug && isset($vars[$property])) {
                $palette[$i]['color'] = $vars[$property];
                $changed = true;
            }
        }
    }
    $update = ['version' => 3, 'settings' => []];
    if ($changed) {
        $update['settings']['color']['palette'] = $palette;
    }
    if (isset($vars['--st-content'])) {
        $update['settings']['layout']['contentSize'] = $vars['--st-content'];
    }
    if (isset($vars['--st-wide'])) {
        $update['settings']['layout']['wideSize'] = $vars['--st-wide'];
    }
    return $update['settings'] ? $theme_json->update_with($update) : $theme_json;
}

/** The footer line: the saved text with {year} and {site}, else "© year Site". */
function stackless_theme_footer_text(): string
{
    return (string) apply_filters('stackless_theme_footer_text', stackless_theme_footer_text_default());
}

/** The footer line before stackless_theme_footer_text: the saved text, or the copyright and credit. */
function stackless_theme_footer_text_default(): string
{
    $text = stackless_theme_sanitize_footer_text(get_theme_mod('stackless_footer_text', ''));
    if ($text === '') {
        $line = sprintf('&copy; %1$s <a href="%2$s">%3$s</a>', esc_html(wp_date('Y')), esc_url(home_url('/')), esc_html(get_bloginfo('name')));
        // The theme credit rides along with the default line only; custom footer text replaces both.
        if (stackless_theme_option('stackless_footer_credit')) {
            $theme = wp_get_theme(get_template());
            $line .= ' <span class="site-info__sep" aria-hidden="true">&middot;</span> <span class="site-info__credit">' . sprintf(
                /* translators: %s: theme name linked to its home page */
                esc_html(stackless_theme_text('theme_credit', __('Built with %s', 'stackless-theme'))),
                '<a href="' . esc_url((string) $theme->get('ThemeURI')) . '">' . esc_html((string) $theme->get('Name')) . '</a>'
            ) . '</span>';
        }
        return $line;
    }
    return strtr($text, ['{year}' => esc_html(wp_date('Y')), '{site}' => esc_html(get_bloginfo('name'))]);
}

add_action('wp_head', 'stackless_theme_print_header_code', 99);
function stackless_theme_print_header_code(): void
{
    if (get_theme_mod('stackless_view_transitions', false)) {
        echo "<style id=\"stackless-view-transitions\">@media (prefers-reduced-motion: no-preference){@view-transition{navigation:auto}}</style>\n";
    }
    $code = (string) get_theme_mod('stackless_header_code', '');
    if ($code !== '') {
        echo $code . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- saved only by users with unfiltered_html.
    }
}

add_action('wp_footer', 'stackless_theme_print_footer_code', 99);
function stackless_theme_print_footer_code(): void
{
    $code = (string) get_theme_mod('stackless_footer_code', '');
    if ($code !== '') {
        echo $code . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- saved only by users with unfiltered_html.
    }
}

add_action('customize_register', 'stackless_theme_design_customize_register', 15);
function stackless_theme_design_customize_register(WP_Customize_Manager $wp_customize): void
{
    foreach (stackless_theme_design_colors() as $key => [$label, , $default]) {
        $id = 'stackless_color_' . $key;
        $wp_customize->add_setting($id, ['default' => '', 'sanitize_callback' => 'sanitize_hex_color', 'transport' => 'postMessage']);
        $wp_customize->add_control(new WP_Customize_Color_Control($wp_customize, $id, [
            'label' => $label,
            /* translators: %s: default hex color */
            'description' => sprintf(__('Default %s', 'stackless-theme'), $default),
            'section' => 'stackless_theme_colors',
        ]));
    }

    // Layout, in groups like Typography.
    require_once STACKLESS_THEME_DIR . '/inc/customizer-controls.php';
    $layout = 'stackless_theme_layout';
    $layout_group = static function (string $id, int $priority, string $icon, string $label, string $help) use ($wp_customize, $layout): void {
        $wp_customize->add_control(new Stackless_Theme_Heading_Control($wp_customize, 'stackless_group_' . $id, [
            'label' => $label,
            'description' => $help,
            'icon' => $icon,
            'section' => $layout,
            'settings' => [],
            'priority' => $priority,
        ]));
    };
    $layout_group('widths', 10, 'viewport-wide', __('Widths', 'stackless-theme'), __('How wide text and wide content can run.', 'stackless-theme'));
    $labels = [
        'content' => [__('Reading width', 'stackless-theme'), __('The text column of posts and pages. Default 720 px.', 'stackless-theme'), 'article'],
        'wide' => [__('Wide width', 'stackless-theme'), __('Header, footer, grids and wide blocks. Default 1200 px.', 'stackless-theme'), 'layout'],
    ];
    $priority = 11;
    foreach (stackless_theme_design_widths() as $key => [$min, $max, $default]) {
        $id = 'stackless_width_' . $key;
        $wp_customize->add_setting($id, ['default' => '', 'sanitize_callback' => 'stackless_theme_sanitize_width_setting', 'transport' => 'postMessage']);
        $wp_customize->add_control(new Stackless_Theme_Range_Control($wp_customize, $id, [
            'label' => $labels[$key][0] ?? $key,
            'description' => $labels[$key][1] ?? '',
            'icon' => $labels[$key][2] ?? '',
            'section' => $layout,
            'priority' => $priority++,
            'unit' => 'px',
            'start' => (string) $default,
            'empty_zero' => true,
            'input_attrs' => ['min' => $min, 'max' => $max, 'step' => 10, 'placeholder' => (string) $default],
        ]));
    }

    $layout_group('spacing', 20, 'spacing-vertical', __('Spacing', 'stackless-theme'), __('Room around the page content.', 'stackless-theme'));
    $layout_group('sidebars', 30, 'layout-sidebar-right', __('Sidebars', 'stackless-theme'), __('The blog sidebar and the sidebar beside posts.', 'stackless-theme'));
    $layout_order = ['gutter' => 21, 'main_space' => 22, 'sidebar_width' => 31, 'sidebar_space' => 32];
    foreach (stackless_theme_layout_settings() as $key => $setting) {
        [, $min, $max, $step, $default, $unit, $label, $description] = $setting;
        $id = 'stackless_layout_' . $key;
        $wp_customize->add_setting($id, ['default' => '', 'sanitize_callback' => 'stackless_theme_sanitize_layout_value', 'transport' => 'postMessage']);
        $wp_customize->add_control(new Stackless_Theme_Range_Control($wp_customize, $id, [
            'label' => $label,
            'description' => $description,
            'icon' => (string) ($setting[9] ?? ''),
            'section' => $layout,
            'priority' => $layout_order[$key] ?? 39,
            'unit' => $unit,
            'start' => (string) ($setting[10] ?? ($default ?? $min)),
            'input_attrs' => ['min' => $min, 'max' => $max, 'step' => $step, 'placeholder' => $default === null ? __('Default', 'stackless-theme') : stackless_theme_css_number((float) $default)],
        ]));
    }

    $layout_group('shape', 40, 'border-radius', __('Shape', 'stackless-theme'), __('Corners and shadows of cards, buttons, fields and images.', 'stackless-theme'));
    $wp_customize->add_setting('stackless_layout_corners', ['default' => '', 'sanitize_callback' => 'stackless_theme_sanitize_layout_corners', 'transport' => 'postMessage']);
    $wp_customize->add_control(new Stackless_Theme_Choice_Control($wp_customize, 'stackless_layout_corners', [
        'label' => __('Corners', 'stackless-theme'),
        'description' => __('Rounded and Soft also turn tags and badges into pills.', 'stackless-theme'),
        'section' => $layout,
        'priority' => 41,
        'choices' => ['square' => __('Square', 'stackless-theme'), '' => __('Default', 'stackless-theme')] + array_map(static function (array $corner): string {
            return $corner[0];
        }, array_diff_key(stackless_theme_layout_corners(), ['square' => true])),
    ]));
    $wp_customize->add_setting('stackless_layout_shadows', ['default' => '', 'sanitize_callback' => 'stackless_theme_sanitize_layout_shadows', 'transport' => 'postMessage']);
    $wp_customize->add_control(new Stackless_Theme_Choice_Control($wp_customize, 'stackless_layout_shadows', [
        'label' => __('Shadows', 'stackless-theme'),
        'description' => __('Under cards, menus and popovers.', 'stackless-theme'),
        'section' => $layout,
        'priority' => 42,
        'choices' => ['none' => __('None', 'stackless-theme'), '' => __('Default', 'stackless-theme'), 'strong' => __('Deeper', 'stackless-theme')],
    ]));

    $layout_group('motion', 50, 'transition-right', __('Motion', 'stackless-theme'), __('Movement between pages.', 'stackless-theme'));

    // Typography, in four groups. Each control has a priority so the groups keep their order.
    require_once STACKLESS_THEME_DIR . '/inc/customizer-controls.php';
    $typography = 'stackless_theme_typography';
    $group = static function (string $id, int $priority, string $icon, string $label, string $help) use ($wp_customize, $typography): void {
        $wp_customize->add_control(new Stackless_Theme_Heading_Control($wp_customize, 'stackless_group_' . $id, [
            'label' => $label,
            'description' => $help,
            'icon' => $icon,
            'section' => $typography,
            'settings' => [],
            'priority' => $priority,
        ]));
    };
    $range = static function (string $key, int $priority) use ($wp_customize, $typography): void {
        $setting = stackless_theme_type_settings()[$key] ?? null;
        if ($setting === null) {
            return;
        }
        [, $min, $max, $step, $default, $unit, $label, $description] = $setting;
        $id = 'stackless_type_' . $key;
        $wp_customize->add_setting($id, ['default' => '', 'sanitize_callback' => 'stackless_theme_sanitize_type_value', 'transport' => 'postMessage']);
        $wp_customize->add_control(new Stackless_Theme_Range_Control($wp_customize, $id, [
            'label' => $label,
            'description' => $description,
            'section' => $typography,
            'priority' => $priority,
            'unit' => $unit,
            'icon' => (string) ($setting[9] ?? ''),
            'start' => isset($setting[11]) ? (string) $setting[11] : ($default === null ? '0' : stackless_theme_css_number((float) $default)),
            'input_attrs' => ['min' => $min, 'max' => $max, 'step' => $step, 'placeholder' => $default === null ? (($setting[10] ?? '') === 'levels' ? __('All', 'stackless-theme') : __('Font default', 'stackless-theme')) : stackless_theme_css_number((float) $default)],
        ]));
    };

    /* Fonts */
    $group('fonts', 10, 'typography', __('Fonts', 'stackless-theme'), __('System fonts load nothing extra.', 'stackless-theme'));
    $choices = array_map(static function (array $font): string {
        return $font[0];
    }, stackless_theme_font_stacks());
    $fonts = stackless_theme_bundled_fonts();
    $priority = 11;
    foreach (['body' => __('Body font', 'stackless-theme'), 'heading' => __('Heading font', 'stackless-theme')] as $where => $label) {
        $id = 'stackless_font_' . $where;
        $wp_customize->add_setting($id, ['default' => '', 'sanitize_callback' => 'stackless_theme_sanitize_font_choice', 'transport' => 'postMessage']);
        $wp_customize->add_control($id, [
            'label' => $label,
            'description' => $where === 'heading'
                ? __('"Included" fonts ship with the theme and load only when picked. The "headings" ones are bold display faces.', 'stackless-theme')
                : __('"Included" fonts ship with the theme and load only when picked.', 'stackless-theme'),
            'section' => $typography,
            'priority' => $priority++,
            'type' => 'select',
            // Display faces are for headings only.
            'choices' => $where === 'heading' ? $choices : array_filter($choices, static function ($key) use ($fonts): bool {
                return strpos((string) $key, 'font-') !== 0 || ($fonts[substr((string) $key, 5)]['use'] ?? '') === 'both';
            }, ARRAY_FILTER_USE_KEY),
        ]);
        $wp_customize->add_setting($id . '_custom', ['default' => '', 'sanitize_callback' => 'stackless_theme_sanitize_font_stack', 'transport' => 'postMessage']);
        $wp_customize->add_control($id . '_custom', [
            /* translators: %s: Body font or Heading font */
            'label' => sprintf(__('%s: custom stack', 'stackless-theme'), $label),
            'description' => sprintf(
                /* translators: %s: link to the Functionalities plugin on WordPress.org */
                __('Used when "Custom stack" is picked, e.g. Inter, system-ui, sans-serif. Stackless loads no web fonts itself: add them first with the free %s plugin, whose Fonts module adds web fonts to your site.', 'stackless-theme'),
                '<a href="' . esc_url('https://wordpress.org/plugins/functionalities/') . '" target="_blank" rel="noopener">' . esc_html__('Functionalities', 'stackless-theme') . '</a>'
            ),
            'section' => $typography,
            'priority' => $priority++,
            'type' => 'text',
            'active_callback' => static function () use ($id): bool {
                return get_theme_mod($id, '') === 'custom';
            },
        ]);
    }
    $wp_customize->add_setting('stackless_font_mono_custom', ['default' => '', 'sanitize_callback' => 'stackless_theme_sanitize_font_stack', 'transport' => 'postMessage']);
    $wp_customize->add_control('stackless_font_mono_custom', [
        'label' => __('Code font', 'stackless-theme'),
        'description' => __('A font stack for code and preformatted text, e.g. "JetBrains Mono", ui-monospace, monospace. Empty uses the system monospace font.', 'stackless-theme'),
        'section' => $typography,
        'priority' => $priority++,
        'type' => 'text',
        'input_attrs' => ['placeholder' => 'ui-monospace, SFMono-Regular, Menlo, monospace'],
    ]);

    $wp_customize->add_setting('stackless_font_charsets', ['default' => 'latin', 'sanitize_callback' => 'stackless_theme_sanitize_font_charsets']);
    $wp_customize->add_control('stackless_font_charsets', [
        'label' => __('Font character sets', 'stackless-theme'),
        'description' => __('For the included fonts. Latin covers English and most Western European text. Latin Extended adds Central European and Vietnamese letters, more currency signs and symbols; a browser downloads it only on a page that uses those characters.', 'stackless-theme'),
        'section' => $typography,
        'priority' => $priority++,
        'type' => 'radio',
        'choices' => [
            'latin' => __('Latin only (smallest)', 'stackless-theme'),
            'extended' => __('Latin and Latin Extended, loaded when needed', 'stackless-theme'),
        ],
    ]);

    /* Headings */
    $group('headings', 30, 'heading', __('Headings', 'stackless-theme'), __('Settings for all headings first, then any single level.', 'stackless-theme'));
    $wp_customize->add_setting('stackless_type_heading_scale', ['default' => '', 'sanitize_callback' => 'stackless_theme_sanitize_type_scale', 'transport' => 'postMessage']);
    $wp_customize->add_control('stackless_type_heading_scale', [
        'label' => __('Heading sizes', 'stackless-theme'),
        'description' => __('How much larger each heading level is than the next. The largest headings shrink a little on phones.', 'stackless-theme'),
        'section' => $typography,
        'priority' => 31,
        'type' => 'select',
        'choices' => ['' => __('Theme default', 'stackless-theme')] + array_map(static function (array $scale): string {
            return $scale[0];
        }, stackless_theme_type_scales()),
    ]);
    $wp_customize->add_setting('stackless_type_heading_weight', ['default' => '', 'sanitize_callback' => 'stackless_theme_sanitize_heading_weight', 'transport' => 'postMessage']);
    $wp_customize->add_control('stackless_type_heading_weight', [
        'label' => __('Heading weight', 'stackless-theme'),
        'description' => __('Fonts without that weight show the nearest one they have. Without a choice here, h1 is 800 and the other levels 600.', 'stackless-theme'),
        'section' => $typography,
        'priority' => 32,
        'type' => 'select',
        'choices' => [
            '' => __('The font\'s default', 'stackless-theme'),
            '300' => __('300 Light', 'stackless-theme'),
            '400' => __('400 Regular', 'stackless-theme'),
            '500' => __('500 Medium', 'stackless-theme'),
            '600' => __('600 Semibold', 'stackless-theme'),
            '700' => __('700 Bold', 'stackless-theme'),
            '800' => __('800 Extra bold', 'stackless-theme'),
            '900' => __('900 Black', 'stackless-theme'),
        ],
    ]);
    $wp_customize->add_setting('stackless_heading_case', ['default' => 'none', 'sanitize_callback' => 'stackless_theme_sanitize_heading_case', 'transport' => 'postMessage']);
    $wp_customize->add_control(new Stackless_Theme_Choice_Control($wp_customize, 'stackless_heading_case', [
        'label' => __('Heading letter case', 'stackless-theme'),
        'description' => __('Capitals suit the condensed display faces.', 'stackless-theme'),
        'section' => $typography,
        'priority' => 33,
        'choices' => [
            'none' => [__('As written', 'stackless-theme'), 'letter-case'],
            'uppercase' => [__('Capitals', 'stackless-theme'), 'letter-case-upper'],
        ],
    ]));

    /* Body text */
    $group('body', 70, 'text-size', __('Body text', 'stackless-theme'), __('Paragraphs, lists and everything that is not a heading.', 'stackless-theme'));
    $weights = [
        'body_weight' => [__('Text weight', 'stackless-theme'), __('Fonts without that weight show the nearest one they have.', 'stackless-theme'), ['' => __('Default', 'stackless-theme'), '300' => __('Light', 'stackless-theme'), '500' => __('Medium', 'stackless-theme')]],
        'bold_weight' => [__('Bold weight', 'stackless-theme'), __('How heavy bold and strong text is. Default 600.', 'stackless-theme'), ['' => '600', '500' => '500', '700' => '700', '800' => '800']],
    ];

    /* Links */
    $group('links', 90, 'link', __('Links', 'stackless-theme'), __('Links inside post and page text.', 'stackless-theme'));
    $wp_customize->add_setting('stackless_type_link_underline', ['default' => 'always', 'sanitize_callback' => 'stackless_theme_sanitize_link_underline', 'transport' => 'postMessage']);
    $wp_customize->add_control(new Stackless_Theme_Choice_Control($wp_customize, 'stackless_type_link_underline', [
        'label' => __('Link underline', 'stackless-theme'),
        'description' => __('On hover keeps text cleaner. Pick it only when your link color stands out from the text color, so links stay easy to spot.', 'stackless-theme'),
        'section' => $typography,
        'priority' => 91,
        'choices' => [
            'always' => [__('Always', 'stackless-theme'), 'underline'],
            'hover' => [__('On hover', 'stackless-theme'), 'cursor-text'],
        ],
    ]));

    // All headings (34-35), then one heading level at a time (40-64: picker, then size, weight, line
    // height and letter spacing per level), the post title (66), body text (71-76). Settings a filter
    // adds keep their list order at the end of their group.
    $order = ['heading_leading' => 34, 'heading_tracking' => 35, 'post_title_size' => 66, 'body_size' => 71, 'body_leading' => 72, 'body_tracking' => 73, 'paragraph_spacing' => 74, 'body_weight' => 75, 'bold_weight' => 76];
    foreach (range(1, 6) as $n) {
        $base = 41 + ($n - 1) * 4;
        $order += ['h' . $n . '_size' => $base, 'h' . $n . '_weight' => $base + 1, 'h' . $n . '_leading' => $base + 2, 'h' . $n . '_tracking' => $base + 3];
    }
    $wp_customize->add_control(new Stackless_Theme_Level_Control($wp_customize, 'stackless_type_level', [
        'label' => __('Fine-tune one level', 'stackless-theme'),
        'description' => __('Empty fields follow the settings for all headings above. A dot marks levels you have changed.', 'stackless-theme'),
        'section' => $typography,
        'settings' => [],
        'priority' => 40,
    ]));
    $extra = ['headings' => 67, 'levels' => 65, 'body' => 77];
    foreach (stackless_theme_type_settings() as $key => $setting) {
        $where = (string) ($setting[10] ?? 'body');
        $range($key, $order[$key] ?? $extra[$where] ?? 78);
    }
    $wp_customize->add_setting('stackless_type_body_weight_custom', ['default' => '', 'sanitize_callback' => 'stackless_theme_sanitize_custom_weight', 'transport' => 'postMessage']);
    $wp_customize->add_control('stackless_type_body_weight_custom', [
        'label' => __('Custom text weight', 'stackless-theme'),
        'description' => __('Any weight from 100 to 900, such as 380 or 420, for variable fonts like Gatilab Sans and Inter. Overrides Text weight; empty uses it.', 'stackless-theme'),
        'section' => $typography,
        'priority' => 75,
        'type' => 'number',
        'input_attrs' => ['min' => 100, 'max' => 900, 'step' => 10, 'placeholder' => '400'],
    ]);
    $level_weights = ['' => __('All', 'stackless-theme'), '300' => '300', '400' => '400', '500' => '500', '600' => '600', '700' => '700', '800' => '800', '900' => '900'];
    foreach (range(1, 6) as $n) {
        $weights['h' . $n . '_weight'] = [__('Weight', 'stackless-theme'), '', $level_weights];
    }
    foreach ($weights as $key => [$label, $description, $choices]) {
        $id = 'stackless_type_' . $key;
        $wp_customize->add_setting($id, ['default' => '', 'sanitize_callback' => 'stackless_theme_sanitize_type_weight', 'transport' => 'postMessage']);
        $wp_customize->add_control(new Stackless_Theme_Choice_Control($wp_customize, $id, [
            'label' => $label,
            'description' => $description,
            'section' => $typography,
            'priority' => $order[$key] ?? 78,
            'choices' => $choices,
        ]));
    }

    $wp_customize->add_setting('stackless_logo_width', ['default' => 0, 'sanitize_callback' => 'stackless_theme_sanitize_logo_width']);
    $wp_customize->add_control('stackless_logo_width', [
        'label' => __('Logo width (px)', 'stackless-theme'),
        'description' => __('Empty fits the logo to the header height.', 'stackless-theme'),
        'section' => 'title_tagline',
        'type' => 'number',
        'priority' => 9,
        'input_attrs' => ['min' => 0, 'max' => 400, 'step' => 1],
    ]);

    $wp_customize->add_setting('stackless_logo_title', ['default' => false, 'sanitize_callback' => 'rest_sanitize_boolean']);
    $wp_customize->add_control('stackless_logo_title', [
        'label' => __('Show the site title next to the logo', 'stackless-theme'),
        'description' => __('For a logo that is a mark or icon rather than the full name.', 'stackless-theme'),
        'section' => 'title_tagline',
        'type' => 'checkbox',
        'priority' => 9,
    ]);

    $wp_customize->add_setting('stackless_view_transitions', ['default' => false, 'sanitize_callback' => 'rest_sanitize_boolean']);
    $wp_customize->add_control('stackless_view_transitions', [
        'label' => __('Fade between pages', 'stackless-theme'),
        'description' => __('A short cross-fade when moving between pages, in browsers that support it. Skipped for visitors who prefer reduced motion.', 'stackless-theme'),
        'section' => 'stackless_theme_layout',
        'priority' => 51,
        'type' => 'checkbox',
    ]);

    $wp_customize->add_setting('stackless_footer_text', ['default' => '', 'sanitize_callback' => 'stackless_theme_sanitize_footer_text']);
    $wp_customize->add_control('stackless_footer_text', [
        'label' => __('Footer text', 'stackless-theme'),
        'description' => __('Replaces the default "© year Site name · Built with Stackless" line. {year} and {site} are filled in; links, bold and italics are allowed.', 'stackless-theme'),
        'section' => 'stackless_theme_footer',
        'type' => 'textarea',
    ]);
    $wp_customize->add_setting('stackless_footer_credit', ['default' => true, 'sanitize_callback' => 'rest_sanitize_boolean']);
    $wp_customize->add_control('stackless_footer_credit', [
        'label' => __('Theme credit', 'stackless-theme'),
        'description' => __('"Built with Stackless" after the copyright. Only shown with the default footer line.', 'stackless-theme'),
        'section' => 'stackless_theme_footer',
        'type' => 'checkbox',
        'active_callback' => static function (): bool {
            return trim((string) get_theme_mod('stackless_footer_text', '')) === '';
        },
    ]);
    foreach (['header' => __('Code in the page head', 'stackless-theme'), 'footer' => __('Code at the end of the page', 'stackless-theme')] as $where => $label) {
        $id = 'stackless_' . $where . '_code';
        $wp_customize->add_setting($id, ['default' => '', 'capability' => 'unfiltered_html', 'sanitize_callback' => 'stackless_theme_sanitize_code']);
        $wp_customize->add_control($id, [
            'label' => $label,
            'section' => 'stackless_theme_code',
            'type' => 'textarea',
            'input_attrs' => ['class' => 'code', 'spellcheck' => 'false'],
        ]);
    }
}
