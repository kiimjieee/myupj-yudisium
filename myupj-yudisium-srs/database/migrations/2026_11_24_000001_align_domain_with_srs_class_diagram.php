<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Make this migration safe to resume after a previous partial MySQL run.
     * MySQL DDL is not fully transactional: a failed migration can leave tables
     * that were created before the failure. Existing tables are therefore kept.
     */
    public function up(): void
    {
        // Mahasiswa: specialization is optional and may already exist after a partial run.
        if (Schema::hasTable('students') && !Schema::hasColumn('students', 'specialization')) {
            Schema::table('students', function (Blueprint $table) {
                $table->string('specialization', 120)->nullable()->after('program_id');
            });
        }

        // DataAkademik: snapshot ringkasan data dari MyUPJ; sistem tidak mengelola nilai/KRS.
        if (!Schema::hasTable('academic_data')) {
            Schema::create('academic_data', function (Blueprint $table) {
                $table->id();
                $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
                $table->foreignId('period_id')->nullable()->constrained('yudisium_periods')->nullOnDelete();
                $table->unsignedSmallInteger('total_sks')->default(0);
                $table->json('grade_summary')->nullable();
                $table->json('course_summary')->nullable();
                $table->string('source_data', 120)->default('MyUPJ');
                $table->timestamp('synced_at')->nullable();
                $table->timestamps();
                $table->index(['student_id', 'period_id'], 'academic_student_period_idx');
            });
        }

        // AturanPersyaratan: aturan dapat berbeda menurut program studi/peminatan.
        if (!Schema::hasTable('requirement_rules')) {
            Schema::create('requirement_rules', function (Blueprint $table) {
                $table->id();
                $table->foreignId('program_id')->nullable()->constrained('programs')->cascadeOnDelete();
                $table->string('specialization', 120)->nullable();
                $table->string('requirement_key', 60)->unique('req_rule_key_unique');
                $table->string('name', 180);
                $table->text('condition_text')->nullable();
                $table->string('document_format', 80)->default('PDF/JPG');
                $table->decimal('max_size_mb', 4, 1)->default(5.0);
                $table->string('requirement_type', 30)->default('document');
                $table->string('document_type', 40)->nullable();
                $table->boolean('is_required')->default(true);
                $table->boolean('is_active')->default(true);
                $table->json('rule_config')->nullable();
                $table->timestamps();
                $table->index(['program_id', 'specialization', 'is_active'], 'req_rule_program_spec_active_idx');
            });
        }

        // PemenuhanPersyaratan: satu status per aturan pada satu pendaftaran.
        if (!Schema::hasTable('requirement_fulfillments')) {
            Schema::create('requirement_fulfillments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('application_id')->constrained('yudisium_applications')->cascadeOnDelete();
                $table->foreignId('requirement_rule_id')->constrained('requirement_rules')->restrictOnDelete();
                $table->foreignId('document_id')->nullable()->constrained('application_documents')->nullOnDelete();
                $table->string('eligibility_status', 30)->default('belum_terpenuhi');
                $table->text('note')->nullable();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('updated_at_status')->nullable();
                $table->timestamps();
                $table->unique(['application_id', 'requirement_rule_id'], 'application_requirement_unique');
                $table->index(['application_id', 'eligibility_status'], 'fulfillment_app_status_idx');
            });
        }

        // HasilVerifikasi: riwayat keputusan Prodi maupun Unit Terkait.
        if (!Schema::hasTable('verification_results')) {
            Schema::create('verification_results', function (Blueprint $table) {
                $table->id();
                $table->foreignId('application_id')->constrained('yudisium_applications')->cascadeOnDelete();
                $table->foreignId('fulfillment_id')->nullable()->constrained('requirement_fulfillments')->nullOnDelete();
                $table->foreignId('verifier_id')->constrained('users')->restrictOnDelete();
                $table->foreignId('unit_id')->nullable()->constrained('units')->nullOnDelete();
                $table->string('verifier_type', 20); // prodi | unit
                $table->string('result', 20); // valid | belum_valid
                $table->text('note')->nullable();
                $table->timestamp('verified_at');
                $table->timestamps();
                $table->index(
                    ['application_id', 'verifier_type', 'verified_at'],
                    'vr_app_verifier_at_idx'
                );
            });
        }

        // The table may exist without this index if the earlier migration failed
        // while MySQL was creating the original, automatically named (too long) index.
        if (Schema::hasTable('verification_results') && !$this->indexExists('verification_results', 'vr_app_verifier_at_idx')) {
            Schema::table('verification_results', function (Blueprint $table) {
                $table->index(
                    ['application_id', 'verifier_type', 'verified_at'],
                    'vr_app_verifier_at_idx'
                );
            });
        }

        // PengecekanAkhir oleh Fakultas/Dekan.
        if (!Schema::hasTable('final_checks')) {
            Schema::create('final_checks', function (Blueprint $table) {
                $table->id();
                $table->foreignId('application_id')->unique('final_check_application_unique')->constrained('yudisium_applications')->cascadeOnDelete();
                $table->foreignId('checker_id')->constrained('users')->restrictOnDelete();
                $table->string('final_status', 25); // layak | belum_layak
                $table->text('note')->nullable();
                $table->timestamp('checked_at');
                $table->timestamps();
            });
        }

        // RekapYudisium.
        if (!Schema::hasTable('yudisium_recaps')) {
            Schema::create('yudisium_recaps', function (Blueprint $table) {
                $table->id();
                $table->foreignId('period_id')->constrained('yudisium_periods')->restrictOnDelete();
                $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
                $table->dateTime('created_at_report');
                $table->string('document_format', 20)->default('csv');
                $table->string('file_path')->nullable();
                $table->json('summary')->nullable();
                $table->timestamps();
            });
        }

        // AuditLog global untuk perubahan periode/aturan dan aktivitas administratif.
        if (!Schema::hasTable('audit_logs')) {
            Schema::create('audit_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('activity', 180);
                $table->string('target_type', 80)->nullable();
                $table->unsignedBigInteger('target_id')->nullable();
                $table->timestamp('occurred_at');
                $table->timestamps();
                $table->index(['target_type', 'target_id'], 'audit_target_idx');
            });
        }

        // Notifikasi aplikasi (terpisah dari tabel notifications bawaan Laravel).
        if (!Schema::hasTable('yudisium_notifications')) {
            Schema::create('yudisium_notifications', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('application_id')->nullable()->constrained('yudisium_applications')->cascadeOnDelete();
                $table->text('message');
                $table->timestamp('sent_at');
                $table->timestamp('read_at')->nullable();
                $table->timestamps();
                $table->index(['user_id', 'read_at'], 'notification_user_read_idx');
            });
        }
    }

    /** Check the current database for an index by its explicit name. */
    private function indexExists(string $tableName, string $indexName): bool
    {
        $result = DB::selectOne(
            'SELECT COUNT(*) AS aggregate
             FROM information_schema.statistics
             WHERE table_schema = DATABASE()
               AND table_name = ?
               AND index_name = ?',
            [$tableName, $indexName]
        );

        return (int) ($result->aggregate ?? 0) > 0;
    }

    public function down(): void
    {
        Schema::dropIfExists('yudisium_notifications');
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('yudisium_recaps');
        Schema::dropIfExists('final_checks');
        Schema::dropIfExists('verification_results');
        Schema::dropIfExists('requirement_fulfillments');
        Schema::dropIfExists('requirement_rules');
        Schema::dropIfExists('academic_data');

        if (Schema::hasTable('students') && Schema::hasColumn('students', 'specialization')) {
            Schema::table('students', function (Blueprint $table) {
                $table->dropColumn('specialization');
            });
        }
    }
};
