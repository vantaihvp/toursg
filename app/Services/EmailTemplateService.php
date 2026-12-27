<?php

namespace App\Services;

use App\Models\Booking;

/**
 * Renders booking emails from an admin-editable HTML template stored in
 * settings. Placeholders ({{token}}) are substituted with plain string
 * replacement — the template is NOT compiled as Blade, so there is no code
 * execution. Dynamic booking values are HTML-escaped to prevent injection.
 */
class EmailTemplateService
{
    public function __construct(
        private readonly SettingsService $settings,
    ) {}

    /**
     * Shared <head>: without the viewport tag phones render the desktop width.
     * The layouts are fluid on their own; the media query only refines them, as
     * some mail apps strip <style>.
     */
    private const HEAD_HTML = <<<'HTML'
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="x-apple-disable-message-reformatting">
  <meta name="format-detection" content="telephone=no,date=no,address=no,email=no">
  <style>
    @media only screen and (max-width: 600px) {
      .rp-outer { padding: 12px 8px !important; }
      .rp-px { padding-left: 18px !important; padding-right: 18px !important; }
      .rp-title { font-size: 24px !important; }
      .rp-stack { display: block !important; width: 100% !important; box-sizing: border-box !important; border-right: 0 !important; }
      .rp-stack-next { padding-top: 0 !important; }
      .rp-gap { display: block !important; width: 100% !important; height: 10px !important; line-height: 10px !important; font-size: 0 !important; }
    }
  </style>
</head>

HTML;

    /** Subject shared by every booking email (admin-editable per email in the CMS). */
    public const DEFAULT_SUBJECT = '[The Retro Paths] TOUR BOOKING INFORMATION #{{reference}}';

    public const DEFAULT_CONFIRM_HTML = self::HEAD_HTML.<<<'HTML'
<body style="margin:0;padding:0;background:#e8e3d8;font-family:Arial,Helvetica,sans-serif;color:#47392a;">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#e8e3d8;">
    <tr><td class="rp-outer" align="center" style="padding:24px 12px;">
      <!-- Postcard -->
      <table role="presentation" width="620" cellpadding="0" cellspacing="0" style="max-width:620px;width:100%;background:#fdf0da;border:1px solid #e2d2ab;border-radius:18px;overflow:hidden;">

        <!-- Header: logo on top, greeting centered -->
        <tr><td class="rp-px" align="center" style="padding:24px 30px 20px;border-bottom:2px dashed #e2d2ab;text-align:center;">
          <a href="{{app_url}}"><img src="{{logo_url}}" alt="{{app_name}}" width="120" style="width:120px;max-width:120px;height:auto;border:0;display:block;margin:0 auto 12px;"></a>
          <p style="margin:0;font-family:Georgia,'Times New Roman',serif;font-style:italic;font-size:19px;color:#3a8b81;">Thank you for booking with</p>
          <p class="rp-title" style="margin:2px 0 6px;font-family:Georgia,'Times New Roman',serif;font-size:28px;font-weight:bold;text-transform:uppercase;letter-spacing:1px;color:#c34a24;line-height:1.1;">{{app_name}}!</p>
          <p style="margin:0;font-size:13px;line-height:1.5;color:#6f6152;">We're excited to have you on this timeless journey through the heart of Saigon.</p>
        </td></tr>

        <!-- Reference banner -->
        <tr><td class="rp-px" style="background:#eaf3f1;padding:12px 30px;text-align:center;">
          <span style="font-size:14px;color:#6f6152;">Booking reference</span>
          <span style="margin-left:8px;font-family:Georgia,serif;font-size:18px;font-weight:bold;letter-spacing:2px;color:#c34a24;white-space:nowrap;">{{reference}}</span>
          <div style="margin-top:4px;font-size:12px;color:#8a7c6a;">Received {{created_at}}</div>
        </td></tr>

        <!-- ===== 1. Guest information ===== -->
        <tr><td class="rp-px" style="padding:22px 30px 4px;">
          <div style="padding:0 0 8px;border-bottom:2px solid #efe1c2;">
            <span style="display:inline-block;width:24px;height:24px;line-height:24px;text-align:center;background:#3a8b81;color:#ffffff;border-radius:6px;font-weight:bold;font-size:13px;">1</span>
            <span style="margin-left:8px;font-family:Georgia,serif;font-size:15px;font-weight:bold;text-transform:uppercase;letter-spacing:0.5px;color:#1e5b53;">Guest Information</span>
          </div>
          <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:14px;margin-top:10px;">
            <tr><td style="padding:5px 0;color:#8a7c6a;vertical-align:baseline;white-space:nowrap;">👤 Full Name</td><td align="right" style="padding:5px 0 5px 12px;vertical-align:baseline;word-break:break-word;font-weight:bold;color:#47392a;">{{customer_name}}</td></tr>
            <tr><td style="padding:5px 0;color:#8a7c6a;vertical-align:baseline;white-space:nowrap;">✉️ Email</td><td align="right" style="padding:5px 0 5px 12px;vertical-align:baseline;word-break:break-word;font-weight:bold;color:#47392a;">{{customer_email}}</td></tr>
            <tr><td style="padding:5px 0;color:#8a7c6a;vertical-align:baseline;white-space:nowrap;">📞 Phone</td><td align="right" style="padding:5px 0 5px 12px;vertical-align:baseline;word-break:break-word;font-weight:bold;color:#47392a;">{{phone}}</td></tr>
            <tr><td style="padding:5px 0;color:#8a7c6a;vertical-align:baseline;white-space:nowrap;">🌐 Nationality</td><td align="right" style="padding:5px 0 5px 12px;vertical-align:baseline;word-break:break-word;font-weight:bold;color:#47392a;">{{nationality}}</td></tr>
            <tr><td style="padding:5px 0;color:#8a7c6a;vertical-align:baseline;white-space:nowrap;">🏨 Hotel</td><td align="right" style="padding:5px 0 5px 12px;vertical-align:baseline;word-break:break-word;font-weight:bold;color:#47392a;">{{hotel}}</td></tr>
          </table>
        </td></tr>

