# ربط النانو بتطبيق العميل

نسخة الربط الأولى مع Smart Fabric. يلزم تشغيل migration ثم `php artisan db:seed --class=NanoSeeder` مرة واحدة على قاعدة البيئة المقصودة. إعادة تشغيل السيدر تحفظ التعديلات. التبويب والحرير والكوبون التجريبي NANO20 معطلة افتراضيًا. راجع مدينة الرياض والصور والأسعار والفترات من تبويب «النانو» في الإعدادات العامة، وأقسام ومنتجات النانو، وفترات التوصيل ← النوع «النانو» قبل التفعيل. الفترات المقترحة حسب القسم والمدينة والتواريخ المدخلة، بتوقيت الرياض، ولا تحجز سعة مؤكدة.

## التصفح والإرسال

- استخدم `nano_tab` و`nano_allowed_payment_methods` ضمن بيانات إعدادات التطبيق. جميع المسارات أدناه تحت `/api/client` مع توكن العميل و`Accept: application/json`.
- `GET nano/home?address_id=...` يعيد `data.enabled, cities, covered, contact_message, max_photos, banner, sliders, services`. تأتي مصفوفة sliders من بانرات التطبيق من نوع النانو. استخدم image أو image_en حسب اللغة وlink عند الضغط. حقل banner يحمل صورة أول سلايد للتوافق. العنوان اختياري، وغيابه يجعل covered فارغًا. حدد الشاشة بواسطة service. اقرأ أسماء وصور الأصناف من الاستجابة ولا تثبت المعرّفات في التطبيق.
- `GET nano/slots?service=carpet&address_id=...` يعيد مصفوفة فترات. أرسل نص الفترة المختار كما وصل. يتحقق السيرفر من المدينة وملكية العنوان دون اشتراط أن الحي مخدوم للغسيل.
- `POST nano/orders` يأخذ ترويسة `Idempotency-Key` بصيغة UUID ثابتة عند إعادة إرسال نفس الطلب. استخدم مفتاحًا جديدًا لطلب آخر. إرسال محتوى مختلف بنفس المفتاح يعيد 409. لا تطلب وسيلة دفع عند هذه الخطوة.

مثال توضيحي. استبدل الأرقام والموعد بقيم من استجابة التطبيق.

```json
{
  "service": "carpet",
  "address_id": 42,
  "slot": "2027-01-02 12:00-15:00",
  "phone_share_consent": true,
  "items": [
    {"product_id": 35, "height": 3, "width": 2},
    {"product_id": 36, "height": 2, "width": 1.5}
  ],
  "analytics_context": {
    "checkout_id": "53ec8b65-9062-4b0b-948d-a3fe08b0df5b",
    "platform": "android",
    "app_instance_id": "example"
  }
}
```

| service | الحقول في كل بند | معنى السعر |
|---|---|---|
| furniture | product_id, quantity | تقديري للقطعة |
| carpet | product_id, height, width | تقديري للمتر المربع، كل سجادة بند مستقل |
| marble | product_id لكل سطح | إرشادي أو بعد المعاينة |
| thermal | product_id لبند واحد مع facades على مستوى الطلب | العدد التقريبي لا يدخل في حساب المساحة |

اطلب موافقة صريحة على مشاركة بيانات التواصل مع فريق الخدمة. يمكن إرسال note وملفات attachments[] باستخدام multipart مع مفاتيح مثل items[0][product_id]. الصور JPEG أو PNG أو WebP حتى 5 ميغابايت لكل ملف. روابط original.photos تتطلب توكن المالك.

## المراجعة والدفع

