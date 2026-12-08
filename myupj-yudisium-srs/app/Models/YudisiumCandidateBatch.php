<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class YudisiumCandidateBatch extends Model
{
    protected $fillable = [
        'period_id', 'program_id', 'created_by', 'source', 'verification_mode', 'original_filename',
        'total_rows', 'matched_rows', 'eligible_rows', 'not_eligible_rows',
        'not_found_rows', 'wrong_program_rows', 'duplicate_rows',
    ];

    public function period() { return $this->belongsTo(YudisiumPeriod::class, 'period_id'); }
    public function program() { return $this->belongsTo(Program::class); }
    public function creator() { return $this->belongsTo(User::class, 'created_by'); }
    public function candidates() { return $this->hasMany(YudisiumCandidate::class, 'batch_id'); }
}
