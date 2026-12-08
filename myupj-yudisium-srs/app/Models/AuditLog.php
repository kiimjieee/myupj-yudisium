<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    protected $table = 'audit_logs';
    protected $fillable = ['actor_id','activity','target_type','target_id','occurred_at'];
    protected function casts(): array { return ['occurred_at'=>'datetime']; }
    public function actor() { return $this->belongsTo(User::class, 'actor_id'); }
}
