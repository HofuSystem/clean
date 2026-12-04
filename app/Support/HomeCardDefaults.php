<?php

namespace App\Support;

class HomeCardDefaults
{
    public static function all(): array
    {
        return [
            ['home-why-item', 'طلبك يُغسل لحاله', 'Washed on its own', 'طلب كل عميل يُغسل لحاله، وما يختلط مع غيره', "Every customer's order is washed separately, never mixed with others", '', '', 'fa-solid fa-shirt'],
            ['home-why-item', 'تفضيلاتك عند الطلب', 'Your preferences', 'تحدد اللي تحبه، ونطبقه على كل طلب', 'Choose what you like, and we apply it every time', 'النشا|معطّرنا الخاص', 'Starch|Signature fragrance', 'fa-solid fa-wand-magic-sparkles'],
            ['home-why-item', 'فحص قبل التسليم', 'Pre-delivery check', 'كي بالبخار، وفحص كل قطعة قبل التغليف', 'Steam ironing and quality check before packing', '', '', 'fa-solid fa-check'],
            ['home-why-item', 'كل غسيل بيتك', 'All home laundry', 'من مكان واحد، وبنفس التطبيق', 'From one place, in one app', 'ملابس|مفروشات السرير|بطانيات|سجاد|أحذية', 'Clothes|Bedding|Blankets|Carpets|Shoes', 'fa-solid fa-house'],
            ['home-app-item', 'المحفظة الذكية', 'Smart wallet', 'ادفع 440 ريال واحصل على رصيد 500، وفّر حتى 13%', 'Pay SAR 440 and get SAR 500 credit, save up to 13%', '', '', 'fa-solid fa-wallet'],
            ['home-app-item', 'ادعُ صديقك', 'Invite a friend', '30 ريال لك إذا صديقك سوّى أول طلب', 'Get SAR 30 when your friend places their first order', '', '', 'fa-solid fa-user-plus'],
            ['home-app-item', 'نقاط الولاء', 'Loyalty points', 'كل ريال = نقطة، وكل 1000 نقطة = 10 ريال خصم من طلبك', 'Every SAR = 1 point, and every 1000 points = SAR 10 off your order', '', '', 'fa-solid fa-star'],
            ['home-app-item', 'تتبع حالة الطلب', 'Order tracking', 'تعرف وين وصل طلبك خطوة بخطوة، من الاستلام حق التسليم', 'Track where your order is step by step, from pickup to delivery', '', '', 'fa-solid fa-box'],
            ['home-app-item', 'شفافية الأسعار', 'Price transparency', 'تعرف تكلفة كل قطعة قبل الطلب', 'See the cost of every item before you order', '', '', 'fa-solid fa-tag'],
        ];
    }
}
