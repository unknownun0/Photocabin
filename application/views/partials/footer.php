<footer class="border-t border-gray-700/40 py-10 mt-12 bg-footer">
    <div class="max-w-7xl mx-auto px-4">
        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-8">

            <!-- Logo & Tagline -->
            <div>
                <div class="flex items-center gap-3 mb-3">
                    <img src="<?php echo base_url('assets/images/logo.png'); ?>" alt="The Photo Cabin" class="h-9 w-auto">
                    <span class="text-white font-bold text-base">THE PHOTO CABIN</span>
                </div>
                <p class="text-gray-400 text-sm leading-relaxed">
                    Capturing your perfect moments with professional photo &amp; video services.
                </p>
            </div>

            <!-- Quick Links / Account -->
            <div>
                <h4 class="text-white font-semibold text-sm mb-4 uppercase tracking-wide text-accent">Account</h4>
                <ul class="space-y-2 text-sm">
                    <li><a href="<?php echo site_url('login'); ?>" class="text-gray-400 hover:text-white transition"><i class="fas fa-sign-in-alt mr-2 text-xs text-accent"></i>Sign In</a></li>
                    <li><a href="<?php echo site_url('register'); ?>" class="text-gray-400 hover:text-white transition"><i class="fas fa-user-plus mr-2 text-xs text-accent"></i>Create Account</a></li>
                    <li><a href="<?php echo site_url('home/gallery'); ?>" class="text-gray-400 hover:text-white transition"><i class="fas fa-images mr-2 text-xs text-accent"></i>Gallery</a></li>
                </ul>
            </div>

            <!-- Contact Info -->
            <div>
                <h4 class="text-white font-semibold text-sm mb-4 uppercase tracking-wide text-accent">Contact</h4>
                <ul class="space-y-3 text-sm">
                    <li class="flex items-start gap-3 text-gray-400">
                        <i class="fas fa-phone-alt mt-0.5 text-xs text-accent"></i>
                        <span>0962 423 8760</span>
                    </li>
                    <li class="flex items-start gap-3 text-gray-400">
                        <i class="fas fa-envelope mt-0.5 text-xs text-accent"></i>
                        <span>thephotocabin@gmail.com</span>
                    </li>
                </ul>
            </div>

            <!-- Social -->
            <div>
                <h4 class="text-white font-semibold text-sm mb-4 uppercase tracking-wide text-accent">Follow Us</h4>
                <div class="flex gap-3">
                    <a href="https://facebook.com/thephotocabin" target="_blank" rel="noopener"
                       class="w-10 h-10 rounded-xl flex items-center justify-center transition hover:-translate-y-0.5 badge-gray">
                        <i class="fab fa-facebook-f"></i>
                    </a>
                    <a href="https://instagram.com/thephotocabin" target="_blank" rel="noopener"
                       class="w-10 h-10 rounded-xl flex items-center justify-center transition hover:-translate-y-0.5 badge-gray">
                        <i class="fab fa-instagram"></i>
                    </a>
                    <a href="mailto:thephotocabin@gmail.com"
                       class="w-10 h-10 rounded-xl flex items-center justify-center transition hover:-translate-y-0.5 badge-gray">
                        <i class="fas fa-envelope"></i>
                    </a>
                </div>
                <p class="text-gray-500 text-xs mt-3">Follow us for the latest events and promotions.</p>
            </div>

        </div>

        <div class="border-t border-gray-700/30 mt-8 pt-6 text-center text-gray-500 text-xs">
            &copy; <?php echo date('Y'); ?> The Photo Cabin. All rights reserved.
        </div>
    </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    var flash = document.querySelector('.flash-gold');
    if (flash && flash.textContent.toLowerCase().includes('payment')) {
        canvasConfetti({ particleCount: 120, spread: 80, origin: { y: 0.6 } });
        setTimeout(function() { canvasConfetti({ particleCount: 60, spread: 100, origin: { y: 0.5, x: 0.3 } }); }, 200);
        setTimeout(function() { canvasConfetti({ particleCount: 60, spread: 100, origin: { y: 0.5, x: 0.7 } }); }, 400);
    }
});
</script>
</body>
</html>