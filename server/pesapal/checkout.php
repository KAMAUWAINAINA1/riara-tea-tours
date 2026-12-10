<?php
/* The shop posts the basket here. We price it from products.js, create a
   Pesapal order and send back the Pesapal payment page URL. */
require __DIR__ . '/lib.php';

$in = json_endpoint();

$catalogue = products();
if (!$catalogue) fail('The shop is unavailable right now. Please order by WhatsApp.', 503);

$items = [];
$total = 0;
foreach ((array) ($in['items'] ?? []) as $id => $qty) {
    $qty = (int) $qty;
    if (!isset($catalogue[$id])) fail('One of the teas in your order is no longer available. Please refresh the page.');
    if ($qty < 1 || $qty > 100) fail('Please check the quantities in your order.');
    $p = $catalogue[$id];
    $items[] = ['name' => $p['name'], 'price' => $p['price'], 'currency' => 'KES', 'qty' => $qty];
    $total += $p['price'] * $qty;
}
if (!$items) fail('Your order is empty.');

$customer = customer_from($in);
$ref = new_ref('RT');
try {
    $url = start_payment([
        'ref'        => $ref,
        'kind'       => 'shop',
        'currency'   => 'KES',
        'total'      => $total,
        'items'      => $items,
        'customer'   => $customer,
        'details'    => [
            'Delivery' => field($in, 'delivery'),
            'Location' => field($in, 'address'),
            'Notes'    => field($in, 'notes', 500),
        ],
        'return_url' => cfg('site_url') . '/shop.html',
    ], "Riara Tea order $ref", cfg('site_url') . '/shop.html?payment=cancelled');
} catch (Throwable $e) {
    error_log('[pesapal] ' . $e->getMessage());
    fail('We could not start the payment. Please try again, or order by WhatsApp.', 502);
}
echo json_encode(['redirect_url' => $url, 'ref' => $ref]);
