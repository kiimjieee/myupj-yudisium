<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KotaGroup extends Model
{
    protected $fillable = ['code','name','is_placeholder'];
    protected function casts(): array { return ['is_placeholder'=>'boolean']; }
    public function courses() { return $this->hasMany(Course::class); }
}