        <!-- ===== 2. Payment method ===== -->
        <tr><td class="rp-px" style="padding:16px 30px 4px;">
          <div style="padding:0 0 8px;border-bottom:2px solid #efe1c2;">
            <span style="display:inline-block;width:24px;height:24px;line-height:24px;text-align:center;background:#3a8b81;color:#ffffff;border-radius:6px;font-weight:bold;font-size:13px;">2</span>
            <span style="margin-left:8px;font-family:Georgia,serif;font-size:15px;font-weight:bold;text-transform:uppercase;letter-spacing:0.5px;color:#1e5b53;">Payment Method</span>
          </div>
          <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:14px;margin-top:10px;">
            <tr><td style="padding:5px 0;color:#8a7c6a;vertical-align:baseline;white-space:nowrap;">💰 How to Pay</td><td align="right" style="padding:5px 0 5px 12px;vertical-align:baseline;word-break:break-word;font-weight:bold;color:#47392a;">{{pay_option}}</td></tr>
            <tr><td style="padding:5px 0;color:#8a7c6a;vertical-align:baseline;white-space:nowrap;">💳 Method</td><td align="right" style="padding:5px 0 5px 12px;vertical-align:baseline;word-break:break-word;font-weight:bold;color:#47392a;">{{payment_method}}</td></tr>
            <tr><td style="padding:5px 0;color:#8a7c6a;vertical-align:baseline;white-space:nowrap;">✅ Status</td><td align="right" style="padding:5px 0 5px 12px;vertical-align:baseline;word-break:break-word;font-weight:bold;color:#b45309;">{{payment_status}}</td></tr>
            <tr><td style="padding:5px 0;color:#8a7c6a;vertical-align:baseline;white-space:nowrap;">🧾 Reference</td><td align="right" style="padding:5px 0 5px 12px;vertical-align:baseline;word-break:break-word;font-weight:bold;color:#47392a;">{{reference}}</td></tr>
            <tr><td style="padding:5px 0;color:#8a7c6a;vertical-align:baseline;white-space:nowrap;">📆 Booked On</td><td align="right" style="padding:5px 0 5px 12px;vertical-align:baseline;word-break:break-word;font-weight:bold;color:#47392a;">{{created_at}}</td></tr>
          </table>
          {{bank_details}}
        </td></tr>

        <!-- ===== 3. Booking details ===== -->
        <tr><td class="rp-px" style="padding:16px 30px 4px;">
          <div style="padding:0 0 8px;border-bottom:2px solid #efe1c2;">
            <span style="display:inline-block;width:24px;height:24px;line-height:24px;text-align:center;background:#3a8b81;color:#ffffff;border-radius:6px;font-weight:bold;font-size:13px;">3</span>
            <span style="margin-left:8px;font-family:Georgia,serif;font-size:15px;font-weight:bold;text-transform:uppercase;letter-spacing:0.5px;color:#1e5b53;">Booking Details</span>
          </div>
          <div style="margin-top:12px;">{{booking_details}}</div>
          <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:14px;margin-top:6px;border-top:1px dashed #e2d2ab;">
            <tr><td style="padding:8px 0 5px;color:#8a7c6a;vertical-align:baseline;white-space:nowrap;">👥 Guests</td><td align="right" style="padding:8px 0 5px 12px;vertical-align:baseline;word-break:break-word;font-weight:bold;color:#47392a;">{{guests_label}}</td></tr>
            <tr><td style="padding:5px 0;color:#8a7c6a;vertical-align:baseline;white-space:nowrap;">📝 Special Request</td><td align="right" style="padding:5px 0 5px 12px;vertical-align:baseline;word-break:break-word;font-weight:bold;color:#47392a;">{{notes}}</td></tr>
          </table>
        </td></tr>

        <!-- ===== 4. Price summary ===== -->
        <tr><td class="rp-px" style="padding:16px 30px 22px;">
          <div style="padding:0 0 8px;border-bottom:2px solid #efe1c2;">
            <span style="display:inline-block;width:24px;height:24px;line-height:24px;text-align:center;background:#3a8b81;color:#ffffff;border-radius:6px;font-weight:bold;font-size:13px;">4</span>
            <span style="margin-left:8px;font-family:Georgia,serif;font-size:15px;font-weight:bold;text-transform:uppercase;letter-spacing:0.5px;color:#1e5b53;">Price Summary</span>
          </div>
          <div style="margin-top:10px;">{{price_table}}</div>
        </td></tr>

        <!-- Thank-you block -->
        <tr><td class="rp-px" style="padding:20px 30px 26px;text-align:center;border-top:2px dashed #e2d2ab;">
          <p style="margin:0;font-family:Georgia,'Times New Roman',serif;font-style:italic;font-size:18px;color:#3a8b81;">We can't wait to show you</p>
          <p style="margin:2px 0 8px;font-family:Georgia,serif;font-size:22px;font-weight:bold;text-transform:uppercase;letter-spacing:0.5px;color:#1e5b53;line-height:1.2;">The Retro Way of Saigon!</p>
          <p style="margin:0 0 12px;color:#d69a3a;font-size:14px;letter-spacing:4px;">— ★ —</p>
          <p style="margin:0 0 14px;font-size:14px;line-height:1.6;color:#6f6152;">We will try to reply and confirm your booking soonest. It can take up to 24 hours as we are sometimes busy on the street with other guests. Should you need an instant confirmation, please feel free to reach us at</p>
          <p style="margin:0;font-size:14px;color:#47392a;">
            <a href="tel:{{contact_phone}}" style="display:inline-block;margin:4px 10px;color:#47392a;text-decoration:none;font-weight:bold;">📞 {{contact_phone}}</a>
            <a href="mailto:{{contact_email}}" style="display:inline-block;margin:4px 10px;color:#47392a;text-decoration:none;font-weight:bold;">✉️ {{contact_email}}</a>
          </p>
        </td></tr>
        <tr><td style="background:#f9e8cd;padding:14px 28px;text-align:center;font-size:12px;color:#8a7c6a;">
          © {{app_name}} · <a href="{{app_url}}" style="color:#c34a24;text-decoration:none;">{{app_url}}</a>
        </td></tr>
      </table>
    </td></tr>
  </table>
</body>
</html>
HTML;

