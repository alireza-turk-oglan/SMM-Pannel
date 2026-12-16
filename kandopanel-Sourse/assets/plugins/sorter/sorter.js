// File: /assets/js/samyar-sorter.js (Final version with live re-indexing)

jQuery(document).ready(function($) {

    const $sorterWrapper = $('#samyar-sorter-wrapper');
    const $statusMessage = $('#status-message');

    // --- NEW: Helper function to re-index the visible order numbers ---
    function reindexOrderNumbers($list) {
        $list.children('.sortable-item').each(function(index) {
            // Find the .item-order span within this list item and update its text
            // The index starts at 0, so we add 1 for display.
            $(this).find('.item-order').text(index + 1);
        });
    }

    // --- Core Function to Update Order via AJAX ---
    function updateOrder($list) {
        if (!$list || $list.length === 0) return;

        // --- Live re-indexing is called here! ---
        // This function will now run first, making the UI update instantly.
        reindexOrderNumbers($list);

        let type = $list.is('#sortable-categories') ? 'categories' : 'services';
        let orderData = $list.children('.sortable-item').map(function() {
            return $(this).data('id');
        }).get();

        $statusMessage.text('Saving...').removeClass('error success').addClass('updating').show();
        const ajaxData = {
            action: type === 'categories' ? 'samyar_update_category_order' : 'samyar_update_service_order',
            security: samyar_ajax.nonce,
            order: orderData
        };
        $.post(samyar_ajax.ajax_url, ajaxData, function(response) {
            if (response.success) {
                $statusMessage.text('Order saved successfully!').removeClass('updating').addClass('success');
            } else {
                $statusMessage.text('Error: ' + response.data.message).removeClass('updating').addClass('error');
            }
            setTimeout(() => $statusMessage.fadeOut(), 3000);
        });
    }

    function highlightItem($item) {
        $item.addClass('is-moving');
        setTimeout(() => $item.removeClass('is-moving'), 700);
    }

    // --- 1. Drag and Drop Initialization ---
    $('#sortable-categories').sortable({ handle: '.handle', placeholder: 'sortable-placeholder', opacity: 0.7, helper: 'clone', start: (e, ui) => ui.item.addClass('is-moving'), stop: (e, ui) => ui.item.removeClass('is-moving'), update: (e, ui) => updateOrder($(this)) }).disableSelection();
    $('.sortable-services').sortable({ handle: '.handle', placeholder: 'sortable-placeholder', opacity: 0.7, connectWith: '.sortable-services', helper: 'clone', start: (e, ui) => ui.item.addClass('is-moving'), stop: (e, ui) => ui.item.removeClass('is-moving'), update: function(e, ui) { if (this === ui.item.parent()[0]) { updateOrder($(this)); if (ui.sender) updateOrder(ui.sender); } } }).disableSelection();

    // --- 2. Button Controls Logic ---
    $sorterWrapper.on('click', '.btn-move-up', function() {
        const $item = $(this).closest('.sortable-item');
        const $prev = $item.prev('.sortable-item');
        if ($prev.length) {
            $item.insertBefore($prev);
            highlightItem($item);
            $item[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
            updateOrder($item.parent());
        }
    });
    $sorterWrapper.on('click', '.btn-move-down', function() {
        const $item = $(this).closest('.sortable-item');
        const $next = $item.next('.sortable-item');
        if ($next.length) {
            $item.insertAfter($next);
            highlightItem($item);
            $item[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
            updateOrder($item.parent());
        }
    });

    // --- 3. Logic for moving to a specific position ---
    function moveToPosition(inputElement) {
        const $input = $(inputElement);
        const $item = $input.closest('.sortable-item');
        const $list = $item.parent();
        const targetPos = parseInt($input.val(), 10);
        const totalItems = $list.children('.sortable-item').length;
        if (isNaN(targetPos) || targetPos < 1 || targetPos > totalItems) {
            alert('Please enter a valid position number between 1 and ' + totalItems);
            $input.val('');
            return;
        }
        const $targetItem = $list.children('.sortable-item').eq(targetPos - 1);
        if ($item.index() < $targetItem.index()) {
            $item.insertAfter($targetItem);
        } else {
            $item.insertBefore($targetItem);
        }
        highlightItem($item);
        $item[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
        updateOrder($list);
        $input.val('');
    }
    $sorterWrapper.on('click', '.btn-move-to', function() {
        const $inputField = $(this).siblings('.move-to-input');
        moveToPosition($inputField);
    });
    $sorterWrapper.on('keyup', '.move-to-input', function(event) {
        if (event.key === 'Enter') {
            moveToPosition(this);
        }
    });

    // --- 4. Accordion Logic ---
    $sorterWrapper.on('click', '.category-toggle-icon', function() { $(this).closest('.category-item').toggleClass('collapsed'); $(this).toggleClass('dashicons-plus-alt2 dashicons-minus'); });
    $('#expand-all').on('click', function() { $('.category-item').removeClass('collapsed'); $('.category-toggle-icon').removeClass('dashicons-plus-alt2').addClass('dashicons-minus'); });
    $('#collapse-all').on('click', function() { $('.category-item').addClass('collapsed'); $('.category-toggle-icon').removeClass('dashicons-minus').addClass('dashicons-plus-alt2'); });
});