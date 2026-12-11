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

    // Automatic WhatsApp messages (optional): WhatsApp Business Cloud API from Meta.
    // Leave 'token' empty to turn them off. Create two UTILITY templates in
    // WhatsApp Manager, language English, each with 3 body variables:
    //   riara_payment_customer:
    //     Hello {{1}}, thank you! We've received your payment for your {{2}}.
    //     Details: {{3}}. We'll be in touch shortly. Riara Tea Tours
    //   riara_payment_business:
    //     New online payment from {{1}}: {{2}}. Details: {{3}}
    'whatsapp' => [
        'token'             => '',               // permanent System User access token
        'phone_number_id'   => '',               // from WhatsApp Manager → API setup
        'business_to'       => '254727493319',   // who at Riara gets the alerts (must differ from the sending number)
        'template_customer' => 'riara_payment_customer',
        'template_business' => 'riara_payment_business',
        'language'          => 'en',
    ],
];
