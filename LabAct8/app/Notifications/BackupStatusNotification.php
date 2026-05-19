<?php

namespace App\Notifications;

use App\Models\BackupMonitoring;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class BackupStatusNotification extends Notification
{
    use Queueable;

    protected BackupMonitoring $monitoring;

    public function __construct(BackupMonitoring $monitoring)
    {
        $this->monitoring = $monitoring;
    }

    public function via($notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail($notifiable): MailMessage
    {
        $subject = $this->monitoring->status === 'completed'
            ? 'Backup Completed Successfully'
            : 'Backup Failure Alert';

        $mail = (new MailMessage)
            ->subject($subject)
            ->line('A scheduled backup task has finished.')
            ->line('Status: '.ucfirst($this->monitoring->status))
            ->line('Started at: '.$this->monitoring->started_at->toDateTimeString())
            ->line('Completed at: '.$this->monitoring->completed_at?->toDateTimeString())
            ->line('Duration: '.$this->monitoring->duration_seconds.' seconds')
            ->line('Notes: '.$this->monitoring->notes);

        if ($this->monitoring->file_path) {
            $mail->line('Backup archive: '.$this->monitoring->file_path);
        }

        return $mail;
    }

    public function toArray($notifiable): array
    {
        return [
            'status' => $this->monitoring->status,
            'file_path' => $this->monitoring->file_path,
            'notes' => $this->monitoring->notes,
            'started_at' => $this->monitoring->started_at?->toDateTimeString(),
            'completed_at' => $this->monitoring->completed_at?->toDateTimeString(),
        ];
    }
}
