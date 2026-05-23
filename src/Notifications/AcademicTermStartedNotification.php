<?php

namespace Illimi\Academics\Notifications;

use Illimi\Academics\Models\AcademicTerm;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AcademicTermStartedNotification extends Notification implements ShouldQueue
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
            ->subject("Term \"{$this->term->name}\" Has Started")
            ->greeting("Hello {$notifiable->name},")
            ->line("The term **{$this->term->name}**" . ($yearName ? " ({$yearName})" : '') . " has been automatically activated.")
            ->line("Start Date: **{$this->term->start_date?->format('d M Y')}**")
            ->line("End Date: **{$this->term->end_date?->format('d M Y')}**")
            ->action('View Academic Terms', url('/academics/terms'))
            ->salutation('Regards, ' . config('app.name'));
    }
}
