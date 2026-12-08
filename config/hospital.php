<?php

return [
    'paystack_key' => env('PAYSTACK_SECRET_KEY'),
    'paystack_webhook_secret' => env('PAYSTACK_WEBHOOK_SECRET'),
    'paystack_webhook_key_id' => env('PAYSTACK_WEBHOOK_KEY_ID'),
    'mail_updates' => env('HOSPITAL_MAIL_UPDATES', false),
];
