<?php
if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly
}
?>
<!-- مودال نمایش و مدیریت رسید بله پی -->
<div id="balepayReceiptModal" style="display:none; position:fixed; z-index:99999; left:0; top:0; width:100%; height:100%; background-color:rgba(0,0,0,0.7);">
	<div style="background:#fff; margin: 3% auto; padding: 20px; border-radius: 12px; max-width: 450px; text-align: center; position: relative; box-shadow: 0 10px 30px rgba(0,0,0,0.2);">
		<span class="close-receipt-modal" style="position: absolute; right: 20px; top: 15px; font-size: 28px; cursor: pointer; color: #64748b;">&times;</span>
		<h4 style="margin-bottom: 15px; font-weight: bold; color: #1e293b;">بررسی رسید پرداختی</h4>

		<div style="background: #f1f5f9; padding: 10px; border-radius: 8px; margin-bottom: 15px;">
			<img id="balepayReceiptImg" src="" style="max-width: 100%; max-height: 50vh; border-radius: 6px; object-fit: contain;">
		</div>

		<div id="receiptActionButtons">
			<button type="button" class="button button-green" id="btnApproveReceipt" style="width: 48%;">✅ تایید و شارژ</button>
			<button type="button" class="button button-red" id="btnRejectReceipt" style="width: 48%;">❌ رد پرداخت</button>
		</div>

		<div id="rejectReasonBox" style="display: none; margin-top: 15px; text-align: right; background: #fee2e2; padding: 15px; border-radius: 8px;">
			<label style="display:block; margin-bottom: 8px; font-weight: bold; color: #991b1b;">علت رد تراکنش را انتخاب کنید:</label>
			<select id="rejectReasonSelect" style="width: 100%; padding: 8px; border-radius: 6px; border: 1px solid #f87171; margin-bottom: 10px;">
				<option value="رسید نامعتبر یا تار است">رسید نامعتبر یا تار است</option>
				<option value="مبلغ واریزی مغایرت دارد">مبلغ واریزی مغایرت دارد</option>
				<option value="این تراکنش تکراری است">این تراکنش تکراری است</option>
			</select>
			<div style="display: flex; justify-content: space-between;">
				<button type="button" class="button button-red" id="btnConfirmReject" style="width: 60%;">ثبت علت و رد</button>
				<button type="button" class="button button-light" id="btnCancelReject" style="width: 35%;">انصراف</button>
			</div>
		</div>
	</div>
</div>

<script>
    jQuery(document).ready(function($) {
        let currentPaymentId = 0;

        // باز کردن مودال (استفاده از رویداد delegate برای سازگاری با AJAX)
        $(document).on('click', '.btn-view-receipt', function(e) {
            e.preventDefault();
            currentPaymentId = $(this).data('id');
            $('#balepayReceiptImg').attr('src', $(this).data('img'));
            $('#rejectReasonBox').hide();
            $('#receiptActionButtons').show();
            $('#balepayReceiptModal').fadeIn();
        });

        // بستن مودال
        $(document).on('click', '.close-receipt-modal, #btnCancelReject', function() {
            $('#balepayReceiptModal').fadeOut();
        });

        // کلیک روی دکمه رد (نمایش باکس علت)
        $(document).on('click', '#btnRejectReceipt', function() {
            $('#receiptActionButtons').hide();
            $('#rejectReasonBox').fadeIn();
        });

        // ارسال درخواست تایید یا رد به سرور
        $(document).on('click', '#btnApproveReceipt, #btnConfirmReject', function() {
            let actionBtn = $(this);
            let decision = actionBtn.attr('id') === 'btnApproveReceipt' ? 'approve' : 'reject';
            let reason = decision === 'reject' ? $('#rejectReasonSelect').val() : '';

            let originalText = actionBtn.text();
            actionBtn.text('⏳ در حال انجام...').prop('disabled', true);

            $.post(kando_data.ajaxurl, {
                action: 'balepay_admin_decision',
                payment_id: currentPaymentId,
                decision: decision,
                reason: reason,
                security: '<?= wp_create_nonce("balepay_nonce") ?>'
            }, function(res) {
                if(res.success) {
                    alert('عملیات با موفقیت انجام شد!');
                    window.location.reload();
                } else {
                    alert('خطا: ' + (res.data || 'مشکلی پیش آمد'));
                    actionBtn.text(originalText).prop('disabled', false);
                }
            });
        });
    });
</script>