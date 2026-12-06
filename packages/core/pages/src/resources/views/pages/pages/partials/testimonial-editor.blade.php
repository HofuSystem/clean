<section class="page-faq-editor" data-fields="name,title,location,body" data-optional-fields="body" data-summary-field="name" data-order-key=""
         data-create-url="{{ route('dashboard.testimonials.create') }}" data-edit-url="{{ route('dashboard.testimonials.edit', ['id' => '__ID__']) }}"
         data-delete-url="{{ route('dashboard.testimonials.delete', ['id' => '__ID__']) }}" data-csrf="{{ csrf_token() }}"
         data-locale="{{ app()->getLocale() }}" data-can-edit="{{ auth()->user()?->can('dashboard.testimonials.edit') ? '1' : '0' }}">
    <h4>{{ app()->getLocale() === 'ar' ? 'آراء العملاء في الرئيسية' : 'Customer reviews on the home page' }}</h4>
    <div class="page-faq-list">
        @foreach ($testimonials as $review)
            @include('pages::pages.pages.partials.testimonial-entry', ['review' => $review])
        @endforeach
    </div>
    @can('dashboard.testimonials.create')
        <button type="button" class="btn btn-outline-primary page-faq-add mt-2">{{ app()->getLocale() === 'ar' ? 'إضافة رأي' : 'Add review' }}</button>
        <template class="page-faq-template">@include('pages::pages.pages.partials.testimonial-entry', ['review' => null])</template>
    @endcan
</section>
