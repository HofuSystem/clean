<nav aria-label="نوع الفترات" class="nav nav-pills gap-2 mb-4">
    @foreach(['index'=>'فترات الاستلام والتوصيل','nano'=>'فترات النانو'] as $suffix=>$label)
        <a href="{{ route('dashboard.category-date-times.'.$suffix) }}" class="nav-link {{ request()->routeIs('dashboard.category-date-times.'.$suffix)?'active':'' }}">{{ $label }}</a>
    @endforeach
</nav>