    public const DEFAULT_ADMIN_HTML = self::HEAD_HTML.<<<'HTML'
<body style="margin:0;padding:0;background:#f1f5f9;font-family:Arial,Helvetica,sans-serif;color:#334155;">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f1f5f9;">
    <tr><td class="rp-outer" align="center" style="padding:24px 12px;">
      <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#ffffff;border-radius:14px;overflow:hidden;border:1px solid #e2e8f0;">
        <tr><td style="background:#4f46e5;padding:22px 28px;color:#ffffff;">
          <h1 style="margin:0;font-size:20px;">🔔 New booking received</h1>
        </td></tr>
        <tr><td class="rp-px" style="padding:26px 28px;">
          <!-- Reference + total highlight -->
          <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 16px;">
            <tr>
              <td class="rp-stack" width="52%" style="background:#eef2ff;border-radius:10px;padding:14px 18px;">
                <p style="margin:0 0 3px;font-size:11px;letter-spacing:1px;text-transform:uppercase;color:#6366f1;">Reference</p>
                <p style="margin:0;font-size:20px;font-weight:bold;font-family:'Courier New',monospace;color:#4338ca;">{{reference}}</p>
              </td>
              <td class="rp-gap" width="16">&nbsp;</td>
              <td class="rp-stack" width="42%" style="background:#ecfdf5;border-radius:10px;padding:14px 18px;">
                <p style="margin:0 0 3px;font-size:11px;letter-spacing:1px;text-transform:uppercase;color:#059669;">Total</p>
                <p style="margin:0;font-size:20px;font-weight:bold;color:#047857;">{{total}}</p>
              </td>
            </tr>
          </table>
          <p style="margin:0 0 16px;font-size:13px;color:#64748b;">Received at {{created_at}}</p>

          <table role="presentation" width="100%" cellpadding="10" cellspacing="0" style="background:#f8fafc;border-radius:8px;margin:0 0 18px;line-height:1.6;font-size:14px;">
            <tr><td><strong>Customer:</strong> {{customer_name}}</td></tr>
            <tr><td><strong>Email:</strong> {{customer_email}}</td></tr>
            <tr><td><strong>Phone:</strong> {{phone}}</td></tr>
            <tr><td><strong>Nationality:</strong> {{nationality}}</td></tr>
            <tr><td><strong>Hotel:</strong> {{hotel}}</td></tr>
          </table>

          <p style="margin:0 0 4px;font-size:14px;"><strong>📅 Tour date:</strong> {{tour_date}} · {{tour_time}}</p>
          <p style="margin:0 0 16px;font-size:14px;"><strong>👥 Guests:</strong> {{adults}} adults, {{children}} children</p>

          <p style="margin:0 0 6px;font-size:12px;font-weight:bold;text-transform:uppercase;color:#94a3b8;">Tours</p>
          {{tours_list}}

          <p style="margin:0 0 22px;font-size:14px;"><strong>Payment:</strong> {{payment_method}}</p>

          <p style="text-align:center;margin:0;">
            <a href="{{app_url}}/admin/bookings" style="display:inline-block;background:#4f46e5;color:#ffffff;text-decoration:none;padding:13px 28px;border-radius:8px;font-weight:bold;">Open in CMS</a>
          </p>
        </td></tr>
      </table>
    </td></tr>
  </table>
</body>
</html>
HTML;

    public const DEFAULT_CONFIRMED_HTML = self::HEAD_HTML.<<<'HTML'
<body style="margin:0;padding:0;background:#e8e3d8;font-family:Arial,Helvetica,sans-serif;color:#47392a;">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#e8e3d8;">
    <tr><td class="rp-outer" align="center" style="padding:24px 12px;">
      <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#fdf0da;border-radius:14px;overflow:hidden;">
        <tr><td style="background:#1f8a70;padding:24px 28px;text-align:center;">
          <img src="{{logo_url}}" alt="{{app_name}}" width="140" style="max-width:140px;height:auto;">
        </td></tr>
        <tr><td class="rp-px" style="padding:28px;">
          <h1 style="margin:0 0 8px;font-size:24px;color:#1f8a70;">Your booking is confirmed! ✅</h1>
          <p style="margin:0 0 22px;line-height:1.6;font-size:15px;">Great news <strong>{{customer_name}}</strong> — your reservation with <strong>{{app_name}}</strong> is now confirmed. We can't wait to welcome you!</p>

          <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#ffffff;border:1px solid #e2d2ab;border-radius:10px;margin:0 0 18px;">
            <tr><td style="padding:16px 20px;">
              <p style="margin:0 0 4px;font-size:11px;letter-spacing:1.5px;text-transform:uppercase;color:#8a7c6a;">Booking reference</p>
              <p style="margin:0 0 10px;font-size:26px;font-weight:bold;letter-spacing:2px;color:#1f8a70;font-family:'Courier New',monospace;">{{reference}}</p>
              <span style="display:inline-block;background:#d1f2e6;color:#0f7a5f;font-size:12px;font-weight:bold;padding:5px 14px;border-radius:999px;">✅ Confirmed</span>
            </td></tr>
          </table>

