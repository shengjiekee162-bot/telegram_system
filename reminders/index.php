<?php
$pageTitle = 'Management';
require_once __DIR__ . '/../admin/includes/header.php';

$db = Database::getConnection();
$tab = sanitize($_GET['tab'] ?? 'reminders');
if (!in_array($tab, ['reminders', 'users', 'logs'], true)) {
    $tab = 'reminders';
}

$search = sanitize($_GET['search'] ?? '');
$filter = sanitize($_GET['filter'] ?? '');

// Reminders data
$remSql = 'SELECT r.*, COUNT(DISTINCT rr.chat_id) as recipient_count, COUNT(DISTINCT rm.id) as message_count
           FROM reminders r
           LEFT JOIN reminder_recipients rr ON r.id = rr.reminder_id
           LEFT JOIN reminder_messages rm ON r.id = rm.reminder_id WHERE 1=1';
$remParams = [];
if ($search && $tab === 'reminders') {
    $remSql .= ' AND (r.title LIKE :search OR r.id IN (SELECT reminder_id FROM reminder_recipients WHERE chat_id LIKE :search2)
                OR r.id IN (SELECT reminder_id FROM reminder_messages WHERE message_text LIKE :search3))';
    $remParams[':search'] = '%' . $search . '%';
    $remParams[':search2'] = '%' . $search . '%';
    $remParams[':search3'] = '%' . $search . '%';
}
if ($tab === 'reminders') {
    switch ($filter) {
        case 'today': $remSql .= ' AND DATE(r.scheduled_time) = CURDATE()'; break;
        case 'pending': $remSql .= " AND r.status = 'pending'"; break;
        case 'sent': $remSql .= " AND r.status = 'sent'"; break;
        case 'failed': $remSql .= " AND r.status IN ('failed', 'partial')"; break;
        case 'past7': $remSql .= ' AND r.scheduled_time >= DATE_SUB(NOW(), INTERVAL 7 DAY)'; break;
    }
}
$remSql .= ' GROUP BY r.id ORDER BY r.scheduled_time DESC';
$remStmt = $db->prepare($remSql);
$remStmt->execute($remParams);
$reminders = $remStmt->fetchAll();

// Users data
$userSql = 'SELECT u.*, COUNT(DISTINCT rr.reminder_id) as reminder_count FROM users u
            LEFT JOIN reminder_recipients rr ON u.chat_id = rr.chat_id';
$userParams = [];
if ($search && $tab === 'users') {
    $userSql .= ' WHERE u.name LIKE :search OR u.chat_id LIKE :search2';
    $userParams[':search'] = '%' . $search . '%';
    $userParams[':search2'] = '%' . $search . '%';
}
$userSql .= ' GROUP BY u.id ORDER BY u.created_at DESC';
$userStmt = $db->prepare($userSql);
$userStmt->execute($userParams);
$users = $userStmt->fetchAll();

// All users for recipient picker
$allUsers = $db->query('SELECT id, name, chat_id FROM users ORDER BY name ASC')->fetchAll();

// Logs data
$logSql = 'SELECT ml.*, r.title as reminder_title FROM message_logs ml
           JOIN reminders r ON ml.reminder_id = r.id WHERE 1=1';
$logParams = [];
if ($search && $tab === 'logs') {
    $logSql .= ' AND (r.title LIKE :search OR ml.chat_id LIKE :search2 OR ml.message_text LIKE :search3)';
    $logParams[':search'] = '%' . $search . '%';
    $logParams[':search2'] = '%' . $search . '%';
    $logParams[':search3'] = '%' . $search . '%';
}
if ($tab === 'logs') {
    switch ($filter) {
        case 'sent': $logSql .= " AND ml.status = 'sent'"; break;
        case 'failed': $logSql .= " AND ml.status = 'failed'"; break;
        case 'today': $logSql .= ' AND DATE(ml.sent_time) = CURDATE()'; break;
        case 'past7': $logSql .= ' AND ml.sent_time >= DATE_SUB(NOW(), INTERVAL 7 DAY)'; break;
    }
}
$logSql .= ' ORDER BY ml.sent_time DESC LIMIT 200';
$logStmt = $db->prepare($logSql);
$logStmt->execute($logParams);
$logs = $logStmt->fetchAll();

