$(document).ready(function() {

    var userId = $('meta[name="user-id"]').attr('content');

    $('.toggle-status').on('click', function(e) {
        e.preventDefault();
        $.post(base_url + 'index.php/admin/toggle_user_status', {user_id: $(this).data('id')}, function(data) {
            if(data.success) location.reload();
        }, 'json');
    });

    $('.delete-user').on('click', function(e) {
        e.preventDefault();
        if(!confirm('Delete this user permanently?')) return;
        $.post(base_url + 'index.php/admin/delete_user', {user_id: $(this).data('id')}, function(data) {
            if(data.success) location.reload();
        }, 'json');
    });

    $('.approve-studio').on('click', function(e) {
        e.preventDefault();
        $.post(base_url + 'index.php/admin/approve_studio', {studio_id: $(this).data('id')}, function(data) {
            if(data.success) location.reload();
        }, 'json');
    });

    $('.reject-studio').on('click', function(e) {
        e.preventDefault();
        $.post(base_url + 'index.php/admin/reject_studio', {studio_id: $(this).data('id')}, function(data) {
            if(data.success) location.reload();
        }, 'json');
    });

    $('.delete-review').on('click', function(e) {
        e.preventDefault();
        if(!confirm('Delete this review?')) return;
        $.post(base_url + 'index.php/admin/delete_review', {review_id: $(this).data('id')}, function(data) {
            if(data.success) location.reload();
        }, 'json');
    });

    $('.delete-studio').on('click', function(e) {
        e.preventDefault();
        if(!confirm('Delete this studio permanently?')) return;
        $.post(base_url + 'index.php/owner/delete_studio', {studio_id: $(this).data('id')}, function(data) {
            if(data.success) location.reload();
        }, 'json');
    });

    $('.cancel-booking').on('click', function(e) {
        e.preventDefault();
        if(!confirm('Cancel this booking?')) return;
        $.post(base_url + 'index.php/customer/cancel_booking', {booking_id: $(this).data('id')}, function(data) {
            if(data.success) location.reload();
        }, 'json');
    });

    $('.view-booking').on('click', function(e) {
        e.preventDefault();
        var bookingId = $(this).data('id');
        $('#bookingDetailModal').modal('show');
        $.post(base_url + 'index.php/customer/get_booking_details', {booking_id: bookingId}, function(data) {
            var html = '<div class="row g-3">';
            html += '<div class="col-md-6"><p class="mb-1 small text-muted">Booking #</p><p class="fw-semibold">' + data.booking_number + '</p></div>';
            html += '<div class="col-md-6"><p class="mb-1 small text-muted">Studio</p><p class="fw-semibold">' + data.studio_name + '</p></div>';
            html += '<div class="col-md-6"><p class="mb-1 small text-muted">Date</p><p class="fw-semibold">' + data.booking_date + '</p></div>';
            html += '<div class="col-md-6"><p class="mb-1 small text-muted">Time</p><p class="fw-semibold">' + data.start_time + ' - ' + data.end_time + '</p></div>';
            html += '<div class="col-md-6"><p class="mb-1 small text-muted">Duration</p><p class="fw-semibold">' + data.duration + ' hrs</p></div>';
            html += '<div class="col-md-6"><p class="mb-1 small text-muted">Amount</p><p class="fw-semibold text-purple">$' + parseFloat(data.amount).toFixed(2) + '</p></div>';
            html += '<div class="col-12"><p class="mb-1 small text-muted">Customer</p><p class="fw-semibold">' + data.customer_name + '<br><small class="text-muted">' + data.customer_email + ' | ' + data.customer_phone + '</small></p></div>';
            html += '<div class="col-md-6"><p class="mb-1 small text-muted">Status</p><p>' + data.booking_status.charAt(0).toUpperCase() + data.booking_status.slice(1) + '</p></div>';
            html += '<div class="col-md-6"><p class="mb-1 small text-muted">Payment</p><p>' + data.payment_status.charAt(0).toUpperCase() + data.payment_status.slice(1) + '</p></div>';
            if(data.notes) html += '<div class="col-12"><p class="mb-1 small text-muted">Notes</p><p>' + data.notes + '</p></div>';
            html += '</div>';
            $('#bookingDetailContent').html(html);
        }, 'json');
    });

    $('#sendMessageBtn').on('click', function() {
        var message = $('#messageInput').val().trim();
        var otherId = $('#chatHeader').data('other-id');
        if(message && otherId) {
            $.post(base_url + 'index.php/customer/send_message', {receiver_id: otherId, message: message}, function(data) {
                if(data.success) {
                    $('#messageInput').val('');
                    loadMessages(otherId);
                }
            }, 'json');
        }
    });

    $('.conversation-item').on('click', function() {
        var otherId = $(this).data('other');
        var otherName = $(this).data('other-name');
        $('#chatHeader').text(otherName).data('other-id', otherId);
        loadMessages(otherId);
    });

    function loadMessages(otherId) {
        $.post(base_url + 'index.php/customer/get_messages', {other_id: otherId}, function(messages) {
            var html = '';
            if(messages.length > 0) {
                $.each(messages, function(i, m) {
                    var isMine = m.sender_id == userId;
                    html += '<div class="d-flex mb-3 ' + (isMine ? 'justify-content-end' : '') + '">';
                    html += '<div class="' + (isMine ? 'bg-purple text-white' : 'bg-light') + ' rounded-4 p-3" style="max-width: 75%;">';
                    html += '<p class="mb-0 small">' + m.message + '</p>';
                    html += '<small class="' + (isMine ? 'text-white-50' : 'text-muted') + '">' + m.created_at + '</small>';
                    html += '</div></div>';
                });
            } else {
                html = '<div class="text-center py-4 text-muted">No messages yet</div>';
            }
            $('#chatMessages').html(html).scrollTop($('#chatMessages')[0].scrollHeight);
        }, 'json');
    }
});
