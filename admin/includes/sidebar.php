<div class="offcanvas-md offcanvas-start sidebar" tabindex="-1" id="sidebar">
    <div class="offcanvas-header d-md-none">
        <h5 class="offcanvas-title">Menu</h5>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" data-bs-target="#sidebar"></button>
    </div>
    <div class="offcanvas-body p-0">
        <nav class="nav flex-column sidebar-nav">
            <a class="nav-link <?= ($currentDir === 'admin' && $currentPage === 'index') ? 'active' : '' ?>"
               href="<?= baseUrl('admin/index.php') ?>">
                <i class="bi bi-speedometer2 me-2"></i> Dashboard
            </a>
            <a class="nav-link <?= ($currentDir === 'reminders') ? 'active' : '' ?>"
               href="<?= baseUrl('reminders/index.php') ?>">
                <i class="bi bi-bell me-2"></i> Management
            </a>
        </nav>
    </div>
</div>