$baseIndex = baseUrl('reminders/index.php');
$apiUsers = baseUrl('api/users.php');
$apiReminders = baseUrl('api/reminders.php');
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2"><i class="bi bi-bell me-2"></i>Reminder Management</h1>
    <div class="btn-group">
        <?php if ($tab === 'reminders'): ?>
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#reminderModal" id="btnNewReminder">
            <i class="bi bi-plus-circle me-1"></i> New Reminder
        </button>
        <?php elseif ($tab === 'users'): ?>
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#userModal" id="btnNewUser">
            <i class="bi bi-person-plus me-1"></i> Add User
        </button>
        <?php endif; ?>
    </div>
</div>

<ul class="nav nav-tabs mb-4">
    <li class="nav-item">
        <a class="nav-link <?= $tab === 'reminders' ? 'active' : '' ?>" href="<?= $baseIndex ?>?tab=reminders">
            <i class="bi bi-alarm me-1"></i> Reminders
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= $tab === 'users' ? 'active' : '' ?>" href="<?= $baseIndex ?>?tab=users">
            <i class="bi bi-people me-1"></i> Telegram Users
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= $tab === 'logs' ? 'active' : '' ?>" href="<?= $baseIndex ?>?tab=logs">
            <i class="bi bi-journal-text me-1"></i> Message Logs
        </a>
    </li>
</ul>

<?php if ($tab === 'reminders'): ?>
<!-- REMINDERS TAB -->
<div class="card shadow-sm">
    <div class="card-header bg-white">
        <form method="GET" class="row g-2 align-items-end">
            <input type="hidden" name="tab" value="reminders">
            <div class="col-md-5">
                <label class="form-label small">Search</label>
                <input type="text" class="form-control" name="search" placeholder="Title, chat ID, message..."
                       value="<?= e($search) ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label small">Filter</label>
                <select name="filter" class="form-select">
                    <option value="">All Reminders</option>
                    <option value="today" <?= $filter === 'today' ? 'selected' : '' ?>>Today</option>
                    <option value="pending" <?= $filter === 'pending' ? 'selected' : '' ?>>Pending</option>
                    <option value="sent" <?= $filter === 'sent' ? 'selected' : '' ?>>Sent</option>
                    <option value="failed" <?= $filter === 'failed' ? 'selected' : '' ?>>Failed / Partial</option>
                    <option value="past7" <?= $filter === 'past7' ? 'selected' : '' ?>>Past 7 Days</option>
                </select>
            </div>
            <div class="col-md-3">
                <button class="btn btn-primary w-100" type="submit"><i class="bi bi-funnel me-1"></i> Apply</button>
            </div>
        </form>
    </div>
    <div class="card-body p-0">
        <?php if (empty($reminders)): ?>
        <div class="text-center text-muted py-5">
            <i class="bi bi-alarm" style="font-size: 3rem;"></i>
            <p class="mt-2 mb-3">No reminders found.</p>
            <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#reminderModal">
                <i class="bi bi-plus-circle me-1"></i> Create First Reminder
            </button>
        </div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>#</th><th>Title</th><th>Scheduled</th><th>Msgs</th><th>Users</th><th>Status</th><th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($reminders as $rem): ?>
                    <tr>
                        <td><?= $rem['id'] ?></td>
                        <td><?= e($rem['title']) ?></td>
                        <td><small><?= formatDateTime($rem['scheduled_time']) ?></small></td>
                        <td><span class="badge bg-secondary"><?= $rem['message_count'] ?></span></td>
                        <td><span class="badge bg-info"><?= $rem['recipient_count'] ?></span></td>
                        <td><span class="badge <?= statusBadgeClass($rem['status']) ?>"><?= statusLabel($rem['status']) ?></span></td>
                        <td>
                            <button class="btn btn-sm btn-outline-info btn-view-reminder" data-id="<?= $rem['id'] ?>" title="View"><i class="bi bi-eye"></i></button>
                            <?php if ($rem['status'] === 'pending'): ?>
                            <button class="btn btn-sm btn-outline-primary btn-edit-reminder" data-id="<?= $rem['id'] ?>" title="Edit"><i class="bi bi-pencil"></i></button>
                            <?php endif; ?>
                            <button class="btn btn-sm btn-outline-danger btn-delete-reminder" data-id="<?= $rem['id'] ?>" data-title="<?= e($rem['title']) ?>" title="Delete"><i class="bi bi-trash"></i></button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php elseif ($tab === 'users'): ?>
