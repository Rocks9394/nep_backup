<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class TrainerSchoolMappingStatusChanged extends Notification
{
    use Queueable;

    public function __construct(
        public int $schoolId,
        public string $schoolName,
        public string $status,
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array{message: string, school_id: int, school_name: string, status: string}
     */
    public function toDatabase(object $notifiable): array
    {
        $message = $this->status === 'mapped'
            ? "You have been mapped to {$this->schoolName}."
            : "Your trainer mapping with {$this->schoolName} has been removed.";

        return [
            'message' => $message,
            'school_id' => $this->schoolId,
            'school_name' => $this->schoolName,
            'status' => $this->status,
        ];
    }
}
