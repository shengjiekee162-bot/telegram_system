<?php
require_once __DIR__ . '/../config/bootstrap.php';
initSession();
logoutAdmin();
redirect(baseUrl('admin/login.php'));
