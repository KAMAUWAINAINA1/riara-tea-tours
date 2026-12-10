<?php
/* Copy this file to config.php on the server and fill it in.
   config.php holds the Pesapal secret: never commit it. */
return [
    // false = Pesapal sandbox (test payments), true = real money.
    'live' => false,

    // From the Pesapal merchant dashboard. The values below are
    // Pesapal's public Kenyan SANDBOX demo keys, for testing only.
    'consumer_key'    => 'qkio1BGGYAXTu2JOfm7XSXNruoZsrqEW',
    'consumer_secret' => 'osGQ364R49cXKeOYSpaOnT++rHs=',

    // Public URL of this folder (no trailing slash).
    'base_url' => 'https://pay.riarateatours.co.ke',

    // The website: products.js is read from here, and customers return here.
    'site_url' => 'https://www.riarateatours.co.ke',

    // Websites allowed to start a checkout.
    'allowed_origins' => [
        'https://www.riarateatours.co.ke',
        'https://riarateatours.co.ke',
    ],

    // Where orders are kept. Best outside public_html, e.g. /home/<cpanel-user>/pesapal-data
    'data_dir' => __DIR__ . '/data',

    // Paid-order emails go here. From address must be a mailbox on this server.
    'notify_email' => 'info@riarateatours.co.ke',
    'mail_from'    => 'Riara Tea <info@riarateatours.co.ke>',
];