          <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#fbf5e6;border-radius:10px;margin:0 0 20px;">
            <tr>
              <td class="rp-stack" width="50%" style="padding:16px 20px;border-right:1px solid #efe1c2;vertical-align:top;">
                <p style="margin:0 0 4px;font-size:11px;letter-spacing:1px;text-transform:uppercase;color:#8a7c6a;">📅 Tour date</p>
                <p style="margin:0;font-size:16px;font-weight:bold;">{{tour_date}}</p>
                <p style="margin:2px 0 0;font-size:13px;color:#6f6152;">{{tour_time}}</p>
              </td>
              <td class="rp-stack rp-stack-next" width="50%" style="padding:16px 20px;vertical-align:top;">
                <p style="margin:0 0 4px;font-size:11px;letter-spacing:1px;text-transform:uppercase;color:#8a7c6a;">👥 Guests</p>
                <p style="margin:0;font-size:16px;font-weight:bold;">{{guests}} total</p>
                <p style="margin:2px 0 0;font-size:13px;color:#6f6152;">{{adults}} adults · {{children}} children</p>
              </td>
            </tr>
          </table>

          <p style="margin:0 0 8px;font-size:12px;font-weight:bold;text-transform:uppercase;letter-spacing:0.5px;color:#8a7c6a;">Selected tours</p>
          {{tours_list}}

          <p style="margin:0 0 16px;font-size:14px;"><strong>Payment:</strong> {{payment_method}}</p>
          {{bank_details}}
          <p style="margin:0 0 24px;line-height:1.6;font-size:14px;">Please be ready 10 minutes before your pick-up time. Any questions? Just reply to this email or reach us at <strong>{{contact_phone}}</strong>.</p>

          <p style="text-align:center;margin:0 0 24px;">
            <a href="{{app_url}}" style="display:inline-block;background:#1f8a70;color:#ffffff;text-decoration:none;padding:14px 30px;border-radius:8px;font-weight:bold;font-size:15px;">Visit our website</a>
          </p>

          <p style="margin:0;line-height:1.6;font-size:14px;">See you on the road! 🚙<br><strong>{{app_name}}</strong></p>
        </td></tr>
        <tr><td style="background:#f9e8cd;padding:18px 28px;text-align:center;font-size:12px;color:#8a7c6a;">
          © {{app_name}} · <a href="{{app_url}}" style="color:#1f8a70;text-decoration:none;">{{app_url}}</a>
        </td></tr>
      </table>
    </td></tr>
  </table>
</body>
</html>
HTML;

    public const DEFAULT_COMPLETED_HTML = self::HEAD_HTML.<<<'HTML'
<body style="margin:0;padding:0;background:#e8e3d8;font-family:Arial,Helvetica,sans-serif;color:#47392a;">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#e8e3d8;">
    <tr><td class="rp-outer" align="center" style="padding:24px 12px;">
      <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#fdf0da;border-radius:14px;overflow:hidden;">
        <tr><td style="background:#c34a24;padding:24px 28px;text-align:center;">
          <img src="{{logo_url}}" alt="{{app_name}}" width="140" style="max-width:140px;height:auto;">
        </td></tr>
        <tr><td class="rp-px" style="padding:28px;">
          <h1 style="margin:0 0 8px;font-size:24px;color:#c34a24;">Thank you for travelling with us! 🎉</h1>
          <p style="margin:0 0 22px;line-height:1.6;font-size:15px;">Dear <strong>{{customer_name}}</strong>, we hope you had an unforgettable time on your <strong>{{app_name}}</strong> adventure. It was a joy to have you with us!</p>

          <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#ffffff;border:1px solid #e2d2ab;border-radius:10px;margin:0 0 18px;">
            <tr><td style="padding:16px 20px;">
              <p style="margin:0 0 4px;font-size:11px;letter-spacing:1.5px;text-transform:uppercase;color:#8a7c6a;">Booking reference</p>
              <p style="margin:0 0 10px;font-size:26px;font-weight:bold;letter-spacing:2px;color:#c34a24;font-family:'Courier New',monospace;">{{reference}}</p>
              <span style="display:inline-block;background:#e5e0f5;color:#5b46b5;font-size:12px;font-weight:bold;padding:5px 14px;border-radius:999px;">✔ Completed</span>
            </td></tr>
          </table>

          <p style="margin:0 0 8px;font-size:12px;font-weight:bold;text-transform:uppercase;letter-spacing:0.5px;color:#8a7c6a;">Your tours</p>
          {{tours_list}}

          <div style="background:#fbf5e6;border-radius:10px;padding:20px;text-align:center;margin:0 0 22px;">
            <p style="margin:0 0 10px;font-size:15px;font-weight:bold;">Loved your experience? ⭐</p>
            <p style="margin:0 0 16px;font-size:14px;line-height:1.6;color:#6f6152;">A quick review means the world to our small local team and helps other travellers find us.</p>
            <a href="{{app_url}}" style="display:inline-block;background:#c34a24;color:#ffffff;text-decoration:none;padding:13px 28px;border-radius:8px;font-weight:bold;font-size:15px;">Leave a review</a>
          </div>

          <p style="margin:0;line-height:1.6;font-size:14px;">Until next time, safe travels! 🧡<br><strong>{{app_name}}</strong></p>
        </td></tr>
        <tr><td style="background:#f9e8cd;padding:18px 28px;text-align:center;font-size:12px;color:#8a7c6a;">
          © {{app_name}} · <a href="{{app_url}}" style="color:#c34a24;text-decoration:none;">{{app_url}}</a>
        </td></tr>
      </table>
    </td></tr>
  </table>
</body>
</html>
HTML;

    public const DEFAULT_CANCELLED_HTML = self::HEAD_HTML.<<<'HTML'
<body style="margin:0;padding:0;background:#e8e3d8;font-family:Arial,Helvetica,sans-serif;color:#47392a;">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#e8e3d8;">
    <tr><td class="rp-outer" align="center" style="padding:24px 12px;">
      <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#fdf0da;border-radius:14px;overflow:hidden;">
        <tr><td style="background:#8a5a4a;padding:24px 28px;text-align:center;">
          <img src="{{logo_url}}" alt="{{app_name}}" width="140" style="max-width:140px;height:auto;">
        </td></tr>
        <tr><td class="rp-px" style="padding:28px;">
          <h1 style="margin:0 0 8px;font-size:24px;color:#b3402a;">Your booking has been cancelled</h1>
          <p style="margin:0 0 22px;line-height:1.6;font-size:15px;">Hi <strong>{{customer_name}}</strong>, this is to confirm that your booking with <strong>{{app_name}}</strong> has been cancelled. If this was a mistake or you'd like to rebook, we're here to help.</p>

