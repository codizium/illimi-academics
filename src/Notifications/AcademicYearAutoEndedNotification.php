<?php

namespace Illimi\Academics\Notifications;

use Illimi\Academics\Models\AcademicYear;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AcademicYearAutoEndedNotification extends Notification implements ShouldQueue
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
            ->subject("Academic Year \"{$this->year->name}\" Has Been Automatically Closed")
            ->greeting("Hello {$notifiable->name},")
            ->line("The academic year **{$this->year->name}** has been automatically marked as **ended** as its end date has passed.")
            ->line("End Date: **{$this->year->end_date?->format('d M Y')}**")
            ->line("If this was in error or you need to reopen the year, please contact your system administrator.")
            ->action('View Academic Years', url('/academics/years'))
            ->salutation('Regards, ' . config('app.name'));
    }
}
