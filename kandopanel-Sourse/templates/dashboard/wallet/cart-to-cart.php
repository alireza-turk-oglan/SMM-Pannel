<?php
use samyar\priceController;

// ======================================================================
// بهینه‌سازی شده توسط مهندس ارشد DevOps - کندوپنل
// کش یکپارچه تنظیمات و بهبود امنیت
// ======================================================================

 $gateway_mode = isset( $_GET['gateway'] ) ? sanitize_text_field( $_GET['gateway'] ) : 'card_to_card';
 $is_automatic = ( $gateway_mode === 'kando_pardakhtyar' );
 $payment_id   = ! empty( $_GET['payment_id'] ) ? absint( $_GET['payment_id'] ) : 0;

// اطلاعات مورد نیاز برای هر دو حالت
if ( $is_automatic ) {
    global $wpdb;
    $current_user_id = get_current_user_id();
    $payment = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}samyar_payments WHERE id = %d AND uid = %d", $payment_id, $current_user_id ) );

    if ( ! $payment ) {
        echo '<div class="woocommerce-error">' . esc_html__( 'Payment information not found. Please return to the add credit page.', SAMYAR_TEXT_DOMAIN ) . '</div>';
        return;
    }

    $amount           = (int) $payment->amount;
    // 1. کش یکپارچه تنظیمات
    $cards_data       = kando_get_option( 'kando_pardakhtyar_cards', [] );
    $payment_text     = kando_get_option( 'kando_pardakhtyar_text', '' );
    $created_time     = strtotime( $payment->created_at );
    $expire_timestamp = $created_time + ( 20 * 60 );

    $expire_date_string_js = date( "Y m d H:i:s", $expire_timestamp );
    $seconds_remaining = $expire_timestamp - time();

    $formatted_price_array = priceController::kandoFormatPrice( $amount, false );
    $amount_display        = $formatted_price_array['price_formatted'];
    $amount_raw            = $formatted_price_array['price']*10;

    if ( $seconds_remaining <= 0 && (int) $payment->status === 0 ) {
        $wpdb->update( $wpdb->prefix . 'samyar_payments', [ 'status' => 2 ], [ 'id' => $payment_id ] );
        $return_url = home_url( 'dashboard/?action=add-credit' );
        echo '<div class="woocommerce-error">' . sprintf(
                esc_html__( 'This payment request has expired. Please go back and create a new request. <a href="%s">Go Back</a>', SAMYAR_TEXT_DOMAIN ),
                esc_url( $return_url )
            ) . '</div>';
        return;
    }
} else {
    if ( isset( $_GET['amount'] ) ) {
        $amount = esc_attr($_GET['amount']);
    } else {
        $amount = "";
    }
    // 2. کش یکپارچه تنظیمات کارت‌ها
    $card_bank           = kando_get_option( 'card-bank', '' );
    $card_name           = kando_get_option( 'card-name', '' );
    $card_number         = kando_get_option( 'card-number', '' );
    $card_account_number = kando_get_option( 'card-account-number', '' );
    $card_shaba_number   = kando_get_option( 'card-shaba-number', '' );

    // ---- حالت فرم (ساده / کلاسیک) ----
    $form_mode    = ( kando_get_option( 'cart-to-cart-form-mode', 'simple' ) === 'classic' ) ? 'classic' : 'simple';
    $use_receipt  = (int) kando_get_option( 'cart-to-cart-receipt-enabled', 1 );
    $use_tracking = (int) kando_get_option( 'cart-to-cart-tracking-enabled', 1 );
    if ( ! $use_receipt && ! $use_tracking ) {
        $use_receipt = 1; // اگر هر دو خاموش باشند، رسید اجباری است
    }
    $c2c_max_mb    = max( 1, min( 10, (int) kando_get_option( 'cart-to-cart-receipt-max-mb', 3 ) ) );
    $c2c_payment   = null;
    $c2c_need_card = false;
    $c2c_cards     = [];

    if ( $form_mode === 'simple' ) {
        global $wpdb;
        $c2c_payment = $wpdb->get_row( $wpdb->prepare(
                "SELECT id, amount, status FROM {$wpdb->prefix}samyar_payments WHERE id = %d AND uid = %d AND gateway = 'card_to_card' LIMIT 1",
                $payment_id,
                get_current_user_id()
        ) );

        // شاهکار: کارت مبدأ تأییدشده وقتی لازم است که سرور هم آن را الزامی می‌کند
        if ( function_exists( 'kando_shahkar_get_option' ) && function_exists( 'shahkar_verified_cards' )
             && (int) kando_shahkar_get_option( 'enable-shahkar-system', 0 )
             && (int) kando_shahkar_get_option( 'enable-verified-card', 1 )
             && ! ( (int) kando_shahkar_get_option( 'already-been-auth', 0 ) && (int) get_user_meta( get_current_user_id(), 'approve_auth_account', true ) ) ) {
            $c2c_need_card = true;
            $c2c_cards     = (array) shahkar_verified_cards();
        }
    }
}
?>
<div class="wrapper">
    <div class="cart-inner-holder">
        <div class="woocommerce">
            <div class="woocommerce cardtocard">
                <?php if ( ! $is_automatic ): ?>
                    <p><?php _e( "After uploading the deposit slip or tracking code, the system will not automatically credit your account. You need to wait for your deposit to be confirmed. Therefore, avoid re-uploading the same slip.", SAMYAR_TEXT_DOMAIN ); ?></p>
                <?php endif; ?>
                <h2><?php _e( "Deposit Information", SAMYAR_TEXT_DOMAIN ); ?></h2>

                <?php if ( $is_automatic ): ?>
                    <?php
                    if ( (int) $payment->status === 1 ) {
                        $return_url = home_url( 'dashboard/?action=add-credit' );
                        echo '<div class="woocommerce-message notice notice-success" style="padding-top: 20px; padding-bottom: 20px;">' .
                             esc_html__( 'This payment has already been successfully confirmed.', SAMYAR_TEXT_DOMAIN ) .
                             '<br><a href="' . esc_url( $return_url ) . '" class="button" style="margin-top: 15px;">' . esc_html__( 'Back to Dashboard', SAMYAR_TEXT_DOMAIN ) . '</a>' .
                             '</div>';
                    } else {
                        ?>
                        <table class="cardtocard-table shop_table shop_table_responsive" id="cardtocard-table" cellspacing="0">
                            <thead>
                            <tr>
                                <th><?php _e( "Bank Name", SAMYAR_TEXT_DOMAIN ); ?></th>
                                <th><?php _e( "Account Holder Name", SAMYAR_TEXT_DOMAIN ); ?></th>
                                <th><?php _e( "Card Number", SAMYAR_TEXT_DOMAIN ); ?></th>
                                <th><?php _e( "Action", SAMYAR_TEXT_DOMAIN ); ?></th>
                            </tr>
                            </thead>
                            <tbody class="accounts">
                            <?php if ( empty( $cards_data ) || ! is_array( $cards_data ) ): ?>
                                <tr><td colspan="4"><?php esc_html_e( 'No destination card number has been set in the Pay-Helper settings.', SAMYAR_TEXT_DOMAIN ); ?></td></tr>
                            <?php else: ?>
                                <?php foreach ( $cards_data as $card ):
                                    $card_number = isset( $card['number'] ) ? esc_html($card['number']) : '';
                                    $card_bank = isset( $card['bank'] ) ? esc_html($card['bank']) : '';
                                    $card_owner = isset( $card['owner'] ) ? esc_html($card['owner']) : '';
                                    if ( empty( $card_number ) ) { continue; }
                                    ?>
                                    <tr class="account">
                                        <td data-title="<?php esc_attr_e( "Bank Name", SAMYAR_TEXT_DOMAIN ); ?>"><?php echo esc_html( $card_bank ); ?></td>
                                        <td data-title="<?php esc_attr_e( "Account Holder Name", SAMYAR_TEXT_DOMAIN ); ?>"><?php echo esc_html( $card_owner ); ?></td>
                                        <td data-title="<?php esc_attr_e( "Card Number", SAMYAR_TEXT_DOMAIN ); ?>"><?php echo esc_html( $card_number ); ?></td>
                                        <td data-title="<?php esc_attr_e( "Action", SAMYAR_TEXT_DOMAIN ); ?>">
                                            <button class="button button-blue kando-copy-btn" data-copy="<?php echo esc_attr( $card_number ); ?>"><?php _e( 'Copy', SAMYAR_TEXT_DOMAIN ); ?></button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                            </tbody>
                        </table>

                        <div id="cardtocard-anchor"></div>

                        <div id="kando-pardakhtyar-payment-box" style="max-width:565px; margin: 20px auto; text-align: center; border: 1px dashed #ccc; padding: 20px;">
                            <input type="hidden" id="kando_payment_id" value="<?php echo esc_attr( $payment_id ); ?>">
                            <input type="hidden" id="kando_ajax_url" value="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>">
                            <input type="hidden" id="kando_dashboard_url" value="<?php echo esc_url( home_url( 'dashboard/?action=add-credit' ) ); ?>">

                            <p style="font-size: 1.2em;"><?php _e( 'Amount to Pay (Pay-Helper):', SAMYAR_TEXT_DOMAIN ); ?></p>
                            <div class="price-box">
                                <span id="kando-amount-to-copy"><?php echo esc_html( $amount_display ); ?></span>
                                <button class="button button-blue kando-copy-btn" data-copy="<?php echo esc_attr( $amount_raw ); ?>"><?php _e( 'Copy Amount', SAMYAR_TEXT_DOMAIN ); ?></button>
                            </div>

                            <div id="kando-countdown-timer-wrapper" style="font-size: 1.1em; color: #D32F2F; margin-bottom: 20px; font-weight: bold;"></div>

                            <div id="kando-payment-instructions"><?php echo nl2br( esc_html( $payment_text ) ); ?></div>

                            <div id="kando-payment-result" style="display: none; margin-top: 15px;"></div>

                            <button type="button" name="kando_check_status_btn" class="button button-primary kt-ajax-button alt" id="kando_check_status_btn" style="margin-top: 20px; padding: 10px 20px; font-size: 1.2em;">
                                <?php _e( 'Check Transaction Status', SAMYAR_TEXT_DOMAIN ); ?>
                            </button>
                            <a class="cancel btn wc-forward button" style="margin-top: 20px;" href="<?php echo esc_url( home_url( 'dashboard/?action=add-credit' ) ); ?>" data-wpel-link="internal"><?php _e( "Back", SAMYAR_TEXT_DOMAIN ); ?></a>
                        </div>
                    <?php } ?>
                <?php elseif ( $form_mode === 'simple' ): ?>
                    <?php if ( ! $c2c_payment || ! in_array( (int) $c2c_payment->status, [ 0, 1, 2 ], true ) ): ?>
                        <div class="woocommerce-error"><?php esc_html_e( 'Payment information not found. Please return to the add credit page.', SAMYAR_TEXT_DOMAIN ); ?></div>
                        <a class="cancel btn wc-forward button" href="<?php echo esc_url( home_url( 'dashboard/?action=add-credit' ) ); ?>" data-wpel-link="internal"><?php _e( "Back", SAMYAR_TEXT_DOMAIN ); ?></a>
                    <?php elseif ( (int) $c2c_payment->status !== 0 ): ?>
                        <div class="woocommerce-message notice notice-success" style="padding-top: 20px; padding-bottom: 20px;">
                            <?php echo esc_html( (int) $c2c_payment->status === 1
                                ? __( 'This payment has already been successfully confirmed.', SAMYAR_TEXT_DOMAIN )
                                : __( 'Your request has already been submitted and is being processed.', SAMYAR_TEXT_DOMAIN ) ); ?>
                            <br><a href="<?php echo esc_url( home_url( 'dashboard/?action=add-credit' ) ); ?>" class="button" style="margin-top: 15px;"><?php _e( "Back", SAMYAR_TEXT_DOMAIN ); ?></a>
                        </div>
                    <?php elseif ( $c2c_need_card && empty( $c2c_cards ) ): ?>
                        <div class="woocommerce-error">
                            <?php esc_html_e( 'You need to register a verified bank card before using card-to-card.', SAMYAR_TEXT_DOMAIN ); ?>
                            <a href="<?php echo esc_url( home_url( 'dashboard/?action=authentication' ) ); ?>"><?php esc_html_e( 'Go to authentication', SAMYAR_TEXT_DOMAIN ); ?></a>
                        </div>
                        <a class="cancel btn wc-forward button" href="<?php echo esc_url( home_url( 'dashboard/?action=add-credit' ) ); ?>" data-wpel-link="internal"><?php _e( "Back", SAMYAR_TEXT_DOMAIN ); ?></a>
                    <?php else: ?>
                        <?php
                        $c2c_amount_val  = (float) $c2c_payment->amount;
                        $c2c_amount_show = number_format_i18n( $c2c_amount_val, floor( $c2c_amount_val ) == $c2c_amount_val ? 0 : 2 );
                        $c2c_copy_rows   = [
                            [ __( "Card Number", SAMYAR_TEXT_DOMAIN ), (string) $card_number ],
                            [ __( "Account Number", SAMYAR_TEXT_DOMAIN ), (string) $card_account_number ],
                            [ __( "IBAN", SAMYAR_TEXT_DOMAIN ), (string) $card_shaba_number ],
                        ];
                        ?>
                        <table class="cardtocard-table shop_table" id="cardtocard-table" cellspacing="0">
                            <tbody class="accounts">
                            <?php if ( ! empty( $card_bank ) ): ?>
                                <tr><th><?php _e( "Bank Name", SAMYAR_TEXT_DOMAIN ); ?></th><td><?php echo esc_html( $card_bank ); ?></td></tr>
                            <?php endif; ?>
                            <?php if ( ! empty( $card_name ) ): ?>
                                <tr><th><?php _e( "Account Holder Name", SAMYAR_TEXT_DOMAIN ); ?></th><td><?php echo esc_html( $card_name ); ?></td></tr>
                            <?php endif; ?>
                            <?php foreach ( $c2c_copy_rows as $c2c_row ): ?>
                                <?php if ( $c2c_row[1] === '' ) { continue; } ?>
                                <tr>
                                    <th><?php echo esc_html( $c2c_row[0] ); ?></th>
                                    <td><span dir="ltr"><?php echo esc_html( $c2c_row[1] ); ?></span>
                                        <button type="button" class="button button-blue kando-copy-btn" data-copy="<?php echo esc_attr( $c2c_row[1] ); ?>"><?php _e( 'Copy', SAMYAR_TEXT_DOMAIN ); ?></button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <tr>
                                <th><?php _e( "Amount to deposit", SAMYAR_TEXT_DOMAIN ); ?></th>
                                <td><strong><?php echo esc_html( $c2c_amount_show ); ?></strong> <?php kando_get_currency_base_text( true ); ?>
                                    <button type="button" class="button button-blue kando-copy-btn" data-copy="<?php echo esc_attr( $c2c_amount_val ); ?>"><?php _e( 'Copy Amount', SAMYAR_TEXT_DOMAIN ); ?></button>
                                </td>
                            </tr>
                            </tbody>
                        </table>

                        <div id="cardtocard-anchor"></div>

                        <form action="" method="POST" enctype="multipart/form-data" style="max-width:565px;"
                              class="cardtocard-checkout-form woocommerce-checkout" id="cardtocard-simple-form">
                            <input type="hidden" name="payment_id" value="<?php echo esc_attr( $payment_id ); ?>">

                            <?php if ( $use_receipt && $use_tracking ): ?>
                                <p><?php esc_html_e( 'Upload the receipt or enter the tracking code (one is enough).', SAMYAR_TEXT_DOMAIN ); ?></p>
                            <?php endif; ?>

                            <?php if ( $use_receipt ): ?>
                                <p class="form-row form-row-wide clear-both">
                                    <label for="cardtocard_receipt">
                                        <?php _e( "Deposit receipt", SAMYAR_TEXT_DOMAIN ); ?>
                                        <?php if ( ! $use_tracking ): ?><abbr class="required" title="<?php _e( "Required", SAMYAR_TEXT_DOMAIN ); ?>">*</abbr><?php endif; ?>
                                    </label>
                                    <input type="file" name="new-ticket-form-file" id="cardtocard_receipt" accept="image/png,image/jpeg,image/gif" style="display:none">
                                    <span class="kp-dropzone" id="cardtocard_receipt_zone" role="button" tabindex="0" data-error="<?php echo esc_attr__( 'Only GIF, JPEG and PNG images are allowed.', SAMYAR_TEXT_DOMAIN ); ?>">
    <span class="kp-dropzone-idle">
        <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M12 16V4m0 0l-4 4m4-4l4 4"/><path d="M4 16v3a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-3"/></svg>
        <span class="kp-dropzone-text"><?php _e( 'Drag and drop your file here, or click to choose', SAMYAR_TEXT_DOMAIN ); ?></span>
    </span>
    <span class="kp-dropzone-file">
        <span class="kp-dropzone-thumb"></span>
        <span class="kp-dropzone-info"><span class="kp-dropzone-name"></span><span class="kp-dropzone-size"></span></span>
        <button type="button" class="kp-dropzone-remove" aria-label="<?php esc_attr_e( 'Remove file', SAMYAR_TEXT_DOMAIN ); ?>">&times;</button>
    </span>
    <span class="kp-dropzone-error"></span>
