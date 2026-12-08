<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class YudisiumCandidate extends Model
{
    protected $fillable = [
        'batch_id', 'period_id', 'program_id', 'student_id', 'application_id',
        'nim', 'student_name', 'eligibility_status', 'eligibility_snapshot',
        'source_row', 'imported_at',
    ];

    protected function casts(): array
    {
        return ['eligibility_snapshot' => 'array', 'imported_at' => 'datetime'];
    }

    public function batch() { return $this->belongsTo(YudisiumCandidateBatch::class, 'batch_id'); }
    public function period() { return $this->belongsTo(YudisiumPeriod::class, 'period_id'); }
    public function program() { return $this->belongsTo(Program::class); }
    public function student() { return $this->belongsTo(Student::class); }
    public function application() { return $this->belongsTo(YudisiumApplication::class); }
}
