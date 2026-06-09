<nav class="border-b border-gray-700/30 nav-bar">
    <div class="max-w-7xl mx-auto px-4 flex items-center justify-between h-16">
        <a href="<?php echo site_url(); ?>" class="flex items-center gap-3 text-white font-bold text-lg">
            <img src="<?php echo base_url('assets/images/logo.png'); ?>" alt="The Photo Cabin" class="h-9 w-auto">
            THE PHOTO CABIN
        </a>
        <div class="flex items-center gap-4 text-sm">
            <a href="<?php echo site_url('home/gallery'); ?>" class="text-gray-400 hover:text-white transition"><i class="fas fa-images"></i></a>
            <span class="font-medium text-accent"><?php echo $this->session->userdata('name'); ?></span>
            <button class="modal-trigger text-gray-400 hover:text-white transition" data-modal="profileModal"><i class="fas fa-user-cog"></i></button>
            <a href="<?php echo site_url('logout'); ?>" class="text-gray-400 hover:text-white transition"><i class="fas fa-sign-out-alt"></i></a>
        </div>
    </div>
</nav>

<div class="max-w-7xl mx-auto px-4 py-6">

    <?php if ($this->session->flashdata('success')): ?>
    <div class="flash-gold px-4 py-3 mb-4 text-sm">
        <i class="fas fa-check-circle mr-1"></i><?php echo $this->session->flashdata('success'); ?>
    </div>
    <?php endif; ?>
    <?php if (isset($error)): ?>
    <div class="bg-red-500/10 border border-red-500/30 text-red-400 rounded-lg px-4 py-3 mb-4 text-sm flex items-center gap-2">
        <i class="fas fa-exclamation-circle"></i><?php echo $error; ?>
    </div>
    <?php endif; ?>

    <!-- Tabs -->
    <div class="flex gap-1 mb-6 border-b border-gray-700/30">
        <button class="tab-btn active px-5 py-2.5 text-sm font-medium rounded-t-lg transition" data-tab="calendar">
            <i class="fas fa-calendar-alt mr-1.5 text-accent"></i>Calendar
        </button>
        <button class="tab-btn px-5 py-2.5 text-sm font-medium rounded-t-lg transition" data-tab="bookings">
            <i class="fas fa-list mr-1.5 text-accent"></i>My Bookings
        </button>
    </div>

    <!-- Tab: Calendar -->
    <div class="tab-content" data-tab="calendar">
        <!-- Calendar Header -->
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-white font-bold text-xl">
                <i class="fas fa-calendar-alt mr-2 text-accent"></i>
                <?php echo date('F Y', strtotime($cal_year . '-' . $cal_month . '-01')); ?>
            </h2>
            <div class="flex gap-2">
                <a href="?month=<?php echo date('m', strtotime($cal_year . '-' . $cal_month . '-01 -1 month')); ?>&year=<?php echo date('Y', strtotime($cal_year . '-' . $cal_month . '-01 -1 month')); ?>"
                   class="px-3 py-1.5 rounded-xl bg-card2 text-gray-300 hover:text-white text-sm transition"><i class="fas fa-chevron-left"></i></a>
                <a href="?month=<?php echo date('m'); ?>&year=<?php echo date('Y'); ?>"
                   class="px-3 py-1.5 rounded-xl bg-card2 text-gray-300 hover:text-white text-sm transition">Today</a>
                <a href="?month=<?php echo date('m', strtotime($cal_year . '-' . $cal_month . '-01 +1 month')); ?>&year=<?php echo date('Y', strtotime($cal_year . '-' . $cal_month . '-01 +1 month')); ?>"
                   class="px-3 py-1.5 rounded-xl bg-card2 text-gray-300 hover:text-white text-sm transition"><i class="fas fa-chevron-right"></i></a>
            </div>
        </div>

        <!-- Calendar Grid -->
        <div class="rounded-2xl p-4 mb-8 bg-card">
            <div class="grid grid-cols-7 gap-1 text-center text-xs font-semibold text-gray-400 mb-2 cal-label">
                <div class="py-2">Sun</div><div class="py-2">Mon</div><div class="py-2">Tue</div><div class="py-2">Wed</div>
                <div class="py-2">Thu</div><div class="py-2">Fri</div><div class="py-2">Sat</div>
            </div>

            <?php
            $first = new DateTime($cal_year . '-' . $cal_month . '-01');
            $last  = (clone $first)->modify('last day of this month');
            $startPad = (int)$first->format('w');
            $daysInMonth = (int)$last->format('d');
            $todayStr = date('Y-m-d');
            $MAX_SLOTS = 3;

            $myBookedDates = [];
            foreach ($bookings as $b) {
                $myBookedDates[$b->booking_date] = $b;
            }

            // Count approved & pending per date separately
            $pendingCounts = [];
            foreach ($all_events as $e) {
                $d = $e->start;
                if ($e->booking_status === 'pending') {
                    if (!isset($pendingCounts[$d])) $pendingCounts[$d] = 0;
                    $pendingCounts[$d]++;
                }
            }

            $confirmedCounts = isset($confirmed_counts) ? $confirmed_counts : [];
            ?>

            <div class="grid grid-cols-7 gap-1">
                <?php for ($pad = 0; $pad < $startPad; $pad++): ?>
                <div></div>
                <?php endfor; ?>

                <?php for ($d = 1; $d <= $daysInMonth; $d++):
                    $dateStr = sprintf('%s-%02d-%02d', $cal_year, $cal_month, $d);
                    $isPast     = $dateStr < $todayStr;
                    $isToday    = $dateStr === $todayStr;
                    $isBooked   = isset($myBookedDates[$dateStr]);
                    $confirmedOnDate = isset($confirmedCounts[$dateStr]) ? $confirmedCounts[$dateStr] : 0;
                    $pendingOnDate  = isset($pendingCounts[$dateStr]) ? $pendingCounts[$dateStr] : 0;
                    $isFull     = $confirmedOnDate >= $MAX_SLOTS;
                    $slotsLeft  = $MAX_SLOTS - $confirmedOnDate;
                    $b = $isBooked ? $myBookedDates[$dateStr] : null;
                ?>

                <div class="rounded-xl p-2 min-h-[90px] transition relative cursor-pointer cal-cell cal-day
                            <?php
                            if ($isPast) echo 'opacity-40 cursor-not-allowed';
                            elseif ($isBooked) echo '';
                            elseif ($isFull) echo 'opacity-50';
                            else echo 'day-cell-available';
                            ?>
                            <?php echo $isToday ? 'cal-day-today' : 'cal-day-dispo'; ?>"
                     <?php if (!$isPast && !$isFull): ?>
                     data-date="<?php echo $dateStr; ?>"
                     data-label="<?php echo date('F j, Y', strtotime($dateStr)); ?>"
                     <?php endif; ?>>

                    <span class="text-xs font-bold cal-day-num <?php echo $isToday ? 'text-white' : ($isPast ? 'text-gray-500' : 'text-white'); ?>">
                        <?php echo $d; ?>
                    </span>

                    <?php if ($isBooked): ?>
                    <div class="mt-1 text-[10px] leading-tight px-1.5 py-0.5 rounded truncate font-medium badge-accent">
                        <i class="fas fa-circle text-[6px] mr-1 align-middle"></i><?php echo substr($b->event, 0, 10); ?>
                    </div>
                    <?php elseif ($isFull): ?>
                    <div class="mt-1 text-[10px] leading-tight px-1.5 py-0.5 rounded truncate badge-red">
                        <i class="fas fa-ban text-[8px] mr-1"></i>Full
                    </div>
                    <?php elseif ($pendingOnDate > 0 && $confirmedOnDate === 0): ?>
                    <div class="mt-1 text-[10px] leading-tight px-1.5 py-0.5 rounded truncate badge-red">
                        <i class="fas fa-clock text-[8px] mr-1"></i><?php echo $pendingOnDate; ?> pending
                    </div>
                    <div class="mt-0.5 text-[10px] leading-tight px-1.5 py-0.5 rounded day-available badge-green">
                        <i class="fas fa-plus-circle text-[8px] mr-1"></i><?php echo $slotsLeft; ?> left
                    </div>
                    <?php elseif (!$isPast): ?>
                    <div class="mt-1 text-[10px] leading-tight px-1.5 py-0.5 rounded day-available badge-green">
                        <i class="fas fa-plus-circle text-[8px] mr-1"></i><?php echo $slotsLeft; ?> left
                    </div>
                    <?php endif; ?>
                </div>
                <?php endfor; ?>
            </div>

            <!-- Legend -->
            <div class="flex gap-5 mt-4 text-xs text-gray-400 border-t border-gray-700/30 pt-3">
                <span><i class="fas fa-circle text-[8px] mr-1 text-green"></i> Available</span>
                <span><i class="fas fa-circle text-[8px] mr-1 text-accent"></i> My Booking</span>
                <span><i class="fas fa-circle text-[8px] mr-1 text-red"></i> Full / Pending</span>
            </div>
        </div>

        <!-- Booking Modal -->
        <div id="bookingModal" class="hidden fixed inset-0 bg-black/60 backdrop-blur-sm flex items-center justify-center z-50 modal-overlay">
            <div class="rounded-2xl p-6 max-w-xl w-full mx-4 max-h-[90vh] overflow-y-auto modal-content bg-card modal-box">
                <div class="flex justify-between items-center mb-5">
                    <h3 class="font-bold text-white text-lg"><i class="fas fa-calendar-plus mr-2 text-accent"></i>Book <span id="modalDateLabel"></span></h3>
                    <button class="modal-close-btn text-gray-400 hover:text-white text-xl leading-none" data-modal="bookingModal">&times;</button>
                </div>
                <form method="post" action="<?php echo site_url('client/save_booking'); ?>" class="space-y-4">
                    <?php echo form_hidden($this->security->get_csrf_token_name(), $this->security->get_csrf_hash()); ?>
                    <input type="hidden" name="booking_date" id="modalBookingDate">

                    <!-- Client Name -->
                    <div>
                        <label class="block text-gray-300 text-sm font-medium mb-1.5">Client Full Name *</label>
                        <input type="text" name="client_name" value="<?php echo $user->name; ?>" required
                               class="w-full px-4 py-2.5 input-dark">
                    </div>

                    <!-- Location -->
                    <div>
                        <label class="block text-gray-300 text-sm font-medium mb-1.5">Event Location / Address *</label>
                        <input type="text" name="place" id="bookingPlace" required placeholder="e.g. 123 Street, Barangay, City"
                               class="w-full px-4 py-2.5 input-dark">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-gray-300 text-sm font-medium mb-1.5">House / Unit No.</label>
                            <input type="text" name="house_no" placeholder="e.g. Blk 5 Lot 12"
                                   class="w-full px-4 py-2.5 input-dark">
                        </div>
                        <div>
                            <label class="block text-gray-300 text-sm font-medium mb-1.5">Landmark / House Details</label>
                            <input type="text" name="house_details" placeholder="e.g. Near church, green gate"
                                   class="w-full px-4 py-2.5 input-dark">
                        </div>
                    </div>
                    <!-- Map Preview -->
                    <div class="rounded-xl overflow-hidden bg-black/50" id="mapPreviewWrap" style="display:none">
                        <div class="relative w-full" style="padding-bottom:40%">
                            <iframe id="mapPreview" class="absolute inset-0 w-full h-full"
                                    style="border:0;filter:grayscale(0.3) brightness(0.7) contrast(1.1)"
                                    allowfullscreen="" loading="lazy"
                                    referrerpolicy="no-referrer-when-downgrade"></iframe>
                        </div>
                    </div>

                    <!-- Event & Package -->
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-gray-300 text-sm font-medium mb-1.5">Event Name *</label>
                            <input type="text" name="event" required placeholder="e.g. Wedding, Debut"
                                   class="w-full px-4 py-2.5 input-dark">
                        </div>
                        <div>
                            <label class="block text-gray-300 text-sm font-medium mb-1.5">Package *</label>
                            <select name="package" required class="w-full px-4 py-2.5 input-dark">
                                <option value="Basic">Basic — $150</option>
                                <option value="Standard">Standard — $350</option>
                                <option value="Premium">Premium — $600</option>
                                <option value="VIP">VIP — $1000</option>
                            </select>
                        </div>
                    </div>

                    <!-- Print Capacity -->
                    <div>
                        <label class="block text-gray-300 text-sm font-medium mb-1.5">Print Capacity</label>
                        <div class="flex gap-3">
                            <label class="flex-1 flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl input-dark cursor-pointer has-[:checked]:border-accent has-[:checked]:bg-accent/10 transition">
                                <input type="radio" name="print_capacity" value="50" checked class="accent-accent">
                                <span class="text-sm text-gray-300">50 Prints</span>
                            </label>
                            <label class="flex-1 flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl input-dark cursor-pointer has-[:checked]:border-accent has-[:checked]:bg-accent/10 transition">
                                <input type="radio" name="print_capacity" value="100" class="accent-accent">
                                <span class="text-sm text-gray-300">100 Prints</span>
                            </label>
                            <label class="flex-1 flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl input-dark cursor-pointer has-[:checked]:border-accent has-[:checked]:bg-accent/10 transition">
                                <input type="radio" name="print_capacity" value="unlimited" class="accent-accent">
                                <span class="text-sm text-gray-300">Unlimited</span>
                            </label>
                        </div>
                    </div>

                    <!-- Time -->
                    <div>
                        <label class="block text-gray-300 text-sm font-medium mb-1.5">Package Time *</label>
                        <div class="flex items-center gap-2">
                            <input type="time" name="start_time" required class="flex-1 px-4 py-2.5 input-dark text-sm">
                            <span class="text-gray-500 text-xs">to</span>
                            <input type="time" name="end_time" required class="flex-1 px-4 py-2.5 input-dark text-sm">
                        </div>
                    </div>

                    <!-- Payment -->
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-gray-300 text-sm font-medium mb-1.5">Payment Method *</label>
                            <select name="payment_method" required class="w-full px-4 py-2.5 input-dark">
                                <option value="gcash">GCash</option>
                                <option value="bank_transfer">Bank Transfer</option>
                                <option value="credit_card">Credit Card</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-gray-300 text-sm font-medium mb-1.5">Payment Type *</label>
                            <select name="payment_type" required class="w-full px-4 py-2.5 input-dark">
                                <option value="full">Full Payment</option>
                                <option value="half">Half Payment (50%)</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-gray-300 text-sm font-medium mb-1.5">Details / Notes</label>
                        <textarea name="details" rows="2" placeholder="Any special requests..." class="w-full px-4 py-2.5 input-dark"></textarea>
                    </div>

                    <div class="flex gap-3 pt-2">
                        <button type="submit" class="text-white px-8 py-3 rounded-xl font-semibold transition flex-1 btn-accent">
                            <i class="fas fa-paper-plane mr-2"></i>Submit Booking
                        </button>
                        <button type="button" class="px-6 py-3 rounded-xl font-medium transition text-gray-400 hover:text-white btn-dark modal-close-btn" data-modal="bookingModal">
                            Cancel
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <script>
        document.getElementById('bookingPlace')?.addEventListener('input', function() {
            var val = this.value.trim();
            var wrap = document.getElementById('mapPreviewWrap');
            var frame = document.getElementById('mapPreview');
            if (val.length > 5) {
                wrap.style.display = 'block';
                frame.src = 'https://maps.google.com/maps?q=' + encodeURIComponent(val) + '&output=embed&z=16';
            } else {
                wrap.style.display = 'none';
                frame.src = '';
            }
        });
        </script>
    </div>

    <!-- Tab: My Bookings -->
    <div class="tab-content hidden" data-tab="bookings">
        <h3 class="text-white font-bold text-lg mb-4"><i class="fas fa-list mr-2 text-accent"></i>My Bookings</h3>

        <?php if (empty($bookings)): ?>
        <div class="rounded-2xl p-6 text-center mb-6 bg-card">
            <i class="fas fa-calendar text-gray-500 text-3xl mb-2"></i>
            <p class="text-gray-400 text-sm">No bookings yet. Click a date on the calendar to get started!</p>
        </div>
        <?php else: ?>
        <div class="space-y-3 mb-6">
            <?php foreach ($bookings as $b): ?>
            <div class="rounded-2xl p-4 booking-card bg-card" style="border-left:3px solid <?php echo $b->booking_status === 'approved' ? '#22c55e' : '#f87171'; ?>;">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-full flex items-center justify-center text-sm font-bold" style="background:<?php echo $b->booking_status === 'approved' ? '#22c55e33' : '#f8717133'; ?>;color:<?php echo $b->booking_status === 'approved' ? '#22c55e' : '#f87171'; ?>;">
                            <i class="fas <?php echo $b->booking_status === 'approved' ? 'fa-check' : 'fa-clock'; ?>"></i>
                        </div>
                        <div>
                            <p class="text-white font-semibold text-sm"><?php echo $b->event; ?></p>
                            <p class="text-gray-400 text-xs"><?php echo date('M d, Y', strtotime($b->booking_date)); ?> &bull; <?php echo date('h:i A', strtotime($b->start_time ?? $b->booking_time)); ?> — <?php echo date('h:i A', strtotime($b->end_time)); ?></p>
                            <p class="text-gray-500 text-xs"><?php echo $b->place; ?> &bull; <?php echo $b->package; ?> &bull; <?php echo ucfirst($b->payment_method); ?> &bull; Prints: <?php echo $b->print_capacity ?: '50'; ?></p>
                            <p class="text-accent text-xs font-medium countdown-timer" data-date="<?php echo $b->booking_date; ?>" data-time="<?php echo $b->start_time ?? $b->booking_time; ?>"></p>
                        </div>
                    </div>
                    <div class="text-right flex flex-col items-end gap-1">
                        <span class="text-xs font-semibold" style="color:<?php echo $b->booking_status === 'approved' ? '#22c55e' : '#f87171'; ?>;">
                            <?php echo ucfirst($b->booking_status); ?>
                        </span>
                        <span class="text-xs <?php echo $b->payment_status === 'paid' ? 'text-white' : ($b->payment_status === 'pending' ? 'text-yellow-400' : 'text-red-400'); ?>" style="<?php echo $b->payment_status === 'paid' ? 'color:#e0b775;' : ($b->payment_status === 'pending' ? 'color:#eab308;' : ''); ?>">
                            <?php echo $b->payment_status === 'pending' ? 'Waiting Confirmation' : ucfirst($b->payment_status); ?> / <?php echo ucfirst($b->payment_type); ?>
                        </span>
                        <?php if ($b->booking_status === 'approved'): ?>
                        <button onclick="openBookingDetail(<?php echo htmlspecialchars(json_encode([
                            'event' => $b->event, 'booking_date' => $b->booking_date,
                            'start_time' => $b->start_time ?? $b->booking_time, 'end_time' => $b->end_time,
                            'place' => $b->place, 'house_no' => $b->house_no, 'house_details' => $b->house_details,
                            'package' => $b->package, 'print_capacity' => $b->print_capacity,
                            'payment_method' => $b->payment_method, 'payment_type' => $b->payment_type,
                            'payment_status' => $b->payment_status, 'client_name' => $b->client_name,
                        ]), ENT_QUOTES, 'UTF-8'); ?>);"
                                class="mt-1 text-white px-3 py-1.5 rounded-lg text-xs font-medium transition btn-accent">
                            <i class="fas fa-eye mr-1"></i>Details
                        </button>
                        <?php endif; ?>
                        <?php if ($b->booking_status === 'approved' && $b->payment_status === 'unpaid'): ?>
                        <button onclick="openPaymentModal(<?php echo $b->id; ?>, '<?php echo $user->name; ?>', '<?php echo $b->payment_method; ?>', '<?php echo $b->package; ?>'); document.getElementById('paymentBookingId').value='<?php echo $b->id; ?>'"
                                class="mt-1 text-white px-3 py-1.5 rounded-lg text-xs font-medium transition btn-accent">
                            <i class="fas fa-credit-card mr-1"></i>Pay
                        </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <!-- Booking Detail Modal (Client) -->
    <div id="clientBookingDetail" class="hidden fixed inset-0 bg-black/60 backdrop-blur-sm flex items-center justify-center z-50 modal-overlay" onclick="closeBookingDetail(event)">
        <div class="rounded-2xl p-6 max-w-lg w-full mx-4 max-h-[90vh] overflow-y-auto modal-content bg-card modal-box animate-popup" onclick="event.stopPropagation()">
            <div class="flex justify-between items-center mb-5">
                <h3 class="font-bold text-white text-lg"><i class="fas fa-receipt mr-2 text-accent"></i>Booking Details</h3>
                <button onclick="closeBookingDetail()" class="text-gray-400 hover:text-white text-xl leading-none">&times;</button>
            </div>

            <div class="space-y-4 text-sm" id="bdClientContent"></div>
        </div>
    </div>

    <script>
    function openBookingDetail(b) {
        var html = '';
        html += '<div class="grid grid-cols-2 gap-3">';
        html += '  <div class="rounded-xl p-3 bg-card2"><p class="text-gray-500 text-[10px] uppercase mb-1">Client</p><p class="text-white font-semibold">' + esc(b.client_name) + '</p></div>';
        html += '  <div class="rounded-xl p-3 bg-card2"><p class="text-gray-500 text-[10px] uppercase mb-1">Event</p><p class="text-white font-semibold">' + esc(b.event) + '</p></div>';
        html += '  <div class="col-span-2 rounded-xl p-3 bg-card2"><p class="text-gray-500 text-[10px] uppercase mb-1">Location</p><p class="text-white">' + esc(b.place) + (b.house_no ? ', ' + esc(b.house_no) : '') + '</p>';
        if (b.house_details) html += '<p class="text-gray-400 text-xs mt-0.5">' + esc(b.house_details) + '</p>';
        if (b.place) html += '<div class="mt-2 rounded-lg overflow-hidden bg-black/50" style="max-height:120px"><iframe src="https://maps.google.com/maps?q=' + encodeURIComponent(b.place) + '&output=embed&z=15" class="w-full h-[120px]" style="border:0;filter:grayscale(0.3) brightness(0.7)" loading="lazy"></iframe></div>';
        html += '</div>';
        html += '  <div class="rounded-xl p-3 bg-card2"><p class="text-gray-500 text-[10px] uppercase mb-1">Date & Time</p><p class="text-white">' + formatDate(b.booking_date) + '</p><p class="text-gray-400 text-xs">' + b.start_time + ' — ' + b.end_time + '</p></div>';
        html += '  <div class="rounded-xl p-3 bg-card2"><p class="text-gray-500 text-[10px] uppercase mb-1">Package</p><p class="text-white font-semibold">' + esc(b.package) + '</p><p class="text-gray-400 text-xs">Prints: ' + (b.print_capacity || '50') + '</p></div>';
        html += '  <div class="rounded-xl p-3 bg-card2"><p class="text-gray-500 text-[10px] uppercase mb-1">Payment Method</p><p class="text-white capitalize">' + esc(b.payment_method || '\u2014') + '</p></div>';
        html += '  <div class="rounded-xl p-3 bg-card2"><p class="text-gray-500 text-[10px] uppercase mb-1">Payment Type</p><p class="text-white capitalize">' + (b.payment_type === 'half' ? 'Half Payment (50%)' : 'Full Payment') + '</p></div>';
        html += '</div>';

        var payStatus = '';
        if (b.payment_status === 'paid') payStatus = '<span class="text-green"><i class="fas fa-check-circle mr-1"></i>Paid</span>';
        else if (b.payment_status === 'pending') payStatus = '<span class="text-yellow-400"><i class="fas fa-clock mr-1"></i>Waiting Confirmation</span>';
        else payStatus = '<span class="text-red-400"><i class="fas fa-times-circle mr-1"></i>Unpaid</span>';
        html += '<div class="rounded-xl p-3 bg-card2 mt-3 flex items-center justify-between"><span class="text-gray-500 text-[10px] uppercase">Payment Status</span><span class="text-sm font-semibold">' + payStatus + '</span></div>';

        document.getElementById('bdClientContent').innerHTML = html;
        document.getElementById('clientBookingDetail').classList.remove('hidden');
    }

    function closeBookingDetail(e) {
        if (e && e.target !== e.currentTarget) return;
        document.getElementById('clientBookingDetail').classList.add('hidden');
    }

    function esc(s) { var d = document.createElement('div'); d.appendChild(document.createTextNode(s || '')); return d.innerHTML; }
    function formatDate(d) { var dt = new Date(d + 'T00:00:00'); return dt.toLocaleDateString('en-US', { weekday:'short', month:'short', day:'numeric', year:'numeric' }); }

    // Live countdown timers on booking cards
    function updateCountdowns() {
        document.querySelectorAll('.countdown-timer').forEach(function(el) {
            var dateStr = el.dataset.date;
            var timeStr = el.dataset.time;
            if (!dateStr) return;
            var eventTime = new Date(dateStr + 'T' + (timeStr || '00:00:00')).getTime();
            var now = Date.now();
            var diff = eventTime - now;
            if (diff <= 0) { el.textContent = 'Ongoing'; return; }
            var days = Math.floor(diff / 86400000);
            var hours = Math.floor((diff % 86400000) / 3600000);
            var minutes = Math.floor((diff % 3600000) / 60000);
            if (days > 0)       el.textContent = days + 'd ' + hours + 'h until event';
            else if (hours > 0)  el.textContent = hours + 'h ' + minutes + 'm until event';
            else                 el.textContent = minutes + 'm until event';
        });
    }
    updateCountdowns();
    setInterval(updateCountdowns, 30000);
    </script>

