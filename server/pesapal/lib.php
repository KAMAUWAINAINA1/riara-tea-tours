<?php
/* Shared helpers for the Pesapal checkout (Pesapal API 3.0).
   Prices and settings are read from the live website's JS files
   (products.js, tours.js, config.js), never from the browser. */

if (!is_file(__DIR__ . '/config.php')) {
    http_response_code(500);
    exit('Missing config.php: copy config.sample.php to config.php and fill it in.');
}
$CONFIG = require __DIR__ . '/config.php';
date_default_timezone_set('Africa/Nairobi');

function cfg($key) { global $CONFIG; return isset($CONFIG[$key]) ? $CONFIG[$key] : null; }

function data_dir() {
    $dir = rtrim(cfg('data_dir') ?: __DIR__ . '/data', '/');
    if (!is_dir($dir . '/orders')) {
        mkdir($dir . '/orders', 0750, true);
        file_put_contents($dir . '/.htaccess', "Require all denied\n");
    }
    return $dir;
}

/* ---------- Pesapal API ---------- */

function api_base() {
    return cfg('live') ? 'https://pay.pesapal.com/v3' : 'https://cybqa.pesapal.com/pesapalv3';
}

function http_json($method, $url, $body = null, $token = null) {
    $headers = ['Accept: application/json', 'Content-Type: application/json'];
    if ($token) $headers[] = 'Authorization: Bearer ' . $token;
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST  => $method,
        CURLOPT_HTTPHEADER     => $headers,
        CURLOPT_TIMEOUT        => 30,
    ]);
    if ($body !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
    $raw = curl_exec($ch);
    if ($raw === false) throw new RuntimeException('Could not reach Pesapal: ' . curl_error($ch));
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $data = json_decode($raw, true);
    if (!is_array($data)) throw new RuntimeException("Pesapal returned HTTP $code: " . substr($raw, 0, 300));
    return $data;
}

function api_error($data) {
    $e = isset($data['error']) ? $data['error'] : null;
    if (!$e) return null;
    return is_array($e) ? trim(($e['code'] ?? '') . ' ' . ($e['message'] ?? '')) : (string) $e;
}

function pesapal_token() {
    static $token = null;
    if ($token) return $token;
    $r = http_json('POST', api_base() . '/api/Auth/RequestToken', [
        'consumer_key'    => cfg('consumer_key'),
        'consumer_secret' => cfg('consumer_secret'),
    ]);
    if (empty($r['token'])) throw new RuntimeException('Pesapal login failed: ' . (api_error($r) ?: 'no token'));
    return $token = $r['token'];
}

function pesapal($method, $path, $body = null) {
    return http_json($method, api_base() . $path, $body, pesapal_token());
}

/* The IPN (instant payment notification) URL is registered with Pesapal once
   and its id remembered, so there is no manual setup step. */
function ipn_id() {
    $url  = cfg('base_url') . '/ipn.php';
    $file = data_dir() . '/ipn-' . (cfg('live') ? 'live' : 'sandbox') . '.json';
    $saved = is_file($file) ? json_decode(file_get_contents($file), true) : null;
    if ($saved && $saved['url'] === $url) return $saved['ipn_id'];

    $r = pesapal('POST', '/api/URLSetup/RegisterIPN', ['url' => $url, 'ipn_notification_type' => 'GET']);
    if (empty($r['ipn_id'])) throw new RuntimeException('Could not register IPN: ' . (api_error($r) ?: 'no id'));
    file_put_contents($file, json_encode(['url' => $url, 'ipn_id' => $r['ipn_id']]));
    return $r['ipn_id'];
}

/* Create the Pesapal order, save it locally and return Pesapal's payment page URL.
   $order must hold: ref, currency, total, items, customer, details, return_url. */
