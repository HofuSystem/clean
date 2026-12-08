@php
    [$bagTitle, $legacyCapacity] = \App\Support\WebsiteBagPrices::titleAndCapacity($bag->name);
    $bagName = mb_strtolower($bag->name);
    $enName = $bag->translate('en') ? mb_strtolower($bag->translate('en')->name) : '';
    $bagDescription = \App\Support\WebsiteBagPrices::description($bag->desc);
    $icon = 'fa-suitcase';
    $color = 'text-blue-600';
    $bg = 'bg-blue-50';
    if (str_contains($bagName, 'دراي') || str_contains($enName, 'dry')) {
        $icon = 'fa-crown';
        $color = 'text-violet-600';
        $bg = 'bg-violet-50';
    } elseif (str_contains($bagName, 'طي') || str_contains($enName, 'fold')) {
        $icon = 'fa-shirt';
        $color = 'text-indigo-600';
        $bg = 'bg-indigo-50';
    } elseif (str_contains($bagName, 'كوي') || str_contains($bagName, 'كي') || str_contains($enName, 'iron')) {
        $icon = 'fa-wand-magic-sparkles';
        $color = 'text-emerald-600';
        $bg = 'bg-emerald-50';
    }
@endphp
<div class="bg-white rounded-3xl p-6 border border-gray-200 shadow-sm relative flex flex-col justify-between {{ $isRtl ? 'text-right' : 'text-left' }}">
    @if($bag->id == ($mostOrderedBagId ?? null))
    <span class="absolute top-4 {{ $isRtl ? 'left-4' : 'right-4' }} bg-sky-100 text-sky-700 text-[11px] font-bold px-2.5 py-0.5 rounded-full">{{ $isRtl ? 'الأكثر طلباً' : 'Most popular' }}</span>
    @endif
    <div>
        <div class="w-12 h-12 rounded-2xl {{ $bg }} {{ $color }} flex items-center justify-center mb-4 text-xl">
            <i class="fa-solid {{ $icon }}"></i>
        </div>
        <h3 class="font-bold text-slate-900 text-base mb-1">{{ $bagTitle }}</h3>
        @if(filled($bagDescription))
            <p class="text-xs text-gray-500 mb-4">{{ $bagDescription }}</p>
        @endif
    </div>
    @include('landing.partials.bag-options', ['bagLayout' => 'pricing'])
</div>
