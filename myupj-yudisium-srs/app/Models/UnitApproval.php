<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UnitApproval extends Model
{
    protected $fillable = ['application_id','unit_id','status','approved_by','note','review_checks','review_reference','review_data','decided_at'];
    protected function casts(): array { return ['decided_at'=>'datetime','review_checks'=>'array','review_data'=>'array']; }
    public function application() { return $this->belongsTo(YudisiumApplication::class, 'application_id'); }
    public function unit() { return $this->belongsTo(Unit::class); }
    public function approver() { return $this->belongsTo(User::class, 'approved_by'); }
}
