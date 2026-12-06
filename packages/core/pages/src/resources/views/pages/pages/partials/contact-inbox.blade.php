<section class="page-faq-editor" data-fields="" data-plain-fields="name,phone,email,type,notes" data-optional-plain-fields="email,type" data-summary-field="name" data-order-key=""
         data-create-url="{{ route('dashboard.contact-requests.create') }}" data-edit-url="{{ route('dashboard.contact-requests.edit', ['id' => '__ID__']) }}"
         data-delete-url="{{ route('dashboard.contact-requests.delete', ['id' => '__ID__']) }}" data-csrf="{{ csrf_token() }}"
         data-locale="{{ app()->getLocale() }}" data-can-edit="{{ auth()->user()?->can('dashboard.contact-requests.edit') ? '1' : '0' }}">
    <h4>{{ app()->getLocale() === 'ar' ? 'طلبات الاتصال' : 'Contact requests' }}</h4>
    <div class="page-faq-list">
        @foreach ($pageContactRequests as $contactItem)
            @include('pages::pages.pages.partials.contact-entry', ['contactItem' => $contactItem])
        @endforeach
    </div>
    <div class="d-flex gap-2 my-2">
        @if ($pageContactRequests->previousPageUrl())<a class="btn btn-outline-primary" href="{{ $pageContactRequests->previousPageUrl() }}">{{ app()->getLocale() === 'ar' ? 'السابق' : 'Previous' }}</a>@endif
        @if ($pageContactRequests->nextPageUrl())<a class="btn btn-outline-primary" href="{{ $pageContactRequests->nextPageUrl() }}">{{ app()->getLocale() === 'ar' ? 'التالي' : 'Next' }}</a>@endif
    </div>
    @can('dashboard.contact-requests.create')
        <button type="button" class="btn btn-outline-primary page-faq-add mt-2">{{ app()->getLocale() === 'ar' ? 'إضافة طلب' : 'Add request' }}</button>
        <template class="page-faq-template">@include('pages::pages.pages.partials.contact-entry', ['contactItem' => null])</template>
    @endcan
</section>
