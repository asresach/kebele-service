<?php
session_start();
require_once __DIR__ . '/rbac.php';

if (!has_role('admin')) {
    header('Location: login.php');
    exit();
}

header('Location: admin_dashboard.php');
exit();
