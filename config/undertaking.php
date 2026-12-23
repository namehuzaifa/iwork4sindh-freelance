<?php

/*
 | The "Freelancing User Undertaking": a freelancer signs it with a bid, the client when accepting the bid.
 |
 | Never edit a version that people have signed: their signature belongs to exactly that text. To change the wording,
 | add a new version below and set "current" to it. Signed contracts keep showing the version that was signed.
 */
return [
    'current' => '2026-12',

    'versions' => [
        '2026-12' => [
            'en' => [
                'language' => 'English', 'dir' => 'ltr',
                'heading' => 'No fee. No commission.',
                'text' => [
                    'I understand that iWork4Sindh only connects clients and freelancers. It charges no fee or commission and is not a party to our transactions. The other party and I are solely responsible for our dealings, including payments, refunds and any disputes.',
                    'To the extent permitted by law, iWork4Sindh is not liable for any loss arising from our dealings. I agree not to bring a claim against iWork4Sindh in any court or other forum solely because the other party failed to pay or fulfil an obligation.',
                ],
                'agree' => 'I have read and understood these terms and agree to them.',
                'labels' => ['name' => 'Name', 'signature' => 'Signature', 'date' => 'Date'],
            ],
            'ur' => [
                'language' => 'اردو', 'dir' => 'rtl',
                'heading' => 'اقرار نامہ — کوئی فیس یا کمیشن نہیں',
                'text' => [
                    'میں تسلیم کرتا ہوں کہ آئی ورک فار سندھ صرف کلائنٹ اور فری لانسر کے درمیان رابطے کی سہولت فراہم کرتا ہے۔ یہ کوئی فیس یا کمیشن نہیں لیتا اور ہمارے لین دین میں فریق نہیں ہے۔ تمام معاملات، ادائیگیوں، رقم کی واپسی اور تنازعات کی ذمہ داری صرف ہم دونوں پر ہے۔',
                    'قانون کی اجازت کی حد تک، آئی ورک فار سندھ ہمارے لین دین سے ہونے والے کسی بھی نقصان کا ذمہ دار نہیں ہے۔ مجھے یہ شرط منظور ہے کہ محض دوسرے فریق کی عدم ادائیگی یا وعدہ خلافی کی بنیاد پر میں آئی ورک فار سندھ کے خلاف کسی عدالت یا دوسرے فورم پر دعویٰ نہیں کروں گا۔',
                ],
                'agree' => 'میں نے یہ شرائط پڑھ اور سمجھ لی ہیں اور مجھے یہ منظور ہیں۔',
                'labels' => ['name' => 'نام', 'signature' => 'دستخط', 'date' => 'تاریخ'],
            ],
            'sd' => [
                'language' => 'سنڌي', 'dir' => 'rtl',
                'heading' => 'اقرار نامو — ڪا به فيس يا ڪميشن ناهي',
                'text' => [
                    'مان تسليم ڪريان ٿو ته آءِ ورڪ فار سنڌ رڳو ڪلائنٽ ۽ فري لانسر کي پاڻ ۾ رابطي جي سهولت ڏئي ٿو. اهو ڪا به فيس يا ڪميشن نٿو وٺي ۽ اسان جي ڏيتي ليتي ۾ ڌر ناهي. سمورن معاملن، ادائيگين، رقم جي واپسي ۽ تڪرارن جي ذميواري رڳو اسان ٻنهي تي آهي.',
                    'قانون جي اجازت جي حد تائين، آءِ ورڪ فار سنڌ اسان جي ڏيتي ليتي مان ٿيندڙ ڪنهن به نقصان جو ذميوار ناهي. مون کي اهو شرط قبول آهي ته رڳو ٻي ڌر جي ادائيگي نه ڪرڻ يا واعدو نه پاڙڻ جي بنياد تي مان آءِ ورڪ فار سنڌ خلاف ڪنهن به عدالت يا ٻئي فورم تي دعويٰ نه ڪندس.',
                ],
                'agree' => 'مون اهي شرط پڙهي ۽ سمجهي ورتا آهن ۽ مون کي اهي قبول آهن.',
                'labels' => ['name' => 'نالو', 'signature' => 'صحيح', 'date' => 'تاريخ'],
            ],
        ],
    ],
];