          <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#ffffff;border:1px solid #e2d2ab;border-radius:10px;margin:0 0 18px;">
            <tr><td style="padding:16px 20px;">
              <p style="margin:0 0 4px;font-size:11px;letter-spacing:1.5px;text-transform:uppercase;color:#8a7c6a;">Booking reference</p>
              <p style="margin:0 0 10px;font-size:26px;font-weight:bold;letter-spacing:2px;color:#b3402a;font-family:'Courier New',monospace;">{{reference}}</p>
              <span style="display:inline-block;background:#f7d9d2;color:#b3402a;font-size:12px;font-weight:bold;padding:5px 14px;border-radius:999px;">✕ Cancelled</span>
            </td></tr>
          </table>

          <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#fbf5e6;border-radius:10px;margin:0 0 20px;">
            <tr>
              <td class="rp-stack" width="50%" style="padding:16px 20px;border-right:1px solid #efe1c2;vertical-align:top;">
                <p style="margin:0 0 4px;font-size:11px;letter-spacing:1px;text-transform:uppercase;color:#8a7c6a;">📅 Tour date</p>
                <p style="margin:0;font-size:16px;font-weight:bold;">{{tour_date}}</p>
              </td>
              <td class="rp-stack rp-stack-next" width="50%" style="padding:16px 20px;vertical-align:top;">
                <p style="margin:0 0 4px;font-size:11px;letter-spacing:1px;text-transform:uppercase;color:#8a7c6a;">👥 Guests</p>
                <p style="margin:0;font-size:16px;font-weight:bold;">{{guests}} total</p>
              </td>
            </tr>
          </table>

          <p style="margin:0 0 24px;line-height:1.6;font-size:14px;">Ready to explore Saigon again? We'd love to have you back — browse our tours whenever you're ready.</p>

          <p style="text-align:center;margin:0 0 24px;">
            <a href="{{app_url}}" style="display:inline-block;background:#c34a24;color:#ffffff;text-decoration:none;padding:14px 30px;border-radius:8px;font-weight:bold;font-size:15px;">Book another tour</a>
          </p>

          <p style="margin:0;line-height:1.6;font-size:14px;">Hope to see you soon! 🚙<br><strong>{{app_name}}</strong></p>
        </td></tr>
        <tr><td style="background:#f9e8cd;padding:18px 28px;text-align:center;font-size:12px;color:#8a7c6a;">
          © {{app_name}} · <a href="{{app_url}}" style="color:#c34a24;text-decoration:none;">{{app_url}}</a>
        </td></tr>
      </table>
    </td></tr>
  </table>
</body>
</html>
HTML;

    /**
     * Customer-facing status-change emails. Maps a booking status to its
     * settings keys and built-in default template.
     *
     * @var array<string, array{subject_key: string, html_key: string, default_subject: string, default_html: string}>
     */
    public const STATUS_EMAILS = [
        'confirmed' => [
            'subject_key' => 'confirmed_subject',
            'html_key' => 'confirmed_html',
            'default_subject' => self::DEFAULT_SUBJECT,
            'default_html' => self::DEFAULT_CONFIRMED_HTML,
        ],
        'completed' => [
            'subject_key' => 'completed_subject',
            'html_key' => 'completed_html',
            'default_subject' => self::DEFAULT_SUBJECT,
            'default_html' => self::DEFAULT_COMPLETED_HTML,
        ],
        'cancelled' => [
            'subject_key' => 'cancelled_subject',
            'html_key' => 'cancelled_html',
            'default_subject' => self::DEFAULT_SUBJECT,
            'default_html' => self::DEFAULT_CANCELLED_HTML,
        ],
    ];

