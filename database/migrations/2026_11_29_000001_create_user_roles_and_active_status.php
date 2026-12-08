<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('users', 'is_active')) {
            Schema::table('users', function (Blueprint $table) {
                $table->boolean('is_active')->default(true);
            });
        }

        if (!Schema::hasTable('user_roles')) {
            Schema::create('user_roles', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('role', 40);
                $table->foreignId('program_id')->nullable()->constrained('programs')->nullOnDelete();
                $table->foreignId('unit_id')->nullable()->constrained('units')->nullOnDelete();
                $table->timestamps();
                $table->index(['role', 'program_id'], 'user_roles_role_program_idx');
                $table->index(['role', 'unit_id'], 'user_roles_role_unit_idx');
            });
        }

        // Give each existing account an assignment matching its current single role.
        DB::table('users')->orderBy('id')->chunk(100, function ($users): void {
            foreach ($users as $user) {
                if (empty($user->role)) {
                    continue;
                }
                $query = DB::table('user_roles')
                    ->where('user_id', $user->id)
                    ->where('role', $user->role);
                $user->program_id === null ? $query->whereNull('program_id') : $query->where('program_id', $user->program_id);
                $user->unit_id === null ? $query->whereNull('unit_id') : $query->where('unit_id', $user->unit_id);
                if (!$query->exists()) {
                    DB::table('user_roles')->insert([
                        'user_id' => $user->id,
                        'role' => $user->role,
                        'program_id' => $user->program_id,
                        'unit_id' => $user->unit_id,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_roles');
        if (Schema::hasColumn('users', 'is_active')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('is_active');
            });
        }
    }
};
