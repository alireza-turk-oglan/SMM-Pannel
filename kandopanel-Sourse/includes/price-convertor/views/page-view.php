<?php
/**
 * KandoPanel price settings — admin view (tabbed).
 * Included from priceConvertor::render_page(). Field names are identical to the old wizard,
 * so save_settings() keeps working unchanged.
 */
if (!defined('ABSPATH')) {
    exit;
}

global $wpdb;

$site_currency  = get_option('site_currency', 'IRT');
$representation = (int) kando_get_option('representation-active', 0);
$round_on       = (int) get_option('round-price', 0);
$round_number   = (int) get_option('round-price-number', 10);
if (!in_array($round_number, array(10, 100, 1000), true)) {
    $round_number = 10;
}
$last_update = get_option('last_usd_update_time');

// Active currencies
$currencies     = array();
$currency_posts = get_posts(array(
        'post_type'      => 'kando_currency',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
));
foreach ($currency_posts as $cp) {
    $code = get_post_meta($cp->ID, 'currency_code', true);
    if (!$code || !get_post_meta($cp->ID, 'currency_status', true)) {
        continue;
    }
    $currencies[$cp->ID] = array(
            'code'    => $code,
            'symbol'  => get_post_meta($cp->ID, 'symbol', true),
            'decimal' => (int) get_post_meta($cp->ID, 'decimal_place', true),
            'value'   => get_post_meta($cp->ID, 'value_currency', true),
    );
}

// Active providers
$providers = $wpdb->get_results($wpdb->prepare(
        "SELECT id, name, custom_rate_fix, custom_rate FROM {$wpdb->prefix}samyar_api_provider WHERE status = %d",
        1
));
$kp_num = function ($v) {
    $v = rtrim(rtrim(number_format((float) $v, 4, '.', ''), '0'), '.');
    return ($v === '0' || $v === '') ? '' : $v;
};

