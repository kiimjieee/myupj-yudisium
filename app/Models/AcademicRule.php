<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AcademicRule extends Model
{
    protected $fillable = ['program_id','is_configured','min_sks','min_gpa','kota_group_count','kota_min_sks','require_mku','require_wajib_pilihan','wajib_pilihan_min_courses','require_pilihan','pilihan_min_courses'];
    protected function casts(): array { return ['is_configured'=>'boolean','require_mku'=>'boolean','require_wajib_pilihan'=>'boolean','require_pilihan'=>'boolean','min_gpa'=>'decimal:2']; }
    public function program() { return $this->belongsTo(Program::class); }
}
