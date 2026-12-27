<?php

namespace App\Http\Requests\Tour;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTourRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Authorised via the controller (policy) before the action runs.
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'],
            // Rich text from the CMS editor: markup inflates the length well
            // beyond the plain-text budget this field used to hold.
            'description' => ['nullable', 'string', 'max:20000'],
            'tagline' => ['sometimes', 'nullable', 'string', 'max:255'],
            'badge' => ['sometimes', 'nullable', 'string', 'max:100'],
            ...$this->detailRules(),
            'price_adult_usd' => ['required', 'integer', 'min:0'],
            'price_child_usd' => ['required', 'integer', 'min:0'],
            'discount_percent' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:100'],
            'discount_label' => ['sometimes', 'nullable', 'string', 'max:100'],
            'discount_starts_at' => ['sometimes', 'nullable', 'date'],
            'discount_ends_at' => ['sometimes', 'nullable', 'date', 'after_or_equal:discount_starts_at'],
            'group_discounts' => ['sometimes', 'nullable', 'array', 'max:20'],
            'group_discounts.*.min' => ['required_with:group_discounts', 'integer', 'min:1', 'max:999'],
            'group_discounts.*.percent' => ['required_with:group_discounts', 'integer', 'min:0', 'max:100'],
            'duration_days' => ['required', 'integer', 'min:1', 'max:365'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:320'],
            'focus_keyword' => ['nullable', 'string', 'max:191'],
            'noindex' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'slug.regex' => 'Slug chỉ gồm chữ thường, số và dấu gạch ngang (vd: city-heritage-tour).',
        ];
    }

    /**
     * Validation for the rich detail-page content blocks (shared with store).
     *
     * @return array<string, mixed>
     */
    private function detailRules(): array
    {
        return [
            'facts' => ['sometimes', 'nullable', 'array', 'max:12'],
            'facts.*.icon' => ['nullable', 'string', 'max:255'],
            'facts.*.label' => ['nullable', 'string', 'max:60'],
            'facts.*.value' => ['nullable', 'string', 'max:60'],

            'highlights' => ['sometimes', 'nullable', 'array', 'max:20'],
            'highlights.*.icon' => ['nullable', 'string', 'max:255'],
            'highlights.*.title' => ['nullable', 'string', 'max:120'],
            'highlights.*.text' => ['nullable', 'string', 'max:400'],

            'itinerary' => ['sometimes', 'nullable', 'array', 'max:40'],
            'itinerary.*.time' => ['nullable', 'string', 'max:40'],
            'itinerary.*.icon' => ['nullable', 'string', 'max:255'],
            'itinerary.*.title' => ['nullable', 'string', 'max:160'],
            'itinerary.*.text' => ['nullable', 'string', 'max:400'],

            'inclusions' => ['sometimes', 'nullable', 'array', 'max:20'],
            'inclusions.*.icon' => ['nullable', 'string', 'max:255'],
            'inclusions.*.title' => ['nullable', 'string', 'max:120'],
            'inclusions.*.text' => ['nullable', 'string', 'max:200'],

            'add_ons' => ['sometimes', 'nullable', 'array', 'max:20'],
            'add_ons.*.name' => ['required_with:add_ons', 'string', 'max:120'],
            'add_ons.*.price' => ['required_with:add_ons', 'integer', 'min:0', 'max:100000'],
            'add_ons.*.icon' => ['nullable', 'string', 'max:255'],
            'add_ons.*.description' => ['nullable', 'string', 'max:200'],

            'time_slots' => ['sometimes', 'nullable', 'array', 'max:10'],
            'time_slots.*.label' => ['required_with:time_slots', 'string', 'max:60'],
            'time_slots.*.time' => ['nullable', 'string', 'max:60'],
            'time_slots.*.icon' => ['nullable', 'string', 'max:30'],

            'good_to_know' => ['sometimes', 'nullable', 'array', 'max:20'],
            'good_to_know.*' => ['nullable', 'string', 'max:200'],
            'price_notes' => ['sometimes', 'nullable', 'array', 'max:10'],
            'price_notes.*' => ['nullable', 'string', 'max:200'],
        ];
    }
}
