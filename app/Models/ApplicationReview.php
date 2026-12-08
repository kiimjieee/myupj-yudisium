<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ApplicationReview extends Model
{
    protected $fillable = ['application_id','stage','status','reviewer_id','note','review_checks','review_reference','reviewed_at'];
    protected function casts(): array { return ['reviewed_at'=>'datetime','review_checks'=>'array']; }

    protected static function booted(): void
    {
        // The final-check record now uses this table too, but remains exposed
        // through the separate FinalCheck model/relation.
        static::addGlobalScope('exclude_final_check_stage', function (Builder $query): void {
            $query->where('stage', '!=', 'final');
        });
    }

    public function application() { return $this->belongsTo(YudisiumApplication::class, 'application_id'); }
    public function reviewer() { return $this->belongsTo(User::class, 'reviewer_id'); }
}
