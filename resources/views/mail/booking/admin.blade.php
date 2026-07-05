@php($usd = fn ($n) => 'USD '.number_format((float) $n, 2))
<x-mail::message>
# 🔔 Đơn đặt tour mới

Vừa có một đơn đặt tour mới trên website.

**Mã:** {{ $booking->reference }}
**Thời gian đặt:** {{ $booking->created_at?->translatedFormat('d M Y H:i') }}

<x-mail::panel>
**Khách hàng:** {{ $booking->customer_name }}
**Email:** {{ $booking->customer_email }}
**Điện thoại:** {{ $booking->phone_code }} {{ $booking->customer_phone }}
**Quốc tịch:** {{ $booking->nationality ?? '—' }}
</x-mail::panel>

**Ngày tour:** {{ $booking->tour_date?->translatedFormat('l, d M Y') }} · {{ $booking->tour_time }}
**Số khách:** {{ $booking->adults }} người lớn, {{ $booking->children }} trẻ em

**Tour:**
@foreach($booking->tours as $t)
- {{ $t['name'] }}
@endforeach

<x-mail::table>
| Khoản mục | Giá trị |
|:----------|--------:|
| Tạm tính | {{ $usd($booking->subtotal) }} |
| Giảm giá ({{ $booking->discount_rate }}%) | - {{ $usd($booking->discount) }} |
| **Tổng** | **{{ $usd($booking->total) }}** |
</x-mail::table>

**Thanh toán:** {{ $booking->payment_method === 'cash' ? 'Tiền mặt khi tham gia' : 'Chuyển khoản' }}
@if($booking->notes)
**Ghi chú:** {{ $booking->notes }}
@endif

<x-mail::button :url="config('app.url').'/admin/bookings'">
Mở trong CMS
</x-mail::button>

{{ config('app.name') }}
</x-mail::message>
