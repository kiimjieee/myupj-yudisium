<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RequirementFulfillment extends Model
{
    protected $table = 'requirement_fulfillments';
    protected $fillable = ['application_id','requirement_rule_id','document_id','eligibility_status','note','updated_by','updated_at_status'];
    protected function casts(): array { return ['updated_at_status'=>'datetime']; }
    public function application() { return $this->belongsTo(YudisiumApplication::class, 'application_id'); }
    public function rule() { return $this->belongsTo(RequirementRule::class, 'requirement_rule_id'); }
    public function document() { return $this->belongsTo(ApplicationDocument::class, 'document_id'); }
    public function updater() { return $this->belongsTo(User::class, 'updated_by'); }
    public function verificationResults() { return $this->hasMany(VerificationResult::class, 'fulfillment_id'); }
}
