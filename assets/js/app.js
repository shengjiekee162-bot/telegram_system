/**
 * Telegram Reminder Management System - Main JS
 */
$(document).ready(function() {
    // Auto-dismiss alerts after 5 seconds
    setTimeout(function() {
        $('.alert-dismissible').fadeOut('slow');
    }, 5000);

    // Auto-check due reminders every 60 seconds (for local XAMPP without cron)
    var processUrl = window.APP_PROCESS_URL;
    if (processUrl) {
        function processDueReminders() {
            $.post(processUrl, function(res) {
                if (res.processed > 0) {
                    console.log('Reminders sent:', res);
                    // Reload page to show updated status
                    location.reload();
                }
            }, 'json').fail(function() {
                console.log('Reminder check failed');
            });
        }

        // Check immediately when an authenticated page opens, then every minute.
        processDueReminders();
        setInterval(processDueReminders, 60000);
    }
});
