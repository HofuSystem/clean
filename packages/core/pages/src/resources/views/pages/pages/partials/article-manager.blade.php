@php($arabic = app()->getLocale() === 'ar')
<section class="card-body border-top" id="website-articles" aria-labelledby="website-articles-heading"
    data-list-url="{{ route('dashboard.blogs.index', ['embedded' => 1]) }}" data-current-page="{{ $pageArticles->currentPage() }}">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
        <h3 id="website-articles-heading" class="mb-0" tabindex="-1">{{ $arabic ? 'التدوينات' : 'Blog posts' }}</h3>
        @can('dashboard.blogs.create')
            <button type="button" class="btn btn-operation"
                data-article-form-url="{{ route('dashboard.blogs.create', ['embedded' => 1]) }}"
                title="{{ $arabic ? 'إضافة مقال' : 'Add article' }}" aria-label="{{ $arabic ? 'إضافة مقال' : 'Add article' }}">
                <i class="fas fa-plus" aria-hidden="true"></i>
            </button>
        @endcan
    </div>
    <p class="text-muted" data-article-status role="status" hidden></p>
    <div data-article-rows>
        @include('blog::pages.blogs.partials.article-rows', ['articles' => $pageArticles])
    </div>
</section>

<div class="modal fade" id="website-article-modal" tabindex="-1" aria-hidden="true" aria-labelledby="website-article-modal-label">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="website-article-modal-label">{{ $arabic ? 'المقال' : 'Article' }}</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ $arabic ? 'إغلاق' : 'Close' }}"></button>
            </div>
            <div class="modal-body p-0" data-article-form></div>
        </div>
    </div>
</div>
