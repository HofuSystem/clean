<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="robots" content="noindex, nofollow, noarchive">
    <title>دليل الربط المحاسبي | كلين ستيشن</title>
    <style>@include('financials::accounting.styles')</style>
</head>
<body>
@php
    $names = [
        'orders' => 'الطلبات', 'order-items' => 'بنود الطلبات', 'order-adjustments' => 'تعديلات الأسعار',
        'invoices' => 'الفواتير', 'order-invoices' => 'فهرس فواتير الطلبات', 'order-transactions' => 'حركات الطلبات',
        'payment-transactions' => 'محاولات الدفع الإلكتروني', 'wallet-transactions' => 'حركات المحفظة',
        'points' => 'نقاط الولاء', 'companies' => 'الشركات', 'contracts' => 'العقود',
        'financials' => 'الحركات المالية', 'purchases' => 'المشتريات', 'purchase-items' => 'بنود المشتريات',
        'purchase-providers' => 'الموردون', 'fixed-costs' => 'التكاليف الثابتة', 'daily-financial-reports' => 'التقارير المالية اليومية',
    ];
    $download = fn ($key) => route('accounting.docs.download', ['file' => $key], false);
@endphp
<svg style="display:none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
    <symbol id="arrow" viewBox="0 0 24 24"><path d="M12 3v13m-5-5 5 5 5-5M4 16v5h16v-5"/></symbol>
    <symbol id="copy" viewBox="0 0 24 24"><rect x="8" y="8" width="13" height="13" rx="2"/><path d="M15 5V3H3v12h2"/></symbol>
</svg>
<header>
    <div class="wrap bar">
        <img width="116" height="52" src="/newWeb/logo.png" alt="كلين ستيشن">
        <span dir="ltr">Accounting API <b>v1</b></span>
    </div>
    <div class="wrap hero">
        <div>
            <div class="flag">واجهة برمجية للقراءة فقط</div>
            <h1>دليل الربط المحاسبي</h1>
            <p>استعرض فواتير كلين ستيشن وحركات الدفع والمصروفات، واسحب السجلات التاريخية ثم تابع التغييرات من نظامك المحاسبي.</p>
            <div class="actions">
                <a class="primary" href="{{ $download('postman') }}"><svg><use href="#arrow"/></svg>تحميل مجموعة Postman</a>
                <a href="{{ $download('openapi') }}"><svg><use href="#arrow"/></svg>ملف OpenAPI</a>
            </div>
        </div>
        <div class="terminal">
            <div class="bar"><strong>عنوان الخدمة</strong><button data-copy="url"><svg><use href="#copy"/></svg>نسخ الرابط</button></div>
            <code id="url">{{ $baseUrl }}</code>
            <div class="request" dir="ltr"><b>GET</b> /invoices?limit=5</div>
            <pre>Accept: application/json
Authorization: Bearer <span>&lt;accounting_token&gt;</span></pre>
            <small>بيئة الإنتاج · يتطلب الوصول مفتاحاً منفصلاً</small>
        </div>
    </div>
</header>
<nav aria-label="أقسام الدليل"><div class="wrap">
    <a href="#start">بدء الربط</a><a href="#resources">الموارد والحقول</a><a href="#sync">المزامنة</a><a href="#finance">القواعد المالية</a><a href="#errors">الأخطاء</a>
</div></nav>
<main class="wrap">
<section id="start">
    <h2>أول طلب عبر Postman</h2>
    <ol class="steps">
        <li><strong>استورد المجموعة</strong>افتح تطبيق Postman واختر <bdi>Import</bdi> ثم حدّد ملف المجموعة الذي حمّلته. عنوان الخدمة مضبوط مسبقاً.</li>
        <li><strong>أضف المفتاح في Local Vault</strong>أنشئ سرّاً باسم <code>accounting_token</code> والصق المفتاح وحده دون كلمة <code>Bearer</code>. حدّد النطاق المسموح <code>cleanstation.app</code> فقط.</li>
        <li><strong>جرّب الاتصال</strong>افتح <bdi>Catalog</bdi> واضغط <bdi>Send</bdi>. بعد ظهور <code>200 OK</code> اختر <bdi>invoices</bdi> واضبط <code>limit</code> على 5 في <bdi>Params</bdi> ثم أرسل الطلب.</li>
    </ol>
    <p>يعرض <bdi>Catalog</bdi> أسماء الموارد والحقول. طلبات الموارد تعرض بيانات حقيقية وسرية. لا تضع المفتاح في الرابط ولا تحفظ الردود في مساحة مشتركة أو حساب تجريبي.</p>
