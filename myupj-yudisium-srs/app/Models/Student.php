<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Student extends Model
{
    protected $fillable = ['user_id','nim','name','program_id','specialization','advisor_user_id','advisor_name','program_type','study_system','gender','birth_info','intake_myupj','total_sks','gpa','study_semesters','grade_below_b_minus','graduation_predicate','jsdp_points','historical_status','legacy_snapshot'];
    protected function casts(): array { return ['gpa' => 'decimal:2','grade_below_b_minus' => 'boolean','legacy_snapshot' => 'array']; }
    public function user() { return $this->belongsTo(User::class); }
    public function program() { return $this->belongsTo(Program::class); }
    public function advisor() { return $this->belongsTo(User::class, 'advisor_user_id'); }
    public function applications() { return $this->hasMany(YudisiumApplication::class); }
    public function academicData() { return $this->hasMany(AcademicData::class); }
    public function candidateEntries() { return $this->hasMany(YudisiumCandidate::class); }
    public function courseResults() { return $this->hasMany(StudentCourse::class); }
}
