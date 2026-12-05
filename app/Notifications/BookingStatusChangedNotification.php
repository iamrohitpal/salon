<?php

namespace App\Notifications;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class BookingStatusChangedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Booking $booking, public string $eventType) {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $locale = $notifiable->locale ?? 'en';
        $salonName = $locale === 'hi' ? ($this->booking->salon->name_hi ?: $this->booking->salon->name_en) : $this->booking->salon->name_en;

        return (new MailMessage)
            ->subject("SalonHub Update ({$this->booking->booking_code}): {$this->eventType}")
            ->line("{$salonName} — Booking {$this->booking->booking_code} is now {$this->eventType}.")
            ->action('Open Dashboard', url('/customer/dashboard'));
    }

    public function toArray(object $notifiable): array
    {
        return [
            'booking_id' => $this->booking->id,
            'booking_code' => $this->booking->booking_code,
            'salon_name_en' => $this->booking->salon->name_en,
            'salon_name_hi' => $this->booking->salon->name_hi,
            'title_en' => "Booking {$this->eventType} ({$this->booking->booking_code})",
            'title_hi' => "बुकिंग अपडेट ({$this->booking->booking_code}): {$this->eventType}",
            'status' => $this->booking->status,
        ];
    }
}
