<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('yudisium_candidate_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('period_id')->constrained('yudisium_periods')->restrictOnDelete();
            $table->foreignId('program_id')->constrained('programs')->restrictOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('source', 20)->default('csv');
            $table->string('verification_mode', 20)->default('database');
            $table->string('original_filename')->nullable();
            $table->unsignedInteger('total_rows')->default(0);
            $table->unsignedInteger('matched_rows')->default(0);
            $table->unsignedInteger('eligible_rows')->default(0);
            $table->unsignedInteger('not_eligible_rows')->default(0);
            $table->unsignedInteger('not_found_rows')->default(0);
            $table->unsignedInteger('wrong_program_rows')->default(0);
            $table->unsignedInteger('duplicate_rows')->default(0);
            $table->timestamps();
        });

        Schema::create('yudisium_candidates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('batch_id')->nullable()->constrained('yudisium_candidate_batches')->nullOnDelete();
            $table->foreignId('period_id')->constrained('yudisium_periods')->restrictOnDelete();
            $table->foreignId('program_id')->constrained('programs')->restrictOnDelete();
            $table->foreignId('student_id')->nullable()->constrained('students')->nullOnDelete();
            $table->foreignId('application_id')->nullable()->constrained('yudisium_applications')->nullOnDelete();
            $table->string('nim', 30);
            $table->string('student_name')->nullable();
            $table->string('eligibility_status', 30)->default('needs_configuration')->index();
            $table->json('eligibility_snapshot')->nullable();
            $table->unsignedInteger('source_row')->nullable();
            $table->timestamp('imported_at')->nullable();
            $table->timestamps();
            $table->unique(['period_id', 'nim'], 'yudisium_candidate_period_nim_unique');
            $table->index(['program_id', 'period_id', 'eligibility_status'], 'yudisium_candidate_scope_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('yudisium_candidates');
        Schema::dropIfExists('yudisium_candidate_batches');
    }
};
