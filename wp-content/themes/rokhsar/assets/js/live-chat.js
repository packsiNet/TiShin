(function() {
    document.addEventListener('DOMContentLoaded', function() {
        const wrapper = document.getElementById('dakhl-live-chat-wrapper');
        const toggleBtn = document.getElementById('dakhl-chat-toggle');
        const closeBtn = document.getElementById('dakhl-chat-close');
        const chatWindow = document.getElementById('dakhl-chat-window');
        const preformContainer = document.getElementById('dakhl-chat-preform');
        const preformForm = document.getElementById('dakhl-preform-form');
        const preNameInput = document.getElementById('dakhl-pre-name');
        const prePhoneInput = document.getElementById('dakhl-pre-phone');
        const chatForm = document.getElementById('dakhl-chat-form');
        const chatInput = document.getElementById('dakhl-chat-input');
        const chatFooter = document.getElementById('dakhl-chat-footer');
        const micBtn = document.getElementById('dakhl-chat-mic-btn');
        const voiceBar = document.getElementById('dakhl-chat-voice-bar');
        const voiceCancelBtn = document.getElementById('dakhl-chat-voice-cancel');
        const voiceSendBtn = document.getElementById('dakhl-chat-voice-send');
        const voiceTimer = document.getElementById('dakhl-voice-timer');
        const messagesContainer = document.getElementById('dakhl-chat-messages');
        const badge = document.querySelector('.dakhl-chat-unread-badge');
        const tooltip = document.getElementById('dakhl-chat-tooltip');
        const tooltipClose = document.getElementById('dakhl-chat-tooltip-close');

        if (!toggleBtn || !chatWindow) return;

        let sessionToken = localStorage.getItem('dakhl_chat_token');
        if (!sessionToken) {
            sessionToken = 'session_' + Math.random().toString(36).substr(2, 9) + Date.now();
            localStorage.setItem('dakhl_chat_token', sessionToken);
        }

        let userName = localStorage.getItem('dakhl_chat_user_name') || (window.dakhl_chat && dakhl_chat.is_logged_in ? dakhl_chat.current_user_name : '');
        let userPhone = localStorage.getItem('dakhl_chat_user_phone') || (window.dakhl_chat && dakhl_chat.is_logged_in ? dakhl_chat.current_user_phone : '');

        let lastMsgId = 0;
        let unreadCount = 0;
        let pollInterval = null;
        let isPolling = false;
        let activeAudio = null;

        // Populate preform inputs if available
        if (preNameInput && userName) preNameInput.value = userName;
        if (prePhoneInput && userPhone) prePhoneInput.value = userPhone;

        function checkPreformState() {
            if (!preformContainer) return;
            if (!userName || !userPhone) {
                preformContainer.style.display = 'flex';
                if (messagesContainer) messagesContainer.style.display = 'none';
                if (chatFooter) chatFooter.style.display = 'none';
            } else {
                preformContainer.style.display = 'none';
                if (messagesContainer) messagesContainer.style.display = 'flex';
                if (chatFooter) chatFooter.style.display = 'block';
            }
        }

        // Pre-chat form submission
        if (preformForm) {
            preformForm.addEventListener('submit', function(e) {
                e.preventDefault();
                const name = preNameInput.value.trim();
                const phone = prePhoneInput.value.trim();

                if (!name) {
                    alert('لطفاً نام و نام خانوادگی خود را وارد نمایید.');
                    preNameInput.focus();
                    return;
                }
                if (!phone || phone.length < 8) {
                    alert('لطفاً شماره همراه معتبر وارد نمایید.');
                    prePhoneInput.focus();
                    return;
                }

                userName = name;
                userPhone = phone;
                localStorage.setItem('dakhl_chat_user_name', userName);
                localStorage.setItem('dakhl_chat_user_phone', userPhone);

                const formData = new URLSearchParams();
                formData.append('action', 'dakhl_chat_register_lead');
                formData.append('nonce', dakhl_chat.nonce);
                formData.append('session_token', sessionToken);
                formData.append('user_name', userName);
                formData.append('user_phone', userPhone);

                fetch(dakhl_chat.ajax_url, {
                    method: 'POST',
                    body: formData
                }).catch(err => console.error(err));

                checkPreformState();
                scrollToBottom();
                startPolling();
            });
        }

        // Tooltip click to open
        if (tooltip) {
            tooltip.addEventListener('click', function(e) {
                if (e.target === tooltipClose || (tooltipClose && tooltipClose.contains(e.target))) {
                    tooltip.style.display = 'none';
                    return;
                }
                openChat();
            });
            if (tooltipClose) {
                tooltipClose.addEventListener('click', function(e) {
                    e.stopPropagation();
                    tooltip.style.display = 'none';
                });
            }
        }

        /* High-performance capsule collapse on scroll */
        let isClosing = false;
        let isTicking = false;
        let isCollapsed = false;

        function updatePillState() {
            if (!toggleBtn || toggleBtn.classList.contains('is-icon-only')) return;
            if (chatWindow && !chatWindow.classList.contains('dakhl-hidden')) return;

            const scrollY = window.pageYOffset || document.documentElement.scrollTop || 0;
            const shouldCollapse = (scrollY > 50);

            if (shouldCollapse !== isCollapsed) {
                isCollapsed = shouldCollapse;
                if (isCollapsed) {
                    toggleBtn.classList.add('is-collapsed');
                } else {
                    toggleBtn.classList.remove('is-collapsed');
                }
            }
        }

        window.addEventListener('scroll', function() {
            if (!isTicking) {
                window.requestAnimationFrame(function() {
                    updatePillState();
                    isTicking = false;
                });
                isTicking = true;
            }
        }, { passive: true });

        updatePillState();

        function openChat() {
            if (isClosing) return;
            if (wrapper) wrapper.classList.add('is-open');
            document.body.classList.add('dakhl-chat-open');
            toggleBtn.classList.add('active');
            toggleBtn.classList.remove('is-collapsed');
            chatWindow.classList.remove('dakhl-hidden');
            if (tooltip) tooltip.style.display = 'none';

            checkPreformState();

            // Notice: Auto-focus removed as requested so modal doesn't force focus on text input

            if (badge) {
                badge.style.display = 'none';
                unreadCount = 0;
                badge.textContent = '0';
            }
            scrollToBottom();
            startPolling();
        }

        function closeChat() {
            if (isClosing) return;
            isClosing = true;

            chatWindow.classList.add('dakhl-hidden');
            toggleBtn.classList.remove('active');
            stopPolling();
            stopVoiceRecording(true);

            setTimeout(function() {
                if (wrapper) wrapper.classList.remove('is-open');
                document.body.classList.remove('dakhl-chat-open');
                updatePillState();
                isClosing = false;
            }, 300);
        }

        // Prevent clicks inside chat window from bubbling up to document
        chatWindow.addEventListener('click', function(e) {
            e.stopPropagation();
        });

        // Toggle chat window
        toggleBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            if (chatWindow.classList.contains('dakhl-hidden')) {
                openChat();
            } else {
                closeChat();
            }
        });

        closeBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            closeChat();
        });

        // Close on Escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && chatWindow && !chatWindow.classList.contains('dakhl-hidden')) {
                closeChat();
            }
        });

        // Close on outside click (desktop and mobile)
        document.addEventListener('click', function(e) {
            if (chatWindow && !chatWindow.classList.contains('dakhl-hidden')) {
                if (!e.target || !e.target.isConnected) return;
                if (wrapper && wrapper.contains(e.target)) return;
                if (typeof e.composedPath === 'function' && e.composedPath().includes(wrapper)) return;
                closeChat();
            }
        });

        // Send Text Message
        chatForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const text = chatInput.value.trim();
            if (!text) return;

            const tempMsgEl = appendMessage(text, 'user', null, true, 'text');
            chatInput.value = '';

            const formData = new URLSearchParams();
            formData.append('action', 'dakhl_chat_send');
            formData.append('nonce', dakhl_chat.nonce);
            formData.append('session_token', sessionToken);
            formData.append('message', text);
            formData.append('user_name', userName);
            formData.append('user_phone', userPhone);

            fetch(dakhl_chat.ajax_url, {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(res => {
                if (res.success && res.data) {
                    tempMsgEl.classList.remove('dakhl-msg-pending');
                    tempMsgEl.style.opacity = '1';
                    tempMsgEl.dataset.id = res.data.id;
                    lastMsgId = Math.max(lastMsgId, parseInt(res.data.id));
                }
            })
            .catch(err => console.error(err));
        });

        /* ====================================================
           VOICE RECORDING & PLAYBACK (MediaRecorder API)
        ==================================================== */
        let mediaRecorder = null;
        let audioChunks = [];
        let recordInterval = null;
        let recordSeconds = 0;
        let audioStream = null;

        function formatDuration(sec) {
            const m = Math.floor(sec / 60);
            const s = Math.floor(sec % 60);
            return (m < 10 ? '0' : '') + m + ':' + (s < 10 ? '0' : '') + s;
        }

        if (micBtn) {
            micBtn.addEventListener('click', function() {
                if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                    alert('قابلیت ضبط صدا در این مرورگر یا محیط پشتیبانی نمی‌شود.');
                    return;
                }

                navigator.mediaDevices.getUserMedia({ audio: true })
                    .then(function(stream) {
                        audioStream = stream;
                        audioChunks = [];
                        recordSeconds = 0;

                        let mimeType = 'audio/webm';
                        if (MediaRecorder.isTypeSupported('audio/webm;codecs=opus')) {
                            mimeType = 'audio/webm;codecs=opus';
                        } else if (MediaRecorder.isTypeSupported('audio/ogg;codecs=opus')) {
                            mimeType = 'audio/ogg;codecs=opus';
                        } else if (MediaRecorder.isTypeSupported('audio/mp4')) {
                            mimeType = 'audio/mp4';
                        }

                        try {
                            mediaRecorder = new MediaRecorder(stream, { mimeType: mimeType });
                        } catch(e) {
                            mediaRecorder = new MediaRecorder(stream);
                        }

                        mediaRecorder.ondataavailable = function(e) {
                            if (e.data && e.data.size > 0) {
                                audioChunks.push(e.data);
                            }
                        };

                        mediaRecorder.start(250);

                        // Show recording bar
                        chatForm.style.display = 'none';
                        voiceBar.style.display = 'flex';
                        voiceTimer.textContent = '00:00';

                        recordInterval = setInterval(function() {
                            recordSeconds++;
                            voiceTimer.textContent = formatDuration(recordSeconds);
                            // Max 5 minutes
                            if (recordSeconds >= 300) {
                                sendVoiceRecording();
                            }
                        }, 1000);
                    })
                    .catch(function(err) {
                        console.error('Mic access error:', err);
                        alert('دسترسی به میکروفون داده نشد یا میکروفون در دسترس نیست.');
                    });
            });
        }

        function stopVoiceRecording(discard = false) {
            if (recordInterval) {
                clearInterval(recordInterval);
                recordInterval = null;
            }
            if (mediaRecorder && mediaRecorder.state !== 'inactive') {
                if (discard) {
                    mediaRecorder.onstop = null;
                }
                mediaRecorder.stop();
            }
            if (audioStream) {
                audioStream.getTracks().forEach(track => track.stop());
                audioStream = null;
            }
            if (voiceBar) voiceBar.style.display = 'none';
            if (chatForm) chatForm.style.display = 'flex';
        }

        if (voiceCancelBtn) {
            voiceCancelBtn.addEventListener('click', function() {
                stopVoiceRecording(true);
            });
        }

        function sendVoiceRecording() {
            if (!mediaRecorder) return;
            const finalDuration = Math.max(1, recordSeconds);

            if (recordInterval) {
                clearInterval(recordInterval);
                recordInterval = null;
            }

            mediaRecorder.onstop = function() {
                if (audioChunks.length === 0) return;
                const mime = mediaRecorder.mimeType || 'audio/webm';
                const audioBlob = new Blob(audioChunks, { type: mime });
                audioChunks = [];

                if (audioStream) {
                    audioStream.getTracks().forEach(track => track.stop());
                    audioStream = null;
                }

                voiceBar.style.display = 'none';
                chatForm.style.display = 'flex';

                const localUrl = URL.createObjectURL(audioBlob);
                const tempMsgEl = appendMessage('🎤 پیام صوتی', 'user', null, true, 'voice', localUrl, finalDuration);

                // Upload
                const formData = new FormData();
                formData.append('action', 'dakhl_chat_send_voice');
                formData.append('nonce', dakhl_chat.nonce);
                formData.append('session_token', sessionToken);
                formData.append('duration', finalDuration);
                formData.append('user_name', userName);
                formData.append('user_phone', userPhone);
                formData.append('voice_file', audioBlob, 'voice_' + Date.now() + '.webm');

                fetch(dakhl_chat.ajax_url, {
                    method: 'POST',
                    body: formData
                })
                .then(res => res.json())
                .then(res => {
                    if (res.success && res.data) {
                        tempMsgEl.classList.remove('dakhl-msg-pending');
                        tempMsgEl.style.opacity = '1';
                        tempMsgEl.dataset.id = res.data.id;
                        lastMsgId = Math.max(lastMsgId, parseInt(res.data.id));

                        // Replace local blob URL with server URL on audio element
                        const audioEl = tempMsgEl.querySelector('audio');
                        if (audioEl && res.data.attachment_url) {
                            audioEl.src = res.data.attachment_url;
                        }
                    } else {
                        tempMsgEl.style.opacity = '0.5';
                        alert(res.data && res.data.message ? res.data.message : 'خطا در ارسال ویس.');
                    }
                })
                .catch(err => {
                    console.error(err);
                    tempMsgEl.style.opacity = '0.5';
                });
            };

            mediaRecorder.stop();
        }

        if (voiceSendBtn) {
            voiceSendBtn.addEventListener('click', function() {
                sendVoiceRecording();
            });
        }

        /* Append Message to Chat Container */
        function appendMessage(text, sender, id = null, isPending = false, messageType = 'text', attachmentUrl = null, duration = 0) {
            const msgDiv = document.createElement('div');
            msgDiv.className = 'dakhl-chat-message ' + (sender === 'admin' ? 'dakhl-msg-admin' : 'dakhl-msg-user');
            
            if (isPending) {
                msgDiv.classList.add('dakhl-msg-pending');
                msgDiv.style.opacity = '0.7';
            }
            if (messageType === 'voice') {
                msgDiv.classList.add('dakhl-msg-voice');
            }
            if (id) {
                msgDiv.dataset.id = id;
            }
            
            const contentDiv = document.createElement('div');
            contentDiv.className = 'dakhl-msg-content';

            if (messageType === 'voice' && attachmentUrl) {
                // Build modern voice audio player
                const player = document.createElement('div');
                player.className = 'dakhl-voice-player';

                const audio = new Audio(attachmentUrl);
                audio.preload = 'metadata';

                const playBtn = document.createElement('button');
                playBtn.type = 'button';
                playBtn.className = 'dakhl-voice-play-btn';
                playBtn.innerHTML = '<svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><polygon points="5 3 19 12 5 21 5 3"></polygon></svg>';

                const progressWrap = document.createElement('div');
                progressWrap.className = 'dakhl-voice-progress-wrap';

                const slider = document.createElement('input');
                slider.type = 'range';
                slider.className = 'dakhl-voice-slider';
                slider.min = '0';
                slider.max = '100';
                slider.value = '0';

                const timeLabel = document.createElement('div');
                timeLabel.className = 'dakhl-voice-time-label';
                timeLabel.innerHTML = `<span>00:00</span><span>${formatDuration(duration || 0)}</span>`;

                audio.addEventListener('loadedmetadata', function() {
                    if (audio.duration && !isNaN(audio.duration) && audio.duration !== Infinity) {
                        timeLabel.children[1].textContent = formatDuration(audio.duration);
                    }
                });

                audio.addEventListener('timeupdate', function() {
                    if (audio.duration) {
                        const progress = (audio.currentTime / audio.duration) * 100;
                        slider.value = progress;
                        timeLabel.children[0].textContent = formatDuration(audio.currentTime);
                    }
                });

                slider.addEventListener('click', function(e) {
                    e.stopPropagation();
                });

                slider.addEventListener('input', function(e) {
                    e.stopPropagation();
                    if (audio.duration) {
                        audio.currentTime = (slider.value / 100) * audio.duration;
                    }
                });

                audio.addEventListener('ended', function() {
                    playBtn.innerHTML = '<svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><polygon points="5 3 19 12 5 21 5 3"></polygon></svg>';
                    slider.value = 0;
                    timeLabel.children[0].textContent = '00:00';
                });

                playBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    if (audio.paused) {
                        if (activeAudio && activeAudio !== audio) {
                            activeAudio.pause();
                        }
                        activeAudio = audio;
                        audio.play();
                        playBtn.innerHTML = '<svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><rect x="6" y="4" width="4" height="16"></rect><rect x="14" y="4" width="4" height="16"></rect></svg>';
                    } else {
                        audio.pause();
                        playBtn.innerHTML = '<svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><polygon points="5 3 19 12 5 21 5 3"></polygon></svg>';
                    }
                });

                player.addEventListener('click', function(e) {
                    e.stopPropagation();
                });

                progressWrap.appendChild(slider);
                progressWrap.appendChild(timeLabel);
                player.appendChild(playBtn);
                player.appendChild(progressWrap);
                player.appendChild(audio);
                contentDiv.appendChild(player);
            } else {
                contentDiv.textContent = text;
            }
            
            msgDiv.appendChild(contentDiv);
            messagesContainer.appendChild(msgDiv);
            scrollToBottom();
            return msgDiv;
        }

        function scrollToBottom() {
            if (messagesContainer) {
                messagesContainer.scrollTop = messagesContainer.scrollHeight;
            }
        }

        function pollMessages() {
            if (isPolling) return;
            isPolling = true;

            const formData = new URLSearchParams();
            formData.append('action', 'dakhl_chat_poll');
            formData.append('nonce', dakhl_chat.nonce);
            formData.append('session_token', sessionToken);
            formData.append('last_id', lastMsgId);

            fetch(dakhl_chat.ajax_url, {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(res => {
                if (res.success && Array.isArray(res.data) && res.data.length > 0) {
                    res.data.forEach(msg => {
                        if (messagesContainer.querySelector(`[data-id="${msg.id}"]`)) return;

                        if (msg.sender_type === 'user') {
                            const pending = messagesContainer.querySelector('.dakhl-msg-pending');
                            if (pending) {
                                pending.classList.remove('dakhl-msg-pending');
                                pending.style.opacity = '1';
                                pending.dataset.id = msg.id;
                            } else {
                                appendMessage(msg.message, msg.sender_type, msg.id, false, msg.message_type, msg.attachment_url, msg.duration);
                            }
                        } else {
                            appendMessage(msg.message, msg.sender_type, msg.id, false, msg.message_type, msg.attachment_url, msg.duration);
                        }
                        
                        lastMsgId = Math.max(lastMsgId, parseInt(msg.id));
                    });
                    
                    // Show badge if chat is closed
                    if (chatWindow.classList.contains('dakhl-hidden') && badge) {
                        unreadCount += res.data.length;
                        badge.textContent = unreadCount;
                        badge.style.display = 'flex';
                    }
                }
            })
            .catch(err => {})
            .finally(() => {
                isPolling = false;
            });
        }

        function startPolling() {
            if (!pollInterval) {
                pollMessages();
                pollInterval = setInterval(function() {
                    if (document.visibilityState === 'visible' && chatWindow && !chatWindow.classList.contains('dakhl-hidden')) {
                        pollMessages();
                    }
                }, 15000);
            }
        }

        function stopPolling() {
            if (pollInterval) {
                clearInterval(pollInterval);
                pollInterval = null;
            }
        }

        // Pause/resume when tab visibility changes
        document.addEventListener('visibilitychange', function() {
            if (document.visibilityState === 'visible' && chatWindow && !chatWindow.classList.contains('dakhl-hidden')) {
                pollMessages();
            }
        });

        // Check unread messages on load ONLY if user has an existing active chat session
        setTimeout(function() {
            if (sessionToken && localStorage.getItem('dakhl_chat_user_name')) {
                if (typeof window.requestIdleCallback === 'function') {
                    window.requestIdleCallback(pollMessages);
                } else {
                    pollMessages();
                }
            }
        }, 5000);
    });
})();


