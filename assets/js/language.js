(function() {
    const translations = {
        'Dashboard': '仪表板', 'Management': '管理中心', 'Logout': '登出',
        'Reminder Management': '提醒管理', 'Reminders': '提醒事项',
        'Telegram Users': 'Telegram 用户', 'Message Logs': '发送记录',
        'New Reminder': '新增提醒', 'Add User': '添加用户', 'Add Telegram User': '添加 Telegram 用户',
        'Telegram Bot Settings': 'Telegram 机器人设置', 'Bot Token from BotFather': 'BotFather 机器人 Token',
        'Save & Test': '保存并测试', 'Fetch from Bot': '从机器人获取',
        'Message Template': '信息模板', 'Title': '标题', 'Scheduled Date & Time': '预定日期与时间',
        'Messages': '信息内容', 'Recipients': '收件人', 'Save Reminder': '保存提醒',
        'Save User': '保存用户', 'Cancel': '取消', 'Select from Bot': '从机器人选择',
        'Fetch': '获取', 'Name': '名称', 'Search': '搜索', 'All': '全选', 'None': '清除',
        'Add': '添加', 'Actions': '操作', 'Status': '状态', 'Created': '建立时间',
        'Sent': '发送时间', 'Error': '错误', 'Pending': '待发送', 'Failed': '失败',
        'Appointment Reminder / 预约提醒': '预约提醒 / Appointment Reminder',
        'Payment Reminder / 付款提醒': '付款提醒 / Payment Reminder',
        'Event Notification / 活动通知': '活动通知 / Event Notification',
        'Follow-up Reminder / 跟进提醒': '跟进提醒 / Follow-up Reminder',
        '— Start with a blank message —': '— 使用空白信息开始 —'
    };
    const reverse = Object.fromEntries(Object.entries(translations).map(([en, zh]) => [zh, en]));
    const placeholders = {
        'Paste token here, for example 123456789:AA...': '在这里粘贴 Token，例如 123456789:AA...',
        'Search by name or chat ID...': '按名称或 Chat ID 搜索...',
        'Select from bot or enter the numeric Chat ID': '从机器人选择或输入数字 Chat ID'
    };
    let language = localStorage.getItem('telegram_ui_language') || 'en';
    let translating = false;
    window.getAppLanguage = function() { return language; };

    function applyLanguage(root) {
        if (translating) return;
        translating = true;
        const walker = document.createTreeWalker(root || document.body, NodeFilter.SHOW_TEXT);
        const nodes = [];
        while (walker.nextNode()) nodes.push(walker.currentNode);
        const map = language === 'zh' ? translations : reverse;
        nodes.forEach(function(node) {
            const original = node.nodeValue;
            const text = original.trim();
            if (map[text]) node.nodeValue = original.replace(text, map[text]);
        });
        document.querySelectorAll('[placeholder]').forEach(function(element) {
            const current = element.getAttribute('placeholder');
            if (language === 'zh' && placeholders[current]) element.setAttribute('placeholder', placeholders[current]);
            if (language === 'en') {
                const original = Object.keys(placeholders).find(key => placeholders[key] === current);
                if (original) element.setAttribute('placeholder', original);
            }
        });
        document.documentElement.lang = language === 'zh' ? 'zh-Hans' : 'en';
        const label = document.getElementById('languageToggleLabel');
        if (label) label.textContent = language === 'zh' ? 'English' : '华文';
        translating = false;
    }

    document.addEventListener('DOMContentLoaded', function() {
        applyLanguage(document.body);
        const button = document.getElementById('languageToggle');
        if (button) button.addEventListener('click', function() {
            language = language === 'en' ? 'zh' : 'en';
            localStorage.setItem('telegram_ui_language', language);
            applyLanguage(document.body);
            document.dispatchEvent(new CustomEvent('appLanguageChanged', { detail: { language: language } }));
        });
        new MutationObserver(function(mutations) {
            if (translating) return;
            mutations.forEach(function(mutation) {
                mutation.addedNodes.forEach(function(node) {
                    if (node.nodeType === Node.ELEMENT_NODE) applyLanguage(node);
                });
            });
        }).observe(document.body, { childList: true, subtree: true });
    });
})();
