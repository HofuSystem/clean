<?php

namespace App\Support;

class GiftContentDefaults
{
    public static function all(): array
    {
        return [
            'gift-occasion-item' => [
                ['زواج', 'Wedding'], ['خطوبة', 'Engagement'], ['حب', 'Love'], ['تخرج ونجاح', 'Graduation'],
                ['ترقية', 'Promotion'], ['مولود جديد', 'New baby'], ['يوم ميلاد', 'Birthday'], ['زيارة مريض', 'Get well soon'],
                ['تهنئة بمنزل جديد', 'New home'], ['شكر وتقدير', 'Thank you'], ['اعتذار', 'Sorry'], ['عيد', 'Eid'],
                ['اليوم الوطني', 'National Day'], ['بدون مناسبة', 'Just because'],
            ],
            'gift-step-item' => [
                ['اختر الباقة', 'Pick a bouquet', 'من قسم الهدايا في التطبيق', 'From the Gifts section in the app'],
                ['حدد المستلم', 'Set the recipient', 'لك أو لغيرك، باسمك أو بدون اسم', 'You or someone else, named or anonymous'],
                ['اكتب البطاقة واختر الموعد', 'Card and timing', 'رسالتك على البطاقة، واليوم والفترة', 'Your message on the card, plus day and slot'],
                ['نوصلها بعناية', 'Delivered with care', 'تغليف أنيق في الوقت اللي اخترته', 'Elegant wrapping at the time you chose'],
            ],
            'gift-faq-item' => [
                ['كيف أطلب هدية؟', 'How do I order a gift?', 'من تطبيق كلين ستيشن فقط، من قسم الهدايا', 'In the Clean Station app only, from the Gifts section'],
                ['أقدر أرسل الهدية بدون ما يعرف المستلم مني؟', 'Can I send a gift anonymously?', 'نعم، تقدر تختار عدم إظهار اسمك عند الطلب', 'Yes, you can choose to hide your name when you order'],
                ['ما أعرف موقع الشخص اللي بهديه، وش أسوي؟', "I don't know the recipient's location, what do I do?", 'أضف رقم جواله في الطلب، ونتواصل معه ونأخذ الموقع منه', "Add their mobile number to the order, and we'll contact them for the location"],
                ['متى توصل الهدية؟', 'When will the gift arrive?', 'في اليوم والفترة اللي تختارها في التطبيق، والفترات كل ساعتين من 12 الظهر إلى 12 الليل', 'On the day and slot you choose in the app, with two-hour slots from 12 noon to midnight'],
                ['أقدر أطلب عن طريق الواتساب؟', 'Can I order on WhatsApp?', 'لا، الطلب من التطبيق فقط، والواتساب للتواصل مع خدمة العملاء وللاستفسارات', 'No, orders are placed in the app only, and WhatsApp is for customer service and enquiries'],
            ],
        ];
    }

    public static function features(): array
    {
        return [
            ['gift-benefit-item', 'لك أو لمن تحب', 'For you or anyone', 'اطلبها لنفسك، أو أرسلها لأي شخص تبيه', 'Order for yourself, or send it to anyone you like', 'fa-solid fa-gift'],
            ['gift-benefit-item', 'إهداء بدون اسم', 'Send anonymously', 'اختر عدم إظهار اسمك، وتبقى الهدية مفاجأة', 'Choose to hide your name and keep it a surprise', 'fa-solid fa-eye-slash'],
            ['gift-benefit-item', 'موقع المستلم', 'Recipient location', 'حدده بنفسك، أو أضف رقمه ونتواصل معه لأخذ الموقع', "Set it yourself, or add their number and we'll contact them for it", 'fa-solid fa-location-dot'],
            ['gift-benefit-item', 'بطاقة إهداء', 'Gift card', 'اكتب رسالتك، ونطبعها على بطاقة مع الهدية', 'Write your message and we print it on a card with the gift', 'fa-solid fa-pen'],
            ['gift-delivery-item', 'تاريخ ووقت التوصيل', 'Delivery date and time', 'تختار اليوم وفترة ساعتين تناسبك', 'Choose the day and a two-hour slot that suits you', 'fa-solid fa-calendar-days'],
            ['gift-benefit-item', 'الطلب من التطبيق فقط', 'Order in the app only', 'كل الباقات بأسمائها وأوصافها وأسعارها في التطبيق', 'Every bouquet with its name, description and price is in the app', 'fa-solid fa-mobile-screen'],
            ['gift-slot-item', '12 – 2 م', '12–2 pm', null, null, null],
            ['gift-slot-item', '2 – 4 م', '2–4 pm', null, null, null],
            ['gift-slot-item', '4 – 6 م', '4–6 pm', null, null, null],
            ['gift-slot-item', '6 – 8 م', '6–8 pm', null, null, null],
            ['gift-slot-item', '8 – 10 م', '8–10 pm', null, null, null],
            ['gift-slot-item', '10 م – 12 ص', '10 pm–12 am', null, null, null],
        ];
    }
}
