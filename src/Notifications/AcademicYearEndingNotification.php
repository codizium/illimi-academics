<?php

namespace Illimi\Academics\Notifications;

use Illimi\Academics\Models\AcademicYear;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AcademicYearEndingNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public AcademicYear $year,
        public int $daysLeft
    ) {}

    public function via($notifiable): array
    {
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        $endDate = $this->year->end_date?->format('d M Y') ?? 'N/A';

        return (new MailMessage)
            ->subject("Action Required: Academic Year \"{$this->year->name}\" Ends in {$this->daysLeft} Day(s)")
            ->greeting("Hello {$notifiable->name},")
            ->line("This is a reminder that the academic year **{$this->year->name}** is ending in **{$this->daysLeft} day(s)**.")
            ->line("End Date: **{$endDate}**")
            ->line("Please ensure the following are completed before the year closes:")
            ->line("• All student results and assessments are finalised")
            ->line("• Outstanding fee invoices are reviewed")
            ->line("• Attendance records are up to date")
            ->line("• Any pending promotions or transfers are processed")
            ->action('Manage Academic Years', url('/academics/years'))
            ->salutation('Regards, ' . config('app.name'));
    }
}
