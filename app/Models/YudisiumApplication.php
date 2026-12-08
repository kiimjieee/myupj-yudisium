<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class YudisiumApplication extends Model
{
    protected $fillable = ['student_id','period_id','status','student_note','return_note','submitted_at'];
    protected function casts(): array { return ['submitted_at'=>'datetime']; }
    public function student() { return $this->belongsTo(Student::class); }
    public function period() { return $this->belongsTo(YudisiumPeriod::class, 'period_id'); }
    public function documents() { return $this->hasMany(ApplicationDocument::class, 'application_id'); }
    public function fulfillments() { return $this->hasMany(RequirementFulfillment::class, 'application_id')->with('rule'); }
    public function verificationResults() { return $this->hasMany(VerificationResult::class, 'application_id')->latest('verified_at'); }
    public function finalCheck() { return $this->hasOne(FinalCheck::class, 'application_id'); }
    public function reviews() { return $this->hasMany(ApplicationReview::class, 'application_id'); }
    public function unitApprovals() { return $this->hasMany(UnitApproval::class, 'application_id'); }
    public function logs() { return $this->hasMany(ApplicationLog::class, 'application_id')->latest(); }
}
