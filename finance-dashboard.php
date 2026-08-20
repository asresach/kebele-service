<?php
session_start();
require_once __DIR__ . '/rbac.php';

if (!has_role('finance')) {
    header('Location: login.php');
    exit();
}

header('Location: finance_dashboard.php');
exit();
