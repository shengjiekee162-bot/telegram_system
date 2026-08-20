/**
 * Unified Reminders Hub - all management on one page
 */
(function($) {
    const API_USERS = window.HUB_CONFIG.apiUsers;
    const API_REMINDERS = window.HUB_CONFIG.apiReminders;
    const API_TELEGRAM = window.HUB_CONFIG.apiTelegram;

    let cachedChats = [];

    function loadTokenStatus() {
        $.post(API_TELEGRAM, { action: 'token_status' }, function(res) {
            if (res.configured) {
                $('#botTokenStatus').removeClass('text-danger').addClass('text-success')
                    .text('Token configured' + (res.bot ? ' for ' + res.bot : '') + '. Enter a new token only to replace it.');
            } else {
                $('#botTokenStatus').removeClass('text-success').addClass('text-danger')
                    .text('No Bot Token configured. Paste a token and click Save & Test.');
            }
        }, 'json');
    }

    $('#btnSaveBotToken').on('click', function() {
        const token = $('#telegramBotToken').val().trim();
        const $btn = $(this);
        if (!token) {
            $('#botTokenStatus').removeClass('text-success').addClass('text-danger')
                .text('Please enter a Bot Token.');
            return;
        }

        $btn.prop('disabled', true).text('Testing...');
        $.post(API_TELEGRAM, { action: 'save_token', token: token }, function(res) {
            $btn.prop('disabled', false).html('<i class="bi bi-shield-check"></i> Save & Test');
            if (!res.success) {
                $('#botTokenStatus').removeClass('text-success').addClass('text-danger')
                    .text(res.message || 'Token test failed.');
                return;
            }
            $('#telegramBotToken').val('');
            $('#botTokenStatus').removeClass('text-danger').addClass('text-success')
                .text(res.message + (res.bot ? ' Bot: ' + res.bot : ''));
            $('#btnFetchChats').trigger('click');
        }, 'json').fail(function(xhr) {
            $btn.prop('disabled', false).html('<i class="bi bi-shield-check"></i> Save & Test');
            const message = xhr.responseJSON && xhr.responseJSON.message
                ? xhr.responseJSON.message : 'Unable to save Bot Token.';
            $('#botTokenStatus').removeClass('text-success').addClass('text-danger').text(message);
        });
    });

    if ($('#telegramBotToken').length) {
        loadTokenStatus();
    }

    // ---- Fetch chats from Telegram Bot ----
    function fetchBotChats($btn, onDone) {
        const origHtml = $btn.html();
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm"></span>');

        $.post(API_TELEGRAM, { action: 'fetch_chats' }, function(res) {
            $btn.prop('disabled', false).html(origHtml);
            if (!res.success) {
                alert(res.message || 'Failed to fetch from bot');
                return;
            }
            cachedChats = res.data || [];
            if (onDone) onDone(res);
        }, 'json').fail(function() {
            $btn.prop('disabled', false).html(origHtml);
            alert('Failed to connect to Telegram API');
        });
    }

    function fillChatSelect($select, chats) {
        $select.empty();
        if (!chats.length) {
            $select.append('<option value="">No users found — ask them to /start your bot first</option>');
            return;
        }
        $select.append('<option value="">— Select a user —</option>');
        chats.forEach(function(c) {
            const label = c.name + ' (' + c.chat_id + ')' + (c.username ? ' @' + c.username : '') + (c.imported ? ' [added]' : '');
            $select.append('<option value="' + c.chat_id + '" data-name="' + $('<div>').text(c.name).html() + '" data-imported="' + (c.imported ? '1' : '0') + '">' + label + '</option>');
        });
    }

    function renderDetectedUsers(chats, botName) {
        const $panel = $('#detectedUsersPanel');
        const $list = $('#detectedUsersList');
        const newChats = chats.filter(function(c) { return !c.imported; });

        if (!chats.length) {
            $panel.removeClass('d-none');
            $list.html('<span class="text-muted small">No users found. Ask them to send /start to ' + (botName || 'your bot') + ' first.</span>');
            return;
        }
        if (!newChats.length) {
            $panel.removeClass('d-none');
            $list.html('<span class="text-muted small">All detected users are already added.</span>');
            return;
        }

        $panel.removeClass('d-none');
        $list.empty();
        newChats.forEach(function(c) {
            const $btn = $('<button type="button" class="btn btn-sm btn-outline-success btn-import-chat">' +
                '<i class="bi bi-person-plus me-1"></i>' + $('<div>').text(c.name).html() +
                ' <code>' + c.chat_id + '</code></button>');
            $btn.data('chat', c);
            $list.append($btn);
        });
    }

    // ---- User Modal ----
    function resetUserForm() {
        $('#userId').val('');
        $('#userName').val('');
        $('#userChatId').val('').prop('readonly', false);
        $('#userModalTitle').text('Add Telegram User');
        $('#userFormError, #userFetchInfo').addClass('d-none');
        $('#botChatSelect').html('<option value="">— Click "Fetch" first —</option>');
        $('.bot-fetch-section').show();
    }

    $('#btnNewUser, #quickAddUser').on('click', function() {
        resetUserForm();
        loadTokenStatus();
        // Auto-fetch when opening add user modal
        setTimeout(function() { $('#btnFetchChats').trigger('click'); }, 300);
    });

    $('#btnFetchChats').on('click', function() {
        const $btn = $(this);
        fetchBotChats($btn, function(res) {
            fillChatSelect($('#botChatSelect'), res.data);
            if (res.bot) {
                $('#userFetchInfo').removeClass('d-none').html(
                    '<i class="bi bi-robot me-1"></i>Bot: <strong>' + res.bot + '</strong> — ' +
                    res.data.length + ' user(s) detected.'
                );
            }
        });
    });

    $('#botChatSelect').on('change', function() {
        const $opt = $(this).find(':selected');
        const chatId = $(this).val();
        if (!chatId) return;
        $('#userChatId').val(chatId);
        $('#userName').val($opt.data('name') || '');
    });

    $('#btnFetchAllChats').on('click', function() {
        fetchBotChats($(this), function(res) {
            renderDetectedUsers(res.data, res.bot);
        });
    });

    $(document).on('click', '.btn-import-chat', function() {
        const c = $(this).data('chat');
        const $btn = $(this);
        $btn.prop('disabled', true);
        $.post(API_TELEGRAM, {
            action: 'import_chat',
            chat_id: c.chat_id,
            name: c.name
        }, function(res) {
            if (res.success) {
                location.reload();
            } else {
                alert(res.message || 'Import failed');
                $btn.prop('disabled', false);
            }
        }, 'json');
    });

    $('.btn-edit-user').on('click', function() {
        const id = $(this).data('id');
        resetUserForm();
        $('#userModalTitle').text('Edit Telegram User');
        $('.bot-fetch-section').hide();
        $('#userChatId').prop('readonly', false);
        $.post(API_USERS, { action: 'get', id: id }, function(res) {
            if (res.success) {
                $('#userId').val(res.data.id);
                $('#userName').val(res.data.name);
                $('#userChatId').val(res.data.chat_id);
                new bootstrap.Modal('#userModal').show();
            }
        }, 'json');
    });

    $('#btnSaveUser').on('click', function() {
        const id = $('#userId').val();
        const name = $('#userName').val().trim();
        const chatId = $('#userChatId').val().trim();
        const $error = $('#userFormError');

        $error.addClass('d-none').text('');
        if (!name || !chatId) {
            $error.removeClass('d-none').text('Name and Telegram Chat ID are required.');
            return;
        }
        if (!/^-?\d+$/.test(chatId)) {
            $error.removeClass('d-none').text('Telegram Chat ID must contain numbers only (groups may start with -).');
            return;
        }

        const data = {
            action: id ? 'update' : 'create',
            name: name,
            chat_id: chatId
        };
        if (id) data.id = id;

        $.post(API_USERS, data, function(res) {
            if (res.success) {
                location.reload();
            } else {
                $error.removeClass('d-none').text(res.message || 'Save failed');
            }
        }, 'json').fail(function(xhr) {
            const message = xhr.responseJSON && xhr.responseJSON.message
                ? xhr.responseJSON.message
                : 'Unable to save user. Please try again.';
            $error.removeClass('d-none').text(message);
        });
    });

    $('#userForm').on('submit', function(event) {
        event.preventDefault();
        $('#btnSaveUser').trigger('click');
    });

    $('.btn-delete-user').on('click', function() {
        const id = $(this).data('id');
        const name = $(this).data('name');
        if (confirm('Delete user "' + name + '"?')) {
            $.post(API_USERS, { action: 'delete', id: id }, function(res) {
                if (res.success) location.reload();
                else alert(res.message || 'Delete failed');
            }, 'json');
        }
    });

    // ---- Reminder Messages ----
    function addMessageField(text, container) {
        const $c = container || $('#modalMessageContainer');
        const count = $c.find('.message-item').length + 1;
        const html = `
            <div class="message-item mb-2">
                <div class="d-flex gap-2 align-items-start">
                    <span class="badge bg-primary mt-2">${count}</span>
                    <textarea class="form-control form-control-sm modal-message" rows="2" placeholder="Message ${count}..." required>${text || ''}</textarea>
                    <button type="button" class="btn btn-outline-danger btn-sm btn-remove-modal-msg"><i class="bi bi-trash"></i></button>
                </div>
            </div>`;
        $c.append(html);
        updateMessageNumbers($c);
    }

    function updateMessageNumbers($c) {
        $c.find('.message-item').each(function(i) {
            $(this).find('.badge').text(i + 1);
        });
        const items = $c.find('.message-item');
        items.find('.btn-remove-modal-msg').prop('disabled', items.length <= 1);
    }

    const reminderTemplates = {
        appointment: {
            zh: { title: '预约提醒', messages: [
                '📅 预约提醒\n\n您好！温馨提醒您已安排以下预约，请预留时间准时出席。',
                '📌 预约详情\n日期：[填写日期]\n时间：[填写时间]\n地点：[填写地点]\n服务／事项：[填写预约事项]',
                '✅ 如您能够出席，请回复“确认”。\n如需更改时间或取消预约，请尽早联系我们。\n\n谢谢！'
            ]},
            en: { title: 'Appointment Reminder', messages: [
                '📅 APPOINTMENT REMINDER\n\nHello! This is a friendly reminder about your upcoming appointment. Please reserve enough time and arrive promptly.',
                '📌 APPOINTMENT DETAILS\nDate: [Enter date]\nTime: [Enter time]\nLocation: [Enter location]\nService / Purpose: [Enter details]',
                '✅ Please reply “CONFIRM” if you are able to attend.\nIf you need to reschedule or cancel, kindly contact us as soon as possible.\n\nThank you!'
            ]}
        },
        payment: {
            zh: { title: '付款提醒', messages: [
                '💳 付款提醒\n\n您好！这是关于尚待处理款项的温馨提醒。',
                '🧾 付款详情\n账单／参考编号：[填写编号]\n应付金额：RM [填写金额]\n截止日期：[填写日期]\n付款方式：[填写付款方式]',
                '✅ 完成付款后，请把付款凭证发送给我们以便核对。\n如您已经付款，请忽略此信息。谢谢！'
            ]},
            en: { title: 'Payment Reminder', messages: [
                '💳 PAYMENT REMINDER\n\nHello! This is a friendly reminder regarding an outstanding payment.',
                '🧾 PAYMENT DETAILS\nInvoice / Reference: [Enter reference]\nAmount Due: RM [Enter amount]\nDue Date: [Enter date]\nPayment Method: [Enter payment method]',
                '✅ After payment, please send us the payment receipt for verification.\nIf you have already paid, kindly disregard this message. Thank you!'
            ]}
        },
        event: {
            zh: { title: '活动通知', messages: [
                '📢 活动通知\n\n您好！诚邀您参加以下活动，期待您的到来。',
                '🎯 活动详情\n活动名称：[填写活动名称]\n日期：[填写日期]\n时间：[填写时间]\n地点：[填写地点]\n负责人：[填写姓名与联络方式]',
                '🔔 请提前抵达并回复“参加”确认出席。\n如有任何疑问，欢迎联系我们。谢谢！'
            ]},
            en: { title: 'Event Notification', messages: [
                '📢 EVENT NOTIFICATION\n\nHello! You are warmly invited to the following event. We look forward to seeing you.',
                '🎯 EVENT DETAILS\nEvent: [Enter event name]\nDate: [Enter date]\nTime: [Enter time]\nLocation: [Enter location]\nContact Person: [Enter name and contact]',
                '🔔 Please arrive early and reply “ATTENDING” to confirm your attendance.\nIf you have any questions, feel free to contact us. Thank you!'
            ]}
        },
        followup: {
            zh: { title: '跟进提醒', messages: [
                '👋 事项跟进提醒\n\n您好！我们想跟进之前与您联系的事项。',
                '📝 跟进详情\n事项：[填写事项]\n参考编号：[填写编号]\n需要完成：[填写所需行动]\n截止日期：[填写日期]',
                '✅ 完成后请回复此信息通知我们。\n如需协助或更多时间，请尽快联系我们。谢谢！'
            ]},
            en: { title: 'Follow-up Reminder', messages: [
                '👋 FOLLOW-UP REMINDER\n\nHello! We are following up regarding a matter previously discussed with you.',
                '📝 FOLLOW-UP DETAILS\nSubject: [Enter subject]\nReference: [Enter reference]\nRequired Action: [Enter required action]\nDue Date: [Enter date]',
                '✅ Please reply to this message once completed.\nIf you need assistance or additional time, kindly contact us as soon as possible. Thank you!'
            ]}
        }
    };

    $('#reminderTemplate').on('change', function() {
        const templateGroup = reminderTemplates[$(this).val()];
        if (!templateGroup) return;
        const language = window.getAppLanguage ? window.getAppLanguage() : 'en';
        const template = templateGroup[language] || templateGroup.en;

        $('#remTitle').val(template.title);
        $('#modalMessageContainer').empty();
        template.messages.forEach(function(message) {
            addMessageField(message);
        });
    });

    document.addEventListener('appLanguageChanged', function() {
        if (!$('#reminderId').val() && $('#reminderTemplate').val()) {
            $('#reminderTemplate').trigger('change');
        }
    });

    $('#modalAddMessage').on('click', function() {
        addMessageField('');
    });

    $(document).on('click', '.btn-remove-modal-msg', function() {
        const $c = $('#modalMessageContainer');
        if ($c.find('.message-item').length <= 1) return;
        $(this).closest('.message-item').remove();
        updateMessageNumbers($c);
    });

    $('#modalSelectAll').on('click', function() {
        $('.modal-recipient').prop('checked', true);
    });
    $('#modalDeselectAll').on('click', function() {
        $('.modal-recipient').prop('checked', false);
    });

    function resetReminderForm() {
        $('#reminderId').val('');
        $('#remTitle').val('');
        $('#remScheduled').val('');
        $('#reminderModalTitle').text('New Reminder');
        $('#reminderTemplate').val('');
        $('#reminderTemplateSection').show();
        $('#reminderFormError').addClass('d-none');
        $('#modalMessageContainer').empty();
        addMessageField('');
        $('.modal-recipient').prop('checked', false);
    }

    $('#btnNewReminder').on('click', resetReminderForm);

    $('#btnSaveReminder').on('click', function() {
        const id = $('#reminderId').val();
        const messages = [];
        $('.modal-message').each(function() {
            const v = $(this).val().trim();
            if (v) messages.push(v);
        });
        const recipients = [];
        $('.modal-recipient:checked').each(function() {
            recipients.push($(this).val());
        });

        const data = {
            action: id ? 'update' : 'create',
            title: $('#remTitle').val(),
            scheduled_time: $('#remScheduled').val(),
            messages: messages,
            recipients: recipients
        };
        if (id) data.id = id;

        $.post(API_REMINDERS, data, function(res) {
            if (res.success) {
                location.reload();
            } else {
                $('#reminderFormError').removeClass('d-none').text(res.message || 'Save failed');
            }
        }, 'json').fail(function(xhr, status, error) {
            let message = 'Unable to save reminder.';
            const response = (xhr.responseText || '').trim();
            if (response.toUpperCase().startsWith('BAD CPANEL')) {
                message = 'cPanel security blocked this request. The message may contain content rejected by ModSecurity.';
            } else if (xhr.responseJSON && xhr.responseJSON.message) {
                message = xhr.responseJSON.message;
            } else if (status === 'parsererror') {
                message = 'The server returned an invalid response instead of JSON. Please check cPanel error logs or ModSecurity.';
            } else if (error) {
                message += ' ' + error;
            }
            $('#reminderFormError').removeClass('d-none').text(message);
        });
    });

    $('.btn-edit-reminder').on('click', function() {
        const id = $(this).data('id');
        resetReminderForm();
        $('#reminderModalTitle').text('Edit Reminder');
        $('#reminderTemplateSection').hide();
        $('#reminderId').val(id);

        $.post(API_REMINDERS, { action: 'get', id: id }, function(res) {
            if (!res.success) return alert(res.message);
            const d = res.data;
            $('#remTitle').val(d.reminder.title);
            const dt = d.reminder.scheduled_time.replace(' ', 'T').substring(0, 16);
            $('#remScheduled').val(dt);

            $('#modalMessageContainer').empty();
            if (d.messages.length) {
                d.messages.forEach(function(m) { addMessageField(m.message_text); });
            } else {
                addMessageField('');
            }

            $('.modal-recipient').prop('checked', false);
            d.recipients.forEach(function(r) {
                $('.modal-recipient[value="' + r.chat_id + '"]').prop('checked', true);
            });

            new bootstrap.Modal('#reminderModal').show();
        }, 'json');
    });

    $('.btn-view-reminder').on('click', function() {
        const id = $(this).data('id');
        const $body = $('#viewModalBody');
        $body.html('<div class="text-center py-4"><div class="spinner-border text-primary"></div></div>');
        new bootstrap.Modal('#viewModal').show();

        $.post(API_REMINDERS, { action: 'get', id: id }, function(res) {
            if (!res.success) {
                $body.html('<div class="alert alert-danger">' + (res.message || 'Load failed') + '</div>');
                return;
            }
            const d = res.data;
            const r = d.reminder;
            let html = `
                <div class="row g-3 mb-3">
                    <div class="col-md-6"><strong>Status:</strong> <span class="badge bg-secondary">${r.status}</span></div>
                    <div class="col-md-6"><strong>Scheduled:</strong> ${r.scheduled_time}</div>
                </div>
                <h6>Messages</h6><ol class="mb-3">${d.messages.map(m => '<li>' + $('<div>').text(m.message_text).html() + '</li>').join('')}</ol>
                <h6>Recipients</h6><ul class="mb-3">${d.recipients.map(rec => '<li>' + (rec.name || 'Unknown') + ' <code>' + rec.chat_id + '</code></li>').join('')}</ul>`;

            if (d.logs.length) {
                html += '<h6>Delivery Logs</h6><div class="table-responsive"><table class="table table-sm"><thead><tr><th>Chat ID</th><th>Status</th><th>Time</th><th>Error</th></tr></thead><tbody>';
                d.logs.forEach(function(log) {
                    html += '<tr><td><code>' + log.chat_id + '</code></td><td><span class="badge ' + (log.status === 'sent' ? 'bg-success' : 'bg-danger') + '">' + log.status + '</span></td><td><small>' + log.sent_time + '</small></td><td><small class="text-danger">' + (log.error_message || '-') + '</small></td></tr>';
                });
                html += '</tbody></table></div>';
            }
            $('#viewModalTitle').text(r.title);
            $body.html(html);
        }, 'json');
    });

    $('.btn-delete-reminder').on('click', function() {
        const id = $(this).data('id');
        const title = $(this).data('title');
        if (confirm('Delete reminder "' + title + '"?')) {
            $.post(API_REMINDERS, { action: 'delete', id: id }, function(res) {
                if (res.success) location.reload();
                else alert(res.message || 'Delete failed');
            }, 'json');
        }
    });

    // Init one message field if modal opened from empty state
    if ($('#modalMessageContainer').children().length === 0) {
        addMessageField('');
    }

})(jQuery);
