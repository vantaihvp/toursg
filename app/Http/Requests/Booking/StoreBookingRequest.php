<?php

namespace App\Http\Requests\Booking;

use Illuminate\Foundation\Http\FormRequest;

class StoreBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Public endpoint.
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['nullable', 'in:Mr,Ms'],
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_email' => ['required', 'email', 'max:255'],
            'phone_code' => ['nullable', 'string', 'max:8'],
            'customer_phone' => ['required', 'string', 'max:40'],
            'nationality' => ['nullable', 'string', 'max:100'],
            'hotel' => ['nullable', 'string', 'max:255'],
            'tour_date' => ['nullable', 'date', 'after_or_equal:today'],
            'backup_date' => ['nullable', 'date', 'after_or_equal:today'],
            'tour_time' => ['nullable', 'string', 'max:100'],
            'adults' => ['required', 'integer', 'min:1', 'max:50'],
            'children' => ['nullable', 'integer', 'min:0', 'max:50'],
            'infants' => ['nullable', 'integer', 'min:0', 'max:50'],
            'tours' => ['required', 'array', 'min:1'],
            'tours.*.id' => ['nullable', 'integer', 'exists:tours,id'],
            'tours.*.name' => ['required', 'string', 'max:255'],
            'tours.*.date' => ['required', 'date', 'after_or_equal:today'],
            'tours.*.backup_date' => ['nullable', 'date', 'after_or_equal:today'],
            'tours.*.tour_time' => ['nullable', 'string', 'max:60'],
            'tours.*.adults' => ['required', 'integer', 'min:1', 'max:50'],
            'tours.*.children' => ['nullable', 'integer', 'min:0', 'max:50'],
            'tours.*.infants' => ['nullable', 'integer', 'min:0', 'max:50'],
            'tours.*.add_ons' => ['nullable', 'array', 'max:20'],
            'tours.*.add_ons.*' => ['string', 'max:120'],
            'pay_option' => ['required', 'in:deposit,full'],
            'payment_method' => ['required', 'in:paypal,wise'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'recaptcha_token' => ['nullable', 'string', 'max:5000'],
        ];
    }

    public function messages(): array
    {
        return [
            'tours.required' => 'Vui lòng chọn ít nhất một tour.',
            'tour_date.after_or_equal' => 'Ngày tour phải từ hôm nay trở đi.',
        ];
    }
}
