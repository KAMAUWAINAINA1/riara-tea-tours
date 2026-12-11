<?php
/* Tour pages post a booking here. We price it from tours.js (the same price
   table the page shows), take the deposit set in config.js (depositPercent)
   and send back the Pesapal payment page URL. */
require __DIR__ . '/lib.php';

$in = json_endpoint();
$TOO_BIG = 'For groups of 10 or more, please contact us so we can agree a package.';

$tours = tours();
$id = field($in, 'tour', 80);
$t = $tours[$id] ?? null;
if (!$t || !$t['pay_online'] || !$t['rates']) fail('Online booking is not available for this tour. Please send us your booking on WhatsApp.');

// Date: at least 48 hours ahead, on a day the tour runs.
$date = DateTime::createFromFormat('!Y-m-d', field($in, 'date', 10));
if (!$date) fail('Please choose the date of your visit.');
if ($date < new DateTime('today +2 days')) fail('Please book at least 48 hours ahead. For sooner visits, call or WhatsApp us.');
if ($date > new DateTime('today +1 year')) fail('Please choose a date within the next year.');
if (!in_array((int) $date->format('w'), $t['days'], true)) fail('This tour does not run on ' . $date->format('l') . 's. Please choose another day.');

// Guests per price row.
$lines = [];
$guests = 0;
$adults = 0;
foreach ((array) ($in['guests'] ?? []) as $label => $n) {
    $n = (int) $n;
    if ($n === 0) continue;
    if ($n < 0 || !isset($t['rates'][$label])) fail('Prices for this tour have changed. Please refresh the page.');
    $lines[] = ['name' => $label, 'qty' => $n] + $t['rates'][$label];
    $guests += $n;
    if (preg_match('/adult/i', $label)) $adults += $n;
}
if ($guests === 0) fail('Please add the number of guests.');
if ($guests >= 10) fail($TOO_BIG);
if ($guests < $t['min_group']) fail("This tour is for groups of {$t['min_group']} or more. For a smaller group, please contact us for a price.");

// e.g. Factory tour: children go free with 5 or more adults.
if ($t['children_free'] && $adults >= $t['children_free']) {
    foreach ($lines as &$l) if (preg_match('/child/i', $l['name'])) $l['price'] = 0.0;
    unset($l);
}

// Currency: KES or US$ as priced. A mix is charged in US$ at config.js kesPerUsd.
$currencies = array_unique(array_filter(array_map(function ($l) { return $l['price'] > 0 ? $l['currency'] : null; }, $lines)));
if (!$currencies) fail('There is nothing to pay for this booking. Please send it to us on WhatsApp.');
$currency = count($currencies) === 1 ? reset($currencies) : 'USD';
$settings = site_settings();
$total = 0;
foreach ($lines as &$l) {
    if ($l['currency'] !== $currency && $l['price'] > 0) {
        if (!$settings['kes_per_usd']) fail('Please book residents and international guests separately, or contact us.');
        $l['price'] = round($l['price'] / $settings['kes_per_usd'], 2);
    }
    $l['currency'] = $currency;
    $total += $l['qty'] * $l['price'];
}
unset($l);

$pct = $settings['deposit_percent'];
$deposit = round($total * $pct / 100, $currency === 'USD' ? 2 : 0);

$customer = customer_from($in);
$ref = new_ref('RB');
$back = cfg('site_url') . '/tour.html?id=' . urlencode($id);
try {
    $url = start_payment([
        'ref'        => $ref,
        'kind'       => 'tour',
        'currency'   => $currency,
        'total'      => $deposit,
        'items'      => $lines,
        'customer'   => $customer,
        'details'    => [
            'Tour'                    => $t['title'],
            'Date'                    => $date->format('l j F Y'),
            'Time'                    => $t['times'] ?: '',
            'Guests'                  => $guests,
            'Full price'              => money($total, $currency) . (count($currencies) > 1 ? " (KES prices at {$settings['kes_per_usd']} KES per US$)" : ''),
            "Deposit paid ($pct%)"    => money($deposit, $currency),
            'Balance due on arrival'  => money($total - $deposit, $currency),
            'Notes'                   => field($in, 'notes', 500),
        ],
        'return_url' => $back,
    ], "{$t['title']} deposit, " . $date->format('j M Y') . ", $ref", $back . '&payment=cancelled');
} catch (Throwable $e) {
    error_log('[pesapal] ' . $e->getMessage());
    fail('We could not start the payment. Please try again, or book by WhatsApp.', 502);
}
echo json_encode(['redirect_url' => $url, 'ref' => $ref]);
