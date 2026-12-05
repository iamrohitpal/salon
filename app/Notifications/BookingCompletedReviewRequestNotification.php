<?php

namespace App\Notifications;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class BookingCompletedReviewRequestNotification extends Notification implements ShouldQueue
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
        $salonName = $locale === 'hi'
            ? ($this->booking->salon->name_hi ?: $this->booking->salon->name_en)
            : $this->booking->salon->name_en;

        $reviewUrl = url("/customer/dashboard?review_booking={$this->booking->id}");

        return (new MailMessage)
            ->subject($locale === 'hi'
                ? "{$salonName} में आपका अनुभव कैसा रहा? समीक्षा दें"
                : "How was your visit to {$salonName}? Leave a review")
            ->line($locale === 'hi'
                ? "आपकी बुकिंग ({$this->booking->booking_code}) पूर्ण हो चुकी है। कृपया अपना अनुभव साझा करें।"
                : "Your appointment ({$this->booking->booking_code}) is complete. We would love your feedback on the salon and stylist.")
            ->action($locale === 'hi' ? 'समीक्षा लिखें' : 'Write a Review', $reviewUrl);
    }

    public function toArray(object $notifiable): array
    {
        return [
            'booking_id' => $this->booking->id,
            'booking_code' => $this->booking->booking_code,
            'salon_name_en' => $this->booking->salon->name_en,
            'salon_name_hi' => $this->booking->salon->name_hi,
            'title_en' => "Rate your visit to {$this->booking->salon->name_en}",
            'title_hi' => "{$this->booking->salon->name_hi} के अपने अनुभव को रेट करें",
            'action_url' => "/customer/dashboard?review_booking={$this->booking->id}",
            'status' => 'completed',
        ];
    }
}
