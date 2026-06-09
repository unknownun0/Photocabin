<div class="min-h-screen flex items-center justify-center px-4 bg-black">
    <div class="w-full max-w-md">
        <div class="text-center mb-8">
            <div class="w-16 h-16 rounded-2xl flex items-center justify-center mx-auto mb-4 auth-icon-box">
                <i class="fas fa-camera text-white text-2xl"></i>
            </div>
            <h1 class="auth-title">The Photo Cabin</h1>
            <p class="auth-subtitle">Create your account</p>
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
            <form method="post" action="<?php echo site_url('auth/register'); ?>">
                <div class="mb-4">
                    <label class="block text-gray-300 text-sm font-medium mb-2">Full Name</label>
                    <input type="text" name="name" value="<?php echo set_value('name'); ?>" required
                        class="w-full px-4 py-3 input-dark" placeholder="John Doe">
                </div>
                <div class="mb-4">
                    <label class="block text-gray-300 text-sm font-medium mb-2">Email</label>
                    <input type="email" name="email" value="<?php echo set_value('email'); ?>" required
                        class="w-full px-4 py-3 input-dark" placeholder="you@email.com">
                </div>
                <div class="mb-4">
                    <label class="block text-gray-300 text-sm font-medium mb-2">Password</label>
                    <input type="password" name="password" required
                        class="w-full px-4 py-3 input-dark" placeholder="&#8226;&#8226;&#8226;&#8226;">
                </div>
                <div class="mb-6">
                    <label class="block text-gray-300 text-sm font-medium mb-2">Confirm Password</label>
                    <input type="password" name="confirm_password" required
                        class="w-full px-4 py-3 input-dark" placeholder="&#8226;&#8226;&#8226;&#8226;">
                </div>
                <button type="submit"
                    class="w-full py-3 rounded-xl font-semibold text-white transition-all duration-200 btn-accent">
                    <i class="fas fa-user-plus mr-2"></i>Create Account
                </button>
            </form>
        </div>

        <p class="text-center mt-6 text-gray-400 text-sm">
            Already have an account?
            <a href="<?php echo site_url('login'); ?>" class="text-accent font-medium hover:underline">Sign in</a>
        </p>
    </div>
</div>
