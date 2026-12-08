<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Compatibility model: application history now shares the audit_logs table.
 * Keeping this model means existing controllers and Blade relations do not need
 * to change their ApplicationLog API.
 */
class ApplicationLog extends Model
{
    protected $table = 'audit_logs';

    protected $fillable = ['application_id', 'actor_id', 'action', 'from_status', 'to_status', 'description'];

    protected static function booted(): void
    {
        static::creating(function (self $log): void {
            $from = (string) ($log->from_status ?? '');
            $to = (string) ($log->to_status ?? '');
            $activity = (string) $log->action.' | '.$from.' → '.$to;
            if ($log->description !== null && $log->description !== '') {
                $activity .= ' | '.$log->description;
            }

            $log->activity = function_exists('mb_substr') ? mb_substr($activity, 0, 180) : substr($activity, 0, 180);
            $log->target_type = 'YudisiumApplication';
            $log->target_id = $log->application_id;
            $log->occurred_at = $log->created_at ?? now();
        });
    }

    public function actor() { return $this->belongsTo(User::class, 'actor_id'); }
    public function application() { return $this->belongsTo(YudisiumApplication::class, 'application_id'); }
}
