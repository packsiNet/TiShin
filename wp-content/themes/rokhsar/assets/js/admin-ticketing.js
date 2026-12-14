/**
 * Dakhl Theme - WP Admin Ticketing Desk Scripts
 */
jQuery(document).ready(function($) {
    const config = window.dakhl_admin_tk || {};
    const ajaxUrl = config.ajax_url || '/wp-admin/admin-ajax.php';
    const nonce   = config.nonce || '';

    let activeTicketId = parseInt(config.initial_ticket_id, 10) || 0;
    let lastMessageId  = 0;
    let currentStatusFilter = '';
    let currentDepFilter    = '';
    let currentPriFilter    = '';
    let searchTimeout       = null;

    const $ticketsContainer = $('#dakhl-tk-tickets-container');
    const $emptyScreen      = $('#dakhl-tk-empty-screen');
    const $activeDesk       = $('#dakhl-tk-active-desk');
    const $messagesStream   = $('#dakhl-tk-messages-stream');
    const $adminForm        = $('#dakhl-tk-admin-form');
    const $adminTextarea    = $('#dakhl-tk-admin-textarea');
    const $cannedSelect     = $('#dakhl-tk-canned-select');
    const $adminFileInput   = $('#dakhl-tk-admin-fileinput');
    const $adminChipsWrap   = $('#dakhl-tk-admin-chips');
    const $adminFileSummary = $('#dakhl-tk-admin-file-summary');
    const $refreshBtn       = $('#dakhl-tk-refresh-btn');
    const $totalCounter     = $('#dakhl-tk-total-counter');

    // Populate Canned Responses Select
    if (config.canned_responses && config.canned_responses.length) {
        config.canned_responses.forEach((cr, idx) => {
            $cannedSelect.append(`<option value="${idx}">${cr.title}</option>`);
        });
        $cannedSelect.on('change', function() {
            const idx = $(this).val();
            if (idx !== '') {
                const text = config.canned_responses[idx].text;
                $adminTextarea.val(text).focus();
            }
        });
    }

    // Toggle Mode: Customer Reply vs Internal Note
    $('input[name="admin_msg_mode"]').on('change', function() {
        const mode = $(this).val();
        $('.mode-label').removeClass('active');
        $(this).closest('.mode-label').addClass('active');

        if (mode === 'internal') {
            $adminTextarea.addClass('internal-mode').attr('placeholder', 'یادداشت محرمانه همکاران (فقط مدیران و پشتیبان‌ها مشاهده می‌کنند)...');
            $('#dakhl-tk-admin-submit-btn').css('background', 'linear-gradient(135deg, #f59e0b, #d97706)').html('<span>ثبت یادداشت داخلی</span>');
        } else {
            $adminTextarea.removeClass('internal-mode').attr('placeholder', 'پاسخ خود را اینجا بنویسید (Ctrl+Enter برای ارسال)...');
            $('#dakhl-tk-admin-submit-btn').css('background', 'linear-gradient(135deg, #0ea5e9, #0284c7)').html('<span>ارسال پیام</span> <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="22" y1="2" x2="11" y2="13"></line><polygon points="22 2 15 22 11 13 2 9 22 2"></polygon></svg>');
        }
    });

    // File input preview chips
    $adminFileInput.on('change', function() {
        $adminChipsWrap.empty();
        const files = this.files;
        if (!files || !files.length) {
            $adminFileSummary.text('');
            return;
        }

        $adminFileSummary.text(files.length + ' فایل پیوست شد');
        Array.from(files).forEach((f) => {
            $adminChipsWrap.append(`<div class="tk-file-chip"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21.44 11.05l-9.19 9.19a6 6 0 0 1-8.49-8.49l9.19-9.19a4 4 0 0 1 5.66 5.66l-9.2 9.19a2 2 0 0 1-2.83-2.83l8.49-8.48"/></svg><span>${f.name}</span></div>`);
        });
    });

    // Load Tickets List
    function loadTicketsList(page = 1) {
        $ticketsContainer.html('<div class="loading-placeholder">در حال بارگذاری...</div>');

        const search = $.trim($('#dakhl-tk-search-input').val());

        $.ajax({
            url: ajaxUrl,
            type: 'POST',
            data: {
                action: 'dakhl_admin_get_tickets',
                nonce: nonce,
                status: currentStatusFilter,
                department: currentDepFilter,
                priority: currentPriFilter,
                search: search,
                page: page
            },
            success: function(res) {
                if (res.success && res.data) {
                    renderTicketsList(res.data.tickets);
                    updateStatsBadges(res.data.stats, res.data.total);

                    if (activeTicketId) {
                        $(`.admin-tk-item[data-id="${activeTicketId}"]`).addClass('active');
                    }
                } else {
                    $ticketsContainer.html('<div class="loading-placeholder">خطا در دریافت لیست تیکت‌ها.</div>');
                }
            },
            error: function() {
                $ticketsContainer.html('<div class="loading-placeholder">خطا در برقراری ارتباط با سرور.</div>');
            }
        });
    }

    function renderTicketsList(tickets) {
        $ticketsContainer.empty();
        if (!tickets || !tickets.length) {
            $ticketsContainer.html('<div class="loading-placeholder" style="padding:40px 15px; text-align:center; color:#94a3b8; font-size:13px;">هنوز هیچ تیکتی ثبت نشده است.</div>');
            if (!activeTicketId) {
                $activeDesk.hide();
                $emptyScreen.show();
            }
            return;
        }

        tickets.forEach(tk => {
            const isUnread = tk.is_unread ? 'unread' : '';
            const isActive = (tk.id == activeTicketId) ? 'active' : '';

            const $item = $(`
                <div class="admin-tk-item ${isUnread} ${isActive}" data-id="${tk.id}">
                    <div class="top-line">
                        <span class="ticket-code">${tk.ticket_number}</span>
                        ${tk.status_html}
                    </div>
                    <h4 class="title">${tk.subject}</h4>
                    <div class="bottom-line">
                        <span class="meta-item"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg> ${tk.user_name}</span>
                        <span class="meta-item"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg> ${tk.time_ago}</span>
                    </div>
                </div>
            `);

            $item.on('click', function() {
                selectTicket(tk.id);
            });

            $ticketsContainer.append($item);
        });
    }

    function updateStatsBadges(stats, total) {
        if (!stats) return;
        $('#stat-all').text(stats.all || 0);
        $('#stat-awaiting').text(stats.awaiting || 0);
        $('#stat-answered').text(stats.answered || 0);
        $('#stat-closed').text(stats.closed || 0);

        if ($totalCounter.length) {
            $totalCounter.text((stats.awaiting || 0) + ' تیکت نیازمند پاسخ');
        }
    }

    // Select and load single ticket
    function selectTicket(ticketId) {
        ticketId = parseInt(ticketId, 10);
        if (!ticketId || ticketId <= 0 || isNaN(ticketId)) {
            activeTicketId = 0;
            $activeDesk.hide();
            $emptyScreen.show();
            return;
        }

        activeTicketId = ticketId;
        $('.admin-tk-item').removeClass('active');
        $(`.admin-tk-item[data-id="${ticketId}"]`).addClass('active').removeClass('unread');

        $emptyScreen.hide();
        $activeDesk.show();
        $messagesStream.html('<div class="loading-placeholder" style="text-align:center; padding:40px;">در حال بارگذاری پیام‌ها...</div>');

        $.ajax({
            url: ajaxUrl,
            type: 'POST',
            data: {
                action: 'dakhl_admin_get_ticket',
                nonce: nonce,
                ticket_id: ticketId
            },
            success: function(res) {
                if (res.success && res.data) {
                    renderActiveTicket(res.data);
                } else {
                    console.warn('Could not load ticket:', res);
                    $messagesStream.html('<div class="loading-placeholder" style="text-align:center; padding:40px; color:#ef4444;">خطا در دریافت اطلاعات تیکت.</div>');
                }
            },
            error: function() {
                $messagesStream.html('<div class="loading-placeholder" style="text-align:center; padding:40px; color:#ef4444;">خطا در برقراری ارتباط با سرور.</div>');
            }
        });
    }

    function renderActiveTicket(data) {
        const tk   = data.ticket;
        const cust = data.customer;
        const ord  = data.order;

        $('#dakhl-active-ticket-num').text(tk.ticket_number);
        $('#dakhl-active-ticket-status').html(data.status_badge);
        $('#dakhl-active-ticket-priority').html(data.priority_badge);
        $('#dakhl-active-ticket-dep').text(data.department_txt);
        $('#dakhl-active-ticket-subject').text(tk.subject);
        $('#dakhl-active-change-status').val(tk.status);

        // Customer Info
        $('#dakhl-active-cust-avatar').text((cust.name || 'U').charAt(0));
        $('#dakhl-active-cust-name').text(cust.name || 'کاربر');
        $('#dakhl-active-cust-link').attr('href', cust.user_link);
        $('#dakhl-active-cust-email').text(cust.email || 'بدون ایمیل');
        $('#dakhl-active-cust-phone').text(cust.phone || '');

        // Order Info
        if (ord) {
            $('#dakhl-active-order-chip').show();
            $('#dakhl-active-order-num').text('#' + ord.number);
            $('#dakhl-active-order-link').attr('href', ord.view_url);
            $('#dakhl-active-order-total').html(ord.total);
            $('#dakhl-active-order-status').text(ord.status);
        } else {
            $('#dakhl-active-order-chip').hide();
        }

        // Rating Chip
        if (tk.rating && parseInt(tk.rating, 10) > 0) {
            $('#dakhl-active-rating-chip').show();
            $('#dakhl-active-rating-stars').html('<span style="color:#f59e0b; font-weight:800;">★ ' + parseInt(tk.rating, 10) + ' از ۵</span>');
        } else {
            $('#dakhl-active-rating-chip').hide();
        }

        // Render Messages Stream
        $messagesStream.empty();
        lastMessageId = 0;
        if (data.messages && data.messages.length) {
            data.messages.forEach(msg => {
                $messagesStream.append(msg.html);
                if (msg.id > lastMessageId) {
                    lastMessageId = msg.id;
                }
            });
        }

        scrollMessagesToBottom();
    }

    function scrollMessagesToBottom(smooth = false) {
        if ($messagesStream.length) {
            $messagesStream.stop().animate({
                scrollTop: $messagesStream[0].scrollHeight
            }, smooth ? 300 : 0);
        }
    }

    // Ctrl+Enter shortcut in Admin Textarea
    $adminTextarea.on('keydown', function(e) {
        if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') {
            e.preventDefault();
            $adminForm.submit();
        }
    });

    // Submit Reply or Internal Note
    $adminForm.on('submit', function(e) {
        e.preventDefault();

        const message = $.trim($adminTextarea.val());
        if (!message) {
            alert('متن پیام نمی‌تواند خالی باشد.');
            return;
        }

        const isInternal = $('input[name="admin_msg_mode"]:checked').val() === 'internal' ? 1 : 0;
        const afterStatus = $('#dakhl-tk-admin-after-status').val();

        const formData = new FormData();
        formData.append('action', 'dakhl_admin_reply_ticket');
        formData.append('nonce', nonce);
        formData.append('ticket_id', activeTicketId);
        formData.append('message', message);
        formData.append('is_internal_note', isInternal);
        formData.append('status_action', afterStatus);

        if ($adminFileInput[0].files.length) {
            for (let i = 0; i < $adminFileInput[0].files.length; i++) {
                formData.append('attachments[]', $adminFileInput[0].files[i]);
            }
        }

        const $btn = $('#dakhl-tk-admin-submit-btn');
        $btn.prop('disabled', true);

        $.ajax({
            url: ajaxUrl,
            type: 'POST',
            data: formData,
            contentType: false,
            processData: false,
            success: function(res) {
                $btn.prop('disabled', false);
                if (res.success && res.data.html) {
                    $messagesStream.append(res.data.html);
                    if (res.data.message_id) {
                        lastMessageId = res.data.message_id;
                    }
                    if (res.data.status_html) {
                        $('#dakhl-active-ticket-status').html(res.data.status_html);
                        $('#dakhl-active-change-status').val(res.data.status);
                    }
                    $adminTextarea.val('');
                    $adminFileInput.val('');
                    $adminChipsWrap.empty();
                    $adminFileSummary.text('');
                    $cannedSelect.val('');
                    scrollMessagesToBottom(true);
                } else {
                    alert((res.data && res.data.message) ? res.data.message : 'خطا در ارسال پیام.');
                }
            },
            error: function() {
                $btn.prop('disabled', false);
                alert('خطا در برقراری ارتباط با سرور.');
            }
        });
    });

    // Quick Change Status
    $('#dakhl-active-change-status').on('change', function() {
        const newStatus = $(this).val();
        if (!activeTicketId) return;

        $.ajax({
            url: ajaxUrl,
            type: 'POST',
            data: {
                action: 'dakhl_admin_change_status',
                nonce: nonce,
                ticket_id: activeTicketId,
                status: newStatus
            },
            success: function(res) {
                if (res.success && res.data.status_html) {
                    $('#dakhl-active-ticket-status').html(res.data.status_html);
                    loadTicketsList();
                }
            }
        });
    });

    // Delete Ticket
    $('#dakhl-active-delete-btn').on('click', function(e) {
        e.preventDefault();
        if (!activeTicketId) return;

        if (!confirm('آیا از حذف کامل این تیکت و تمامی پیام‌های آن اطمینان دارید؟ این عمل غیرقابل بازگشت است.')) {
            return;
        }

        $.ajax({
            url: ajaxUrl,
            type: 'POST',
            data: {
                action: 'dakhl_admin_delete_ticket',
                nonce: nonce,
                ticket_id: activeTicketId
            },
            success: function(res) {
                if (res.success) {
                    activeTicketId = 0;
                    $activeDesk.hide();
                    $emptyScreen.show();
                    loadTicketsList();
                } else {
                    alert('خطا در حذف تیکت.');
                }
            }
        });
    });

    // Status Filter Tabs
    $('#dakhl-tk-status-tabs .tab-btn').on('click', function() {
        $('#dakhl-tk-status-tabs .tab-btn').removeClass('active');
        $(this).addClass('active');
        currentStatusFilter = $(this).data('status');
        loadTicketsList(1);
    });

    // Department Filter
    $('#dakhl-tk-dep-filter').on('change', function() {
        currentDepFilter = $(this).val();
        loadTicketsList(1);
    });

    // Priority Filter
    $('#dakhl-tk-pri-filter').on('change', function() {
        currentPriFilter = $(this).val();
        loadTicketsList(1);
    });

    // Search Input
    $('#dakhl-tk-search-input').on('input', function() {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(function() {
            loadTicketsList(1);
        }, 400);
    });

    // Refresh Button
    $refreshBtn.on('click', function() {
        loadTicketsList();
        if (activeTicketId > 0) {
            selectTicket(activeTicketId);
        }
    });

    // Periodic Polling
    setInterval(function() {
        $.ajax({
            url: ajaxUrl,
            type: 'POST',
            data: {
                action: 'dakhl_admin_poll_tickets',
                nonce: nonce,
                active_ticket_id: activeTicketId || 0,
                last_message_id: lastMessageId || 0
            },
            success: function(res) {
                if (res.success && res.data) {
                    updateStatsBadges(res.data.stats);
                    if (activeTicketId > 0 && res.data.new_html && res.data.new_html.trim().length) {
                        $messagesStream.append(res.data.new_html);
                        lastMessageId = res.data.last_message_id;
                        scrollMessagesToBottom(true);
                    }
                }
            }
        });
    }, 7000);

    // Initial Load
    loadTicketsList(1);
    if (activeTicketId > 0) {
        selectTicket(activeTicketId);
    } else {
        $activeDesk.hide();
        $emptyScreen.show();
    }
});
