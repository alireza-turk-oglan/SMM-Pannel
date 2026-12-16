<?php
if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly
}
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
            <h4 class="new-ticket-title"><?php _e('Add New Provider', SAMYAR_TEXT_DOMAIN); ?></h4>
            <span class="new-ticket-text"><?php _e('Enter the information, click on add, and wait', SAMYAR_TEXT_DOMAIN); ?></span>
            <form method="POST" class="samyar-form new-api-provider-form">
                <input type="hidden" name="action" value="samyar_api_provider_add">
                <div class="new-api-provider-form-errors"></div>
                <div class="samyar-form-loading"></div>
                <div class="clearfix">
                    <input type="text" name="name" placeholder="<?php _e('Name', SAMYAR_TEXT_DOMAIN); ?>"/>
                    <input type="text" name="url" dir="ltr" placeholder="<?php _e('Link', SAMYAR_TEXT_DOMAIN); ?>"/>
                    <input type="text" name="api-key" dir="ltr" placeholder="<?php _e('API Key', SAMYAR_TEXT_DOMAIN); ?>"/>
                    <label><?php _e('Desired profit rate for this provider (in percentage)', SAMYAR_TEXT_DOMAIN); ?></label>
                    <input type="number" min="0" max="1000" step="1" name="custom-rate" id="custom-rate" dir="ltr" placeholder="<?php _e('Desired Profit (Percentage)', SAMYAR_TEXT_DOMAIN); ?>" value=""/>
                    <label><?php _e('In which currency are the prices of this provider?', SAMYAR_TEXT_DOMAIN); ?></label>
                    (<span><a href="#" id="inquiry_rate"><?php _e('Inquire Rate', SAMYAR_TEXT_DOMAIN); ?></a></span>)
                    <select name="base-currency">
                        <option value="IRT"><?php _e('Toman', SAMYAR_TEXT_DOMAIN); ?></option>
                        <option value="USD"><?php _e('Dollar', SAMYAR_TEXT_DOMAIN); ?></option>
                    </select>
                    <textarea class="new-api-form-text" name="description" style="margin-bottom: 10px;" placeholder="<?php _e('Description', SAMYAR_TEXT_DOMAIN); ?>"></textarea>

                    <label><?php _e('Enter the provider\'s website address here (this is for quick access to the provider\'s website)', SAMYAR_TEXT_DOMAIN); ?></label>
                    <input type="text" name="site_link" dir="ltr" value="" placeholder="<?php _e('Website Address', SAMYAR_TEXT_DOMAIN); ?>"/>

                    <!-- Webhook Enable Toggle -->
                    <!-- Webhook Enable Toggle -->
                    <!--
                    <p class="woocommerce-form-row form-row form-row-wide" style="margin-top: 15px; margin-bottom: 15px;">
                        <label class="custom-switch" style="display: flex; align-items: center; gap: 10px;">
                            <input type="checkbox" name="webhook_sync" value="1" class="custom-switch-input">
                            <span class="custom-switch-indicator"></span>
                            <strong><?php _e('Receive status updates via Webhook (Highly Reduces Server Load)', SAMYAR_TEXT_DOMAIN); ?></strong>
                        </label>
                    </p>
-->
                    <!-- Proxy Settings Section -->
                    <div style="margin-top: 15px; margin-bottom: 15px;">
                        <label class="custom-switch" style="display: flex; align-items: center; gap: 10px;">
                            <input type="checkbox" name="proxy_status" id="proxy_status" value="1" class="custom-switch-input">
                            <span class="custom-switch-indicator"></span>
                            <strong><?php _e('Use Custom Proxy for this Provider', SAMYAR_TEXT_DOMAIN); ?></strong>
                        </label>
                    </div>

                    <div id="proxy_settings_wrapper" style="display: none; background: #f8fafc; padding: 15px; border-radius: 8px; border: 1px solid #e2e8f0; margin-bottom: 15px;">
                        <h5 style="margin-top:0; margin-bottom: 15px; color: #334155;"><i class="fal fa-shield-alt"></i> <?php _e('Proxy Configuration', SAMYAR_TEXT_DOMAIN); ?></h5>

                        <label><?php _e('Proxy Type', SAMYAR_TEXT_DOMAIN); ?></label>
                        <select name="proxy_type">
                            <option value="CURLPROXY_SOCKS5_HOSTNAME">SOCKS5 (Hostname Resolution)</option>
                            <option value="CURLPROXY_SOCKS5">SOCKS5</option>
                            <option value="CURLPROXY_SOCKS4">SOCKS4</option>
                            <option value="CURLPROXY_HTTP">HTTP</option>
                        </select>

                        <div style="display: flex; gap: 10px; margin-top: 10px;">
                            <div style="flex: 3;">
                                <input type="text" name="proxy_host" dir="ltr" placeholder="<?php _e('Server (IP/Domain)', SAMYAR_TEXT_DOMAIN); ?>" />
                            </div>
                            <div style="flex: 1;">
                                <input type="number" name="proxy_port" dir="ltr" placeholder="<?php _e('Port', SAMYAR_TEXT_DOMAIN); ?>" />
                            </div>
                        </div>

                        <div style="display: flex; gap: 10px; margin-top: 10px;">
                            <div style="flex: 1;">
                                <input type="text" name="proxy_username" dir="ltr" placeholder="<?php _e('Username (Optional)', SAMYAR_TEXT_DOMAIN); ?>" autocomplete="off" />
                            </div>
                            <div style="flex: 1;">
                                <input type="password" name="proxy_password" dir="ltr" placeholder="<?php _e('Password (Optional)', SAMYAR_TEXT_DOMAIN); ?>" autocomplete="new-password" />
                            </div>
                        </div>
                    </div>
                    <!-- End Proxy Settings Section -->
                    <input type="submit" class="button button-green new-ticket-form-submit" value="<?php _e('Submit', SAMYAR_TEXT_DOMAIN); ?>"/>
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