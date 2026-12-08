<?php

namespace App\Services;

use App\Models\ApplicationLog;
use App\Models\YudisiumApplication;
use App\Models\YudisiumNotification;
use App\Models\AuditLog;
use App\Models\User;

class SrsActivityService
{
    public function log(YudisiumApplication $application, ?int $actorId, string $action, ?string $from, ?string $to, ?string $description = null): void
    {
        ApplicationLog::create([
            'application_id' => $application->id,
            'actor_id' => $actorId,
            'action' => $action,
            'from_status' => $from,
            'to_status' => $to,
            'description' => $description,
        ]);
        $this->audit(
            $action.' | '.$from.' → '.$to.($description ? ' | '.$description : ''),
            $actorId,
            'YudisiumApplication',
            $application->id
        );
    }

    public function audit(string $activity, ?int $actorId = null, ?string $targetType = null, ?int $targetId = null): void
    {
        AuditLog::create(['actor_id'=>$actorId, 'activity'=>$activity, 'target_type'=>$targetType, 'target_id'=>$targetId, 'occurred_at'=>now()]);
    }

    public function notify(User|int|null $user, string $message, ?int $applicationId = null): void
    {
        $userId = $user instanceof User ? $user->id : $user;
        if (!$userId) return;
        YudisiumNotification::create([
            'user_id' => $userId,
            'application_id' => $applicationId,
            'message' => $message,
            'sent_at' => now(),
        ]);
    }
}
