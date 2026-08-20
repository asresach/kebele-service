<?php
// Centralized workflow helper functions to avoid duplicate declarations
if (!function_exists('hasApprovedWorkflowStatus')) {
    function hasApprovedWorkflowStatus($statusValue) {
        $statusText = strtolower(trim((string)$statusValue));
        if ($statusText === '') {
            return false;
        }

        return (
            strpos($statusText, 'approved') !== false ||
            strpos($statusText, 'ready for collection') !== false ||
            strpos($statusText, 'payment verified') !== false ||
            strpos($statusText, 'verified') !== false ||
            strpos($statusText, 'completed') !== false ||
            strpos($statusText, 'collected') !== false
        );
    }
}

if (!function_exists('hasPaidWorkflowStatus')) {
    function hasPaidWorkflowStatus($paymentValue) {
        $paymentText = strtolower(trim((string)$paymentValue));
        if ($paymentText === '') {
            return false;
        }

        return (
            strpos($paymentText, 'paid') !== false ||
            strpos($paymentText, 'payment verified') !== false ||
            strpos($paymentText, 'verified') !== false ||
            strpos($paymentText, 'completed') !== false
        );
    }
}

return;
