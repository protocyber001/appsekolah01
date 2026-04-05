<?php

/**
 * Chat Index View
 * Halaman percakapan dengan sidebar conversations dan main chat area
 */

?>

<div id="chat-container" class="chat-container">
    <!-- Sidebar - List Conversations -->
    <aside class="chat-sidebar">
        <div class="chat-header">
            <h2>💬 Pesan</h2>
            <button type="button" class="btn-icon" id="btn-new-chat" title="Percakapan Baru">
                ➕
            </button>
        </div>
        
        <div class="search-conversations">
            <input type="text" 
                   id="search-conv" 
                   placeholder="Cari percakapan..."
                   autocomplete="off">
        </div>

        <!-- SPECIAL GROUPS SECTION -->
        <div id="special-groups-section" class="special-groups-section" style="display: none;">
            <div class="section-title">📢 Broadcast & Grup</div>
            <div id="special-groups-list" class="special-groups-list">
                <div class="loading-mini">
                    <div class="spinner-mini"></div>
                    Memuat...
                </div>
            </div>
        </div>
        
        <!-- CONVERSATIONS SECTION -->
        <div class="section-title">💬 Percakapan</div>
        <div id="conversations-list" class="conversations-list">
            <div class="loading">
                <div class="spinner"></div>
                Memuat percakapan...
            </div>
        </div>
    </aside>
    
    <!-- Main Chat Area -->
    <main class="chat-main">
        <!-- Chat Box -->
        <div id="chat-box" class="chat-box hidden">
            <!-- Chat Header -->
            <div class="chat-header-main">
                <div class="chat-info">
                    <h2 id="chat-title">Memilih percakapan...</h2>
                    <p id="chat-subtitle" class="subtitle"></p>
                </div>
                <div class="chat-actions">
                    <button class="btn-icon" id="btn-call" title="Panggilan">📞</button>
                    <button class="btn-icon" id="btn-chat-info" title="Informasi">ℹ️</button>
                </div>
            </div>
            
            <!-- Messages Container -->
            <div id="messages-container" class="messages-container"></div>
            
            <!-- Message Input Area -->
            <div class="message-input-area">
                <!-- Reply Indicator -->
                <div id="reply-indicator" class="reply-indicator" style="display: none;">
                    <div class="reply-preview">
                        <strong id="reply-sender"></strong>
                        <span id="reply-text"></span>
                    </div>
                    <button class="btn-cancel-reply" id="btn-cancel-reply" title="Batal Balas">×</button>
                </div>
                
                <button class="btn-icon" id="btn-attach-file" title="Lampir File">📎</button>
                <input type="file" id="message-file-input" hidden accept=".jpg,.jpeg,.png,.gif,.webp,.pdf,.doc,.docx">
                
                <textarea 
                    id="message-input" 
                    class="message-input"
                    placeholder="Tulis pesan..."
                    autocomplete="off"></textarea>
                
                <button id="send-message-btn" class="btn-send" title="Kirim (Enter)">Kirim</button>
            </div>
        </div>
        
        <!-- Empty State -->
        <div id="chat-empty" class="chat-empty">
            <div class="empty-icon">💬</div>
            <h3>Belum ada percakapan</h3>
            <p>Mulai percakapan dengan mengklik tombol ➕ atau pilih dari daftar</p>
        </div>
    </main>
</div>

<!-- Modal: Percakapan Baru -->
<div id="modal-new-chat" class="chat-modal-overlay" role="dialog" aria-modal="true" aria-labelledby="modal-new-chat-title">
    <div class="chat-modal-box">
        <div class="chat-modal-header">
            <h3 id="modal-new-chat-title">💬 Percakapan Baru</h3>
            <button id="btn-close-modal" class="btn-icon" title="Tutup">✕</button>
        </div>
        <div class="chat-modal-body">
            <input type="text" 
                   id="search-user-input" 
                   class="search-input" 
                   placeholder="Cari nama atau email..." 
                   autocomplete="off">
            <div id="search-user-results" class="user-search-results">
                <p class="search-hint">Ketik minimal 2 huruf untuk mencari</p>
            </div>
        </div>
    </div>
</div>

