<!-- Navbar -->
<nav class="border-b border-gray-700/30 nav-bar">
    <div class="max-w-7xl mx-auto px-4 flex items-center justify-between h-16">
        <a href="<?php echo site_url(); ?>" class="flex items-center gap-3 text-white font-bold text-lg">
            <img src="<?php echo base_url('assets/images/logo.png'); ?>" alt="The Photo Cabin" class="h-9 w-auto">
            THE PHOTO CABIN
        </a>
        <div class="flex items-center gap-4">
            <a href="<?php echo site_url('home/gallery'); ?>" class="text-gray-300 hover:text-white transition text-sm font-medium"><i class="fas fa-images mr-1"></i>Gallery</a>
            <?php if ($this->session->userdata('logged_in')): ?>
            <a href="<?php echo site_url($this->session->userdata('role') . '/dashboard'); ?>"
               class="text-white px-5 py-2 rounded-xl text-sm font-semibold transition btn-accent">
                <i class="fas fa-tachometer-alt mr-1"></i>Dashboard
            </a>
            <?php else: ?>
            <a href="<?php echo site_url('login'); ?>" class="text-gray-300 hover:text-white transition text-sm font-medium">Sign In</a>
            <a href="<?php echo site_url('login'); ?>"
               class="text-white px-5 py-2 rounded-xl text-sm font-semibold transition btn-accent">
                <i class="fas fa-calendar-check mr-1"></i>Book Now
            </a>
            <?php endif; ?>
        </div>
    </div>
</nav>

<!-- Hero -->
<section class="max-w-7xl mx-auto px-4 py-20 text-center home-hero-wrap">
    <div class="w-20 h-20 rounded-3xl flex items-center justify-center overflow-hidden mx-auto mb-6 hero-logo-box">
        <img src="<?php echo base_url('assets/images/logo.png'); ?>" alt="The Photo Cabin" class="w-full h-full object-cover">
    </div>
    <h1 class="text-5xl md:text-6xl font-bold text-white leading-tight hero-heading">
        Moment's To<br>
        <span class="hero-heading-accent">Memories</span>
    </h1>
    <p class="text-gray-400 text-lg mt-4 max-w-xl mx-auto">
        On-site Photo Studio & Photoman Service 📸
BIR & DTI Registered ✅. Book your session in seconds.
    </p>
    <div class="flex justify-center gap-4 mt-8">
        <a href="<?php echo site_url('login'); ?>"
           class="text-white px-8 py-3 rounded-xl font-semibold transition hero-btn">
            <i class="fas fa-calendar-check mr-2"></i>Book Now
        </a>
        <a href="#"
           class="border border-gray-600 hover:border-gray-500 text-gray-300 hover:text-white px-8 py-3 rounded-xl font-semibold transition">
            <i class="fas fa-comment mr-2"></i>Message Us
        </a>
    </div>
</section>

<!-- Package Cards -->
<section class="max-w-7xl mx-auto px-4 py-16">
    <h2 class="text-3xl font-bold text-center mb-12 transition duration-300 hover:text-accent cursor-default text-accent">Our Packages</h2>
    <div class="pkg-grid">
        <?php
        $packages = [
            ['Basic',    '$150',  'Photoman / Roving Photobooth',           'Perfect for small gatherings. Includes 2 hours of coverage, instant prints, and a digital copy of all photos.',
             ['Professional roving photobooth', 'Instant photo prints', 'Creative props &amp; backdrops', '50+ edited digital photos', 'Online gallery sharing']],
            ['Standard', '$350',  'Home &amp; Onsite Studio Portraits',     'Professional studio setup at your location. Ideal for family portraits, pre-debut shoots, and intimate events.',
             ['On-site studio setup with lighting', 'Professional photographer', '100+ edited digital photos', 'Portrait retouching', 'Choice of indoor/outdoor setup']],
            ['Premium',  '$600',  'Photo &amp; Video Coverage',             'Full event coverage with both photo and video. Perfect for debuts, weddings, and corporate events.',
             ['Photo + video coverage (6 hrs)', 'Highlight video reel', '300+ edited photos', 'Drone aerial shots*', 'Same-day photo edit*']],
            ['VIP',      '$1000', 'Audio-Visual &amp; Formal Events',       'Premium audio-visual production for formal events, corporate launches, and grand celebrations.',
             ['Full AV production', 'Multiple camera angles', 'Live streaming setup', '500+ edited photos', 'Documentary-style film', 'Photo booth with instant prints']],
        ];
        $sample_gallery = array_slice($images ?? [], 0, 4);
        ?>
        <?php foreach ($packages as $i => $p): ?>
         <button onclick="openPackageModal(<?php echo $i; ?>)" class="pkg-card">
            <h3><?php echo $p[0]; ?></h3>
            <p class="pkg-price"><?php echo $p[1]; ?></p>
            <p class="pkg-desc"><?php echo $p[2]; ?></p>
            <span class="pkg-btn">Choose Package</span>
        </button>
        <?php endforeach; ?>
    </div>
