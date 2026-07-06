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
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_email' => ['required', 'email', 'max:255'],
            'phone_code' => ['nullable', 'string', 'max:8'],
            'customer_phone' => ['required', 'string', 'max:40'],
            'nationality' => ['nullable', 'string', 'max:100'],
            'tour_date' => ['required', 'date', 'after_or_equal:today'],
            'tour_time' => ['nullable', 'string', 'max:100'],
            'adults' => ['required', 'integer', 'min:1', 'max:50'],
            'children' => ['nullable', 'integer', 'min:0', 'max:50'],
            'tours' => ['required', 'array', 'min:1'],
            'tours.*.id' => ['nullable', 'integer', 'exists:tours,id'],
            'tours.*.name' => ['required', 'string', 'max:255'],
            'payment_method' => ['required', 'in:cash,bank'],
            'notes' => ['nullable', 'string', 'max:2000'],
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
