<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class YudisiumPeriod extends Model
{
    protected $fillable = ['code','name','opens_at','closes_at','is_active'];
    protected function casts(): array { return ['opens_at'=>'date','closes_at'=>'date','is_active'=>'boolean']; }
    public function applications() { return $this->hasMany(YudisiumApplication::class, 'period_id'); }
    public function candidateBatches() { return $this->hasMany(YudisiumCandidateBatch::class, 'period_id'); }
    public function candidates() { return $this->hasMany(YudisiumCandidate::class, 'period_id'); }
    public function academicData() { return $this->hasMany(AcademicData::class, 'period_id'); }
    public function recaps() { return $this->hasMany(YudisiumRecap::class, 'period_id'); }
    public function isOpenForRegistration(): bool
    {
        if (!$this->is_active) return false;
        $today = now()->toDateString();
        if ($this->opens_at && $today < $this->opens_at->toDateString()) return false;
        if ($this->closes_at && $today > $this->closes_at->toDateString()) return false;
        return true;
    }
}
