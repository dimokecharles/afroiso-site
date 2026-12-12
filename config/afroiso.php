<?php

return [
    'name' => 'AfroISO Institute & Consultants',
    'address' => '2nd Floor, East Wing, Celestial Park, Liberation Legacy Way, Harare, Zimbabwe',
    'phone' => '+263 718 781 215',
    'phone_link' => '+263718781215',
    'email' => 'info@afroisoconsultants.org',

    // UAT (test) copy of the site. Leave UAT_MODE off on the live site.
    // When it is on, the site shows a test banner, is hidden from search engines,
    // and asks for the UAT_USER / UAT_PASSWORD login if a password is set.
    'uat' => (bool) env('UAT_MODE', false),
    'uat_user' => env('UAT_USER', 'afroiso'),
    'uat_password' => env('UAT_PASSWORD'),

    // The policy pages show their full text on the live site only when this is on.
    // Turn it on (POLICIES_PUBLISHED=true in .env) once AfroISO has approved the wording.
    'policies_published' => (bool) env('POLICIES_PUBLISHED', false),

    // How the pay page takes money. "none" saves the order and tells the customer the office will be in touch.
    // "test" is a stand-in gateway that only works on the UAT site. The real provider is added here once chosen.
    'payment_gateway' => env('PAYMENT_GATEWAY', 'none'),

    // Code from Google Search Console (the content value of its HTML tag). Optional.
    'google_site_verification' => env('GOOGLE_SITE_VERIFICATION'),

    // WhatsApp number for the chat box, digits only with the country code. Leave WHATSAPP_NUMBER empty in .env to hide the chat box.
    'whatsapp_number' => env('WHATSAPP_NUMBER', '263718781215'),

    // Enquiries from the website are emailed to this address.
    'office_email' => env('OFFICE_EMAIL', 'info@afroisoconsultants.org'),

    // Roles that must use two-step login (an authenticator app). Set REQUIRE_TWO_FACTOR=false only for local testing.
    'two_factor_roles' => ['admin', 'finance'],
    'require_two_factor' => (bool) env('REQUIRE_TWO_FACTOR', true),

    // Extra addresses (comma separated) that are emailed when the bank details shown to customers are changed.
    // Every active administrator is always emailed as well.
    'alert_emails' => array_values(array_filter(array_map('trim', explode(',', (string) env('ALERT_EMAILS', ''))))),

    // First admin account, created by "php artisan db:seed".
    'admin_email' => env('ADMIN_EMAIL', 'admin@afroisoconsultants.org'),
    'admin_password' => env('ADMIN_PASSWORD'),

    // Leave a link empty to hide that icon in the footer.
    'social' => [
        'facebook' => env('SOCIAL_FACEBOOK'),
        'linkedin' => env('SOCIAL_LINKEDIN'),
        'instagram' => env('SOCIAL_INSTAGRAM'),
        'whatsapp' => env('SOCIAL_WHATSAPP'),
        'x-twitter' => env('SOCIAL_X'),
        'youtube' => env('SOCIAL_YOUTUBE'),
        'tiktok' => env('SOCIAL_TIKTOK'),
    ],
];
