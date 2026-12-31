@php($activeType = request()->query('type', 'all'))
<ul class="nav nav-pills flex-row flex-wrap mb-3" id="pills-tab" aria-label="أنواع الطلبات">
    @foreach (collect(['all'])->concat($types) as $type)
        <li class="nav-item">
            <button type="button" data-type="{{ $type }}" @class(['nav-link type-switch', 'active'=>$activeType === $type])
                aria-pressed="{{ $activeType === $type ? 'true' : 'false' }}">
                {{ $type === 'all' ? trans('All') : ($type === 'nano' ? 'طلبات النانو' : trans($type)) }}
            </button>
        </li>
    @endforeach
</ul>
