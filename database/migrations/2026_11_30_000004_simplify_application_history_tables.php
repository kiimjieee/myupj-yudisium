<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Reduce two duplicate history tables without changing application behavior:
     * - final_checks is folded into application_reviews with stage=final.
     * - application_logs is folded into audit_logs using structured application fields.
     *
     * Existing rows are copied before the old tables are dropped. This migration is
     * designed for MariaDB/MySQL, where DDL statements are not fully transactional.
     */
    public function up(): void
    {
        $this->extendApplicationReviews();
        $this->mergeFinalChecks();
        $this->extendAuditLogs();
        $this->mergeApplicationLogs();
    }

    private function extendApplicationReviews(): void
    {
        if (!Schema::hasTable('application_reviews')) {
            return;
        }

        if (!Schema::hasColumn('application_reviews', 'final_status')) {
            Schema::table('application_reviews', function (Blueprint $table): void {
                $table->string('final_status', 25)->nullable()->after('status');
            });
        }

        if (!Schema::hasColumn('application_reviews', 'checker_id')) {
            Schema::table('application_reviews', function (Blueprint $table): void {
                $table->foreignId('checker_id')->nullable()->after('reviewer_id')
                    ->constrained('users')->nullOnDelete();
            });
        }

        if (!Schema::hasColumn('application_reviews', 'checked_at')) {
            Schema::table('application_reviews', function (Blueprint $table): void {
                $table->timestamp('checked_at')->nullable()->after('reviewed_at');
            });
        }
    }

    private function mergeFinalChecks(): void
    {
        if (!Schema::hasTable('final_checks') || !Schema::hasTable('application_reviews')) {
            return;
        }

        DB::table('final_checks')->orderBy('id')->chunk(200, function ($rows): void {
            foreach ($rows as $row) {
                $payload = [
                    'status' => 'completed',
                    'final_status' => $row->final_status,
                    'checker_id' => $row->checker_id,
                    'note' => $row->note,
                    'checked_at' => $row->checked_at,
                    'reviewed_at' => $row->checked_at,
                    'updated_at' => $row->updated_at ?? now(),
                ];

                $existing = DB::table('application_reviews')
                    ->where('application_id', $row->application_id)
                    ->where('stage', 'final')
                    ->first();

                if ($existing) {
                    DB::table('application_reviews')->where('id', $existing->id)->update($payload);
                } else {
                    DB::table('application_reviews')->insert($payload + [
                        'application_id' => $row->application_id,
                        'stage' => 'final',
                        'reviewer_id' => null,
                        'review_checks' => null,
                        'review_reference' => null,
                        'created_at' => $row->created_at ?? now(),
                    ]);
                }
            }
        });

        // Drop only after every final-check row has been copied.
        Schema::dropIfExists('final_checks');
    }

    private function extendAuditLogs(): void
    {
        if (!Schema::hasTable('audit_logs')) {
            return;
        }

        Schema::table('audit_logs', function (Blueprint $table): void {
            if (!Schema::hasColumn('audit_logs', 'application_id')) {
                $table->unsignedBigInteger('application_id')->nullable();
            }
            if (!Schema::hasColumn('audit_logs', 'action')) {
                $table->string('action', 60)->nullable();
            }
            if (!Schema::hasColumn('audit_logs', 'from_status')) {
                $table->string('from_status', 40)->nullable();
            }
            if (!Schema::hasColumn('audit_logs', 'to_status')) {
                $table->string('to_status', 40)->nullable();
            }
            if (!Schema::hasColumn('audit_logs', 'description')) {
                $table->text('description')->nullable();
            }
            if (!Schema::hasIndex('audit_logs', 'audit_logs_application_id_idx')) {
                $table->index('application_id', 'audit_logs_application_id_idx');
            }
        });
    }

    private function mergeApplicationLogs(): void
    {
        if (!Schema::hasTable('application_logs') || !Schema::hasTable('audit_logs')) {
            return;
        }

        DB::table('application_logs')->orderBy('id')->chunk(200, function ($rows): void {
            foreach ($rows as $row) {
                $from = (string) ($row->from_status ?? '');
                $to = (string) ($row->to_status ?? '');
                $activity = $row->action.' | '.$from.' → '.$to;
                if ($row->description !== null && $row->description !== '') {
                    $activity .= ' | '.$row->description;
                }
                $activity = function_exists('mb_substr') ? mb_substr($activity, 0, 180) : substr($activity, 0, 180);
                $occurredAt = $row->created_at ?? now();

                // Reuse the mirrored generic audit row when SrsActivityService had
                // already written it; this avoids retaining two copies of one event.
                $existing = DB::table('audit_logs')
                    ->where('target_type', 'YudisiumApplication')
                    ->where('target_id', $row->application_id)
                    ->where('activity', $activity)
                    ->where('occurred_at', $occurredAt)
                    ->first();

                $structured = [
                    'application_id' => $row->application_id,
                    'action' => $row->action,
                    'from_status' => $row->from_status,
                    'to_status' => $row->to_status,
                    'description' => $row->description,
                    'actor_id' => $row->actor_id,
                    'target_type' => 'YudisiumApplication',
                    'target_id' => $row->application_id,
                    'occurred_at' => $occurredAt,
                    'updated_at' => $row->updated_at ?? now(),
                ];

                if ($existing) {
                    DB::table('audit_logs')->where('id', $existing->id)->update($structured);
                } else {
                    DB::table('audit_logs')->insert($structured + [
                        'activity' => $activity,
                        'created_at' => $row->created_at ?? now(),
                    ]);
                }
            }
        });

        // The application-specific history now lives in audit_logs.
        Schema::dropIfExists('application_logs');
    }

    public function down(): void
    {
        // Restore final_checks first, then move its rows out of application_reviews.
        if (!Schema::hasTable('final_checks')) {
            Schema::create('final_checks', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('application_id')->unique()->constrained('yudisium_applications')->cascadeOnDelete();
                $table->foreignId('checker_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('final_status', 25);
                $table->text('note')->nullable();
                $table->timestamp('checked_at')->nullable();
                $table->timestamps();
            });
        }

        if (Schema::hasTable('application_reviews') && Schema::hasColumn('application_reviews', 'final_status')) {
            DB::table('application_reviews')->where('stage', 'final')->orderBy('id')->chunk(200, function ($rows): void {
                foreach ($rows as $row) {
                    DB::table('final_checks')->updateOrInsert(
                        ['application_id' => $row->application_id],
                        [
                            'checker_id' => $row->checker_id,
                            'final_status' => $row->final_status ?? 'belum_layak',
                            'note' => $row->note,
                            'checked_at' => $row->checked_at ?? $row->reviewed_at ?? now(),
                            'created_at' => $row->created_at ?? now(),
                            'updated_at' => $row->updated_at ?? now(),
                        ]
                    );
                }
            });
            DB::table('application_reviews')->where('stage', 'final')->delete();
        }

        // Restore the application-specific log table and move its structured rows back.
        if (!Schema::hasTable('application_logs')) {
            Schema::create('application_logs', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('application_id')->constrained('yudisium_applications')->cascadeOnDelete();
                $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('action', 60);
                $table->string('from_status', 40)->nullable();
                $table->string('to_status', 40)->nullable();
                $table->text('description')->nullable();
                $table->timestamps();
            });
        }

        if (Schema::hasTable('audit_logs') && Schema::hasColumn('audit_logs', 'application_id')) {
            DB::table('audit_logs')->whereNotNull('application_id')->whereNotNull('action')->orderBy('id')->chunk(200, function ($rows): void {
                foreach ($rows as $row) {
                    DB::table('application_logs')->insert([
                        'application_id' => $row->application_id,
                        'actor_id' => $row->actor_id,
                        'action' => $row->action,
                        'from_status' => $row->from_status,
                        'to_status' => $row->to_status,
                        'description' => $row->description,
                        'created_at' => $row->created_at ?? $row->occurred_at,
                        'updated_at' => $row->updated_at ?? $row->occurred_at,
                    ]);
                }
            });
            DB::table('audit_logs')->whereNotNull('application_id')->whereNotNull('action')->delete();
        }

        if (Schema::hasTable('audit_logs')) {
            Schema::table('audit_logs', function (Blueprint $table): void {
                if (Schema::hasIndex('audit_logs', 'audit_logs_application_id_idx')) {
                    $table->dropIndex('audit_logs_application_id_idx');
                }
                $columns = ['application_id', 'action', 'from_status', 'to_status', 'description'];
                $present = array_values(array_filter($columns, fn (string $column) => Schema::hasColumn('audit_logs', $column)));
                if ($present) $table->dropColumn($present);
            });
        }

        if (Schema::hasTable('application_reviews')) {
            if (Schema::hasColumn('application_reviews', 'checker_id')) {
                Schema::table('application_reviews', function (Blueprint $table): void {
                    $table->dropForeign('application_reviews_checker_id_foreign');
                    $table->dropColumn('checker_id');
                });
            }
            $columns = ['final_status', 'checked_at'];
            $present = array_values(array_filter($columns, fn (string $column) => Schema::hasColumn('application_reviews', $column)));
            if ($present) Schema::table('application_reviews', fn (Blueprint $table) => $table->dropColumn($present));
        }
    }
};