    /**
     * @return array<string, string|int>
     */
    public function tokens(Booking $b): array
    {
        $usd = fn ($n) => 'USD '.number_format((float) $n, 2);
        $toursRaw = collect($b->tours ?? [])->values();

        $fmtIso = fn ($d) => $d ? \Illuminate\Support\Carbon::parse($d)->locale('en')->translatedFormat('D, d M Y') : '';

        // Tour rows show the original (list) line total; a small badge marks a promo.
        $rows = $toursRaw->map(function ($t) use ($usd, $fmtIso) {
            $name = e($t['name'] ?? '');
            $lineOriginal = $t['original_total'] ?? $t['total'] ?? null;
            $badge = ! empty($t['discount_percent'])
                ? ' <span style="background:#d1fae5;color:#0e9f6e;font-size:11px;font-weight:bold;padding:2px 7px;border-radius:999px;">-'.(int) $t['discount_percent'].'%</span>'
                : '';
            $date = ! empty($t['date'])
                ? '<div style="font-size:12px;color:#8a7c6a;margin-top:2px;">📅 '.e($fmtIso($t['date'])).'</div>'
                : '';
            $date .= ! empty($t['tour_time'])
                ? '<div style="font-size:12px;color:#8a7c6a;margin-top:2px;">🕐 '.e($t['tour_time']).'</div>'
                : '';
            $date .= ! empty($t['backup_date'])
                ? '<div style="font-size:12px;color:#8a7c6a;margin-top:2px;">🗓 Backup: '.e($fmtIso($t['backup_date'])).'</div>'
                : '';
            $gParts = [((int) ($t['adults'] ?? 0)).' Adult'.((int) ($t['adults'] ?? 0) === 1 ? '' : 's')];
            if ((int) ($t['children'] ?? 0) > 0) {
                $gParts[] = ((int) $t['children']).' Child'.((int) $t['children'] === 1 ? '' : 'ren');
            }
            if ((int) ($t['infants'] ?? 0) > 0) {
                $gParts[] = ((int) $t['infants']).' Infant'.((int) $t['infants'] === 1 ? '' : 's').' (free)';
            }
            $guestsLine = isset($t['adults'])
                ? '<div style="font-size:12px;color:#8a7c6a;margin-top:2px;">👥 '.e(implode(' · ', $gParts)).'</div>'
                : '';
            $addOns = '';
            foreach ($t['add_ons'] ?? [] as $a) {
                $addOns .= '<div style="font-size:12px;color:#c34a24;margin-top:2px;">+ '.e($a['name'] ?? '').' ('.$usd($a['price'] ?? 0).')</div>';
            }
            $price = $lineOriginal !== null
                ? '<td align="right" style="padding:12px 16px 0 8px;vertical-align:top;font-weight:bold;white-space:nowrap;">'.$usd($lineOriginal).'</td>'
                : '<td></td>';

            return '<tr><td width="100%" style="padding:12px 0 0 16px;vertical-align:top;">🎫&nbsp;&nbsp;<strong style="font-size:15px;">'.$name.'</strong>'.$badge.'</td>'.$price.'</tr>'
                .'<tr><td colspan="2" style="padding:0 16px 12px;border-bottom:1px solid #e6ddc7;">'.$date.$guestsLine.$addOns.'</td></tr>';
        })->implode('');

        // Pricing footer: Original subtotal → Tour promo → Group discount → Add-ons → Total.
        $originalSubtotal = (float) ($b->original_subtotal ?: $b->subtotal);
        $tourPromo = (float) ($b->tour_promo ?? 0);
        $addOnsTotal = (float) ($b->add_ons_total ?? 0);
        $guestsCount = (int) $b->adults + (int) $b->children;

        $footer = '<tr><td style="padding:10px 16px;">Subtotal</td><td align="right" style="padding:10px 16px;">'.$usd($originalSubtotal).'</td></tr>';
        if ($tourPromo > 0) {
            $footer .= '<tr><td style="padding:8px 16px;color:#0e9f6e;font-weight:bold;">🎉 Tour promo</td>'
                .'<td align="right" style="padding:8px 16px;color:#0e9f6e;font-weight:bold;white-space:nowrap;">- '.$usd($tourPromo).'</td></tr>';
        }
        if ((float) $b->discount > 0) {
            $footer .= '<tr><td style="padding:8px 16px;color:#0e9f6e;font-weight:bold;">👥 Group discount ('.$guestsCount.' guests)</td>'
                .'<td align="right" style="padding:8px 16px;color:#0e9f6e;font-weight:bold;white-space:nowrap;">- '.$usd($b->discount).'</td></tr>';
        }
        if ($addOnsTotal > 0) {
            $footer .= '<tr><td style="padding:8px 16px;color:#c34a24;font-weight:bold;">✨ Add-ons</td>'
                .'<td align="right" style="padding:8px 16px;color:#c34a24;font-weight:bold;white-space:nowrap;">+ '.$usd($addOnsTotal).'</td></tr>';
        }
        $footer .= '<tr><td style="padding:12px 16px;border-top:2px solid #e6ddc7;font-size:17px;font-weight:bold;">Total</td>'
            .'<td align="right" style="padding:12px 16px;border-top:2px solid #e6ddc7;font-size:21px;font-weight:bold;color:#c34a24;white-space:nowrap;">'.$usd($b->total).'</td></tr>';

        $toursList = '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 20px;border:1px solid #e6ddc7;border-radius:10px;overflow:hidden;font-size:14px;">'.$rows.$footer.'</table>';
        $tours = $toursRaw->pluck('name')->filter()->values();

        // ===== Booking-details cards (image + info) — matches the success page =====
        $ids = array_values(array_filter($toursRaw->pluck('id')->all()));
        $imgMap = $ids
            ? \App\Models\Tour::query()->whereIn('id', $ids)->get()->mapWithKeys(fn ($t) => [$t->id => $t->imageUrl()])
            : collect();
        $bookingDetails = $toursRaw->map(function ($t) use ($usd, $fmtIso, $imgMap) {
            $img = ! empty($t['id']) ? ($imgMap[$t['id']] ?? null) : null;
            if ($img && str_starts_with($img, '/')) {
                $img = url($img);
            }
            $imgCell = $img
                ? '<td width="90" style="width:90px;vertical-align:top;padding:0 12px 0 0;"><img src="'.e($img).'" width="90" height="72" style="width:90px;height:72px;object-fit:cover;border-radius:8px;display:block;border:0;"></td>'
                : '';
            $info = '<div style="font-family:Georgia,serif;font-size:16px;font-weight:bold;color:#47392a;line-height:1.2;">'.e($t['name'] ?? '').'</div>';
            if (! empty($t['date'])) {
                $info .= '<div style="font-size:13px;color:#6f6152;margin-top:2px;">'.e($fmtIso($t['date'])).'</div>';
            }
            if (! empty($t['tour_time'])) {
                $info .= '<div style="font-size:12px;color:#8a7c6a;margin-top:2px;">🕐 '.e($t['tour_time']).'</div>';
            }
            if (! empty($t['backup_date'])) {
                $info .= '<div style="font-size:12px;color:#8a7c6a;margin-top:2px;">🗓 Backup: '.e($fmtIso($t['backup_date'])).'</div>';
            }
            $gp = [((int) ($t['adults'] ?? 0)).' Adult'.((int) ($t['adults'] ?? 0) === 1 ? '' : 's')];
            if ((int) ($t['children'] ?? 0) > 0) {
                $gp[] = ((int) $t['children']).' Child'.((int) $t['children'] === 1 ? '' : 'ren');
            }
            if ((int) ($t['infants'] ?? 0) > 0) {
                $gp[] = ((int) $t['infants']).' Infant'.((int) $t['infants'] === 1 ? '' : 's');
            }
            if (isset($t['adults'])) {
                $info .= '<div style="font-size:12px;color:#8a7c6a;margin-top:2px;">👥 '.e(implode(' · ', $gp)).'</div>';
            }
            foreach ($t['add_ons'] ?? [] as $a) {
                $info .= '<div style="font-size:12px;color:#c34a24;font-weight:bold;margin-top:2px;">+ '.e($a['name'] ?? '').' ('.$usd($a['price'] ?? 0).')</div>';
            }

            return '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 10px;border:1px solid #e6ddc7;border-radius:10px;background:#ffffff;">'
                .'<tr><td style="padding:10px 12px;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr>'
                .$imgCell.'<td style="vertical-align:top;">'.$info.'</td></tr></table></td></tr></table>';
        })->implode('');
        $payment = match ($b->payment_method) {
            'paypal' => 'PayPal / Card (5% fee)',
            'wise' => 'International Bank Transfer (Wise)',
            'cash' => 'Cash on arrival',      // legacy
            default => 'Bank transfer',        // legacy
        };
        $payOption = match ($b->pay_option) {
            'deposit' => 'Deposit online + cash balance on tour day',
            'full' => 'Fully prepay online',
            default => '',
        };
        // VND total from the CMS exchange rate.
        $vndRate = (int) $this->settings->get('booking', 'vnd_rate', 0);
        $totalVnd = $vndRate > 0 ? number_format((int) round((float) $b->total * $vndRate), 0, ',', '.').' ₫' : '';

        // Human guests label with correct pluralisation ("2 Adults · 1 Child · 1 Infant").
        $adults = (int) $b->adults;
        $children = (int) $b->children;
        $infants = (int) $b->infants;
        $guestsLabel = $adults.' Adult'.($adults === 1 ? '' : 's');
        if ($children > 0) {
            $guestsLabel .= ' · '.$children.' Child'.($children === 1 ? '' : 'ren');
        }
        if ($infants > 0) {
            $guestsLabel .= ' · '.$infants.' Infant'.($infants === 1 ? '' : 's').' (free)';
        }

        // Tour names (one per line, with date) — for the postcard "Booking Details" block.
        $tourNames = $toursRaw->map(function ($t) use ($fmtIso) {
            $date = ! empty($t['date']) ? ' <span style="font-weight:normal;color:#8a7c6a;">— '.e($fmtIso($t['date'])).'</span>' : '';

            return '<div style="font-weight:bold;color:#47392a;">🎫&nbsp;'.e($t['name'] ?? '').$date.'</div>';
        })->implode('') ?: '<div style="color:#8a7c6a;">—</div>';

        // Standalone price summary (Tour price → promo → group → Total) — postcard style.
        $priceLine = fn ($label, $value, $accent = false) => '<tr>'
            .'<td style="padding:6px 0;font-size:14px;'.($accent ? 'color:#1e5b53;font-weight:bold;' : 'color:#6f6152;').'">'.$label.'</td>'
            .'<td align="right" style="padding:6px 0;font-size:14px;white-space:nowrap;'.($accent ? 'color:#1e5b53;font-weight:bold;' : 'color:#47392a;font-weight:bold;').'">'.$value.'</td></tr>';
        $priceRows = $priceLine('Tour Price ('.$guestsCount.' guests)', $usd($originalSubtotal));
        if ($tourPromo > 0) {
            $priceRows .= $priceLine('Tour promo', '- '.$usd($tourPromo), true);
        }
        if ((float) $b->discount > 0) {
            $priceRows .= $priceLine('Group discount', '- '.$usd($b->discount), true);
        }
        if ($addOnsTotal > 0) {
            $priceRows .= $priceLine('Add-ons', '+ '.$usd($addOnsTotal));
        }
        $priceRows .= '<tr><td style="padding:12px 0 0;border-top:2px dashed #e2d2ab;font-family:Georgia,serif;font-size:13px;font-weight:bold;text-transform:uppercase;letter-spacing:0.5px;color:#1e5b53;vertical-align:bottom;">Total Amount</td>'
            .'<td align="right" style="padding:12px 0 0;border-top:2px dashed #e2d2ab;font-family:Georgia,serif;font-size:22px;font-weight:bold;color:#c34a24;white-space:nowrap;">'.$usd($b->total).'</td></tr>';
        $priceTable = '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:14px;">'.$priceRows.'</table>';

        // Bank transfer instructions (only for bank payments, when configured).
        $bankDetails = '';
        $bk = $this->settings->group('booking');
        if ($b->payment_method === 'bank' && (! empty($bk['bank_account_number']) || ! empty($bk['bank_name']))) {
            $row = fn ($label, $value) => $value ? '<tr><td style="padding:6px 0 6px 16px;color:#6f6152;vertical-align:baseline;white-space:nowrap;">'.e($label).'</td><td align="right" style="padding:6px 16px 6px 12px;vertical-align:baseline;word-break:break-word;font-weight:bold;">'.e($value).'</td></tr>' : '';
            $bankDetails = '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 20px;border:1px solid #e6ddc7;border-radius:10px;overflow:hidden;font-size:14px;background:#fbf5e6;">'
                .'<tr><td colspan="2" style="padding:12px 16px 4px;font-size:12px;font-weight:bold;text-transform:uppercase;letter-spacing:0.5px;color:#8a7c6a;">🏦 Bank transfer details</td></tr>'
                .$row('Bank', $bk['bank_name'] ?? '')
                .$row('Account holder', $bk['bank_account_name'] ?? '')
                .$row('Account number', $bk['bank_account_number'] ?? '')
                .$row('Transfer note', $bk['bank_note'] ?? '')
                .'</table>';
        }

        // Human status + company contacts (for the postcard footer).
        $statusLabel = match ($b->status) {
            'confirmed' => 'Confirmed',
            'completed' => 'Completed',
            'cancelled' => 'Cancelled',
            default => 'Awaiting payment',
        };
        $general = $this->settings->group('general');
        $contactPhone = $general['contact_phone'] ?? '';
        $contactEmail = $general['contact_email'] ?? (config('mail.admin_address') ?? '');
        $siteName = $general['site_name'] ?? config('app.name');

        return [
            '{{app_name}}' => e($siteName),
            // Real domain of the current request (falls back to APP_URL on the CLI), like the logo.
            '{{app_url}}' => e(url('/')),
            '{{logo_url}}' => e(url('/images/home/logo.webp')),
            '{{booking_details}}' => $bookingDetails,
            '{{payment_status}}' => e($statusLabel),
            '{{contact_phone}}' => e($contactPhone),
            '{{contact_email}}' => e($contactEmail),
            '{{reference}}' => e($b->reference),
            '{{status}}' => e($b->status),
            '{{customer_name}}' => e(trim(($b->title ? $b->title.' ' : '').$b->customer_name)),
            '{{hotel}}' => e($b->hotel ?: '—'),
            '{{customer_email}}' => e($b->customer_email),
            '{{phone}}' => e(trim($b->phone_code.' '.$b->customer_phone)),
            '{{nationality}}' => e($b->nationality ?? '—'),
            '{{tour_date}}' => e($b->tour_date?->locale('en')->translatedFormat('l, d M Y') ?? ''),
            '{{backup_date}}' => e($b->backup_date?->locale('en')->translatedFormat('l, d M Y') ?? '—'),
            '{{tour_time}}' => e($b->tour_time ?? ''),
            '{{adults}}' => (int) $b->adults,
            '{{children}}' => (int) $b->children,
            '{{infants}}' => (int) $b->infants,
            '{{guests}}' => (int) $b->adults + (int) $b->children + (int) $b->infants,
            '{{tours_list}}' => $toursList,
            '{{tour_names}}' => $tourNames,
            '{{price_table}}' => $priceTable,
            '{{guests_label}}' => e($guestsLabel),
            '{{tours_text}}' => e($tours->implode(', ')),
            '{{subtotal}}' => $usd($b->subtotal),
            '{{discount}}' => $usd($b->discount),
            '{{discount_rate}}' => (int) $b->discount_rate,
            '{{total}}' => $usd($b->total),
            '{{total_vnd}}' => $totalVnd,
            '{{pay_option}}' => $payOption,
            '{{payment_method}}' => $payment,
            '{{bank_details}}' => $bankDetails,
            '{{notes}}' => e($b->notes ?: '—'),
            '{{created_at}}' => e($b->created_at?->locale('en')->translatedFormat('d M Y, H:i') ?? ''),
        ];
    }

