@if (isset($childPages) && $childPages->isNotEmpty())
    @php
        $arabic = app()->getLocale() === 'ar';
        $services = $item->slug === 'services';
        $heading = $arabic
            ? ($services ? 'صفحات الخدمات' : 'صفحات الأحياء والمناطق')
            : ($services ? 'Service pages' : 'Area and district pages');
    @endphp
    <section id="child-pages" class="card-body border-bottom" aria-labelledby="child-pages-heading">
        <h2 id="child-pages-heading" class="h5 mb-3" tabindex="-1">{{ $heading }}</h2>
        <ul class="list-group list-group-flush">
            @foreach ($childPages as $child)
                @php($childTitle = $child->title ?: $child->slug)
                <li class="list-group-item d-flex align-items-center flex-wrap justify-content-between gap-2 px-0">
                    <div class="d-flex align-items-center flex-wrap gap-2">
                        <span class="fw-semibold">{{ $childTitle }}</span>
                        <span class="badge {{ $child->is_active ? 'bg-label-success' : 'bg-label-secondary' }}">
                            {{ $child->is_active ? ($arabic ? 'نشطة' : 'Active') : ($arabic ? 'غير نشطة' : 'Inactive') }}
                        </span>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        @can('dashboard.pages.show')
                            <a class="btn btn-sm btn-outline-secondary" href="{{ route('dashboard.pages.show', $child->id) }}"
                                aria-label="{{ ($arabic ? 'عرض ' : 'View ').$childTitle }}">{{ $arabic ? 'عرض' : 'View' }}</a>
                        @endcan
                        @can('dashboard.pages.edit')
                            <a class="btn btn-sm btn-outline-primary" href="{{ route('dashboard.pages.edit', $child->id) }}"
                                aria-label="{{ ($arabic ? 'تعديل ' : 'Edit ').$childTitle }}">{{ $arabic ? 'تعديل' : 'Edit' }}</a>
                        @endcan
                        @can('dashboard.pages.delete')
                            <button type="button" class="btn btn-sm btn-outline-danger" data-page-delete-url="{{ route('dashboard.pages.delete', $child->id) }}"
                                aria-label="{{ ($arabic ? 'حذف ' : 'Delete ').$childTitle }}">{{ $arabic ? 'حذف' : 'Delete' }}</button>
                        @endcan
                    </div>
                </li>
            @endforeach
        </ul>
        <p id="child-pages-empty" class="text-muted mb-0" hidden>{{ $arabic ? 'لا توجد صفحات تابعة.' : 'There are no child pages.' }}</p>
    </section>

    @can('dashboard.pages.delete')
        @push('js')
            <script>
                document.getElementById('child-pages').addEventListener('click', async event => {
                    const button = event.target.closest('[data-page-delete-url]');
                    if (!button || button.disabled) return;
                    button.disabled = true;
                    const arabic = document.documentElement.lang === 'ar';
                    try {
                        const choice = await Swal.fire({
                            text: arabic ? 'هل تريد نقل هذه الصفحة إلى سلة المحذوفات؟' : 'Move this page to the trash?',
                            icon: 'warning',
                            showCancelButton: true,
                            confirmButtonText: arabic ? 'نقل إلى السلة' : 'Move to trash',
                            cancelButtonText: arabic ? 'إلغاء' : 'Cancel'
                        });
                        if (!choice.isConfirmed) return;
                        const response = await fetch(button.dataset.pageDeleteUrl, {
                            method: 'DELETE',
                            headers: {
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                            }
                        });
                        if (!response.ok || response.redirected) throw new Error('Could not delete page');
                        button.closest('li').remove();
                        const remaining = document.querySelector('#child-pages li');
                        document.getElementById('child-pages-empty').hidden = Boolean(remaining);
                        document.getElementById('child-pages-heading').focus();
                    } catch (_) {
                        await Swal.fire({ icon: 'error', text: arabic ? 'تعذّر حذف الصفحة.' : 'Could not delete the page.' });
                    } finally {
                        button.disabled = false;
                    }
                });
            </script>
        @endpush
    @endcan
@endif
