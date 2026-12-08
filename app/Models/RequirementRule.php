<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RequirementRule extends Model
{
    protected $table = 'requirement_rules';
    protected $fillable = ['program_id','specialization','requirement_key','name','condition_text','document_format','max_size_mb','requirement_type','document_type','is_required','is_active','rule_config'];
    protected function casts(): array { return ['is_required'=>'boolean','is_active'=>'boolean','max_size_mb'=>'decimal:1','rule_config'=>'array']; }
    public function program() { return $this->belongsTo(Program::class); }
    public function fulfillments() { return $this->hasMany(RequirementFulfillment::class); }
}
