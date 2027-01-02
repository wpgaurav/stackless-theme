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
        'primary' => [__('Primary (buttons and accents)', 'stackless-theme'), '--st-primary', '#066fd1'],
        'link' => [__('Links (optional override)', 'stackless-theme'), '--st-link', '#066fd1'],
        'text' => [__('Text', 'stackless-theme'), '--st-text', '#262626'],
        'heading' => [__('Headings', 'stackless-theme'), '--st-heading', '#171717'],
        'muted' => [__('Muted text', 'stackless-theme'), '--st-muted', '#666666'],
        'bg' => [__('Page background', 'stackless-theme'), '--st-bg', '#fafafa'],
        'surface' => [__('Cards and surfaces', 'stackless-theme'), '--st-surface', '#ffffff'],
        'border' => [__('Borders and dividers', 'stackless-theme'), '--st-border', '#e5e5e5'],
        'header_bg' => [__('Header background', 'stackless-theme'), '--st-header-bg', '#ffffff'],
        'footer_bg' => [__('Footer background', 'stackless-theme'), '--st-footer-bg', '#ffffff'],
    ]);
}

/** Curated one-click color palettes in Colors. Clicking one fills the swatches; each stays editable. */
function stackless_theme_color_presets(): array
{
    $clear = [
        'stackless_color_primary' => '',
        'stackless_color_link' => '',
        'stackless_color_text' => '',
        'stackless_color_heading' => '',
        'stackless_color_muted' => '',
        'stackless_color_bg' => '',
        'stackless_color_surface' => '',
        'stackless_color_border' => '',
        'stackless_color_header_bg' => '',
        'stackless_color_footer_bg' => '',
    ];
    return (array) apply_filters('stackless_theme_color_presets', [
        'default' => [
            'label' => __('Stackless Blue', 'stackless-theme'),
            'swatches' => ['#066fd1', '#171717', '#fafafa', '#ffffff'],
            'values' => $clear,
        ],
        'editorial' => [
            'label' => __('Editorial Ink', 'stackless-theme'),
            'swatches' => ['#111827', '#1d4ed8', '#f9f9f7', '#ffffff'],
            'values' => array_merge($clear, [
                'stackless_color_primary' => '#111827',
                'stackless_color_link' => '#1d4ed8',
                'stackless_color_text' => '#1f2937',
                'stackless_color_heading' => '#0f172a',
                'stackless_color_bg' => '#f9f9f7',
                'stackless_color_border' => '#e5e4df',
            ]),
        ],
        'paper' => [
            'label' => __('Warm Paper', 'stackless-theme'),
            'swatches' => ['#b45309', '#292524', '#faf6f0', '#fffdf9'],
            'values' => array_merge($clear, [
                'stackless_color_primary' => '#b45309',
                'stackless_color_text' => '#292524',
                'stackless_color_heading' => '#1c1917',
                'stackless_color_muted' => '#706963',
                'stackless_color_bg' => '#faf6f0',
                'stackless_color_surface' => '#fffdf9',
                'stackless_color_border' => '#e7e0d5',
            ]),
        ],
        'forest' => [
            'label' => __('Forest', 'stackless-theme'),
            'swatches' => ['#15803d', '#14532d', '#f6f8f6', '#ffffff'],
            'values' => array_merge($clear, [
                'stackless_color_primary' => '#15803d',
                'stackless_color_heading' => '#112217',
                'stackless_color_bg' => '#f6f8f6',
                'stackless_color_border' => '#dde5de',
            ]),
        ],
        'terracotta' => [
            'label' => __('Terracotta', 'stackless-theme'),
            'swatches' => ['#c2410c', '#1f1a17', '#fbf9f7', '#ffffff'],
            'values' => array_merge($clear, [
                'stackless_color_primary' => '#c2410c',
                'stackless_color_heading' => '#1f1a17',
                'stackless_color_bg' => '#fbf9f7',
                'stackless_color_border' => '#ebe4de',
            ]),
        ],
        'monochrome' => [
            'label' => __('Monochrome', 'stackless-theme'),
            'swatches' => ['#171717', '#404040', '#ffffff', '#f5f5f5'],
            'values' => array_merge($clear, [
                'stackless_color_primary' => '#171717',
                'stackless_color_bg' => '#ffffff',
                'stackless_color_surface' => '#f8f8f8',
                'stackless_color_border' => '#e2e2e2',
            ]),
        ],
        'navy' => [
            'label' => __('Harbor Navy', 'stackless-theme'),
            'swatches' => ['#1e3a8a', '#0f172a', '#ffffff', '#f5f8fc'],
            'values' => array_merge($clear, [
                'stackless_color_primary' => '#1e3a8a',
                'stackless_color_link' => '#1d4ed8',
                'stackless_color_text' => '#1e293b',
                'stackless_color_heading' => '#0f172a',
                'stackless_color_muted' => '#5b6b82',
                'stackless_color_bg' => '#ffffff',
                'stackless_color_surface' => '#f5f8fc',
                'stackless_color_border' => '#dce4f0',
                'stackless_color_header_bg' => '#ffffff',
                'stackless_color_footer_bg' => '#f0f4fa',
            ]),
        ],
        'ocean' => [
            'label' => __('Ocean Teal', 'stackless-theme'),
            'swatches' => ['#0f766e', '#0f1f21', '#f4f9f9', '#ffffff'],
            'values' => array_merge($clear, [
                'stackless_color_primary' => '#0f766e',
                'stackless_color_text' => '#1e2d2f',
                'stackless_color_heading' => '#0f1f21',
                'stackless_color_muted' => '#526b6e',
                'stackless_color_bg' => '#f4f9f9',
                'stackless_color_surface' => '#ffffff',
                'stackless_color_border' => '#d8e7e7',
                'stackless_color_footer_bg' => '#ebf3f3',
            ]),
        ],
        'indigo' => [
            'label' => __('Royal Indigo', 'stackless-theme'),
            'swatches' => ['#4338ca', '#111026', '#f7f7fc', '#ffffff'],
            'values' => array_merge($clear, [
                'stackless_color_primary' => '#4338ca',
                'stackless_color_text' => '#1f1e36',
                'stackless_color_heading' => '#111026',
                'stackless_color_muted' => '#5c5b78',
                'stackless_color_bg' => '#f7f7fc',
                'stackless_color_surface' => '#ffffff',
                'stackless_color_border' => '#e0e1f2',
                'stackless_color_footer_bg' => '#f0f0fa',
            ]),
        ],
        'crimson' => [
            'label' => __('Journal Crimson', 'stackless-theme'),
            'swatches' => ['#b91c1c', '#141414', '#fcfbfa', '#f5f2ed'],
            'values' => array_merge($clear, [
                'stackless_color_primary' => '#b91c1c',
                'stackless_color_link' => '#991b1b',
                'stackless_color_text' => '#262626',
                'stackless_color_heading' => '#141414',
                'stackless_color_muted' => '#66615d',
                'stackless_color_bg' => '#fcfbfa',
                'stackless_color_surface' => '#ffffff',
                'stackless_color_border' => '#e6e0da',
                'stackless_color_footer_bg' => '#f5f2ed',
            ]),
        ],
        'rose' => [
            'label' => __('Rose Editorial', 'stackless-theme'),
            'swatches' => ['#be185d', '#1c1014', '#fdf8fa', '#ffffff'],
            'values' => array_merge($clear, [
                'stackless_color_primary' => '#be185d',
                'stackless_color_link' => '#9d174d',
                'stackless_color_text' => '#2b1d22',
                'stackless_color_heading' => '#1c1014',
                'stackless_color_muted' => '#6e5760',
                'stackless_color_bg' => '#fdf8fa',
                'stackless_color_surface' => '#ffffff',
                'stackless_color_border' => '#eedce3',
                'stackless_color_footer_bg' => '#f8eff3',
            ]),
        ],
        'plum' => [
            'label' => __('Plum Berry', 'stackless-theme'),
            'swatches' => ['#7e22ce', '#16101f', '#faf8fd', '#ffffff'],
            'values' => array_merge($clear, [
                'stackless_color_primary' => '#7e22ce',
                'stackless_color_link' => '#6b21a8',
                'stackless_color_text' => '#251d2e',
                'stackless_color_heading' => '#16101f',
                'stackless_color_muted' => '#675a75',
                'stackless_color_bg' => '#faf8fd',
                'stackless_color_surface' => '#ffffff',
                'stackless_color_border' => '#e7dff2',
                'stackless_color_footer_bg' => '#f3eef9',
            ]),
        ],
        'olive' => [
            'label' => __('Olive Studio', 'stackless-theme'),
            'swatches' => ['#4d5d2b', '#171a12', '#f7f7f2', '#efefe7'],
            'values' => array_merge($clear, [
                'stackless_color_primary' => '#4d5d2b',
                'stackless_color_link' => '#3f4d22',
                'stackless_color_text' => '#26291f',
                'stackless_color_heading' => '#171a12',
                'stackless_color_muted' => '#5d6352',
                'stackless_color_bg' => '#f7f7f2',
                'stackless_color_surface' => '#ffffff',
                'stackless_color_border' => '#dfe1d5',
                'stackless_color_footer_bg' => '#efefe7',
            ]),
        ],
        'espresso' => [
            'label' => __('Espresso', 'stackless-theme'),
            'swatches' => ['#5c3a21', '#1a120c', '#faf7f2', '#f2ebe1'],
            'values' => array_merge($clear, [
                'stackless_color_primary' => '#5c3a21',
                'stackless_color_link' => '#7c4a21',
                'stackless_color_text' => '#2a2019',
                'stackless_color_heading' => '#1a120c',
                'stackless_color_muted' => '#6b5e54',
                'stackless_color_bg' => '#faf7f2',
                'stackless_color_surface' => '#fffdf9',
                'stackless_color_border' => '#e5dcd0',
                'stackless_color_header_bg' => '#fffdf9',
                'stackless_color_footer_bg' => '#f2ebe1',
            ]),
        ],
        'slate' => [
            'label' => __('Nordic Slate', 'stackless-theme'),
            'swatches' => ['#334155', '#0369a1', '#f1f5f9', '#ffffff'],
            'values' => array_merge($clear, [
                'stackless_color_primary' => '#334155',
                'stackless_color_link' => '#0369a1',
                'stackless_color_text' => '#1e293b',
                'stackless_color_heading' => '#0f172a',
                'stackless_color_muted' => '#59677a',
                'stackless_color_bg' => '#f1f5f9',
                'stackless_color_surface' => '#ffffff',
                'stackless_color_border' => '#cbd5e1',
                'stackless_color_header_bg' => '#ffffff',
                'stackless_color_footer_bg' => '#e8eef5',
            ]),
        ],
        'brass' => [
            'label' => __('Charcoal & Brass', 'stackless-theme'),
            'swatches' => ['#1c1917', '#92400e', '#faf9f6', '#f3f0e8'],
            'values' => array_merge($clear, [
                'stackless_color_primary' => '#1c1917',
                'stackless_color_link' => '#92400e',
                'stackless_color_text' => '#292524',
                'stackless_color_heading' => '#141210',
                'stackless_color_muted' => '#66605a',
                'stackless_color_bg' => '#faf9f6',
                'stackless_color_surface' => '#ffffff',
                'stackless_color_border' => '#e6e2d8',
                'stackless_color_footer_bg' => '#f3f0e8',
            ]),
        ],
    ]);
}