<style>
:root {
    --color-primary: #007bff;
    --color-primary-dark: #0056b3;
    --color-success: #28a745;
    --color-danger: #dc3545;
    --color-warning: #ffc107;
    --color-light: #f8f9fa;
    --color-dark: #343a40;
    --color-border: #dee2e6;
    --color-text: #212529;
    --color-text-light: #6c757d;
    --radius: 8px;
    --spacing: 16px;
}

.chat-container {
    display: flex;
    height: calc(100vh - 80px); /* Minus header */
    gap: 0;
    background: white;
}

/* ══════════════════════════════════════════════════════════════════════════ */
/* SIDEBAR */
/* ══════════════════════════════════════════════════════════════════════════ */

.chat-sidebar {
    flex: 0 0 320px;
    background: var(--color-light);
    border-right: 1px solid var(--color-border);
    display: flex;
    flex-direction: column;
    overflow: hidden;
    box-shadow: 0 0 10px rgba(0,0,0,0.05);
}

.chat-header {
    padding: var(--spacing);
    border-bottom: 1px solid var(--color-border);
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: var(--spacing);
}

.chat-header h2 {
    margin: 0;
    font-size: 20px;
    color: var(--color-dark);
    flex: 1;
}

.btn-icon {
    width: 40px;
    height: 40px;
    border: none;
    background: white;
    border-radius: 50%;
    cursor: pointer;
    font-size: 18px;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.2s;
    border: 1px solid var(--color-border);
}

.btn-icon:hover {
    background: var(--color-primary);
    color: white;
    border-color: var(--color-primary);
}

.search-conversations {
    padding: 12px var(--spacing);
    border-bottom: 1px solid var(--color-border);
}

.search-conversations input {
    width: 100%;
    padding: 8px 12px;
    border: 1px solid var(--color-border);
    border-radius: var(--radius);
    font-size: 14px;
    background: white;
}

.search-conversations input:focus {
    outline: none;
    border-color: var(--color-primary);
    box-shadow: 0 0 0 3px rgba(0,123,255,0.1);
}

.conversations-list {
    flex: 1;
    overflow-y: auto;
    padding: 8px 0;
}

.conversations-list .loading {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 12px;
    padding: var(--spacing);
    color: var(--color-text-light);
    font-size: 14px;
}

.conversations-list .empty-message {
    padding: var(--spacing);
    text-align: center;
    color: var(--color-text-light);
    font-size: 14px;
}

.conversation-item {
    display: flex;
    gap: 12px;
    padding: 12px var(--spacing);
    border-bottom: 1px solid rgba(0,0,0,0.05);
    cursor: pointer;
    align-items: center;
    transition: background 0.2s;
    position: relative;
}

.conversation-item:hover {
    background: rgba(0,123,255,0.08);
}

.conversation-item.unread {
    background: rgba(255,193,7,0.1);
}

.conversation-item.unread::before {
    content: '';
    position: absolute;
    left: 0;
    top: 0;
    bottom: 0;
    width: 3px;
    background: var(--color-warning);
}

.conversation-avatar {
    flex: 0 0 48px;
    position: relative;
}

.conversation-avatar img {
    width: 48px;
    height: 48px;
    border-radius: 50%;
    object-fit: cover;
    border: 2px solid white;
    box-shadow: 0 0 0 1px var(--color-border);
}

.conversation-info {
    flex: 1;
    min-width: 0;
}

.conversation-info h3 {
    margin: 0 0 4px;
    font-size: 14px;
    font-weight: 600;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    color: var(--color-dark);
}

.last-message {
    margin: 2px 0 4px;
    font-size: 12px;
    color: var(--color-text-light);
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    max-width: 100%;
}

.time {
    font-size: 11px;
    color: var(--color-text-light);
}

.badge, .badge-muted {
    font-size: 11px;
    padding: 2px 6px;
    border-radius: 10px;
    font-weight: bold;
    flex-shrink: 0;
}

.badge {
    background: var(--color-danger);
    color: white;
    min-width: 20px;
    text-align: center;
}

.badge-muted {
    background: var(--color-text-light);
    color: white;
    font-size: 12px;
}

/* ══════════════════════════════════════════════════════════════════════════ */
/* MAIN CHAT AREA */
/* ══════════════════════════════════════════════════════════════════════════ */

.chat-main {
    flex: 1;
    display: flex;
    flex-direction: column;
    position: relative;
}

.chat-box {
    display: flex;
    flex-direction: column;
    height: 100%;
    visibility: visible;
    opacity: 1;
    transition: opacity 0.2s;
}

