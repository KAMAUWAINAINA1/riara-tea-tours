<?php
/* Pesapal calls this whenever a payment's status changes, even if the
   customer closes their browser before returning to the site. */
require __DIR__ . '/lib.php';

header('Content-Type: application/json');
$ref = $_REQUEST['OrderMerchantReference'] ?? '';
$tracking = $_REQUEST['OrderTrackingId'] ?? '';
$type = $_REQUEST['OrderNotificationType'] ?? 'IPNCHANGE';

$ok = 200;
try {
    refresh_order($ref, $tracking);
} catch (Throwable $e) {
    error_log('[pesapal ipn] ' . $e->getMessage());
    $ok = 500; // Pesapal will retry
}
echo json_encode([
    'orderNotificationType'  => $type,
    'orderTrackingId'        => $tracking,
    'orderMerchantReference' => $ref,
    'status'                 => $ok,
]);
