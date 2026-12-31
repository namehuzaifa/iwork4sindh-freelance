<?php

use App\Support\Identity;

/*
 * The website settings of the admin panel (Website > Site settings) and what they are until an admin changes them.
 * App\Support\Site reads them: site('name'). Adding a field here is enough to show, check and save it.
 *
 * field => [type, label, default, options]
 * Types: text, textarea (short, without formatting), rich (editor), url, email, tel, number, toggle, color, select, font, image, faq.
 * Options: help, max, min, step, required, choices (select), config (also written to this Laravel setting),
 *          width (image, in pixels), format (image: webp, png, jpg).
 */

$faq = fn (array ...$rows) => array_map(fn ($row) => ['q' => $row[0], 'a' => $row[1]], $rows);

return [
    'groups' => [
        'general' => ['General', 'bi-sliders', 'Name, contact details, links and the notice bar', [
            'Name' => [
                'name' => ['text', 'Site name', 'iWork4Sindh', ['required' => true, 'max' => 40, 'help' => 'Used in the header, page titles, messages and emails.']],
                'product' => ['text', 'Label next to the logo', 'Freelancing', ['max' => 24, 'help' => 'The small tag beside the logo. Leave empty to hide it.']],
                'footer_about' => ['textarea', 'Text under the logo in the footer', 'A freelance marketplace built for Sindh and open to the world, by iWork4Sindh.', ['max' => 300]],
                'owner' => ['text', 'Owner', 'Information Department, Government of Sindh', ['max' => 100, 'help' => 'Shown in the last line of every page.']],
            ],
            'Contact' => [
                'phone' => ['tel', 'Phone', '021-99336078', ['max' => 30]],
                'contact_email' => ['email', 'Email', '', ['max' => 150, 'help' => 'Shown on the contact page. Everyone can see it.']],
                'whatsapp' => ['url', 'WhatsApp link', 'https://wa.me/923268036829', ['max' => 200, 'help' => 'https://wa.me/ and the number with country code, without + or spaces.']],
                'whatsapp_button' => ['toggle', 'Show the round WhatsApp button on information pages', true],
                'address' => ['textarea', 'Office address', '', ['max' => 200]],
            ],
            'Social media and apps' => [
                'facebook' => ['url', 'Facebook', 'https://www.facebook.com/iwork4sindh', ['max' => 200, 'help' => 'Leave a link empty to hide its icon.']],
                'instagram' => ['url', 'Instagram', 'https://www.instagram.com/iwork4sindh', ['max' => 200]],
                'twitter' => ['url', 'X / Twitter', 'https://www.twitter.com/iwork4sindh', ['max' => 200]],
                'linkedin' => ['url', 'LinkedIn', '', ['max' => 200]],
                'youtube' => ['url', 'YouTube', '', ['max' => 200]],
                'tiktok' => ['url', 'TikTok', '', ['max' => 200]],
                'play_store' => ['url', 'Google Play app', 'https://play.google.com/store/apps/details?id=com.sindh.iworkforsindh', ['max' => 200]],
                'app_store' => ['url', 'App Store app', 'https://apps.apple.com/pk/app/iwork4sindh/id6745734134', ['max' => 200]],
                'program_label' => ['text', 'Button in the top bar', 'Apply For Pink Scooty', ['max' => 40, 'help' => 'On the contact, FAQ, terms and privacy pages. Leave empty to hide it.']],
                'program_url' => ['url', 'Link of that button', 'https://smta.gos.pk/pink-scooty-registration', ['max' => 300]],
            ],
            'Notice bar' => [
                'notice_on' => ['toggle', 'Show a notice above the header on every page', false],
                'notice_text' => ['text', 'Text', '', ['max' => 160]],
                'notice_link' => ['text', 'Link', '', ['max' => 300, 'help' => 'Optional. A page of this site (/find-work) or a full address (https://…).', 'link' => true]],
                'notice_label' => ['text', 'Text of the link', '', ['max' => 40]],
                'notice_tone' => ['select', 'Colour', 'blue', ['choices' => ['blue' => 'Blue', 'green' => 'Green', 'yellow' => 'Yellow', 'red' => 'Red']]],
            ],
            'Parts of the site' => [
                'services_page' => ['toggle', 'Give services their own page', false, ['help' => 'Off: services are only on the profile of each freelancer. On: also a “Services” list in Find Talent, in the menu and on the home page.']],
            ],
        ]],

        'branding' => ['Branding', 'bi-palette', 'Logo, colours and fonts', [
            'Logo' => [
                'logo' => ['image', 'Logo', '', ['width' => 800, 'help' => 'PNG with a transparent background, wide rather than tall.', 'fallback' => 'images/logo-wordmark.png']],
                'logo_dark' => ['image', 'Logo for dark backgrounds', '', ['width' => 800, 'dark' => true, 'help' => 'For the footer. Without one, the logo above is shown in white.']],
                'logo_height' => ['number', 'Height of the logo in the header (pixels)', 20, ['min' => 14, 'max' => 44]],
                'favicon' => ['image', 'Browser icon', '', ['width' => 256, 'format' => 'png', 'help' => 'Square, at least 128 × 128. The small picture in the browser tab.', 'fallback' => 'images/favicon.png']],
            ],
            'Colours' => [
                'color_primary' => ['color', 'Main colour', '#0A65CC', ['help' => 'Buttons, links and the dark parts of the page. White text must stay readable on it.']],
                'color_accent' => ['color', 'Second colour', '#0BA02C', ['help' => 'Amounts, success messages and check marks.']],
            ],
            'Text' => [
                'font_body' => ['font', 'Font of the text', 'Inter'],
                'font_heading' => ['font', 'Font of the headings', '', ['empty' => 'As designed (Fraunces on the home page)']],
                'font_size' => ['select', 'Size of the text', '100', ['choices' => ['94' => 'Smaller', '100' => 'Normal', '106' => 'Larger', '112' => 'Largest']]],
                'corners' => ['select', 'Corners', 'round', ['choices' => ['square' => 'Almost square', 'round' => 'Round', 'soft' => 'Very round']]],
            ],
        ]],

        'home' => ['Home page', 'bi-house', 'Texts, picture and sections of the home page', [
            'First screen' => [
                'hero_pill' => ['text', 'Small label', 'Freelancing by iWork4Sindh', ['max' => 60]],
                'hero_title' => ['text', 'Headline', 'Hire great talent.', ['required' => true, 'max' => 60]],
                'hero_accent' => ['text', 'Second line, in colour', 'Find work worldwide.', ['max' => 60]],
                'hero_text' => ['textarea', 'Text', 'A marketplace built for Sindh and open to the world — post a project, compare proposals and work together in one place.', ['max' => 300]],
                'hero_image' => ['image', 'Picture', '', ['width' => 1200, 'format' => 'jpg', 'help' => 'Portrait, about 1000 × 1200.', 'fallback' => 'images/home/hero.jpg']],
            ],
            'Sections' => [
                'home_stats' => ['toggle', 'Numbers under the first screen', true],
                'home_gov' => ['toggle', '“Powered by” and app buttons', true],
                'home_categories' => ['toggle', 'Categories', true],
                'home_paths' => ['toggle', 'For clients / for freelancers', true],
                'home_how' => ['toggle', 'How it works', true],
                'home_band' => ['toggle', 'Dark band', true],
                'home_talent' => ['toggle', 'Top rated freelancers', true],
                'home_projects' => ['toggle', 'Latest projects', true],
                'home_faq' => ['toggle', 'Questions', true],
                'home_cta' => ['toggle', 'Last call to sign up', true],
            ],
            'Dark band' => [
                'band_title' => ['text', 'Headline', 'Local talent, global clients — without leaving home.', ['max' => 100]],
                'band_text' => ['textarea', 'Text', 'Work from Karachi, Hyderabad, Sukkur or a village with a good connection. Set your rate in rupees, invoice a client in dollars, and keep the whole project in one workspace.', ['max' => 400]],
            ],
            'Last call to sign up' => [
                'cta_title' => ['text', 'Headline', 'Ready to start your next project?', ['max' => 100]],
                'cta_text' => ['textarea', 'Text', 'Create a free account as a client or a freelancer. It takes a couple of minutes, and you can create the other kind of account later.', ['max' => 400]],
            ],
            'Questions on the home page' => [
                'home_questions' => ['faq', 'Questions and answers', $faq(
                    ['Does it cost anything to join?', 'No. Creating an account, building a profile and browsing projects are all free. You only agree a price with the other side of a project. iWork4Sindh does not take a commission or process payments.'],
                    ['Can I be both a client and a freelancer?', 'Yes, but they are separate accounts with separate dashboards. Sign up for the second one with a different email address whenever you need it.'],
                    ['How do I get paid, and in which currency?', 'You set your rate in the currency you prefer — Pakistani rupees, US dollars or euros — and clients see it in that currency. Agreeing and sending the money itself stays between you and your client.'],
                    ['Do I need to be in Sindh to use it?', 'No. The platform is built for Sindh and backed by the Government of Sindh, but clients and freelancers can be anywhere in the world.'],
                )],
            ],
        ]],

        'pages' => ['Page texts', 'bi-file-text', 'FAQ, contact page, terms and privacy policy', [
            'Contact page' => [
                'contact_title' => ['text', 'Headline', 'Discover the Latest Govt Jobs and Career Paths in Pakistan', ['max' => 120]],
                'contact_text' => ['rich', 'Text', "We at iWork4Sindh are dedicated to assisting job seekers in locating suitable openings and establishing prosperous careers. Our platform, created by the Government of Sindh’s Information Department, offers free access to thousands of jobs in Pakistan, including the most recent government and private sector openings.\n\nWe value openness. There are no hidden fees or subscriptions — just a dependable, quick, and easily navigable job portal that links employers and job seekers. By giving us your opinions and recommendations, you help us keep creating a platform that genuinely empowers young people in Sindh and beyond.", ['max' => 6000]],
            ],
            'FAQ page' => [
                'faq' => ['faq', 'Questions and answers', $faq(
                    ['What is iWork4Sindh?', 'iWork4Sindh is a free job portal and professional networking platform designed to connect job seekers with private and government job opportunities. It also offers skill development through short courses to help the youth of Sindh progress and grow professionally.'],
                    ['Who can use iWork4Sindh?', 'The platform is open to all job seekers, job providers, fresh graduates, young professionals, and employers looking to hire talented individuals.'],
                    ['Is iWork4Sindh free to use?', 'Yes, iWork4Sindh is completely free for job seekers and job providers. There are no hidden charges for posting jobs, applying for jobs, or using any features of the platform.'],
                    ['How can I register as a job seeker?', 'Click on the “Sign Up” button, select “Candidate,” and fill in your details, such as your name, email, phone number, and password. Once registered, you can create your profile and upload your resume.'],
                    ['What types of jobs are available on iWork4Sindh?', 'The platform features private and government job listings across various industries, including IT, education, healthcare, engineering, marketing, and more.'],
                    ['Can I apply for government jobs through iWork4Sindh?', 'Yes, iWork4Sindh provides early access to government job listings, ensuring you have ample time to apply.'],
                    ['How do I apply for a job?', 'After registering, log in to your account, browse the job listings, and click on the “Apply” button for the job you’re interested in. Follow the application instructions provided in the job description.'],
                    ['How can I delete my iWork4Sindh account?', "Click on the “Sign In” button found in the menu.\nLog in using your username and password.\nAfter logging in, you will land on the dashboard.\nOn the left tab, click on “Settings”.\nOpen “Account Settings”.\nScroll to the bottom of the page and click on “Close Account”."],
                )],
            ],
            'Terms and privacy' => [
                'terms' => ['rich', 'Terms & Conditions', '', ['max' => 60000, 'rows' => 14, 'view' => 'pages._terms', 'help' => 'Each heading becomes a line of the list beside the text. The undertaking that people sign is separate and does not change.']],
                'privacy' => ['rich', 'Privacy Policy', '', ['max' => 60000, 'rows' => 14, 'view' => 'pages._privacy']],
            ],
        ]],

        'marketplace' => ['Marketplace', 'bi-shop', 'Exchange rates, badges, identity checks and how long things are kept', [
            'Exchange rates' => [
                'rate_usd' => ['number', 'Rupees for 1 US dollar', 276, ['required' => true, 'min' => 1, 'max' => 100000, 'step' => 0.01, 'config' => 'marketplace.currencies.USD.pkr', 'help' => 'Only used to compare and add up amounts in different currencies. An agreed amount never changes.']],
                'rate_eur' => ['number', 'Rupees for 1 euro', 298, ['required' => true, 'min' => 1, 'max' => 100000, 'step' => 0.01, 'config' => 'marketplace.currencies.EUR.pkr']],
            ],
            '“Top rated” badge' => [
                'top_rating' => ['number', 'Average rating from', 4.5, ['required' => true, 'min' => 1, 'max' => 5, 'step' => 0.1, 'config' => 'marketplace.top_rated.rating']],
                'top_reviews' => ['number', 'Number of reviews from', 3, ['required' => true, 'min' => 1, 'max' => 100, 'config' => 'marketplace.top_rated.reviews']],
            ],
            'Limits' => [
                'max_services' => ['number', 'Services one freelancer can offer', 10, ['required' => true, 'min' => 1, 'max' => 50, 'config' => 'marketplace.limits.services']],
                'max_portfolio' => ['number', 'Portfolio projects of one freelancer', 12, ['required' => true, 'min' => 3, 'max' => 60, 'config' => 'marketplace.limits.portfolio']],
            ],
            'Contracts' => [
                'auto_end_days' => ['number', 'Days until a finished contract ends by itself', 7, ['required' => true, 'min' => 1, 'max' => 90, 'config' => 'marketplace.auto_end_days', 'help' => 'Counted from the day the last milestone was approved. Hourly contracts have no milestones and never end by themselves.']],
            ],
            'Identity checks (KYC)' => [
                'identity_mode' => ['select', 'Identity verification', 'optional', ['choices' => Identity::MODES, 'config' => 'marketplace.identity.mode', 'help' => 'Required: a freelancer sends a CNIC or passport before the first bid, and a contract starts only when both sides are verified. Running contracts go on.']],
                'identity_days' => ['number', 'Days the documents stay after the decision', 30, ['required' => true, 'min' => 1, 'max' => 365, 'config' => 'marketplace.identity.keep_days', 'help' => 'Then the pictures, name, number and date of birth are deleted for good. The result and the last 4 digits stay.']],
            ],
            'How long things are kept' => [
                'chat_days' => ['number', 'Days a chat stays after its contract ended', 30, ['required' => true, 'min' => 1, 'max' => 365, 'config' => 'marketplace.chat_keep_days', 'help' => 'Then its messages and files are deleted for good.']],
                'notice_days' => ['number', 'Days a notification stays', 10, ['required' => true, 'min' => 1, 'max' => 365, 'config' => 'marketplace.notifications_keep_days']],
                'activity_days' => ['number', 'Days the activity of users stays in the log', 365, ['required' => true, 'min' => 30, 'max' => 3650, 'config' => 'marketplace.activity_keep_days', 'help' => 'Logins, bids, projects and the rest, with the IP address. What admins do is never deleted.']],
                'report_days' => ['number', 'Days a contract can be reported after it ended', 30, ['required' => true, 'min' => 1, 'max' => 365, 'config' => 'marketplace.report_days']],
            ],
        ]],
    ],

    /* Fonts from Google: name => [weights Google has, what to use while it loads] */
    'fonts' => [
        'Inter' => ['400;500;600;700;800', 'sans-serif'], 'Poppins' => ['400;500;600;700;800', 'sans-serif'],
        'Roboto' => ['400;500;600;700;800', 'sans-serif'], 'Open Sans' => ['400;500;600;700;800', 'sans-serif'],
        'Lato' => ['400;700;900', 'sans-serif'], 'Montserrat' => ['400;500;600;700;800', 'sans-serif'],
        'Nunito' => ['400;500;600;700;800', 'sans-serif'], 'Raleway' => ['400;500;600;700;800', 'sans-serif'],
        'Work Sans' => ['400;500;600;700;800', 'sans-serif'], 'DM Sans' => ['400;500;600;700;800', 'sans-serif'],
        'Manrope' => ['400;500;600;700;800', 'sans-serif'], 'Plus Jakarta Sans' => ['400;500;600;700;800', 'sans-serif'],
        'Source Sans 3' => ['400;500;600;700;800', 'sans-serif'], 'Rubik' => ['400;500;600;700;800', 'sans-serif'],
        'Outfit' => ['400;500;600;700;800', 'sans-serif'], 'Noto Sans' => ['400;500;600;700;800', 'sans-serif'],
        'IBM Plex Sans' => ['400;500;600;700', 'sans-serif'], 'Fraunces' => ['400;500;600;700;800', 'serif'],
        'Merriweather' => ['400;500;600;700;800', 'serif'], 'Lora' => ['400;500;600;700', 'serif'],
        'Playfair Display' => ['400;500;600;700;800', 'serif'], 'Noto Serif' => ['400;500;600;700;800', 'serif'],
    ],

    /* Website > SEO: the fields above the list of pages */
    'seo' => [
        'Search engines' => [
            'seo_index' => ['toggle', 'Show the website in search engines', true, ['help' => 'Off: Google and others are asked to leave out every page. Useful while you are still testing.']],
            'seo_ending' => ['text', 'End of every page title', '', ['max' => 60, 'help' => 'For example “Find Work | iWork4Sindh Freelancing”. Empty: the name of the site.']],
            'share_image' => ['image', 'Picture when a page is shared', '', ['width' => 1200, 'format' => 'jpg', 'help' => '1200 × 630. For WhatsApp, Facebook and X. Profiles, services and portfolio projects show their own picture.']],
            'robots_extra' => ['textarea', 'Extra lines for robots.txt', '', ['max' => 2000, 'rows' => 3, 'mono' => true, 'help' => 'For example: Disallow: /find-work?*']],
        ],
        'Verification and statistics' => [
            'google_verification' => ['text', 'Google Search Console', '', ['max' => 120, 'code' => 'content', 'help' => 'The code of the “HTML tag” method. You can paste the whole tag.']],
            'bing_verification' => ['text', 'Bing Webmaster Tools', '', ['max' => 120, 'code' => 'content']],
            'google_analytics' => ['text', 'Google Analytics', '', ['max' => 30, 'pattern' => '/^G-[A-Z0-9]{4,20}$/', 'placeholder' => 'G-XXXXXXXXXX']],
            'google_tag_manager' => ['text', 'Google Tag Manager', '', ['max' => 30, 'pattern' => '/^GTM-[A-Z0-9]{4,20}$/', 'placeholder' => 'GTM-XXXXXXX']],
            'meta_pixel' => ['text', 'Meta (Facebook) Pixel', '', ['max' => 30, 'pattern' => '/^\\d{6,20}$/', 'placeholder' => '1234567890']],
        ],
    ],

    /* Website > SEO. Pages: route => [name, title, description]; an admin can change both and hide the page. */
    'seo_pages' => [
        'home' => ['Home page', 'Hire talent, find work', 'Hire freelancers and find freelance work worldwide. Post a project, compare proposals and work together in one place, free of charge.'],
        'find-work' => ['Find Work', 'Find Work', 'Browse freelance projects from clients in Pakistan and around the world.'],
        'find-talent' => ['Find Talent', 'Find Talent', 'Find and invite freelancers from Pakistan and around the world.'],
        'services' => ['Services', 'Services', 'Ready-made services from freelancers in Pakistan and around the world, at a fixed price and with a delivery time.'],
        'guide' => ['How it works', 'How it works', 'How to hire a freelancer or find freelance work, step by step: profile, proposals, contract, milestones and reviews.'],
        'faq' => ['FAQ', 'FAQ', 'Answers to common questions about using the website.'],
        'contact' => ['Contact', 'Contact Us', 'Questions, feedback or suggestions? Write to us or call.'],
        'terms' => ['Terms & Conditions', 'Terms & Conditions', 'The terms and conditions for using the website.'],
        'privacy' => ['Privacy Policy', 'Privacy Policy', 'What information we collect, how we use it and how we protect it.'],
        'login' => ['Log in', 'Log in', 'Log in to your account.'],
        'signup' => ['Sign up', 'Sign up', 'Create a free account as a client or a freelancer.'],
    ],

    /* Pages made from what people enter: route => [name, title, description, words in {brackets} that can be used] */
    'seo_templates' => [
        'freelancers.show' => ['Freelancer profile', '{name} — {title}', '{about}', ['name', 'title', 'about', 'location', 'skills', 'rate', 'site']],
        'freelancers.portfolio' => ['Portfolio project', '{title} by {name}', '{about}', ['title', 'name', 'about', 'site']],
        'services.show' => ['Service', '{title}', '{about}', ['title', 'about', 'name', 'price', 'category', 'site']],
        'projects.show' => ['Project', '{title}', '{about}', ['title', 'about', 'category', 'budget', 'location', 'site']],
        'clients.show' => ['Client profile', '{name}', '{about}', ['name', 'about', 'location', 'industry', 'site']],
    ],
];
