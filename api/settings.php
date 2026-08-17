<?php
/**
 * DeepSell - Store Settings API Endpoint
 * GET /api/settings.php
 */

require_once __DIR__ . '/db.php';

try {
    $settings = getStoreSettings();

    // Whitelist only public safe settings
    $publicSettings = [
        'store_name'      => $settings['store_name'] ?? 'DeepSell',
        'whatsapp_number' => $settings['whatsapp_number'] ?? '94771234567',
        'store_phone'     => $settings['store_phone'] ?? '+94 77 123 4567',
        'store_email'     => $settings['store_email'] ?? 'support@deepsell.lk',
        'store_address'   => $settings['store_address'] ?? '123 Galle Road, Colombo 03, Sri Lanka',
        'currency'        => $settings['currency'] ?? 'LKR',
        'currency_symbol' => $settings['currency_symbol'] ?? 'Rs. '
    ];

    jsonResponse([
        'success'  => true,
        'settings' => $publicSettings
    ]);
} catch (Exception $e) {
    jsonError('Failed to fetch settings: ' . $e->getMessage(), 500);
}
