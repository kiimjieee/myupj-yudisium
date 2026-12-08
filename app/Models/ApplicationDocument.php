<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApplicationDocument extends Model
{
    protected $fillable = ['application_id','document_type','original_name','file_path','mime_type','file_size','review_status','reviewed_by','review_note','reviewed_at'];
    protected function casts(): array { return ['reviewed_at'=>'datetime']; }
    public function application() { return $this->belongsTo(YudisiumApplication::class, 'application_id'); }
    public function reviewer() { return $this->belongsTo(User::class, 'reviewed_by'); }
    public function fulfillments() { return $this->hasMany(RequirementFulfillment::class, 'document_id'); }
}
