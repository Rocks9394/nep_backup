<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class TrainerSchoolMappingRequested extends Notification
{
    use Queueable;

    public function __construct(
        public int $trainerId,
        public string $trainerName,
        public int $schoolId,
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array{message: string, trainer_id: int, trainer_name: string, school_id: int}
     */
    public function toDatabase(object $notifiable): array
    {
        return [
            'message' => "{$this->trainerName} requested to map with your school.",
            'trainer_id' => $this->trainerId,
            'trainer_name' => $this->trainerName,
            'school_id' => $this->schoolId,
        ];
    }
}
