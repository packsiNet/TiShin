/**
 * Dakhl Theme - Customer Ticketing Frontend Scripts
 */

// Global Modal Open / Close Helpers
window.dakhlOpenTicketModal = function() {
    var $modal = jQuery('#dakhl-tk-create-modal');
    if ($modal.length) {
        if ($modal.parent().is(':not(body)')) {
            jQuery('body').append($modal);
        }
        $modal.stop(true, true).css('display', 'flex').hide().fadeIn(150);
        jQuery('body').addClass('dakhl-tk-modal-open');
    }
};

window.dakhlCloseTicketModal = function() {
    var $modal = jQuery('#dakhl-tk-create-modal');
    if ($modal.length) {
        $modal.stop(true, true).fadeOut(150);
        jQuery('body').removeClass('dakhl-tk-modal-open');
    }
};

jQuery(document).ready(function($) {
    const data = window.dakhl_ticketing_data || {};
    const ajaxUrl = data.ajax_url || '/wp-admin/admin-ajax.php';
    const nonce   = data.nonce || '';
    const i18n    = data.i18n || {};

    // ==========================================
    // 1. Create New Ticket Modal Logic
    // ==========================================
    const $modal = $('#dakhl-tk-create-modal');
    const $createForm = $('#dakhl-tk-create-form');
    const $createFilesInput = $('#tk-create-files');
    const $createChipsWrap = $('#dakhl-tk-create-chips');
    const $dropZone = $('#dakhl-tk-drop-zone');

    // Move modal to body immediately so no parent overflow/transform traps it
    if ($modal.length && $modal.parent().is(':not(body)')) {
        $('body').append($modal);
    }

    // Auto-open modal if requested via URL action=new or #new-ticket
    if (window.location.search.indexOf('action=new') !== -1 || window.location.hash === '#new-ticket') {
        setTimeout(function() {
            window.dakhlOpenTicketModal();
        }, 120);
    }

    $(document).on('click', '#dakhl-tk-open-modal-btn, [data-open-ticket-modal]', function(e) {
        e.preventDefault();
        window.dakhlOpenTicketModal();
    });

    $(document).on('click', '#dakhl-tk-modal-close-btn, #dakhl-tk-modal-cancel-btn', function(e) {
        e.preventDefault();
        window.dakhlCloseTicketModal();
    });

    $(document).on('click', '#dakhl-tk-create-modal', function(e) {
        if ($(e.target).is('#dakhl-tk-create-modal')) {
            window.dakhlCloseTicketModal();
        }
    });

    $(document).on('keydown', function(e) {
        if (e.key === 'Escape' && $('#dakhl-tk-create-modal').is(':visible')) {
            window.dakhlCloseTicketModal();
        }
    });

    // Drag & Drop on Modal
    if ($dropZone.length) {
        $dropZone.on('dragover dragenter', function(e) {
            e.preventDefault();
            e.stopPropagation();
            $dropZone.addClass('dragover');
        });
        $dropZone.on('dragleave dragend drop', function(e) {
            e.preventDefault();
            e.stopPropagation();
            $dropZone.removeClass('dragover');
        });
        $dropZone.on('drop', function(e) {
            const files = e.originalEvent.dataTransfer.files;
            if (files.length) {
                $createFilesInput[0].files = files;
                renderFileChips(files, $createChipsWrap);
            }
        });
    }

    $createFilesInput.on('change', function() {
        renderFileChips(this.files, $createChipsWrap);
    });

    function renderFileChips(files, $container) {
        $container.empty();
        if (!files || !files.length) return;

        Array.from(files).forEach((file, idx) => {
            const sizeStr = (file.size > 1024 * 1024) 
                ? (file.size / (1024 * 1024)).toFixed(1) + ' MB'
                : (file.size / 1024).toFixed(0) + ' KB';
            
            const $chip = $(`
                <div class="tk-file-chip">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21.44 11.05l-9.19 9.19a6 6 0 0 1-8.49-8.49l9.19-9.19a4 4 0 0 1 5.66 5.66l-9.2 9.19a2 2 0 0 1-2.83-2.83l8.49-8.48"/></svg>
                    <span>${file.name} (${sizeStr})</span>
                </div>
            `);
            $container.append($chip);
        });
    }

    // Submit Create Ticket Form
    $createForm.on('submit', function(e) {
        e.preventDefault();

        const $submitBtn = $('#dakhl-tk-create-submit-btn');
        const origText = $submitBtn.html();

        const formData = new FormData(this);
        formData.append('action', 'dakhl_ticket_create');
        formData.append('nonce', nonce);

        $submitBtn.prop('disabled', true).html('<span>' + (i18n.sending || 'در حال ارسال...') + '</span>');

        $.ajax({
            url: ajaxUrl,
            type: 'POST',
            data: formData,
            contentType: false,
            processData: false,
            success: function(res) {
                if (res.success && res.data.redirect) {
                    window.location.href = res.data.redirect;
                } else {
                    alert((res.data && res.data.message) ? res.data.message : 'خطایی رخ داد.');
                    $submitBtn.prop('disabled', false).html(origText);
                }
            },
            error: function() {
                alert(i18n.upload_failed || 'خطا در برقراری ارتباط با سرور.');
                $submitBtn.prop('disabled', false).html(origText);
            }
        });
    });

    // ==========================================
    // 2. Chat Conversation View Logic
    // ==========================================
    const $chatScreen = $('.dakhl-tk-chat-screen');
    if ($chatScreen.length) {
        const ticketId = $chatScreen.data('ticket-id');
        const $stream = $('#dakhl-tk-user-messages-stream');
        const $replyForm = $('#dakhl-tk-user-reply-form');
        const $replyTextarea = $('#dakhl-tk-user-reply-textarea');
        const $replyFilesInput = $('#dakhl-tk-user-files');
        const $replyChipsWrap = $('#dakhl-tk-user-chips');
        const $fileSummary = $('#dakhl-tk-user-file-summary');
        const $lastMsgInput = $('#dakhl-tk-last-msg-id');
        const $closeTicketBtn = $('#dakhl-tk-user-close-btn');

        // Scroll to bottom helper
        function scrollToBottom(smooth = false) {
            if ($stream.length) {
                $stream.stop().animate({
                    scrollTop: $stream[0].scrollHeight
                }, smooth ? 300 : 0);
            }
        }
        scrollToBottom(false);

        // Ctrl + Enter shortcut
        $replyTextarea.on('keydown', function(e) {
            if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') {
                e.preventDefault();
                $replyForm.submit();
            }
        });

        // File chips for reply
        $replyFilesInput.on('change', function() {
            renderFileChips(this.files, $replyChipsWrap);
            if (this.files.length) {
                $fileSummary.text(this.files.length + ' فایل انتخاب شد');
            } else {
                $fileSummary.text('');
            }
        });

        // Send Reply
        $replyForm.on('submit', function(e) {
            e.preventDefault();

            const message = $.trim($replyTextarea.val());
            if (!message) {
                alert(i18n.empty_msg || 'لطفاً متن پیام را وارد کنید.');
                return;
            }

            const $sendBtn = $('#dakhl-tk-user-reply-btn');
            const origHtml = $sendBtn.html();

            const formData = new FormData(this);
            formData.append('action', 'dakhl_ticket_reply');
            formData.append('nonce', nonce);

            $sendBtn.prop('disabled', true).html('<span>' + (i18n.sending || 'در حال ارسال...') + '</span>');

            $.ajax({
                url: ajaxUrl,
                type: 'POST',
                data: formData,
                contentType: false,
                processData: false,
                success: function(res) {
                    $sendBtn.prop('disabled', false).html(origHtml);
                    if (res.success && res.data.html) {
                        $stream.append(res.data.html);
                        if (res.data.message_id) {
                            $lastMsgInput.val(res.data.message_id);
                        }
                        if (res.data.status_html) {
                            $('#dakhl-tk-active-status-badge').html(res.data.status_html);
                        }
                        $replyTextarea.val('');
                        $replyFilesInput.val('');
                        $replyChipsWrap.empty();
                        $fileSummary.text('');
                        scrollToBottom(true);
                    } else {
                        alert((res.data && res.data.message) ? res.data.message : 'خطا در ارسال پیام.');
                    }
                },
                error: function() {
                    $sendBtn.prop('disabled', false).html(origHtml);
                    alert('خطا در برقراری ارتباط با سرور.');
                }
            });
        });

        // Polling for live messages
        let pollTimer = setInterval(function() {
            const lastId = parseInt($lastMsgInput.val(), 10) || 0;
            $.ajax({
                url: ajaxUrl,
                type: 'POST',
                data: {
                    action: 'dakhl_ticket_poll',
                    nonce: nonce,
                    ticket_id: ticketId,
                    last_message_id: lastId
                },
                success: function(res) {
                    if (res.success && res.data) {
                        if (res.data.html && res.data.html.trim().length) {
                            $stream.append(res.data.html);
                            $lastMsgInput.val(res.data.last_message_id);
                            scrollToBottom(true);
                        }
                        if (res.data.status_html) {
                            $('#dakhl-tk-active-status-badge').html(res.data.status_html);
                        }
                        if (res.data.status === 'closed') {
                            $('#dakhl-tk-user-composer').slideUp(200);
                            $('#dakhl-tk-rating-widget').slideDown(200);
                            $closeTicketBtn.fadeOut(200);
                        }
                    }
                }
            });
        }, 6000);

        // Close ticket action
        $closeTicketBtn.on('click', function(e) {
            e.preventDefault();
            if (!confirm(i18n.confirm_close || 'آیا از بستن این تیکت اطمینان دارید؟')) {
                return;
            }

            const $btn = $(this);
            $btn.prop('disabled', true);

            $.ajax({
                url: ajaxUrl,
                type: 'POST',
                data: {
                    action: 'dakhl_ticket_close',
                    nonce: nonce,
                    ticket_id: ticketId
                },
                success: function(res) {
                    if (res.success) {
                        $btn.fadeOut(200);
                        if (res.data.status_html) {
                            $('#dakhl-tk-active-status-badge').html(res.data.status_html);
                        }
                        $('#dakhl-tk-user-composer').slideUp(200);
                        $('#dakhl-tk-rating-widget').slideDown(200);
                    } else {
                        alert(res.data.message || 'خطا در بستن تیکت.');
                        $btn.prop('disabled', false);
                    }
                }
            });
        });

        // Star Rating Widget
        let selectedStars = 5;
        $('#dakhl-tk-star-rating .star').on('click', function() {
            selectedStars = parseInt($(this).data('val'), 10);
            $('#dakhl-tk-star-rating .star').removeClass('selected');
            $('#dakhl-tk-star-rating .star').each(function() {
                if (parseInt($(this).data('val'), 10) <= selectedStars) {
                    $(this).addClass('selected');
                }
            });
        });

        $('#dakhl-tk-submit-rate-btn').on('click', function(e) {
            e.preventDefault();
            const comment = $.trim($('#dakhl-tk-rating-comment').val());
            const $btn = $(this);
            $btn.prop('disabled', true).text('در حال ثبت...');

            $.ajax({
                url: ajaxUrl,
                type: 'POST',
                data: {
                    action: 'dakhl_ticket_rate',
                    nonce: nonce,
                    ticket_id: ticketId,
                    rating: selectedStars,
                    comment: comment
                },
                success: function(res) {
                    if (res.success) {
                        $('#dakhl-tk-rating-widget').html(`
                            <div class="rating-done">
                                <span class="icon">⭐</span>
                                <span>${i18n.rate_success || 'با تشکر! امتیاز شما با موفقیت ثبت شد.'}</span>
                            </div>
                        `);
                    } else {
                        alert(res.data.message || 'خطا در ثبت امتیاز.');
                        $btn.prop('disabled', false).text('ثبت امتیاز');
                    }
                }
            });
        });
    }
});