// Currency unit label (shown/hidden by CSS depending on data-cur)
$unit      = '<span class="kp-cur USD">' . esc_html__('Dollar', SAMYAR_TEXT_DOMAIN) . '</span><span class="kp-cur IRT">' . esc_html__('Toman', SAMYAR_TEXT_DOMAIN) . '</span>';
$pct_label = '<span class="kp-unit">%</span>';
?>
<div class="kp-root" id="kp-root" data-cur="<?php echo esc_attr($site_currency); ?>"
     data-representation="<?php echo (int) $representation; ?>">

    <div class="kp-head">
        <h1><?php esc_html_e('Price Settings', SAMYAR_TEXT_DOMAIN); ?></h1>
        <p><?php esc_html_e('Set currency rates, profit and discounts, and see the result instantly in the preview.', SAMYAR_TEXT_DOMAIN); ?></p>
    </div>

    <div class="kp-tabs" role="tablist">
        <button type="button" role="tab" class="kp-tab is-active" data-kp-tab="currency">
            <span class="dashicons dashicons-money-alt"></span><?php esc_html_e('Currency & Rates', SAMYAR_TEXT_DOMAIN); ?>
        </button>
        <button type="button" role="tab" class="kp-tab" data-kp-tab="profit">
            <span class="dashicons dashicons-chart-line"></span><?php esc_html_e('Profit & Discounts', SAMYAR_TEXT_DOMAIN); ?>
        </button>
        <button type="button" role="tab" class="kp-tab" data-kp-tab="providers">
            <span class="dashicons dashicons-cloud"></span><?php esc_html_e('Provider Profit', SAMYAR_TEXT_DOMAIN); ?>
        </button>
        <button type="button" role="tab" class="kp-tab" data-kp-tab="rounding">
            <span class="dashicons dashicons-controls-repeat"></span><?php esc_html_e('Price Rounding', SAMYAR_TEXT_DOMAIN); ?>
        </button>
    </div>

    <form id="kando_price_settings_form" class="kp-layout" novalidate="novalidate">

        <div class="kp-main">

            <!-- ============ Tab 1: Currency & rates ============ -->
            <section class="kp-panel is-active" data-kp-panel="currency">
                <div class="kp-card">
                    <div class="kp-card-head">
                        <span class="kp-badge dashicons dashicons-admin-site-alt3"></span>
                        <div>
                            <h2><?php esc_html_e('Base Currency Selection', SAMYAR_TEXT_DOMAIN); ?></h2>
                            <p class="kp-sub"><?php esc_html_e('Service prices will be saved in this currency on the site', SAMYAR_TEXT_DOMAIN); ?></p>
                        </div>
                    </div>
                    <div class="kp-choices kp-choices-2">
                        <label class="kp-choice">
                            <input type="radio" name="site_currency" value="IRT" <?php checked($site_currency, 'IRT'); ?>>
                            <span class="kp-choice-box">
                                <span class="kp-choice-sym">IRT</span>
                                <span class="kp-choice-text">
                                    <b><?php esc_html_e('Toman', SAMYAR_TEXT_DOMAIN); ?></b>
                                    <small><?php esc_html_e('Save in Toman', SAMYAR_TEXT_DOMAIN); ?></small>
                                </span>
                            </span>
                        </label>
                        <label class="kp-choice">
                            <input type="radio" name="site_currency" value="USD" <?php checked($site_currency, 'USD'); ?>>
                            <span class="kp-choice-box">
                                <span class="kp-choice-sym">USD</span>
                                <span class="kp-choice-text">
                                    <b><?php esc_html_e('Dollar', SAMYAR_TEXT_DOMAIN); ?></b>
                                    <small><?php esc_html_e('Save in Dollar', SAMYAR_TEXT_DOMAIN); ?></small>
                                </span>
                            </span>
                        </label>
                    </div>
                </div>

                <div class="kp-card">
                    <div class="kp-card-head">
                        <span class="kp-badge dashicons dashicons-money-alt"></span>
                        <div>
                            <h2><?php esc_html_e('Currency Settings', SAMYAR_TEXT_DOMAIN); ?></h2>
                            <p class="kp-sub"><?php esc_html_e('Configure currency settings', SAMYAR_TEXT_DOMAIN); ?></p>
                        </div>
                    </div>

                    <?php foreach ($currencies as $post_id => $currency) { ?>
                        <div class="kp-item">
                            <div class="kp-item-title"><span class="kp-dot"></span><?php echo esc_html($currency['symbol']); ?></div>
                            <div class="kp-grid kp-grid-currency">
                                <div class="kp-field">
                                    <label><?php esc_html_e('Decimals', SAMYAR_TEXT_DOMAIN); ?></label>
                                    <select class="kp-control"
                                            name="decimal_place[<?php echo (int) $post_id; ?>][<?php echo esc_attr($currency['code']); ?>]">
                                        <?php foreach (array(0 => '0', 1 => '0.0', 2 => '0.00', 3 => '0.000', 4 => '0.0000') as $d => $label) { ?>
                                            <option value="<?php echo (int) $d; ?>" <?php selected($currency['decimal'], $d); ?>><?php echo esc_html($label); ?></option>
                                        <?php } ?>
                                    </select>
                                </div>

                                <div class="kp-field">
                                    <label><?php esc_html_e('1 Dollar is equal to', SAMYAR_TEXT_DOMAIN); ?></label>
                                    <div class="kp-input">
                                        <input type="text" class="kp-control" dir="ltr"
                                               name="value_currency[<?php echo (int) $post_id; ?>][<?php echo esc_attr($currency['code']); ?>]"
                                               value="<?php echo esc_attr($currency['value']); ?>">
                                        <span class="kp-unit"><?php echo esc_html($currency['symbol']); ?></span>
                                    </div>
                                    <?php if ($currency['code'] === 'IRT' && $last_update) { ?>
                                        <small class="kp-hint">
                                            <?php esc_html_e('Updated from NobiTeX', SAMYAR_TEXT_DOMAIN); ?>:
                                            <span dir="ltr"><?php echo esc_html(date_i18n('Y-m-d H:i:s', strtotime($last_update))); ?></span>
                                        </small>
                                    <?php } ?>
                                </div>

                                <?php if ($currency['code'] === 'IRT') { ?>
                                    <div class="kp-field">
                                        <label><?php esc_html_e('To be added', SAMYAR_TEXT_DOMAIN); ?></label>
                                        <div class="kp-input">
                                            <input type="text" class="kp-control" dir="ltr" name="usd_rate_fix"
                                                   value="<?php echo esc_attr(get_option('usd_rate_fix', 0)); ?>">
                                            <span class="kp-unit"><?php echo esc_html($currency['symbol']); ?></span>
                                        </div>
                                    </div>
                                <?php } ?>
                            </div>
                        </div>
                    <?php } ?>
                </div>
            </section>

            <!-- ============ Tab 2: Profit & discounts ============ -->
            <section class="kp-panel" data-kp-panel="profit">
                <div class="kp-card">
                    <div class="kp-card-head">
                        <span class="kp-badge dashicons dashicons-chart-line"></span>
                        <div>
                            <h2><?php esc_html_e('General Profit', SAMYAR_TEXT_DOMAIN); ?></h2>
                            <p class="kp-sub"><?php esc_html_e('This profit applies to services without a custom price or profit (set on the service or its provider). Fill in at least one of the two fields.', SAMYAR_TEXT_DOMAIN); ?></p>
                        </div>
                    </div>
                    <div class="kp-grid kp-grid-pair">
                        <div class="kp-field">
                            <label><?php esc_html_e('Fixed Rate', SAMYAR_TEXT_DOMAIN); ?></label>
                            <div class="kp-input">
                                <input type="number" step="any" class="kp-control" name="public-profit-fix"
                                       value="<?php echo esc_attr(get_option('public_profit_fix')); ?>">
                                <span class="kp-unit"><?php echo $unit; ?></span>
                            </div>
                        </div>
                        <div class="kp-plus">+</div>
                        <div class="kp-field">
                            <label><?php esc_html_e('Profit Percentage', SAMYAR_TEXT_DOMAIN); ?></label>
                            <div class="kp-input">
                                <input type="number" step="any" min="0" max="100" class="kp-control" name="public-profit-percent"
                                       value="<?php echo esc_attr(get_option('public_profit_percent')); ?>">
                                <?php echo $pct_label; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="kp-card">
                    <div class="kp-card-head">
                        <span class="kp-badge dashicons dashicons-awards"></span>
                        <div>
                            <h2><?php esc_html_e('Representation Package Discounts', SAMYAR_TEXT_DOMAIN); ?></h2>
                            <p class="kp-sub"><?php esc_html_e('If you do not want it to be active, set it to 0', SAMYAR_TEXT_DOMAIN); ?></p>
                        </div>
                    </div>
                    <?php if (!$representation) { ?>
                        <div class="kp-alert"><?php esc_html_e('The representation system is currently disabled. Until it is enabled, these discounts have no effect on prices.', SAMYAR_TEXT_DOMAIN); ?></div>
                    <?php } ?>
                    <div class="kp-tiers">
                        <?php
                        $tiers = array(
                                array('kp-gold', __('Golden', SAMYAR_TEXT_DOMAIN), 'gold_discount'),
                                array('kp-silver', __('Silver', SAMYAR_TEXT_DOMAIN), 'silver_discount'),
                                array('kp-bronze', __('Bronze', SAMYAR_TEXT_DOMAIN), 'bronze_discount'),
                        );
                        foreach ($tiers as $tier) { ?>
                            <div class="kp-tier <?php echo esc_attr($tier[0]); ?>">
                                <div class="kp-tier-name"><i></i><?php echo esc_html($tier[1]); ?></div>
                                <div class="kp-field">
                                    <label><?php esc_html_e('Discount', SAMYAR_TEXT_DOMAIN); ?></label>
                                    <div class="kp-input">
                                        <input type="number" step="any" min="0" max="100" class="kp-control"
                                               name="<?php echo esc_attr($tier[2]); ?>"
                                               value="<?php echo esc_attr(get_option($tier[2])); ?>">
                                        <?php echo $pct_label; ?>
                                    </div>
                                </div>
                            </div>
                        <?php } ?>
                    </div>
                </div>
            </section>

            <!-- ============ Tab 3: Provider profit ============ -->
            <section class="kp-panel" data-kp-panel="providers">
                <div class="kp-card">
                    <div class="kp-card-head">
                        <span class="kp-badge dashicons dashicons-cloud"></span>
                        <div>
                            <h2><?php esc_html_e('Provider Profit', SAMYAR_TEXT_DOMAIN); ?></h2>
                            <p class="kp-sub"><?php esc_html_e('If you wish, you can set a custom profit for each provider.', SAMYAR_TEXT_DOMAIN); ?></p>
                        </div>
                    </div>

                    <?php if (count($providers) > 6) { ?>
                        <input type="search" class="kp-control kp-search" id="kp-provider-search"
                               placeholder="<?php esc_attr_e('Search providers...', SAMYAR_TEXT_DOMAIN); ?>">
                    <?php } ?>

                    <?php if (!$providers) { ?>
                        <div class="kp-empty"><?php esc_html_e('No active provider found.', SAMYAR_TEXT_DOMAIN); ?></div>
                    <?php } ?>

                    <?php foreach ($providers as $provider) { ?>
                        <div class="kp-item kp-prow" data-name="<?php echo esc_attr(mb_strtolower($provider->name)); ?>">
                            <div class="kp-item-title">
                                <span class="kp-avatar"><?php echo esc_html(mb_strtoupper(mb_substr($provider->name, 0, 1))); ?></span>
                                <?php echo esc_html($provider->name); ?>
                            </div>
                            <div class="kp-grid kp-grid-pair">
                                <div class="kp-field">
                                    <label><?php esc_html_e('Fixed Rate', SAMYAR_TEXT_DOMAIN); ?></label>
                                    <div class="kp-input">
                                        <input type="number" step="any" class="kp-control"
                                               name="provider-profit-fix[<?php echo (int) $provider->id; ?>]"
                                               value="<?php echo esc_attr($kp_num($provider->custom_rate_fix)); ?>">
                                        <span class="kp-unit"><?php echo $unit; ?></span>
                                    </div>
                                </div>
                                <div class="kp-plus">+</div>
                                <div class="kp-field">
                                    <label><?php esc_html_e('Profit Percentage', SAMYAR_TEXT_DOMAIN); ?></label>
                                    <div class="kp-input">
                                        <input type="number" step="any" min="0" max="100" class="kp-control"
                                               name="provider-profit-percent[<?php echo (int) $provider->id; ?>]"
                                               value="<?php echo esc_attr($kp_num($provider->custom_rate)); ?>">
                                        <?php echo $pct_label; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php } ?>
                </div>
            </section>

            <!-- ============ Tab 4: Price rounding ============ -->
            <section class="kp-panel" data-kp-panel="rounding">
                <div class="kp-card">
                    <div class="kp-card-head">
                        <span class="kp-badge dashicons dashicons-controls-repeat"></span>
                        <div>
                            <h2><?php esc_html_e('Price Calculation', SAMYAR_TEXT_DOMAIN); ?></h2>
                            <p class="kp-sub"><?php esc_html_e('Rounding applies only to selling prices, and only when the base currency is Toman.', SAMYAR_TEXT_DOMAIN); ?></p>
                        </div>
                    </div>

                    <div class="kp-alert kp-only-USD"><?php esc_html_e('Price rounding is only available when the base currency is Toman.', SAMYAR_TEXT_DOMAIN); ?></div>

                    <div class="kp-only-IRT">
                        <label class="kp-switch-row">
                            <input type="hidden" name="round-price" value="0">
                            <input type="checkbox" class="kp-switch" name="round-price" value="1" <?php checked($round_on, 1); ?>>
                            <span><?php esc_html_e('Enable Price Rounding', SAMYAR_TEXT_DOMAIN); ?></span>
                        </label>

                        <div class="kp-round-options" id="kp-round-options">
                            <p class="kp-label"><?php esc_html_e('Round to how many digits?', SAMYAR_TEXT_DOMAIN); ?></p>
                            <div class="kp-choices kp-choices-3">
                                <label class="kp-choice">
                                    <input type="radio" name="round-price-number" value="10" <?php checked($round_number, 10); ?>>
                                    <span class="kp-choice-box"><span class="kp-choice-text"><b><?php esc_html_e('Tens (Example: 13523 -> 13530)', SAMYAR_TEXT_DOMAIN); ?></b></span></span>
                                </label>
                                <label class="kp-choice">
                                    <input type="radio" name="round-price-number" value="100" <?php checked($round_number, 100); ?>>
                                    <span class="kp-choice-box"><span class="kp-choice-text"><b><?php esc_html_e('Hundreds (Example: 13523 -> 13600)', SAMYAR_TEXT_DOMAIN); ?></b></span></span>
                                </label>
                                <label class="kp-choice">
                                    <input type="radio" name="round-price-number" value="1000" <?php checked($round_number, 1000); ?>>
                                    <span class="kp-choice-box"><span class="kp-choice-text"><b><?php esc_html_e('Thousands (Example: 13523 -> 14000)', SAMYAR_TEXT_DOMAIN); ?></b></span></span>
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </div>

        <!-- ============ Live preview ============ -->
        <aside class="kp-side">
            <div class="kp-card kp-sticky">
                <div class="kp-card-head kp-card-head-sm">
                    <span class="kp-badge dashicons dashicons-visibility"></span>
                    <h3><?php esc_html_e('Price Preview', SAMYAR_TEXT_DOMAIN); ?></h3>
                </div>
                <div class="kp-field">
                    <label><?php esc_html_e('Sample service base price', SAMYAR_TEXT_DOMAIN); ?></label>
                    <div class="kp-input">
                        <input type="number" step="any" class="kp-control" id="kp-sample" dir="ltr"
                               value="<?php echo $site_currency === 'USD' ? '1' : '10000'; ?>">
                        <span class="kp-unit"><?php echo $unit; ?></span>
                    </div>
                </div>
                <ul class="kp-prev">
                    <li class="kp-prev-main"><span><?php esc_html_e('Public price', SAMYAR_TEXT_DOMAIN); ?></span><b data-prev="public">—</b></li>
                    <li class="kp-gold"><span><i></i><?php esc_html_e('Golden', SAMYAR_TEXT_DOMAIN); ?></span><b data-prev="gold">—</b></li>
                    <li class="kp-silver"><span><i></i><?php esc_html_e('Silver', SAMYAR_TEXT_DOMAIN); ?></span><b data-prev="silver">—</b></li>
                    <li class="kp-bronze"><span><i></i><?php esc_html_e('Bronze', SAMYAR_TEXT_DOMAIN); ?></span><b data-prev="bronze">—</b></li>
                </ul>
                <p class="kp-hint"><?php esc_html_e('Services with a fixed price or custom profit on the service itself, or a provider profit, will differ from these numbers.', SAMYAR_TEXT_DOMAIN); ?></p>
            </div>
        </aside>

        <!-- ============ Save bar ============ -->
        <div class="kp-bar">
            <span class="kp-bar-msg" aria-live="polite"></span>
            <button type="button" class="kp-btn" id="kp-save">
                <span class="kp-btn-label"><?php esc_html_e('Save', SAMYAR_TEXT_DOMAIN); ?></span>
                <span class="kp-btn-wait"><?php esc_html_e('Please wait...', SAMYAR_TEXT_DOMAIN); ?></span>
            </button>
        </div>
    </form>
</div>