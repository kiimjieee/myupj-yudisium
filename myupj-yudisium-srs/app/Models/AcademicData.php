<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AcademicData extends Model
{
    protected $table = 'academic_data';
    protected $fillable = ['student_id','period_id','total_sks','grade_summary','course_summary','source_data','synced_at'];
    protected function casts(): array { return ['grade_summary'=>'array','course_summary'=>'array','synced_at'=>'datetime']; }
    public function student() { return $this->belongsTo(Student::class); }
    public function period() { return $this->belongsTo(YudisiumPeriod::class, 'period_id'); }
}