<!-- USERS TAB -->
<div class="card shadow-sm mb-3">
    <div class="card-header bg-white">
        <strong><i class="bi bi-robot me-1"></i> Telegram Bot Settings</strong>
    </div>
    <div class="card-body">
        <label class="form-label" for="telegramBotToken">Bot Token from BotFather</label>
        <div class="input-group">
            <input type="password" class="form-control" id="telegramBotToken"
                   autocomplete="new-password" placeholder="Paste token here, for example 123456789:AA...">
            <button type="button" class="btn btn-success" id="btnSaveBotToken">
                <i class="bi bi-shield-check"></i> Save &amp; Test
            </button>
        </div>
        <div id="botTokenStatus" class="form-text mt-2">Checking Bot Token configuration...</div>
    </div>
</div>

<div class="alert alert-light border mb-3">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div class="small">
            <i class="bi bi-info-circle me-1"></i>
            Users who send <code>/start</code> to your bot will appear here automatically.
        </div>
        <button type="button" class="btn btn-sm btn-outline-primary" id="btnFetchAllChats">
            <i class="bi bi-arrow-repeat me-1"></i> Fetch from Bot
        </button>
    </div>
    <div id="detectedUsersPanel" class="mt-3 d-none">
        <h6 class="small text-muted mb-2">Detected from Bot — click Import to add:</h6>
        <div id="detectedUsersList" class="d-flex flex-wrap gap-2"></div>
    </div>
</div>
<div class="card shadow-sm">
    <div class="card-header bg-white">
        <form method="GET" class="row g-2 align-items-end">
            <input type="hidden" name="tab" value="users">
            <div class="col-md-8">
                <input type="text" class="form-control" name="search" placeholder="Search by name or chat ID..."
                       value="<?= e($search) ?>">
            </div>
            <div class="col-md-4">
                <button class="btn btn-primary w-100" type="submit"><i class="bi bi-search me-1"></i> Search</button>
            </div>
        </form>
    </div>
    <div class="card-body p-0">
        <?php if (empty($users)): ?>
        <div class="text-center text-muted py-5">
            <i class="bi bi-people" style="font-size: 3rem;"></i>
            <p class="mt-2 mb-3">No users yet. Add a Telegram user to get started.</p>
            <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#userModal">
                <i class="bi bi-person-plus me-1"></i> Add User
            </button>
        </div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr><th>#</th><th>Name</th><th>Chat ID</th><th>Reminders</th><th>Created</th><th>Actions</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $i => $user): ?>
                    <tr>
                        <td><?= $i + 1 ?></td>
                        <td><?= e($user['name']) ?></td>
                        <td><code><?= e($user['chat_id']) ?></code></td>
                        <td><span class="badge bg-info"><?= $user['reminder_count'] ?></span></td>
                        <td><small><?= formatDateTime($user['created_at']) ?></small></td>
                        <td>
                            <button class="btn btn-sm btn-outline-primary btn-edit-user" data-id="<?= $user['id'] ?>" title="Edit"><i class="bi bi-pencil"></i></button>
                            <button class="btn btn-sm btn-outline-danger btn-delete-user" data-id="<?= $user['id'] ?>" data-name="<?= e($user['name']) ?>" title="Delete"><i class="bi bi-trash"></i></button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php else: ?>
