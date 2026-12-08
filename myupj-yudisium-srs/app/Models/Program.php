<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Program extends Model
{
    protected $fillable = ['code','name','degree_level'];
    public function students() { return $this->hasMany(Student::class); }
    public function academicRule() { return $this->hasOne(AcademicRule::class); }
    public function users() { return $this->hasMany(User::class); }
    public function requirementRules() { return $this->hasMany(RequirementRule::class); }
}
