<?php

namespace App\Notifications;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class BookingConfirmedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Booking $booking) {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $locale = $notifiable->locale ?? 'en';
        $salonName = $locale === 'hi' ? ($this->booking->salon->name_hi ?: $this->booking->salon->name_en) : $this->booking->salon->name_en;

        return (new MailMessage)
            ->subject($locale === 'hi'
                ? "अपॉइंटमेंट कन्फर्म: {$this->booking->booking_code}"
                : "Appointment Confirmed: {$this->booking->booking_code}")
            ->line($locale === 'hi'
                ? "{$salonName} में आपकी बुकिंग कन्फर्म हो गई है।"
                : "Your appointment at {$salonName} is confirmed.")
            ->line("Date: {$this->booking->booking_date->format('d M Y')} · Total: ₹{$this->booking->total_amount_inr}")
            ->action('View Booking', url('/customer/dashboard'));
    }

    public function toArray(object $notifiable): array
    {
        return [
            'booking_id' => $this->booking->id,
            'booking_code' => $this->booking->booking_code,
            'salon_name_en' => $this->booking->salon->name_en,
            'salon_name_hi' => $this->booking->salon->name_hi,
            'title_en' => "Booking Confirmed ({$this->booking->booking_code})",
            'title_hi' => "बुकिंग कन्फर्म ({$this->booking->booking_code})",
            'date' => $this->booking->booking_date->format('Y-m-d'),
            'status' => $this->booking->status,
        ];
    }
}
