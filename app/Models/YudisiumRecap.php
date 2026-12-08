<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class YudisiumRecap extends Model
{
    protected $table = 'yudisium_recaps';
    protected $fillable = ['period_id','created_by','created_at_report','document_format','file_path','summary'];
    protected function casts(): array { return ['created_at_report'=>'datetime','summary'=>'array']; }
    public function period() { return $this->belongsTo(YudisiumPeriod::class, 'period_id'); }
    public function creator() { return $this->belongsTo(User::class, 'created_by'); }
}
