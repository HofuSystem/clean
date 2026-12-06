<?php

namespace Core\Pages\Services;

use Core\Pages\Models\Section;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class GiftDeliverySlotsService
{
    public function save(Section $card, string $json): void
    {
        $payload = json_decode($json, true);
        $rules = [
            'base' => ['present', 'array', 'max:100'],
            'base.*.id' => ['required', 'integer', 'distinct'],
            'base.*.order' => ['nullable', 'integer'],
            'base.*.ar' => ['nullable', 'string'],
            'base.*.en' => ['nullable', 'string'],
            'slots' => ['present', 'array', 'max:100'],
            'slots.*.id' => ['nullable', 'integer'],
            'slots.*.ar' => ['required', 'string', 'max:255'],
            'slots.*.en' => ['required', 'string', 'max:255'],
        ];
        $data = Validator::make(is_array($payload) ? $payload : [], $rules)->validate();
        if ($card->template !== 'gift-delivery-item' || $card->page?->slug !== 'gifts') {
            throw ValidationException::withMessages(['gift_slots_payload' => trans('Invalid section for this page')]);
        }

        $existing = Section::where('page_id', $card->page_id)->where('template', 'gift-slot-item')
            ->lockForUpdate()->with('translations')->orderBy('id')->get();
        $snapshot = $existing->map(fn ($slot) => [
            'id' => (int) $slot->id, 'order' => $slot->order === null ? null : (int) $slot->order,
            'ar' => $slot->translate('ar', false)?->title ?? '',
            'en' => $slot->translate('en', false)?->title ?? '',
        ])->all();
        $base = collect($data['base'])->map(fn ($slot) => [
            'id' => (int) $slot['id'], 'order' => isset($slot['order']) ? (int) $slot['order'] : null,
            'ar' => $slot['ar'] ?? '', 'en' => $slot['en'] ?? '',
        ])->sortBy('id')->values()->all();
        if ($base !== $snapshot) {
            throw ValidationException::withMessages(['gift_slots_payload' => app()->getLocale() === 'ar' ? 'تغيّرت فترات التوصيل منذ فتح الصفحة. حدّث الصفحة وحاول مرة أخرى.' : 'Delivery periods changed since this page was opened. Refresh and try again.']);
        }

        $existingById = $existing->keyBy('id');
        $submittedIds = collect($data['slots'])->pluck('id')->filter()->map(fn ($id) => (int) $id)->all();
        if (count($submittedIds) !== count(array_unique($submittedIds)) || array_diff($submittedIds, $existingById->keys()->all())) {
            throw ValidationException::withMessages(['gift_slots_payload' => trans('Invalid section for this page')]);
        }
        $user = auth()->user();
        $creates = count($data['slots']) > count($submittedIds);
        $deletes = count($submittedIds) < $existing->count();
        if (!$user?->can('dashboard.sections.edit') || ($creates && !$user->can('dashboard.sections.create')) || ($deletes && !$user->can('dashboard.sections.delete'))) {
            throw ValidationException::withMessages(['gift_slots_payload' => app()->getLocale() === 'ar' ? 'لا تملك صلاحية تعديل هذه الفترات.' : 'You do not have permission to change these periods.']);
        }

        $orders = $existing->pluck('order')->filter(fn ($order) => $order !== null)->sort()->values()->all();
        $nextOrder = (int) Section::where('page_id', $card->page_id)->max('order');
        $previousOrder = null;
        foreach ($data['slots'] as $index => $values) {
            $slot = !empty($values['id']) ? $existingById[(int) $values['id']] : new Section(['page_id' => $card->page_id, 'template' => 'gift-slot-item']);
            $order = $orders[$index] ?? ++$nextOrder;
            if ($previousOrder !== null && $order <= $previousOrder) $order = ++$nextOrder;
            $slot->order = $previousOrder = $order;
            $slot->translateOrNew('ar')->title = $values['ar'];
            $slot->translateOrNew('en')->title = $values['en'];
            $slot->save();
        }
        foreach ($existing as $slot) {
            if (!in_array($slot->id, $submittedIds, true)) $slot->delete();
        }
    }
}
