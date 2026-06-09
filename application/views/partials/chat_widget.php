<!-- Chat Widget -->
<div id="chatWidget" class="hidden fixed bottom-5 right-5 z-50 w-80 rounded-2xl shadow-2xl bg-card">
    <!-- Header -->
    <div class="flex items-center justify-between px-4 py-3 border-b border-gray-700/30 rounded-t-2xl bg-black">
        <div class="flex items-center gap-2">
            <div class="w-8 h-8 rounded-full flex items-center justify-center text-sm badge-accent">
                <i class="fas fa-comment"></i>
            </div>
            <div>
                <p class="text-white text-sm font-semibold">The Photo Cabin</p>
                <p class="text-gray-500 text-[10px]"><?php echo $this->session->userdata('role') === 'admin' ? 'Chat with clients' : 'Chat with admin'; ?></p>
            </div>
        </div>
        <button class="chat-toggle text-gray-400 hover:text-white text-lg leading-none">&times;</button>
    </div>

    <!-- Conversations list (admin only) -->
    <?php if ($this->session->userdata('role') === 'admin'): ?>
    <div id="chatConversations" class="max-h-40 overflow-y-auto border-b border-gray-700/30 p-2 bg-black"></div>
    <?php endif; ?>

    <!-- Messages -->
    <div id="chatMessages" class="h-64 overflow-y-auto p-3 space-y-1 scrollbar-thin"></div>

    <!-- Input -->
    <div class="flex items-center gap-2 p-3 border-t border-gray-700/30">
        <?php if ($this->session->userdata('role') === 'admin'): ?>
        <input type="hidden" id="chatReceiver" value="">
        <?php endif; ?>
        <input type="text" id="chatInput" placeholder="Type a message..."
               class="flex-1 px-3 py-2 input-dark text-sm">
        <button class="chat-send w-9 h-9 rounded-xl flex items-center justify-center text-white bg-accent">
            <i class="fas fa-paper-plane text-xs"></i>
        </button>
    </div>
</div>

<!-- Chat FAB -->
<button class="chat-toggle fixed bottom-5 right-5 w-14 h-14 rounded-full shadow-lg flex items-center justify-center text-white z-50 bg-accent" id="chatFab">
    <i class="fas fa-comment text-xl" id="chatFabIcon"></i>
    <span id="chatBadge" class="absolute -top-1 -right-1 bg-red-500 text-white text-[10px] font-bold px-1.5 py-0.5 rounded-full hidden">0</span>
</button>

<script>
var IS_ADMIN = <?php echo $this->session->userdata('role') === 'admin' ? 'true' : 'false'; ?>;
var CHAT_SEND_URL = '<?php echo site_url(($this->session->userdata('role') === 'admin' ? 'admin' : 'client') . '/chat_send'); ?>';
var CHAT_FETCH_URL = '<?php echo site_url(($this->session->userdata('role') === 'admin' ? 'admin/chat_fetch/' : 'client/chat_fetch')); ?>';
var CHAT_LIST_URL = '<?php echo site_url('admin/chat_list'); ?>';
var CSRF_NAME = '<?php echo $this->security->get_csrf_token_name(); ?>';
var CSRF_HASH = '<?php echo $this->security->get_csrf_hash(); ?>';
</script>
<script src="<?php echo base_url('assets/js/chat.js'); ?>"></script>