<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Course extends Model
{
    protected $fillable = ['code','name','requirement_type','kota_group_id','credits','is_required','is_placeholder'];
    protected function casts(): array { return ['is_required'=>'boolean','is_placeholder'=>'boolean']; }
    public function kotaGroup() { return $this->belongsTo(KotaGroup::class); }
    public function studentResults() { return $this->hasMany(StudentCourse::class); }
}
