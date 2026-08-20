<?php
session_start();
require_once __DIR__ . '/rbac.php';

if (!has_role(['officer', 'registrar'])) {
    header('Location: login.php');
    exit();
}

header('Location: officer_dashboard.php');
exit();
