@php $arabic = app()->getLocale() === 'ar'; @endphp
<section class="border rounded p-4 my-3">
    <h4>{{ $arabic ? 'الحقائب المعروضة في الموقع' : 'Bags displayed on the website' }}</h4>
    <p class="text-muted">{{ $arabic ? 'الاسم والسعات والأسعار مشتركة بين الرئيسية وصفحة الأسعار. افتح سجل الحقيبة لتعديل بيانات المنتج.' : 'Home and pricing share each bag’s name, capacities and prices. Open a bag to edit its product record.' }}</p>
    @if($bagCatalog['bags']->isEmpty())
        <p>{{ $arabic ? 'لا توجد حقائب نشطة.' : 'There are no active bags.' }}</p>
    @else
        <ul class="list-group">
            @foreach($bagCatalog['bags'] as $bag)
                <li class="list-group-item d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <strong>{{ $bag->name }}</strong>
                        <div class="text-muted">
                            @foreach(\App\Support\WebsiteBagPrices::options($bag, $bagCatalog['extraPrices']) as $option)
                                <span class="d-inline-block me-3">
                                    @if($option['pieces_count'] !== null)
                                        {{ $option['pieces_count'] }} {{ $arabic ? 'قطعة' : 'pcs' }} ·
                                    @endif
                                    {{ $option['price'] }} {{ $arabic ? 'ر.س' : 'SAR' }}
                                    @if($option['extra_piece_price'] !== null)
                                        ({{ $arabic ? 'الإضافية' : 'Extra piece' }} {{ $option['extra_piece_price'] }} {{ $arabic ? 'ر.س' : 'SAR' }})
                                    @endif
                                </span>
                            @endforeach
                        </div>
                    </div>
                    <a class="btn btn-outline-primary btn-sm" href="{{ route('dashboard.products.edit', $bag->id) }}" aria-label="{{ $arabic ? 'تعديل ' : 'Edit ' }}{{ $bag->name }}">{{ $arabic ? 'تعديل المنتج' : 'Edit product' }}</a>
                </li>
            @endforeach
        </ul>
    @endif
</section>
