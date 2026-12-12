<?php

/*
 * Website text that staff can edit under "Website text" in the admin panel.
 *
 * area: optional. Only roles that can open this admin area (for example "staff", which is Administrators only) see and edit the item.
 * kind: "line" is one line, "paragraph" is a short paragraph, "page" is long text with headings and lists.
 * default: the built-in wording. Policy pages have none here; their built-in drafts are in
 * resources/views/pages/policies.
 */
return [
    'items' => [
        'home.hero_title' => [
            'label' => 'Home page: main heading',
            'group' => 'Home page',
            'kind' => 'line',
            'default' => 'Training the people who build and audit management systems.',
        ],
        'home.hero_intro' => [
            'label' => 'Home page: introduction under the heading',
            'group' => 'Home page',
            'kind' => 'paragraph',
            'default' => 'AfroISO Institute & Consultants teaches ISO 9001, ISO 14001, ISO 45001 and ISO/IEC 27001, including internal auditor courses, through our e-learning platform. Our consultants help organisations prepare for certification, and we publish and distribute books and magazines.',
        ],
        'site.notice' => [
            'label' => 'Notice bar at the top of every page (leave empty for no notice)',
            'group' => 'Notice',
            'kind' => 'line',
            'default' => '',
        ],
        'contact.phone' => [
            'label' => 'Contacts: phone number',
            'group' => 'Contact details',
            'kind' => 'line',
            'default' => '+263 718 781 215',
        ],
        'contact.email' => [
            'label' => 'Contacts: email address shown on the website',
            'group' => 'Contact details',
            'kind' => 'line',
            'default' => 'info@afroisoconsultants.org',
        ],
        'contact.address' => [
            'label' => 'Contacts: address',
            'group' => 'Contact details',
            'kind' => 'line',
            'default' => '2nd Floor, East Wing, Celestial Park, Liberation Legacy Way, Harare, Zimbabwe',
        ],
        'contact.whatsapp' => [
            'label' => 'Contacts: WhatsApp number for the chat button, with the country code (leave empty to use the built-in number)',
            'group' => 'Contact details',
            'kind' => 'line',
            'default' => '',
        ],
        'social.facebook' => ['label' => 'Social link: Facebook page address', 'group' => 'Social links', 'kind' => 'line', 'default' => ''],
        'social.linkedin' => ['label' => 'Social link: LinkedIn page address', 'group' => 'Social links', 'kind' => 'line', 'default' => ''],
        'social.instagram' => ['label' => 'Social link: Instagram page address', 'group' => 'Social links', 'kind' => 'line', 'default' => ''],
        'social.x-twitter' => ['label' => 'Social link: X page address', 'group' => 'Social links', 'kind' => 'line', 'default' => ''],
        'social.youtube' => ['label' => 'Social link: YouTube channel address', 'group' => 'Social links', 'kind' => 'line', 'default' => ''],
        'social.tiktok' => ['label' => 'Social link: TikTok page address', 'group' => 'Social links', 'kind' => 'line', 'default' => ''],
        'footer.blurb' => [
            'label' => 'Footer: short description of AfroISO',
            'group' => 'Footer',
            'kind' => 'paragraph',
            'default' => 'AfroISO Institute & Consultants is a Harare-based training institute, consultancy and publisher for ISO management system standards.',
        ],
        'about.intro' => [
            'label' => 'About page: introduction under the main heading',
            'group' => 'About page',
            'kind' => 'paragraph',
            'default' => 'AfroISO Institute & Consultants helps African professionals and organisations understand, implement and audit ISO management system standards.',
        ],
        'about.who_1' => [
            'label' => 'About page: "What AfroISO is all about", first paragraph',
            'group' => 'About page',
            'kind' => 'paragraph',
            'default' => 'AfroISO Institute & Consultants is based in Harare, Zimbabwe. We teach the ISO management system standards for quality, environment, occupational health and safety, and information security, together with food safety and internal auditor training.',
        ],
        'about.who_2' => [
            'label' => 'About page: "What AfroISO is all about", second paragraph',
            'group' => 'About page',
            'kind' => 'paragraph',
            'default' => 'Our courses are delivered through our e-learning platform, so you can study from anywhere. Our consultants work alongside organisations preparing for certification, and we publish and distribute books and magazines on standards.',
        ],
        'about.vision' => [
            'label' => 'About page: our vision',
            'group' => 'About page',
            'kind' => 'paragraph',
            'default' => "To be Africa's most trusted institute for management system standards, so that African organisations can compete on quality anywhere in the world.",
        ],
        'about.mission' => [
            'label' => 'About page: our mission',
            'group' => 'About page',
            'kind' => 'paragraph',
            'default' => 'To make ISO standards practical and within reach for African professionals and organisations, through e-learning, hands-on consulting and clear publications.',
        ],
        'payments.bank_details' => [
            'label' => 'Bank details shown to customers who pay by bank transfer',
            'group' => 'Payments',
            'area' => 'staff',
            'kind' => 'paragraph',
            'default' => '',
        ],
        'certificate.director' => [
            'label' => 'Certificates: name of the Director',
            'group' => 'Certificates',
            'kind' => 'line',
            'default' => '',
        ],
        'certificate.facilitator' => [
            'label' => 'Certificates: name of the lead facilitator (leave empty to use the course\'s facilitator)',
            'group' => 'Certificates',
            'kind' => 'line',
            'default' => '',
        ],
        'policy.privacy-policy' => ['label' => 'Privacy policy', 'group' => 'Policies', 'kind' => 'page', 'default' => ''],
        'policy.refund-policy' => ['label' => 'Refund policy', 'group' => 'Policies', 'kind' => 'page', 'default' => ''],
        'policy.terms' => ['label' => 'Terms and conditions', 'group' => 'Policies', 'kind' => 'page', 'default' => ''],
    ],
];
