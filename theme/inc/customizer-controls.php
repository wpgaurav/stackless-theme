<?php
/**
 * Customizer controls for the Stackless panel: a group heading with an icon, a slider paired with a
 * number field and a reset button, and a segmented choice of radio buttons. Loaded from the
 * customize_register callback, where WP_Customize_Control exists. Styles live in
 * assets/css/customize-controls.css, behavior in assets/js/customize-controls.js.
 *
 * @package Stackless_Theme
 */

defined('ABSPATH') || exit;

if (!class_exists('WP_Customize_Control') || class_exists('Stackless_Theme_Heading_Control')) {
    return;
}

/** A group heading inside a section: an icon, a title and a line of help. It holds no setting. */
class Stackless_Theme_Heading_Control extends WP_Customize_Control
{
    public $type = 'stackless-heading';

    /** @var string Icon name in assets/icons/. */
    public $icon = '';

    public function render_content(): void
    {
        ?>
        <div class="stl-group">
            <?php if ($this->icon !== '') : ?>
                <span class="stl-group__icon"><?php stackless_theme_the_icon($this->icon, 18); ?></span>
            <?php endif; ?>
            <span class="stl-group__text">
                <span class="stl-group__title"><?php echo esc_html($this->label); ?></span>
                <?php if ($this->description !== '') : ?>
                    <span class="stl-group__help"><?php echo esc_html($this->description); ?></span>
                <?php endif; ?>
            </span>
        </div>
        <?php
    }
}

/**
 * A number setting as a slider and a number field kept in step, with the unit beside it and a
 * button that empties the setting so the theme default applies again. The number field holds the
 * setting; the slider is a second way to change it.
 */
class Stackless_Theme_Range_Control extends WP_Customize_Control
{
    public $type = 'stackless-range';

    /** @var string Unit shown after the field (px, em), or ''. */
    public $unit = '';

    /** @var string Value the slider shows while the setting is empty (the theme default). */
    public $start = '';

    /** @var string Icon name in assets/icons/, shown before the label. */
    public $icon = '';

    /** @var bool Whether 0 means "not set" (settings saved as 0 before they had an empty default). */
    public $empty_zero = false;

    public function render_content(): void
    {
        $id = '_customize-input-' . $this->id;
        $value = (string) $this->value();
        if ($this->empty_zero && $value === '0') {
            $value = '';
        }
        $attrs = $this->input_attrs;
        $start = $value !== '' ? $value : ($this->start !== '' ? $this->start : (string) ($attrs['min'] ?? 0));
        ?>
        <div class="stl-range<?php echo $value === '' ? ' is-default' : ''; ?>">
            <div class="stl-range__head">
                <label class="customize-control-title" for="<?php echo esc_attr($id); ?>">
                    <?php if ($this->icon !== '') : ?>
                        <span class="stl-range__icon"><?php stackless_theme_the_icon($this->icon, 16); ?></span>
                    <?php endif; ?>
                    <?php echo esc_html($this->label); ?>
                </label>
                <button type="button" class="stl-reset" title="<?php esc_attr_e('Use the default', 'stackless-theme'); ?>">
                    <?php stackless_theme_the_icon('arrow-back-up', 14); ?>
                    <span class="screen-reader-text">
                        <?php
                        /* translators: %s: setting name */
                        echo esc_html(sprintf(__('Reset %s to the default', 'stackless-theme'), $this->label));
                        ?>
                    </span>
                </button>
            </div>
            <div class="stl-range__row">
                <input type="range" class="stl-range__slider" tabindex="-1" aria-hidden="true"<?php echo $this->empty_zero ? ' data-empty-zero="1"' : ''; ?> data-start="<?php echo esc_attr($this->start !== '' ? $this->start : (string) ($attrs['min'] ?? 0)); ?>"
                    min="<?php echo esc_attr((string) ($attrs['min'] ?? 0)); ?>"
                    max="<?php echo esc_attr((string) ($attrs['max'] ?? 100)); ?>"
                    step="<?php echo esc_attr((string) ($attrs['step'] ?? 1)); ?>"
                    value="<?php echo esc_attr($start); ?>">
                <span class="stl-range__field">
                    <input type="number" id="<?php echo esc_attr($id); ?>" class="stl-range__number" <?php $this->input_attrs(); ?> value="<?php echo esc_attr($value); ?>" <?php $this->link(); ?><?php echo $this->description !== '' ? ' aria-describedby="' . esc_attr($id) . '-description"' : ''; ?>>
                    <?php if ($this->unit !== '') : ?>
                        <span class="stl-range__unit" aria-hidden="true"><?php echo esc_html($this->unit); ?></span>
                    <?php endif; ?>
                </span>
            </div>
            <?php if ($this->description !== '') : ?>
                <span id="<?php echo esc_attr($id); ?>-description" class="description customize-control-description"><?php echo esc_html($this->description); ?></span>
            <?php endif; ?>
        </div>
        <?php
    }
}

