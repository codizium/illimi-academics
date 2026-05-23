<?php

namespace Illimi\Academics\Notifications;

use Illimi\Academics\Models\AcademicTerm;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AcademicTermEndingNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public AcademicTerm $term,
        public int $daysLeft
    ) {}

    public function via($notifiable): array
    {
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        $endDate   = $this->term->end_date?->format('d M Y') ?? 'N/A';
        $yearName  = $this->term->academicYear?->name ?? '';
        $subject   = $yearName
            ? "Term Ending Soon: \"{$this->term->name}\" ({$yearName}) — {$this->daysLeft} Day(s) Left"
            : "Term Ending Soon: \"{$this->term->name}\" — {$this->daysLeft} Day(s) Left";

        return (new MailMessage)
            ->subject($subject)
            ->greeting("Hello {$notifiable->name},")
            ->line("The term **{$this->term->name}**" . ($yearName ? " ({$yearName})" : '') . " ends in **{$this->daysLeft} day(s)**.")
            ->line("End Date: **{$endDate}**")
            ->line("Recommended actions before term close:")
            ->line("• Publish all pending results and report cards")
            ->line("• Finalise attendance registers")
            ->line("• Generate report tokens for students")
            ->line("• Follow up on unpaid fee invoices")
            ->action('Manage Academic Terms', url('/academics/terms'))
            ->salutation('Regards, ' . config('app.name'));
    }
}
