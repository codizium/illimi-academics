<?php

namespace Illimi\Academics\Notifications;

use Illimi\Academics\Models\AcademicTerm;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AcademicTermAutoEndedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public AcademicTerm $term) {}

    public function via($notifiable): array
    {
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        $yearName = $this->term->academicYear?->name ?? '';

        return (new MailMessage)
            ->subject("Term \"{$this->term->name}\" Has Been Automatically Closed")
            ->greeting("Hello {$notifiable->name},")
            ->line("The term **{$this->term->name}**" . ($yearName ? " ({$yearName})" : '') . " has been automatically marked as **ended**.")
            ->line("End Date: **{$this->term->end_date?->format('d M Y')}**")
            ->line("All associated records remain accessible. Contact your administrator to reopen the term if needed.")
            ->action('View Academic Terms', url('/academics/terms'))
            ->salutation('Regards, ' . config('app.name'));
    }
}
