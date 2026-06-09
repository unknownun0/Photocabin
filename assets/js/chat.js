/* The Photo Cabin — Chat Widget JS */

var chatOpen = false;
var pollTimer = null;

function toggleChat() {
    chatOpen = !chatOpen;
    document.getElementById('chatWidget').classList.toggle('hidden', !chatOpen);
    document.getElementById('chatFab').classList.toggle('hidden', chatOpen);
    if (chatOpen) {
        document.getElementById('chatFabIcon').className = 'fas fa-times text-xl';
        if (IS_ADMIN) {
            loadConversations();
        } else {
            fetchMessages();
        }
        pollTimer = setInterval(function() {
            if (IS_ADMIN) {
                if (document.getElementById('chatReceiver').value) fetchMessages();
            } else {
                fetchMessages();
            }
        }, 3000);
        checkUnread();
    } else {
        document.getElementById('chatFabIcon').className = 'fas fa-comment text-xl';
        if (pollTimer) clearInterval(pollTimer);
    }
}

function sendChat() {
    var input = document.getElementById('chatInput');
    var msg = input.value.trim();
    if (!msg) return;
    input.value = '';

    if (IS_ADMIN) {
        var receiver = document.getElementById('chatReceiver').value;
        if (!receiver) return;
        var body = new URLSearchParams();
        body.append('receiver_id', receiver);
        body.append('message', msg);
        body.append(CSRF_NAME, CSRF_HASH);
        fetch(CHAT_SEND_URL, {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: body.toString()
        }).then(function() { fetchMessages(); loadConversations(); });
    } else {
        var body = new URLSearchParams();
        body.append('message', msg);
        body.append(CSRF_NAME, CSRF_HASH);
        fetch(CHAT_SEND_URL, {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: body.toString()
        }).then(function() { fetchMessages(); });
    }
}

function fetchMessages() {
    if (IS_ADMIN) {
        var receiver = document.getElementById('chatReceiver').value;
        if (!receiver) return;
        fetch(CHAT_FETCH_URL + receiver)
        .then(function(r) { return r.text(); })
        .then(function(html) {
            var container = document.getElementById('chatMessages');
            container.innerHTML = html;
            container.scrollTop = container.scrollHeight;
        });
    } else {
        fetch(CHAT_FETCH_URL)
        .then(function(r) { return r.text(); })
        .then(function(html) {
            var container = document.getElementById('chatMessages');
            container.innerHTML = html;
            container.scrollTop = container.scrollHeight;
        });
    }
}

function loadConversations() {
    if (!IS_ADMIN) return;
    fetch(CHAT_LIST_URL)
    .then(function(r) { return r.text(); })
    .then(function(html) {
        document.getElementById('chatConversations').innerHTML = html;
        document.querySelectorAll('.chat-user').forEach(function(el) {
            el.addEventListener('click', function() {
                var uid = this.dataset.user;
                document.getElementById('chatReceiver').value = uid;
                document.querySelectorAll('.chat-user').forEach(function(x) {
                    x.classList.remove('bg-card2');
                });
                this.classList.add('bg-card2');
                fetchMessages();
            });
        });
    });
}

function checkUnread() {
    if (!IS_ADMIN) {
        fetch(CHAT_FETCH_URL).then(function(r) { return r.text(); }).then(function(html) { });
    }
}

document.addEventListener('DOMContentLoaded', function() {
    // Chat toggle buttons
    document.querySelectorAll('.chat-toggle').forEach(function(el) {
        el.addEventListener('click', toggleChat);
    });

    // Chat send button
    document.querySelectorAll('.chat-send').forEach(function(el) {
        el.addEventListener('click', sendChat);
    });

    // Chat input Enter key
    var chatInput = document.getElementById('chatInput');
    if (chatInput) {
        chatInput.addEventListener('keydown', function(e) {
            if (e.key === 'Enter') sendChat();
        });
    }
});
