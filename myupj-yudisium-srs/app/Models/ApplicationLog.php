<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApplicationLog extends Model
{
    protected $fillable = ['application_id','actor_id','action','from_status','to_status','description'];
    public function actor() { return $this->belongsTo(User::class, 'actor_id'); }
    public function application() { return $this->belongsTo(YudisiumApplication::class, 'application_id'); }
}