</section>

<!-- Package Detail Modal -->
<div id="packageModal" class="hidden fixed inset-0 bg-black/70 backdrop-blur-sm flex items-center justify-center z-50 modal-overlay p-4" onclick="closePackageModal(event)">
    <div class="relative max-w-2xl w-full max-h-[90vh] overflow-y-auto rounded-2xl bg-card border border-card animate-popup" onclick="event.stopPropagation()">
        <button onclick="closePackageModal()" class="absolute top-4 right-4 z-20 w-8 h-8 rounded-full bg-black/60 text-white/80 hover:text-white hover:bg-black/80 flex items-center justify-center text-lg leading-none transition">&times;</button>

        <!-- Header -->
        <div class="p-6 pb-4 border-b border-card">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="text-white text-2xl font-bold" id="pkgModalName"></h3>
                    <p class="text-accent text-3xl font-bold mt-1" id="pkgModalPrice"></p>
                </div>
                <a id="pkgModalBook" href="" class="px-6 py-3 rounded-xl font-semibold text-white transition btn-accent text-sm">
                    <i class="fas fa-calendar-check mr-1"></i>Book Now
                </a>
            </div>
        </div>

        <!-- Description -->
        <div class="px-6 py-4">
            <p class="text-gray-300 text-sm leading-relaxed" id="pkgModalDesc"></p>
        </div>

        <!-- Features -->
        <div class="px-6 pb-4">
            <p class="text-white font-semibold text-sm mb-3"><i class="fas fa-check-circle mr-1 text-accent"></i>What's Included</p>
            <ul class="space-y-2" id="pkgModalFeatures"></ul>
        </div>

        <!-- Sample Images -->
        <div class="px-6 pb-6">
            <p class="text-white font-semibold text-sm mb-3"><i class="fas fa-images mr-1 text-accent"></i>Sample Work</p>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                <?php foreach ($sample_gallery as $sg): ?>
                <div class="aspect-square rounded-lg overflow-hidden bg-card2">
                    <img src="<?php echo base_url($sg); ?>" alt="" class="w-full h-full object-cover" loading="lazy">
                </div>
                <?php endforeach; ?>
                <?php for ($j = count($sample_gallery); $j < 4; $j++): ?>
                <div class="aspect-square rounded-lg bg-card2 flex items-center justify-center text-gray-600">
                    <i class="fas fa-camera text-2xl"></i>
                </div>
                <?php endfor; ?>
            </div>
        </div>
    </div>
</div>

<script>
var pkgData = <?php echo json_encode($packages); ?>;

function openPackageModal(idx) {
    var p = pkgData[idx];
    document.getElementById('pkgModalName').textContent = p[0];
    document.getElementById('pkgModalPrice').textContent = p[1];
    document.getElementById('pkgModalDesc').textContent = p[3];
    document.getElementById('pkgModalBook').href = '<?php echo site_url('login?package='); ?>' + encodeURIComponent(p[0]);

    var list = document.getElementById('pkgModalFeatures');
    list.innerHTML = '';
    (p[4] || []).forEach(function(f) {
        list.innerHTML += '<li class="flex items-start gap-2 text-sm text-gray-300"><i class="fas fa-check text-accent mt-0.5 text-xs"></i>' + f + '</li>';
    });

    document.getElementById('packageModal').classList.remove('hidden');
    document.body.style.overflow = 'hidden';
}

