<?php
/**
 * Delay third-party scripts: Customize > Stackless Theme > Performance > Third-party scripts.
 *
 *   off    Scripts run as the page loads them.
 *   known  Known trackers, pixels and chat widgets (Google Analytics and Tag Manager, Meta, Hotjar,
 *          Clarity, LinkedIn, TikTok, HubSpot, Intercom, Crisp, Tawk.to and more) wait until the
 *          visitor first scrolls, taps, clicks or presses a key.
 *   all    Every script from another site waits, except consent tools, payment and captcha scripts.
 *
 * A delayed script keeps its place: it becomes <script type="stackless/delay">, and on the first
 * interaction the loader runs every delayed script in page order, each external one finishing
 * before the next starts, so a snippet that calls a library still runs after it. Inline code that
 * WordPress prints before or after a delayed file (handle-js-before, -after, -extra) waits with it.
 *
 * Extra words in "Also delay" match a script's address or inline code; words in "Never delay" win
 * over everything. A script with a data-no-delay attribute is never touched.
 *
 * Filters: stackless_theme_delay_js_known, stackless_theme_delay_js_safe (arrays of words).
 *
 * @package Stackless_Theme
 */

defined('ABSPATH') || exit;

/** 'off', 'known' or 'all'. */
function stackless_theme_sanitize_delay_js($value): string
{
    return in_array($value, ['off', 'known', 'all'], true) ? $value : 'off';
}

/** One word or address part per line. */
function stackless_theme_sanitize_word_list($value): string
{
    $lines = array_filter(array_map('trim', preg_split('/[\r\n,]+/', sanitize_textarea_field((string) $value)) ?: []));
    return implode("\n", array_unique($lines));
}

add_action('wp', static function (): void {
    if (stackless_theme_sanitize_delay_js(stackless_theme_option('stackless_perf_delay_js')) !== 'off') {
        add_filter('stackless_theme_html', 'stackless_theme_delay_js', 100);
    }
});

/** Words that mark a known tracker or widget, in a script's address or inline code. */
function stackless_theme_delay_js_known(): array
{
    return (array) apply_filters('stackless_theme_delay_js_known', [
        'googletagmanager.com', 'google-analytics.com', 'gtag(', 'dataLayer.push', 'googleadservices.com', 'googlesyndication.com/pagead/conversion',
        'connect.facebook.net', 'fbq(', 'static.hotjar.com', 'hotjar.com', 'clarity.ms', 'snap.licdn.com', '_linkedin_partner_id',
        'analytics.tiktok.com', 'ttq.load', 'js.hs-scripts.com', 'js.hs-analytics.net', 'js.hsadspixel.net', 'widget.intercom.io', 'intercomSettings',
        'client.crisp.chat', 'CRISP_WEBSITE_ID', 'embed.tawk.to', 'Tawk_API', 'static.zdassets.com', 'cdn.segment.com', 'cdn.mxpnl.com',
        'js.driftt.com', 'platform.twitter.com/widgets.js', 's.pinimg.com', 'pintrk(', 'bat.bing.com', 'sc-static.net', 'quantserve.com',
        's.adroll.com', 'amplify.outbrain.com', 'cdn.taboola.com', 'static.ads-twitter.com', 'cdn.heapanalytics.com', 'fullstory.com',
        'mouseflow.com', 'luckyorange', 'smartlook', 'cdn.amplitude.com', 'js.usemessages.com', 'livechatinc.com', 'cdn.onesignal.com',
    ]);
}

/** Words that keep a script running on load: consent, payments, captchas, this site. */
function stackless_theme_delay_js_safe(): array
{
    return (array) apply_filters('stackless_theme_delay_js_safe', [
        'cookiebot.com', 'cookielaw.org', 'onetrust', 'cookieyes', 'usercentrics', 'iubenda', 'termly.io', 'complianz', 'consentmanager', 'cookie-script.com',
        'js.stripe.com', 'paypal.com/sdk', 'paypalobjects.com', 'paddle.com', 'lemonsqueezy.com', 'checkout.razorpay.com', 'braintreegateway.com', 'squarecdn.com', 'pay.google.com', 'applepay',
        'google.com/recaptcha', 'gstatic.com/recaptcha', 'recaptcha.net', 'challenges.cloudflare.com', 'hcaptcha.com', 'friendlycaptcha',
        'gtag(\'consent\'', 'gtag("consent"',
    ]);
}

/** The lines of a word-list option. */
function stackless_theme_delay_js_words(string $option): array
{
    return array_values(array_filter(array_map('trim', explode("\n", (string) stackless_theme_option($option)))));
}

/** Whether any of $words is in $haystack (case-insensitive). */
function stackless_theme_delay_js_matches(string $haystack, array $words): bool
{
    foreach ($words as $word) {
        if ($word !== '' && stripos($haystack, (string) $word) !== false) {
            return true;
        }
    }
    return false;
}