1. استخدم `GET orders?type=nano` لقائمة النانو و`GET orders/{id}` للتفاصيل. يظهر اختيار العميل في original، والقياسات النهائية في quote.lines. راقب history وinspection_at. لا تعرض زر الدفع قبل awaiting_approval.
2. عند إشعار العرض حدّث تفاصيل الطلب. اعرض السعر شامل الضريبة وموعد التنفيذ والملاحظات. أرسل `POST nano/orders/{id}/preview` مع quote_id وmethod وcoupon_code اختياريًا. يعيد gross وdiscount وtotal وtax.
3. حدّد طريقة الدفع من الوسائل المفعّلة. أرسل `points_amount` كعدد نقاط صحيح و`wallet_amount` بالريال عند استخدامهما. تعيد المعاينة قيمة النقاط بالريال في `points_value` والمتبقي في `card_amount`. مع `method=wallet` وغياب مبلغ المحفظة يغطي الرصيد المتبقي بعد النقاط. مع `method=points` يجب أن تغطي النقاط كامل الصافي. مع `method=card` تُخصم الأرصدة المطلوبة ويُدفع المتبقي إلكترونيًا.
4. أرسل نفس الحقول إلى `POST nano/orders/{id}/approve` مع `expected_total` من المعاينة. عند جمع البطاقة مع المحفظة أو النقاط أرسل أيضًا `expected_card_amount` من المعاينة. مثال لعرض قيمته 400 ريال بعد الخصم، إذا كانت 1000 نقطة تساوي 10 ريالات.

```json
{"quote_id":12,"method":"card","wallet_amount":100,"points_amount":1000,"expected_total":400,"expected_card_amount":290}
```

5. عند 409 حدّث العرض واطلب موافقة جديدة. عند 422 راجع المدخلات والرصيد. إذا كانت `state=paid` حدّث الطلب مباشرة. إذا كانت `state=paying` افتح `payment_url` قبل `start_by` واسترجع الطلب عند العودة. إعادة الاعتماد أثناء الدفع تعيد المحاولة نفسها. الرجوع من المتصفح لا يثبت الدفع.
6. مهلة بدء الدفع 15 دقيقة. إذا لم تُرسل المحاولة للبوابة، تعيد المهمة الدورية العرض إلى `open` وتحرّر الأرصدة في أول دورة بعد المهلة. بعد الإرسال لا تعتبر انتهاء المهلة فشلًا. انتظر التحقق من البوابة، وحدّث تفاصيل الطلب قبل إعادة المحاولة. الفشل أو الإلغاء أو انتهاء الفاتورة المؤكد يعيد العرض إلى `open`. عند النجاح يتغير الطلب إلى `confirmed` ثم `in_the_way` ثم `started` ثم `finished`.

## التتبع التسويقي

أرسل حدثًا واحدًا إلى `POST analytics/checkout-events` مع event_id من نوع UUID لكل حدث، وcheckout_id ثابت للرحلة، وmain_section بقيمة nano، وnano_service وplatform وapp_instance_id وفق موافقة المستخدم. أعد نفس event_id عند إعادة المحاولة. مرّر checkout_id ومعلومات الإسناد المدعومة في analytics_context مع إنشاء الطلب.

| موضع الحدث | event_name | حقول اختيارية |
|---|---|---|
| فتح التبويب والخدمة وإضافة صنف | view_item_list, view_item, add_to_cart | product_id, quantity |
| تفاصيل الطلب والتغطية والموعد | nano_details_view, coverage_checked, checkout_blocked, slot_selected | city_id, district_id, block_reason |
| مراجعة عرض فعلي واختيار الدفع | begin_checkout, coupon_applied, add_payment_info | cart_value, cart_item_count, payment_method |
| أذونات الإشعارات وفتحها | push_prompt_shown, push_prompt_result, push_opened | prompt_result من granted أو denied أو dismissed |

السيرفر يسجّل generate_lead وorder_created بعد الإنشاء، وnano_status_changed وتحديثات الدفع والخصم. يسجل purchase مرة واحدة لكل وجهة عند اكتمال التنفيذ وتطابق التحصيل مع الفاتورة. لا ترسل purchase أو generate_lead من التطبيق، ولا ترسل بيانات الاتصال أو الصور أو الملاحظات في الأحداث. يستخدم الربط الحالي طابور GA4 وBranch. تحقق من إعدادات القنوات وتشغيل عامل الإرسال في بيئة الاختبار قبل الإطلاق.
