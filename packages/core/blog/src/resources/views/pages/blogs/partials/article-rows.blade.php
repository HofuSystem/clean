@php($arabic = app()->getLocale() === 'ar')
<div class="table-responsive">
    <table class="table table-striped table-hover text-center align-middle mb-0" aria-labelledby="website-articles-heading">
        <thead class="table-primary">
            <tr>
                <th scope="col" class="text-start">{{ $arabic ? 'عنوان المقال' : 'Article title' }}</th>
                <th scope="col">{{ $arabic ? 'الحالة' : 'Status' }}</th>
                <th scope="col">{{ $arabic ? 'تاريخ النشر' : 'Publication date' }}</th>
                <th scope="col">{{ trans('Actions') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($articles as $article)
                @php($articleTitle = $article->title ?: $article->slug)
                <tr data-article-row>
                    <th scope="row" class="text-start">{{ $articleTitle }}</th>
                    <td>
                        @if ($article->status !== 'publish')
                            <span class="badge bg-label-secondary">{{ $arabic ? 'مسودة' : 'Draft' }}</span>
                        @elseif ($article->published_at && $article->publication_date->isFuture())
                            <span class="badge bg-label-primary">{{ $arabic ? 'مجدول' : 'Scheduled' }}</span>
                        @else
                            <span class="badge bg-label-success">{{ $arabic ? 'منشور' : 'Published' }}</span>
                        @endif
                    </td>
                    <td>{{ $article->status === 'publish' ? ($article->publication_date?->toDateString() ?? '—') : '—' }}</td>
                    <td>
                        <div class="d-flex justify-content-center gap-2">
                            @can('dashboard.blogs.edit')
                                <button type="button" class="btn-operation"
                                    data-article-form-url="{{ route('dashboard.blogs.edit', ['id' => $article->id, 'embedded' => 1]) }}"
                                    title="{{ $arabic ? 'تعديل المقال' : 'Edit article' }}" aria-label="{{ ($arabic ? 'تعديل ' : 'Edit ').$articleTitle }}">
                                    <i class="fas fa-pencil-alt" aria-hidden="true"></i>
                                </button>
                            @endcan
                            @can('dashboard.blogs.delete')
                                <button type="button" class="btn-operation"
                                    data-article-delete-url="{{ route('dashboard.blogs.delete', $article->id) }}"
                                    title="{{ $arabic ? 'حذف المقال' : 'Delete article' }}" aria-label="{{ ($arabic ? 'حذف ' : 'Delete ').$articleTitle }}">
                                    <i class="fas fa-trash" aria-hidden="true"></i>
                                </button>
                            @endcan
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="text-muted">{{ $arabic ? 'لا توجد مقالات.' : 'No articles.' }}</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@if ($articles->hasPages())
    <div class="d-flex gap-2 mt-3">
        @if ($articles->onFirstPage() === false)
            <button type="button" class="btn btn-sm btn-outline-primary" data-article-page="{{ $articles->currentPage() - 1 }}">{{ $arabic ? 'السابق' : 'Previous' }}</button>
        @endif
        @if ($articles->hasMorePages())
            <button type="button" class="btn btn-sm btn-outline-primary" data-article-page="{{ $articles->currentPage() + 1 }}">{{ $arabic ? 'التالي' : 'Next' }}</button>
        @endif
    </div>
@endif
