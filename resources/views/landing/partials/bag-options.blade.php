@php
    $hasChoices = count($bagOptions) > 1;
    $groupId = $bagLayout . '-bag-' . $bag->id;
    $formatBagAmount = fn ($value) => rtrim(rtrim(number_format((float) $value, 2, '.', ''), '0'), '.');
    $capacityLabel = function (array $option) use ($isRtl, $legacyCapacity): string {
        if ($option['pieces_count'] !== null) {
            return $option['pieces_count'] . ($isRtl ? ' قطعة' : ((int) $option['pieces_count'] === 1 ? ' piece' : ' pieces'));
        }

        return $legacyCapacity ?? ($isRtl ? 'حقيبة واحدة' : '1 bag');
    };
@endphp
<div data-bag-options>
    @if($hasChoices)
        <div class="bag-option-tabs" role="tablist" aria-label="{{ $isRtl ? 'عدد القطع في ' : 'Pieces in ' }}{{ $bagTitle }}" hidden>
            @foreach($bagOptions as $option)
                <button type="button" class="bag-option-tab" role="tab"
                        id="{{ $groupId }}-tab-{{ $loop->index }}" aria-controls="{{ $groupId }}-option-{{ $loop->index }}"
                        aria-selected="{{ $loop->first ? 'true' : 'false' }}" tabindex="{{ $loop->first ? '0' : '-1' }}">
                    {{ $capacityLabel($option) }}
                </button>
            @endforeach
        </div>
    @endif
    @foreach($bagOptions as $option)
        <div @if($hasChoices)
                role="tabpanel" id="{{ $groupId }}-option-{{ $loop->index }}"
                aria-labelledby="{{ $groupId }}-tab-{{ $loop->index }}" tabindex="0"
                @unless($loop->first) hidden @endunless
             @endif>
            @if($bagLayout === 'home')
                @unless($hasChoices)
                    <span class="qty">{{ $capacityLabel($option) }}</span>
                @endunless
                <div class="price">
                    @if($isRtl)
                        {{ $formatBagAmount($option['price']) }} <small>ريال</small>
                    @else
                        <small>SAR</small> {{ $formatBagAmount($option['price']) }}
                    @endif
                </div>
            @else
                <div class="border-t pt-4 flex items-baseline justify-between gap-2">
                    <span class="text-xs text-gray-500">{{ $capacityLabel($option) }}</span>
                    <span class="text-2xl font-black {{ $color }}">{{ $formatBagAmount($option['price']) }} <span class="text-xs font-normal text-gray-500">{{ $isRtl ? 'ر.س' : 'SAR' }}</span></span>
                </div>
            @endif
            @if($option['extra_piece_price'] !== null)
                <span class="{{ $bagLayout === 'home' ? 'ex' : 'block text-xs text-gray-500 mt-2' }}">
                    {{ $isRtl ? 'القطعة الإضافية' : 'Extra piece' }} {{ $formatBagAmount($option['extra_piece_price']) }} {{ $isRtl ? 'ريال' : 'SAR' }}
                </span>
            @endif
        </div>
    @endforeach
</div>
