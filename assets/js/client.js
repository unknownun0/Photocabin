/* The Photo Cabin — Client Dashboard JS */

function openBookingModal(dateStr, label) {
    document.getElementById('modalBookingDate').value = dateStr;
    document.getElementById('modalDateLabel').textContent = label;
    document.getElementById('bookingModal').classList.remove('hidden');
}

(function() {
    var params = new URLSearchParams(window.location.search);
    var pkg = params.get('package');
    if (pkg) {
        var sel = document.querySelector('select[name="package"]');
        if (sel) sel.value = pkg;
    }
})();

function openPaymentModal(id, name, method, pkg) {
    document.getElementById('paymentBookingDisplay').value = '#' + id;
    document.getElementById('paymentBookingId').value = id;
    document.getElementById('paymentClientName').value = name;
    document.getElementById('paymentForm').action = CLIENT_PAY_URL + id;

    var amounts = { 'Basic': 150, 'Standard': 350, 'Premium': 600, 'VIP': 1000 };
    var amt = amounts[pkg] || '';
    document.getElementById('paymentAmount').value = amt;

    var methodSelect = document.getElementById('paymentMethodSelect');
    if (method === 'gcash') methodSelect.value = 'gcash';
    else methodSelect.value = 'credit_card';
    togglePaymentMethod();

    document.getElementById('paymentModal').classList.remove('hidden');
}

function togglePaymentMethod() {
    var val = document.getElementById('paymentMethodSelect').value;
    document.getElementById('gcashSection').classList.toggle('hidden', val !== 'gcash');
    document.getElementById('cardSection').classList.toggle('hidden', val !== 'credit_card');
}

document.addEventListener('DOMContentLoaded', function() {
    var sel = document.getElementById('paymentMethodSelect');
    if (sel) {
        sel.addEventListener('change', togglePaymentMethod);
        togglePaymentMethod();
    }

    // Modal triggers - open
    document.querySelectorAll('.modal-trigger').forEach(function(el) {
        el.addEventListener('click', function() {
            var modalId = this.dataset.modal;
            if (modalId) document.getElementById(modalId).classList.remove('hidden');
        });
    });

    // Modal close buttons
    document.querySelectorAll('.modal-close-btn').forEach(function(el) {
        el.addEventListener('click', function() {
            var modalId = this.dataset.modal;
            if (modalId) document.getElementById(modalId).classList.add('hidden');
        });
    });

    // Modal overlay clicks (close)
    document.querySelectorAll('.modal-overlay').forEach(function(el) {
        el.addEventListener('click', function() {
            this.classList.add('hidden');
        });
    });

    // Modal content boxes: stop propagation so overlay click doesn't close
    document.querySelectorAll('.modal-content').forEach(function(el) {
        el.addEventListener('click', function(e) {
            e.stopPropagation();
        });
    });

    // Calendar day cells with data-date
    document.querySelectorAll('.cal-cell[data-date]').forEach(function(el) {
        el.addEventListener('click', function() {
            var dateStr = this.dataset.date;
            var label = this.dataset.label;
            if (dateStr && label) openBookingModal(dateStr, label);
        });
    });
});
