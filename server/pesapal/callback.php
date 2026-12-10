<?php
/* Pesapal sends the customer here after paying. We check the status and
   send them back to the page they paid from (shop or tour) with the result. */
require __DIR__ . '/lib.php';

$ref = $_GET['OrderMerchantReference'] ?? '';
$tracking = $_GET['OrderTrackingId'] ?? '';
$status = 'pending';
$back = cfg('site_url') . '/shop.html';
try {
    $order = refresh_order($ref, $tracking);
    $status = $order['status'];
    $back = $order['return_url'];
} catch (Throwable $e) {
    error_log('[pesapal callback] ' . $e->getMessage());
}
$result = $status === 'paid' ? 'success' : (in_array($status, ['failed', 'reversed'], true) ? 'failed' : 'pending');
$sep = strpos($back, '?') === false ? '?' : '&';
header('Location: ' . $back . $sep . 'payment=' . $result . '&ref=' . urlencode($ref), true, 303);
