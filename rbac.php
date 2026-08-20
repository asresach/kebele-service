<?php
if (!function_exists('normalize_user_role')) {
    function normalize_user_role($role)
    {
        if (!is_string($role)) {
            $role = (string) $role;
        }

        $normalized = strtolower(trim($role));
        $normalized = preg_replace('/[^a-z0-9]+/', '_', $normalized);
        $normalized = trim((string) $normalized, '_');

        $aliases = [
            'admin' => ['admin', 'super_admin', 'superadmin', 'administrator'],
            // VERIFIER ROLE CONSOLIDATED: All 'verifier', 'vital_officer' are now mapped to 'officer'
            // Kebele Officer handles: verification, approval, rejection, and ID card printing
            'officer' => ['officer', 'kebele_officer', 'kebeleofficer', 'registrar', 'verifier', 'vital_officer', 'vitalofficer', 'vital_officer_', 'vital officer'],
            'finance' => ['finance', 'finance_officer', 'payment_officer', 'bank_officer', 'cashier', 'accountant'],
            'citizen' => ['citizen', 'user', 'member', 'applicant'],
        ];

        foreach ($aliases as $canonical => $values) {
            if (in_array($normalized, $values, true)) {
                return $canonical;
            }
        }

        return $normalized;
    }
}

if (!function_exists('get_current_role')) {
    function get_current_role()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $role = $_SESSION['role'] ?? $_SESSION['user_role'] ?? '';
        return normalize_user_role($role);
    }
}

if (!function_exists('has_role')) {
    function has_role($requiredRoles)
    {
        $required = is_array($requiredRoles) ? $requiredRoles : [$requiredRoles];
        $current = get_current_role();

        foreach ($required as $role) {
            if (normalize_user_role($role) === $current) {
                return true;
            }
        }

        return false;
    }
}

if (!function_exists('require_role')) {
    function require_role($requiredRoles, $loginPath = 'login.php')
    {
        if (!has_role($requiredRoles)) {
            $redirect = $loginPath;
            if (!headers_sent()) {
                header('Location: ' . $redirect);
                exit();
            }
            echo '<script>window.location.href = ' . json_encode($redirect) . ';</script>';
            exit();
        }
    }
}
