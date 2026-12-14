jQuery(document).ready(function($) {
    let activeSessionId = null;
    let pollInterval = null;
    let isPollingMessages = false;
    let isPollingSessions = false;
    let searchTimeout = null;
    let activeAudio = null;

    const $sessionsList = $('#dakhl-chat-sessions-list');
    const $messagesArea = $('#dakhl-chat-admin-messages');
    const $inputArea = $('#dakhl-chat-input-area');
    const $mainHeader = $('#dakhl-chat-main-header');
    const $activeName = $('#dakhl-chat-active-name');
    const $activeAvatar = $('#dakhl-chat-active-avatar');
    const $activePhoneBox = $('#dakhl-chat-active-phone-box');
    const $activePhone = $('#dakhl-chat-active-phone');
    const $copyPhoneBtn = $('#dakhl-copy-phone-btn');
    const $chatInput = $('#dakhl-admin-chat-input');
    const $chatForm = $('#dakhl-admin-chat-form');
    const $refreshBtn = $('#dakhl-chat-refresh');
    const $searchInput = $('#dakhl-chat-search-input');
    const $deleteActiveBtn = $('#dakhl-btn-delete-active-chat');
    const $clearAllBtn = $('#dakhl-chat-clear-all-btn');
    const $totalBadge = $('#dakhl-chat-total-badge');
    const $adminMicBtn = $('#dakhl-admin-mic-btn');
    const $adminVoiceBar = $('#dakhl-admin-voice-bar');
    const $adminVoiceCancel = $('#dakhl-admin-voice-cancel');
    const $adminVoiceSend = $('#dakhl-admin-voice-send');
    const $adminVoiceTimer = $('#dakhl-admin-voice-timer');

    // Helper: Initial letter for avatar
    function getInitials(name) {
        if (!name || name === 'مهمان') return '👤';
        return name.trim().charAt(0).toUpperCase();
    }

    // Helper: Avatar color based on name
    function getAvatarBg(name) {
        const colors = [
            'linear-gradient(135deg, #0ea5e9, #38bdf8)',
            'linear-gradient(135deg, #8b5cf6, #c084fc)',
            'linear-gradient(135deg, #10b981, #34d399)',
            'linear-gradient(135deg, #f59e0b, #fbbf24)',
            'linear-gradient(135deg, #ec4899, #f472b6)',
            'linear-gradient(135deg, #6366f1, #818cf8)'
        ];
        let hash = 0;
        for (let i = 0; i < (name || '').length; i++) {
            hash = name.charCodeAt(i) + ((hash << 5) - hash);
        }
        return colors[Math.abs(hash) % colors.length];
    }

    function formatTime(dateStr) {
        if (!dateStr) return '';
        try {
            const d = new Date(dateStr.replace(/-/g, '/'));
            return d.toLocaleTimeString('fa-IR', { hour: '2-digit', minute: '2-digit' });
        } catch (e) {
            return '';
        }
    }

    function formatDuration(sec) {
        const m = Math.floor(sec / 60);
        const s = Math.floor(sec % 60);
        return (m < 10 ? '0' : '') + m + ':' + (s < 10 ? '0' : '') + s;
    }

    function loadSessions(isBackground = false) {
        if (isPollingSessions && isBackground) return;
        isPollingSessions = true;

        const searchQuery = $searchInput.val().trim();

        $.post(dakhl_chat_admin.ajax_url, {
            action: 'dakhl_admin_chat_sessions',
            search: searchQuery
        }, function(res) {
            isPollingSessions = false;
            if (res.success && Array.isArray(res.data)) {
                $totalBadge.text(res.data.length + ' گفتگو');

                if (res.data.length === 0) {
                    $sessionsList.html('<div style="padding:40px 20px;color:#94a3b8;text-align:center;font-size:13px;">هیچ گفتگویی یافت نشد.</div>');
                    return;
                }

                // Render sessions
                let html = '';
                res.data.forEach(function(session) {
                    const unreadBadge = session.unread_count > 0 ? `<span class="dakhl-chat-unread-badge">${session.unread_count}</span>` : '';
                    const activeClass = session.id == activeSessionId ? 'active' : '';
                    const time = formatTime(session.last_msg_time || session.updated_at);
                    const name = session.user_name || 'کاربر مهمان';
                    const phone = session.user_phone ? session.user_phone.trim() : '';
                    const initials = getInitials(name);
                    const avatarBg = getAvatarBg(name);
                    const phoneBadge = phone ? `<span class="dakhl-chat-session-phone">📱 ${phone}</span>` : '';

                    let previewText = session.last_msg || 'گفتگوی جدید...';
                    if (session.last_msg_type === 'voice') {
                        previewText = '🎤 پیام صوتی';
                    }

                    html += `
                        <div class="dakhl-chat-session-item ${activeClass}" data-id="${session.id}" data-name="${name}" data-phone="${phone}">
                            <div class="dakhl-user-avatar" style="background: ${avatarBg};">${initials}</div>
                            <div class="dakhl-chat-session-info">
                                <div class="dakhl-chat-session-top">
                                    <span class="dakhl-chat-session-name">${name}</span>
                                    <span class="dakhl-chat-session-time">${time}</span>
                                </div>
                                <div class="dakhl-chat-session-top">
                                    <p class="dakhl-chat-session-preview">${previewText}</p>
                                    ${unreadBadge}
                                </div>
                                ${phoneBadge ? `<div style="margin-top:2px;">${phoneBadge}</div>` : ''}
                            </div>
                        </div>
                    `;
                });

                $sessionsList.html(html);
            }
        }).fail(function() {
            isPollingSessions = false;
        });
    }

    function loadMessages(sessionId, initialLoad = false) {
        if (!sessionId) return;
        if (isPollingMessages) return;
        isPollingMessages = true;

        if (initialLoad) {
            $messagesArea.html('<div class="dakhl-chat-loading"><div class="dakhl-chat-spinner"></div><span>در حال بارگذاری پیام‌ها...</span></div>');
        }

        $.post(dakhl_chat_admin.ajax_url, {
            action: 'dakhl_admin_chat_messages',
            session_id: sessionId
        }, function(res) {
            isPollingMessages = false;
            if (res.success && Array.isArray(res.data)) {
                if (initialLoad) {
                    $messagesArea.empty();
                }

                if (res.data.length === 0 && initialLoad) {
                    $messagesArea.html('<div class="dakhl-chat-empty-state"><p style="color:#94a3b8;font-size:13px;">هنوز پیامی ارسال نشده است.</p></div>');
                    return;
                }

                let hasNew = false;
                res.data.forEach(function(msg) {
                    // Check if already rendered
                    if ($messagesArea.find(`[data-id="${msg.id}"]`).length > 0) return;

                    // Check if matching pending admin message
                    if (msg.sender_type === 'admin') {
                        const $pending = $messagesArea.find('.dakhl-msg-pending:first');
                        if ($pending.length > 0) {
                            $pending.removeClass('dakhl-msg-pending').css('opacity', '1').attr('data-id', msg.id);
                            return;
                        }
                    }

                    appendMessage(msg.message, msg.sender_type, msg.id, msg.created_at, false, msg.message_type, msg.attachment_url, msg.duration);
                    hasNew = true;
                });

                if (hasNew || initialLoad) {
                    scrollToBottom();
                }
            }
        }).fail(function() {
            isPollingMessages = false;
        });
    }

    function appendMessage(text, sender, id = null, timeStr = null, isPending = false, messageType = 'text', attachmentUrl = null, duration = 0) {
        const typeClass = sender === 'admin' ? 'dakhl-msg-admin' : 'dakhl-msg-user';
        const formattedTime = formatTime(timeStr || new Date().toISOString());

        const $msgDiv = $('<div>').addClass('dakhl-chat-message ' + typeClass);
        if (isPending) {
            $msgDiv.addClass('dakhl-msg-pending').css('opacity', '0.65');
        }
        if (messageType === 'voice') {
            $msgDiv.addClass('dakhl-msg-voice');
        }
        if (id) {
            $msgDiv.attr('data-id', id);
        }

        const $contentDiv = $('<div>').addClass('dakhl-msg-content');

        if (messageType === 'voice' && attachmentUrl) {
            const $player = $('<div class="dakhl-voice-player"></div>');
            const audio = new Audio(attachmentUrl);
            audio.preload = 'metadata';

            const $playBtn = $('<button type="button" class="dakhl-voice-play-btn"><svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><polygon points="5 3 19 12 5 21 5 3"></polygon></svg></button>');
            const $progressWrap = $('<div class="dakhl-voice-progress-wrap"></div>');
            const $slider = $('<input type="range" class="dakhl-voice-slider" min="0" max="100" value="0">');
            const $timeLabel = $(`<div class="dakhl-voice-time-label"><span>00:00</span><span>${formatDuration(duration || 0)}</span></div>`);

            audio.addEventListener('loadedmetadata', function() {
                if (audio.duration && !isNaN(audio.duration) && audio.duration !== Infinity) {
                    $timeLabel.find('span:last').text(formatDuration(audio.duration));
                }
            });

            audio.addEventListener('timeupdate', function() {
                if (audio.duration) {
                    const progress = (audio.currentTime / audio.duration) * 100;
                    $slider.val(progress);
                    $timeLabel.find('span:first').text(formatDuration(audio.currentTime));
                }
            });

            $slider.on('click', function(e) {
                e.stopPropagation();
            });

            $slider.on('input', function(e) {
                e.stopPropagation();
                if (audio.duration) {
                    audio.currentTime = ($slider.val() / 100) * audio.duration;
                }
            });

            audio.addEventListener('ended', function() {
                $playBtn.html('<svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><polygon points="5 3 19 12 5 21 5 3"></polygon></svg>');
                $slider.val(0);
                $timeLabel.find('span:first').text('00:00');
            });

            $playBtn.on('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                if (audio.paused) {
                    if (activeAudio && activeAudio !== audio) {
                        activeAudio.pause();
                    }
                    activeAudio = audio;
                    audio.play();
                    $playBtn.html('<svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><rect x="6" y="4" width="4" height="16"></rect><rect x="14" y="4" width="4" height="16"></rect></svg>');
                } else {
                    audio.pause();
                    $playBtn.html('<svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><polygon points="5 3 19 12 5 21 5 3"></polygon></svg>');
                }
            });

            $player.on('click', function(e) {
                e.stopPropagation();
            });

            $progressWrap.append($slider).append($timeLabel);
            $player.append($playBtn).append($progressWrap);
            $contentDiv.append($player);
        } else {
            $contentDiv.text(text);
        }

        let timeHtml = `<div class="dakhl-msg-time"><span>${formattedTime}</span>${sender === 'admin' ? ' <span>✓✓</span>' : ''}</div>`;
        $contentDiv.append(timeHtml);
        $msgDiv.append($contentDiv);

        if ($messagesArea.find('.dakhl-chat-empty-state').length > 0) {
            $messagesArea.empty();
        }

        $messagesArea.append($msgDiv);
        scrollToBottom();
    }

    function scrollToBottom() {
        $messagesArea.stop().animate({ scrollTop: $messagesArea[0].scrollHeight }, 200);
    }

    // Select session from list
    $sessionsList.on('click', '.dakhl-chat-session-item', function() {
        $('.dakhl-chat-session-item').removeClass('active');
        $(this).addClass('active');

        activeSessionId = $(this).data('id');
        const name = $(this).data('name') || 'کاربر مهمان';
        const phone = $(this).data('phone') || '';

        $('#dakhl-active-session-id').val(activeSessionId);
        $activeName.text(name);
        $activeAvatar.text(getInitials(name)).css('background', getAvatarBg(name));

        // Display user phone number in dedicated header section
        if (phone && phone.trim() !== '') {
            $activePhone.text(phone).attr('href', 'tel:' + phone);
            $activePhoneBox.show();
        } else {
            $activePhone.text('ثبت نشده').removeAttr('href');
            $activePhoneBox.show();
        }

        $mainHeader.fadeIn(150);
        $inputArea.fadeIn(150);

        loadMessages(activeSessionId, true);

        // Clear unread badge
        $(this).find('.dakhl-chat-unread-badge').remove();
    });

    // Copy Phone Number
    $copyPhoneBtn.on('click', function() {
        const phone = $activePhone.text().trim();
        if (phone && phone !== '-' && phone !== 'ثبت نشده') {
            if (navigator.clipboard) {
                navigator.clipboard.writeText(phone).then(() => {
                    const $copyText = $(this).find('.dakhl-copy-text');
                    $copyText.text('کپی شد!');
                    setTimeout(() => $copyText.text('کپی'), 2000);
                });
            } else {
                const tempInput = $('<input>').val(phone).appendTo('body').select();
                document.execCommand('copy');
                tempInput.remove();
                const $copyText = $(this).find('.dakhl-copy-text');
                $copyText.text('کپی شد!');
                setTimeout(() => $copyText.text('کپی'), 2000);
            }
        }
    });

    // Send Text Message
    $chatForm.on('submit', function(e) {
        e.preventDefault();
        const text = $chatInput.val().trim();
        if (!text || !activeSessionId) return;

        appendMessage(text, 'admin', null, new Date().toISOString(), true);
        $chatInput.val('').focus();

        $.post(dakhl_chat_admin.ajax_url, {
            action: 'dakhl_admin_chat_send',
            session_id: activeSessionId,
            message: text
        }, function(res) {
            if (res.success && res.data) {
                const $pending = $messagesArea.find('.dakhl-msg-pending:first');
                if ($pending.length > 0) {
                    $pending.removeClass('dakhl-msg-pending').css('opacity', '1').attr('data-id', res.data.id);
                }
                loadSessions(true);
            }
        });
    });

    /* ====================================================
       ADMIN VOICE RECORDING
    ==================================================== */
    let adminRecorder = null;
    let adminAudioChunks = [];
    let adminRecordInterval = null;
    let adminRecordSeconds = 0;
    let adminStream = null;

    if ($adminMicBtn.length > 0) {
        $adminMicBtn.on('click', function() {
            if (!activeSessionId) {
                alert('لطفاً ابتدا یک گفتگو را انتخاب نمایید.');
                return;
            }

            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                alert('مرورگر از ضبط صدا پشتیبانی نمی‌کند.');
                return;
            }

            navigator.mediaDevices.getUserMedia({ audio: true }).then(function(stream) {
                adminStream = stream;
                adminAudioChunks = [];
                adminRecordSeconds = 0;

                let mimeType = 'audio/webm';
                if (MediaRecorder.isTypeSupported('audio/webm;codecs=opus')) {
                    mimeType = 'audio/webm;codecs=opus';
                }

                try {
                    adminRecorder = new MediaRecorder(stream, { mimeType: mimeType });
                } catch(e) {
                    adminRecorder = new MediaRecorder(stream);
                }

                adminRecorder.ondataavailable = function(e) {
                    if (e.data && e.data.size > 0) {
                        adminAudioChunks.push(e.data);
                    }
                };

                adminRecorder.start(250);

                $chatForm.hide();
                $adminVoiceBar.show().css('display', 'flex');
                $adminVoiceTimer.text('00:00');

                adminRecordInterval = setInterval(function() {
                    adminRecordSeconds++;
                    $adminVoiceTimer.text(formatDuration(adminRecordSeconds));
                }, 1000);
            }).catch(function(err) {
                alert('دسترسی به میکروفون داده نشد.');
            });
        });
    }

    function stopAdminVoice(discard = false) {
        if (adminRecordInterval) {
            clearInterval(adminRecordInterval);
            adminRecordInterval = null;
        }
        if (adminRecorder && adminRecorder.state !== 'inactive') {
            if (discard) adminRecorder.onstop = null;
            adminRecorder.stop();
        }
        if (adminStream) {
            adminStream.getTracks().forEach(t => t.stop());
            adminStream = null;
        }
        $adminVoiceBar.hide();
        $chatForm.show();
    }

    $adminVoiceCancel.on('click', function() {
        stopAdminVoice(true);
    });

    $adminVoiceSend.on('click', function() {
        if (!adminRecorder || !activeSessionId) return;
        const finalDuration = Math.max(1, adminRecordSeconds);

        if (adminRecordInterval) {
            clearInterval(adminRecordInterval);
            adminRecordInterval = null;
        }

        adminRecorder.onstop = function() {
            if (adminAudioChunks.length === 0) return;
            const mime = adminRecorder.mimeType || 'audio/webm';
            const blob = new Blob(adminAudioChunks, { type: mime });
            adminAudioChunks = [];

            if (adminStream) {
                adminStream.getTracks().forEach(t => t.stop());
                adminStream = null;
            }

            $adminVoiceBar.hide();
            $chatForm.show();

            const localUrl = URL.createObjectURL(blob);
            appendMessage('🎤 پیام صوتی', 'admin', null, new Date().toISOString(), true, 'voice', localUrl, finalDuration);

            const formData = new FormData();
            formData.append('action', 'dakhl_admin_chat_send_voice');
            formData.append('nonce', dakhl_chat_admin.nonce);
            formData.append('session_id', activeSessionId);
            formData.append('duration', finalDuration);
            formData.append('voice_file', blob, 'admin_voice_' + Date.now() + '.webm');

            fetch(dakhl_chat_admin.ajax_url, {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(res => {
                if (res.success && res.data) {
                    const $pending = $messagesArea.find('.dakhl-msg-pending:first');
                    if ($pending.length > 0) {
                        $pending.removeClass('dakhl-msg-pending').css('opacity', '1').attr('data-id', res.data.id);
                        const audioEl = $pending.find('audio')[0];
                        if (audioEl && res.data.attachment_url) {
                            audioEl.src = res.data.attachment_url;
                        }
                    }
                    loadSessions(true);
                }
            });
        };

        adminRecorder.stop();
    });

    // Delete Active Conversation
    $deleteActiveBtn.on('click', function() {
        if (!activeSessionId) return;
        if (!confirm('آیا از حذف این گفتگو و تمامی پیام‌های آن اطمینان دارید؟')) return;

        $.post(dakhl_chat_admin.ajax_url, {
            action: 'dakhl_admin_chat_delete',
            session_id: activeSessionId
        }, function(res) {
            if (res.success) {
                activeSessionId = null;
                $mainHeader.hide();
                $inputArea.hide();
                $messagesArea.html(`
                    <div class="dakhl-chat-empty-state">
                        <div style="width: 80px; height: 80px; background: rgba(16,185,129,0.08); border-radius: 28px; display: flex; align-items: center; justify-content: center; color: #10b981; margin-bottom: 16px;">
                            <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"></polyline></svg>
                        </div>
                        <h4 style="margin: 0 0 6px 0; font-size: 16px; font-weight: 800; color: #334155;">گفتگو با موفقیت حذف شد</h4>
                        <p style="margin: 0; font-size: 13px; color: #94a3b8;">یک گفتگوی دیگر را از ستون کناری انتخاب کنید.</p>
                    </div>
                `);
                loadSessions();
            } else {
                alert(res.data ? res.data.message : 'خطا در حذف گفتگو');
            }
        });
    });

    // Clear All Conversations
    $clearAllBtn.on('click', function() {
        if (!confirm('⚠️ هشدار: آیا مطمئنید که می‌خواهید تمام تاریخچه پیام‌ها و گفتگوها را به صورت دائمی پاک کنید؟')) return;

        $.post(dakhl_chat_admin.ajax_url, {
            action: 'dakhl_admin_chat_clear_all'
        }, function(res) {
            if (res.success) {
                activeSessionId = null;
                $mainHeader.hide();
                $inputArea.hide();
                $messagesArea.html(`
                    <div class="dakhl-chat-empty-state">
                        <h4 style="margin: 0 0 6px 0; font-size: 16px; font-weight: 800; color: #334155;">تمامی گفتگوها پاکسازی شدند</h4>
                    </div>
                `);
                loadSessions();
            }
        });
    });

    // Instant Search
    $searchInput.on('input', function() {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(function() {
            loadSessions();
        }, 300);
    });

    // Refresh
    $refreshBtn.on('click', function() {
        $(this).css('transform', 'rotate(360deg)');
        setTimeout(() => $(this).css('transform', 'none'), 400);
        loadSessions();
        if (activeSessionId) loadMessages(activeSessionId, true);
    });

    // Polling setup (15 seconds safe interval, active only when tab is visible)
    loadSessions();
    var chatAdminPollTimer = null;

    function runChatAdminPoll() {
        if (document.visibilityState === 'visible') {
            loadSessions(true);
            if (activeSessionId) {
                loadMessages(activeSessionId, false);
            }
        }
    }

    chatAdminPollTimer = setInterval(runChatAdminPoll, 15000);

    document.addEventListener('visibilitychange', function() {
        if (document.visibilityState === 'visible') {
            runChatAdminPoll();
        }
    });
});

