# قاموس بيانات المحاسبة في كلين ستيشن

**نطاق الإصدار** يدعم تحليل النشاط والمطابقة الداخلية. لا يوفّر كشف تسويات بنكية أو إشعارات دائنة مستقلة. يلزم للمطابقة البنكية كشف البنك وتقارير التسوية من بوابة الدفع. قبل الإغلاق الضريبي طابق الفواتير مع وثائق التصحيح والإشعارات المعتمدة من مصدرها. لا يكفي رصيد يومي أو حركة ردّ لإثبات أي منهما.

**العملة والوحدات** العملة المرجعية للمبالغ النقدية في هذا التكامل هي الريال السعودي (SAR). بوابة الدفع تنشئ العمليات بالريال وتتحقق منه. لا يوجد حقل currency لكل صف ولا تحويل عملات. تحقّق من وحدة القي![alt text](image.png)ود اليدوية والبيانات المستوردة تاريخياً قبل اعتمادها. الأرقام ترد كنصوص أو null. لا تستبدل القيمة الغائبة بصفر.

**المزامنة** لكل مورد id نصي ثابت داخل المورد. استخدم الزوج (resource, id). يظهر deleted_at في 14 مورداً. لا يظهر في order-adjustments وfixed-costs وdaily-financial-reports. لا تكشف المزامنة التدريجية الحذف النهائي، فطابق قائمة المعرفات بعد سحب كامل ناجح ولا تحذف قيوداً لمجرد غيابها عن صفحة.

**القيم** القاموس يشرح القيم المعروفة في كود الإصدار. احتفظ بأي قيمة جديدة أو تاريخية غير معروفة للمراجعة دون ترحيل آلي. لا تفترض أن المبالغ موجبة دائماً.

## مثال على ردّ مبلغ

عند إعادة 40 ريالاً إلى المحفظة، يمكن أن تظهر حركة طلب بقيمة `-40` من نوع `wallet` وإيداع محفظة `40` من نوع `deposit` وسبب `remaining_amount`. اربطهما عبر `wallet_transaction_id` و`id`. هما جانبان لنفس الردّ. لا تسجّل ردّين ولا تفترض وصول المبلغ إلى البطاقة.

## مثال على الفاتورة

إذا كان `total_price` يساوي 115 و`vat_amount` يساوي 15، فالمبلغ بدون الضريبة 100 ريال. لا تضف 15 مرة أخرى، ولا تجمع قيمة الفاتورة مع دفعاتها كمبيعات مستقلة.

## orders

يعامل مولّد الفواتير total_price كإجمالي شامل للضريبة. order_price قيمة البنود، وtotal_coupon قيمة الخصم لا تُطرح مرة أخرى من الإجمالي. لا تفصيل مستقل لضريبة التوصيل أو التكلفة. paid مبلغ مسجل، وpay_type لا يكفي لمعرفة توزيع السداد. cashback نسبة مئوية وpoints_amount عدد نقاط، بينما points_amount_used قيمتها بالريال. لا تعتبر حالة الطلب دليلاً على التحصيل.

يتضمن `id` و`deleted_at`.

| الحقل | القيمة | الدلالة |
|---|---|---|
| `status` | `pending_payment` | بانتظار الدفع |
| `status` | `failed_payment` | فشل الدفع |
| `status` | `cancel_payment` | إلغاء الدفع |
| `status` | `pending` | طلب قيد الانتظار |
| `status` | `receiving_driver_accepted` | قبول سائق الاستلام |
| `status` | `order_has_been_delivered_to_admin` | تسلّمت الإدارة الطلب |
| `status` | `ready_to_delivered` | جاهز للتسليم |
| `status` | `in_the_way` | في الطريق |
| `status` | `technical_accepted` | قبول الفني |
| `status` | `service_started` | بدأ تنفيذ الخدمة |
| `status` | `delivered` | تم التسليم |
| `status` | `finished` | اكتمل التنفيذ |
| `status` | `canceled` | إلغاء الطلب |
| `status` | `rejected` | رفض الطلب |
| `status` | `issue` | مشكلة قيد المعالجة |
| `type` | `clothes` | غسيل ملابس |
| `type` | `fastorder` | طلب سريع |
| `type` | `sales` | مبيعات منتجات |
| `type` | `services` | خدمات |
| `type` | `host` | ضيافة |
| `type` | `care` | عناية |
| `type` | `selfcare` | عناية ذاتية |
| `type` | `maid` | عمالة منزلية |
| `type` | `maidflex` | عمالة مرنة |
| `type` | `maidscheduled` | عمالة مجدولة |
| `type` | `maidPackage` | باقة عمالة |
| `type` | `maidoffer` | عرض عمالة |
| `pay_type` | `cash` | نقدي |
| `pay_type` | `card` | بطاقة أو دفع إلكتروني |
| `pay_type` | `wallet` | محفظة |
| `pay_type` | `contract` | عقد |
| `b2b_type` | `company` | طلب لحساب الشركة |
| `b2b_type` | `client` | طلب لعميل الشركة في سياق B2B |