<!-- LOGS TAB -->
<div class="card shadow-sm">
    <div class="card-header bg-white">
        <form method="GET" class="row g-2 align-items-end">
            <input type="hidden" name="tab" value="logs">
            <div class="col-md-5">
                <input type="text" class="form-control" name="search" placeholder="Reminder, chat ID, message..."
                       value="<?= e($search) ?>">
            </div>
            <div class="col-md-4">
                <select name="filter" class="form-select">
                    <option value="">All Logs</option>
                    <option value="today" <?= $filter === 'today' ? 'selected' : '' ?>>Today</option>
                    <option value="sent" <?= $filter === 'sent' ? 'selected' : '' ?>>Sent</option>
                    <option value="failed" <?= $filter === 'failed' ? 'selected' : '' ?>>Failed</option>
                    <option value="past7" <?= $filter === 'past7' ? 'selected' : '' ?>>Past 7 Days</option>
                </select>
            </div>
            <div class="col-md-3">
                <button class="btn btn-primary w-100" type="submit"><i class="bi bi-funnel me-1"></i> Apply</button>
            </div>
        </form>
    </div>
    <div class="card-body p-0">
        <?php if (empty($logs)): ?>
        <div class="text-center text-muted py-5">No message logs found.</div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr><th>#</th><th>Reminder</th><th>Chat ID</th><th>Message</th><th>Status</th><th>Sent</th><th>Error</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($logs as $log): ?>
                    <tr>
                        <td><?= $log['id'] ?></td>
                        <td><?= e($log['reminder_title']) ?></td>
                        <td><code><?= e($log['chat_id']) ?></code></td>
                        <td><small><?= e(truncateText($log['message_text'], 40)) ?></small></td>
                        <td><span class="badge <?= $log['status'] === 'sent' ? 'bg-success' : 'bg-danger' ?>"><?= ucfirst($log['status']) ?></span></td>
                        <td><small><?= formatDateTime($log['sent_time']) ?></small></td>
                        <td><small class="text-danger"><?= e($log['error_message'] ?? '-') ?></small></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<!-- User Modal -->
<div class="modal fade" id="userModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="userModalTitle">Add Telegram User</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="userFormError" class="alert alert-danger d-none"></div>
                <div id="userFetchInfo" class="alert alert-info d-none small"></div>

                <div class="mb-3 bot-fetch-section">
                    <label class="form-label">Select from Bot <span class="text-muted">(auto-detect chat ID)</span></label>
                    <div class="input-group mb-2">
                        <select class="form-select" id="botChatSelect">
                            <option value="">— Click "Fetch from Bot" first —</option>
                        </select>
                        <button type="button" class="btn btn-outline-primary" id="btnFetchChats">
                            <i class="bi bi-arrow-repeat"></i> Fetch
                        </button>
                    </div>
                    <div class="form-text">
                        User must send <code>/start</code> to your bot first, then click <strong>Fetch</strong>.
                    </div>
                </div>

                <hr class="my-3">
                <form id="userForm">
                    <input type="hidden" id="userId" name="id" value="">
                    <div class="mb-3">
                        <label class="form-label">Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="userName" name="name" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Telegram Chat ID <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="userChatId" name="chat_id" required inputmode="numeric" placeholder="Select from bot or enter the numeric Chat ID">
                        <div class="form-text">You can enter the numeric Chat ID manually if Fetch does not detect the user.</div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="btnSaveUser">Save User</button>
            </div>
        </div>
    </div>
</div>