</section>
<section id="resources">
    <div class="bar"><h2>الموارد والحقول <small>{{ count($resources) }}</small></h2>
        <a href="{{ $download('dictionary') }}"><svg><use href="#arrow"/></svg>تحميل قاموس البيانات</a>
    </div>
    <p>افتح أي مورد لمعرفة حقوله ودلالة القيم وإشارة المبلغ. أضف المسار إلى عنوان الخدمة واستخدم ترويسة التفويض نفسها.</p>
    <input hidden id="filter" type="search" aria-label="بحث في الموارد والحقول" placeholder="ابحث باسم المورد أو الحقل، مثل الفواتير أو wallet_bucket" dir="auto">
    <p id="result" role="status"></p>
    @foreach ($resources as $key => $resource)
        <details id="resource-{{ $key }}">
            <summary><strong>{{ $names[$key] ?? $key }}</strong><code><b>GET</b> /{{ $key }}</code></summary>
            <div class="inside">
                <p>{{ $resource['summary'] }}</p>
                <button data-copy="link-{{ $key }}"><svg><use href="#copy"/></svg>نسخ رابط الطلب</button>
                <code id="link-{{ $key }}" class="link">{{ $baseUrl }}/{{ $key }}?limit=5</code>
                <h3>حقول الاستجابة</h3>
                <div class="fields" dir="ltr">@foreach ($resource['fields'] as $field => $info)<code>{{ $field }}</code>@endforeach</div>
                @foreach ($resource['fields'] as $field => $info)
                    @if (isset($info['x-known-values']))
                        <h3>قيم <code>{{ $field }}</code></h3>
                        <dl>
                            @foreach ($info['x-known-values'] as $value => $meaning)
                                <dt><code>{{ $value }}</code></dt><dd>{{ $meaning }}</dd>
                            @endforeach
                        </dl>
                    @endif
                @endforeach
                @if ($resource['example'])
                    <h3>مثال توضيحي ببيانات وهمية</h3>
                    <pre>{{ json_encode($resource['example'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                @endif
            </div>
        </details>
    @endforeach
</section>
<section id="sync">
    <h2>نقل التاريخ ومزامنة التغييرات</h2>
    <p>لكل مورد مؤشر مستقل. يسحب نظامك البيانات بحد أقصى 120 طلباً في الدقيقة لكل عنوان IP. الأوقات المحلية حسب <code>meta.timezone</code>، وفي بيئة الإنتاج <code>Asia/Riyadh</code>.</p>
    <ol>
        <li>ابدأ بلا <code>since</code> أو <code>after_id</code> لاسترجاع كل السجلات المحفوظة. حجم الصفحة الافتراضي 100، ويقبل <code>limit</code> من 1 إلى 500.</li>
        <li>احتفظ مؤقتاً بقيمة <code>meta.checkpoint</code> من <strong>أول صفحة</strong>. حدّث السجل أو أضفه باستخدام اسم المورد و<code>id</code> معاً. قيم الصف نصوص أو <code>null</code>، فاحتفظ بالمعرّفات كنصوص واستخدم أعداداً عشرية للمبالغ.</li>
        <li>مرّر <code>meta.next_after_id</code> في <code>after_id</code> حتى يرجع <code>null</code>. عند الفشل أعد الصفحة نفسها. ثبّت <code>since</code> خلال الدورة.</li>
        <li>بعد حفظ كل الصفحات اعتمد مؤشر الصفحة الأولى في <code>since</code> للدورة التالية واحذف <code>after_id</code>. ابدأ فوراً بعد تحميل التاريخ ثم كل 30 ثانية مثلاً دون تداخل الدورات.</li>
    </ol>
    <pre>GET /invoices?limit=500
GET /invoices?limit=500&amp;after_id=725
GET /invoices?since=1767344280&amp;limit=500</pre>
    <p>الأرقام للتوضيح. يقبل <code>since</code> ثواني Unix حتى الوقت الحالي ويشمل لحظة البداية. يرجع المؤشر دقيقتين للخلف لتغطية التغييرات المتأخرة، فتوقّع تكرار بعض الصفوف.</p>
    <h3>الحذف وحسابات الاختبار</h3>
    <p>يشير <code>deleted_at</code> إلى حذف منطقي، وعودته إلى <code>null</code> تعني الاستعادة. لا يتوفر الحقل في <code>order-adjustments</code> و<code>fixed-costs</code> و<code>daily-financial-reports</code>. نفّذ مطابقة كاملة دورياً لرصد الحذف النهائي والتعديلات بلا توقيت. لا تتوفر كل الحالات الوسيطة.</p>
    <p>تُستبعد حسابات الاختبار المحددة والحركات المرتبطة بها. تبقى المجاميع والمصاريف المستقلة كما سُجلت. عند تغيير قائمة الاختبار أعد المطابقة الكاملة لأن تغيير التصنيف لا يرسل إشعار حذف.</p>
</section>
<section id="finance">
    <h2>قراءة الأرقام المالية</h2>
    <p>العملة المرجعية الريال السعودي <code>SAR</code>. لا يحتوي كل صف على حقل للعملة. تحقّق من وحدة القيود اليدوية والتاريخية. راجع القيم غير المعروفة قبل الترحيل ولا تستبدل البيانات الغائبة بصفر.</p>
    <h3>فاتورة بقيمة 115 ريالاً</h3>
    <p>إذا كان <code>total_price</code> يساوي 115 و<code>vat_amount</code> يساوي 15 فالصافي قبل الضريبة 100 ريال. الضريبة ضمن الإجمالي. لا تجمع الفاتورة مع دفعاتها كمبيعات إضافية.</p>
    <h3>ردّ 40 ريالاً للمحفظة</h3>
    <p>قد تظهر حركة الطلب بقيمة <bdi>−40</bdi> وإيداع المحفظة بقيمة <bdi>+40</bdi> لنفس الردّ. اربط <code>wallet_transaction_id</code> بمعرّف حركة المحفظة. قد يتكرر <code>payment_ref</code> أو يغيب، فاستخدمه للمطابقة فقط.</p>
    <aside><strong>حدود المطابقة</strong>لا تتوفر كشوف التسويات البنكية أو الإشعارات الدائنة المستقلة. طابق التحصيل مع كشف البنك وتسويات بوابة الدفع، وراجع مستندات التصحيح قبل الإغلاق الضريبي.</aside>
</section>
<section id="errors">
    <h2>الاستجابة للأخطاء</h2>
    <dl>
        <dt>401</dt><dd>تأكد من استخدام HTTPS وصلاحية المفتاح واسمه في Vault وعدم وجود مسافات زائدة.</dd>
        <dt>404</dt><dd>راجع اسم المورد والمسار في الكتالوج.</dd>
        <dt>405</dt><dd>استخدم GET. عمليات الإضافة والتعديل والحذف غير متاحة.</dd>
        <dt>422</dt><dd>راجع أسماء المعاملات وقيمها. يقبل after_id عدداً صحيحاً غير سالب.</dd>
        <dt>429</dt><dd>انتظر المدة المحددة في <code>Retry-After</code> ثم خفّف معدل الطلبات.</dd>
        <dt>5xx</dt><dd>احتفظ بالمؤشر وأعد المحاولة بفواصل متزايدة. إذا استمر الخطأ أرسل لفريق كلين ستيشن اسم المورد والوقت ورمز الاستجابة فقط.</dd>
    </dl>
</section>
</main>
<footer class="wrap bar"><span>كلين ستيشن · دليل الربط المحاسبي</span><a href="#start">العودة إلى البداية ↑</a></footer>
<script>
const filter = document.querySelector('#filter');
const entries = [...document.querySelectorAll('#resources details')];
filter.hidden = false;
filter.addEventListener('input', () => {
    const term = filter.value.trim().toLowerCase();
    let count = 0;
    for (const entry of entries) {
        entry.hidden = !entry.textContent.toLowerCase().includes(term);
        if (!entry.hidden) count++;
    }
    document.querySelector('#result').textContent = !term ? '' : count ? 'عدد النتائج ' + count : 'لا توجد نتائج. جرّب اسماً آخر.';
});
for (const button of document.querySelectorAll('[data-copy]')) {
    button.addEventListener('click', async () => {
        const target = document.getElementById(button.dataset.copy);
        try {
            await navigator.clipboard.writeText(target.textContent);
            button.lastChild.textContent = 'تم النسخ';
        } catch {
            const range = document.createRange();
            range.selectNodeContents(target);
            const selection = window.getSelection();
            selection.removeAllRanges();
            selection.addRange(range);
            button.lastChild.textContent = 'انسخ النص المحدد';
        }
    });
}
</script>
</body>
</html>
