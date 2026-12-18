<?php

namespace App\Notifications;

use App\Models\Appointment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AppointmentReminder extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Appointment $appointment) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $appointment = $this->appointment->loadMissing(['provider.user', 'service', 'branch']);

        return (new MailMessage)
            ->subject('تذكير بموعدك — موعدي')
            ->greeting('مرحباً '.$notifiable->name)
            ->line('نذكّرك بموعدك القادم:')
            ->line('الخدمة: '.$appointment->service->name)
            ->line('مقدم الخدمة: '.$appointment->provider->user->name)
            ->line('الفرع: '.$appointment->branch->name)
            ->line('الوقت: '.$appointment->starts_at->format('Y-m-d H:i'))
            ->line('إذا تعذّر عليك الحضور، يمكنك إلغاء الموعد أو إعادة جدولته من التطبيق.');
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $appointment = $this->appointment->loadMissing(['provider.user', 'service', 'branch']);

        return [
            'appointment_id' => $appointment->id,
            'service' => $appointment->service->name,
            'provider' => $appointment->provider->user->name,
            'branch' => $appointment->branch->name,
            'starts_at' => $appointment->starts_at->toIso8601String(),
        ];
    }
}