    public function render(string $template, Booking $b): string
    {
        return strtr($template, array_map('strval', $this->tokens($b)));
    }

    public function renderConfirmation(Booking $b): string
    {
        $tpl = $this->settings->get('email', 'confirm_html');
        $tpl = is_string($tpl) && trim($tpl) !== '' ? $tpl : self::DEFAULT_CONFIRM_HTML;

        return $this->render($tpl, $b);
    }

    public function renderAdmin(Booking $b): string
    {
        $tpl = $this->settings->get('email', 'admin_html');
        $tpl = is_string($tpl) && trim($tpl) !== '' ? $tpl : self::DEFAULT_ADMIN_HTML;

        return $this->render($tpl, $b);
    }

    /**
     * True when the given status has a customer-facing status-change email.
     */
    public static function hasStatusEmail(string $status): bool
    {
        return isset(self::STATUS_EMAILS[$status]);
    }

    /**
     * Render the customer email for a status change (confirmed/completed/cancelled).
     * Falls back to the built-in default when the admin hasn't customised it.
     */
    public function renderStatus(Booking $b, string $status): string
    {
        $cfg = self::STATUS_EMAILS[$status] ?? null;
        if ($cfg === null) {
            return '';
        }

        $tpl = $this->settings->get('email', $cfg['html_key']);
        $tpl = is_string($tpl) && trim($tpl) !== '' ? $tpl : $cfg['default_html'];

        return $this->render($tpl, $b);
    }