.chat-box.hidden {
    display: none;
}

.chat-empty {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    height: 100%;
    color: var(--color-text-light);
    gap: 16px;
}

.empty-icon {
    font-size: 64px;
    opacity: 0.3;
}

.chat-empty h3 {
    margin: 0;
    color: var(--color-dark);
    font-size: 18px;
}

.chat-empty p {
    margin: 0;
    color: var(--color-text-light);
    font-size: 14px;
}

.chat-header-main {
    padding: var(--spacing);
    border-bottom: 1px solid var(--color-border);
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: var(--spacing);
    background: white;
    box-shadow: 0 0 10px rgba(0,0,0,0.05);
}

.chat-info h2 {
    margin: 0 0 4px;
    font-size: 18px;
    color: var(--color-dark);
}

.subtitle {
    margin: 0;
    font-size: 12px;
    color: var(--color-text-light);
}

.chat-actions {
    display: flex;
    gap: 8px;
}

/* ══════════════════════════════════════════════════════════════════════════ */
/* MESSAGES */
/* ══════════════════════════════════════════════════════════════════════════ */

.messages-container {
    flex: 1;
    overflow-y: auto;
    padding: var(--spacing);
    display: flex;
    flex-direction: column;
    gap: 12px;
    background: white;
}

.message-item {
    display: flex;
    gap: 8px;
    animation: slideIn 0.3s ease-out;
    align-items: flex-end;
}

