<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class YudisiumNotification extends Model
{
    protected $table = 'yudisium_notifications';
    protected $fillable = ['user_id','application_id','message','sent_at','read_at'];
    protected function casts(): array { return ['sent_at'=>'datetime','read_at'=>'datetime']; }
    public function user() { return $this->belongsTo(User::class); }
    public function application() { return $this->belongsTo(YudisiumApplication::class, 'application_id'); }
}
