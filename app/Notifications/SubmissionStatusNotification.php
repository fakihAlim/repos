<?php

namespace App\Notifications;

use App\Enums\SubmissionStatus;
use App\Models\Submission;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SubmissionStatusNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly Submission $submission,
        public readonly SubmissionStatus $newStatus,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $title = $this->submission->title;
        $statusLabel = $this->newStatus->label();

        $mail = (new MailMessage)
            ->subject("[Repository Kampus] Status Karya: {$statusLabel}")
            ->greeting("Halo {$notifiable->name},")
            ->line("Pengajuan karya ilmiah Anda dengan judul \"{$title}\" kini berstatus: {$statusLabel}.");

        if ($this->newStatus === SubmissionStatus::RevisionRequired) {
            $mail->line('Silakan periksa catatan revisi pada bab terkait dan unggah ulang bagian yang diminta.');
        } elseif ($this->newStatus === SubmissionStatus::Published) {
            $mail->line('Karya Anda telah dipublikasikan. Surat Keterangan unggah mandiri tersedia di dasbor Anda.');
        }

        return $mail->action('Buka Dasbor', url('/dashboard'));
    }

    public function toArray(object $notifiable): array
    {
        return [
            'submission_uuid' => $this->submission->uuid,
            'title' => $this->submission->title,
            'status' => $this->newStatus->value,
        ];
    }
}
