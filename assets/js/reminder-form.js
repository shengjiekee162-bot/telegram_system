/**
 * Reminder Form - Multiple Messages Management
 */
$(document).ready(function() {
    updateMessageOrder();

    $('#addMessage').on('click', function() {
        const container = $('#messageContainer');
        const count = container.find('.message-item').length + 1;

        const html = `
            <div class="message-item mb-3" data-order="${count}">
                <div class="d-flex align-items-start gap-2">
                    <span class="badge bg-primary mt-2 message-order">${count}</span>
                    <textarea class="form-control" name="messages[]" rows="2"
                              placeholder="Enter message ${count}..." required></textarea>
                    <button type="button" class="btn btn-outline-danger btn-sm btn-remove-msg mt-1">
                        <i class="bi bi-trash"></i>
                    </button>
                </div>
            </div>`;

        container.append(html);
        updateMessageOrder();
        container.find('.message-item:last textarea').focus();
    });

    $(document).on('click', '.btn-remove-msg', function() {
        if ($('#messageContainer .message-item').length <= 1) return;
        $(this).closest('.message-item').remove();
        updateMessageOrder();
    });

    $('#selectAll').on('click', function() {
        $('.recipient-check').prop('checked', true);
    });

    $('#deselectAll').on('click', function() {
        $('.recipient-check').prop('checked', false);
    });

    function updateMessageOrder() {
        const items = $('#messageContainer .message-item');
        items.each(function(index) {
            $(this).attr('data-order', index + 1);
            $(this).find('.message-order').text(index + 1);
        });

        const removeBtns = items.find('.btn-remove-msg');
        removeBtns.prop('disabled', items.length <= 1);
    }
});
