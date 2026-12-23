<?php

/* Fixed option lists used by forms, validation and display. */
return [
    /* "pkr" is the approximate value of one unit in rupees (State Bank of Pakistan, 14 December 2026). It is only used
       to compare budgets in different currencies, never to change an amount. Update it now and then. */
    'currencies' => [
        'PKR' => ['symbol' => 'Rs', 'label' => 'Pakistani Rupee', 'pkr' => 1],
        'USD' => ['symbol' => '$', 'label' => 'US Dollar', 'pkr' => 276],
        'EUR' => ['symbol' => '€', 'label' => 'Euro', 'pkr' => 298],
    ],

    'levels' => ['entry' => 'Entry level', 'intermediate' => 'Intermediate', 'expert' => 'Expert'],

    'availability' => [
        'full_time' => 'More than 30 hrs/week',
        'part_time' => 'Less than 30 hrs/week',
        'as_needed' => 'As needed — open to offers',
        'unavailable' => 'Not available right now',
    ],

    /* Profile settings: who can see a freelancer's profile, and the length of the projects they look for */
    'visibility' => [
        'public' => ['Public', 'Everyone can see your profile, also in search engines such as Google.'],
        'members' => ['Only iWork4Sindh users', 'Only people who are logged in can see your profile. It is not in search engines.'],
        'private' => ['Private', 'You are not in Find Talent. Only clients you apply to or work with can open your profile.'],
    ],
    'project_preferences' => ['both' => 'Both short-term and long-term projects', 'short' => 'Short-term projects (less than 3 months)', 'long' => 'Long-term projects (3 months or more)'],

    /* Suggestions only: people can type any degree */
    'degrees' => [
        'Matric / SSC', 'Intermediate / HSC', 'Diploma', 'Associate degree', 'Bachelor of Arts (BA)', 'Bachelor of Science (BS)',
        'Bachelor of Commerce (B.Com)', 'Bachelor of Business Administration (BBA)', 'Bachelor of Engineering (BE)', 'Bachelor of Fine Arts (BFA)',
        'Master of Arts (MA)', 'Master of Science (MS)', 'Master of Computer Science (MCS)', 'Master of Business Administration (MBA)',
        'Master of Philosophy (MPhil)', 'Doctor of Medicine (MBBS)', 'Doctor of Philosophy (PhD)', 'Certificate', 'Bootcamp',
    ],

    /* Linked accounts of a freelancer: [name, icon, start of the address, example]. App\Support\LinkedAccount checks them. */
    'linked_accounts' => [
        'github' => ['GitHub', 'bi-github', 'https://github.com/', 'ali-khan'],
        'stackoverflow' => ['Stack Overflow', 'bi-stack-overflow', 'https://stackoverflow.com/users/', '1234567/ali-khan'],
        'linkedin' => ['LinkedIn', 'bi-linkedin', 'https://www.linkedin.com/in/', 'ali-khan'],
        'behance' => ['Behance', 'bi-behance', 'https://www.behance.net/', 'alikhan'],
        'dribbble' => ['Dribbble', 'bi-dribbble', 'https://dribbble.com/', 'alikhan'],
    ],

    /* Projects */
    'budget_types' => ['fixed' => 'Fixed price', 'hourly' => 'Hourly'],
    'project_sizes' => ['small' => 'Small', 'medium' => 'Medium', 'large' => 'Large'],
    'durations' => [
        'under_1_month' => 'Less than 1 month', '1_to_3_months' => '1 to 3 months',
        '3_to_6_months' => '3 to 6 months', 'over_6_months' => 'More than 6 months',
    ],
    'commitments' => ['part_time' => 'Less than 30 hrs/week', 'full_time' => 'More than 30 hrs/week'],
    'talent_scopes' => ['worldwide' => 'Worldwide', 'pakistan' => 'Pakistan only'],
    /* Budget filter of "Find Work", in US dollars: [from, to). */
    'budget_bands' => ['under-100' => [0, 100], '100-500' => [100, 500], '500-1000' => [500, 1000], 'over-1000' => [1000, null]],

    /* Find Talent: hourly rates in US dollars, [from, to). */
    'rate_bands' => ['under-10' => [0, 10], '10-25' => [10, 25], 'over-25' => [25, null]],

    /* Find Talent: "at least this many stars". A freelancer is "Top rated" from this average and number of reviews. */
    'rating_filter' => ['4.5' => '4.5 and up', '4' => '4 and up', '3' => '3 and up'],
    'top_rated' => ['rating' => 4.5, 'reviews' => 3],

    /* Services: price filter in US dollars, [from, to), and delivery times in days */
    'service_bands' => ['under-25' => [0, 25], '25-50' => [25, 50], '50-100' => [50, 100], 'over-100' => [100, null]],
    'delivery_times' => ['3' => 'Up to 3 days', '7' => 'Up to 7 days', '14' => 'Up to 14 days'],

    /* Proposals */
    'proposal_durations' => [
        'under_1_week' => 'Less than 1 week', '1_to_2_weeks' => '1 to 2 weeks', '2_to_4_weeks' => '2 to 4 weeks',
        '1_to_3_months' => '1 to 3 months', '3_to_6_months' => '3 to 6 months', 'over_6_months' => 'More than 6 months',
    ],
    'withdraw_reasons' => ['Scheduling conflict', 'Project scope changed', 'Applied by mistake', 'Other'],

    'language_levels' => ['Basic', 'Conversational', 'Fluent', 'Native'],

    'industries' => [
        'Textile / Handicrafts', 'Retail / E-commerce', 'Education', 'Government / Public sector',
        'NGO / Development', 'IT & Software', 'Healthcare', 'Other',
    ],

    'company_sizes' => ['Just me', '2 – 10 employees', '11 – 50 employees', '51 – 200 employees', '200+ employees'],

    /* Profile strength: points add up to 100. Identity verification joins this list with the KYC module. */
    'strength' => [
        'photo' => ['label' => 'Add a profile photo', 'points' => 10, 'section' => 'photo'],
        'title' => ['label' => 'Title, rate & location', 'points' => 10, 'section' => 'intro'],
        'overview' => ['label' => 'Write an overview', 'points' => 15, 'section' => 'overview'],
        'skills' => ['label' => 'Add at least 5 skills', 'points' => 10, 'section' => 'skills'],
        'portfolio' => ['label' => 'Add 3 portfolio projects', 'points' => 15, 'section' => 'portfolio'],
        'employment' => ['label' => 'Add employment history', 'points' => 10, 'section' => 'employment'],
        'education' => ['label' => 'Add education', 'points' => 10, 'section' => 'education'],
        'certs' => ['label' => 'Add a certification', 'points' => 10, 'section' => 'certs'],
        'jobs' => ['label' => 'Complete your first job', 'points' => 10, 'section' => null], // not a part of the profile to fill in
    ],

    'limits' => [
        'skills_min' => 3, 'skills_max' => 15, 'portfolio' => 12, 'portfolio_images' => 10, 'portfolio_skills' => 10,
        'project_skills' => 10,
        'files' => 5, 'files_mb' => 25,                     // attachments of a project or a proposal
        'milestones' => 20,
        'services' => 10, 'service_packages' => 3, 'service_features' => 10, 'service_images' => 5, 'service_skills' => 5, 'service_faqs' => 6,
        'experiences' => 20, 'educations' => 10, 'certifications' => 20, 'languages' => 15,
    ],

    // After a contract ends its chat closes; this many days later its messages and the files shared in it are deleted
    'chat_keep_days' => 30,

    // A contract can be reported to the iWork4Sindh team while it runs and this many days after it ends
    'report_days' => 30,

    // Notifications (on the site, for users and admins) are deleted this many days after they were sent, read or not
    'notifications_keep_days' => 10,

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
