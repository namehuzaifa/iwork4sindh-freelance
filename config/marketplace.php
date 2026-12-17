<?php

/* Fixed option lists used by forms, validation and display. */
return [
    'currencies' => [
        'PKR' => ['symbol' => 'Rs', 'label' => 'Pakistani Rupee'],
        'USD' => ['symbol' => '$', 'label' => 'US Dollar'],
        'EUR' => ['symbol' => '€', 'label' => 'Euro'],
    ],

    'levels' => ['entry' => 'Entry level', 'intermediate' => 'Intermediate', 'expert' => 'Expert'],

    'availability' => [
        'full_time' => 'More than 30 hrs/week',
        'part_time' => 'Less than 30 hrs/week',
        'as_needed' => 'As needed — open to offers',
        'unavailable' => 'Not available right now',
    ],

    'language_levels' => ['Basic', 'Conversational', 'Fluent', 'Native'],

    'industries' => [
        'Textile / Handicrafts', 'Retail / E-commerce', 'Education', 'Government / Public sector',
        'NGO / Development', 'IT & Software', 'Healthcare', 'Other',
    ],

    'company_sizes' => ['Just me', '2 – 10 employees', '11 – 50 employees', '51 – 200 employees', '200+ employees'],

    /* Profile strength: points add up to 100. Identity verification joins this list with the KYC module. */
    'strength' => [
        'photo' => ['label' => 'Add a profile photo', 'points' => 10, 'section' => 'photo'],
        'title' => ['label' => 'Title, rate & location', 'points' => 15, 'section' => 'intro'],
        'overview' => ['label' => 'Write an overview', 'points' => 15, 'section' => 'overview'],
        'skills' => ['label' => 'Add at least 5 skills', 'points' => 15, 'section' => 'skills'],
        'portfolio' => ['label' => 'Add 3 portfolio projects', 'points' => 15, 'section' => 'portfolio'],
        'employment' => ['label' => 'Add employment history', 'points' => 10, 'section' => 'employment'],
        'education' => ['label' => 'Add education', 'points' => 10, 'section' => 'education'],
        'certs' => ['label' => 'Add a certification', 'points' => 10, 'section' => 'certs'],
    ],

    'limits' => [
        'skills_min' => 3, 'skills_max' => 15, 'portfolio' => 12, 'portfolio_images' => 5,
        'experiences' => 20, 'educations' => 10, 'certifications' => 20, 'languages' => 15,
    ],

    'otp' => ['expires_minutes' => 10, 'max_attempts' => 5, 'resend_seconds' => 30, 'max_per_hour' => 6],

    'contact' => [
        'phone' => '021-99336078',
        'whatsapp' => 'https://wa.me/923268036829',
        'play_store' => 'https://play.google.com/store/apps/details?id=com.sindh.iworkforsindh',
        'app_store' => 'https://apps.apple.com/pk/app/iwork4sindh/id6745734134',
        'pink_scooty' => 'https://smta.gos.pk/pink-scooty-registration',
        'facebook' => 'https://www.facebook.com/iwork4sindh',
        'instagram' => 'https://www.instagram.com/iwork4sindh',
        'twitter' => 'https://www.twitter.com/iwork4sindh',
    ],
];