function start_payment($order, $description, $cancelUrl) {
    $c = $order['customer'];
    $names = preg_split('/\s+/', $c['name'], 2);
    $r = pesapal('POST', '/api/Transactions/SubmitOrderRequest', [
        'id'               => $order['ref'],
        'currency'         => $order['currency'],
        'amount'           => $order['total'],
        'description'      => mb_substr($description, 0, 100),
        'callback_url'     => cfg('base_url') . '/callback.php',
        'cancellation_url' => $cancelUrl,
        'notification_id'  => ipn_id(),
        'billing_address'  => [
            'email_address' => $c['email'],
            'phone_number'  => $c['phone'],
            'country_code'  => 'KE',
            'first_name'    => $names[0],
            'last_name'     => $names[1] ?? '',
        ],
    ]);
    if (empty($r['redirect_url'])) throw new RuntimeException('SubmitOrderRequest: ' . (api_error($r) ?: json_encode($r)));
    $order += ['status' => 'pending', 'created' => date('c'), 'live' => (bool) cfg('live')];
    $order['tracking_id'] = $r['order_tracking_id'];
    file_put_contents(order_path($order['ref']), json_encode($order, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);
    return $r['redirect_url'];
}

/* ---------- Reading the website's data files ---------- */

function site_js($file) {
    $cache = data_dir() . '/' . $file;
    $src = null;
    if (!is_file($cache) || filemtime($cache) < time() - 600) {
        $ctx = stream_context_create(['http' => ['timeout' => 10]]);
        $src = @file_get_contents(cfg('site_url') . '/assets/js/' . $file, false, $ctx);
        if ($src && strpos($src, 'window.') !== false) file_put_contents($cache, $src);
        else $src = null;
    }
    if ($src === null) $src = is_file($cache) ? file_get_contents($cache) : '';
    return $src;
}

function js_string($block, $key) {
    return preg_match('/\b' . $key . ':\s*"((?:[^"\\\\]|\\\\.)*)"/', $block, $m) ? stripcslashes($m[1]) : null;
}
function js_number($block, $key) {
    return preg_match('/\b' . $key . ':\s*(\d+(?:\.\d+)?)/', $block, $m) ? (float) $m[1] : null;
}

/* Settings from config.js that the payment rules need. */
function site_settings() {
    $src = site_js('config.js');
    return [
        'deposit_percent' => js_number($src, 'depositPercent') ?: 50,
        'kes_per_usd'     => js_number($src, 'kesPerUsd'),
    ];
}

function products() {
    $list = [];
    // Each product is a { ... } block with no nested braces.
    preg_match_all('/\{[^{}]*\}/s', site_js('products.js'), $blocks);
    foreach ($blocks[0] as $b) {
        $id = js_string($b, 'id');
        $price = js_number($b, 'price');
        if (!$id || $price === null || preg_match('/\bavailable:\s*false/', $b)) continue;
        $list[$id] = ['name' => js_string($b, 'name') ?: $id, 'price' => $price];
    }
    return $list;
}

/* "KES 2,500" -> [KES, 2500]; "US$45" -> [USD, 45]; "Free" -> [null, 0]; other text -> null */
function parse_price($s) {
    $s = trim($s);
    if (preg_match('/^free$/i', $s)) return [null, 0.0];
    if (preg_match('/^(KES|KSH|KSHS|US\$|USD)\s*([\d,]+(?:\.\d+)?)$/i', $s, $m)) {
        return [stripos($m[1], 'U') === 0 ? 'USD' : 'KES', (float) str_replace(',', '', $m[2])];
    }
    return null;
}

/* Days a tour runs, from its "days" text such as "Tuesday – Saturday".
   Default Monday – Saturday (the farm is closed on Sundays). 0 = Sunday. */
function tour_days($text) {
    $names = ['sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday'];
    $parts = array_map(function ($p) { return strtolower(trim($p)); }, preg_split('/\s*[–—-]\s*/u', (string) $text));
    $idx = array_map(function ($p) use ($names) { return array_search($p, $names, true); }, $parts);
    if (!$text || in_array(false, $idx, true) || count($idx) > 2) return [1, 2, 3, 4, 5, 6];
    if (count($idx) === 1) return $idx;
    $days = [];
    for ($d = $idx[0]; ; $d = ($d + 1) % 7) { $days[] = $d; if ($d === $idx[1]) break; }
    return $days;
}

function tours() {
    $list = [];
    // Each tour starts with "  {" on its own line (2-space indent).
    foreach (preg_split('/^  \{\s*$/m', site_js('tours.js')) as $b) {
        $id = js_string($b, 'id');
        if (!$id || !preg_match('/\bprices:\s*\[((?:\s*\[[^\]]*\]\s*,?)*)\s*\]/s', $b, $pm)) continue;
        preg_match_all('/\[\s*"((?:[^"\\\\]|\\\\.)*)"\s*,\s*"((?:[^"\\\\]|\\\\.)*)"\s*\]/', $pm[1], $rows, PREG_SET_ORDER);
        $rates = [];
        foreach ($rows as $r) {
            $p = parse_price(stripcslashes($r[2]));
            if ($p) $rates[stripcslashes($r[1])] = ['currency' => $p[0], 'price' => $p[1]];
        }
        $size = js_string($b, 'groupSize');
        $list[$id] = [
            'title'           => js_string($b, 'title') ?: $id,
            'rates'           => $rates,
            'days'            => tour_days(js_string($b, 'days')),
            'min_group'       => $size && preg_match('/^(\d+)/', $size, $sm) ? (int) $sm[1] : 1,
            'children_free'   => js_number($b, 'childrenFreeWithAdults'),
            'pay_online'      => !preg_match('/\bpayOnline:\s*false/', $b),
        ];
    }
    return $list;
}

/* ---------- Orders (one JSON file each) ---------- */

function new_ref($prefix) { return $prefix . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3))); }

function order_path($ref) {
    if (!preg_match('/^R[TB][0-9A-Z-]{6,30}$/', $ref)) throw new RuntimeException('Bad order reference');
    return data_dir() . '/orders/' . $ref . '.json';
}

/* Ask Pesapal for the payment status, update the order and send emails the
   first time it is paid. Called by both the IPN and the customer's return. */
