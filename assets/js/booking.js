$(document).ready(function() {

    $('#bookingForm').on('submit', function(e) {
        e.preventDefault();
        var formData = $(this).serialize();
        $.ajax({
            url: base_url + 'index.php/customer/create_booking',
            type: 'POST', data: formData, dataType: 'json',
            success: function(data) {
                if(data.success) {
                    alert('Booking successful! Booking ID: ' + data.booking_id);
                    window.location.href = base_url + 'index.php/customer/bookings';
                } else {
                    alert('Booking failed. Please try again.');
                }
            },
            error: function() { alert('An error occurred. Please try again.'); }
        });
    });

    $('#bookingForm input[name="start_time"], #bookingForm input[name="end_time"]').on('change', function() {
        var start = $('#bookingForm input[name="start_time"]').val();
        var end = $('#bookingForm input[name="end_time"]').val();
        var rate = parseFloat($('#bookingForm').data('hourly-rate'));
        if(start && end) {
            var sp = start.split(':'), ep = end.split(':');
            var sm = parseInt(sp[0])*60 + parseInt(sp[1]);
            var em = parseInt(ep[0])*60 + parseInt(ep[1]);
            var dur = (em - sm) / 60;
            if(dur > 0) {
                $('#durationDisplay').text(dur.toFixed(1) + ' hours');
                $('#totalDisplay').text('$' + (dur * rate).toFixed(2));
            }
        }
    });

    $('.edit-studio').on('click', function() {
        var studioId = $(this).data('id');
        $.get(base_url + 'index.php/owner/get_studio/' + studioId, function(data) {
            if(data) {
                $('#studio_id').val(data.id);
                $('#studio_name').val(data.studio_name);
                $('#description').val(data.description);
                $('#address').val(data.address);
                $('#city').val(data.city);
                $('#state').val(data.state);
                $('#country').val(data.country);
                $('#hourly_rate').val(data.hourly_rate);
                $('#daily_rate').val(data.daily_rate);
                $('#capacity').val(data.capacity);
                $('#status').val(data.status);
                $('#modalTitle').text('Edit Studio');
                $('#studioModal').modal('show');
            }
        }, 'json');
    });

    $('#studioModal').on('hidden.bs.modal', function() {
        $('#studio_id, #studio_name, #description, #address, #city, #state, #country, #hourly_rate, #daily_rate').val('');
        $('#capacity').val('1'); $('#status').val('pending');
        $('#modalTitle').text('Add Studio');
    });
});
