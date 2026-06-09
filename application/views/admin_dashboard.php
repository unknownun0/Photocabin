<nav class="border-b border-gray-700/30 nav-bar">
    <div class="max-w-7xl mx-auto px-4 flex items-center justify-between h-16">
        <a href="<?php echo site_url(); ?>" class="flex items-center gap-3 text-white font-bold text-lg">
            <img src="<?php echo base_url('assets/images/logo.png'); ?>" alt="The Photo Cabin" class="h-9 w-auto">
            ADMIN PANEL
        </a>
        <div class="flex items-center gap-4 text-sm">
            <a href="<?php echo site_url('home/gallery'); ?>" class="text-gray-400 hover:text-white transition"><i class="fas fa-images"></i></a>
            <span class="font-medium text-accent"><?php echo $this->session->userdata('name'); ?></span>
            <a href="<?php echo site_url('logout'); ?>" class="text-gray-400 hover:text-white transition"><i class="fas fa-sign-out-alt"></i></a>
        </div>
    </div>
</nav>

<div class="max-w-7xl mx-auto px-4 py-6">

    <!-- Tab Navigation -->
    <div class="flex gap-6 border-b border-gray-700/30 mb-6 tab-nav">
        <a href="?tab=calendar"    class="pb-3 text-sm font-medium transition tab-link <?php echo $tab === 'calendar' ? 'tab-active' : 'tab-inactive hover:text-white'; ?>">
            <i class="fas fa-calendar-alt mr-1"></i> Calendar
        </a>
        <a href="?tab=history"     class="pb-3 text-sm font-medium transition tab-link <?php echo $tab === 'history' ? 'tab-active' : 'tab-inactive hover:text-white'; ?>">
            <i class="fas fa-list mr-1"></i> Booking History
        </a>
        <a href="?tab=management"  class="pb-3 text-sm font-medium transition tab-link <?php echo $tab === 'management' ? 'tab-active' : 'tab-inactive hover:text-white'; ?>">
            <i class="fas fa-users mr-1"></i> Management
        </a>
        <a href="?tab=messages"   class="pb-3 text-sm font-medium transition tab-link <?php echo $tab === 'messages' ? 'tab-active' : 'tab-inactive hover:text-white'; ?>">
            <i class="fas fa-comments mr-1"></i> Messages
        </a>
        <a href="?tab=gallery"    class="pb-3 text-sm font-medium transition tab-link <?php echo $tab === 'gallery' ? 'tab-active' : 'tab-inactive hover:text-white'; ?>">
            <i class="fas fa-images mr-1"></i> Gallery
        </a>
    </div>

    <!-- Stats -->
    <div class="flex gap-4 mb-6 text-sm stat-box">
        <div class="stat-box-item">
            <span class="text-gray-400">Pending</span>
            <span class="ml-2 font-bold text-red"><?php echo $pending_count; ?></span>
        </div>
        <div class="stat-box-item">
            <span class="text-gray-400">Approved</span>
            <span class="ml-2 font-bold text-green"><?php echo $approved_count; ?></span>
        </div>
    </div>

    <?php if ($this->session->flashdata('success')): ?>
    <div class="flash-gold px-4 py-3 mb-4 text-sm">
        <?php echo $this->session->flashdata('success'); ?>
    </div>
    <?php endif; ?>

    <?php
    $MAX_SLOTS = 3;
    // Build per-date event lookup
    $eventMap = [];
    $pendingMap = [];
    $approvedMap = [];
    foreach ($events as $e) {
        $eventMap[$e->start][] = $e;
        if ($e->booking_status === 'pending') {
            if (!isset($pendingMap[$e->start])) $pendingMap[$e->start] = 0;
            $pendingMap[$e->start]++;
        }
        if ($e->booking_status === 'approved') {
            if (!isset($approvedMap[$e->start])) $approvedMap[$e->start] = 0;
            $approvedMap[$e->start]++;
        }
    }
    $first      = new DateTime($cal_year . '-' . $cal_month . '-01');
    $last       = (clone $first)->modify('last day of this month');
    $startPad   = (int)$first->format('w');
    $daysInMonth = (int)$last->format('d');
    $todayStr   = date('Y-m-d');
    $prevMonth  = (clone $first)->modify('-1 month');
    $nextMonth  = (clone $first)->modify('+1 month');
    ?>

    <!-- ===== TAB 1: Calendar ===== -->
    <?php if ($tab === 'calendar'): ?>

    <div class="flex items-center justify-between mb-4">
        <h2 class="text-white font-bold text-xl">
            <i class="fas fa-calendar-alt mr-2 text-accent"></i>
            <?php echo $first->format('F Y'); ?>
        </h2>
        <div class="flex gap-2">
            <a href="?tab=calendar&month=<?php echo $prevMonth->format('m'); ?>&year=<?php echo $prevMonth->format('Y'); ?>"
               class="px-3 py-1.5 rounded-xl bg-card2 text-gray-300 hover:text-white text-sm transition">
                <i class="fas fa-chevron-left"></i>
            </a>
            <a href="?tab=calendar"
               class="px-3 py-1.5 rounded-xl bg-card2 text-gray-300 hover:text-white text-sm transition">Today</a>
            <a href="?tab=calendar&month=<?php echo $nextMonth->format('m'); ?>&year=<?php echo $nextMonth->format('Y'); ?>"
               class="px-3 py-1.5 rounded-xl bg-card2 text-gray-300 hover:text-white text-sm transition">
                <i class="fas fa-chevron-right"></i>
            </a>
        </div>
    </div>

    <div class="rounded-2xl p-4 mb-8 bg-card">
        <div class="grid grid-cols-7 gap-1 text-center text-xs font-semibold text-gray-400 mb-2 cal-label">
            <div class="py-2">Sun</div><div class="py-2">Mon</div><div class="py-2">Tue</div><div class="py-2">Wed</div>
            <div class="py-2">Thu</div><div class="py-2">Fri</div><div class="py-2">Sat</div>
        </div>

        <div class="grid grid-cols-7 gap-1">
            <?php for ($pad = 0; $pad < $startPad; $pad++): ?>
            <div></div>
            <?php endfor; ?>

            <?php for ($d = 1; $d <= $daysInMonth; $d++):
                $dateStr = sprintf('%s-%02d', $cal_year . '-' . $cal_month, $d);
                $evts = isset($eventMap[$dateStr]) ? $eventMap[$dateStr] : [];
                $isToday = $dateStr === $todayStr;

                $confirmedCount = 0;
                $approvedUnpaidCount = 0;
                $pendingCount = 0;
                foreach ($evts as $evt) {
                    if ($evt->booking_status === 'approved' && $evt->payment_status === 'paid') $confirmedCount++;
                    else if ($evt->booking_status === 'approved') $approvedUnpaidCount++;
                    else if ($evt->booking_status === 'pending') $pendingCount++;
                }
                $slotsLeft = $MAX_SLOTS - $confirmedCount;
                $isFull = $confirmedCount >= $MAX_SLOTS;

                $hoverClass = '';
                if ($pendingCount > 0) $hoverClass = 'day-has-pending';
                elseif ($confirmedCount > 0) $hoverClass = 'day-has-approved';
            ?>
            <div class="rounded-xl p-2 min-h-[95px] transition cursor-pointer relative cal-cell cal-day <?php echo $hoverClass; ?> <?php echo $isToday ? 'cal-day-today' : 'cal-day-dispo'; ?>"
                 data-date="<?php echo $dateStr; ?>"
                 data-label="<?php echo date('F j, Y', strtotime($dateStr)); ?>">

                <span class="text-xs font-bold text-white cal-day-num"><?php echo $d; ?></span>

                <?php if ($isFull && $pendingCount === 0 && $approvedUnpaidCount === 0): ?>
                <div class="mt-1 text-[10px] leading-tight px-1 py-0.5 rounded truncate font-medium" style="background:#ef444433;color:#f87171;">
                    <i class="fas fa-ban text-[8px] mr-0.5"></i>Full
                </div>
                <?php elseif ($confirmedCount > 0): ?>
                <div class="mt-1 text-[10px] leading-tight px-1 py-0.5 rounded text-white truncate font-medium bg-green">
                    <i class="fas fa-check-circle text-[8px] mr-0.5"></i><?php echo $confirmedCount; ?>/<?php echo $MAX_SLOTS; ?> confirmed
                </div>
                <?php endif; ?>
                <?php if ($approvedUnpaidCount > 0): ?>
                <div class="mt-0.5 text-[10px] leading-tight px-1 py-0.5 rounded truncate" style="background:#e0b77533;color:#e0b775;">
                    <i class="fas fa-clock text-[8px] mr-0.5"></i><?php echo $approvedUnpaidCount; ?> approved
                </div>
                <?php endif; ?>
                <?php if ($pendingCount > 0): ?>
                <div class="mt-0.5 text-[10px] leading-tight px-1 py-0.5 rounded truncate badge-red">
                    <i class="fas fa-clock text-[8px] mr-0.5"></i><?php echo $pendingCount; ?> pending
                </div>
                <?php endif; ?>
                <?php if (!$isFull && $confirmedCount > 0): ?>
                <div class="mt-0.5 text-[10px] leading-tight px-1 py-0.5 rounded truncate badge-accent" style="background:#2a292f;">
                    <?php echo $slotsLeft; ?> slot<?php echo $slotsLeft !== 1 ? 's' : ''; ?> left
                </div>
                <?php endif; ?>
            </div>
            <?php endfor; ?>
        </div>

        <div class="flex gap-5 mt-4 text-xs text-gray-400 border-t border-gray-700/30 pt-3">
            <span><i class="fas fa-circle text-[8px] mr-1 text-green"></i> Confirmed</span>
            <span><i class="fas fa-circle text-[8px] mr-1 text-accent"></i> Approved</span>
            <span><i class="fas fa-circle text-[8px] mr-1 text-red"></i> Pending</span>
        </div>
    </div>

    <!-- Day Detail Modal -->
    <div id="dayDetail" class="hidden fixed inset-0 bg-black/60 backdrop-blur-sm flex items-center justify-center z-50 modal-overlay">
        <div class="rounded-2xl p-6 max-w-lg w-full mx-4 max-h-[85vh] overflow-y-auto modal-content bg-card modal-box">
            <div class="flex justify-between items-center mb-4">
                <h3 class="font-bold text-white text-lg" id="dayInfo"></h3>
                <button class="modal-close-btn text-gray-400 hover:text-white text-xl leading-none" data-modal="dayDetail">&times;</button>
            </div>
            <div id="dayEvents" class="space-y-3"></div>
            <p id="dayEmpty" class="text-gray-500 text-sm text-center py-6 hidden">No bookings for this day.</p>
        </div>
    </div>

    <!-- ===== TAB 2: Booking History ===== -->
    <?php elseif ($tab === 'history'): ?>

    <div class="mb-4">
        <form method="get" action="" id="filterForm">
            <input type="hidden" name="tab" value="history">

            <!-- Mode Tabs -->
            <div class="flex gap-1 mb-3">
                <?php $modes = ['day'=>'Day','week'=>'Week','month'=>'Month','year'=>'Year']; ?>
                <?php foreach ($modes as $k => $v): ?>
                <button type="submit" name="filter_mode" value="<?php echo $k; ?>"
                        class="px-4 py-2 rounded-xl text-sm font-medium transition"
                        style="background:<?php echo $filter_mode === $k ? '#e0b775' : '#2d2c33'; ?>;color:<?php echo $filter_mode === $k ? 'white' : '#9CA3AF'; ?>">
                    <?php echo $v; ?>
                </button>
                <?php endforeach; ?>
            </div>

            <!-- Day Picker -->
            <div class="flex items-center gap-3 <?php echo $filter_mode === 'day' ? '' : 'hidden'; ?>" id="dayFilter">
                <input type="date" name="filter_day" value="<?php echo $filter_day; ?>"
                       class="px-3 py-2 rounded-xl bg-card2 border border-gray-600/50 text-white text-sm focus:outline-none">
                <button type="submit" class="px-4 py-2 rounded-xl text-sm font-medium text-white btn-accent">
                    <i class="fas fa-filter mr-1"></i>Go
                </button>
            </div>

            <!-- Week Picker -->
            <div class="flex items-center gap-3 <?php echo $filter_mode === 'week' ? '' : 'hidden'; ?>" id="weekFilter">
                <input type="date" name="filter_week" value="<?php echo $filter_week; ?>"
                       class="px-3 py-2 rounded-xl bg-card2 border border-gray-600/50 text-white text-sm focus:outline-none">
                <span class="text-gray-400 text-sm">Week of</span>
                <button type="submit" class="px-4 py-2 rounded-xl text-sm font-medium text-white btn-accent">
                    <i class="fas fa-filter mr-1"></i>Go
                </button>
            </div>

            <!-- Month Picker -->
            <div class="flex items-center gap-3 <?php echo $filter_mode === 'month' ? '' : 'hidden'; ?>" id="monthFilter">
                <select name="filter_month" class="px-3 py-2 rounded-xl bg-card2 border border-gray-600/50 text-white text-sm focus:outline-none">
                    <?php for ($m = 1; $m <= 12; $m++): ?>
                    <option value="<?php echo $m; ?>" <?php echo $filter_month == $m ? 'selected' : ''; ?>><?php echo date('F', strtotime('2024-' . $m . '-01')); ?></option>
                    <?php endfor; ?>
                </select>
                <select name="filter_year" class="px-3 py-2 rounded-xl bg-card2 border border-gray-600/50 text-white text-sm focus:outline-none">
                    <?php for ($y = date('Y') - 2; $y <= date('Y') + 2; $y++): ?>
                    <option value="<?php echo $y; ?>" <?php echo $filter_year == $y ? 'selected' : ''; ?>><?php echo $y; ?></option>
                    <?php endfor; ?>
                </select>
                <button type="submit" class="px-4 py-2 rounded-xl text-sm font-medium text-white btn-accent">
                    <i class="fas fa-filter mr-1"></i>Go
                </button>
            </div>

            <!-- Year Picker -->
            <div class="flex items-center gap-3 <?php echo $filter_mode === 'year' ? '' : 'hidden'; ?>" id="yearFilter">
                <select name="filter_year" class="px-3 py-2 rounded-xl bg-card2 border border-gray-600/50 text-white text-sm focus:outline-none">
                    <?php for ($y = date('Y') - 2; $y <= date('Y') + 2; $y++): ?>
                    <option value="<?php echo $y; ?>" <?php echo $filter_year == $y ? 'selected' : ''; ?>><?php echo $y; ?></option>
                    <?php endfor; ?>
                </select>
                <button type="submit" class="px-4 py-2 rounded-xl text-sm font-medium text-white btn-accent">
                    <i class="fas fa-filter mr-1"></i>Go
                </button>
            </div>
        </form>

        <p class="text-gray-400 text-sm mt-3"><i class="fas fa-calendar-check mr-1 text-accent"></i> Showing: <span class="text-white font-medium"><?php echo $date_label; ?></span></p>
    </div>

    <div class="rounded-2xl overflow-hidden history-table bg-card">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-gray-400 text-xs uppercase border-b border-gray-700/30">
                        <th class="text-left px-4 py-3 font-medium">Client</th>
                        <th class="text-left px-4 py-3 font-medium">Event</th>
                        <th class="text-left px-4 py-3 font-medium">Date</th>
                        <th class="text-left px-4 py-3 font-medium">Time</th>
                        <th class="text-left px-4 py-3 font-medium">Package</th>
                        <th class="text-left px-4 py-3 font-medium">Payment</th>
                        <th class="text-left px-4 py-3 font-medium">Status</th>
                        <th class="text-left px-4 py-3 font-medium">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($filtered as $b): ?>
                    <tr class="border-b border-gray-700/20 hover:bg-card2 transition <?php echo $b->booking_status === 'approved' ? 'cursor-pointer' : ''; ?>"
                        <?php if ($b->booking_status === 'approved'): ?>
                        data-booking="<?php echo htmlspecialchars(json_encode([
                            'id' => $b->id,
                            'client_name' => $b->client_name,
                            'event' => $b->event,
                            'booking_date' => $b->booking_date,
                            'start_time' => $b->start_time ?? $b->booking_time,
                            'end_time' => $b->end_time,
                            'place' => $b->place,
                            'house_no' => $b->house_no,
                            'house_details' => $b->house_details,
                            'package' => $b->package,
                            'print_capacity' => $b->print_capacity,
                            'details' => $b->details,
                            'payment_method' => $b->payment_method,
                            'payment_status' => $b->payment_status,
                            'payment_type' => $b->payment_type,
                            'payment_proof' => $b->payment_proof,
                            'client_email' => $b->client_email,
                        ]), ENT_QUOTES, 'UTF-8'); ?>"
                        <?php endif; ?>>
                        <td class="px-4 py-3 text-white"><?php echo $b->client_name; ?></td>
                        <td class="px-4 py-3 text-gray-300"><?php echo $b->event; ?></td>
                        <td class="px-4 py-3 text-gray-400"><?php echo date('M d, Y', strtotime($b->booking_date)); ?></td>
                        <td class="px-4 py-3 text-gray-400"><?php echo date('h:i A', strtotime($b->start_time ?? $b->booking_time)); ?> — <?php echo date('h:i A', strtotime($b->end_time)); ?></td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-1 rounded-lg text-xs font-medium badge-gray"><?php echo $b->package; ?></span>
                        </td>
                        <td class="px-4 py-3">
                            <span class="text-xs <?php echo $b->payment_status === 'paid' ? 'text-white' : 'text-red-400'; ?>" style="<?php echo $b->payment_status === 'paid' ? 'color:#e0b775;' : ''; ?>">
                                <?php echo ucfirst($b->payment_status); ?> / <?php echo ucfirst($b->payment_type); ?>
                            </span>
                        </td>
                        <td class="px-4 py-3">
                            <?php if ($b->booking_status === 'approved'): ?>
                            <span class="text-xs font-semibold text-green"><i class="fas fa-check-circle mr-1"></i>Approved</span>
                            <?php elseif ($b->booking_status === 'disapproved'): ?>
                            <span class="text-xs font-semibold text-red-400"><i class="fas fa-times-circle mr-1"></i>Disapproved</span>
                            <?php elseif ($b->booking_status === 'cancelled'): ?>
                            <span class="text-xs font-semibold text-gray-400"><i class="fas fa-ban mr-1"></i>Cancelled</span>
                            <?php else: ?>
                            <span class="text-xs font-semibold text-red"><i class="fas fa-clock mr-1"></i>Pending</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex gap-1.5 action-btns">
                                <?php if ($b->booking_status === 'pending'): ?>
                                <a href="<?php echo site_url('admin/approve/' . $b->id); ?>"
                                   class="px-2.5 py-1.5 rounded-lg text-xs font-medium transition text-white btn-green">
                                    <i class="fas fa-check mr-1"></i>Approve
                                </a>
                                <a href="<?php echo site_url('admin/disapprove/' . $b->id); ?>"
                                   class="px-2.5 py-1.5 rounded-lg text-xs font-medium transition btn-red text-white"
                                   onclick="return confirm('Disapprove this booking?')">
                                    <i class="fas fa-times mr-1"></i>Disapprove
                                </a>
                                <?php endif; ?>
                                <button data-resched="<?php echo $b->id; ?>"
                                        data-date="<?php echo $b->booking_date; ?>"
                                        data-time="<?php echo $b->start_time ?? $b->booking_time; ?>"
                                        data-end="<?php echo $b->end_time; ?>"
                                        class="px-2.5 py-1.5 rounded-lg text-xs font-medium transition text-white btn-resched">
                                    <i class="fas fa-calendar-alt mr-1"></i>Resched
                                </button>
                                <?php if ($b->payment_status === 'pending'): ?>
                                <a href="<?php echo site_url('admin/confirm_payment/' . $b->id); ?>"
                                   class="px-2.5 py-1.5 rounded-lg text-xs font-medium transition text-white btn-confirm-pay"
                                   onclick="return confirm('Confirm payment for this booking? A receipt will be sent to the client.')">
                                    <i class="fas fa-check-circle mr-1"></i>Confirm Payment
                                </a>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Reschedule Modal -->
    <div id="reschedModal" class="hidden fixed inset-0 bg-black/60 backdrop-blur-sm flex items-center justify-center z-50 modal-overlay">
        <div class="rounded-2xl p-6 max-w-sm w-full mx-4 modal-content bg-card modal-box">
            <div class="flex justify-between items-center mb-5">
                <h3 class="font-bold text-white"><i class="fas fa-calendar-alt mr-2 text-accent"></i>Reschedule Booking</h3>
                <button class="modal-close-btn text-gray-400 hover:text-white text-xl leading-none" data-modal="reschedModal">&times;</button>
            </div>
            <form method="post" action="" id="reschedForm">
                <?php echo form_hidden($this->security->get_csrf_token_name(), $this->security->get_csrf_hash()); ?>
                <div class="mb-4">
                    <label class="block text-gray-300 text-sm font-medium mb-1.5">New Date</label>
                    <input type="date" name="booking_date" id="reschedDate" required
                           class="w-full px-4 py-2.5 input-dark">
                </div>
                <div class="mb-3">
                    <label class="block text-gray-300 text-sm font-medium mb-1.5">Start Time</label>
                    <input type="time" name="start_time" id="reschedTime" required
                           class="w-full px-4 py-2.5 input-dark">
                </div>
                <div class="mb-5">
                    <label class="block text-gray-300 text-sm font-medium mb-1.5">End Time</label>
                    <input type="time" name="end_time" id="reschedEndTime" required
                           class="w-full px-4 py-2.5 input-dark">
                </div>
                <button type="submit" class="w-full text-white px-6 py-2.5 rounded-xl font-semibold transition btn-accent">
                    <i class="fas fa-save mr-2"></i>Update Schedule
                </button>
            </form>
        </div>
    </div>

    <!-- Booking Detail Modal -->
    <div id="bookingDetailModal" class="hidden fixed inset-0 bg-black/60 backdrop-blur-sm flex items-center justify-center z-50 modal-overlay">
        <div class="rounded-2xl p-6 max-w-2xl w-full mx-4 max-h-[90vh] overflow-y-auto modal-content bg-card modal-box">
            <div class="flex justify-between items-center mb-5">
                <h3 class="font-bold text-white text-lg"><i class="fas fa-receipt mr-2 text-accent"></i>Booking Details</h3>
                <button class="modal-close-btn text-gray-400 hover:text-white text-xl leading-none" data-modal="bookingDetailModal">&times;</button>
            </div>

            <div class="grid grid-cols-2 gap-4 text-sm detail-grid">
                <div class="rounded-xl p-4 bg-card2">
                    <p class="text-gray-400 text-xs uppercase tracking-wide mb-2">Client</p>
                    <p class="text-white font-semibold" id="bdClientName"></p>
                    <p class="text-gray-400 text-xs" id="bdClientEmail"></p>
                </div>
                <div class="rounded-xl p-4 bg-card2">
                    <p class="text-gray-400 text-xs uppercase tracking-wide mb-2">Event</p>
                    <p class="text-white font-semibold" id="bdEvent"></p>
                    <p class="text-gray-400 text-xs" id="bdPlace"></p>
                </div>
                <div class="rounded-xl p-4 bg-card2">
                    <p class="text-gray-400 text-xs uppercase tracking-wide mb-2">Location Details</p>
                    <p class="text-white" id="bdHouseNo"></p>
                    <p class="text-gray-400 text-xs" id="bdHouseDetails"></p>
                </div>
                <div class="rounded-xl p-4 bg-card2">
                    <p class="text-gray-400 text-xs uppercase tracking-wide mb-2">Date & Time</p>
                    <p class="text-white font-semibold" id="bdDateTime"></p>
                    <p class="text-gray-400 text-xs" id="bdPackage"></p>
                </div>
                <div class="rounded-xl p-4 bg-card2">
                    <p class="text-gray-400 text-xs uppercase tracking-wide mb-2">Package</p>
                    <p class="text-white font-semibold" id="bdPackageName"></p>
                    <p class="text-gray-400 text-xs" id="bdPrintCapacity"></p>
                </div>
                <div class="rounded-xl p-4 bg-card2">
                    <p class="text-gray-400 text-xs uppercase tracking-wide mb-2">Details / Notes</p>
                    <p class="text-gray-300 text-sm" id="bdDetails">&#8212;</p>
                </div>
            </div>

            <!-- Payment Details Section -->
            <div class="rounded-xl p-4 mt-4 text-sm bg-card2 border border-accent-thin">
                <p class="text-gray-200 text-xs uppercase tracking-wide mb-3">
                    <i class="fas fa-credit-card mr-1 text-accent"></i>Payment Details
                </p>
                <div class="grid grid-cols-2 gap-y-3 gap-x-6 pay-detail-grid">
                    <div>
                        <p class="text-gray-500 text-[10px] uppercase">Status</p>
                        <p id="bdPayStatus" class="text-white font-semibold mt-0.5"></p>
                    </div>
                    <div>
                        <p class="text-gray-500 text-[10px] uppercase">Type</p>
                        <p id="bdPayType" class="text-white mt-0.5"></p>
                    </div>
                    <div>
                        <p class="text-gray-500 text-[10px] uppercase">Method</p>
                        <p id="bdPayMethod" class="text-white mt-0.5"></p>
                    </div>
                    <div>
                        <p class="text-gray-500 text-[10px] uppercase">Amount</p>
                        <p id="bdPayAmount" class="text-white mt-0.5"></p>
                    </div>
                    <div class="col-span-2">
                        <p class="text-gray-500 text-[10px] uppercase">Receipt Email</p>
                        <p id="bdReceiptEmail" class="text-white mt-0.5"></p>
                    </div>
                    <div class="col-span-2" id="bdProofRow" style="display:none;">
                        <p class="text-gray-500 text-[10px] uppercase mb-1">Payment Proof</p>
                        <img id="bdProofImg" src="" alt="Payment Proof" class="max-w-[200px] max-h-[200px] rounded-lg cursor-pointer border border-card">
                    </div>
                </div>
            </div>

            <!-- Location Map -->
            <div class="rounded-xl mt-4 overflow-hidden bg-card2" id="bdMapSection" style="display:none;">
                <p class="text-gray-400 text-xs uppercase tracking-wide px-4 pt-4 pb-2">
                    <i class="fas fa-map-pin mr-1 text-accent"></i>Event Location
                </p>
                <div class="relative w-full" style="padding-bottom:40%">
                    <iframe id="bdMapFrame" src="" class="absolute inset-0 w-full h-full"
                            style="border:0;filter:grayscale(0.3) brightness(0.7) contrast(1.1)"
                            allowfullscreen="" loading="lazy"
                            referrerpolicy="no-referrer-when-downgrade"></iframe>
                </div>
            </div>
        </div>
    </div>

    <script>
    var ALL_EVENTS = <?php echo json_encode($events); ?>;
    var PAY_LOGS = <?php echo json_encode($paylogs ?? []); ?>;
    var ADMIN_APPROVE_URL = '<?php echo site_url('admin/approve/'); ?>';
    var ADMIN_DISAPPROVE_URL = '<?php echo site_url('admin/disapprove/'); ?>';
    var ADMIN_RESCHEDULE_URL = '<?php echo site_url('admin/reschedule/'); ?>';
    var ADMIN_CHAT_LIST_URL = '<?php echo site_url('admin/chat_list'); ?>';
    var ADMIN_CHAT_FETCH_URL = '<?php echo site_url('admin/chat_fetch/'); ?>';
    var ADMIN_CHAT_SEND_URL = '<?php echo site_url('admin/chat_send'); ?>';
    var BASE_URL = '<?php echo base_url(); ?>';
    var CSRF_NAME = '<?php echo $this->security->get_csrf_token_name(); ?>';
    var CSRF_HASH = '<?php echo $this->security->get_csrf_hash(); ?>';
    </script>
    <script src="<?php echo base_url('assets/js/admin.js'); ?>"></script>

    <!-- ===== TAB 3: Management ===== -->
    <?php elseif ($tab === 'management'): ?>
    <div class="grid lg:grid-cols-2 gap-6">
        <div class="rounded-2xl p-6 bg-card">
            <h3 class="font-bold text-white mb-4"><i class="fas fa-shield-alt mr-2 text-accent"></i>Admin Account</h3>
            <div class="flex items-center gap-4">
                <div class="w-14 h-14 rounded-full flex items-center justify-center font-bold text-xl badge-accent">
                    A
                </div>
                <div>
                    <p class="text-white font-semibold"><?php echo $this->session->userdata('name'); ?></p>
                    <p class="text-gray-400 text-sm"><?php echo $this->session->userdata('email'); ?></p>
                    <span class="inline-block mt-1 px-3 py-0.5 rounded-full text-xs font-medium badge-accent">Administrator</span>
                </div>
            </div>
        </div>

        <div class="rounded-2xl p-6 bg-card">
            <h3 class="font-bold text-white mb-4"><i class="fas fa-users mr-2 text-accent"></i>Client Accounts</h3>
            <div class="space-y-3 max-h-80 overflow-y-auto scrollbar-thin">
                <?php foreach ($clients as $c): ?>
                <div class="flex items-center justify-between p-3 rounded-xl bg-card2">
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-full flex items-center justify-center font-bold text-sm badge-accent">
                            <?php echo substr($c->name, 0, 1); ?>
                        </div>
                        <div>
                            <p class="text-white text-sm font-medium"><?php echo $c->name; ?></p>
                            <p class="text-gray-500 text-xs"><?php echo $c->email; ?></p>
                        </div>
                    </div>
                    <a href="<?php echo site_url('admin/toggle_user/' . $c->id); ?>"
                       class="px-3 py-1.5 rounded-lg text-xs font-semibold transition <?php echo $c->status === 'active' ? 'text-white' : 'bg-red-500/20 text-red-400'; ?>" style="<?php echo $c->status === 'active' ? 'background:#e0b77533;color:#e0b775;' : ''; ?>">
                        <?php echo ucfirst($c->status); ?>
                    </a>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
        <!-- ===== TAB 4: Gallery ===== -->
    <?php elseif ($tab === 'gallery'): ?>
    <div class="mb-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-white font-bold text-lg"><i class="fas fa-images mr-2 text-accent"></i>Gallery Manager</h3>
        </div>

        <!-- Upload Form -->
        <div class="rounded-2xl p-5 bg-card mb-6">
            <form method="post" action="<?php echo site_url('admin/gallery_upload'); ?>" enctype="multipart/form-data" class="flex flex-wrap items-end gap-4">
                <?php echo form_hidden($this->security->get_csrf_token_name(), $this->security->get_csrf_hash()); ?>
                <div class="flex-1 min-w-[200px]">
                    <label class="block text-gray-300 text-xs font-medium mb-1.5">Upload New Images</label>
                    <input type="file" name="gallery_images[]" multiple accept="image/*"
                           class="w-full text-sm text-gray-400 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:text-xs file:font-medium file:text-white file:bg-accent file:border-0 cursor-pointer">
                </div>
                <button type="submit" class="px-6 py-2.5 rounded-xl font-semibold text-white transition btn-accent text-sm">
                    <i class="fas fa-upload mr-1"></i>Upload
                </button>
            </form>
            <?php if ($this->session->flashdata('gallery_msg')): ?>
            <p class="mt-3 text-sm <?php echo $this->session->flashdata('gallery_error') ? 'text-red-400' : 'text-green'; ?>">
                <i class="fas <?php echo $this->session->flashdata('gallery_error') ? 'fa-exclamation-circle' : 'fa-check-circle'; ?> mr-1"></i>
                <?php echo $this->session->flashdata('gallery_msg'); ?>
            </p>
            <?php endif; ?>
        </div>

        <!-- Image Grid -->
        <?php if (empty($gallery_images)): ?>
        <div class="rounded-2xl p-8 text-center bg-card">
            <i class="fas fa-folder-open text-gray-500 text-4xl mb-3"></i>
            <p class="text-gray-400 text-sm">No images in the gallery yet.</p>
        </div>
        <?php else: ?>
        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-4">
            <?php foreach ($gallery_images as $gi):
                $filename = basename($gi);
                $inAlbum = in_array($filename, $album_filenames);
            ?>
            <div class="rounded-xl overflow-hidden bg-card border border-card group relative">
                <div class="aspect-square overflow-hidden">
                    <img src="<?php echo base_url($gi); ?>" alt="" class="w-full h-full object-cover">
                </div>
                <div class="absolute top-2 right-2 flex gap-1 opacity-0 group-hover:opacity-100 transition z-10">
                    <a href="<?php echo site_url('admin/gallery_toggle_album/' . rawurlencode($filename)); ?>"
                       class="w-7 h-7 rounded-full flex items-center justify-center text-xs transition <?php echo $inAlbum ? 'bg-accent text-white' : 'bg-black/60 text-gray-300 hover:text-white'; ?>"
                       title="<?php echo $inAlbum ? 'Remove from album' : 'Add to album'; ?>">
                        <i class="fas fa-star"></i>
                    </a>
                    <a href="<?php echo site_url('admin/gallery_delete/' . rawurlencode($filename)); ?>"
                       class="w-7 h-7 rounded-full bg-red-500/70 text-white flex items-center justify-center text-xs hover:bg-red-500 transition"
                       title="Delete"
                       onclick="return confirm('Delete this image?')">
                        <i class="fas fa-trash"></i>
                    </a>
                </div>
                <div class="absolute bottom-2 left-2 z-10">
                    <?php if ($inAlbum): ?>
                    <span class="text-[10px] px-2 py-0.5 rounded-full font-medium bg-accent text-white"><i class="fas fa-star mr-0.5"></i>Album</span>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <p class="text-gray-500 text-xs mt-3">Hover over an image to manage. Starred images appear in the Flashing Album slideshow.</p>
        <?php endif; ?>
    </div>

    <!-- Video Manager -->
    <div class="rounded-2xl p-5 bg-card">
        <h3 class="text-white font-bold text-sm mb-4"><i class="fas fa-video mr-2 text-accent"></i>Sample Video</h3>
        <div class="flex flex-wrap items-end gap-4 mb-4">
            <form method="post" action="<?php echo site_url('admin/gallery_video_upload'); ?>" enctype="multipart/form-data" class="flex flex-wrap items-end gap-4">
                <?php echo form_hidden($this->security->get_csrf_token_name(), $this->security->get_csrf_hash()); ?>
                <div>
                    <label class="block text-gray-300 text-xs font-medium mb-1.5">Replace Video (MP4)</label>
                    <input type="file" name="video_file" accept="video/mp4" required
                           class="w-full text-sm text-gray-400 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:text-xs file:font-medium file:text-white file:bg-accent file:border-0 cursor-pointer">
                </div>
                <button type="submit" class="px-6 py-2.5 rounded-xl font-semibold text-white transition btn-accent text-sm">
                    <i class="fas fa-upload mr-1"></i>Upload
                </button>
            </form>
            <?php if ($video_file): ?>
            <form method="post" action="<?php echo site_url('admin/gallery_video_delete'); ?>" onsubmit="return confirm('Delete the current video?')">
                <?php echo form_hidden($this->security->get_csrf_token_name(), $this->security->get_csrf_hash()); ?>
                <button type="submit" class="px-4 py-2.5 rounded-xl font-medium text-white transition text-sm bg-red-500/70 hover:bg-red-500">
                    <i class="fas fa-trash mr-1"></i>Delete Video
                </button>
            </form>
            <?php endif; ?>
        </div>
        <?php if ($video_file): ?>
        <div class="rounded-xl overflow-hidden bg-black max-w-xs">
            <video controls class="w-full h-auto max-h-48">
                <source src="<?php echo base_url($video_file); ?>" type="video/mp4">
            </video>
        </div>
        <p class="text-gray-500 text-xs mt-2">Current: <span class="text-gray-300"><?php echo basename($video_file); ?></span></p>
        <?php else: ?>
        <p class="text-gray-500 text-xs">No video uploaded yet. Upload an MP4 to display on the home page.</p>
        <?php endif; ?>
    </div>
        <!-- ===== TAB 5: Messages ===== -->
    <?php elseif ($tab === 'messages'): ?>

    <div class="flex gap-4 h-[600px] msg-layout">
        <!-- Conversations List -->
        <div class="w-80 shrink-0 rounded-2xl overflow-hidden flex flex-col msg-sidebar bg-card">
            <div class="p-4 border-b border-gray-700/30">
                <h3 class="font-bold text-white text-sm"><i class="fas fa-comments mr-2 text-accent"></i>Client Conversations</h3>
            </div>
            <div id="msgConvList" class="flex-1 overflow-y-auto p-2 space-y-1">
                <p class="text-gray-500 text-sm text-center py-4">Loading...</p>
            </div>
        </div>

        <!-- Chat Area -->
        <div class="flex-1 rounded-2xl flex flex-col msg-chat bg-card">
            <!-- Header -->
            <div class="px-5 py-4 border-b border-gray-700/30 flex items-center gap-3">
                <div id="msgPartnerAvatar" class="w-9 h-9 rounded-full flex items-center justify-center text-sm font-bold badge-accent">?</div>
                <div>
                    <p id="msgPartnerName" class="text-white font-semibold text-sm">Select a conversation</p>
                    <p id="msgPartnerStatus" class="text-gray-500 text-xs">Click a client to view messages</p>
                </div>
            </div>
            <!-- Messages -->
            <div id="msgArea" class="flex-1 overflow-y-auto p-5 space-y-1">
                <p class="text-gray-500 text-sm text-center py-10"><i class="fas fa-inbox mr-2"></i>No conversation selected</p>
            </div>
            <!-- Input -->
            <div class="px-5 py-4 border-t border-gray-700/30">
                <form id="msgForm" class="flex gap-3">
                    <?php echo form_hidden($this->security->get_csrf_token_name(), $this->security->get_csrf_hash()); ?>
                    <input type="hidden" id="msgReceiverId" value="">
                    <input type="text" id="msgInput" placeholder="Type your message..." autocomplete="off"
                           class="flex-1 px-4 py-2.5 input-dark">
                    <button type="submit" class="px-5 py-2.5 rounded-xl font-medium text-white transition text-sm btn-accent">
                        <i class="fas fa-paper-plane mr-1"></i>Send
                    </button>
                </form>
            </div>
        </div>
    </div>

    <?php endif; ?>

</div>

<?php $this->load->view('partials/chat_widget'); ?>