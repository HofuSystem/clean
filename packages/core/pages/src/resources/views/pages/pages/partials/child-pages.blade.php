@if (isset($childPages) && $childPages->isNotEmpty())
    @php
        $arabic = app()->getLocale() === 'ar';
        $services = $item->slug === 'services';
        $heading = $arabic
            ? ($services ? 'صفحات الخدمات' : 'صفحات الأحياء والمناطق')
            : ($services ? 'Service pages' : 'Area and district pages');
    @endphp
    <section id="child-pages" class="card-body border-top" aria-labelledby="child-pages-heading">
        <h3 id="child-pages-heading" class="mb-3" tabindex="-1">{{ $heading }}</h3>
        <div class="table-responsive">
            <table class="table table-striped table-hover text-center align-middle mb-0" aria-labelledby="child-pages-heading">
                <thead class="table-primary">
                    <tr>
                        <th scope="col" class="text-start">{{ trans('title') }}</th>
                        <th scope="col">{{ trans('is active') }}</th>
                        <th scope="col">{{ trans('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($childPages as $child)
                        @php($childTitle = $child->title ?: $child->slug)
                        <tr>
                            <th scope="row" class="text-start">{{ $childTitle }}</th>
                            <td>
                                <span class="badge {{ $child->is_active ? 'bg-label-success' : 'bg-label-secondary' }}">
                                    {{ $child->is_active ? ($arabic ? 'نشطة' : 'Active') : ($arabic ? 'غير نشطة' : 'Inactive') }}
                                </span>
                            </td>
                            <td>
                                <div class="d-flex flex-wrap justify-content-center gap-2">
                                    @can('dashboard.pages.show')
                                        <a class="btn-operation d-inline-flex align-items-center justify-content-center" href="{{ route('dashboard.pages.show', $child->id) }}"
                                            title="{{ $arabic ? 'عرض' : 'View' }}" aria-label="{{ ($arabic ? 'عرض ' : 'View ').$childTitle }}">
                                            <i class="fas fa-eye" aria-hidden="true"></i>
                                        </a>
                                    @endcan
                                    @can('dashboard.pages.edit')
                                        <a class="btn-operation d-inline-flex align-items-center justify-content-center" href="{{ route('dashboard.pages.edit', $child->id) }}"
                                            title="{{ $arabic ? 'تعديل' : 'Edit' }}" aria-label="{{ ($arabic ? 'تعديل ' : 'Edit ').$childTitle }}">
                                            <i class="fas fa-pencil-alt" aria-hidden="true"></i>
                                        </a>
                                    @endcan
                                    @can('dashboard.pages.delete')
                                        <button type="button" class="btn-operation" data-page-delete-url="{{ route('dashboard.pages.delete', $child->id) }}"
                                            title="{{ $arabic ? 'حذف' : 'Delete' }}" aria-label="{{ ($arabic ? 'حذف ' : 'Delete ').$childTitle }}">
                                            <i class="fas fa-trash" aria-hidden="true"></i>
                                        </button>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p id="child-pages-empty" class="text-muted mb-0 mt-3" hidden>{{ $arabic ? 'لا توجد صفحات تابعة.' : 'There are no child pages.' }}</p>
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
                        button.closest('tr').remove();
                        const remaining = document.querySelector('#child-pages tbody tr');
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
