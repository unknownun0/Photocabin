<div class="min-h-screen flex items-center justify-center px-4">
    <div class="w-full max-w-md">
        <div class="text-center mb-8">
            <div class="w-16 h-16 rounded-2xl flex items-center justify-center overflow-hidden mx-auto mb-4 auth-icon-box">
                <img src="<?php echo base_url('assets/images/logo.png'); ?>" alt="The Photo Cabin" class="w-full h-full object-cover">
            </div>
            <h1 class="auth-title">The Photo Cabin</h1>
            <p class="auth-subtitle">Sign in to your account</p>
            <?php if (isset($selected_package) && $selected_package): ?>
            <div class="mt-3 inline-block px-4 py-1.5 rounded-full text-xs font-medium badge-accent border border-accent">
                <i class="fas fa-box mr-1"></i>Selected: <?php echo $selected_package; ?>
            </div>
            <?php endif; ?>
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
            <form method="post" action="<?php echo site_url('auth/login' . (isset($selected_package) && $selected_package ? '?package=' . $selected_package : '')); ?>">
                <div class="mb-5">
                    <label class="block text-gray-300 text-sm font-medium mb-2">Email</label>
                    <input type="email" name="email" required
                        class="w-full px-4 py-3 input-dark"
                        placeholder="you@email.com">
                </div>
                <div class="mb-6">
                    <label class="block text-gray-300 text-sm font-medium mb-2">Password</label>
                    <input type="password" name="password" required
                        class="w-full px-4 py-3 input-dark"
                        placeholder="••••••">
                </div>
                <button type="submit"
                    class="w-full py-3 rounded-xl font-semibold text-white transition-all duration-200 btn-accent">
                    <i class="fas fa-sign-in-alt mr-2"></i>Sign In
                </button>
            </form>
        </div>

        <p class="text-center mt-6 text-gray-400 text-sm">
            Don't have an account?
            <a href="<?php echo site_url('register' . (isset($selected_package) && $selected_package ? '?package=' . $selected_package : '')); ?>" class="text-accent font-medium hover:underline">Create one</a>
        </p>

    </div>
</div>
