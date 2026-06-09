<!-- Photo Nav -->
<nav class="border-b border-gray-700/30 nav-bar">
    <div class="max-w-7xl mx-auto px-4 flex items-center justify-between h-16">
        <a href="<?php echo site_url(); ?>" class="flex items-center gap-3 text-white font-bold text-lg">
            <img src="<?php echo base_url('assets/images/logo.png'); ?>" alt="The Photo Cabin" class="h-9 w-auto">
            PHOTO DASHBOARD
        </div>
        <div class="flex items-center gap-4 text-sm">
            <a href="<?php echo site_url('home/gallery'); ?>" class="text-gray-400 hover:text-white transition"><i class="fas fa-images"></i></a>
            <span class="font-medium text-accent"><?php echo $this->session->userdata('name'); ?></span>
            <a href="<?php echo site_url('logout'); ?>" class="text-gray-400 hover:text-white transition"><i class="fas fa-sign-out-alt"></i></a>
        </div>
    </div>
</nav>

<div class="max-w-7xl mx-auto px-4 py-6">

    <h2 class="text-white font-bold text-xl mb-6"><i class="fas fa-calendar-check mr-2 text-green"></i>Approved Bookings — Schedule</h2>

    <?php if (empty($bookings)): ?>
    <div class="rounded-2xl p-8 text-center bg-card">
        <i class="fas fa-calendar text-gray-500 text-4xl mb-3"></i>
        <p class="text-gray-400">No approved bookings yet.</p>
    </div>
    <?php endif; ?>

    <div class="space-y-4">
        <?php foreach ($bookings as $b): ?>
        <div class="rounded-2xl p-5 bg-card border-left-green">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <h4 class="text-white font-bold text-lg"><?php echo $b->event; ?></h4>
                    <p class="text-gray-300 text-sm mt-1"><i class="fas fa-map-marker-alt mr-1 text-green"></i><?php echo $b->place; ?></p>
                    <div class="flex flex-wrap gap-4 mt-2 text-sm text-gray-400">
                        <span><i class="far fa-calendar mr-1 text-green"></i><?php echo date('l, F d, Y', strtotime($b->booking_date)); ?></span>
                        <span><i class="far fa-clock mr-1 text-green"></i><?php echo date('h:i A', strtotime($b->start_time ?? $b->booking_time)); ?> — <?php echo date('h:i A', strtotime($b->end_time)); ?></span>
                        <span><i class="fas fa-box mr-1 text-green"></i><?php echo $b->package; ?></span>
                    </div>
                </div>
                <div class="text-right">
                    <span class="px-3 py-1 rounded-full text-xs font-semibold badge-green">
                        <i class="fas fa-check-circle mr-1"></i>Approved
                    </span>
                    <p class="text-gray-500 text-xs mt-2"><i class="fas fa-user mr-1"></i><?php echo $b->client_name; ?></p>
                </div>
            </div>
            <?php if (!empty($b->details)): ?>
            <div class="mt-3 pt-3 border-t border-gray-700/30 text-gray-400 text-sm">
                <i class="fas fa-sticky-note mr-1 text-green"></i><?php echo $b->details; ?>
            </div>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Mini Calendar -->
    <div class="rounded-2xl p-6 mt-8 bg-card">
        <h4 class="text-white font-bold mb-4"><i class="fas fa-calendar-alt mr-2 text-green"></i>Monthly View</h4>
        <div class="grid grid-cols-7 gap-2 text-center text-xs font-semibold text-gray-400 mb-2">
            <div>Sun</div><div>Mon</div><div>Tue</div><div>Wed</div><div>Thu</div><div>Fri</div><div>Sat</div>
        </div>
        <?php
        $today = new DateTime();
        $first = (clone $today)->modify('first day of this month');
        $last  = (clone $today)->modify('last day of this month');
        $startPad = (int)$first->format('w');
        $daysInMonth = (int)$last->format('d');

        $eventMap = [];
        foreach ($events as $e) {
            $eventMap[$e->start][] = $e;
        }
        ?>
        <div class="grid grid-cols-7 gap-2">
            <?php for ($pad = 0; $pad < $startPad; $pad++): ?>
            <div></div>
            <?php endfor; ?>
            <?php for ($d = 1; $d <= $daysInMonth; $d++):
                $date = sprintf('%s-%02d', $today->format('Y-m'), $d);
                $evts = isset($eventMap[$date]) ? $eventMap[$date] : [];
                $isToday = $date === $today->format('Y-m-d');
            ?>
            <div class="rounded-xl p-2 min-h-[70px] transition" style="background:<?php echo $isToday ? '#2d2c33' : 'transparent'; ?>;border:1px solid #2d2c33;">
                <span class="text-xs font-bold text-white" style="<?php echo $isToday ? 'color:#22c55e;' : ''; ?>"><?php echo $d; ?></span>
                <?php foreach ($evts as $evt): ?>
                <div class="mt-1 text-[10px] leading-tight px-1 py-0.5 rounded truncate badge-green">
                    <?php echo substr($evt->title, 0, 12); ?>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endfor; ?>
        </div>
    </div>

</div>

<?php $this->load->view('partials/chat_widget'); ?>