function closePackageModal(e) {
    if (e && e.target !== e.currentTarget) return;
    document.getElementById('packageModal').classList.add('hidden');
    document.body.style.overflow = '';
}
</script>

<!-- Gallery Images -->
<section class="max-w-7xl mx-auto px-4 py-16">
    <h2 class="gallery-section-title">Our Work</h2>
    <div class="gallery-grid">
        <?php $gallery = array_slice($images ?? [], 0, 6); ?>
        <?php foreach ($gallery as $g): ?>
        <a href="<?php echo base_url($g); ?>" target="_blank" class="gallery-item">
            <div class="aspect-square overflow-hidden">
                <img src="<?php echo base_url($g); ?>" alt="Gallery" loading="lazy">
            </div>
        </a>
        <?php endforeach; ?>
    </div>
    <?php if (count($images ?? []) > 6): ?>
    <div class="text-center mt-8">
        <a href="<?php echo site_url('home/gallery'); ?>"
           class="inline-block text-white px-8 py-3 rounded-xl font-semibold transition btn-accent">
            <i class="fas fa-images mr-2"></i>View Full Gallery
        </a>
    </div>
    <?php endif; ?>
</section>

<!-- Flashing Album + Video Sidebar -->
<section class="max-w-7xl mx-auto px-4 pb-16">
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <!-- Image Flash (main) -->
        <div class="md:col-span-2 album-card overflow-hidden rounded-2xl relative cursor-pointer" onclick="openAlbumPopup()">
            <div class="relative w-full" style="padding-bottom:56.25%">
                <img id="albumImg" src="" alt="" class="absolute inset-0 w-full h-full object-cover transition-opacity duration-500">
            </div>
        </div>
        <!-- Video Sidebar -->
        <div class="video-card overflow-hidden rounded-2xl relative bg-black flex items-center justify-center md:max-h-[50vh] md:sticky md:top-4">
            <?php if ($video_url): ?>
            <video autoplay muted loop playsinline
                   class="w-full h-full object-contain"
                   poster="<?php echo base_url('assets/images/logo.png'); ?>">
                <source src="<?php echo base_url($video_url); ?>" type="video/mp4">
            </video>
            <?php else: ?>
            <div class="flex items-center justify-center text-gray-500 p-8 text-sm">
                <i class="fas fa-video mr-2 text-accent"></i>No video uploaded
            </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- Album Popup Ad Modal -->
<div id="albumPopup" class="hidden fixed inset-0 bg-black/70 flex items-center justify-center z-[60] p-4" onclick="closeAlbumPopup(event)">
    <div class="relative max-w-lg w-full rounded-2xl overflow-hidden bg-card shadow-2xl shadow-black/50 border border-accent/20 animate-popup" onclick="event.stopPropagation()">
        <button onclick="closeAlbumPopup()"
                class="absolute top-3 right-3 z-20 w-8 h-8 rounded-full bg-black/60 text-white/80 hover:text-white hover:bg-black/80 flex items-center justify-center text-lg leading-none transition">&times;</button>
        <div class="relative aspect-video bg-black flex items-center justify-center overflow-hidden" id="albumPopupSlideshow">
            <img id="albumPopupImg" src="" alt="" class="w-full h-full object-contain" style="transition:opacity 0.4s">
            <div class="absolute inset-0 flex items-center justify-center pointer-events-none select-none">
                <i class="fas fa-book-open text-5xl text-accent/15"></i>
            </div>
            <div class="absolute bottom-3 left-3 z-10 flex items-center gap-2">
                <span class="px-3 py-1 rounded-full text-xs font-semibold bg-accent text-white"><i class="fas fa-images mr-1"></i>Flashing Album</span>
            </div>
        </div>
        <div class="px-5 py-3 flex items-center justify-between bg-card">
            <p class="text-white text-sm font-semibold">Check Out Our Sample Gallery</p>
            <button onclick="closeAlbumPopup()" class="text-gray-400 hover:text-white text-xs font-medium transition underline underline-offset-2">Skip</button>
        </div>
    </div>
</div>

