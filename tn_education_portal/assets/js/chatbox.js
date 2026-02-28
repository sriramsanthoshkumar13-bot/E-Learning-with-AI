/**
 * Unified Friend & AI Chatbot Logic
 * Handles: AI Tutor, Contact List, P2P Messaging, and Markdown
 */

document.addEventListener('DOMContentLoaded', function () {
    // --- UI Elements ---
    const launcher = document.querySelector('.ai-chat-launcher');
    const container = document.querySelector('.ai-chatbox-container');
    const closeBtn = document.querySelector('.ai-chat-close');
    const backBtn = document.querySelector('#chatBackBtn');
    const navTabs = document.querySelector('#chatNavTabs');
    const tabs = document.querySelectorAll('.chat-nav-tab');

    const aiView = document.querySelector('#ai-view');
    const friendsView = document.querySelector('#friends-view');
    const friendChatView = document.querySelector('#friend-chat-view');

    const chatInput = document.querySelector('#chatInput');
    const sendBtn = document.querySelector('#chatSendBtn');

    const headerTitle = document.querySelector('#chatHeaderTitle');
    const headerStatus = document.querySelector('#chatHeaderStatus');
    const headerAvatar = document.querySelector('#chatHeaderAvatar');

    const aiMessagesArea = document.querySelector('#aiMessages');
    const friendMessagesArea = document.querySelector('#friendMessages');
    const contactList = document.querySelector('#contactList');

    const aiTyping = aiMessagesArea.querySelector('.ai-typing');
    const friendTyping = friendChatView.querySelector('.ai-typing');

    // --- State Management ---
    let currentMode = 'ai'; // 'ai' or 'friend'
    let currentFriendId = null;
    let pollInterval = null;
    let lastFriendMessageId = 0;

    // --- Initialization ---
    if (!launcher || !container) return;

    // Toggle Open/Close
    launcher.addEventListener('click', () => {
        container.classList.add('active');
        launcher.style.display = 'none';
        chatInput.focus();
        if (currentMode === 'friend' && !currentFriendId) {
            loadContacts();
        }
    });

    closeBtn.addEventListener('click', () => {
        container.classList.remove('active');
        launcher.style.display = 'flex';
        stopPolling();
    });

    // Tab Switching
    tabs.forEach(tab => {
        tab.addEventListener('click', () => {
            const view = tab.dataset.view;
            if (view === 'friend-chat-view') return; // Cannot switch to chat directly

            tabs.forEach(t => t.classList.remove('active'));
            tab.classList.add('active');

            switchView(view);
            if (view === 'friends-view') loadContacts();
        });
    });

    // Back to Contacts
    backBtn.addEventListener('click', () => {
        currentFriendId = null;
        stopPolling();
        switchView('friends-view');
        loadContacts();
    });

    // --- View Controller ---
    function switchView(viewId) {
        document.querySelectorAll('.chat-view').forEach(v => v.classList.remove('active'));
        document.getElementById(viewId).classList.add('active');

        if (viewId === 'ai-view') {
            currentMode = 'ai';
            backBtn.style.display = 'none';
            navTabs.style.display = 'flex';
            headerTitle.textContent = 'TN AI Tutor';
            headerStatus.textContent = 'Always active';
            headerAvatar.innerHTML = '<i class="fas fa-robot"></i>';
            chatInput.placeholder = "Ask anything about TN exams...";
        } else if (viewId === 'friends-view') {
            currentMode = 'friend';
            currentFriendId = null;
            backBtn.style.display = 'none';
            navTabs.style.display = 'flex';
            headerTitle.textContent = 'Friends';
            headerStatus.textContent = 'Select a student to chat';
            headerAvatar.innerHTML = '<i class="fas fa-user-friends"></i>';
            chatInput.placeholder = "Search or select a friend...";
        } else if (viewId === 'friend-chat-view') {
            currentMode = 'friend';
            backBtn.style.display = 'block';
            navTabs.style.display = 'none';
            chatInput.placeholder = "Type your message...";
        }
    }

    // --- AI Chat Logic ---
    async function sendAIMessage(text) {
        appendMessage(aiMessagesArea, aiTyping, text, 'user', false, 'You');
        chatInput.value = '';

        showTyping(aiTyping, true, aiMessagesArea);
        sendBtn.disabled = true;

        try {
            const res = await fetch(getChatApiPath('ai'), {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ message: text })
            });
            const data = await res.json();
            if (data.response) {
                // Add a small artificial delay for "realism"
                setTimeout(() => {
                    showTyping(aiTyping, false, aiMessagesArea);
                    appendMessage(aiMessagesArea, aiTyping, data.response, 'bot', true, 'AI Tutor');
                    sendBtn.disabled = false;
                }, 600);
            } else {
                showTyping(aiTyping, false, aiMessagesArea);
                sendBtn.disabled = false;
                appendMessage(aiMessagesArea, aiTyping, "Sorry, I'm having trouble connecting right now.", 'bot', false, 'System');
            }
        } catch (e) {
            showTyping(aiTyping, false, aiMessagesArea);
            sendBtn.disabled = false;
            appendMessage(aiMessagesArea, aiTyping, "Something went wrong. check your connection.", 'bot');
        }
    }

    // --- Friend Chat Logic ---
    async function loadContacts() {
        contactList.innerHTML = '<div style="text-align:center;padding:20px;color:#888;"><i class="fas fa-spinner fa-spin"></i> Loading...</div>';
        try {
            const res = await fetch(getChatApiPath('contacts'));
            const data = await res.json();

            if (data.contacts && data.contacts.length > 0) {
                contactList.innerHTML = data.contacts.map(c => `
                    <div class="contact-item" onclick="window.unifiedChat.openChat(${c.id}, '${c.name.replace(/'/g, "\\'")}')">
                        <div class="contact-avatar">
                            ${c.name.charAt(0)}
                            <div class="status-indicator online"></div>
                        </div>
                        <div class="contact-info">
                            <div class="contact-name-row">
                                <h5 class="contact-name">${c.name}</h5>
                                <span class="contact-time">${c.time_label || ''}</span>
                            </div>
                            <div class="contact-last-msg">${c.last_message || 'Start a conversation'}</div>
                        </div>
                        ${c.unread ? `<span class="unread-badge">${c.unread}</span>` : ''}
                    </div>
                `).join('');
            } else {
                contactList.innerHTML = '<div style="text-align:center;padding:20px;color:#888;">No other students found</div>';
            }
        } catch (e) {
            contactList.innerHTML = '<div style="text-align:center;padding:20px;color:#e74c3c;">Failed to load friends</div>';
        }
    }

    window.unifiedChat = {
        openChat: async function (friendId, name) {
            currentFriendId = friendId;
            switchView('friend-chat-view');
            headerTitle.textContent = name;
            headerStatus.textContent = 'Online';
            headerAvatar.innerHTML = `<div class="ai-chat-avatar">${name.charAt(0)}</div>`;

            friendMessagesArea.querySelectorAll('.ai-message').forEach(m => m.remove());

            try {
                const res = await fetch(getChatApiPath('messages') + '&with=' + friendId);
                const data = await res.json();
                if (data.messages) {
                    data.messages.forEach(m => {
                        appendMessage(friendMessagesArea, friendTyping, m.message, m.mine ? 'user' : 'bot', false, m.sender_name);
                    });
                }
                startPolling();
            } catch (e) { console.error(e); }
        }
    };

    async function sendFriendMessage(text) {
        if (!currentFriendId) return;
        appendMessage(friendMessagesArea, friendTyping, text, 'user', false, 'You');
        chatInput.value = '';

        try {
            await fetch(getChatApiPath('send'), {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ to: currentFriendId, message: text })
            });
        } catch (e) { console.error(e); }
    }

    // --- Message Polling ---
    function startPolling() {
        stopPolling();
        pollInterval = setInterval(async () => {
            if (!currentFriendId || currentMode !== 'friend') return;
            try {
                const res = await fetch(getChatApiPath('messages') + '&with=' + currentFriendId);
                const data = await res.json();
                if (data.messages) {
                    const currentCount = friendMessagesArea.querySelectorAll('.ai-message').length;
                    if (data.messages.length > currentCount) {
                        // Refresh view
                        friendMessagesArea.querySelectorAll('.ai-message').forEach(m => m.remove());
                        data.messages.forEach(m => {
                            appendMessage(friendMessagesArea, friendTyping, m.message, m.mine ? 'user' : 'bot', false, m.sender_name);
                        });
                    }
                }
            } catch (e) { }
        }, 5000);
    }

    function stopPolling() {
        if (pollInterval) clearInterval(pollInterval);
    }

    // --- Unified Send Event ---
    async function handleSend() {
        const text = chatInput.value.trim();
        if (!text) return;

        if (currentMode === 'ai') {
            sendAIMessage(text);
        } else if (currentFriendId) {
            sendFriendMessage(text);
        }
    }

    sendBtn.addEventListener('click', handleSend);
    chatInput.addEventListener('keypress', (e) => {
        if (e.key === 'Enter') handleSend();
    });

    // --- Helper Functions ---
    function appendMessage(area, typingEl, text, side, useMarkdown = false, senderName = '') {
        const msgDiv = document.createElement('div');
        msgDiv.className = `ai-message ${side}`;

        // Add sender name if provided
        if (senderName) {
            const nameEl = document.createElement('div');
            nameEl.className = 'message-sender';
            nameEl.textContent = senderName;
            msgDiv.appendChild(nameEl);
        }

        const contentDiv = document.createElement('div');
        contentDiv.className = 'message-content';

        if (useMarkdown && typeof marked !== 'undefined') {
            contentDiv.innerHTML = marked.parse(text);
            // Highlight code blocks
            contentDiv.querySelectorAll('pre code').forEach((block) => {
                if (typeof hljs !== 'undefined') hljs.highlightElement(block);
            });
        } else {
            contentDiv.innerHTML = text.replace(/\n/g, '<br>');
        }
        msgDiv.appendChild(contentDiv);

        const timeSpan = document.createElement('span');
        timeSpan.className = 'time';
        timeSpan.textContent = new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
        msgDiv.appendChild(timeSpan);

        area.insertBefore(msgDiv, typingEl);
        area.scrollTop = area.scrollHeight;
    }

    function showTyping(typingEl, show, area) {
        typingEl.style.opacity = show ? '1' : '0';
        area.scrollTop = area.scrollHeight;
    }

    function getChatApiPath(action) {
        const isPagesDir = window.location.pathname.includes('/pages/');
        const basePath = isPagesDir ? '../api/chatbox.php' : 'api/chatbox.php';
        return `${basePath}?action=${action}`;
    }
});