function refresh_order($ref, $trackingId) {
    $path = order_path($ref);
    if (!is_file($path)) throw new RuntimeException('Unknown order ' . $ref);
    $fh = fopen($path, 'c+');
    flock($fh, LOCK_EX);
    try {
        $order = json_decode(stream_get_contents($fh), true);
        if ($order['tracking_id'] !== $trackingId) throw new RuntimeException('Tracking id mismatch for ' . $ref);

        $r = pesapal('GET', '/api/Transactions/GetTransactionStatus?orderTrackingId=' . urlencode($trackingId));
        $code = isset($r['status_code']) ? (int) $r['status_code'] : 0;
        $paidOk = $code === 1
            && abs((float) $r['amount'] - $order['total']) < 0.01
            && strtoupper($r['currency']) === $order['currency'];

        $order['status'] = $paidOk ? 'paid' : ($code === 2 ? 'failed' : ($code === 3 ? 'reversed' : ($code === 1 ? 'amount_mismatch' : 'pending')));
        $order['payment_method'] = $r['payment_method'] ?? null;
        $order['confirmation_code'] = $r['confirmation_code'] ?? null;
        $order['pesapal_status'] = $r['payment_status_description'] ?? null;
        $order['updated'] = date('c');

        if (in_array($order['status'], ['paid', 'amount_mismatch'], true) && empty($order['notified'])) {
            notify($order);
            $order['notified'] = date('c');
        }
        ftruncate($fh, 0);
        rewind($fh);
        fwrite($fh, json_encode($order, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        return $order;
    } finally {
        flock($fh, LOCK_UN);
        fclose($fh);
    }
}

function money($n, $currency = 'KES') {
    return $currency === 'USD' ? 'US$' . number_format($n, 2) : 'KES ' . number_format($n);
}

function notify($o) {
    $lines = [];
    foreach ($o['items'] as $i) $lines[] = "  {$i['qty']} x {$i['name']} @ " . money($i['price'], $i['currency']) . ' = ' . money($i['qty'] * $i['price'], $i['currency']);
    $items = implode("\n", $lines);
    $details = '';
    foreach ($o['details'] as $k => $v) if ($v !== '' && $v !== null) $details .= "$k: $v\n";
    $c = $o['customer'];
    $paid = money($o['total'], $o['currency']);
    $isTour = $o['kind'] === 'tour';
    $headers = 'From: ' . cfg('mail_from') . "\r\nContent-Type: text/plain; charset=UTF-8";

    $warn = $o['status'] === 'amount_mismatch' ? "WARNING: Pesapal reports a different amount or currency. Check the dashboard first.\n\n" : '';
    mail(cfg('notify_email'),
        ($isTour ? 'Tour deposit paid' : 'Paid tea order') . " {$o['ref']} - {$c['name']}",
        $warn . ($isTour ? "A tour booking deposit has been paid through Pesapal. Please confirm the date with the guest.\n\n" : "A shop order has been paid through Pesapal.\n\n")
        . "Reference: {$o['ref']}\nPaid: $paid via {$o['payment_method']} (code {$o['confirmation_code']})\n\n"
        . "$items\n\n{$details}\nName: {$c['name']}\nPhone: {$c['phone']}\nEmail: {$c['email']}\n",
        $headers);

    if ($c['email'] && $o['status'] === 'paid') {
        $next = $isTour
            ? "We'll be in touch shortly to confirm your visit. The balance is paid when you arrive.\nCancellations and changes follow our booking policy: " . cfg('site_url') . "/policies.html"
            : "We'll be in touch shortly to arrange delivery or collection.";
        mail($c['email'], ($isTour ? 'Your Riara Tea Tours booking ' : 'Your Riara Tea order ') . $o['ref'],
            "Hello {$c['name']},\n\nThank you! We've received your payment of $paid.\n\n$items\n\n$details\n$next\n\nRiara Tea Tours, Limuru\n" . cfg('site_url') . "\n",
            $headers);
    }
}

/* ---------- Small request helpers for the endpoints ---------- */

function json_endpoint() {
    header('Content-Type: application/json');
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    if (in_array($origin, cfg('allowed_origins'), true)) {
        header('Access-Control-Allow-Origin: ' . $origin);
        header('Access-Control-Allow-Methods: POST, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type');
        header('Vary: Origin');
    }
    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit;
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') fail('POST only', 405);
    $in = json_decode(file_get_contents('php://input'), true);
    if (!is_array($in)) fail('Bad request');
    return $in;
}

function fail($msg, $code = 400) { http_response_code($code); echo json_encode(['error' => $msg]); exit; }
function field($in, $k, $max = 200) { return trim(mb_substr((string) ($in[$k] ?? ''), 0, $max)); }

function customer_from($in, $extra = []) {
    $c = [
        'name'  => field($in, 'name', 80),
        'phone' => preg_replace('/[^0-9+]/', '', field($in, 'phone', 30)),
        'email' => field($in, 'email', 120),
    ];
    if ($c['name'] === '' || strlen($c['phone']) < 9) fail('Please enter your name and phone number.');
    if ($c['email'] !== '' && !filter_var($c['email'], FILTER_VALIDATE_EMAIL)) fail('Please check your email address.');
    return $c;
}