</span>
                                    <small><?php echo esc_html( sprintf( __( 'Allowed formats: JPG, PNG, GIF. Maximum size: %d MB.', SAMYAR_TEXT_DOMAIN ), $c2c_max_mb ) ); ?></small>
                                    <style>
                                        .kp-dropzone{display:block;margin-top:8px;padding:18px 16px;border:2px dashed #b9c2d0;border-radius:12px;background:rgba(120,140,170,.06);text-align:center;cursor:pointer;box-sizing:border-box;transition:border-color .2s,background .2s}
                                        .kp-dropzone:hover,.kp-dropzone:focus,.kp-dropzone.is-dragover{border-color:#2f7bff;background:rgba(47,123,255,.08);outline:none}
                                        .kp-dropzone-idle{display:flex;flex-direction:column;align-items:center;gap:6px;opacity:.85}
                                        .kp-dropzone-file{display:none;align-items:center;gap:12px;text-align:start}
                                        .kp-dropzone.has-file .kp-dropzone-idle{display:none}
                                        .kp-dropzone.has-file .kp-dropzone-file{display:flex}
                                        .kp-dropzone-thumb img{width:56px;height:56px;object-fit:cover;border-radius:8px;display:block}
                                        .kp-dropzone-info{flex:1;min-width:0;display:flex;flex-direction:column}
                                        .kp-dropzone-name{direction:ltr;text-align:start;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-weight:600}
                                        .kp-dropzone-size{font-size:12px;opacity:.7}
                                        .kp-dropzone-remove{width:30px;height:30px;line-height:26px;padding:0;border:0;border-radius:50%;background:#e5484d;color:#fff;font-size:20px;cursor:pointer}
                                        .kp-dropzone-error{display:block;color:#e5484d;font-size:12px;margin-top:6px}
                                        .kp-dropzone-error:empty{display:none}
                                    </style>
                                </p>
                            <?php endif; ?>

                            <?php if ( $use_tracking ): ?>
                                <p class="form-row form-row-wide clear-both">
                                    <label for="cardtocard_trans_id">
                                        <?php _e( "Tracking ID", SAMYAR_TEXT_DOMAIN ); ?>
                                        <?php if ( ! $use_receipt ): ?><abbr class="required" title="<?php _e( "Required", SAMYAR_TEXT_DOMAIN ); ?>">*</abbr><?php endif; ?>
                                    </label>
                                    <input type="text" name="cardtocard_trans_id" id="cardtocard_trans_id" class="input-text" dir="ltr" value="">
                                </p>
                            <?php endif; ?>

                            <?php if ( $c2c_need_card && ! empty( $c2c_cards ) ): ?>
                                <p class="form-row form-row-wide clear-both">
                                    <label for="selected_card">
                                        کارت مبدأ (از کارت‌های تأییدشده شما)
                                        <abbr class="required" title="<?php _e( 'Required', SAMYAR_TEXT_DOMAIN ); ?>">*</abbr>
                                    </label>
                                    <select name="selected_card" id="selected_card" class="state_select" required>
                                        <option value=""><?php _e( 'یک کارت انتخاب کنید', SAMYAR_TEXT_DOMAIN ); ?></option>
                                        <?php foreach ( $c2c_cards as $c2c_card ): ?>
                                            <option value="<?php echo esc_attr( $c2c_card['number'] ); ?>"><?php echo esc_html( $c2c_card['masked_number'] ); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </p>
                            <?php endif; ?>

                            <p class="form-row form-row-wide clear-both">
                                <label for="cardtocard_note_text"><?php _e( "Description", SAMYAR_TEXT_DOMAIN ); ?></label>
                                <textarea name="cardtocard_note_text" id="cardtocard_note_text" class="input-text"
                                          placeholder="<?php _e( "Additional details", SAMYAR_TEXT_DOMAIN ); ?>"></textarea>
                            </p>

                            <p class="form-row form-row-wide clear-both">
                                <button type="submit" name="cardtocard_submit" class="button button-green kt-ajax-button alt" id="cardtocard_payment_button">
                                    <?php _e( "Submit", SAMYAR_TEXT_DOMAIN ); ?>
                                </button>
                                <a class="cancel btn wc-forward button" href="<?php echo esc_url( home_url( 'dashboard/?action=add-credit' ) ); ?>" data-wpel-link="internal"><?php _e( "Back", SAMYAR_TEXT_DOMAIN ); ?></a>
                            </p>
                        </form>
                    <?php endif; ?>
                <?php else: ?>
                    <table class="cardtocard-table shop_table shop_table_responsive" id="cardtocard-table" cellspacing="0">
                        <thead>
                        <tr>
                            <th><?php _e( "Bank Name", SAMYAR_TEXT_DOMAIN ); ?></th>
                            <th><?php _e( "Account Holder Name", SAMYAR_TEXT_DOMAIN ); ?></th>
                            <th><?php _e( "Account Number", SAMYAR_TEXT_DOMAIN ); ?></th>
                            <th><?php _e( "Card Number", SAMYAR_TEXT_DOMAIN ); ?></th>
                            <th><?php _e( "IBAN", SAMYAR_TEXT_DOMAIN ); ?></th>
                        </tr>
                        </thead>
                        <tbody class="accounts">
                        <tr class="account">
                            <td data-title="<?php esc_attr_e( "Bank Name", SAMYAR_TEXT_DOMAIN ); ?>"><?php echo esc_html( $card_bank ); ?></td>
                            <td data-title="<?php esc_attr_e( "Account Holder Name", SAMYAR_TEXT_DOMAIN ); ?>"><?php echo esc_html( $card_name ); ?></td>
                            <td data-title="<?php esc_attr_e( "Account Number", SAMYAR_TEXT_DOMAIN ); ?>"><?php echo esc_html( $card_account_number ); ?></td>
                            <td data-title="<?php esc_attr_e( "Card Number", SAMYAR_TEXT_DOMAIN ); ?>"><?php echo esc_html( $card_number ); ?></td>
                            <td data-title="<?php esc_attr_e( "IBAN", SAMYAR_TEXT_DOMAIN ); ?>"><?php echo esc_html( $card_shaba_number ); ?></td>
                        </tr>
                        </tbody>
                    </table>

                    <div id="cardtocard-anchor"></div>

                    <form action="" method="POST" style="max-width:565px;"
                          class="cardtocard-checkout-form woocommerce-checkout" id="cardtocard-checkout-form">
                        <input type="hidden" name="payment_id"
                               value="<?= ! empty( $_GET['payment_id'] ) ? $_GET['payment_id'] : '' ?>">

                        <!-- Payment Method -->
                        <p id="cardtocard_type_select" class="form-row form-row-wide clear-both">
                            <label for="cardtocard_type"
                                   class="cardtocard_type_select_label cardtocard_field cardtocard_label">
								<?php _e( "Payment Method", SAMYAR_TEXT_DOMAIN ); ?> <abbr class="required"
                                                                                           title="<?php _e( "Required", SAMYAR_TEXT_DOMAIN ); ?>">*</abbr>
                            </label>

                            <label for="cardtocard_type_shetab"
                                   class="cardtocard_type_label cardtocard_type_shetab_label">
                                <input type="radio" name="cardtocard_type" id="cardtocard_type_shetab"
                                       class="cardtocard_type"
                                       value="shetab" checked="checked">
								<?php _e( "Card to Card", SAMYAR_TEXT_DOMAIN ); ?>
                            </label>

                            <label for="cardtocard_type_hesab"
                                   class="cardtocard_type_label cardtocard_type_hesab_label">
                                <input type="radio" name="cardtocard_type" id="cardtocard_type_hesab"
                                       class="cardtocard_type"
                                       value="hesab">
								<?php _e( "Bank Transfer", SAMYAR_TEXT_DOMAIN ); ?>
                            </label>

                            <label for="cardtocard_type_paya"
                                   class="cardtocard_type_label cardtocard_type_paya_label">
                                <input type="radio" name="cardtocard_type" id="cardtocard_type_paya"
                                       class="cardtocard_type"
                                       value="paya">
								<?php _e( "Paya Deposit", SAMYAR_TEXT_DOMAIN ); ?>
                            </label>
                        </p>

                        <!-- Bank Transfer -->

                        <p id="cardtocard_to_hesab_select" class="form-row form-row-wide clear-both">
                            <label for="cardtocard_to_hesab"
                                   class="cardtocard_to_hesab_label cardtocard_field cardtocard_label">
								<?php _e( "Deposited to Account", SAMYAR_TEXT_DOMAIN ); ?> <abbr class="required"
                                                                                                 title="<?php _e( "Required", SAMYAR_TEXT_DOMAIN ); ?>">*</abbr>
                            </label>

                            <select id="cardtocard_to_hesab" name="cardtocard_to_hesab"
                                    class="state_select cardtocard_to_hesab cardtocard_to_hesab_select cardtocard_field">
                                <option value=""><?php _e( "Account Number", SAMYAR_TEXT_DOMAIN ); ?></option>
                                <option value="<?= $card_account_number ?> (<?= $card_name ?>)"><?= $card_account_number ?>
                                    (<?= $card_name ?>)
                                </option>
                            </select>
                        </p>

                        <p id="cardtocard_from_hesab" class="form-row form-row-wide clear-both">
                            <label for="cardtocard_from_hesab"
                                   class="cardtocard_from_hesab_label cardtocard_field cardtocard_label">
								<?php _e( "Your Account Number", SAMYAR_TEXT_DOMAIN ); ?> <abbr class="required"
                                                                                                title="<?php _e( "Required", SAMYAR_TEXT_DOMAIN ); ?>">*</abbr>
                            </label>
                            <input type="text" name="cardtocard_from_hesab[]" id="cardtocard_from_hesab"
                                   class="input-text cardtocard_from_hesab cardtocard_from_hesab_focus cardtocard_field"
                                   style="float:left;max-width:350px;text-align:center !important;margin:5px;"
                                   value="">
                        </p>

                        <!-- Paya Deposit -->

                        <!-- Paya Deposit -->
                        <p id="cardtocard_to_paya_select" class="form-row form-row-wide clear-both">
                            <label for="cardtocard_to_paya"
                                   class="cardtocard_to_paya_label cardtocard_field cardtocard_label">
								<?php _e( "Deposited to IBAN", SAMYAR_TEXT_DOMAIN ); ?> <abbr class="required"
                                                                                              title="<?php _e( "Required", SAMYAR_TEXT_DOMAIN ); ?>">*</abbr>
                            </label>

                            <select id="cardtocard_to_paya" name="cardtocard_to_paya"
                                    class="state_select cardtocard_to_paya cardtocard_to_paya_select cardtocard_field">
                                <option value=""><?php _e( "IBAN Number", SAMYAR_TEXT_DOMAIN ); ?></option>
                                <option value="<?= $card_shaba_number ?> (<?= $card_name ?>)"><?= $card_shaba_number ?>
                                    (<?= $card_name ?>)
                                </option>
                            </select>
                        </p>

                        <p id="cardtocard_from_paya" class="form-row form-row-wide clear-both">
                            <label for="cardtocard_from_paya"
                                   class="cardtocard_from_paya_label cardtocard_field cardtocard_label">
								<?php _e( "Your IBAN Number", SAMYAR_TEXT_DOMAIN ); ?> <abbr class="required"
                                                                                             title="<?php _e( "Required", SAMYAR_TEXT_DOMAIN ); ?>">*</abbr>
                            </label>
                            <input type="text" name="cardtocard_from_paya[]" id="cardtocard_from_paya"
                                   class="input-text cardtocard_from_paya cardtocard_from_paya_focus cardtocard_field"
                                   style="float:left;max-width:350px;text-align:center !important;margin:5px;"
                                   value="">
                        </p>

                        <!-- Card to Card Deposit -->
                        <p id="cardtocard_to_shetab_select" class="form-row form-row-wide clear-both">
                            <label for="cardtocard_to_shetab"
                                   class="cardtocard_to_shetab_label cardtocard_field cardtocard_label">
								<?php _e( "Deposited to Card", SAMYAR_TEXT_DOMAIN ); ?> <abbr class="required"
                                                                                              title="<?php _e( "Required", SAMYAR_TEXT_DOMAIN ); ?>">*</abbr>
                            </label>

                            <select id="cardtocard_to_shetab" name="cardtocard_to_shetab"
                                    class="state_select cardtocard_to_shetab cardtocard_to_shetab_select cardtocard_field">
                                <option value=""><?php _e( "Card Number", SAMYAR_TEXT_DOMAIN ); ?></option>
                                <option value="<?= $card_number ?> (<?= $card_name ?>)"><?= $card_number ?>
                                    (<?= $card_name ?>)
                                </option>
                            </select>
                        </p>

                        <!-- Card Number -->
                        <p id="cardtocard_from_shetab" class="form-row form-row-wide clear-both">
                            <label for="cardtocard_from_shetab"
                                   class="cardtocard_from_shetab_label cardtocard_field cardtocard_label">
								<?php _e( "Last 4 digits of your card number", SAMYAR_TEXT_DOMAIN ); ?> <abbr
                                        class="required"
                                        title="<?php _e( "Required", SAMYAR_TEXT_DOMAIN ); ?>">*</abbr>
                            </label>

                            <input type="text" name="cardtocard_from_shetab[]" id="cardtocard_from_shetab"
                                   class="input-text cardtocard_from_shetab cardtocard_from_shetab_focus cardtocard_field"
                                   style="float:left;max-width:350px;text-align:center !important;margin:5px;"
                                   value="" maxlength="4">
                        </p>

                        <!--بانک واریز کننده-->

                        <!-- Tracking Number -->
                        <p id="cardtocard_trans" class="form-row form-row-wide clear-both">
                            <label for="cardtocard_trans_id"
                                   class="cardtocard_trans_id_label cardtocard_field cardtocard_label">
								<?php _e( "Tracking ID", SAMYAR_TEXT_DOMAIN ); ?> <abbr class="required"
                                                                                        title="<?php _e( "Required", SAMYAR_TEXT_DOMAIN ); ?>">*</abbr>
                            </label>

                            <input type="text" name="cardtocard_trans_id" id="cardtocard_trans_id"
                                   class="input-text cardtocard_trans_id cardtocard_field"
                                   style="float:left;max-width:350px;text-align:center !important;margin:5px;"
                                   value="" placeholder="">
                        </p>

                        <!-- Amount -->
                        <p id="cardtocard_price" class="form-row form-row-wide clear-both">
                            <label for="cardtocard_price_amount"
                                   class="cardtocard_price_amount_label cardtocard_field cardtocard_label">
								<?php _e( "Amount in", SAMYAR_TEXT_DOMAIN ); ?> <?php kando_get_currency_base_text( true ); ?>
                                <abbr class="required" title="<?php _e( "Required", SAMYAR_TEXT_DOMAIN ); ?>">*</abbr>
                            </label>

                            <input type="text" name="cardtocard_price_amount" id="cardtocard_price_amount"
                                   class="input-text cardtocard_price_amount cardtocard_field"
                                   style="float:left;max-width:350px;text-align:center !important;margin:5px;"
                                   value="<?= esc_attr( $amount ) ?>" placeholder="">
                        </p>

                        <!-- Date -->
                        <div id="cardtocard_date" class="form-row form-row-wide clear-both">
                            <label for="cardtocard_day"
                                   class="cardtocard_date_label cardtocard_field cardtocard_label">
								<?php _e( "Date", SAMYAR_TEXT_DOMAIN ); ?> <abbr class="required"
                                                                                 title="<?php _e( "Required", SAMYAR_TEXT_DOMAIN ); ?>">*</abbr>
                            </label>

                            <input type="text" name="cardtocard_year" id="cardtocard_year"
                                   class="input-text cardtocard_year cardtocard_field"
                                   style="float:left;width:110px;text-align:center !important;"
                                   maxlength="4" value="" placeholder="<?php _e( "Year", SAMYAR_TEXT_DOMAIN ); ?>">

                            <div class="cardtocard_month_wrap"
                                 style="display:inline-table;width:110px;float: left;">
                                <select id="cardtocard_month" name="cardtocard_month"
                                        class="state_select cardtocard_month cardtocard_date_select cardtocard_field"
                                        title="">
                                    <option value=""><?php _e( "Month", SAMYAR_TEXT_DOMAIN ); ?></option>
                                    <option value="فروردین"><?php _e( "Farvardin", SAMYAR_TEXT_DOMAIN ); ?></option>
                                    <option value="اردیبهشت"><?php _e( "Ordibehesht", SAMYAR_TEXT_DOMAIN ); ?></option>
                                    <option value="خرداد"><?php _e( "Khordad", SAMYAR_TEXT_DOMAIN ); ?></option>
                                    <option value="تیر"><?php _e( "Tir", SAMYAR_TEXT_DOMAIN ); ?></option>
                                    <option value="مرداد"><?php _e( "Mordad", SAMYAR_TEXT_DOMAIN ); ?></option>
                                    <option value="شهریور"><?php _e( "Shahrivar", SAMYAR_TEXT_DOMAIN ); ?></option>
                                    <option value="مهر"><?php _e( "Mehr", SAMYAR_TEXT_DOMAIN ); ?></option>
                                    <option value="آبان"><?php _e( "Aban", SAMYAR_TEXT_DOMAIN ); ?></option>
                                    <option value="آذر"><?php _e( "Azar", SAMYAR_TEXT_DOMAIN ); ?></option>
                                    <option value="دی"><?php _e( "Day", SAMYAR_TEXT_DOMAIN ); ?></option>
                                    <option value="بهمن"><?php _e( "Bahman", SAMYAR_TEXT_DOMAIN ); ?></option>
                                    <option value="اسفند"><?php _e( "Esfand", SAMYAR_TEXT_DOMAIN ); ?></option>
                                </select>
                            </div>


                            <div class="cardtocard_day_wrap"
                                 style="display:inline-table;width:110px;float: left;">
                                <select id="cardtocard_day" name="cardtocard_day"
                                        class="state_select cardtocard_day cardtocard_date_select cardtocard_field">
                                    <option value=""><?php _e( "Day", SAMYAR_TEXT_DOMAIN ); ?></option>
									<?php for ( $i = 1; $i <= 31; $i ++ ): ?>
                                        <option value="<?= $i ?>"><?= $i ?></option>
									<?php endfor; ?>
                                </select>
                            </div>
                        </div>


                        <!-- Time -->


                        <!-- Additional Description -->
                        <p id="cardtocard_note" class="form-row form-row-wide clear-both">
                            <label for="cardtocard_note_text"
                                   class="cardtocard_note_text_label cardtocard_field cardtocard_label">
								<?php _e( "Description", SAMYAR_TEXT_DOMAIN ); ?> </label>

                            <textarea name="cardtocard_note_text" id="cardtocard_note_text"
                                      class="input-text cardtocard_note_text cardtocard_field"
                                      style="float:left;max-width:350px;margin:5px;"
                                      placeholder="<?php _e( "Additional details", SAMYAR_TEXT_DOMAIN ); ?>"></textarea>
                        </p>

	                    <?php
	                    // ========== بخش انتخاب کارت مبدأ (فقط وقتی شاهکار فعال باشد) ==========
	                    $enable_shahkar_system = function_exists('kando_shahkar_get_option')
		                    ? (int) kando_shahkar_get_option('enable-shahkar-system', 0)
		                    : 0;
	                    $enable_verified_card = function_exists('kando_shahkar_get_option')
		                    ? (int) kando_shahkar_get_option('enable-verified-card', 1)
		                    : 0;

	                    if ($enable_shahkar_system && $enable_verified_card && function_exists('shahkar_verified_cards')) :
		                    $user_cards = shahkar_verified_cards();
		                    if (!empty($user_cards) && is_array($user_cards)) :
			                    ?>
                                <p id="cardtocard_selected_card_wrap" class="form-row form-row-wide clear-both">
                                    <label for="selected_card" class="cardtocard_field cardtocard_label">
                                        کارت مبدأ (از کارت‌های تأییدشده شما)
                                        <abbr class="required" title="<?php _e('Required', SAMYAR_TEXT_DOMAIN); ?>">*</abbr>
                                    </label>
                                    <select name="selected_card" id="selected_card"
                                            class="state_select cardtocard_field"
                                            style="float:left;max-width:350px;margin:5px;"
                                            required>
                                        <option value=""><?php _e('یک کارت انتخاب کنید', SAMYAR_TEXT_DOMAIN); ?></option>
					                    <?php foreach ($user_cards as $card) : ?>
                                            <option value="<?php echo esc_attr($card['number']); ?>">
							                    <?php echo esc_html($card['masked_number']); ?>
                                            </option>
					                    <?php endforeach; ?>
                                    </select>
                                </p>
		                    <?php
		                    endif;
	                    endif;
	                    // ======================================================================
	                    ?>

                        <br/>
                        <p class="form-row form-row-wide clear-both">
                            <button type="submit" name="cardtocard_submit"
                                    class="button button-green kt-ajax-button alt"
                                    id="cardtocard_payment_button">
								<?php _e( "Submit", SAMYAR_TEXT_DOMAIN ); ?>
                            </button>
                            <a class="cancel btn wc-forward button"
                               href="<?= home_url( 'dashboard/?action=add-credit' ) ?>"
                               data-wpel-link="internal">
								<?php _e( "Back", SAMYAR_TEXT_DOMAIN ); ?>
                            </a>
                        </p>
                    </form>
				<?php endif; ?>

            </div>

            <style type="text/css">
                .cardtocard-table * {
                    text-align: center;
                }

                .cardtocard-table {
                    width: 100%
                }

                .cardtocard_field {
                    margin: 5px;
                    float: left;
                }

                .cardtocard_label {
                    float: right;
                    width: 100%;
                    max-width: 186px;
                }

                .cardtocard_type_label {
                    float: right;
                }

                .cardtocard_type_label {
                    display: inline;
                    margin: 5px;
                }

                .cardtocard_type_container {
                    float: left;
                    text-align: center;
                }

                .cardtocard_date_select {
                    width: 110px !important;
                }

                .cardtocard_to_shetab_select, .cardtocard_to_hesab_select, .cardtocard_to_paya_select {
                    max-width: 350px !important;
                }

                .clear-both {
                    clear: both;
                }

                @media (max-width: 545px) {
                    .cardtocard_type_label {
                        width: 100%;
                        margin-right: 0 !important;
                    }
                }

                @media (max-width: 606px) {
                    .cardtocard_date_select {
                        width: 100% !important;
                        max-width: 350px;
                    }

                    .cardtocard_year {
                        width: 100% !important;
                        max-width: 350px;
                    }

                    .cardtocard_day_wrap {
                        width: 100% !important;
                        max-width: 350px;
                    }

                    .cardtocard_month_wrap {
                        width: 100% !important;
                        max-width: 350px;
                    }
                }
            </style>
			<?php if ( ! $is_automatic && $form_mode === 'classic' ): ?>
                <script type="text/javascript">
                    jQuery(".cardtocard_from_shetab_focus").on('input', function () {
                        if (jQuery(this).val().length === parseInt(jQuery(this).attr('maxlength'))) {
                            jQuery(this).next(".cardtocard_from_shetab_focus").focus();
                        }
                    });
                    jQuery(".cardtocard_time").on('input', function () {
                        if (jQuery(this).val().length === parseInt(jQuery(this).attr('maxlength'))) {
                            jQuery(this).next(".cardtocard_time").focus();
                        }
                    });

                    function show_hide_cardtocart() {
                        if (jQuery('input[name="cardtocard_type"]:checked').val() === 'hesab') {
                            jQuery("#cardtocard_from_shetab").hide("slow");
                            jQuery("#cardtocard_from_hesab").show("slow");
                            jQuery("#cardtocard_from_paya").hide("slow");

                            jQuery("#cardtocard_to_shetab_select").hide("slow");
                            jQuery("#cardtocard_to_hesab_select").show("slow");
                            jQuery("#cardtocard_to_paya_select").hide("slow");
                        } else if (jQuery('input[name="cardtocard_type"]:checked').val() === 'paya') {
                            jQuery("#cardtocard_from_shetab").hide("slow");
                            jQuery("#cardtocard_from_hesab").hide("slow");
                            jQuery("#cardtocard_from_paya").show("slow");

                            jQuery("#cardtocard_to_shetab_select").hide("slow");
                            jQuery("#cardtocard_to_hesab_select").hide("slow");
                            jQuery("#cardtocard_to_paya_select").show("slow");
                        } else {
                            jQuery("#cardtocard_from_shetab").show("slow");
                            jQuery("#cardtocard_from_hesab").hide("slow");
                            jQuery("#cardtocard_from_paya").hide("slow");

                            jQuery("#cardtocard_to_shetab_select").show("slow");
                            jQuery("#cardtocard_to_hesab_select").hide("slow");
                            jQuery("#cardtocard_to_paya_select").hide("slow");
                        }
                    }

                    jQuery(document).ready(function (jQuery) {
                        show_hide_cardtocart();
                        jQuery('input[name="cardtocard_type"]').on("click", function () {
                            show_hide_cardtocart();
                        });
                    });
                    jQuery(document).on("click", "#cardtocard_payment_button", function () {
                        var $this = jQuery(this);

                        // ★ جلوگیری از اجرای مجدد تابع اگر دکمه در حال لودینگ است
                        if ($this.prop('disabled')) {
                            return false;
                        }

                        var cardtocard_from = document.getElementsByClassName('cardtocard_from_' + jQuery('input[name="cardtocard_type"]:checked').val()),
                            cardtocard_from = [].map.call(cardtocard_from, function (input) {
                                return input.value;
                            }).join('-');

                        // ★ غیرفعال کردن دکمه تا زمان دریافت پاسخ سرور
                        $this.prop('disabled', true);
                        $this.addClass('is-loading clicked');

                        jQuery.ajax({
                            url: kando_data.ajaxurl,
                            type: "POST",
                            data: {
                                action: "kando_cardtocard_submit",
                                cardtocard_type: jQuery('input[name="cardtocard_type"]:checked').val(),
                                payment_id: jQuery('input[name="payment_id"]').val(),
                                cardtocard_to: jQuery('select[name="cardtocard_to_' + jQuery('input[name="cardtocard_type"]:checked').val() + '"]').val(),
                                cardtocard_from: cardtocard_from,
                                cardtocard_bank_id: jQuery('input[name="cardtocard_bank_id"]').val(),
                                cardtocard_trans_id: jQuery('input[name="cardtocard_trans_id"]').val(),
                                cardtocard_price_amount: jQuery('input[name="cardtocard_price_amount"]').val(),
                                cardtocard_note_text: jQuery('textarea[name="cardtocard_note_text"]').val(),
                                cardtocard_date: jQuery('select[name="cardtocard_day"]').val() + "-" + jQuery('select[name="cardtocard_month"]').val() + "-" + jQuery('input[name="cardtocard_year"]').val(),
                                cardtocard_time: jQuery('input[name="cardtocard_hour"]').val() + ":" + jQuery('input[name="cardtocard_min"]').val() + ":" + jQuery('select[name="cardtocard_am_pm"]').val(),
                                selected_card: jQuery('#selected_card').length ? jQuery('#selected_card').val() : '',
                            },
                            success: function (response) {

                                if (response.success) {
                                    setTimeout(function () {
                                        Swal.fire({
                                            icon: 'success',
                                            html: response.data.message,
                                            showCloseButton: true,
                                            confirmButtonText: 'باشه',
                                        })
                                        window.location.href = response.data.redirect;
                                    }, 1000);
                                    return false;
                                } else {
                                    var errorHtml = '';
                                    if (typeof response.data === 'object' && response.data !== null) {
                                        errorHtml = response.data.message || JSON.stringify(response.data);
                                        if (response.data.footer_text && response.data.footer_link) {
                                            errorHtml += '<br><br><a href="' + response.data.footer_link + '" class="button button-blue" style="margin-top:10px;">' + response.data.footer_text + '</a>';
                                        }
                                    } else {
                                        errorHtml = response.data;
                                    }

                                    Swal.fire({
                                        title: 'خطایی رخ داده است',
                                        icon: 'error',
                                        html: errorHtml,
                                        showCloseButton: true,
                                        confirmButtonText: 'باشه',
                                    });

                                    var target = jQuery('#cardtocard_payment_button').closest('form');
                                    jQuery('.woocommerce-error, .woocommerce-message').remove();
                                    target.before(response);
                                    jQuery('html, body').animate({
                                        scrollTop: jQuery("#cardtocard-anchor").offset().top - 60
                                    }, 2000);

                                    // ★ در صورت خطا دکمه را دوباره فعال می‌کنیم تا کاربر بتواند فرم را اصلاح کند
                                    $this.removeClass('is-loading clicked');
                                    $this.prop('disabled', false);
                                }

                            },
                            error: function () {
                                // ★ در صورت خطای شبکه نیز دکمه را فعال می‌کنیم
                                $this.removeClass('is-loading clicked');
                                $this.prop('disabled', false);
                            }
                        });
                        return false;
                    });
                </script>
			<?php elseif ( ! $is_automatic ): ?>
                <script type="text/javascript">
                    jQuery(function ($) {
                        var maxBytes   = <?php echo (int) $c2c_max_mb * 1024 * 1024; ?>;
                        var copiedText = "<?php echo esc_js( __( 'Copied!', SAMYAR_TEXT_DOMAIN ) ); ?>";
                        var tooBigText = "<?php echo esc_js( __( 'The selected file is larger than the allowed size.', SAMYAR_TEXT_DOMAIN ) ); ?>";

                        // دکمه‌های کپی
                        $('.kando-copy-btn').on('click', function (e) {
                            e.preventDefault();
                            var $btn = $(this);
                            if (!$btn.data('label')) {
                                $btn.data('label', $btn.text());
                            }
                            var $tmp = $('<input>').val($btn.data('copy')).appendTo('body').select();
                            document.execCommand('copy');
                            $tmp.remove();
                            $btn.text(copiedText);
                            setTimeout(function () {
                                $btn.text($btn.data('label'));
                            }, 2000);
                        });

                        // کادر دراگ‌اند‌دراپ رسید: پیش‌نمایش، بررسی نوع و حجم
                        (function () {
                            var input = document.getElementById('cardtocard_receipt');
                            var $zone = $('#cardtocard_receipt_zone');
                            if (!input || !$zone.length) {
                                return;
                            }
                            var $thumb = $zone.find('.kp-dropzone-thumb');
                            var $name = $zone.find('.kp-dropzone-name');
                            var $size = $zone.find('.kp-dropzone-size');
                            var $error = $zone.find('.kp-dropzone-error');
                            var allowed = ['image/gif', 'image/jpeg', 'image/png'];
                            var previewUrl = null;

                            function formatSize(bytes) {
                                if (bytes < 1024) { return bytes + ' B'; }
                                if (bytes < 1048576) { return (bytes / 1024).toFixed(1) + ' KB'; }
                                return (bytes / 1048576).toFixed(1) + ' MB';
                            }

                            function render() {
                                var file = input.files && input.files[0];
                                if (previewUrl) {
                                    URL.revokeObjectURL(previewUrl);
                                    previewUrl = null;
                                }
                                $error.text('');
                                if (!file) {
                                    $zone.removeClass('has-file');
                                    $thumb.empty();
                                    return;
                                }
                                previewUrl = URL.createObjectURL(file);
                                $thumb.empty().append($('<img>').attr('src', previewUrl));
                                $name.text(file.name);
                                $size.text(formatSize(file.size));
                                $zone.addClass('has-file');
                            }

                            $(input).on('change', function () {
                                var file = this.files && this.files[0];
                                if (file && file.size > maxBytes) {
                                    Swal.fire({icon: 'error', html: tooBigText, confirmButtonText: 'باشه'});
                                    this.value = '';
                                }
                                render();
                            });

                            $zone.on('click', function (e) {
                                if ($(e.target).closest('.kp-dropzone-remove').length) {
                                    return;
                                }
                                input.click();
                            });

                            $zone.on('keydown', function (e) {
                                if (e.key === 'Enter' || e.key === ' ') {
                                    e.preventDefault();
                                    input.click();
                                }
                            });

                            $zone.find('.kp-dropzone-remove').on('click', function (e) {
                                e.preventDefault();
                                e.stopPropagation();
                                input.value = '';
                                render();
                            });

                            $zone.on('dragenter dragover', function (e) {
                                e.preventDefault();
                                e.stopPropagation();
                                $zone.addClass('is-dragover');
                            });

                            $zone.on('dragleave dragend drop', function (e) {
                                e.preventDefault();
                                e.stopPropagation();
                                $zone.removeClass('is-dragover');
                            });

                            $zone.on('drop', function (e) {
                                var files = e.originalEvent.dataTransfer && e.originalEvent.dataTransfer.files;
                                if (!files || !files.length) {
                                    return;
                                }
                                var file = files[0];
                                if (allowed.indexOf(file.type) === -1) {
                                    $error.text($zone.attr('data-error'));
                                    return;
                                }
                                if (file.size > maxBytes) {
                                    Swal.fire({icon: 'error', html: tooBigText, confirmButtonText: 'باشه'});
                                    return;
                                }
                                try {
                                    var dt = new DataTransfer();
                                    dt.items.add(file);
                                    input.files = dt.files;
                                } catch (err) {
                                    return;
                                }
                                render();
                            });
                        })();

                        // ارسال فرم
                        $('#cardtocard-simple-form').on('submit', function (e) {
                            e.preventDefault();
                            var $btn = $('#cardtocard_payment_button');
                            if ($btn.prop('disabled')) {
                                return false;
                            }

                            var fd = new FormData(this);
                            fd.append('action', 'kando_cardtocard_submit');

                            $btn.prop('disabled', true).addClass('is-loading clicked');

                            $.ajax({
                                url: kando_data.ajaxurl,
                                type: 'POST',
                                data: fd,
                                processData: false,
                                contentType: false,
                                success: function (response) {
                                    if (response.success) {
                                        Swal.fire({
                                            icon: 'success',
                                            html: response.data.message,
                                            timer: 2500,
                                            timerProgressBar: true,
                                            confirmButtonText: 'باشه'
                                        }).then(function () {
                                            window.location.href = response.data.redirect;
                                        });
                                        return;
                                    }

                                    var msg = response.data;
                                    if (typeof response.data === 'object' && response.data !== null) {
                                        msg = response.data.message || JSON.stringify(response.data);
                                        if (response.data.footer_text && response.data.footer_link) {
                                            msg += '<br><br><a href="' + response.data.footer_link + '" class="button button-blue" style="margin-top:10px;">' + response.data.footer_text + '</a>';
                                        }
                                    }
                                    Swal.fire({
                                        title: 'خطایی رخ داده است',
                                        icon: 'error',
                                        html: msg,
                                        showCloseButton: true,
                                        confirmButtonText: 'باشه'
                                    });
                                    $btn.removeClass('is-loading clicked').prop('disabled', false);
                                },
                                error: function () {
                                    $btn.removeClass('is-loading clicked').prop('disabled', false);
                                }
                            });
                            return false;
                        });
                    });
                </script>
			<?php else: ?>
                <script type="text/javascript">
                    /**
                     * (جدید) تابع تایمر اختصاصی شما
                     */
                    function kando_count_time($date, $id, $for_text) {
                        var countDownDate = new Date($date).getTime();

                        var x = setInterval(function () {
                            var now = new Date().getTime();
                            var distance = countDownDate - now;

                            var days = Math.floor(distance / (1000 * 60 * 60 * 24));
                            var hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
                            var minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
                            var seconds = Math.floor((distance % (1000 * 60)) / 1000);

                            var timerEl = document.getElementById($id);
                            if (!timerEl) {
                                clearInterval(x);
                                return;
                            }

                            var time_string = "";

                            // (اصلاح شده) نمایش متن تایمر
                            if (days > 0) {
                                time_string = days + " <?php _e( "days", SAMYAR_TEXT_DOMAIN ); ?> " + hours + " <?php _e( "hours", SAMYAR_TEXT_DOMAIN ); ?> "
                                    + minutes + " <?php _e( "minutes", SAMYAR_TEXT_DOMAIN ); ?> " + seconds + " <?php _e( "seconds", SAMYAR_TEXT_DOMAIN ); ?> ";
                            } else if (hours > 0) {
                                time_string = hours + " <?php _e( "hours", SAMYAR_TEXT_DOMAIN ); ?> "
                                    + minutes + " <?php _e( "minutes", SAMYAR_TEXT_DOMAIN ); ?> " + seconds + " <?php _e( "seconds", SAMYAR_TEXT_DOMAIN ); ?> ";
                            } else {
                                time_string = minutes + " <?php _e( "minutes", SAMYAR_TEXT_DOMAIN ); ?> " + seconds + " <?php _e( "seconds", SAMYAR_TEXT_DOMAIN ); ?> ";
                            }

                            timerEl.innerHTML = $for_text + "<br>" + time_string;


                            if (distance < 0) {
                                clearInterval(x);
                                // (اصلاح شده) مدیریت انقضا مشابه منطق قبلی
                                timerEl.innerHTML = "<?php _e( 'Expired', SAMYAR_TEXT_DOMAIN ); ?>";
                                var $checkBtn = jQuery('#kando_check_status_btn');
                                var expired_request_text = "<?php _e( 'Request Expired', SAMYAR_TEXT_DOMAIN ); ?>";
                                $checkBtn.prop('disabled', true).text(expired_request_text);
                            }
                        }, 1000);
                    }

                    jQuery(document).ready(function ($) {

                        // تعریف متون ترجمه شده
                        var copy_text = "<?php _e( 'Copy', SAMYAR_TEXT_DOMAIN ); ?>";
                        var copy_amount_text = "<?php _e( 'Copy Amount', SAMYAR_TEXT_DOMAIN ); ?>";
                        var copied_text = "<?php _e( 'Copied!', SAMYAR_TEXT_DOMAIN ); ?>";
                        var checking_text = "<?php _e( 'Checking...', SAMYAR_TEXT_DOMAIN ); ?>";
                        var success_text = "<?php _e( 'Success!', SAMYAR_TEXT_DOMAIN ); ?>";
                        var check_status_text = "<?php _e( 'Check Transaction Status', SAMYAR_TEXT_DOMAIN ); ?>";
                        var expired_text = "<?php _e( 'Expired', SAMYAR_TEXT_DOMAIN ); ?>";
                        var expired_request_text = "<?php _e( 'Request Expired', SAMYAR_TEXT_DOMAIN ); ?>";
                        var server_error_text = "<?php _e( 'Server error. Please try again.', SAMYAR_TEXT_DOMAIN ); ?>";

                        // ۱. دکمه‌های کپی (بدون تغییر)
                        $('.kando-copy-btn').on('click', function (e) {
                            e.preventDefault();
                            var textToCopy = $(this).data('copy');
                            var $temp = $("<input>");
                            $("body").append($temp);
                            $temp.val(textToCopy).select();
                            document.execCommand("copy");
                            $temp.remove();
                            $(this).text(copied_text);
                            var originalText = $(this).data('copy') == '<?= (int) $amount_raw ?>' ? copy_amount_text : copy_text;
                            setTimeout(() => {
                                $(this).text(originalText);
                            }, 2000);
                        });

                        // ۲. (جدید) فراخوانی تایمر اختصاصی شما
                        var expire_date_str = "<?php echo $expire_date_string_js; ?>"; // "Y m d H:i:s"
                        var for_text = "<?php _e( 'Time remaining:', SAMYAR_TEXT_DOMAIN ); ?>";
                        kando_count_time(expire_date_str, "kando-countdown-timer-wrapper", for_text);


                        // ۳. دکمه بررسی وضعیت (بدون تغییر)
                        $('#kando_check_status_btn').on('click', function () {
                            var $btn = $(this);
                            var $resultBox = $('#kando-payment-result');

                            $btn.addClass('is-loading').prop('disabled', true).text(checking_text);
                            $resultBox.hide().removeClass('notice-success notice-error');

                            $.ajax({
                                url: $('#kando_ajax_url').val(),
                                type: "POST",
                                data: {
                                    action: "kando_check_payment_status",
                                    payment_id: $('#kando_payment_id').val()
                                },
                                success: function (response) {
                                    if (response.success) {
                                        $resultBox.addClass('notice-success').html(response.data.message).show();
                                        $btn.text(success_text);
                                        // هدایت به داشبورد
                                        setTimeout(() => {
                                            window.location.href = $('#kando_dashboard_url').val();
                                        }, 2000);
                                    } else {
                                        // خطا (در انتظار، منقضی، یا ... )
                                        $resultBox.addClass('notice-error').html(response.data.message).show();
                                        $btn.removeClass('is-loading').prop('disabled', false).text(check_status_text);

                                        if (response.data.status === 'expired') {
                                            // اگر ایجکس بگوید منقضی شده، تایمر را متوقف کن
                                            clearInterval(x); // (x باید در scope بالاتر تعریف شود یا تابع تایمر اصلاح شود)
                                            $('#kando-countdown-timer-wrapper').text(expired_text);
                                            $btn.prop('disabled', true).text(expired_request_text);
                                        }
                                    }
                                },
                                error: function () {
                                    $resultBox.addClass('notice-error').html(server_error_text).show();
                                    $btn.removeClass('is-loading').prop('disabled', false).text(check_status_text);
                                }
                            });
                        });
                    });
                </script>
			<?php endif; ?>
            <div class="clear"></div>
        </div>
    </div>
</div>
