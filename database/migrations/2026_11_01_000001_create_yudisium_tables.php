<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('programs', function (Blueprint $table) {
            $table->id(); $table->string('code', 20)->unique(); $table->string('name'); $table->string('degree_level', 30); $table->timestamps();
        });
        Schema::create('units', function (Blueprint $table) {
            $table->id(); $table->string('code', 40)->unique(); $table->string('name'); $table->string('description')->nullable(); $table->timestamps();
        });
        Schema::create('users', function (Blueprint $table) {
            $table->id(); $table->string('name'); $table->string('username')->unique(); $table->string('email')->nullable()->unique();
            $table->string('password'); $table->string('role', 30)->index();
            $table->foreignId('program_id')->nullable()->constrained('programs')->nullOnDelete();
            $table->foreignId('unit_id')->nullable()->constrained('units')->nullOnDelete();
            $table->boolean('must_change_password')->default(false); $table->rememberToken(); $table->timestamps();
        });
        Schema::create('students', function (Blueprint $table) {
            $table->id(); $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('nim', 30)->unique(); $table->string('name'); $table->foreignId('program_id')->constrained()->restrictOnDelete();
            $table->foreignId('advisor_user_id')->nullable()->constrained('users')->nullOnDelete(); $table->string('advisor_name')->nullable();
            $table->string('program_type')->nullable(); $table->string('study_system')->nullable(); $table->string('gender', 5)->nullable();
            $table->string('birth_info')->nullable(); $table->string('intake_myupj')->nullable();
            $table->unsignedSmallInteger('total_sks')->default(0); $table->decimal('gpa', 3, 2)->nullable();
            $table->unsignedTinyInteger('study_semesters')->nullable(); $table->boolean('grade_below_b_minus')->default(false);
            $table->string('graduation_predicate')->nullable(); $table->unsignedInteger('jsdp_points')->default(0);
            $table->string('historical_status')->nullable(); $table->json('legacy_snapshot')->nullable();
            $table->timestamps();
        });
        Schema::create('academic_rules', function (Blueprint $table) {
            $table->id(); $table->foreignId('program_id')->unique()->constrained()->cascadeOnDelete();
            $table->boolean('is_configured')->default(false); $table->unsignedSmallInteger('min_sks')->nullable();
            $table->decimal('min_gpa', 3, 2)->nullable(); $table->unsignedTinyInteger('kota_group_count')->nullable();
            $table->unsignedSmallInteger('kota_min_sks')->nullable(); $table->boolean('require_mku')->default(true);
            $table->boolean('require_wajib_pilihan')->default(true); $table->unsignedTinyInteger('wajib_pilihan_min_courses')->default(1);
            $table->boolean('require_pilihan')->default(true); $table->unsignedTinyInteger('pilihan_min_courses')->default(1);
            $table->timestamps();
        });
        Schema::create('kota_groups', function (Blueprint $table) {
            $table->id(); $table->string('code', 30)->unique(); $table->string('name');
            $table->boolean('is_placeholder')->default(true); $table->timestamps();
        });
        Schema::create('courses', function (Blueprint $table) {
            $table->id(); $table->string('code', 40)->unique(); $table->string('name');
            $table->string('requirement_type', 30)->index(); $table->foreignId('kota_group_id')->nullable()->constrained('kota_groups')->nullOnDelete();
            $table->unsignedTinyInteger('credits')->default(0); $table->boolean('is_required')->default(false);
            $table->boolean('is_placeholder')->default(false); $table->timestamps();
        });
        Schema::create('student_courses', function (Blueprint $table) {
            $table->id(); $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_id')->constrained()->restrictOnDelete(); $table->string('semester', 30)->nullable();
            $table->string('grade', 5)->nullable(); $table->string('completion_status', 20)->default('lulus');
            $table->string('source', 30)->default('manual'); $table->timestamps();
            $table->unique(['student_id', 'course_id', 'semester'], 'student_course_semester_unique');
        });
        Schema::create('yudisium_periods', function (Blueprint $table) {
            $table->id(); $table->string('code', 30)->unique(); $table->string('name');
            $table->date('opens_at')->nullable(); $table->date('closes_at')->nullable();
            $table->boolean('is_active')->default(false); $table->timestamps();
        });
        Schema::create('yudisium_applications', function (Blueprint $table) {
            $table->id(); $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('period_id')->constrained('yudisium_periods')->restrictOnDelete();
            $table->string('status', 40)->default('draft')->index(); $table->text('student_note')->nullable();
            $table->text('return_note')->nullable(); $table->timestamp('submitted_at')->nullable(); $table->timestamps();
            $table->unique(['student_id', 'period_id'], 'student_period_unique');
        });
        Schema::create('application_documents', function (Blueprint $table) {
            $table->id(); $table->foreignId('application_id')->constrained('yudisium_applications')->cascadeOnDelete();
            $table->string('document_type', 40)->index(); $table->string('original_name'); $table->string('file_path');
            $table->string('mime_type', 120)->nullable(); $table->unsignedBigInteger('file_size')->default(0);
            $table->string('review_status', 20)->default('pending'); $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('review_note')->nullable(); $table->timestamp('reviewed_at')->nullable(); $table->timestamps();
        });
        Schema::create('application_reviews', function (Blueprint $table) {
            $table->id(); $table->foreignId('application_id')->constrained('yudisium_applications')->cascadeOnDelete();
            $table->string('stage', 30); $table->string('status', 20)->default('pending');
            $table->foreignId('reviewer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('note')->nullable(); $table->timestamp('reviewed_at')->nullable(); $table->timestamps();
            $table->unique(['application_id', 'stage'], 'application_review_stage_unique');
        });
        Schema::create('unit_approvals', function (Blueprint $table) {
            $table->id(); $table->foreignId('application_id')->constrained('yudisium_applications')->cascadeOnDelete();
            $table->foreignId('unit_id')->constrained()->cascadeOnDelete(); $table->string('status', 20)->default('pending');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('note')->nullable(); $table->timestamp('decided_at')->nullable(); $table->timestamps();
            $table->unique(['application_id', 'unit_id'], 'application_unit_unique');
        });
        Schema::create('application_logs', function (Blueprint $table) {
            $table->id(); $table->foreignId('application_id')->constrained('yudisium_applications')->cascadeOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete(); $table->string('action', 60);
            $table->string('from_status', 40)->nullable(); $table->string('to_status', 40)->nullable();
            $table->text('description')->nullable(); $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('application_logs');
        Schema::dropIfExists('unit_approvals'); Schema::dropIfExists('application_reviews');
        Schema::dropIfExists('application_documents'); Schema::dropIfExists('yudisium_applications');
        Schema::dropIfExists('yudisium_periods'); Schema::dropIfExists('student_courses'); Schema::dropIfExists('courses');
        Schema::dropIfExists('kota_groups'); Schema::dropIfExists('academic_rules'); Schema::dropIfExists('students');
        Schema::dropIfExists('users'); Schema::dropIfExists('units'); Schema::dropIfExists('programs');
    }
};