/** Marks the page's third-party scripts to run on the first interaction, and adds the loader. */
function stackless_theme_delay_js(string $html): string
{
    $mode = stackless_theme_sanitize_delay_js(stackless_theme_option('stackless_perf_delay_js'));
    $host = strtolower((string) wp_parse_url(home_url(), PHP_URL_HOST));
    $known = array_merge(stackless_theme_delay_js_known(), stackless_theme_delay_js_words('stackless_perf_delay_js_add'));
    $safe = array_merge(stackless_theme_delay_js_safe(), stackless_theme_delay_js_words('stackless_perf_delay_js_skip'));

    if (!preg_match_all('/<script\b([^>]*)>(.*?)<\/script>/is', $html, $scripts, PREG_SET_ORDER | PREG_OFFSET_CAPTURE)) {
        return $html;
    }

    // First pass: which scripts wait. Files first, so their before/after/extra code can follow them.
    $plan = [];
    $delayed_handles = [];
    foreach ($scripts as $index => $script) {
        $a = stackless_theme_html_attributes('<script ' . $script[1][0] . '>');
        $type = strtolower(trim((string) ($a['type'] ?? '')));
        if (!in_array($type, ['', 'text/javascript', 'application/javascript', 'module'], true) || isset($a['data-no-delay'])) {
            continue;
        }
        $id = (string) ($a['id'] ?? '');
        if (strpos($id, 'stackless-') === 0 || strpos($id, 'wp-') === 0) {
            continue;
        }
        $src = trim((string) ($a['src'] ?? ''));
        $code = (string) $script[2][0];
        $subject = $src !== '' ? $src : $code;
        if (stackless_theme_delay_js_matches($subject, $safe)) {
            continue;
        }
        $wait = false;
        if ($src !== '') {
            $src_host = strtolower((string) wp_parse_url(strpos($src, '//') === 0 ? 'https:' . $src : $src, PHP_URL_HOST));
            $third_party = $src_host !== '' && $src_host !== $host && substr($src_host, -strlen('.' . $host)) !== '.' . $host;
            $wait = ($mode === 'all' && $third_party) || stackless_theme_delay_js_matches($src, $known);
        } else {
            $wait = stackless_theme_delay_js_matches($code, $known);
        }
        if ($wait) {
            $plan[$index] = true;
            if ($src !== '' && substr($id, -3) === '-js') {
                $delayed_handles[substr($id, 0, -3)] = true;
            }
        }
    }
    foreach ($scripts as $index => $script) {
        if (isset($plan[$index])) {
            continue;
        }
        $a = stackless_theme_html_attributes('<script ' . $script[1][0] . '>');
        if (!empty($a['src']) || isset($a['data-no-delay'])) {
            continue;
        }
        if (preg_match('/^(.+)-js-(before|after|extra)$/', (string) ($a['id'] ?? ''), $m) && isset($delayed_handles[$m[1]])) {
            $plan[$index] = true;
        }
    }
    if (!$plan) {
        return $html;
    }

    // Second pass: rewrite from the end, so earlier offsets stay right.
    foreach (array_reverse(array_keys($plan)) as $index) {
        [$full, $offset] = $scripts[$index][0];
        $a = stackless_theme_html_attributes('<script ' . $scripts[$index][1][0] . '>');
        $attributes = ' type="stackless/delay"';
        $type = strtolower(trim((string) ($a['type'] ?? '')));
        if ($type === 'module') {
            $attributes .= ' data-stackless-type="module"';
        }
        foreach ($a as $name => $value) {
            if ($name === 'type') {
                continue;
            }
            $name = $name === 'src' ? 'data-stackless-src' : $name;
            $attributes .= ' ' . $name . ($value === '' && $name !== 'data-stackless-src' ? '' : '="' . esc_attr($value) . '"');
        }
        $html = substr_replace($html, '<script' . $attributes . '>' . $scripts[$index][2][0] . '</script>', $offset, strlen($full));
    }

    $timeout = (int) apply_filters('stackless_theme_delay_js_timeout', 0);
    $loader = '(function(){var done=false,ev=["pointerdown","keydown","touchstart","scroll","wheel","mousemove"];'
        . 'function go(){if(done)return;done=true;ev.forEach(function(e){removeEventListener(e,go,{passive:true});});'
        . 'var list=[].slice.call(document.querySelectorAll(\'script[type="stackless/delay"]\'));'
        . '(function next(){var o=list.shift();if(!o){document.dispatchEvent(new Event("stackless:delayed"));return;}'
        . 'var s=document.createElement("script"),src=o.getAttribute("data-stackless-src");'
        . '[].forEach.call(o.attributes,function(a){if(a.name!=="type"&&a.name.indexOf("data-stackless-")!==0)s.setAttribute(a.name,a.value);});'
        . 'if(o.getAttribute("data-stackless-type"))s.type=o.getAttribute("data-stackless-type");'
        . 'if(src){s.async=false;s.onload=s.onerror=next;s.src=src;o.parentNode.replaceChild(s,o);}else{s.text=o.text;o.parentNode.replaceChild(s,o);next();}'
        . '})();}'
        . 'ev.forEach(function(e){addEventListener(e,go,{passive:true});});'
        . ($timeout > 0 ? 'setTimeout(go,' . $timeout . ');' : '')
        . 'addEventListener("pageshow",function(e){if(e.persisted)go();});})();';
    $tag = wp_get_inline_script_tag($loader, ['id' => 'stackless-delay-js']);
    $end = strripos($html, '</body>');
    return $end === false ? $html . $tag : substr_replace($html, $tag, $end, 0);
}