/** Curated one-click font pairings using the theme's bundled fonts and system stack. */
function stackless_theme_font_presets(): array
{
    return (array) apply_filters('stackless_theme_font_presets', [
        'system' => [
            'label' => __('System Default', 'stackless-theme'),
            'meta' => __('Zero font requests', 'stackless-theme'),
            'sample' => 'Aa',
            'values' => ['stackless_font_body' => '', 'stackless_font_heading' => '', 'stackless_heading_case' => 'none'],
        ],
        'editorial' => [
            'label' => __('Editorial', 'stackless-theme'),
            'meta' => __('Newsreader + Inter', 'stackless-theme'),
            'sample' => 'Aa',
            'values' => ['stackless_font_body' => 'font-inter', 'stackless_font_heading' => 'font-newsreader', 'stackless_heading_case' => 'none'],
        ],
        'tech' => [
            'label' => __('Clean Tech', 'stackless-theme'),
            'meta' => __('Geist + Geist', 'stackless-theme'),
            'sample' => 'Aa',
            'values' => ['stackless_font_body' => 'font-geist', 'stackless_font_heading' => 'font-geist', 'stackless_heading_case' => 'none'],
        ],
        'studio' => [
            'label' => __('Studio Sans', 'stackless-theme'),
            'meta' => __('Gatilab Sans', 'stackless-theme'),
            'sample' => 'Aa',
            'values' => ['stackless_font_body' => 'font-gatilab-sans', 'stackless_font_heading' => 'font-gatilab-sans', 'stackless_heading_case' => 'none'],
        ],
        'display' => [
            'label' => __('Bold Display', 'stackless-theme'),
            'meta' => __('Oswald + Inter', 'stackless-theme'),
            'sample' => 'AA',
            'values' => ['stackless_font_body' => 'font-inter', 'stackless_font_heading' => 'font-oswald', 'stackless_heading_case' => 'uppercase'],
        ],
        'classic' => [
            'label' => __('Classic Journal', 'stackless-theme'),
            'meta' => __('Geist Serif + Intern', 'stackless-theme'),
            'sample' => 'Aa',
            'values' => ['stackless_font_body' => 'font-intern', 'stackless_font_heading' => 'font-geist-serif', 'stackless_heading_case' => 'none'],
        ],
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
    return (string) apply_filters('stackless_theme_font_face_css', $css);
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
 *   group (optional: 'body' or 'headings'), slider start (optional),
 * ]. An empty value keeps the default and prints nothing. The text, heading and post title sizes
 * work together: see stackless_theme_type_size_vars().
 */
function stackless_theme_type_settings(): array
{
    $size = __('Empty follows the text size. Phones get a smaller size by themselves.', 'stackless-theme');
    return (array) apply_filters('stackless_theme_type_settings', [
        'body_size' => ['--st-text-base', 14, 22, 1, 16, 'px', __('Text size', 'stackless-theme'), __('The one size to set: posts and pages use it, headings keep their proportion to it, and phones get smaller sizes by themselves. Empty keeps 18 px in posts, 17 px on pages and 16 px elsewhere.', 'stackless-theme'), true, 'text-size', 'body', '18'],
        'body_leading' => ['--st-leading', 1.3, 2, .05, 1.6, '', __('Line height', 'stackless-theme'), __('Space between lines, as a multiple of the text size. Empty keeps 1.75 in posts, 1.7 on pages and 1.6 elsewhere.', 'stackless-theme'), false, 'line-height', 'body'],
        'body_tracking' => ['--st-tracking', -.02, .08, .005, 0, 'em', __('Letter spacing', 'stackless-theme'), __('Default 0. Small steps: 0.01 is already visible.', 'stackless-theme'), false, 'letter-spacing', 'body'],
        'paragraph_spacing' => ['--st-paragraph-space', .5, 2.5, .05, 1.25, 'em', __('Paragraph spacing', 'stackless-theme'), __('Space after paragraphs, lists, quotes and tables, as a multiple of the text size. Default 1.25.', 'stackless-theme'), false, 'spacing-vertical', 'body'],
        'h1_size' => ['--st-h1', 24, 80, 1, 40, 'px', __('Size', 'stackless-theme'), $size, true, 'text-size', 'levels'],
        'h2_size' => ['--st-h2', 20, 60, 1, 28, 'px', __('Size', 'stackless-theme'), $size, true, 'text-size', 'levels'],
        'h3_size' => ['--st-h3', 16, 44, 1, 20, 'px', __('Size', 'stackless-theme'), $size, true, 'text-size', 'levels'],
        'h4_size' => ['--st-h4', 14, 36, 1, 19, 'px', __('Size', 'stackless-theme'), $size, true, 'text-size', 'levels'],
        'h5_size' => ['--st-h5', 12, 30, 1, 16, 'px', __('Size', 'stackless-theme'), $size, true, 'text-size', 'levels'],
        'h6_size' => ['--st-h6', 11, 24, 1, 14, 'px', __('Size', 'stackless-theme'), $size, true, 'text-size', 'levels'],
        'post_title_size' => ['--st-post-title', 24, 96, 1, 48, 'px', __('Post title size', 'stackless-theme'), __('The title at the top of a single post.', 'stackless-theme') . ' ' . $size, true, 'article', 'headings'],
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
    return stackless_theme_fluid_between($px <= 16 ? $px : max(16, $px * .75), $px);
}

/** A clamp() that grows in a straight line from $min px on a 390px phone to $max px on a 1280px screen. In rem, so it follows the browser's own text size. */
function stackless_theme_fluid_between(float $min, float $max): string
{
    // Four decimals: a whole px is then exact in rem (19px is 1.1875rem).
    $rem = static function (float $value): string {
        return stackless_theme_css_number($value / 16, 4) . 'rem';
    };
    if ($max - $min < .05) {
        return $rem($max);
    }
    $slope = ($max - $min) / (1280 - 390);
    return 'clamp(' . $rem($min) . ', ' . $rem($min - $slope * 390) . ' + ' . stackless_theme_css_number($slope * 100) . 'vw, ' . $rem($max) . ')';
}

/** The post text size the theme's own heading sizes are drawn for, in px. */
const STACKLESS_THEME_TYPE_TEXT = 18;

/**
 * The sizes that follow the text size: type setting => [custom property, px beside 18px text].
 * post_standfirst has no setting of its own.
 */
function stackless_theme_type_levels(): array
{
    return [
        'post_title_size' => ['--st-post-title', 48],
        'h1_size' => ['--st-h1', 40],
        'h2_size' => ['--st-h2', 28],
        'h3_size' => ['--st-h3', 20],
        'h4_size' => ['--st-h4', 19],
        'h5_size' => ['--st-h5', 16],
        'h6_size' => ['--st-h6', 14],
        'post_standfirst' => ['--st-standfirst', 19],
    ];
}

/** The levels a heading scale sets, and the power of its ratio each one is: h4 is one step above 16px. */
const STACKLESS_THEME_TYPE_STEPS = ['h4_size' => 1, 'h3_size' => 2, 'h2_size' => 3, 'h1_size' => 4, 'post_title_size' => 5];

/**
 * What a size becomes on a phone beside text of $text px. Text above 16px moves halfway back to
 * 16px. A heading shrinks more the larger it is than the text, so levels draw closer together on a
 * narrow screen but never trade places.
 */
function stackless_theme_type_phone_size(float $px, float $text): float
{
    $phone_text = $text > 16 ? 16 + ($text - 16) / 2 : $text;
    return min($px, $phone_text * ($px / $text) ** .7);
}

/** A saved px size, clamped to its setting's range, or null when it is empty. */
function stackless_theme_type_saved_size(string $key): ?float
{
    $range = stackless_theme_type_settings()[$key] ?? null;
    $value = (string) get_theme_mod('stackless_type_' . $key, '');
    if ($range === null || $value === '' || !is_numeric($value)) {
        return null;
    }
    return max((float) $range[1], min((float) $range[2], (float) $value));
}

/**
 * Every text and heading size from one input. The text size sets posts and pages, and each heading
 * keeps its proportion to it (the theme's own, or the chosen heading scale's). A size typed for one
 * level wins for that level. Each is the desktop size; stackless_theme_type_phone_size() works out
 * the phone size. Nothing is returned for a size no setting touches.
 */
function stackless_theme_type_size_vars(): array
{
    $vars = [];
    $typed = stackless_theme_type_saved_size('body_size');
    $text = $typed ?? (float) STACKLESS_THEME_TYPE_TEXT;
    if ($typed !== null) {
        $size = stackless_theme_fluid_between(stackless_theme_type_phone_size($text, $text), $text);
        $vars['--st-text-base'] = $size;
        $vars['--st-content-size'] = $size;
    }
    $ratio = (float) (stackless_theme_type_scales()[stackless_theme_sanitize_type_scale(get_theme_mod('stackless_type_heading_scale', ''))][1] ?? 0);
    foreach (stackless_theme_type_levels() as $key => [$property, $px]) {
        $step = $ratio > 0 ? (STACKLESS_THEME_TYPE_STEPS[$key] ?? 0) : 0;
        $size = stackless_theme_type_saved_size($key);
        if ($size === null) {
            if ($typed === null && $step === 0) {
                continue;
            }
            $size = max(12, ($step > 0 ? 16 * $ratio ** $step : $px) * $text / STACKLESS_THEME_TYPE_TEXT);
        }
        $vars[$property] = stackless_theme_fluid_between(stackless_theme_type_phone_size($size, $text), $size);
    }
    return $vars;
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

/** Button and form control height: '' (default 44px), 'compact' (40px) or 'tall' (48px). */
function stackless_theme_control_heights(): array
{
    return [
        'compact' => [__('Compact', 'stackless-theme'), '2.5rem'],
        '' => [__('Default', 'stackless-theme'), '2.75rem'],
        'tall' => [__('Tall', 'stackless-theme'), '3rem'],
    ];
}

function stackless_theme_sanitize_control_height($value): string
{
    return in_array((string) $value, ['compact', 'tall'], true) ? (string) $value : '';
}

/** Spacing density for utility classes and grids: 'compact', '' (default) or 'roomy'. */
function stackless_theme_layout_densities(): array
{
    return (array) apply_filters('stackless_theme_layout_densities', [
        'compact' => [__('Compact', 'stackless-theme'), ['--st-space-single' => '1.375rem', '--st-grid-gap' => '1.25rem']],
        'roomy' => [__('Roomy', 'stackless-theme'), ['--st-space-single' => '2.25rem', '--st-grid-gap' => '2rem']],
    ]);
}

function stackless_theme_sanitize_layout_density($value): string
{
    return isset(stackless_theme_layout_densities()[(string) $value]) ? (string) $value : '';
}

/** Border styles under Shape: 'none' (borderless), '' (default hairline) or 'strong' (defined). */
function stackless_theme_layout_borders(): array
{
    return (array) apply_filters('stackless_theme_layout_borders', [
        'none' => [__('Borderless', 'stackless-theme'), ['--st-border' => 'transparent']],
        'strong' => [__('Defined', 'stackless-theme'), ['--st-border' => 'var(--st-border-strong)']],
    ]);
}

function stackless_theme_sanitize_layout_borders($value): string
{
    return isset(stackless_theme_layout_borders()[(string) $value]) ? (string) $value : '';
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

/** A number for CSS: at most $decimals decimals, no trailing zeros. */
function stackless_theme_css_number(float $value, int $decimals = 3): string
{
    return rtrim(rtrim(number_format($value, $decimals, '.', ''), '0'), '.');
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
    $vars = stackless_theme_type_size_vars();
    $sized = ['body_size' => true] + stackless_theme_type_levels();
    foreach (stackless_theme_type_settings() as $key => $setting) {
        if (isset($sized[$key])) {
            continue;
        }
        [$property, $min, $max, , $default, $unit] = $setting;
        $value = (string) get_theme_mod('stackless_type_' . $key, '');
        if ($value === '' || !is_numeric($value)) {
            continue;
        }
        $value = max((float) $min, min((float) $max, (float) $value));
        if ($key === 'body_leading') {
            // Posts and pages have a roomier default of their own, so any choice has to reach them.
            $vars['--st-content-leading'] = stackless_theme_css_number($value);
        }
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
    if ($custom !== '') {
        if ($custom === '400') {
            unset($vars['--st-body-weight']);
        } else {
            $vars['--st-body-weight'] = $custom;
        }
    }
    $mono = stackless_theme_sanitize_font_stack(get_theme_mod('stackless_font_mono_custom', ''));
    if ($mono !== '') {
        $vars['--st-font-mono'] = $mono;
    }
    $weight = stackless_theme_sanitize_heading_weight(get_theme_mod('stackless_type_heading_weight', ''));
    if ($weight !== '') {
        $vars['--st-heading-weight'] = $weight;
    }
    $control_h = stackless_theme_sanitize_control_height(get_theme_mod('stackless_type_control_height', ''));
    if ($control_h !== '' && isset(stackless_theme_control_heights()[$control_h][1])) {
        $vars['--st-control-h'] = stackless_theme_control_heights()[$control_h][1];
    }
    if (stackless_theme_sanitize_heading_case(get_theme_mod('stackless_type_button_case', 'none')) === 'uppercase') {
        $vars['--st-button-transform'] = 'uppercase';
    }
    return $vars;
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
    $density = stackless_theme_sanitize_layout_density(get_theme_mod('stackless_layout_density', ''));
    if ($density !== '') {
        $vars += stackless_theme_layout_densities()[$density][1];
    }
    $borders = stackless_theme_sanitize_layout_borders(get_theme_mod('stackless_layout_borders', ''));
    if ($borders !== '') {
        $vars += stackless_theme_layout_borders()[$borders][1];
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
    if (isset($vars['--st-link'])) {
        $vars['--st-link-hover'] = stackless_theme_mix_hex($vars['--st-link'], '#000000', .85);
    }
    if (isset($vars['--st-border'])) {
        $vars['--st-border-strong'] = stackless_theme_mix_hex($vars['--st-border'], '#000000', .92);
    }
    if (isset($vars['--st-surface'])) {
        $vars['--st-surface-muted'] = stackless_theme_mix_hex($vars['--st-surface'], '#000000', .965);
    }
    $header_h = absint(get_theme_mod('stackless_header_height', 0));
    if ($header_h >= 48 && $header_h <= 96 && $header_h !== 64) {
        $vars['--st-header-bar-h'] = $header_h . 'px';
        $vars['--st-header-height'] = 'calc(' . $header_h . 'px + 1px)';
    }
    $nav_size = absint(get_theme_mod('stackless_header_nav_size', 0));
    if ($nav_size >= 13 && $nav_size <= 18 && $nav_size !== 15) {
        $vars['--st-nav-size'] = $nav_size . 'px';
    }
    if (stackless_theme_sanitize_heading_case(get_theme_mod('stackless_header_nav_case', 'none')) === 'uppercase') {
        $vars['--st-nav-transform'] = 'uppercase';
    }
    $rail_w = absint(get_theme_mod('stackless_header_rail_width', 0));
    if ($rail_w >= 240 && $rail_w <= 320 && $rail_w !== 280) {
        $vars['--st-rail'] = $rail_w . 'px';
    }
    $card_ratio = (string) get_theme_mod('stackless_archive_image_ratio', '');
    if (in_array($card_ratio, ['16/9', '4/3', '3/2', '1/1', 'auto'], true)) {
        $vars['--st-card-ratio'] = $card_ratio;
    }
    $single_ratio = (string) get_theme_mod('stackless_single_image_ratio', '');
    if (in_array($single_ratio, ['16/9', '21/9', '4/3', '3/2'], true)) {
        $vars['--st-single-media-ratio'] = $single_ratio;
    }
    $related_cols = absint(get_theme_mod('stackless_related_columns', 0));
    if (in_array($related_cols, [2, 4], true)) {
        $vars['--st-related-cols'] = (string) $related_cols;
    }
    $prod_ratio = (string) get_theme_mod('stackless_store_card_ratio', '');
    if (in_array($prod_ratio, ['1/1', '4/3', '3/4', '16/10'], true)) {
        $vars['--st-product-card-ratio'] = $prod_ratio;
    }
    $prod_fit = (string) get_theme_mod('stackless_store_card_fit', '');
    if (in_array($prod_fit, ['cover', 'contain'], true)) {
        $vars['--st-product-card-fit'] = $prod_fit;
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
    $properties = ['--st-primary-hover', '--st-primary-light', '--st-primary-text', '--st-on-primary', '--st-on-primary-hover', '--st-ring', '--st-link-hover', '--st-border-strong', '--st-surface-muted', '--st-font', '--st-font-heading', '--st-heading-weight', '--st-heading-tracking', '--st-heading-transform', '--st-control-h', '--st-button-transform', '--st-header-bar-h', '--st-header-height', '--st-nav-size', '--st-nav-transform', '--st-rail', '--st-card-ratio', '--st-single-media-ratio', '--st-related-cols', '--st-product-card-ratio', '--st-product-card-fit', '--st-h1', '--st-h2', '--st-h3', '--st-h4', '--st-h5', '--st-h6', '--st-post-title', '--st-standfirst', '--st-content-size', '--st-content-leading', '--st-font-mono'];
    foreach (stackless_theme_type_weights() as [$property]) {
        $properties[] = $property;
    }
    foreach (stackless_theme_layout_settings() as [$property]) {
        $properties[] = $property;
    }
    foreach (array_merge(stackless_theme_layout_corners(), stackless_theme_layout_shadows(), stackless_theme_layout_densities(), stackless_theme_layout_borders()) as [, $set]) {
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
    $sets = array_merge(stackless_theme_layout_corners(), stackless_theme_layout_shadows(), stackless_theme_layout_densities());
    if (stackless_theme_sanitize_layout_borders(get_theme_mod('stackless_layout_borders', '')) !== '') {
        $sets = array_merge($sets, stackless_theme_layout_borders());
    }
    foreach ($sets as [, $set]) {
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
    if ($logo > 0 && !is_customize_preview()) {
        // Two classes, so the rule beats layout.css's `.custom-logo{width:auto}`, which prints after
        // this inline CSS. Without it an SVG logo that has only a viewBox collapses to 0px.
        $css .= '.custom-logo-link .custom-logo{width:min(' . $logo . 'px,60vw);max-height:none;height:auto}';
    }
    if (!is_customize_preview()) {
        // In the preview these print with the live properties, which customize-preview.js redraws.
        $css .= stackless_theme_link_underline_css(stackless_theme_sanitize_link_underline(get_theme_mod('stackless_type_link_underline', 'always')));
        $css .= stackless_theme_extra_design_rules();
    }
    $css = (string) apply_filters('stackless_theme_design_css', $css);
    // Strip anything that could close the style element; values are sanitized above.
    return str_replace(['<', '>'], '', $css);
}

/**
 * The design CSS in two parts: [every @font-face rule in it, the rest]. The rules print in the page
 * head beside the font preloads (stackless_theme_font_faces) and never go into a compiled file: a
 * CDN or plugin that changes file URLs in the HTML then changes both alike. With the rule in a
 * stylesheet it cannot see, the browser would download the font twice, once from each address.
 * Covers the rules Stackless Theme Pro and child themes add through stackless_theme_design_css.
 *
 * @return array{0: string, 1: string}
 */
function stackless_theme_design_css_parts(): array
{
    $css = stackless_theme_design_css();
    $faces = '';
    $rest = preg_replace_callback('/@font-face\s*\{[^{}]*\}/i', static function (array $m) use (&$faces): string {
        $faces .= $m[0];
        return '';
    }, $css);
    return $rest === null ? ['', $css] : [$faces, trim($rest)];
}

/** Prints the font rules straight after the preloads. The Customizer preview draws its own. */
add_action('wp_head', 'stackless_theme_font_faces', 3);
function stackless_theme_font_faces(): void
{
    if (is_customize_preview() || !wp_style_is('stackless-theme-base', 'enqueued')) {
        return;
    }
    [$faces] = stackless_theme_design_css_parts();
    if ($faces !== '') {
        echo '<style id="stackless-theme-font-faces">' . $faces . "</style>\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- stackless_theme_design_css() strips < and >.
    }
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
    $css = is_customize_preview() ? stackless_theme_design_css() : stackless_theme_design_css_parts()[1];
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

/** Extra CSS rules driven by Typography / Colors / Button toggles, printed only when enabled. */
function stackless_theme_extra_design_rules(): string
{
    $css = '';
    if (get_theme_mod('stackless_type_quote_heading_font', false)) {
        $css .= ':where(.entry-content blockquote, .post-standfirst, .entry-standfirst){font-family:var(--st-font-heading,inherit)}';
    }
    if (stackless_theme_sanitize_heading_case(get_theme_mod('stackless_type_button_case', 'none')) === 'uppercase') {
        $css .= ':where(.button, button[type="submit"], .wp-element-button, .wp-block-button__link){text-transform:uppercase;letter-spacing:.04em}';
    }
    $prod_ratio = (string) get_theme_mod('stackless_store_card_ratio', '');
    if (in_array($prod_ratio, ['1/1', '4/3', '3/4', '16/10'], true)) {
        $css .= 'body.stackless-theme :is(.fct-product-card-image-wrap, .fct-product-card-image-wrap img, img.fct-product-card-image, .st-download-card__media, .st-download-card__media img, .woocommerce ul.products li.product a img.attachment-woocommerce_thumbnail), body.stackless-theme.woocommerce ul.products li.product a img.attachment-woocommerce_thumbnail{aspect-ratio:' . $prod_ratio . '}';
    }
    $prod_fit = (string) get_theme_mod('stackless_store_card_fit', '');
    if (in_array($prod_fit, ['cover', 'contain'], true)) {
        $css .= 'body.stackless-theme :is(.fct-product-card-image-wrap img, img.fct-product-card-image, .st-download-card__media img, .woocommerce ul.products li.product a img.attachment-woocommerce_thumbnail), body.stackless-theme.woocommerce ul.products li.product a img.attachment-woocommerce_thumbnail{object-fit:' . $prod_fit . '}';
    }
    return $css;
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
    $logo = stackless_theme_sanitize_logo_width(get_theme_mod('stackless_logo_width', 0));
    $logo_css = $logo > 0 ? '.custom-logo-link .custom-logo{width:min(' . $logo . 'px,60vw);max-height:none;height:auto}' : '';
    return str_replace(['<', '>'], '', stackless_theme_font_face_css() . stackless_theme_design_root_css($vars) . stackless_theme_design_root_css($layout, ':root:root') . stackless_theme_design_root_css($palette) . $links . $logo_css . stackless_theme_extra_design_rules());
}

/** Design properties that set a theme.json palette color: property => palette slug. */
function stackless_theme_design_palette_map(): array
{
    return ['--st-primary' => 'primary', '--st-primary-light' => 'primary-light', '--st-heading' => 'dark', '--st-text' => 'body', '--st-surface-muted' => 'surface'];
}

/** The one-input type scale for the Customizer's scripts (assets/js/type-scale.js), with what it needs to know. */
add_action('customize_controls_enqueue_scripts', 'stackless_theme_type_scale_script', 9);
add_action('customize_preview_init', 'stackless_theme_type_scale_script', 9);
function stackless_theme_type_scale_script(): void
{
    $ranges = [];
    foreach (stackless_theme_type_settings() as $key => $setting) {
        if ($key === 'body_size' || isset(stackless_theme_type_levels()[$key])) {
            $ranges[$key] = [(float) $setting[1], (float) $setting[2]];
        }
    }
    $js = stackless_theme_asset('assets/js/type-scale.js');
    wp_register_script('stackless-theme-type-scale', STACKLESS_THEME_URI . '/' . $js, [], stackless_theme_asset_version($js), ['in_footer' => true]);
    wp_add_inline_script('stackless-theme-type-scale', 'window.stacklessThemeTypeScale = ' . wp_json_encode([
        'text' => STACKLESS_THEME_TYPE_TEXT,
        'levels' => stackless_theme_type_levels(),
        'steps' => STACKLESS_THEME_TYPE_STEPS,
        'ranges' => (object) $ranges,
        'ratios' => (object) array_map(static function (array $scale): float {
            return (float) $scale[1];
        }, stackless_theme_type_scales()),
        /* translators: %s: a text size in px */
        'phoneText' => __('%s px on phones', 'stackless-theme'),
    ]) . ';', 'before');
}

/** Redraws the colors and fonts in the preview as they change, so those settings skip the reload. */
add_action('customize_preview_init', 'stackless_theme_design_preview_script');
function stackless_theme_design_preview_script(): void
{
    $js = stackless_theme_asset('assets/js/customize-preview.js');
    wp_enqueue_script('stackless-theme-customize-preview', STACKLESS_THEME_URI . '/' . $js, ['customize-preview', 'stackless-theme-type-scale'], stackless_theme_asset_version($js), ['in_footer' => true]);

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
        'densities' => (object) array_map(static function (array $density): array {
            return $density[1];
        }, stackless_theme_layout_densities()),
        'borders' => (object) array_map(static function (array $border): array {
            return $border[1];
        }, stackless_theme_layout_borders()),
        'controlHeights' => (object) array_map(static function (array $h): string {
            return $h[1];
        }, stackless_theme_control_heights()),
    ];
    wp_add_inline_script('stackless-theme-customize-preview', 'window.stacklessThemePreview = ' . wp_json_encode($data) . ';', 'before');
}

/** Shows the custom stack fields as soon as "Custom stack" is picked, without waiting on the preview. */
add_action('customize_controls_enqueue_scripts', 'stackless_theme_design_controls_script');
function stackless_theme_design_controls_script(): void
{
    $js = stackless_theme_asset('assets/js/customize-controls.js');
    wp_enqueue_script('stackless-theme-customize-controls', STACKLESS_THEME_URI . '/' . $js, ['customize-controls', 'stackless-theme-type-scale'], stackless_theme_asset_version($js), ['in_footer' => true]);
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
    require_once STACKLESS_THEME_DIR . '/inc/customizer-controls.php';
    $tools_url = function_exists('stackless_theme_tools_url') ? stackless_theme_tools_url() : '';

    /* Colors, grouped with one-click palettes and live WCAG contrast check. */
    $colors_section = 'stackless_theme_colors';
    $color_group = static function (string $id, int $priority, string $icon, string $label, string $help) use ($wp_customize, $colors_section): void {
        $wp_customize->add_control(new Stackless_Theme_Heading_Control($wp_customize, 'stackless_group_color_' . $id, [
            'label' => $label,
            'description' => $help,
            'icon' => $icon,
            'section' => $colors_section,
            'settings' => [],
            'priority' => $priority,
        ]));
    };
    $color_group('presets', 5, 'sparkles', __('Color palettes', 'stackless-theme'), __('One-click starting points. Every swatch below stays editable.', 'stackless-theme'));
    $wp_customize->add_control(new Stackless_Theme_Presets_Control($wp_customize, 'stackless_color_presets', [
        'label' => __('Quick palettes', 'stackless-theme'),
        'mode' => 'colors',
        'presets' => stackless_theme_color_presets(),
        'section' => $colors_section,
        'settings' => [],
        'priority' => 6,
    ]));
    $color_group('brand', 10, 'palette', __('Brand and text', 'stackless-theme'), __('Primary accents, prose links and body ink.', 'stackless-theme'));
    $color_group('surfaces', 30, 'contrast', __('Surfaces and borders', 'stackless-theme'), __('Page canvas, cards and hairline dividers.', 'stackless-theme'));
    $color_group('chrome', 50, 'layout-navbar', __('Header and footer', 'stackless-theme'), __('Optional surface overrides independent of cards.', 'stackless-theme'));

    $color_order = [
        'primary' => 11,
        'link' => 12,
        'text' => 13,
        'heading' => 14,
        'muted' => 15,
        'bg' => 31,
        'surface' => 32,
        'border' => 33,
        'header_bg' => 51,
        'footer_bg' => 52,
    ];
    $color_reset_ids = [];
    foreach (stackless_theme_design_colors() as $key => [$label, , $default]) {
        $id = 'stackless_color_' . $key;
        $color_reset_ids[] = $id;
        $wp_customize->add_setting($id, ['default' => '', 'sanitize_callback' => 'sanitize_hex_color', 'transport' => 'postMessage']);
        $wp_customize->add_control(new WP_Customize_Color_Control($wp_customize, $id, [
            'label' => $label,
            /* translators: %s: default hex color */
            'description' => sprintf(__('Default %s', 'stackless-theme'), $default),
            'section' => $colors_section,
            'priority' => $color_order[$key] ?? 60,
        ]));
    }
    $wp_customize->add_control(new Stackless_Theme_Section_Tools_Control($wp_customize, 'stackless_colors_tools', [
        'label' => __('Reset colors', 'stackless-theme'),
        'section' => $colors_section,
        'settings' => [],
        'priority' => 90,
        'show_contrast' => true,
        'reset_ids' => $color_reset_ids,
        'tools_url' => $tools_url,
    ]));

    // Layout, in groups like Typography.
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
    $layout_reset_ids = ['stackless_layout_corners', 'stackless_layout_shadows', 'stackless_layout_borders', 'stackless_layout_density'];
    foreach (stackless_theme_design_widths() as $key => [$min, $max, $default]) {
        $id = 'stackless_width_' . $key;
        $layout_reset_ids[] = $id;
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

    $layout_group('spacing', 20, 'spacing-vertical', __('Spacing', 'stackless-theme'), __('Room around the page content and inside grids.', 'stackless-theme'));
    $layout_group('sidebars', 30, 'layout-sidebar-right', __('Sidebars and pages', 'stackless-theme'), __('The blog sidebar, post sidebar and default static page layout.', 'stackless-theme'));
    $layout_order = ['gutter' => 21, 'main_space' => 22, 'sidebar_width' => 31, 'sidebar_space' => 32];
    foreach (stackless_theme_layout_settings() as $key => $setting) {
        [, $min, $max, $step, $default, $unit, $label, $description] = $setting;
        $id = 'stackless_layout_' . $key;
        $layout_reset_ids[] = $id;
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
    $wp_customize->add_setting('stackless_layout_density', ['default' => '', 'sanitize_callback' => 'stackless_theme_sanitize_layout_density', 'transport' => 'postMessage']);
    $wp_customize->add_control(new Stackless_Theme_Choice_Control($wp_customize, 'stackless_layout_density', [
        'label' => __('Grid and utility spacing', 'stackless-theme'),
        'description' => __('Scales spacing and grid gaps across utility classes and Stackless Blocks.', 'stackless-theme'),
        'section' => $layout,
        'priority' => 23,
        'choices' => ['compact' => __('Compact', 'stackless-theme'), '' => __('Default', 'stackless-theme'), 'roomy' => __('Roomy', 'stackless-theme')],
    ]));
    $wp_customize->add_setting('stackless_page_layout', ['default' => 'centered', 'sanitize_callback' => 'stackless_theme_sanitize_single_layout']);
    $wp_customize->add_control(new Stackless_Theme_Choice_Control($wp_customize, 'stackless_page_layout', [
        'label' => __('Default static page layout', 'stackless-theme'),
        'description' => __('Pages using the default template. Individual pages can still override this in their Layout panel.', 'stackless-theme'),
        'section' => $layout,
        'priority' => 33,
        'choices' => [
            'centered' => __('Centered', 'stackless-theme'),
            'sidebar-right' => __('Sidebar right', 'stackless-theme'),
            'sidebar-left' => __('Sidebar left', 'stackless-theme'),
        ],
    ]));

    $layout_group('shape', 40, 'border-radius', __('Shape', 'stackless-theme'), __('Corners, shadows and borders of cards, buttons, fields and images.', 'stackless-theme'));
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
    $wp_customize->add_setting('stackless_layout_borders', ['default' => '', 'sanitize_callback' => 'stackless_theme_sanitize_layout_borders', 'transport' => 'postMessage']);
    $wp_customize->add_control(new Stackless_Theme_Choice_Control($wp_customize, 'stackless_layout_borders', [
        'label' => __('Borders', 'stackless-theme'),
        'description' => __('Hairline borders on cards, dividers and panels.', 'stackless-theme'),
        'section' => $layout,
        'priority' => 43,
        'choices' => ['none' => __('Borderless', 'stackless-theme'), '' => __('Hairline', 'stackless-theme'), 'strong' => __('Defined', 'stackless-theme')],
    ]));

    $layout_group('motion', 50, 'transition-right', __('Motion', 'stackless-theme'), __('Movement between pages.', 'stackless-theme'));
    $wp_customize->add_control(new Stackless_Theme_Section_Tools_Control($wp_customize, 'stackless_layout_tools', [
        'label' => __('Reset layout', 'stackless-theme'),
        'section' => $layout,
        'settings' => [],
        'priority' => 90,
        'reset_ids' => $layout_reset_ids,
        'tools_url' => $tools_url,
    ]));

    // Typography, in five groups. Each control has a priority so the groups keep their order.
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
    $type_reset_ids = [
        'stackless_font_body', 'stackless_font_body_custom', 'stackless_font_heading', 'stackless_font_heading_custom',
        'stackless_font_mono_custom', 'stackless_type_heading_scale', 'stackless_type_heading_weight',
        'stackless_type_body_weight_custom', 'stackless_type_control_height',
    ];
    $range = static function (string $key, int $priority) use ($wp_customize, $typography, &$type_reset_ids): void {
        $setting = stackless_theme_type_settings()[$key] ?? null;
        if ($setting === null) {
            return;
        }
        [, $min, $max, $step, $default, $unit, $label, $description] = $setting;
        $id = 'stackless_type_' . $key;
        $type_reset_ids[] = $id;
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

    /* Font pairings */
    $group('font_presets', 5, 'sparkles', __('Font pairings', 'stackless-theme'), __('Quick combinations from the bundled fonts.', 'stackless-theme'));
    $wp_customize->add_control(new Stackless_Theme_Presets_Control($wp_customize, 'stackless_font_presets', [
        'label' => __('Quick pairings', 'stackless-theme'),
        'mode' => 'fonts',
        'presets' => stackless_theme_font_presets(),
        'section' => $typography,
        'settings' => [],
        'priority' => 6,
    ]));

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
    $wp_customize->add_control(new Stackless_Theme_Choice_Control($wp_customize, 'stackless_font_charsets', [
        'label' => __('Font character sets', 'stackless-theme'),
        'description' => __('For included fonts. Latin Extended downloads only on pages that use those characters.', 'stackless-theme'),
        'section' => $typography,
        'priority' => $priority++,
        'choices' => [
            'latin' => __('Latin only', 'stackless-theme'),
            'extended' => __('Latin Extended', 'stackless-theme'),
        ],
    ]));

    /* Headings */
    $group('headings', 30, 'heading', __('Headings', 'stackless-theme'), __('Settings for all headings first, then any single level.', 'stackless-theme'));
    $wp_customize->add_setting('stackless_type_heading_scale', ['default' => '', 'sanitize_callback' => 'stackless_theme_sanitize_type_scale', 'transport' => 'postMessage']);
    $wp_customize->add_control('stackless_type_heading_scale', [
        'label' => __('Heading sizes', 'stackless-theme'),
        'description' => __('How much larger each heading level is than the next. Sizes follow the text size, and phones get smaller ones by themselves.', 'stackless-theme'),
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
    $wp_customize->add_setting('stackless_type_quote_heading_font', ['default' => false, 'sanitize_callback' => 'rest_sanitize_boolean', 'transport' => 'postMessage']);
    $wp_customize->add_control('stackless_type_quote_heading_font', [
        'label' => __('Use heading font for blockquotes and standfirsts', 'stackless-theme'),
        'description' => __('Pairs well when your heading font is a serif such as Newsreader or Geist Serif.', 'stackless-theme'),
        'section' => $typography,
        'priority' => 79,
        'type' => 'checkbox',
    ]);

    /* Links and buttons */
    $group('links', 90, 'link', __('Links and buttons', 'stackless-theme'), __('Links in prose and button/form control sizing.', 'stackless-theme'));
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
    $wp_customize->add_setting('stackless_type_control_height', ['default' => '', 'sanitize_callback' => 'stackless_theme_sanitize_control_height', 'transport' => 'postMessage']);
    $wp_customize->add_control(new Stackless_Theme_Choice_Control($wp_customize, 'stackless_type_control_height', [
        'label' => __('Button and input height', 'stackless-theme'),
        'description' => __('Default 44 px meets touch-target guidelines.', 'stackless-theme'),
        'section' => $typography,
        'priority' => 92,
        'choices' => ['compact' => __('Compact (40 px)', 'stackless-theme'), '' => __('Default (44 px)', 'stackless-theme'), 'tall' => __('Tall (48 px)', 'stackless-theme')],
    ]));
    $wp_customize->add_setting('stackless_type_button_case', ['default' => 'none', 'sanitize_callback' => 'stackless_theme_sanitize_heading_case', 'transport' => 'postMessage']);
    $wp_customize->add_control(new Stackless_Theme_Choice_Control($wp_customize, 'stackless_type_button_case', [
        'label' => __('Button letter case', 'stackless-theme'),
        'section' => $typography,
        'priority' => 93,
        'choices' => [
            'none' => [__('As written', 'stackless-theme'), 'letter-case'],
            'uppercase' => [__('Capitals', 'stackless-theme'), 'letter-case-upper'],
        ],
    ]));

    // All headings (34-35), then one heading level at a time (40-64: picker, then size, weight, line
    // height and letter spacing per level), the post title (66), body text (71-76). Settings a filter
    // adds keep their list order at the end of their group.
    $order = ['heading_leading' => 34, 'heading_tracking' => 35, 'post_title_size' => 66, 'body_size' => 71, 'body_leading' => 72, 'body_tracking' => 73, 'paragraph_spacing' => 74, 'body_weight' => 75, 'bold_weight' => 77];
    foreach (range(1, 6) as $n) {
        $base = 41 + ($n - 1) * 4;
        $order += ['h' . $n . '_size' => $base, 'h' . $n . '_weight' => $base + 1, 'h' . $n . '_leading' => $base + 2, 'h' . $n . '_tracking' => $base + 3];
    }
    $wp_customize->add_control(new Stackless_Theme_Level_Control($wp_customize, 'stackless_type_level', [
        'label' => __('Fine-tune one level', 'stackless-theme'),
        'description' => __('Empty fields follow the text size and the settings for all headings above. A dot marks levels you have changed.', 'stackless-theme'),
        'section' => $typography,
        'settings' => [],
        'priority' => 40,
    ]));
    $extra = ['headings' => 67, 'levels' => 65, 'body' => 78];
    foreach (stackless_theme_type_settings() as $key => $setting) {
        $where = (string) ($setting[10] ?? 'body');
        $range($key, $order[$key] ?? $extra[$where] ?? 78);
    }
    $wp_customize->add_setting('stackless_type_body_weight_custom', ['default' => '', 'sanitize_callback' => 'stackless_theme_sanitize_custom_weight', 'transport' => 'postMessage']);
    $wp_customize->add_control(new Stackless_Theme_Range_Control($wp_customize, 'stackless_type_body_weight_custom', [
        'label' => __('Custom text weight', 'stackless-theme'),
        'description' => __('Any weight from 100 to 900, such as 380 or 420, for variable fonts like Gatilab Sans and Inter. Overrides Text weight.', 'stackless-theme'),
        'section' => $typography,
        'priority' => 76,
        'start' => '400',
        'input_attrs' => ['min' => 100, 'max' => 900, 'step' => 10, 'placeholder' => '400'],
    ]));
    $level_weights = ['' => __('All', 'stackless-theme'), '300' => '300', '400' => '400', '500' => '500', '600' => '600', '700' => '700', '800' => '800', '900' => '900'];
    foreach (range(1, 6) as $n) {
        $weights['h' . $n . '_weight'] = [__('Weight', 'stackless-theme'), '', $level_weights];
    }
    foreach ($weights as $key => [$label, $description, $choices]) {
        $id = 'stackless_type_' . $key;
        $type_reset_ids[] = $id;
        $wp_customize->add_setting($id, ['default' => '', 'sanitize_callback' => 'stackless_theme_sanitize_type_weight', 'transport' => 'postMessage']);
        $wp_customize->add_control(new Stackless_Theme_Choice_Control($wp_customize, $id, [
            'label' => $label,
            'description' => $description,
            'section' => $typography,
            'priority' => $order[$key] ?? 78,
            'choices' => $choices,
        ]));
    }
    $wp_customize->add_control(new Stackless_Theme_Section_Tools_Control($wp_customize, 'stackless_typography_tools', [
        'label' => __('Reset typography', 'stackless-theme'),
        'section' => $typography,
        'settings' => [],
        'priority' => 100,
        'reset_ids' => $type_reset_ids,
        'tools_url' => $tools_url,
    ]));

    /* Site identity: live-preview logo width slider. */
    $wp_customize->add_setting('stackless_logo_width', ['default' => 0, 'sanitize_callback' => 'stackless_theme_sanitize_logo_width', 'transport' => 'postMessage']);
    $wp_customize->add_control(new Stackless_Theme_Range_Control($wp_customize, 'stackless_logo_width', [
        'label' => __('Logo width', 'stackless-theme'),
        'description' => __('Empty fits the logo to the header height.', 'stackless-theme'),
        'section' => 'title_tagline',
        'priority' => 9,
        'unit' => 'px',
        'start' => '140',
        'empty_zero' => true,
        'input_attrs' => ['min' => 40, 'max' => 400, 'step' => 2, 'placeholder' => __('Auto', 'stackless-theme')],
    ]));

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

    /* Footer */
    $footer = 'stackless_theme_footer';
    $wp_customize->add_setting('stackless_footer_layout', ['default' => 'split', 'sanitize_callback' => 'stackless_theme_sanitize_footer_layout', 'transport' => 'postMessage']);
    $wp_customize->add_control(new Stackless_Theme_Choice_Control($wp_customize, 'stackless_footer_layout', [
        'label' => __('Footer bar alignment', 'stackless-theme'),
        'section' => $footer,
        'priority' => 10,
        'choices' => [
            'split' => __('Split', 'stackless-theme'),
            'centered' => __('Centered', 'stackless-theme'),
        ],
    ]));
    $wp_customize->add_setting('stackless_footer_tone', ['default' => 'surface', 'sanitize_callback' => 'stackless_theme_sanitize_footer_tone', 'transport' => 'postMessage']);
    $wp_customize->add_control(new Stackless_Theme_Choice_Control($wp_customize, 'stackless_footer_tone', [
        'label' => __('Footer style', 'stackless-theme'),
        'description' => __('Dark uses an inverted dark footer surface on light sites.', 'stackless-theme'),
        'section' => $footer,
        'priority' => 11,
        'choices' => [
            'surface' => [__('Surface', 'stackless-theme'), 'sun'],
            'dark' => [__('Dark', 'stackless-theme'), 'moon'],
        ],
    ]));
    $wp_customize->add_setting('stackless_footer_text', ['default' => '', 'sanitize_callback' => 'stackless_theme_sanitize_footer_text', 'transport' => 'postMessage']);
    $wp_customize->add_control('stackless_footer_text', [
        'label' => __('Footer text', 'stackless-theme'),
        'description' => __('Replaces the default "© year Site name · Built with Stackless" line. {year} and {site} are filled in; links, bold and italics are allowed.', 'stackless-theme'),
        'section' => $footer,
        'priority' => 20,
        'type' => 'textarea',
    ]);
    $wp_customize->add_setting('stackless_footer_credit', ['default' => true, 'sanitize_callback' => 'rest_sanitize_boolean', 'transport' => 'postMessage']);
    $wp_customize->add_control('stackless_footer_credit', [
        'label' => __('Theme credit', 'stackless-theme'),
        'description' => __('"Built with Stackless" after the copyright. Only shown with the default footer line.', 'stackless-theme'),
        'section' => $footer,
        'priority' => 21,
        'type' => 'checkbox',
        'active_callback' => static function (): bool {
            return trim((string) get_theme_mod('stackless_footer_text', '')) === '';
        },
    ]);
    if (isset($wp_customize->selective_refresh)) {
        $wp_customize->selective_refresh->add_partial('stackless_footer_info', [
            'selector' => '.site-info',
            'settings' => ['stackless_footer_text', 'stackless_footer_credit'],
            'render_callback' => 'stackless_theme_footer_text',
            'fallback_refresh' => true,
        ]);
    }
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

function stackless_theme_sanitize_footer_layout($value): string
{
    return $value === 'centered' ? 'centered' : 'split';
}

function stackless_theme_sanitize_footer_tone($value): string
{
    return $value === 'dark' ? 'dark' : 'surface';
}
