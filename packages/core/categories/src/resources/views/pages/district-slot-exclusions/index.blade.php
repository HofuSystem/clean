@extends('admin::layouts.dashboard')

@section('content')
<div class="container-fluid py-3" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
    <h3 class="mb-3">{{ trans('Neighborhood slot exceptions') }}</h3>
    <p class="text-muted">{{ trans('Blocked slots apply every day for the selected neighborhood and order type. Other neighborhoods and times remain available.') }}</p>

    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    <div class="card mb-4">
        <div class="card-body">
            <form method="POST" action="{{ route('dashboard.district-slot-exclusions.store') }}" class="row g-3 align-items-end">
                @csrf
                <div class="col-md-4">
                    <label class="form-label" for="district_id">{{ trans('Neighborhood') }}</label>
                    <select class="form-select" name="district_id" id="district_id" required>
                        <option value="">{{ trans('Choose neighborhood') }}</option>
                        @foreach ($districts as $district)
                            <option value="{{ $district->id }}" data-city="{{ $district->city_id }}">{{ $district->city?->translate(app()->getLocale())?->name }} — {{ $district->translate(app()->getLocale())?->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="type">{{ trans('Order type') }}</label>
                    <select class="form-select" name="type" id="type" required>
                        <option value="clothes">{{ trans('Clothes') }}</option>
                        <option value="services">{{ trans('Services') }}</option>
                        <option value="sales">{{ trans('Sales') }}</option>
                        <option value="maid">{{ trans('Maid') }}</option>
                        <option value="host">{{ trans('Host') }}</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="slot">{{ trans('Time slot') }}</label>
                    <select class="form-select" name="slot" id="slot" required disabled>
                        <option value="">{{ trans('Choose a time slot') }}</option>
                    </select>
                </div>
                <div class="col-md-1"><button class="btn btn-primary w-100" type="submit">{{ trans('Save') }}</button></div>
            </form>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-striped table-bordered align-middle">
            <thead><tr><th>{{ trans('Neighborhood') }}</th><th>{{ trans('Order type') }}</th><th>{{ trans('Time slot') }}</th><th>{{ trans('Actions') }}</th></tr></thead>
            <tbody>
                @forelse ($exclusions as $exclusion)
                    <tr>
                        <td>{{ $exclusion->district?->city?->translate(app()->getLocale())?->name }} — {{ $exclusion->district?->translate(app()->getLocale())?->name }}</td>
                        <td>{{ trans(ucfirst($exclusion->type)) }}</td>
                        <td>{{ substr($exclusion->from, 0, 5) }} – {{ substr($exclusion->to, 0, 5) }}</td>
                        <td>
                            <form method="POST" action="{{ route('dashboard.district-slot-exclusions.destroy', $exclusion) }}" onsubmit="return confirm('{{ trans('Are you sure?') }}')">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger" type="submit">{{ trans('Delete') }}</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center text-muted">{{ trans('No slot exceptions') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<script>
    (() => {
        const district = document.getElementById('district_id');
        const type = document.getElementById('type');
        const slot = document.getElementById('slot');
        const configuredSlots = @json($slots);
        const placeholder = @json(trans('Choose a time slot'));

        const refreshSlots = () => {
            const cityId = district.selectedOptions[0]?.dataset.city;
            const matches = configuredSlots.filter(item => item.type === type.value && (!item.city_id || String(item.city_id) === cityId));
            const options = [...new Map(matches.map(item => [`${item.from}|${item.to}`, item])).values()];
            slot.replaceChildren(new Option(placeholder, ''));
            options.forEach(item => slot.add(new Option(`${item.from} – ${item.to}`, `${item.from}|${item.to}`)));
            slot.disabled = !cityId || options.length === 0;
        };

        district.addEventListener('change', refreshSlots);
        type.addEventListener('change', refreshSlots);
    })();
</script>
@endsection
