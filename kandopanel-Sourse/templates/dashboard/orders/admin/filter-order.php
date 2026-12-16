<div class="dashboard-posts-box dashboard-tickets-box">
    <div class="dashboard-posts-title-holder">
        <i class="elegant-icon icon_bag"></i>
        <h5 class="dashboard-posts-title"><?php _e('Results', SAMYAR_TEXT_DOMAIN); ?></h5>
    </div>
    <div class="dashboard-posts-list">
        <?php

        if ($orders):
            ?>

            <table class="shop_table shop_table_responsive">
                <thead>
                <tr>
                    <th><span class="nobr"><?php _e('ID', SAMYAR_TEXT_DOMAIN); ?></span></th>
                    <th><span class="nobr"><?php _e('Order Date', SAMYAR_TEXT_DOMAIN); ?></span></th>
                    <th><span class="nobr"><?php _e('Details', SAMYAR_TEXT_DOMAIN); ?></span></th>
                    <th><span class="nobr"><?php _e('Status', SAMYAR_TEXT_DOMAIN); ?></span></th>
                    <?php if (samyar_is_admin()): ?>
                        <th><span class="nobr"><?php _e('User Information', SAMYAR_TEXT_DOMAIN); ?></span></th>
                        <th><span class="nobr"><?php _e('API Order ID', SAMYAR_TEXT_DOMAIN); ?></span></th>
                        <th><span class="nobr"><?php _e('API Response', SAMYAR_TEXT_DOMAIN); ?></span></th>
                    <?php endif; ?>
                    <th><span class="nobr"><?php _e('Actions', SAMYAR_TEXT_DOMAIN); ?></span></th>
                </tr>
                </thead>

                <tbody>
                <?php
                global $wpdb;

                // One query for every provider instead of Provider::find() per row.
                $providers_by_id = [];
                foreach ((array) $wpdb->get_results(
                    "SELECT * FROM {$wpdb->prefix}samyar_api_provider"
                ) as $provider_row) {
                    $providers_by_id[(int) $provider_row->id] = $provider_row;
                }

                foreach ($orders as $order):
                    if ($order->api_provider_id !== "0") {
                        // Same result as Provider::find(): an object for a matching
                        // row, null otherwise. $provider is deliberately not reset
                        // when api_provider_id is "0", exactly as before.
                        $provider_id = (int) $order->api_provider_id;
                        $provider = isset($providers_by_id[$provider_id]) ? $providers_by_id[$provider_id] : null;
                    }
                    include(SAMYAR_DIR_TEMPLATE.'/dashboard/orders/order.php');
                endforeach; ?>
                </tbody>
            </table>

        <?php
        else:
            ?>
            <span class="orders-notfound"><?php _e('No orders found.', SAMYAR_TEXT_DOMAIN); ?></span>
        <?php
        endif;
        ?>
    </div>

</div>