    public function statusSubject(Booking $b, string $status): string
    {
        $cfg = self::STATUS_EMAILS[$status] ?? null;
        if ($cfg === null) {
            return '';
        }

        return $this->subject($b, $cfg['subject_key'], $cfg['default_subject']);
    }

    public function subject(Booking $b, string $key, string $default): string
    {
        $tpl = $this->settings->get('email', $key);
        $tpl = is_string($tpl) && trim($tpl) !== '' ? $tpl : $default;

        return strtr($tpl, array_map('strval', $this->tokens($b)));
    }

    /**
     * A booking used only to preview a template (latest real one, or a dummy).
     */
    public function sampleBooking(): Booking
    {
        $b = Booking::query()->latest()->first();
        if ($b) {
            return $b;
        }

        $sample = new Booking;
        $sample->forceFill([
            'reference' => 'RP-SAMPLE',
            'customer_name' => 'John Smith',
            'customer_email' => 'guest@example.com',
            'phone_code' => '+1',
            'customer_phone' => '555 010 0100',
            'nationality' => 'United States',
            'tour_date' => now()->addDays(3),
            'tour_time' => '6:30 PM',
            'adults' => 2,
            'children' => 1,
            'tours' => [
                ['name' => 'City Heritage Tour', 'original_total' => 250, 'total' => 213, 'discount_percent' => 15],
                ['name' => 'Vintage Food Tour', 'original_total' => 126, 'total' => 126, 'discount_percent' => 0],
            ],
            'original_subtotal' => 376,
            'tour_promo' => 37,
            'subtotal' => 339,
            'discount' => 33.90,
            'discount_rate' => 10,
            'total' => 305.10,
            'payment_method' => 'cash',
            'notes' => '',
            'status' => 'pending',
        ]);
        $sample->created_at = now();

        return $sample;
    }
}
