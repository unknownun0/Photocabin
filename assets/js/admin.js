/* The Photo Cabin — Admin Dashboard JS */

function showDayDetail(dateStr, label) {
    document.getElementById('dayInfo').textContent = label;
    var container = document.getElementById('dayEvents');
    var empty = document.getElementById('dayEmpty');
    container.innerHTML = '';
    var dayEvts = ALL_EVENTS.filter(function(e) { return e.start === dateStr; });
    var confirmedOnDate = dayEvts.filter(function(e) { return e.booking_status === 'approved' && e.payment_status === 'paid'; }).length;
    var slotsLeft = Math.max(0, 3 - confirmedOnDate);

    if (dayEvts.length === 0) {
        empty.classList.remove('hidden');
    } else {
        empty.classList.add('hidden');

        // Show slot counter at top
        var slotInfo = '<div class="rounded-xl p-3 mb-3 text-sm flex items-center justify-between" style="background:#1a191e;border:1px solid #2a292f;">'
            + '<span class="text-gray-400"><i class="fas fa-layer-group mr-1 text-accent"></i>Confirmed: <strong class="text-white">' + confirmedOnDate + '</strong> / 3</span>'
            + (slotsLeft > 0
                ? '<span class="text-green"><i class="fas fa-check-circle mr-1"></i>' + slotsLeft + ' slot' + (slotsLeft !== 1 ? 's' : '') + ' left</span>'
                : '<span class="text-red"><i class="fas fa-ban mr-1"></i>Full</span>')
            + '</div>';
        container.innerHTML += slotInfo;

        dayEvts.forEach(function(e) {
            var isApproved = e.booking_status === 'approved';
            var isPending = e.booking_status === 'pending';
            var borderColor = isApproved ? '#22c55e' : (isPending ? '#f87171' : '#ef4444');
            var statusBadge = isApproved
                ? '<span class="text-xs font-semibold text-green"><i class="fas fa-check-circle mr-1"></i>Approved</span>'
                : (isPending
                    ? '<span class="text-xs font-semibold text-red"><i class="fas fa-clock mr-1"></i>Pending</span>'
                    : '<span class="text-xs font-semibold text-red-400"><i class="fas fa-times-circle mr-1"></i>Disapproved</span>');

            // Payment status indicator
            var payStatusIcon = e.payment_status === 'paid'
                ? '<span class="text-green text-xs font-medium"><i class="fas fa-check-circle mr-0.5"></i>Paid</span>'
                : (e.payment_status === 'pending'
                    ? '<span class="text-yellow-400 text-xs"><i class="fas fa-clock mr-0.5"></i>Pending</span>'
                    : '<span class="text-gray-500 text-xs"><i class="fas fa-times-circle mr-0.5"></i>Unpaid</span>');

            var actions = '';
            if (isPending) {
                actions = '<div class="flex gap-1.5 mt-2">'
                    + '<a href="' + ADMIN_APPROVE_URL + e.id + '" class="text-white text-xs px-3 py-1.5 rounded-lg transition font-medium btn-green"><i class="fas fa-check mr-1"></i>Approve</a>'
                    + '<a href="' + ADMIN_DISAPPROVE_URL + e.id + '" class="text-white text-xs px-3 py-1.5 rounded-lg transition font-medium btn-red"><i class="fas fa-times mr-1"></i>Disapprove</a>'
                    + '</div>';
            }

            container.innerHTML += '<div class="rounded-xl p-3 bg-card2" style="border-left:3px solid ' + borderColor + ';">'
                + '<div class="flex justify-between items-start">'
                + '<div>'
                + '<p class="text-white font-semibold text-sm">' + e.title + '</p>'
                + '<p class="text-gray-400 text-xs mt-1">' + (e.client_name || '') + ' &bull; ' + (e.place || '') + '</p>'
                + '<p class="text-gray-500 text-xs">' + (e.start_time || e.booking_time) + ' &mdash; ' + (e.end_time || e.booking_time) + ' &bull; ' + (e.package || '') + '</p>'
                + '<div class="mt-1.5 flex items-center gap-2">' + statusBadge + payStatusIcon + '</div>'
                + '</div>'
                + '</div>'
                + actions
                + '</div>';
        });
    }
    document.getElementById('dayDetail').classList.remove('hidden');
}

function openReschedule(id, date, time, end) {
    document.getElementById('reschedForm').action = ADMIN_RESCHEDULE_URL + id;
    document.getElementById('reschedDate').value = date;
    document.getElementById('reschedTime').value = time;
    document.getElementById('reschedEndTime').value = end || time;
    document.getElementById('reschedModal').classList.remove('hidden');
}

