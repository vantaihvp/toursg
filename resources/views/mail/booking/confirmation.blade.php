@php($usd = fn ($n) => 'USD '.number_format((float) $n, 2))
<x-mail::message>
# Cảm ơn bạn đã đặt tour! 🎉

Xin chào **{{ $booking->customer_name }}**,

Chúng tôi đã nhận được yêu cầu đặt tour của bạn tại **The Retro Paths**. Dưới đây là chi tiết đơn:

**Mã đặt chỗ:** {{ $booking->reference }}
**Trạng thái:** Đang chờ xác nhận

<x-mail::panel>
**Ngày tour:** {{ $booking->tour_date?->translatedFormat('l, d M Y') }}
**Giờ:** {{ $booking->tour_time }}
**Số khách:** {{ $booking->adults }} người lớn, {{ $booking->children }} trẻ em
</x-mail::panel>

**Tour đã chọn:**
@foreach($booking->tours as $t)
- {{ $t['name'] }}
@endforeach

<x-mail::table>
| Khoản mục            | Giá trị                        |
|:---------------------|-------------------------------:|
| Tạm tính             | {{ $usd($booking->subtotal) }} |
| Giảm giá ({{ $booking->discount_rate }}%) | - {{ $usd($booking->discount) }} |
| **Tổng thanh toán**  | **{{ $usd($booking->total) }}** |
</x-mail::table>

**Thanh toán:** {{ $booking->payment_method === 'cash' ? 'Trả khi tham gia (tiền mặt)' : 'Chuyển khoản trước' }}

Chúng tôi sẽ liên hệ với bạn qua {{ $booking->phone_code }} {{ $booking->customer_phone }} để xác nhận sớm nhất.

<x-mail::button :url="config('app.url')">
Xem thêm các tour
</x-mail::button>

Hẹn gặp bạn trên những chuyến xe cổ!<br>
**{{ config('app.name') }}**
</x-mail::message>
