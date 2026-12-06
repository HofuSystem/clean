@php
    $isStatistic = $kind === 'home-hero-stat';
    $entries = $item->sections->where('template', $kind);
@endphp
<section class="page-faq-editor mt-4" data-fields="{{ $isStatistic ? 'title,small_title' : 'title' }}" data-summary-field="title"
         data-static-template="{{ $kind }}" data-page-id="{{ $item->id }}" data-order-key=""
         data-create-url="{{ route('dashboard.sections.create') }}" data-edit-url="{{ route('dashboard.sections.edit', ['id' => '__ID__']) }}"
         data-delete-url="{{ route('dashboard.sections.delete', ['id' => '__ID__']) }}" data-csrf="{{ csrf_token() }}"
         data-locale="{{ app()->getLocale() }}" data-can-edit="{{ auth()->user()?->can('dashboard.sections.edit') ? '1' : '0' }}">
    <h5>{{ $isStatistic ? (app()->getLocale() === 'ar' ? 'الأرقام أسفل المقدمة' : 'Statistics below the introduction') : (app()->getLocale() === 'ar' ? 'نقاط المقدمة' : 'Introduction points') }}</h5>
    @unless ($isStatistic)
        <p class="text-muted">{{ app()->getLocale() === 'ar' ? 'استخدم :free_delivery لعرض حد التوصيل المجاني من إعدادات النظام.' : 'Use :free_delivery to display the free-delivery threshold from system settings.' }}</p>
    @endunless
    <div class="page-faq-list">
        @foreach ($entries as $heroEntry)
            @include('pages::pages.pages.partials.home-hero-entry', ['heroEntry' => $heroEntry, 'isStatistic' => $isStatistic])
        @endforeach
    </div>
    @can('dashboard.sections.create')
        <button type="button" class="btn btn-outline-primary page-faq-add mt-2">{{ $isStatistic ? (app()->getLocale() === 'ar' ? 'إضافة رقم' : 'Add statistic') : (app()->getLocale() === 'ar' ? 'إضافة نقطة' : 'Add point') }}</button>
        <template class="page-faq-template">@include('pages::pages.pages.partials.home-hero-entry', ['heroEntry' => null, 'isStatistic' => $isStatistic])</template>
    @endcan
</section>
