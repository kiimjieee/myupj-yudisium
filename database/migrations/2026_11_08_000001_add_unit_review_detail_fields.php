<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('unit_approvals', function (Blueprint $table) {
            $table->json('review_checks')->nullable()->after('note');
            $table->string('review_reference', 255)->nullable()->after('review_checks');
        });

        Schema::table('application_reviews', function (Blueprint $table) {
            $table->json('review_checks')->nullable()->after('note');
            $table->string('review_reference', 255)->nullable()->after('review_checks');
        });
    }

    public function down(): void
    {
        Schema::table('application_reviews', function (Blueprint $table) {
            $table->dropColumn(['review_checks', 'review_reference']);
        });

        Schema::table('unit_approvals', function (Blueprint $table) {
            $table->dropColumn(['review_checks', 'review_reference']);
        });
    }
};