</div>

<!-- Profile Modal -->
<div id="profileModal" class="hidden fixed inset-0 bg-black/60 backdrop-blur-sm flex items-center justify-center z-50 modal-overlay">
    <div class="rounded-2xl p-6 max-w-md w-full mx-4 modal-content bg-card modal-box">
        <div class="flex justify-between items-center mb-5">
            <h3 class="font-bold text-white text-lg"><i class="fas fa-user-cog mr-2 text-accent"></i>My Account</h3>
            <button class="modal-close-btn text-gray-400 hover:text-white text-xl leading-none" data-modal="profileModal">&times;</button>
        </div>

        <div class="flex items-center gap-4 mb-5 pb-4 border-b border-gray-700/30">
            <div class="w-14 h-14 rounded-full flex items-center justify-center font-bold text-xl badge-accent">
                <?php echo substr($user->name, 0, 1); ?>
            </div>
            <div>
                <p class="text-white font-semibold"><?php echo $user->name; ?></p>
                <p class="text-gray-400 text-sm"><?php echo $user->email; ?></p>
                <span class="inline-block mt-1 px-2 py-0.5 rounded-full text-xs font-medium badge-accent">Client</span>
            </div>
        </div>

        <form method="post" action="<?php echo site_url('client/update_profile'); ?>">
            <?php echo form_hidden($this->security->get_csrf_token_name(), $this->security->get_csrf_hash()); ?>
            <div class="mb-4">
                <label class="block text-gray-300 text-sm font-medium mb-1.5">Full Name</label>
                <input type="text" name="name" value="<?php echo $user->name; ?>" class="w-full px-4 py-2.5 input-dark">
            </div>
            <div class="mb-5">
                <label class="block text-gray-300 text-sm font-medium mb-1.5">Email</label>
                <input type="email" name="email" value="<?php echo $user->email; ?>" class="w-full px-4 py-2.5 input-dark">
            </div>
            <button type="submit" class="text-white px-6 py-2.5 rounded-xl font-semibold transition w-full btn-accent">
                <i class="fas fa-save mr-2"></i>Update Profile
            </button>
        </form>
    </div>
