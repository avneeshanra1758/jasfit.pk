<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
AuthService::logoutAdmin();
redirect('admin/login.php');
