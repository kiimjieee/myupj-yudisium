<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Unit extends Model
{
    protected $fillable = ['code','name','description'];
    public function users() { return $this->hasMany(User::class); }
    public function approvals() { return $this->hasMany(UnitApproval::class); }
}
