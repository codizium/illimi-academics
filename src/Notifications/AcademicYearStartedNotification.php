<?php

namespace Illimi\Academics\Notifications;

use Illimi\Academics\Models\AcademicYear;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AcademicYearStartedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public AcademicYear $year) {}

    public function via($notifiable): array
    {
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Academic Year \"{$this->year->name}\" Has Started")
            ->greeting("Hello {$notifiable->name},")
            ->line("The academic year **{$this->year->name}** has been automatically activated.")
            ->line("Start Date: **{$this->year->start_date?->format('d M Y')}**")
            ->line("End Date: **{$this->year->end_date?->format('d M Y')}**")
            ->action('View Academic Years', url('/academics/years'))
            ->salutation('Regards, ' . config('app.name'));
    }
}