@keyframes slideIn {
    from {
        opacity: 0;
        transform: translateY(10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.message-item.message-own {
    justify-content: flex-end;
}

.message-avatar img {
    width: 36px;
    height: 36px;
    border-radius: 50%;
    object-fit: cover;
    border: 1px solid var(--color-border);
}

.message-wrapper {
    display: flex;
    gap: 8px;
    align-items: flex-end;
}

.message-item.message-own .message-wrapper {
    flex-direction: row-reverse;
}

.message-content {
    max-width: 70%;
    display: flex;
    flex-direction: column;
}

.message-sender {
    font-size: 11px;
    font-weight: 600;
    color: var(--color-text-light);
    margin-bottom: 2px;
}

.message-item.message-own .message-sender {
    text-align: right;
}

.message-text {
    background: #f0f0f0;
    border: 1px solid var(--color-border);
    padding: 8px 12px;
    border-radius: var(--radius);
    word-wrap: break-word;
    line-height: 1.4;
    font-size: 14px;
    color: var(--color-text);
}

.message-text a {
    color: #0b5ed7;
    text-decoration: underline;
    word-break: break-all;
}

.message-item.message-own .message-text {
    background: var(--color-primary);
    color: white;
    border: none;
}

.message-item.message-own .message-text a {
    color: #ffffff;
}

.message-image {
    max-width: 100%;
    max-height: 300px;
    border-radius: var(--radius);
    margin-top: 4px;
    border: 1px solid var(--color-border);
    cursor: pointer;
}

.message-file {
    background: #f8f9fa;
    padding: 8px 12px;
    border-radius: var(--radius);
    text-decoration: none;
    color: var(--color-primary);
    margin-top: 4px;
    display: inline-flex;
    align-items: center;
    gap: 4px;
    font-size: 12px;
    border: 1px solid var(--color-border);
    transition: all 0.2s;
}

.message-file:hover {
    background: var(--color-light);
}

.message-time {
    font-size: 11px;
    color: var(--color-text-light);
    margin-top: 4px;
}

.edited {
    color: var(--color-warning);
    font-weight: 500;
}

.read-count {
    margin-left: 4px;
    font-size: 10px;
}

.message-actions {
    display: flex;
    gap: 4px;
    margin-left: 8px;
    opacity: 0;
    transition: opacity 0.2s;
}

.message-item:hover .message-actions {
    opacity: 1;
}

.btn-delete-msg {
    width: 24px;
    height: 24px;
    border: none;
    background: transparent;
    cursor: pointer;
    font-size: 12px;
    border-radius: 4px;
    transition: background 0.2s;
}

.btn-delete-msg:hover {
    background: rgba(220,53,69,0.1);
}

.btn-reply-msg {
    width: 24px;
    height: 24px;
    border: none;
    background: transparent;
    cursor: pointer;
    font-size: 12px;
    border-radius: 4px;
    transition: background 0.2s;
}

.btn-reply-msg:hover {
    background: rgba(0,123,255,0.1);
}

/* ══════════════════════════════════════════════════════════════════════════ */
/* REPLY STYLING */
/* ══════════════════════════════════════════════════════════════════════════ */

.message-reply {
    display: flex;
    align-items: flex-start;
    gap: 8px;
    margin-bottom: 8px;
    padding: 8px 12px;
    background: rgba(0,123,255,0.05);
    border-left: 3px solid var(--color-primary);
    border-radius: 4px;
}

.reply-line {
    width: 2px;
    height: 100%;
    background: var(--color-primary);
    flex-shrink: 0;
}

.reply-content {
    flex: 1;
    min-width: 0;
}

.reply-sender {
    font-size: 12px;
    font-weight: 600;
    color: var(--color-primary);
    margin-bottom: 2px;
}

.reply-text {
    font-size: 13px;
    color: var(--color-text);
    line-height: 1.3;
    word-break: break-word;
    opacity: 0.8;
}

.reply-indicator {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 8px 12px;
    background: rgba(0,123,255,0.1);
    border: 1px solid rgba(0,123,255,0.2);
    border-radius: 8px;
    margin-bottom: 8px;
}

.reply-preview {
    flex: 1;
    min-width: 0;
}

.reply-preview strong {
    display: block;
    font-size: 12px;
    color: var(--color-primary);
    margin-bottom: 2px;
}

.reply-preview span {
    display: block;
    font-size: 13px;
    color: var(--color-text);
    opacity: 0.8;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.btn-cancel-reply {
    width: 20px;
    height: 20px;
    border: none;
    background: transparent;
    cursor: pointer;
    font-size: 14px;
    color: var(--color-text-light);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.2s;
}

.btn-cancel-reply:hover {
    background: rgba(220,53,69,0.1);
    color: var(--color-danger);
}

/* ══════════════════════════════════════════════════════════════════════════ */
/* MESSAGE INPUT */
/* ══════════════════════════════════════════════════════════════════════════ */

.message-input-area {
    padding: var(--spacing);
    border-top: 1px solid var(--color-border);
    display: flex;
    gap: 8px;
    align-items: flex-end;
    background: white;
    box-shadow: 0 -5px 10px rgba(0,0,0,0.05);
}

.message-input {
    flex: 1;
    padding: 8px 12px;
    border: 1px solid var(--color-border);
    border-radius: var(--radius);
    resize: vertical;
    max-height: 100px;
    min-height: 40px;
    font-family: inherit;
    font-size: 14px;
    transition: border-color 0.2s;
}

.message-input:focus {
    outline: none;
    border-color: var(--color-primary);
    box-shadow: 0 0 0 3px rgba(0,123,255,0.1);
}

.btn-send {
    padding: 8px 20px;
    background: var(--color-primary);
    color: white;
    border: none;
    border-radius: var(--radius);
    cursor: pointer;
    font-weight: 600;
    white-space: nowrap;
    transition: background 0.2s;
}

.btn-send:hover {
    background: var(--color-primary-dark);
}

.btn-send:active {
    transform: scale(0.98);
}

/* ══════════════════════════════════════════════════════════════════════════ */
/* RESPONSIVE */
/* ══════════════════════════════════════════════════════════════════════════ */

@media (max-width: 992px) {
    .chat-sidebar {
        flex: 0 0 280px;
    }
    
    .message-content {
        max-width: 80%;
    }
}

@media (max-width: 768px) {
    .chat-container {
        flex-direction: column;
        height: auto;
    }
    
    .chat-sidebar {
        flex: 0 0 auto;
        max-height: 40%;
        border-right: none;
        border-bottom: 1px solid var(--color-border);
    }
    
    .chat-main {
        flex: 1;
        min-height: 400px;
    }
    
    .message-content {
        max-width: 90%;
    }
    
    .chat-header-main {
        padding: 12px;
    }
    
    .messages-container {
        padding: 12px;
    }
    
    .message-input-area {
        padding: 12px;
    }
}

@media (max-width: 480px) {
    .chat-sidebar {
        max-height: 30%;
    }
    
    .chat-header h2 {
        font-size: 16px;
    }
    
    .message-content {
        max-width: 95%;
    }
    
    .chat-actions {
        display: none;
    }
}

/* ══════════════════════════════════════════════════════════════════════════ */
/* SCROLLBAR STYLING */
/* ══════════════════════════════════════════════════════════════════════════ */

.conversations-list::-webkit-scrollbar,
.messages-container::-webkit-scrollbar {
    width: 6px;
}

.conversations-list::-webkit-scrollbar-track,
.messages-container::-webkit-scrollbar-track {
    background: transparent;
}

.conversations-list::-webkit-scrollbar-thumb,
.messages-container::-webkit-scrollbar-thumb {
    background: var(--color-border);
    border-radius: 3px;
}

.conversations-list::-webkit-scrollbar-thumb:hover,
.messages-container::-webkit-scrollbar-thumb:hover {
    background: var(--color-text-light);
}

/* ══════════════════════════════════════════════════════════════════════════ */
/* LOADING SPINNER */
/* ══════════════════════════════════════════════════════════════════════════ */

.spinner {
    display: inline-block;
    width: 16px;
    height: 16px;
    border: 2px solid rgba(0,0,0,0.1);
    border-top-color: var(--color-primary);
    border-radius: 50%;
    animation: spin 0.8s linear infinite;
}

@keyframes spin {
    to { transform: rotate(360deg); }
}

/* ══════════════════════════════════════════════════════════════════════════ */
/* MODAL NEW CHAT */
/* ══════════════════════════════════════════════════════════════════════════ */

.chat-modal-overlay {
    position: fixed;
    inset: 0;
    background: rgba(0,0,0,0.5);
    z-index: 9999;
    display: none;
    align-items: center;
    justify-content: center;
}

.chat-modal-overlay.active {
    display: flex;
}

.chat-modal-box {
    background: white;
    border-radius: var(--radius);
    width: 420px;
    max-width: 95vw;
    box-shadow: 0 8px 32px rgba(0,0,0,0.2);
    overflow: hidden;
}

.chat-modal-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 16px 20px;
    border-bottom: 1px solid var(--color-border);
    background: var(--color-light);
}

.chat-modal-header h3 { margin: 0; font-size: 1rem; }

.chat-modal-body { padding: 20px; }

.chat-modal-body .search-input {
    width: 100%;
    padding: 10px 14px;
    border: 1px solid var(--color-border);
    border-radius: var(--radius);
    font-size: 0.95rem;
    outline: none;
    box-sizing: border-box;
}

.chat-modal-body .search-input:focus {
    border-color: var(--color-primary);
    box-shadow: 0 0 0 3px rgba(0,123,255,0.15);
}

.user-search-results {
    margin-top: 12px;
    max-height: 300px;
    overflow-y: auto;
}

.search-hint {
    color: var(--color-text-light);
    font-size: 0.875rem;
    text-align: center;
    padding: 20px 0;
    margin: 0;
}

.user-result-item {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 10px 12px;
    border-radius: var(--radius);
    cursor: pointer;
    transition: background 0.15s;
}

.user-result-item:hover { background: var(--color-light); }

.user-result-item img {
    width: 38px;
    height: 38px;
    border-radius: 50%;
    object-fit: cover;
    border: 1px solid var(--color-border);
}

.user-result-item .user-info { flex: 1; }
.user-result-item .user-name { font-weight: 500; font-size: 0.9rem; }
.user-result-item .user-role {
    font-size: 0.775rem;
    color: var(--color-text-light);
    text-transform: capitalize;
}

/* ══════════════════════════════════════════════════════════════════════════ */
/* SPECIAL GROUPS SECTION */
/* ══════════════════════════════════════════════════════════════════════════ */

.section-title {
    padding: 12px var(--spacing) 8px;
    font-size: 11px;
    font-weight: 700;
    color: var(--color-text-light);
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.special-groups-section {
    border-top: 1px solid var(--color-border);
    border-bottom: 1px solid var(--color-border);
}

.special-groups-list {
    max-height: 200px;
    overflow-y: auto;
    padding: 4px 0;
}

.special-groups-list .loading-mini {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 12px var(--spacing);
    color: var(--color-text-light);
    font-size: 13px;
}

.special-group-item {
    display: flex;
    gap: 10px;
    padding: 10px var(--spacing);
    border-bottom: 1px solid rgba(0,0,0,0.03);
    cursor: pointer;
    align-items: center;
    transition: background 0.2s;
    font-size: 13px;
}

.special-group-item:hover {
    background: rgba(0,123,255,0.1);
}

.special-group-item .group-icon {
    font-size: 18px;
    width: 36px;
    text-align: center;
}

.special-group-item .group-info {
    flex: 1;
    min-width: 0;
}

.special-group-item .group-name {
    font-weight: 500;
    color: var(--color-dark);
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.special-group-item .group-desc {
    font-size: 11px;
    color: var(--color-text-light);
    margin-top: 2px;
}

.spinner-mini {
    display: inline-block;
    width: 12px;
    height: 12px;
    border: 2px solid rgba(0,0,0,0.1);
    border-top-color: var(--color-primary);
    border-radius: 50%;
    animation: spin 0.6s linear infinite;
}

.sender-kelas {
    font-size: 10px;
    color: var(--color-primary);
    font-weight: 500;
    opacity: 0.8;
}

/* Date Picker for Loading Older Messages */
.date-picker-container {
    margin: 12px 0;
    padding: 16px;
    border-radius: 8px;
    background: linear-gradient(135deg, #f5f7fa 0%, #e9ecef 100%);
    border-top: 3px solid var(--color-primary);
    display: none;
    animation: slideDown 0.3s ease-out;
}

.date-picker-container.visible {
    display: block;
}

@keyframes slideDown {
    from {
        opacity: 0;
        max-height: 0;
    }
    to {
        opacity: 1;
        max-height: 500px;
    }
}

.date-picker-header {
    margin-bottom: 12px;
}

.date-picker-title {
    display: flex;
    align-items: center;
    justify-content: flex-start;
    gap: 8px;
}

.date-picker-header h3 {
    margin: 0;
    font-size: 14px;
    color: var(--color-text);
    font-weight: 600;
}

.date-picker-toggle {
    /* Inherits btn-icon styles */
}

.date-picker-toggle:hover {
    background: var(--color-primary);
    color: white;
}

.date-picker-toggle.collapsed {
    opacity: 0.7;
}

.toggle-icon {
    display: inline-block;
    transition: transform 0.3s;
    font-size: 16px;
}

.date-picker-header p {
    margin: 8px 0 0 0;
    font-size: 12px;
    color: var(--color-text-light);
}

.date-picker-calendar {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(60px, 1fr));
    gap: 8px;
    max-height: 400px;
    overflow-y: auto;
    overflow-x: hidden;
    padding: 8px 4px;
    scroll-behavior: smooth;
}

.date-picker-day {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 8px 6px;
    border-radius: 6px;
    border: 1px solid #dee2e6;
    background: white;
    cursor: pointer;
    transition: all 0.2s;
    font-size: 11px;
    min-height: 70px;
    position: relative;
}

.date-picker-day.has-messages {
    background: linear-gradient(135deg, #e7f3ff 0%, #fff8e7 100%);
    border: 2px solid var(--color-primary);
    font-weight: 600;
    color: var(--color-primary);
}

.date-picker-day.has-messages:hover {
    background: linear-gradient(135deg, #d0e8ff 0%, #ffe8cc 100%);
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(var(--color-primary-rgb, 52, 152, 219), 0.2);
}

.date-picker-day.has-messages:active {
    transform: translateY(0);
}

.date-picker-day.no-messages {
    cursor: not-allowed;
    opacity: 0.4;
    border-color: #e9ecef;
}

.date-picker-day-num {
    font-size: 18px;
    font-weight: 700;
    line-height: 1;
}

.date-picker-day-count {
    font-size: 10px;
    color: var(--color-success);
    font-weight: 600;
    margin-top: 2px;
    background: rgba(40, 167, 69, 0.1);
    padding: 2px 4px;
    border-radius: 3px;
    width: 100%;
    text-align: center;
}

.date-picker-day-name {
    font-size: 9px;
    margin-top: 4px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

/* Scrollbar styling untuk date picker */
.date-picker-calendar::-webkit-scrollbar {
    width: 4px;
}

.date-picker-calendar::-webkit-scrollbar-track {
    background: rgba(0,0,0,0.05);
    border-radius: 2px;
}

.date-picker-calendar::-webkit-scrollbar-thumb {
    background: rgba(0,0,0,0.2);
    border-radius: 2px;
}

.date-picker-calendar::-webkit-scrollbar-thumb:hover {
    background: rgba(0,0,0,0.3);
}

</style>