function showBookingDetail(id, client, event, date, time, place, pkg, details, method, payStatus, payType, proof, email, endTime, houseNo, houseDetails, printCapacity) {
    document.getElementById('bdClientName').textContent = client;
    document.getElementById('bdClientEmail').textContent = email;
    document.getElementById('bdEvent').textContent = event;
    document.getElementById('bdPlace').textContent = place || '\u2014';
    document.getElementById('bdHouseNo').textContent = houseNo || '\u2014';
    document.getElementById('bdHouseDetails').textContent = houseDetails || '\u2014';
    var d = new Date(date);
    document.getElementById('bdDateTime').textContent = d.toLocaleDateString('en-US', { weekday:'short', month:'short', day:'numeric', year:'numeric' }) + ' at ' + time + ' \u2014 ' + endTime;
    document.getElementById('bdPackageName').textContent = pkg;
    document.getElementById('bdPrintCapacity').textContent = 'Prints: ' + (printCapacity || '50');
    document.getElementById('bdDetails').innerHTML = details || '\u2014';

    var isPaid = payStatus === 'paid';
    document.getElementById('bdPayStatus').innerHTML = isPaid
        ? '<span class="text-green"><i class="fas fa-check-circle mr-1"></i>Paid</span>'
        : '<span class="text-red"><i class="fas fa-clock mr-1"></i>Unpaid</span>';
    document.getElementById('bdPayType').textContent = payType === 'full' ? 'Full Payment' : 'Half Payment';
    document.getElementById('bdPayMethod').textContent = method ? method.replace(/_/g, ' ').replace(/\b\w/g, function(l){return l.toUpperCase();}) : '\u2014';

    var logs = PAY_LOGS.filter(function(l) { return l.booking_id == id; });
    if (logs.length > 0) {
        document.getElementById('bdPayAmount').textContent = '$' + parseFloat(logs[0].amount).toFixed(2);
        document.getElementById('bdReceiptEmail').textContent = logs[0].receipt_email || email;
    } else {
        document.getElementById('bdPayAmount').textContent = '\u2014';
        document.getElementById('bdReceiptEmail').textContent = email;
    }

    var proofRow = document.getElementById('bdProofRow');
    var proofImg = document.getElementById('bdProofImg');
    if (proof) {
        proofRow.style.display = 'block';
        proofImg.src = BASE_URL + proof;
    } else {
        proofRow.style.display = 'none';
    }

    var mapSection = document.getElementById('bdMapSection');
    var mapFrame = document.getElementById('bdMapFrame');
    if (place && place !== '\u2014') {
        mapSection.style.display = 'block';
        mapFrame.src = 'https://maps.google.com/maps?q=' + encodeURIComponent(place) + '&output=embed&z=15';
    } else {
        mapSection.style.display = 'none';
        mapFrame.src = '';
    }
    document.getElementById('bookingDetailModal').classList.remove('hidden');
}

/* Chat (admin page) */
var msgSelectedUser = null;

function msgLoadConversations() {
    fetch(ADMIN_CHAT_LIST_URL)
        .then(function(r) { return r.text(); })
        .then(function(html) {
            document.getElementById('msgConvList').innerHTML = html;
            document.querySelectorAll('.chat-user').forEach(function(el) {
                el.addEventListener('click', function() {
                    msgSelectUser(this.dataset.user);
                });
            });
            if (msgSelectedUser) {
                var active = document.querySelector('.chat-user[data-user="' + msgSelectedUser + '"]');
                if (active) active.classList.add('bg-card2');
            }
        });
}

function msgSelectUser(userId) {
    msgSelectedUser = userId;
    document.getElementById('msgReceiverId').value = userId;
    document.getElementById('msgPartnerName').textContent = 'Loading...';

    document.querySelectorAll('.chat-user').forEach(function(el) {
        el.classList.remove('bg-card2');
    });
    var active = document.querySelector('.chat-user[data-user="' + userId + '"]');
    if (active) {
        active.classList.add('bg-card2');
        var name = active.querySelector('.font-medium');
        if (name) document.getElementById('msgPartnerName').textContent = name.textContent;
        var avatar = active.querySelector('.rounded-full');
        if (avatar) document.getElementById('msgPartnerAvatar').innerHTML = avatar.innerHTML;
    }
    document.getElementById('msgPartnerStatus').textContent = 'Online';

    fetch(ADMIN_CHAT_FETCH_URL + userId)
        .then(function(r) { return r.text(); })
        .then(function(html) {
            document.getElementById('msgArea').innerHTML = html;
            var area = document.getElementById('msgArea');
            area.scrollTop = area.scrollHeight;
        });
}

document.addEventListener('DOMContentLoaded', function() {
    var form = document.getElementById('msgForm');
    if (form) {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            var receiverId = document.getElementById('msgReceiverId').value;
            var input = document.getElementById('msgInput');
            var msg = input.value.trim();
            if (!receiverId || !msg) return;

            var body = new URLSearchParams();
            body.append('receiver_id', receiverId);
            body.append('message', msg);
            body.append(CSRF_NAME, CSRF_HASH);

            fetch(ADMIN_CHAT_SEND_URL, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: body.toString()
            }).then(function() {
                input.value = '';
                msgSelectUser(receiverId);
            });
        });
    }

    msgLoadConversations();
    setInterval(msgLoadConversations, 3000);

    // Calendar day cells with data-date
    document.querySelectorAll('.cal-cell[data-date]').forEach(function(el) {
        el.addEventListener('click', function() {
            var dateStr = this.dataset.date;
            var label = this.dataset.label;
            if (dateStr && label) showDayDetail(dateStr, label);
        });
    });

    // Reschedule buttons with data-resched
    document.querySelectorAll('[data-resched]').forEach(function(el) {
        el.addEventListener('click', function() {
            var id = this.dataset.resched;
            var date = this.dataset.date;
            var time = this.dataset.time;
            var end = this.dataset.end;
            if (id) openReschedule(id, date, time, end);
        });
    });

    // Booking detail rows with data-booking
    document.querySelectorAll('[data-booking]').forEach(function(el) {
        el.addEventListener('click', function() {
            try {
                var data = JSON.parse(this.dataset.booking);
                showBookingDetail(
                    data.id, data.client_name, data.event, data.booking_date,
                    data.start_time, data.place, data.package, data.details,
                    data.payment_method, data.payment_status, data.payment_type,
                    data.payment_proof, data.client_email, data.end_time,
                    data.house_no, data.house_details, data.print_capacity
                );
            } catch(e) {}
        });
    });

    // Modal close buttons
    document.querySelectorAll('.modal-close-btn').forEach(function(el) {
        el.addEventListener('click', function(e) {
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

    // Payment proof image click: open in new tab
    document.getElementById('bdProofImg').addEventListener('click', function() {
        if (this.src) window.open(this.src, '_blank');
    });
});