/**
 * A short list of choices as a row of segmented buttons. Each is a real radio input, so keyboard and
 * screen reader use match a radio group. Choices: value => label, or value => [label, icon].
 */
class Stackless_Theme_Choice_Control extends WP_Customize_Control
{
    public $type = 'stackless-choice';

    public function render_content(): void
    {
        if (!$this->choices) {
            return;
        }
        $name = '_customize-radio-' . $this->id;
        $current = (string) $this->value();
        $count = count($this->choices);
        ?>
        <fieldset class="stl-choice-field">
            <legend class="customize-control-title"><?php echo esc_html($this->label); ?></legend>
            <div class="stl-choice<?php echo $count > 4 ? ' stl-choice--wrap' : ''; ?>" style="--stl-choices:<?php echo (int) min($count, 4); ?>">
                <?php foreach ($this->choices as $value => $choice) :
                    [$label, $icon] = is_array($choice) ? [$choice[0], $choice[1] ?? ''] : [$choice, ''];
                    ?>
                    <label class="stl-choice__item">
                        <input type="radio" name="<?php echo esc_attr($name); ?>" value="<?php echo esc_attr((string) $value); ?>" <?php $this->link(); ?> <?php checked($current, (string) $value); ?>>
                        <span class="stl-choice__face">
                            <?php if ($icon !== '') : ?>
                                <?php stackless_theme_the_icon($icon, 16); ?>
                            <?php endif; ?>
                            <span><?php echo esc_html($label); ?></span>
                        </span>
                    </label>
                <?php endforeach; ?>
            </div>
            <?php if ($this->description !== '') : ?>
                <span class="description customize-control-description"><?php echo esc_html($this->description); ?></span>
            <?php endif; ?>
        </fieldset>
        <?php
    }
}

/**
 * Picks the heading level whose controls show below it: six buttons, H1 to H6. It holds no setting;
 * assets/js/customize-controls.js shows the chosen level's controls and marks levels with changes.
 */
class Stackless_Theme_Level_Control extends WP_Customize_Control
{
    public $type = 'stackless-level';

    public function render_content(): void
    {
        $help = $this->description !== '' ? ' aria-describedby="_customize-description-' . esc_attr($this->id) . '"' : '';
        ?>
        <span class="customize-control-title"><?php echo esc_html($this->label); ?></span>
        <div class="stl-levels" role="group" aria-label="<?php echo esc_attr($this->label); ?>"<?php echo $help; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?>>
            <?php foreach (range(1, 6) as $n) : ?>
                <button type="button" class="stl-levels__button" data-level="<?php echo (int) $n; ?>" aria-pressed="<?php echo $n === 1 ? 'true' : 'false'; ?>">
                    <?php stackless_theme_the_icon('h-' . $n, 18, sprintf(/* translators: %d: heading level */ __('Heading %d', 'stackless-theme'), $n)); ?>
                    <span class="stl-levels__dot" aria-hidden="true"></span>
                </button>
            <?php endforeach; ?>
        </div>
        <?php if ($this->description !== '') : ?>
            <span id="_customize-description-<?php echo esc_attr($this->id); ?>" class="description customize-control-description"><?php echo esc_html($this->description); ?></span>
        <?php endif; ?>
        <?php
    }
}

/**
 * One-click preset cards (color palettes or font pairings). Holds no setting of its own; clicking a
 * preset sets each of its target theme mods in assets/js/customize-controls.js.
 */
class Stackless_Theme_Presets_Control extends WP_Customize_Control
{
    public $type = 'stackless-presets';

    /** @var string 'colors' or 'fonts'. */
    public $mode = 'colors';

    /** @var array<string, array<string, mixed>> Presets keyed by slug. */
    public $presets = [];