## order-items

product_price سعر البند وproduct_cost تكلفته. لا يوجد فصل ضريبي للبند. راجع الكمية والأبعاد والفاتورة قبل المطابقة.

يتضمن `id` و`deleted_at`.

| الحقل | القيمة | الدلالة |
|---|---|---|
| `wash_type` | `washer` | غسالة |
| `wash_type` | `lab` | معمل |

## order-adjustments

value_delta يساوي final_total ناقص previous_total مقرباً إلى منزلتين. الموجب زيادة والسالب تخفيض في إجمالي الطلب الشامل وفق منطق الفوترة. لا يثبت الفرق حصول تحصيل أو ردّ فعلي ولا يفصل فرق الضريبة.

يتضمن `id` ولا يوجد حقل `deleted_at`.

| الحقل | القيمة | الدلالة |
|---|---|---|
| `adjustment_type` | `price_change` | تغير إجمالي الطلب |

## invoices

total_price شامل للضريبة وفق المولّد الحالي. vat_amount جزء منه يحسبه المولّد بتقريب total_price × 15 ÷ 115 لمنزلتين. اعتمد القيمة المسجّلة تاريخياً. subtotal من order_price ولا يعني صافي ما قبل الضريبة. لاستبعاد الضريبة من الإجمالي اطرح vat_amount مرة واحدة عند توفر القيمتين.

يتضمن `id` و`deleted_at`.

| الحقل | القيمة | الدلالة |
|---|---|---|
| `type` | `B2B` | فاتورة مع رقم ضريبي في المولّد الحالي |
| `type` | `B2C` | فاتورة دون رقم ضريبي في المولّد الحالي |

## order-invoices

فهرس أرقام وربط بالطلب فقط، دون مبلغ أو ضريبة. لا تسجّل مبيعات إضافية.

يتضمن `id` و`deleted_at`.

## order-transactions

amount بالريال حتى عند type=points. الموجب سداد في التدفقات المعتادة والسالب عكس أو ردّ أو إعادة فائض. قد تُعاد دفعة البطاقة إلى المحفظة فتظهر كحركة wallet سالبة. اجمع بالإشارة للمطابقة ولا تطبّق ضريبة إضافية على السداد.

يتضمن `id` و`deleted_at`.

| الحقل | القيمة | الدلالة |
|---|---|---|
| `type` | `cash` | نقدي |
| `type` | `card` | بطاقة أو دفع إلكتروني |
| `type` | `wallet` | حركة محفظة |
| `type` | `points` | المقابل النقدي للنقاط |

## payment-transactions

amount مبلغ محاولة الدفع. افصل success عن بقية الحالات وافحص succeeded_at عند توفره. قيمة fee رسوم مسجلة دون بيان ضريبتها. لا تستنتج إيداعاً بنكياً من نجاح الدفع. stage يطابق for عند إنشاء المحاولة الحالية. لا تجمع شحن المحفظة مع المبيعات.

يتضمن `id` و`deleted_at`.

| الحقل | القيمة | الدلالة |
|---|---|---|
| `status` | `pending` | محاولة قيد الانتظار |
| `status` | `success` | نجاح الدفع |
| `status` | `failed` | فشل المحاولة |
| `status` | `canceled` | إلغاء المحاولة |
| `for` | `order_payment` | دفع طلب |
| `for` | `fast_payment` | دفع سريع لمبلغ طلب قائم |
| `for` | `wallet_charge` | شحن محفظة |
| `stage` | `order_payment` | دفع طلب |
| `stage` | `fast_payment` | دفع سريع لمبلغ طلب قائم |
| `stage` | `wallet_charge` | شحن محفظة |
| `gateway` | `myfatoorah` | بوابة ماي فاتورة |
| `wallet_bucket` | `funded` | رصيد ممول يشمل ردّ المتبقي |
| `wallet_bucket` | `promotional` | رصيد ترويجي أو تعويضي |
| `wallet_bucket` | `unclassified` | مصدر غير مصنّف |

## wallet-transactions