<script>
var albumImages = [<?php $album_list = $album_images ?? array_slice($images ?? [], 0, 6); foreach ($album_list as $i => $img): ?>"<?php echo base_url($img); ?>"<?php echo $i < count($album_list) - 1 ? ',' : ''; ?><?php endforeach; ?>];
var albumIdx = 0;
var albumImg = document.getElementById('albumImg');

function startAlbumFlash() {
    if (!albumImages.length || !albumImg) return;
    albumImg.src = albumImages[0];
    albumImg.style.opacity = '1';
    setInterval(function() {
        albumIdx = (albumIdx + 1) % albumImages.length;
        albumImg.style.opacity = '0';
        setTimeout(function() {
            albumImg.src = albumImages[albumIdx];
            albumImg.style.opacity = '1';
        }, 500);
    }, 2000);
}

function openAlbumPopup() {
    var p = document.getElementById('albumPopup');
    p.classList.remove('hidden');
    var img = document.getElementById('albumPopupImg');
    if (albumImages.length) {
        img.src = albumImages[0];
        img.style.opacity = '1';
        var idx = 0;
        clearInterval(window._popupInterval);
        window._popupInterval = setInterval(function() {
            idx = (idx + 1) % albumImages.length;
            img.style.opacity = '0';
            setTimeout(function() {
                img.src = albumImages[idx];
                img.style.opacity = '1';
            }, 400);
        }, 2500);
    }
}

function closeAlbumPopup(e) {
    if (e && e.target !== e.currentTarget) return;
    document.getElementById('albumPopup').classList.add('hidden');
    clearInterval(window._popupInterval);
}

document.addEventListener('DOMContentLoaded', function() {
    startAlbumFlash();
    setTimeout(openAlbumPopup, 4000);
});
</script>

<!-- Testimonials -->
<section class="max-w-7xl mx-auto px-4 py-16">
    <h2 class="text-3xl font-bold text-white text-center mb-12">What Our Clients Say</h2>
    <div class="grid md:grid-cols-3 gap-6">
        <?php $testimonials = [
            ['Sarah M.', 'Wedding',    '"Absolutely incredible! The team captured every special moment perfectly."'],
            ['James R.', 'Corporate',  '"Professional, punctual, and the photos were stunning. Highly recommended!"'],
            ['Anna L.',  'Debut',      '"The photo booth was the highlight of my debut. Everyone loved the instant prints!"'],
        ]; ?>
        <?php foreach ($testimonials as $t): ?>
        <div class="testimonial-card">
            <div class="testimonial-stars">
                <i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i>
                <i class="fas fa-star"></i><i class="fas fa-star"></i>
            </div>
            <p class="testimonial-text"><?php echo $t[2]; ?></p>
            <div class="mt-4 flex items-center gap-3">
                <div class="testimonial-avatar">
                    <?php echo substr($t[0], 0, 1); ?>
                </div>
                <div>
                    <p class="testimonial-name"><?php echo $t[0]; ?></p>
                    <p class="testimonial-role"><?php echo $t[1]; ?></p>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</section>

<!-- Map -->
<section class="max-w-7xl mx-auto px-4 pb-16">
    <h2 class="text-3xl font-bold text-white text-center mb-8">Find Us</h2>
    <div class="rounded-2xl overflow-hidden border border-card relative bg-card">
        <div class="relative w-full" style="padding-bottom:40%">
            <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d15443.444726471413!2d120.9805!3d14.4738!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x3397cefe1a7e6b1f%3A0x8a5c5b5f5e5b5a5!2sBF%20Homes%2C%20Para%C3%B1aque%2C%20Metro%20Manila!5e0!3m2!1sen!2sph!4v1"
                    class="absolute inset-0 w-full h-full"
                    style="border:0;filter:grayscale(0.3) brightness(0.7) contrast(1.1)"
                    allowfullscreen=""
                    loading="lazy"
                    referrerpolicy="no-referrer-when-downgrade"></iframe>
        </div>
        <div class="absolute bottom-4 left-4 z-10 flex items-center gap-2 px-4 py-2 rounded-xl bg-black/70 backdrop-blur-sm">
            <i class="fas fa-map-pin text-accent"></i>
            <span class="text-white text-sm font-medium">BF International, Las Piñas City</span>
        </div>
    </div>
</section>