    public function render_content(): void
    {
        if (!$this->presets) {
            return;
        }
        ?>
        <div class="stl-presets stl-presets--<?php echo esc_attr($this->mode); ?>" role="group" aria-label="<?php echo esc_attr($this->label); ?>">
            <?php if ($this->label !== '') : ?>
                <span class="customize-control-title"><?php echo esc_html($this->label); ?></span>
            <?php endif; ?>
            <div class="stl-presets__grid">
                <?php foreach ($this->presets as $slug => $preset) : ?>
                    <button type="button" class="stl-preset" data-preset="<?php echo esc_attr((string) $slug); ?>" data-values="<?php echo esc_attr(wp_json_encode($preset['values'] ?? [])); ?>">
                        <?php if ($this->mode === 'colors' && !empty($preset['swatches'])) : ?>
                            <span class="stl-preset__swatches" aria-hidden="true">
                                <?php foreach ((array) $preset['swatches'] as $hex) : ?>
                                    <span class="stl-preset__dot" style="background:<?php echo esc_attr((string) $hex); ?>"></span>
                                <?php endforeach; ?>
                            </span>
                        <?php elseif ($this->mode === 'fonts' && !empty($preset['sample'])) : ?>
                            <span class="stl-preset__sample" aria-hidden="true"><?php echo esc_html((string) $preset['sample']); ?></span>
                        <?php endif; ?>
                        <span class="stl-preset__name"><?php echo esc_html((string) ($preset['label'] ?? $slug)); ?></span>
                        <?php if (!empty($preset['meta'])) : ?>
                            <span class="stl-preset__meta"><?php echo esc_html((string) $preset['meta']); ?></span>
                        <?php endif; ?>
                    </button>
                <?php endforeach; ?>
            </div>
            <?php if ($this->description !== '') : ?>
                <span class="description customize-control-description"><?php echo esc_html($this->description); ?></span>
            <?php endif; ?>
        </div>
        <?php
    }
}

/**
 * Live WCAG contrast readout inside Colors, plus optional section reset button and Tools link.
 * Holds no setting; assets/js/customize-controls.js updates the contrast ratios and handles reset.
 */
class Stackless_Theme_Section_Tools_Control extends WP_Customize_Control
{
    public $type = 'stackless-section-tools';

    /** @var string[] Setting IDs cleared when Reset is clicked. */
    public $reset_ids = [];

    /** @var bool Whether to render the live color contrast readout. */
    public $show_contrast = false;

    /** @var string Optional link to Appearance > Stackless tools. */
    public $tools_url = '';

    public function render_content(): void
    {
        ?>
        <div class="stl-section-tools">
            <?php if ($this->show_contrast) : ?>
                <div class="stl-contrast" data-stl-contrast aria-live="polite">
                    <span class="stl-contrast__title"><?php esc_html_e('Contrast check', 'stackless-theme'); ?></span>
                    <div class="stl-contrast__row" data-stl-pair="body">
                        <span class="stl-contrast__label"><?php esc_html_e('Text on page background', 'stackless-theme'); ?></span>
                        <span class="stl-contrast__badge"></span>
                    </div>
                    <div class="stl-contrast__row" data-stl-pair="heading">
                        <span class="stl-contrast__label"><?php esc_html_e('Headings on cards', 'stackless-theme'); ?></span>
                        <span class="stl-contrast__badge"></span>
                    </div>
                </div>
            <?php endif; ?>
            <div class="stl-section-tools__actions">
                <?php if ($this->reset_ids) : ?>
                    <button type="button" class="button button-secondary stl-section-reset" data-reset-ids="<?php echo esc_attr(wp_json_encode(array_values($this->reset_ids))); ?>">
                        <?php stackless_theme_the_icon('arrow-back-up', 14); ?>
                        <span><?php echo esc_html($this->label ?: __('Reset section to defaults', 'stackless-theme')); ?></span>
                    </button>
                <?php endif; ?>
                <?php if ($this->tools_url !== '') : ?>
                    <a class="stl-tools-link" href="<?php echo esc_url($this->tools_url); ?>" target="_blank" rel="noopener">
                        <?php esc_html_e('Export, import & backups', 'stackless-theme'); ?> &rarr;
                    </a>
                <?php endif; ?>
            </div>
        </div>
        <?php
    }
}

