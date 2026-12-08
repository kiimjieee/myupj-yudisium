<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Final-check stage stored alongside Dosen PA/Kaprodi reviews. */
class FinalCheck extends Model
{
    protected $table = 'application_reviews';
    protected $fillable = ['application_id','checker_id','final_status','note','checked_at'];

    protected function casts(): array { return ['checked_at'=>'datetime']; }

    protected static function booted(): void
    {
        static::addGlobalScope('final_check_stage', function (Builder $query): void {
            $query->where('stage', 'final');
        });

        static::creating(function (self $check): void {
            $check->stage = 'final';
            $check->status = 'completed';
        });
    }

    public function application() { return $this->belongsTo(YudisiumApplication::class, 'application_id'); }
    public function checker() { return $this->belongsTo(User::class, 'checker_id'); }
}
