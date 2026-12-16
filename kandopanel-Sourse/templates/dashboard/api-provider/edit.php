<?php
if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly
}

global $wpdb;
$provider_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$providers_table = $wpdb->prefix . 'samyar_api_provider';
// جایگزینی ORM با کوئری امن و پارامتری‌شده (چون ورودی مستقیماً از $_GET می‌آید)
$provider = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$providers_table} WHERE id = %d", $provider_id));

// دریافت و استخراج تنظیمات پروکسی
$connection_config = $provider->connection_config ? json_decode($provider->connection_config, true) : [];
$proxy_status      = isset($connection_config['proxy_status']) ? $connection_config['proxy_status'] : 0;
$proxy_type        = isset($connection_config['proxy_type']) ? $connection_config['proxy_type'] : 'CURLPROXY_SOCKS5_HOSTNAME';
$proxy_host        = isset($connection_config['proxy_host']) ? $connection_config['proxy_host'] : '';
$proxy_port        = isset($connection_config['proxy_port']) ? $connection_config['proxy_port'] : '';
$proxy_username    = isset($connection_config['proxy_username']) ? $connection_config['proxy_username'] : '';
$proxy_password    = isset($connection_config['proxy_password']) ? $connection_config['proxy_password'] : '';

if($provider):
	?>
    <div class="kt-row">
        <div class="column kt-col-xs-12 kt-col-md-5 float-left">
            <div class="new-ticket-help">
                <img src="<?php echo SAMYAR_DIR_IMG ?>/new-ticket-help.webp"/>
                <ul>
                    <li><?php _e('You can read the tips related to this section here', SAMYAR_TEXT_DOMAIN); ?></li>
                </ul>
            </div>
        </div>
        <div class="column kt-col-xs-12 kt-col-md-7 float-left">
            <div class="new-api-form-outer">
                <h4 class="new-ticket-title"><?php _e('Edit Provider', SAMYAR_TEXT_DOMAIN); ?></h4>
                <span class="new-ticket-text"><?php _e('Modify the information, click on submit, and wait', SAMYAR_TEXT_DOMAIN); ?></span>
                <form method="POST" class="samyar-form new-api-provider-form">
                    <input type="hidden" name="action" value="samyar_api_provider_edit">
                    <input type="hidden" name="provider_id" value="<?php echo esc_attr($provider->id) ?>">
                    <div class="new-api-provider-form-errors"></div>
                    <div class="samyar-form-loading"></div>
                    <div class="clearfix">
                        <input type="text" name="name" value="<?php echo esc_attr($provider->name) ?>" placeholder="<?php _e('Name', SAMYAR_TEXT_DOMAIN); ?>"/>
                        <input type="text" name="url" dir="ltr" value="<?php echo esc_attr($provider->url) ?>" placeholder="<?php _e('Link', SAMYAR_TEXT_DOMAIN); ?>"/>
                        <input type="text" name="api-key" id="api-key-edit" disabled="disabled" dir="ltr" placeholder="<?php _e('API Key', SAMYAR_TEXT_DOMAIN); ?>" value="<?=($provider->api_key)? kando_hide_api_key($provider->api_key) : ''?>"/>
                        <div class="kt-col-xs-12">
                            <div class="kt-wc-coupon-box"><a href="#" class="show-api-input"><?php _e('Click here to change the API key', SAMYAR_TEXT_DOMAIN); ?></a></div>
                        </div>
                        <label><?php _e('Desired profit rate for this provider (in percentage)', SAMYAR_TEXT_DOMAIN); ?></label>
                        <input type="number" min="0" max="1000" step="1" name="custom-rate" id="custom-rate" disabled dir="ltr" placeholder="<?php _e('Desired Profit (Percentage)', SAMYAR_TEXT_DOMAIN); ?>" value="<?= ($provider->custom_rate) ?: '' ?>"/>
                        <div class="kt-col-xs-12">
                            <div class="kt-wc-coupon-box"><a target="_blank" href="<?=home_url('wp-admin/admin.php?page=kandopanel-price-convertor')?>"><?php _e('Click here to change the desired rate for this provider', SAMYAR_TEXT_DOMAIN); ?></a></div>
                        </div>
                        <label><?php _e('In which currency are the prices of this provider?', SAMYAR_TEXT_DOMAIN); ?></label>
                        (<span><a href="#" id="inquiry_rate"><?php _e('Inquire Rate', SAMYAR_TEXT_DOMAIN); ?></a></span>)
                        <select name="base-currency">
                            <option <?php if(esc_attr( $provider->base_currency )=="USD") echo 'selected' ?> value="USD"><?php _e('Dollar', SAMYAR_TEXT_DOMAIN); ?></option>
                            <option <?php if(esc_attr( $provider->base_currency )=="IRT") echo 'selected' ?> value="IRT"><?php _e('Toman', SAMYAR_TEXT_DOMAIN); ?></option>
                        </select>
                        <select name="status">
                            <option <?php if(esc_attr( $provider->status )==1) echo 'selected' ?> value="1"><?php _e('Active', SAMYAR_TEXT_DOMAIN); ?></option>
                            <option <?php if(esc_attr( $provider->status )==0) echo 'selected' ?> value="0"><?php _e('Inactive', SAMYAR_TEXT_DOMAIN); ?></option>
                        </select>
                        <textarea class="new-api-form-text" name="description" style="margin-bottom: 10px;" placeholder="<?php _e('Description', SAMYAR_TEXT_DOMAIN); ?>"><?php echo esc_attr($provider->description) ?></textarea>

                        <label><?php _e('Enter the provider\'s website address here (this is for quick access to the provider\'s website)', SAMYAR_TEXT_DOMAIN); ?></label>
                        <input type="text" name="site_link" dir="ltr" value="<?php echo esc_attr($provider->site_link) ?>" placeholder="<?php _e('Website Address', SAMYAR_TEXT_DOMAIN); ?>"/>


                        <label><?php _e('Unique order reference (prevents duplicate orders when sending times out)', SAMYAR_TEXT_DOMAIN); ?></label>
                        <select name="ref_mode">
                            <option value="0" <?php selected((int)$provider->ref_mode, 0); ?>><?php _e('Auto-detect (recommended)', SAMYAR_TEXT_DOMAIN); ?></option>
                            <option value="1" <?php selected((int)$provider->ref_mode, 1); ?>><?php _e('Always on', SAMYAR_TEXT_DOMAIN); ?></option>
                            <option value="2" <?php selected((int)$provider->ref_mode, 2); ?>><?php _e('Always off', SAMYAR_TEXT_DOMAIN); ?></option>
                        </select>
                        <small style="display:block; margin-bottom: 10px;"><?php echo (int)$provider->supports_ref === 1 ? esc_html__('Detected: this provider supports it.', SAMYAR_TEXT_DOMAIN) : esc_html__('Detected: not supported (or provider not updated yet).', SAMYAR_TEXT_DOMAIN); ?></small>

                        <!-- ========================================== -->
                        <!-- Webhook Settings Section (Requested Style) -->
                        <!-- ========================================== -->
	                    <?php
	                    // Get webhook info for this provider
	                    $webhook_info = kando_get_provider_webhook_info($provider->id);
	                    ?>
                        <div class="dashboard-posts-box dashboard-tickets-box" style="margin-top: 20px; margin-bottom: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.05);">
                            <div class="dashboard-posts-title-holder">
                                <i class="fal fa-bolt" style="color:#f59e0b; margin-left: 8px;"></i>
                                <h5 class="dashboard-posts-title"><?php _e('Webhook Settings (Real-time Status Sync)', SAMYAR_TEXT_DOMAIN); ?></h5>
                            </div>
                            <div class="dashboard-posts-list">
                                <div class="kt-row">
                                    <div class="column kt-col-xs-12 kt-col-md-12">
                                        <div class="new-api-form-outer" style="padding: 15px;">

                                            <div class="alert alert-info" role="alert" style="font-size: 14px; margin-bottom: 20px;">
							                    <?php _e('If this provider uses the Kandopanel system, copy the information below and enter it into your user panel on the provider\'s site. This allows order statuses to be updated instantly without relying on cron jobs.', SAMYAR_TEXT_DOMAIN); ?>
                                            </div>

                                            <p class="woocommerce-form-row form-row form-row-wide" style="margin-bottom: 20px;">
                                                <label class="custom-switch" style="display: flex; align-items: center; gap: 10px;">
                                                    <input type="hidden" name="webhook_sync" value="0">
                                                    <input type="checkbox" name="webhook_sync" id="webhook_sync" value="1" class="custom-switch-input" <?php checked($provider->webhook_sync ? $provider->webhook_sync : 0, 1); ?>>
                                                    <span class="custom-switch-indicator"></span>
                                                    <strong><?php _e('Receive status updates via Webhook (Highly Reduces Server Load)', SAMYAR_TEXT_DOMAIN); ?></strong>
                                                </label>
                                            </p>

                                            <p class="woocommerce-form-row form-row form-row-first">
                                                <label for="webhook-url"><?php _e("Your Webhook URL", SAMYAR_TEXT_DOMAIN); ?></label>
                                            <div class="input-group mb-3">
                                                <div class="input-group-append">
                                                    <span class="input-group-text"><a class="CopyToClipBoard2" href="<?php echo esc_url($webhook_info['url']); ?>"><i class="fal fa-copy"></i></a></span>
                                                </div>
                                                <input type="text" readonly class="form-control" dir="ltr" id="webhook-url" value="<?php echo esc_url($webhook_info['url']); ?>">
                                            </div>
                                            </p>

                                            <p class="woocommerce-form-row form-row form-row-first">
                                                <label for="webhook-token"><?php _e("Secret Token", SAMYAR_TEXT_DOMAIN); ?></label>
                                            <div class="input-group mb-3">
                                                <div class="input-group-append">
                                                    <span class="input-group-text"><a class="CopyToClipBoard2" href="<?php echo esc_attr($webhook_info['token']); ?>"><i class="fal fa-copy"></i></a></span>
                                                </div>
                                                <input type="text" readonly class="form-control" dir="ltr" id="webhook-token" value="<?php echo esc_attr($webhook_info['token']); ?>">
                                            </div>
                                            </p>

                                            <div style="margin-bottom: 20px;">
                                                <a href="<?php echo esc_url( admin_url('admin.php?page=kando-api-logger&filter_log_type=webhook&s=' . $provider->id) ); ?>" target="_blank" class="button button-secondary">
                                                    <i class="fal fa-history"></i> <?php _e('View Webhook Logs for this Provider', SAMYAR_TEXT_DOMAIN); ?>
                                                </a>
                                            </div>

                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <!-- ========================================== -->
                        <!-- پایان کدهای مربوط به وبهوک -->
                        <!-- ========================================== -->

                        <!-- ========================================== -->
                        <!-- Proxy Settings Section (Styled Box)        -->
                        <!-- ========================================== -->
                        <div class="dashboard-posts-box dashboard-tickets-box" style="margin-top: 20px; margin-bottom: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.05);">
                            <div class="dashboard-posts-title-holder">
                                <i class="fal fa-shield-alt" style="color:#3b82f6; margin-left: 8px;"></i>
                                <h5 class="dashboard-posts-title"><?php _e('Proxy Configuration', SAMYAR_TEXT_DOMAIN); ?></h5>
                            </div>
                            <div class="dashboard-posts-list">
                                <div class="kt-row">
                                    <div class="column kt-col-xs-12 kt-col-md-12">
                                        <div class="new-api-form-outer" style="padding: 15px;">

                                            <p class="woocommerce-form-row form-row form-row-wide" style="margin-bottom: 15px;">
                                                <label class="custom-switch" style="display: flex; align-items: center; gap: 10px;">
                                                    <input type="hidden" name="proxy_status" value="0">
                                                    <input type="checkbox" name="proxy_status" id="proxy_status" value="1" class="custom-switch-input" <?php checked(isset($proxy_status) ? $proxy_status : 0, 1); ?>>
                                                    <span class="custom-switch-indicator"></span>
                                                    <strong><?php _e('Use Custom Proxy for this Provider', SAMYAR_TEXT_DOMAIN); ?></strong>
                                                </label>
                                            </p>

                                            <div id="proxy_settings_wrapper" style="display: <?php echo (isset($proxy_status) && $proxy_status == 1) ? 'block' : 'none'; ?>; background: #f8fafc; padding: 15px; border-radius: 8px; border: 1px solid #e2e8f0; margin-bottom: 10px;">

                                                <p class="woocommerce-form-row form-row form-row-wide">
                                                    <label style="font-size: 13px; font-weight: bold; margin-bottom: 5px; display: block;"><?php _e('Proxy Type', SAMYAR_TEXT_DOMAIN); ?></label>
                                                    <select name="proxy_type" style="width: 100%; height: 40px; border: 1px solid #cbd5e1; border-radius: 4px;">
                                                        <option value="CURLPROXY_SOCKS5_HOSTNAME" <?php selected(isset($proxy_type) ? $proxy_type : '', 'CURLPROXY_SOCKS5_HOSTNAME'); ?>>SOCKS5 (Hostname Resolution)</option>
                                                        <option value="CURLPROXY_SOCKS5" <?php selected(isset($proxy_type) ? $proxy_type : '', 'CURLPROXY_SOCKS5'); ?>>SOCKS5</option>
                                                        <option value="CURLPROXY_SOCKS4" <?php selected(isset($proxy_type) ? $proxy_type : '', 'CURLPROXY_SOCKS4'); ?>>SOCKS4</option>
                                                        <option value="CURLPROXY_HTTP" <?php selected(isset($proxy_type) ? $proxy_type : '', 'CURLPROXY_HTTP'); ?>>HTTP</option>
                                                    </select>
                                                </p>

                                                <div style="display: flex; gap: 10px; margin-top: 15px;">
                                                    <div style="flex: 3;">
                                                        <input type="text" class="woocommerce-Input input-text" name="proxy_host" dir="ltr" value="<?php echo esc_attr(isset($proxy_host) ? $proxy_host : ''); ?>" placeholder="<?php _e('Server (IP/Domain)', SAMYAR_TEXT_DOMAIN); ?>" />
                                                    </div>
                                                    <div style="flex: 1;">
                                                        <input type="number" class="woocommerce-Input input-text" name="proxy_port" dir="ltr" value="<?php echo esc_attr(isset($proxy_port) ? $proxy_port : ''); ?>" placeholder="<?php _e('Port', SAMYAR_TEXT_DOMAIN); ?>" />
                                                    </div>
                                                </div>

                                                <div style="display: flex; gap: 10px; margin-top: 15px;">
                                                    <div style="flex: 1;">
                                                        <input type="text" class="woocommerce-Input input-text" name="proxy_username" dir="ltr" value="<?php echo esc_attr(isset($proxy_username) ? $proxy_username : ''); ?>" placeholder="<?php _e('Username (Optional)', SAMYAR_TEXT_DOMAIN); ?>" autocomplete="off" />
                                                    </div>
                                                    <div style="flex: 1;">
                                                        <input type="password" class="woocommerce-Input input-text" name="proxy_password" dir="ltr" value="<?php echo esc_attr(isset($proxy_password) ? $proxy_password : ''); ?>" placeholder="<?php _e('Password (Optional)', SAMYAR_TEXT_DOMAIN); ?>" autocomplete="new-password" />
                                                    </div>
                                                </div>
                                            </div>

                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <!-- ========================================== -->
                        <!-- End Proxy Settings Section                 -->
                        <!-- ========================================== -->
                        <input type="submit" class="button button-green new-ticket-form-submit" value="<?php _e('Update', SAMYAR_TEXT_DOMAIN); ?>"/>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <script>
        jQuery(document).ready(function($) {
            $('#proxy_status').on('change', function() {
                if($(this).is(':checked')) {
                    $('#proxy_settings_wrapper').slideDown(200);
                } else {
                    $('#proxy_settings_wrapper').slideUp(200);
                }
            });
        });
    </script>
<?php
endif;