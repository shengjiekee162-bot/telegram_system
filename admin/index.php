<?php
$pageTitle = 'Dashboard';
require_once __DIR__ . '/includes/header.php';

$db = Database::getConnection();

// Dashboard statistics
$stats = [
    'total_reminders' => 0,
    'pending'         => 0,
    'sent'            => 0,
    'failed'          => 0,
    'partial'         => 0,
    'total_users'     => 0,
    'today_reminders' => 0,
];

$stats['total_reminders'] = (int)$db->query('SELECT COUNT(*) FROM reminders')->fetchColumn();
$stats['total_users'] = (int)$db->query('SELECT COUNT(*) FROM users')->fetchColumn();

$statusCounts = $db->query('SELECT status, COUNT(*) as cnt FROM reminders GROUP BY status')->fetchAll(PDO::FETCH_KEY_PAIR);
$stats['pending'] = (int)($statusCounts['pending'] ?? 0);
$stats['sent'] = (int)($statusCounts['sent'] ?? 0);
$stats['failed'] = (int)($statusCounts['failed'] ?? 0);
$stats['partial'] = (int)($statusCounts['partial'] ?? 0);

$todayStmt = $db->prepare('SELECT COUNT(*) FROM reminders WHERE DATE(scheduled_time) = CURDATE()');
$todayStmt->execute();
$stats['today_reminders'] = (int)$todayStmt->fetchColumn();

// Recent reminders
$recentStmt = $db->query(
    'SELECT r.*, COUNT(DISTINCT rr.chat_id) as recipient_count, COUNT(DISTINCT rm.id) as message_count
     FROM reminders r
     LEFT JOIN reminder_recipients rr ON r.id = rr.reminder_id
     LEFT JOIN reminder_messages rm ON r.id = rm.reminder_id
     GROUP BY r.id
     ORDER BY r.scheduled_time DESC
     LIMIT 10'
);
$recentReminders = $recentStmt->fetchAll();

// Upcoming pending reminders
$upcomingStmt = $db->query(
    "SELECT r.*, COUNT(DISTINCT rr.chat_id) as recipient_count
     FROM reminders r
     LEFT JOIN reminder_recipients rr ON r.id = rr.reminder_id
     WHERE r.status = 'pending' AND r.scheduled_time >= NOW()
     GROUP BY r.id
     ORDER BY r.scheduled_time ASC
     LIMIT 5"
);
$upcomingReminders = $upcomingStmt->fetchAll();
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2"><i class="bi bi-speedometer2 me-2"></i>Dashboard</h1>
    <div class="btn-toolbar">
        <a href="<?= baseUrl('reminders/index.php') ?>" class="btn btn-primary">
            <i class="bi bi-plus-circle me-1"></i> Management
        </a>
    </div>
</div>

<!-- Stats Cards -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-4 col-xl-2">
        <div class="card stat-card border-0 shadow-sm">
            <div class="card-body text-center">
                <div class="stat-icon bg-primary bg-opacity-10 text-primary"><i class="bi bi-alarm"></i></div>
                <h3 class="mb-0"><?= $stats['total_reminders'] ?></h3>
                <small class="text-muted">Total Reminders</small>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="card stat-card border-0 shadow-sm">
            <div class="card-body text-center">
                <div class="stat-icon bg-warning bg-opacity-10 text-warning"><i class="bi bi-clock"></i></div>
                <h3 class="mb-0"><?= $stats['pending'] ?></h3>
                <small class="text-muted">Pending</small>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="card stat-card border-0 shadow-sm">
            <div class="card-body text-center">
                <div class="stat-icon bg-success bg-opacity-10 text-success"><i class="bi bi-check-circle"></i></div>
                <h3 class="mb-0"><?= $stats['sent'] ?></h3>
                <small class="text-muted">Sent</small>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="card stat-card border-0 shadow-sm">
            <div class="card-body text-center">
                <div class="stat-icon bg-danger bg-opacity-10 text-danger"><i class="bi bi-x-circle"></i></div>
                <h3 class="mb-0"><?= $stats['failed'] ?></h3>
                <small class="text-muted">Failed</small>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="card stat-card border-0 shadow-sm">
            <div class="card-body text-center">
                <div class="stat-icon bg-info bg-opacity-10 text-info"><i class="bi bi-exclamation-circle"></i></div>
                <h3 class="mb-0"><?= $stats['partial'] ?></h3>
                <small class="text-muted">Partial</small>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="card stat-card border-0 shadow-sm">
            <div class="card-body text-center">
                <div class="stat-icon bg-secondary bg-opacity-10 text-secondary"><i class="bi bi-people"></i></div>
                <h3 class="mb-0"><?= $stats['total_users'] ?></h3>
                <small class="text-muted">Users</small>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Upcoming Reminders -->
    <div class="col-lg-6">
        <div class="card shadow-sm">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="bi bi-calendar-event me-2"></i>Upcoming Reminders</h5>
                <span class="badge bg-primary"><?= $stats['today_reminders'] ?> today</span>
            </div>
            <div class="card-body p-0">
                <?php if (empty($upcomingReminders)): ?>
                <div class="text-center text-muted py-4">No upcoming reminders</div>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Title</th>
                                <th>Scheduled</th>
                                <th>Recipients</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($upcomingReminders as $rem): ?>
                            <tr>
                                <td><a href="<?= baseUrl('reminders/index.php?tab=reminders') ?>"><?= e($rem['title']) ?></a></td>
                                <td><small><?= formatDateTime($rem['scheduled_time']) ?></small></td>
                                <td><span class="badge bg-secondary"><?= $rem['recipient_count'] ?></span></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Recent Reminders -->
    <div class="col-lg-6">
        <div class="card shadow-sm">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-clock-history me-2"></i>Recent Reminders</h5>
            </div>
            <div class="card-body p-0">
                <?php if (empty($recentReminders)): ?>
                <div class="text-center text-muted py-4">No reminders yet</div>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Title</th>
                                <th>Status</th>
                                <th>Scheduled</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentReminders as $rem): ?>
                            <tr>
                                <td><a href="<?= baseUrl('reminders/index.php?tab=reminders') ?>"><?= e($rem['title']) ?></a></td>
                                <td><span class="badge <?= statusBadgeClass($rem['status']) ?>"><?= statusLabel($rem['status']) ?></span></td>
                                <td><small><?= formatDateTime($rem['scheduled_time']) ?></small></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