للحركات accepted فقط، أثر deposit يساوي +abs(amount) وأثر withdraw يساوي −abs(amount) وفق توزيع الأرصدة. طابقه مع wallet_after ناقص wallet_before عند توفرهما. لا ضريبة منفصلة هنا. مصدر الرصيد لا يحدد اتجاه الحركة.

يتضمن `id` و`deleted_at`.

| الحقل | القيمة | الدلالة |
|---|---|---|
| `status` | `pending` | قيد الانتظار |
| `status` | `accepted` | مقبولة |
| `status` | `rejected` | مرفوضة |
| `type` | `deposit` | إضافة إلى الرصيد |
| `type` | `withdraw` | خصم من الرصيد |
| `wallet_bucket` | `funded` | رصيد ممول يشمل ردّ المتبقي |
| `wallet_bucket` | `promotional` | رصيد ترويجي أو تعويضي |
| `wallet_bucket` | `unclassified` | مصدر غير مصنّف |
| `transaction_type` | `charge` | شحن |
| `transaction_type` | `deposit` | إيداع |
| `transaction_type` | `withdraw` | سحب |
| `transaction_type` | `order_payment` | سداد طلب |
| `transaction_type` | `remaining_amount` | ردّ متبقٍ أو مبلغ إلغاء |
| `transaction_type` | `cashback` | استرداد ترويجي |
| `transaction_type` | `compensation_add` | إضافة تعويض |
| `transaction_type` | `promotional_add` | إضافة ترويجية |
| `transaction_type` | `reward` | مكافأة |
| `transaction_type` | `expiry_deduction` | خصم لانتهاء الصلاحية |
| `transaction_type` | `manual_admin_deduction` | خصم إداري يدوي |

## points

amount عدد نقاط. الاتجاه من operation، الإضافة تزيد والخصم ينقص. لا تجمع النقاط مع الريالات. راجع أي كمية سالبة قبل الترحيل. لا ضريبة على مستوى هذا السجل.

يتضمن `id` و`deleted_at`.

| الحقل | القيمة | الدلالة |
|---|---|---|
| `operation` | `deposit` | إضافة نقاط أو إعادتها |
| `operation` | `withdraw` | خصم نقاط |

## companies

دليل شركات دون مبالغ أو ضريبة.

يتضمن `id` و`deleted_at`.

## contracts

month_fees رسم شهري تعاقدي. لا يبيّن المورد شمول الضريبة أو التحصيل الفعلي.

يتضمن `id` و`deleted_at`.

## financials

amount قيمة الحركة كما أُدخلت، والتحقق يسمح برقم سالب. استخدم type وصاحب الحساب معاً وراجع أي سالب قبل الترحيل. لا يوجد فصل ضريبي ولا يمكن حسم الشمول من السجل.

يتضمن `id` و`deleted_at`.

| الحقل | القيمة | الدلالة |
|---|---|---|
| `type` | `owed` | مستحق، تعرضه الإدارة كدائن Credit وتدرجه تقارير التحليل ضمن التعويضات |
| `type` | `paid` | مدفوع، تعرضه الإدارة كمدين Debit |

## purchases

value_before_tax قبل الضريبة، tax_value قيمة الضريبة، value_after_tax شامل الضريبة. الإدخال الحالي يقبل الصفر والموجب. طابق مجموع الأولين مع الثالث ولا تفترض أن النظام ضمن تطابقها.

يتضمن `id` و`deleted_at`.

## purchase-items

دليل بنود دون مبالغ أو ضريبة.

يتضمن `id` و`deleted_at`.

## purchase-providers

دليل مورّدين دون مبالغ أو ضريبة.

يتضمن `id` و`deleted_at`.

## fixed-costs

amount تكلفة دورية غير سالبة في الإدخال الحالي. لا يوجد حقل يحدد شمول الضريبة. لا تعتبرها إثبات دفع لكل دورة.

يتضمن `id` ولا يوجد حقل `deleted_at`.

| الحقل | القيمة | الدلالة |
|---|---|---|
| `frequency` | `monthly` | شهري |
| `frequency` | `quarterly` | كل ثلاثة أشهر |
| `frequency` | `yearly` | سنوي |

## daily-financial-reports

ad_cost وoperating_expenses مصروفات غير سالبة في الإدخال الحالي، وشمول الضريبة غير محدد. bank_balance رصيد قد يكون سالباً، لا يُجمع عبر الأيام ولا يمثل كشف الحركات البنكية.

يتضمن `id` ولا يوجد حقل `deleted_at`.
