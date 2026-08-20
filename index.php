<?php
require_once __DIR__ . '/config/bootstrap.php';
initSession();

if (isLoggedIn()) {
    redirect(baseUrl('admin/index.php'));
}
redirect(baseUrl('admin/login.php'));
