<details class="page-faq-entry border rounded p-3 mb-2" data-id="{{ $contactItem?->id }}">
    <summary class="fw-bold page-faq-summary">{{ $contactItem?->name ?: (app()->getLocale() === 'ar' ? 'طلب جديد' : 'New request') }}</summary>
    <div class="row g-3 mt-1">
        @foreach (['name' => ['الاسم', 'Name'], 'phone' => ['الهاتف', 'Phone'], 'email' => ['البريد الإلكتروني', 'Email'], 'type' => ['النوع', 'Type'], 'notes' => ['الرسالة', 'Message']] as $field => $labels)
            <div class="col-md-{{ $field === 'notes' ? '12' : '6' }}">
                <label class="form-label">{{ $labels[app()->getLocale() === 'ar' ? 0 : 1] }}</label>
                @if ($field === 'notes')
                    <textarea class="form-control" data-plain-field="{{ $field }}" rows="3">{{ $contactItem?->{$field} }}</textarea>
                @else
                    <input class="form-control {{ $field === 'name' ? 'page-faq-question' : '' }}" data-plain-field="{{ $field }}" value="{{ $contactItem?->{$field} }}">
                @endif
            </div>
        @endforeach
    </div>
    <div class="d-flex gap-2 mt-3">
        @if (($contactItem && auth()->user()?->can('dashboard.contact-requests.edit')) || (!$contactItem && auth()->user()?->can('dashboard.contact-requests.create')))
            <button type="button" class="btn btn-primary page-faq-save">{{ app()->getLocale() === 'ar' ? 'حفظ الطلب' : 'Save request' }}</button>
        @endif
        @can('dashboard.contact-requests.delete')
            <button type="button" class="btn btn-outline-danger page-faq-delete" {{ $contactItem ? '' : 'hidden' }}>{{ app()->getLocale() === 'ar' ? 'حذف' : 'Delete' }}</button>
        @endcan
    </div>
    <p class="page-faq-status mt-2 mb-0" role="status" aria-live="polite"></p>
</details>
