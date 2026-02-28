<?php
/**
 * Unified Friend & AI Chatbot Component
 * Includes: AI Tutor, Contact List, and Peer-to-Peer messaging
 */

if (!function_exists('getChatAssetPath')) {
    function getChatAssetPath($path) {
        // Handle path based on current directory
        $uri = $_SERVER['REQUEST_URI'];
        if (strpos($uri, '/pages/') !== false || strpos($uri, '/admin/') !== false) {
            return '../' . $path;
        }
        return $path;
    }
}
?>

<!-- Dependencies: Markdown and Code Highlighting -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.9.0/styles/github-dark.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<script src="https://cdn.jsdelivr.net/npm/marked/marked.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.9.0/highlight.min.js"></script>

<!-- Chatbot CSS -->
<link rel="stylesheet" href="<?php echo getChatAssetPath('assets/css/chatbox.css'); ?>">

<!-- Chatbot Launcher (Bottom-Left) -->
<div class="ai-chat-launcher" title="Ask AI or Message Friends">
    <i class="fas fa-comments"></i>
</div>

<!-- Unified Chatbox Container -->
<div class="ai-chatbox-container">
    <div class="ai-chat-header">
        <div class="ai-chat-header-main">
            <div class="ai-chat-header-info">
                <button class="ai-back-btn" id="chatBackBtn" title="Back to Contacts">
                    <i class="fas fa-chevron-left"></i>
                </button>
                <div class="ai-chat-avatar" id="chatHeaderAvatar">
                    <i class="fas fa-robot"></i>
                </div>
                <div class="ai-chat-title">
                    <h4 id="chatHeaderTitle">TN AI Tutor</h4>
                    <span id="chatHeaderStatus">Always active</span>
                </div>
            </div>
            <button class="ai-chat-close">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <!-- Navigation Tabs -->
        <div class="chat-nav-tabs" id="chatNavTabs">
            <div class="chat-nav-tab active" data-view="ai-view">
                <i class="fas fa-robot"></i> AI Tutor
            </div>
            <div class="chat-nav-tab" data-view="friends-view">
                <i class="fas fa-user-friends"></i> Friends
            </div>
        </div>
    </div>

    <div class="chat-views-container">
        <!-- AI Tutor View -->
        <div class="chat-view active" id="ai-view">
            <div class="ai-chat-messages" id="aiMessages">
                <div class="ai-message bot">
                    <div class="message-sender">AI Tutor</div>
                    <div class="message-content">
                        Vanakkam! I'm your AI education assistant. How can I help you with your studies today?
                    </div>
                    <span class="time"><?php echo date('g:i A'); ?></span>
                </div>
                <div class="ai-typing">
                    <span></span><span></span><span></span>
                </div>
            </div>
        </div>

        <!-- Friends/Contact List View -->
        <div class="chat-view" id="friends-view">
            <div class="contact-list" id="contactList">
                <div style="text-align: center; padding: 40px; color: #7f8c8d;">
                    <div class="spinner" style="margin: 0 auto 10px;"></div>
                    Loading students...
                </div>
            </div>
        </div>

        <!-- Specific Friend Conversation View -->
        <div class="chat-view" id="friend-chat-view">
            <div class="ai-chat-messages" id="friendMessages">
                <!-- Messages dynamic -->
                <div class="ai-typing">
                    <span></span><span></span><span></span>
                </div>
            </div>
        </div>
    </div>

    <!-- Unified Input Area -->
    <div class="ai-chat-input-area" id="chatInputArea">
        <input type="text" class="ai-chat-input" id="chatInput" placeholder="Type a message...">
        <button class="ai-chat-send" id="chatSendBtn">
            <i class="fas fa-paper-plane"></i>
        </button>
    </div>
</div>

<!-- Chatbot JS -->
<script src="<?php echo getChatAssetPath('assets/js/chatbox.js'); ?>"></script>
