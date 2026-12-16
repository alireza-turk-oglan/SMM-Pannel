<?php

use samyar\smartPanelApi;

defined('ABSPATH') || exit('No Access!');
include_once __DIR__ . '/kp-helpers.php';

$lists = array();
$api = new smartPanelApi();
$connected = false;
//if ( $connected ) {
$balance = $api->balance();
if (is_null($balance) || isset($balance->error)) {
    $connected = false;
} else {
    $connected = true;
}
//print_r($balance);

//}

?>
<div class="samyar-settings-area samyar-settings-api kp-searchable">

    <h3 class="samyar-settings-title">
        <span class="samyar-title-icon"><span uk-icon="rss"></span></span>
        <strong><?php echo esc_html__('API', 'samyar'); ?></strong>
    </h3>

    <div class="kp-panes">
        <?php
        kp_card_open(__('API Activation', 'samyar'),
            __('From this section, you can temporarily disable receiving orders from the API so that orders sent to your site via the API are not received.', 'samyar'));

        kp_switch('enable-api', 1, __('Active', 'samyar'));

        kp_number('api-rate-limit', kando_get_option('api-rate-limit', 20), __('Maximum Orders Per Minute (Rate Limit)', 'samyar'),
            __('Determine the maximum number of requests a user can send via API per minute. Recommended: 20 (Min: 10, Max: 120)', 'samyar'),
            'samyar-api-rate-limit', ['min' => 10, 'max' => 120], ['depends' => 'enable-api:1', 'unit' => __('orders', 'samyar')]);

        kp_card_close();
        ?>
    </div>

</div>
