<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FinalCheck extends Model
{
    protected $table = 'final_checks';
    protected $fillable = ['application_id','checker_id','final_status','note','checked_at'];
    protected function casts(): array { return ['checked_at'=>'datetime']; }
    public function application() { return $this->belongsTo(YudisiumApplication::class, 'application_id'); }
    public function checker() { return $this->belongsTo(User::class, 'checker_id'); }
}
