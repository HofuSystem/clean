<section class="page-faq-editor" data-fields="question,answer" data-summary-field="question" data-order-key="sort_order" data-create-url="{{ route('dashboard.faqs.create') }}"
         data-edit-url="{{ route('dashboard.faqs.edit', ['id' => '__ID__']) }}"
         data-delete-url="{{ route('dashboard.faqs.delete', ['id' => '__ID__']) }}"
         data-csrf="{{ csrf_token() }}" data-locale="{{ app()->getLocale() }}"
         data-can-edit="{{ auth()->user()?->can('dashboard.faqs.edit') ? '1' : '0' }}">
    <h4>{{ app()->getLocale() === 'ar' ? 'أسئلة الصفحة وإجاباتها' : 'Page questions and answers' }}</h4>
    <p class="text-muted">{{ app()->getLocale() === 'ar' ? 'عدّل أسئلة هذه الصفحة هنا؛ أسئلة الرئيسية والهدايا تُدار من صفحتيهما.' : 'Edit this page’s questions here; home and gift questions are managed on their own pages.' }}</p>
    <div class="page-faq-list">
        @foreach ($pageFaqs as $faq)
            @include('pages::pages.pages.partials.faq-entry', ['faq' => $faq])
        @endforeach
    </div>
    @can('dashboard.faqs.create')
        <button type="button" class="btn btn-outline-primary page-faq-add mt-2">{{ app()->getLocale() === 'ar' ? 'إضافة سؤال' : 'Add question' }}</button>
        <template class="page-faq-template">@include('pages::pages.pages.partials.faq-entry', ['faq' => null])</template>
    @endcan
</section>
