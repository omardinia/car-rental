<?php
/**
 * Currency Helper – DH (MAD) only
 */

if (!function_exists('formatCurrency')) {
    function formatCurrency(float $amount): string {
        return number_format($amount, 2) . ' DH';
    }
}

if (!function_exists('getCurrencySymbol')) {
    function getCurrencySymbol(): string {
        return 'DH';
    }
}