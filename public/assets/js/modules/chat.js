/**
 * ChatModule
 * Client-side chat management dengan polling real-time
 * 
 * Features:
 * - Load & display conversations
 * - Send/receive messages
 * - Real-time polling
 * - Offline message queue (IndexedDB)
 * - Responsive UI
 */

const ChatModule = {
    
    currentConversationId: null,
    currentConversationData: null, // cache conversation data untuk header
    pollInterval: 3000, // polling setiap 3 detik
    pollTimeout: null,
    lastPolledAt: null,
    unreadCount: 0,
    _initialized: false,   // guard: cegah init() dipanggil berkali-kali
    _sending: false,       // guard: cegah double-send
    _pollGen: 0,           // generation counter: invalidasi poll loop lama
    replyState: null,      // state untuk reply

    // Fallback formatter lokal (karena Utils global tidak punya formatTime/formatTimeAgo)
    formatTime(dateStr) {
        if (!dateStr) return '-';
        try {
            return new Date(dateStr).toLocaleTimeString('id-ID', {
                hour: '2-digit',
                minute: '2-digit'
            });
        } catch (_) {
            return String(dateStr);
        }
    },

    formatTimeAgo(dateStr) {
        if (!dateStr) return '-';
        try {
            const d = new Date(dateStr).getTime();
            const diff = Math.max(0, Date.now() - d);
            const sec = Math.floor(diff / 1000);
            if (sec < 60) return 'baru saja';
            const min = Math.floor(sec / 60);
            if (min < 60) return `${min} menit lalu`;
            const hr = Math.floor(min / 60);
            if (hr < 24) return `${hr} jam lalu`;
            const day = Math.floor(hr / 24);
            return `${day} hari lalu`;
        } catch (_) {
            return '-';
        }
    },

    resolveFotoUrl(raw) {
        const fallback = '/assets/img/avatar-placeholder.png';
        if (!raw) return fallback;
        const v = String(raw).trim();
        if (!v) return fallback;
        const lower = v.toLowerCase();
        if (['null', 'undefined', 'none', '-', '0'].includes(lower)) return fallback;
        
        let url;
        if (v.startsWith('http://') || v.startsWith('https://')) {
            url = v;
        } else if (v.startsWith('//')) {
            url = window.location.protocol + v;
        } else if (v.startsWith('/')) {
            url = v;
        } else if (v.startsWith('uploads/')) {
            url = '/' + v;
        } else {
            url = '/uploads/foto_guru/' + v;
        }
        
        // Tambahkan cache buster agar foto yang diupload tampil fresh
        // Format: ?v=YYYYMMDD (refresh per hari)
        const today = new Date().toISOString().slice(0, 10).replace(/-/g, '');
        const separator = url.includes('?') ? '&' : '?';
        return url + separator + 'v=' + today;
    },

    formatMessageText(text) {
        const safe = Utils.escapeHtml(text || '');

        // Support:
        // - http://example.com
        // - https://example.com
        // - www.example.com
        // - example.com/path
        const urlRegex = /((?:https?:\/\/|www\.)[^\s<]+|(?:[a-z0-9-]+\.)+[a-z]{2,}(?:\/[^\s<]*)?)/gi;

        const withLinks = safe.replace(urlRegex, (rawMatch) => {
            // Pisahkan tanda baca di akhir agar href tidak rusak
            const trailing = rawMatch.match(/[.,!?;:)]*$/)?.[0] ?? '';
            const core = rawMatch.slice(0, rawMatch.length - trailing.length);
            if (!core) return rawMatch;

            const href = /^(https?:\/\/)/i.test(core) ? core : `https://${core}`;
            return `<a href="${href}" target="_blank" rel="noopener noreferrer">${core}</a>${trailing}`;
        });

        return withLinks.replace(/\n/g, '<br>');
    },
    
    /**
     * Initialize chat module
     */
    init() {
        if (this._initialized) {
            console.log('[ChatModule] Already initialized, skipping');
            return;
        }
        if (!document.getElementById('chat-container')) {
            console.log('[ChatModule] Chat container not found, skipping init');
            return;
        }
        this._initialized = true;
        
        this.cacheDOM();

        // Pindahkan modal ke body agar tidak terkena overflow/stacking dari parent
        if (this.$modal && this.$modal.parentElement !== document.body) {
            document.body.appendChild(this.$modal);
        }

        this.bindEvents();
        this.loadConversations();
        this.loadSpecialGroups();
        this.startUpdateTimer();
        
        console.log('[ChatModule] Initialized', {
            modal: !!this.$modal,
            newChatBtn: !!this.$newChatBtn
        });
    },
    
    cacheDOM() {
        this.$conversations = document.getElementById('conversations-list');
        this.$chatBox = document.getElementById('chat-box');
        this.$messageInput = document.getElementById('message-input');
        this.$sendBtn = document.getElementById('send-message-btn');
        this.$messagesContainer = document.getElementById('messages-container');
        this.$chatEmpty = document.getElementById('chat-empty');
        this.$attachBtn = document.getElementById('btn-attach-file');
        this.$fileInput = document.getElementById('message-file-input');
        this.$newChatBtn = document.getElementById('btn-new-chat');
        this.$modal = document.getElementById('modal-new-chat');
        this.$modalClose = document.getElementById('btn-close-modal');
        this.$searchUserInput = document.getElementById('search-user-input');
        this.$searchUserResults = document.getElementById('search-user-results');
        this.$replyIndicator = document.getElementById('reply-indicator');
        this.$replySender = document.getElementById('reply-sender');
        this.$replyText = document.getElementById('reply-text');
        this.$btnCancelReply = document.getElementById('btn-cancel-reply');
        this.$specialGroupsSection = document.getElementById('special-groups-section');
        this.$specialGroupsList = document.getElementById('special-groups-list');
    },
    
    bindEvents() {
        // Send message
        if (this.$sendBtn) {
            this.$sendBtn.addEventListener('click', () => this.sendMessage());
        }
        
        // Enter to send
        if (this.$messageInput) {
            this.$messageInput.addEventListener('keypress', (e) => {
                if (e.key === 'Enter' && !e.shiftKey) {
                    e.preventDefault();
                    this.sendMessage();
                }
            });
        }
        
        // File attachment
        if (this.$attachBtn) {
            this.$attachBtn.addEventListener('click', () => this.$fileInput?.click());
        }

        // Cancel reply
        if (this.$btnCancelReply) {
            this.$btnCancelReply.addEventListener('click', () => this.cancelReply());
        }

        // Buka modal percakapan baru - HIDDEN untuk siswa (group-only communication)
        const userRole = document.querySelector('meta[name="user-role"]')?.content || '';
        if (this.$newChatBtn) {
            if (userRole === 'siswa') {
                this.$newChatBtn.style.display = 'none';
            } else {
                this.$newChatBtn.addEventListener('click', () => this.showNewChatModal());
            }
        }

        // Tutup modal
        if (this.$modalClose) {
            this.$modalClose.addEventListener('click', () => this.hideNewChatModal());
        }
        if (this.$modal) {
            this.$modal.addEventListener('click', (e) => {
                if (e.target === this.$modal) this.hideNewChatModal();
            });
        }

        // Fallback delegation (aman jika elemen dire-render ulang)
        document.addEventListener('click', (e) => {
            const openBtn = e.target.closest('#btn-new-chat');
            if (openBtn) {
                e.preventDefault();
                this.showNewChatModal();
                return;
            }

            const closeBtn = e.target.closest('#btn-close-modal');
            if (closeBtn) {
                e.preventDefault();
                this.hideNewChatModal();
            }
        });

        // Search user dengan debounce
        if (this.$searchUserInput) {
            let debounceTimer;
            this.$searchUserInput.addEventListener('input', () => {
                clearTimeout(debounceTimer);
                debounceTimer = setTimeout(() => {
                    this.searchUsersForChat(this.$searchUserInput.value.trim());
                }, 300);
            });
        }
        
        // Event delegation untuk conversations list
        if (this.$conversations) {
            this.$conversations.addEventListener('click', (e) => {
                const convEl = e.target.closest('.conversation-item');
                if (convEl) {
                    this.openConversation(parseInt(convEl.dataset.conversationId));
                }
            });
        }
        
        // Delete message
        document.addEventListener('click', (e) => {
            if (e.target.closest('.btn-delete-msg')) {
                const messageId = e.target.closest('.btn-delete-msg').dataset.messageId;
                this.deleteMessage(parseInt(messageId));
            }
        });

        // Reply message
        document.addEventListener('click', (e) => {
            if (e.target.closest('.btn-reply-msg')) {
                const messageId = e.target.closest('.btn-reply-msg').dataset.messageId;
                this.startReply(parseInt(messageId));
            }
        });

        // Cancel reply
        document.addEventListener('click', (e) => {
            if (e.target.closest('.btn-cancel-reply')) {
                this.cancelReply();
            }
        });
    },
    
    startUpdateTimer() {
        // Update conversation list setiap 10 detik
        setInterval(() => {
            this.loadConversations();
            this.loadSpecialGroups();
        }, 10000);
    },
    
    /**
     * Load daftar conversations
     */
    async loadConversations() {
        try {
            const response = await Api.get('/api/conversations');
            
            if (!response.success) {
                console.error('Error loading conversations:', response.message);
                return;
            }
            
            this.renderConversationsList(response.data);
            
            // Update unread badge
            const totalUnread = response.data.reduce((sum, c) => sum + c.unread_count, 0);
            this.updateUnreadBadge(totalUnread);
            
        } catch (error) {
            console.error('Error loading conversations:', error);
        }
    },

    /**
     * Load special groups (broadcast all, subject groups, class groups)
     */
    async loadSpecialGroups() {
        try {
            const response = await Api.get('/api/chat/special-groups');
            
            if (!response.success) {
                console.error('Error loading special groups:', response.message);
                return;
            }
            
            this.renderSpecialGroups(response.data);
            
        } catch (error) {
            console.error('Error loading special groups:', error);
        }
    },

    /**
     * Render special groups (broadcast all, subject groups, class groups)
     */
    renderSpecialGroups(groups) {
        if (!this.$specialGroupsList || !this.$specialGroupsSection) return;
        
        this.$specialGroupsList.innerHTML = '';
        
        if (!groups || groups.length === 0) {
            this.$specialGroupsSection.style.display = 'none';
            return;
        }
        
        this.$specialGroupsSection.style.display = 'block';
        
        groups.forEach(group => {
            const el = document.createElement('div');
            el.className = 'special-group-item';
            el.dataset.conversationId = group.id;
            el.dataset.conversationData = JSON.stringify({
                id: group.id,
                title: group.title,
                type: group.type,
                members: group.members || [],
                is_special: true
            });
            
            const icon = group.icon || (group.type === 'broadcast' ? '📢' : '👥');
            const desc = group.description || group.member_count + ' anggota';
            
            el.innerHTML = `
                <div class="group-icon">${icon}</div>
                <div class="group-info">
                    <div class="group-name">${Utils.escapeHtml(group.title)}</div>
                    <div class="group-desc">${Utils.escapeHtml(desc)}</div>
                </div>
            `;
            
            this.$specialGroupsList.appendChild(el);
        });
        
        // Attach event listener to new items
        this.$specialGroupsList.querySelectorAll('.special-group-item').forEach(el => {
            el.addEventListener('click', () => {
                const convId = parseInt(el.dataset.conversationId);
                this.openConversation(convId);
                // Store data for header update
                try {
                    this.currentConversationData = JSON.parse(el.dataset.conversationData);
                    this.updateChatHeader();
                } catch (e) {
                    console.warn('Failed to parse group data', e);
                }
            });
        });
    },
    
    renderConversationsList(conversations) {
        if (!this.$conversations) return;
        
        this.$conversations.innerHTML = '';
        
        if (conversations.length === 0) {
            this.$conversations.innerHTML = '<div class="empty-message">Belum ada percakapan</div>';
            return;
        }
        
        conversations.forEach(conv => {
            const el = document.createElement('div');
            el.className = 'conversation-item';
            if (conv.unread_count > 0) {
                el.classList.add('unread');
            }
            el.dataset.conversationId = conv.id;
            el.dataset.conversationData = JSON.stringify({
                id: conv.id,
                title: conv.title,
                type: conv.type,
                members: conv.members || []
            });
            
            const lastTime = conv.last_message_at ? this.formatTimeAgo(conv.last_message_at) : '-';
            const lastMsg = conv.last_message ? conv.last_message.substring(0, 50) : '(tidak ada pesan)';
            
            const avatar = this.resolveFotoUrl(conv.members[0]?.foto);

            el.innerHTML = `
                <div class="conversation-avatar">
                    <img src="${avatar}" 
                         alt="${Utils.escapeHtml(conv.title)}"
                         loading="lazy"
                        onerror="this.onerror=null;this.src='/assets/img/avatar-placeholder.png'">
                </div>
                <div class="conversation-info">
                    <h3>${Utils.escapeHtml(conv.title)}</h3>
                    <p class="last-message">${Utils.escapeHtml(lastMsg)}</p>
                    <span class="time">${lastTime}</span>
                </div>
                ${conv.unread_count > 0 ? `<span class="badge">${conv.unread_count}</span>` : ''}
                ${conv.is_muted ? '<span class="badge-muted">🔇</span>' : ''}
            `;
            
            this.$conversations.appendChild(el);
        });
    },
    
    /**
     * Open conversation & load messages
     */
    async openConversation(conversationId) {
        this.currentConversationId = conversationId;
        
        // Get conversation data dari DOM untuk update header
        const convEl = document.querySelector(`.conversation-item[data-conversation-id="${conversationId}"]`);
        if (convEl && convEl.dataset.conversationData) {
            try {
                this.currentConversationData = JSON.parse(convEl.dataset.conversationData);
                this.updateChatHeader();
            } catch (e) {
                console.warn('Failed to parse conversation data', e);
            }
        }
        
        // Stop old polling
        if (this.pollTimeout) clearTimeout(this.pollTimeout);
        
        // Show chat box, hide empty state
        if (this.$chatBox) this.$chatBox.classList.remove('hidden');
        if (this.$chatEmpty) this.$chatEmpty.classList.add('hidden');
        
        // Load messages
        await this.loadMessages(conversationId);
        
        // Scroll ke message input area dan focus ke textarea
        setTimeout(() => {
            const messageInputArea = document.querySelector('.message-input-area');
            if (messageInputArea) {
                messageInputArea.scrollIntoView({ behavior: 'smooth', block: 'end' });
            }
            if (this.$messageInput) {
                this.$messageInput.focus();
            }
        }, 150);
        
        // Start polling
        this.startPolling(conversationId);
    },
    
    /**
     * Update chat header dengan conversation info
     */
    updateChatHeader() {
        const titleEl = document.getElementById('chat-title');
        const subtitleEl = document.getElementById('chat-subtitle');
        
        if (!titleEl || !this.currentConversationData) return;
        
        titleEl.textContent = Utils.escapeHtml(this.currentConversationData.title);
        
        // Update subtitle - tampilkan member names untuk group
        if (subtitleEl) {
            if (this.currentConversationData.type === 'group' && this.currentConversationData.members) {
                const memberNames = this.currentConversationData.members
                    .map(m => m.nama_lengkap || m.name)
                    .filter(n => n)
                    .join(', ');
                subtitleEl.textContent = memberNames || '';
            } else if (this.currentConversationData.type === 'individual' && this.currentConversationData.members) {
                const otherMember = this.currentConversationData.members.find(m => m.user_id !== App.USER.id);
                subtitleEl.textContent = otherMember ? Utils.escapeHtml(otherMember.nama_lengkap || otherMember.name) : '';
            } else {
                subtitleEl.textContent = '';
            }
        }
    },
    
    /**
     * Load messages dengan pagination
     */
    async loadMessages(conversationId, page = 1) {
        try {
            UI.showLoading();
            
            const response = await Api.get(
                `/api/conversations/${conversationId}/messages?page=${page}&limit=30`
            );
            
            if (!response.success) {
                UI.toast('Gagal memuat pesan', 'error');
                return;
            }
            
            this.renderMessages(response.data);
            
            // Auto scroll ke bawah
            setTimeout(() => {
                if (this.$messagesContainer) {
                    this.$messagesContainer.scrollTop = this.$messagesContainer.scrollHeight;
                }
            }, 100);
            
        } catch (error) {
            console.error('Error loading messages:', error);
            UI.toast('Gagal memuat pesan', 'error');
        } finally {
            UI.hideLoading();
        }
    },
    
    /**
     * Polling untuk real-time messages
     */
    startPolling(conversationId) {
        // Naikkan generation counter → poll loop lama akan berhenti sendiri
        this._pollGen++;
        const myGen = this._pollGen;

        const poll = async () => {
            // Jika ada poll generation baru, loop ini sudah tidak relevan
            if (myGen !== this._pollGen) return;

            try {
                const since = this.lastPolledAt || new Date(Date.now() - 60000).toISOString();
                
                const response = await Api.get(
                    `/api/conversations/${conversationId}/messages?since=${encodeURIComponent(since)}`
                );
                
                if (myGen !== this._pollGen) return; // double-check setelah await

                if (response.success && response.data && response.data.length > 0) {
                    let appended = false;
                    response.data.forEach(msg => {
                        // Skip pesan yang sudah ada di DOM (cegah duplikat dari sendMessage)
                        if (!this.$messagesContainer?.querySelector(`[data-message-id="${msg.id}"]`)) {
                            this.appendMessage(msg);
                            appended = true;
                        }
                    });
                    
                    // Auto scroll hanya jika ada pesan baru yang ditambahkan
                    if (appended && this.$messagesContainer) {
                        this.$messagesContainer.scrollTop = this.$messagesContainer.scrollHeight;
                    }
                    
                    this.lastPolledAt = new Date().toISOString();
                }
            } catch (error) {
                if (myGen === this._pollGen) {
                    console.error('Polling error:', error);
                }
            } finally {
                // Schedule next poll hanya jika generation masih aktif
                if (myGen === this._pollGen) {
                    this.pollTimeout = setTimeout(poll, this.pollInterval);
                }
            }
        };
        
        poll();
    },
    
    renderMessages(messages) {
        if (!this.$messagesContainer) return;
        
        this.$messagesContainer.innerHTML = '';
        messages.forEach(msg => this.appendMessage(msg));
        this.lastPolledAt = new Date().toISOString();
    },
    
    appendMessage(message) {
        if (!this.$messagesContainer || !message || !message.id) return;
        
        // Cegah duplikat: skip jika pesan dengan ID ini sudah ada di DOM
        if (this.$messagesContainer.querySelector(`[data-message-id="${message.id}"]`)) return;
        
        const el = document.createElement('div');
        el.className = 'message-item';
        el.className += message.sender_id === App.USER.id ? ' message-own' : ' message-other';
        el.dataset.messageId = message.id;
        
        let attachmentHtml = '';
        if (message.attachment_path) {
            const isImage = ['image/jpeg', 'image/png', 'image/gif'].includes(message.attachment_mime_type);
            if (isImage) {
                attachmentHtml = `<img src="${message.attachment_path}" class="message-image" alt="attachment" loading="lazy">`;
            } else {
                const filename = message.attachment_path.split('/').pop();
                attachmentHtml = `<a href="${message.attachment_path}" class="message-file" download>📎 ${Utils.escapeHtml(filename)}</a>`;
            }
        }
        
        // Reply indicator
        let replyHtml = '';
        if (message.reply_to) {
            const replyText = message.reply_to.message_text.length > 100 
                ? message.reply_to.message_text.substring(0, 100) + '...' 
                : message.reply_to.message_text;
            replyHtml = `
                <div class="message-reply">
                    <div class="reply-line"></div>
                    <div class="reply-content">
                        <div class="reply-sender">${Utils.escapeHtml(message.reply_to.sender_name)}</div>
                        <div class="reply-text">${Utils.escapeHtml(replyText)}</div>
                    </div>
                </div>
            `;
        }
        
        const msgAvatar = this.resolveFotoUrl(message.foto);

        el.innerHTML = `
            <div class="message-wrapper">
                <div class="message-avatar">
                    <img src="${msgAvatar}" 
                         alt="${Utils.escapeHtml(message.sender_name)}"
                         loading="lazy"
                        onerror="this.onerror=null;this.src='/assets/img/avatar-placeholder.png'">
                </div>
                <div class="message-content">
                    <div class="message-sender">
                        ${Utils.escapeHtml(message.sender_name)}
                        ${message.sender_kelas ? `<br><span class="sender-kelas">${Utils.escapeHtml(message.sender_kelas)}</span>` : ''}
                    </div>
                    ${replyHtml}
                    <div class="message-text">${this.formatMessageText(message.message_text)}</div>
                    ${attachmentHtml}
                    <div class="message-time" title="${message.created_at}">
                        ${this.formatTime(message.created_at)}
                        ${message.edited_at ? '<span class="edited">(edited)</span>' : ''}
                    </div>
                </div>
                ${message.sender_id === App.USER.id ? `
                    <div class="message-actions">
                        <button class="btn-delete-msg" data-message-id="${message.id}" title="Hapus pesan">🗑️</button>
                    </div>
                ` : `
                    <div class="message-actions">
                        <button class="btn-reply-msg" data-message-id="${message.id}" title="Balas pesan">↩️</button>
                    </div>
                `}
            </div>
        `;
        
        this.$messagesContainer.appendChild(el);
    },
    
    /**
     * Send message
     */
    async sendMessage() {
        if (!this.currentConversationId) {
            UI.toast('Pilih percakapan terlebih dahulu', 'warning');
            return;
        }
        
        // Guard: cegah double-send akibat klik cepat atau Enter+klik bersamaan
        if (this._sending) return;
        
        const messageText = this.$messageInput?.value.trim() || '';
        
        if (!messageText) {
            UI.toast('Pesan tidak boleh kosong', 'warning');
            return;
        }
        
        this._sending = true;
        if (this.$sendBtn) this.$sendBtn.disabled = true;
        
        try {
            const formData = new FormData();
            formData.append('message_text', messageText);
            const csrfToken = App.CSRF_TOKEN || document.querySelector('meta[name="csrf-token"]')?.content || '';
            formData.append('csrf_token', csrfToken);
            
            // Add reply data if replying
            if (this.replyState) {
                formData.append('reply_to_message_id', this.replyState.id);
            }
            
            // File attachment
            if (this.$fileInput?.files.length > 0) {
                formData.append('attachment', this.$fileInput.files[0]);
            }
            
            UI.showLoading('Mengirim...');
            const json = await Api.postForm(
                `/api/conversations/${this.currentConversationId}/messages`,
                formData
            );
            
            if (!json.success) {
                throw new Error(json.message || 'Gagal mengirim pesan');
            }
            
            // Clear input
            if (this.$messageInput) this.$messageInput.value = '';
            if (this.$fileInput) this.$fileInput.value = '';
            
            // Clear reply state
            this.cancelReply();
            
            // Append to UI
            this.appendMessage(json.data);
            if (this.$messagesContainer) {
                this.$messagesContainer.scrollTop = this.$messagesContainer.scrollHeight;
            }

            // Update lastPolledAt agar polling tidak mengambil ulang pesan yang baru dikirim
            this.lastPolledAt = new Date().toISOString();
            
        } catch (error) {
            console.error('Error sending message:', error);
            UI.toast('Gagal mengirim pesan: ' + error.message, 'error');
        } finally {
            this._sending = false;
            if (this.$sendBtn) this.$sendBtn.disabled = false;
            UI.hideLoading();
        }
    },
    
    /**
     * Delete message
     */
    async deleteMessage(messageId) {
        if (!confirm('Hapus pesan ini?')) return;
        
        try {
            const response = await Api.post(
                `/api/messages/${messageId}`,
                { 
                    _method: 'DELETE',
                    csrf_token: document.querySelector('meta[name="csrf-token"]')?.content || ''
                }
            );
            
            if (response.success) {
                document.querySelector(`[data-message-id="${messageId}"]`)?.remove();
                UI.toast('Pesan dihapus');
            } else {
                UI.toast(response.message || 'Gagal menghapus pesan', 'error');
            }
        } catch (error) {
            console.error('Error deleting message:', error);
            UI.toast('Gagal menghapus pesan', 'error');
        }
    },
    
    /**
     * Update unread badge di top/sidebar
     */
    updateUnreadBadge(count) {
        const badge = document.getElementById('chat-unread-badge');
        if (badge) {
            if (count > 0) {
                badge.textContent = count > 99 ? '99+' : count;
                badge.style.display = 'inline-block';
            } else {
                badge.style.display = 'none';
            }
        }
    },

    // ───────────────────────────────────────────────────
    // REPLY FUNCTIONALITY
    // ───────────────────────────────────────────────────

    startReply(messageId) {
        // Find message element
        const messageEl = this.$messagesContainer?.querySelector(`[data-message-id="${messageId}"]`);
        if (!messageEl) return;

        // Get message data
        const senderEl = messageEl.querySelector('.message-sender');
        const textEl = messageEl.querySelector('.message-text');
        if (!senderEl || !textEl) return;

        const senderName = senderEl.textContent;
        const messageText = textEl.textContent;

        this.replyState = {
            id: messageId,
            senderName: senderName,
            messageText: messageText
        };

        this.showReplyIndicator();
        this.$messageInput?.focus();
    },

    cancelReply() {
        this.replyState = null;
        this.hideReplyIndicator();
    },

    showReplyIndicator() {
        if (!this.replyState || !this.$replyIndicator || !this.$replySender || !this.$replyText) return;

        const replyText = this.replyState.messageText.length > 100 
            ? this.replyState.messageText.substring(0, 100) + '...' 
            : this.replyState.messageText;

        this.$replySender.textContent = this.replyState.senderName;
        this.$replyText.textContent = replyText;
        this.$replyIndicator.style.display = 'flex';
    },

    hideReplyIndicator() {
        if (this.$replyIndicator) {
            this.$replyIndicator.style.display = 'none';
        }
    },

    // ───────────────────────────────────────────────────
    // MODAL PERCAKAPAN BARU
    // ───────────────────────────────────────────────────

    showNewChatModal() {
        const userRole = document.querySelector('meta[name="user-role"]')?.content || '';
        
        // Siswa tidak boleh membuat percakapan pribadi (japri)
        if (userRole === 'siswa') {
            UI.toast('Siswa hanya bisa berkomunikasi melalui grup. Gunakan Grup Kelas atau Grup Mapel.', 'info');
            return;
        }
        
        if (!this.$modal) {
            console.error('[ChatModule] #modal-new-chat not found in DOM');
            return;
        }
        this.$modal.classList.add('active');
        setTimeout(() => this.$searchUserInput?.focus(), 50);
        if (this.$searchUserInput) this.$searchUserInput.value = '';
        if (this.$searchUserResults) {
            this.$searchUserResults.innerHTML = '<p class="search-hint">Ketik minimal 2 huruf untuk mencari</p>';
        }
    },

    hideNewChatModal() {
        if (!this.$modal) return;
        this.$modal.classList.remove('active');
    },

    async searchUsersForChat(q) {
        if (!this.$searchUserResults) return;

        if (q.length < 2) {
            this.$searchUserResults.innerHTML = '<p class="search-hint">Ketik minimal 2 huruf untuk mencari</p>';
            return;
        }

        this.$searchUserResults.innerHTML = '<p class="search-hint">Mencari...</p>';

        try {
            const response = await Api.get(`/api/users/search?q=${encodeURIComponent(q)}`);

            if (!response.success || response.data.length === 0) {
                this.$searchUserResults.innerHTML = '<p class="search-hint">Tidak ada pengguna ditemukan</p>';
                return;
            }

            this.$searchUserResults.innerHTML = '';
            response.data.forEach(user => {
                const el = document.createElement('div');
                el.className = 'user-result-item';
                const fallbackAvatar = '/assets/img/avatar-placeholder.png';
                const fotoSrc = user.foto || fallbackAvatar;
                el.innerHTML = `
                    <img src="${Utils.escapeHtml(fotoSrc)}"
                         alt="${Utils.escapeHtml(user.nama_lengkap)}"
                         loading="lazy"
                         onerror="this.onerror=null;this.src='${fallbackAvatar}'">
                    <div class="user-info">
                        <div class="user-name">${Utils.escapeHtml(user.nama_lengkap)}</div>
                        <div class="user-role">${Utils.escapeHtml(user.role)}</div>
                    </div>
                `;
                el.addEventListener('click', () => this.startNewConversation(user.id, user.nama_lengkap));
                this.$searchUserResults.appendChild(el);
            });

        } catch (err) {
            this.$searchUserResults.innerHTML = '<p class="search-hint">Gagal mencari pengguna</p>';
            console.error('Search users error:', err);
        }
    },

    async startNewConversation(targetUserId, targetName) {
        this.hideNewChatModal();

        try {
            UI.showLoading('Membuka percakapan...');

            const response = await Api.post('/api/conversations', {
                target_user_id: targetUserId,
                csrf_token: document.querySelector('meta[name="csrf-token"]')?.content || ''
            });

            if (!response.success) {
                UI.toast(response.message || 'Gagal membuka percakapan', 'error');
                return;
            }

            const convId = response.data.id;
            await this.loadConversations();
            await this.openConversation(convId);

            UI.toast(`Percakapan dengan ${targetName} dibuka`, 'success');

        } catch (err) {
            console.error('Error starting conversation:', err);
            UI.toast('Gagal membuka percakapan', 'error');
        } finally {
            UI.hideLoading();
        }
    }
};

// Initialize ketika DOM ready
document.addEventListener('DOMContentLoaded', () => {
    ChatModule.init();
});

// Expose untuk debug manual di console
window.ChatModule = ChatModule;