<!-- Reminder Modal -->
<div class="modal fade" id="reminderModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="reminderModalTitle">New Reminder</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="reminderFormError" class="alert alert-danger d-none"></div>
                <form id="reminderForm">
                    <input type="hidden" id="reminderId" value="">
                    <div class="row g-3">
                        <div class="col-12" id="reminderTemplateSection">
                            <label class="form-label"><i class="bi bi-layout-text-window-reverse text-primary me-1"></i>Message Template</label>
                            <select class="form-select" id="reminderTemplate">
                                <option value="">— Start with a blank message —</option>
                                <option value="appointment">Appointment Reminder / 预约提醒</option>
                                <option value="payment">Payment Reminder / 付款提醒</option>
                                <option value="event">Event Notification / 活动通知</option>
                                <option value="followup">Follow-up Reminder / 跟进提醒</option>
                            </select>
                            <div class="form-text">选择后会自动填入完整内容，你可以再修改日期、地点、金额和联络资料。</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label"><i class="bi bi-card-heading text-primary me-1"></i>Title <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-pencil-square"></i></span>
                                <input type="text" class="form-control" id="remTitle" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label"><i class="bi bi-calendar2-week text-primary me-1"></i>Scheduled Date &amp; Time <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-clock-history"></i></span>
                                <input type="datetime-local" class="form-control" id="remScheduled" required>
                            </div>
                        </div>
                        <div class="col-md-7">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <label class="form-label mb-0"><i class="bi bi-chat-left-text text-primary me-1"></i>Messages <span class="text-danger">*</span></label>
                                <button type="button" class="btn btn-sm btn-outline-primary" id="modalAddMessage"><i class="bi bi-plus"></i> Add</button>
                            </div>
                            <div id="modalMessageContainer"></div>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label"><i class="bi bi-people text-primary me-1"></i>Recipients <span class="text-danger">*</span></label>
                            <div class="mb-2">
                                <button type="button" class="btn btn-sm btn-outline-secondary" id="modalSelectAll">All</button>
                                <button type="button" class="btn btn-sm btn-outline-secondary" id="modalDeselectAll">None</button>
                                <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#userModal" id="quickAddUser">+ User</button>
                            </div>
                            <div id="recipientList" class="border rounded p-2" style="max-height:200px;overflow-y:auto">
                                <?php if (empty($allUsers)): ?>
                                <p class="text-muted small mb-0">No users. Click "+ User" to add one.</p>
                                <?php else: ?>
                                <?php foreach ($allUsers as $u): ?>
                                <div class="form-check">
                                    <input class="form-check-input modal-recipient" type="checkbox" value="<?= e($u['chat_id']) ?>" id="rec_<?= $u['id'] ?>">
                                    <label class="form-check-label small" for="rec_<?= $u['id'] ?>"><?= e($u['name']) ?> <code><?= e($u['chat_id']) ?></code></label>
                                </div>
                                <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="btnSaveReminder">Save Reminder</button>
            </div>
        </div>
    </div>
</div>

<!-- View Reminder Modal -->
<div class="modal fade" id="viewModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="viewModalTitle">Reminder Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="viewModalBody">
                <div class="text-center py-4"><div class="spinner-border text-primary"></div></div>
            </div>
        </div>
    </div>
</div>

<script>
window.HUB_CONFIG = {
    apiUsers: '<?= $apiUsers ?>',
    apiReminders: '<?= $apiReminders ?>',
    apiTelegram: '<?= baseUrl('api/telegram.php') ?>',
    messageDelay: <?= (int)MESSAGE_DELAY_SECONDS ?>
};
</script>

<?php
$extraScripts = '<script src="' . baseUrl('assets/js/reminders-hub.js') . '?v=' . filemtime(__DIR__ . '/../assets/js/reminders-hub.js') . '"></script>';
require_once __DIR__ . '/../admin/includes/footer.php';
?>
