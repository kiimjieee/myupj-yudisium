<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VerificationResult extends Model
{
    protected $table = 'verification_results';
    protected $fillable = ['application_id','fulfillment_id','verifier_id','unit_id','verifier_type','result','note','verified_at'];
    protected function casts(): array { return ['verified_at'=>'datetime']; }
    public function application() { return $this->belongsTo(YudisiumApplication::class, 'application_id'); }
    public function fulfillment() { return $this->belongsTo(RequirementFulfillment::class, 'fulfillment_id'); }
    public function verifier() { return $this->belongsTo(User::class, 'verifier_id'); }
    public function unit() { return $this->belongsTo(Unit::class); }
}
