<div class="min-h-screen flex items-center justify-center px-4 bg-black">
    <div class="w-full max-w-md">
        <div class="text-center mb-8">
            <div class="w-16 h-16 rounded-2xl flex items-center justify-center mx-auto mb-4 auth-icon-box">
                <i class="fas fa-envelope text-white text-2xl"></i>
            </div>
            <h1 class="auth-title">Verify Your Email</h1>
            <p class="auth-subtitle">Enter the 6-digit code sent to your email</p>
        </div>

        <?php if ($this->session->flashdata('success')): ?>
        <div class="flash-gold px-4 py-3 mb-4 text-sm">
            <?php echo $this->session->flashdata('success'); ?>
        </div>
        <?php endif; ?>

        <?php if (isset($error)): ?>
        <div class="bg-red-500/10 border border-red-500/30 text-red-400 rounded-lg px-4 py-3 mb-4 text-sm">
            <?php echo $error; ?>
        </div>
        <?php endif; ?>

        <div class="auth-container">
            <form method="post" action="<?php echo site_url('auth/verify'); ?>">
                <input type="hidden" name="email" value="<?php echo isset($email) ? $email : ''; ?>">
                <div class="mb-6">
                    <label class="block text-gray-300 text-sm font-medium mb-2">Verification Code</label>
                    <input type="text" name="code" required maxlength="6" autocomplete="off"
                        class="w-full px-4 py-3 input-dark text-center text-2xl font-bold tracking-[8px]"
                        placeholder="------">
                    <p class="text-gray-500 text-xs mt-3 text-center">Sent to: <span class="text-accent"><?php echo isset($email) ? $email : ''; ?></span></p>
                    <p class="text-gray-500 text-xs mt-1 text-center">It may take <span class="text-accent">60 seconds</span> to arrive. Check your spam folder.</p>
                </div>
                <button type="submit"
                    class="w-full py-3 rounded-xl font-semibold text-white transition-all duration-200 btn-accent">
                    <i class="fas fa-check-circle mr-2"></i>Verify Account
                </button>
            </form>
        </div>

        <div class="text-center mt-6">
            <p class="text-gray-500 text-xs mb-2">Didn't receive the code?</p>
            <form method="post" action="<?php echo site_url('auth/resend_code'); ?>" id="resendForm">
                <input type="hidden" name="email" value="<?php echo isset($email) ? $email : ''; ?>">
                <button type="submit" id="resendBtn" class="text-gray-400 text-sm hover:text-white transition font-medium" disabled>
                    <i class="fas fa-redo mr-1"></i>Resend code <span id="countdown">(60)</span>
                </button>
            </form>
        </div>
    </div>
</div>

<script>
(function() {
    var btn = document.getElementById('resendBtn');
    var cd = document.getElementById('countdown');
    var timer = 60;

    var countInterval = setInterval(function() {
        timer--;
        if (timer <= 0) {
            clearInterval(countInterval);
            cd.textContent = '';
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-redo mr-1"></i>Resend code';
        } else {
            cd.textContent = '(' + timer + ')';
        }
    }, 1000);

    document.getElementById('resendForm').addEventListener('submit', function(e) {
        e.preventDefault();
        if (btn.disabled) return;
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i>Sending...';
        cd.textContent = '';
        var form = this;
        var data = new URLSearchParams();
        data.append('email', form.querySelector('input[name="email"]').value);
        data.append('<?php echo $this->security->get_csrf_token_name(); ?>', '<?php echo $this->security->get_csrf_hash(); ?>');
        fetch(form.action, { method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body:data.toString() })
            .then(function(r) { return r.text(); })
            .then(function(resp) {
                if (resp === 'ok') {
                    timer = 60;
                    btn.innerHTML = '<i class="fas fa-check mr-1 text-green"></i>Code sent!';
                    setTimeout(function() {
                        btn.innerHTML = '<i class="fas fa-redo mr-1"></i>Resend code <span id="countdown">(60)</span>';
                        btn.disabled = true;
                        cd.textContent = '(60)';
                        countInterval = setInterval(function() {
                            timer--;
                            if (timer <= 0) {
                                clearInterval(countInterval);
                                cd.textContent = '';
                                btn.disabled = false;
                                btn.innerHTML = '<i class="fas fa-redo mr-1"></i>Resend code';
                            } else {
                                cd.textContent = '(' + timer + ')';
                            }
                        }, 1000);
                    }, 2000);
                } else {
                    btn.innerHTML = '<i class="fas fa-times mr-1 text-red"></i>Email not found';
                }
            });
    });
})();
</script>