</div>

<!-- Payment Modal -->
<div id="paymentModal" class="hidden fixed inset-0 bg-black/60 backdrop-blur-sm flex items-center justify-center z-50 modal-overlay">
    <div class="rounded-2xl p-6 max-w-lg w-full mx-4 max-h-[90vh] overflow-y-auto modal-content bg-card modal-box">
        <div class="flex justify-between items-center mb-5">
            <h3 class="font-bold text-white text-lg"><i class="fas fa-credit-card mr-2 text-accent"></i>Complete Payment</h3>
            <button class="modal-close-btn text-gray-400 hover:text-white text-xl leading-none" data-modal="paymentModal">&times;</button>
        </div>

        <form method="post" action="" id="paymentForm" enctype="multipart/form-data">
            <?php echo form_hidden($this->security->get_csrf_token_name(), $this->security->get_csrf_hash()); ?>
            <input type="hidden" id="paymentBookingId" name="booking_id">

            <!-- Booking ID (read-only) -->
            <div class="mb-4">
                <label class="block text-gray-300 text-sm font-medium mb-1.5">Booking ID</label>
                <input type="text" id="paymentBookingDisplay" class="w-full px-4 py-2.5 input-dark text-gray-400" readonly>
            </div>

            <!-- Client Name (read-only) -->
            <div class="mb-4">
                <label class="block text-gray-300 text-sm font-medium mb-1.5">Client Name</label>
                <input type="text" id="paymentClientName" name="client_name" value="<?php echo $user->name; ?>" class="w-full px-4 py-2.5 input-dark" readonly>
            </div>

            <!-- Email for Receipt -->
            <div class="mb-4">
                <label class="block text-gray-300 text-sm font-medium mb-1.5">Email for Receipt <span class="text-red-400">*</span></label>
                <input type="email" name="receipt_email" id="receiptEmail" value="<?php echo $user->email; ?>" required
                       placeholder="your.email@gmail.com"
                       class="w-full px-4 py-2.5 input-dark">
                <p class="text-gray-500 text-xs mt-1">A payment receipt will be sent to this email.</p>
            </div>

            <!-- Payment Method -->
            <div class="mb-4">
                <label class="block text-gray-300 text-sm font-medium mb-1.5">Payment Method</label>
                <select name="payment_method" id="paymentMethodSelect" class="w-full px-4 py-2.5 input-dark text-sm">
                    <option value="gcash">GCash</option>
                    <option value="credit_card">Credit Card</option>
                </select>
            </div>

            <!-- Amount -->
            <div class="mb-4">
                <label class="block text-gray-300 text-sm font-medium mb-1.5">Amount to Pay</label>
                <input type="number" name="amount" id="paymentAmount" placeholder="e.g. 150.00" step="0.01" min="0"
                       class="w-full px-4 py-2.5 input-dark">
            </div>

            <!-- Payment Type -->
            <div class="mb-4">
                <label class="block text-gray-300 text-sm font-medium mb-1.5">Payment Type</label>
                <select name="payment_type" class="w-full px-4 py-2.5 input-dark text-sm">
                    <option value="full">Full Payment</option>
                    <option value="half">Half Payment (50%)</option>
                </select>
            </div>

            <!-- GCash Section -->
            <div id="gcashSection" class="rounded-xl p-4 mb-4 bg-card2">
                <p class="text-white font-semibold text-sm mb-2"><i class="fas fa-mobile-alt mr-2 text-accent"></i>GCash Payment</p>
                <div class="flex gap-4 mb-3">
                    <div class="w-32 h-32 rounded-xl flex items-center justify-center overflow-hidden shrink-0 bg-white">
                        <img id="gcashQrCode" src="<?php echo base_url('assets/images/gcash-qr.png'); ?>" alt="GCash QR" class="w-full h-full object-contain">
                    </div>
                    <div class="flex flex-col justify-center">
                        <p class="text-gray-300 text-xs">Scan QR or send payment to:</p>
                        <p class="text-white font-bold text-base">09624238760</p>
                        <p class="text-gray-500 text-xs">The Photo Cabin - GCash</p>
                    </div>
                </div>
                <label class="block text-gray-300 text-xs font-medium mb-1">Upload Screenshot of Payment</label>
                <input type="file" name="payment_proof" accept="image/*" class="w-full text-sm text-gray-400 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:text-xs file:font-medium file:text-white file:bg-[#e0b775] file:border-0 cursor-pointer">
            </div>

            <!-- Credit Card Section -->
            <div id="cardSection" class="hidden rounded-xl p-4 mb-4 bg-card2">
                <p class="text-white font-semibold text-sm mb-3"><i class="fas fa-credit-card mr-2 text-accent"></i>Card Details</p>
                <div class="mb-3">
                    <label class="block text-gray-300 text-xs font-medium mb-1">Card Number</label>
                    <input type="text" name="card_number" placeholder="1234 5678 9012 3456" maxlength="19"
                           class="w-full px-4 py-2.5 rounded-xl bg-card-plain border border-gray-600/50 text-white placeholder-gray-500 text-sm focus:outline-none">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-gray-300 text-xs font-medium mb-1">Expiry Date</label>
                        <input type="text" name="card_expiry" placeholder="MM/YY" maxlength="5"
                               class="w-full px-4 py-2.5 rounded-xl bg-card-plain border border-gray-600/50 text-white placeholder-gray-500 text-sm focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-gray-300 text-xs font-medium mb-1">CVV</label>
                        <input type="text" name="card_cvv" placeholder="123" maxlength="4"
                               class="w-full px-4 py-2.5 rounded-xl bg-card-plain border border-gray-600/50 text-white placeholder-gray-500 text-sm focus:outline-none">
                    </div>
                </div>
            </div>

            <button type="submit" class="w-full text-white px-6 py-3 rounded-xl font-semibold transition btn-accent">
                <i class="fas fa-check-circle mr-2"></i>Confirm Payment
            </button>
        </form>
    </div>
</div>

<script>
var CLIENT_PAY_URL = '<?php echo site_url('client/pay/'); ?>';
</script>
<script src="<?php echo base_url('assets/js/client.js'); ?>"></script>
<script>
(function() {
    var tabs = document.querySelectorAll('.tab-btn');
    tabs.forEach(function(btn) {
        btn.addEventListener('click', function() {
            var tab = this.getAttribute('data-tab');
            tabs.forEach(function(t) { t.classList.remove('active'); });
            this.classList.add('active');
            document.querySelectorAll('.tab-content').forEach(function(p) {
                p.classList.add('hidden');
                if (p.getAttribute('data-tab') === tab) p.classList.remove('hidden');
            });
        });
    });
})();
</script>

<?php $this->load->view('partials/chat_widget'); ?>