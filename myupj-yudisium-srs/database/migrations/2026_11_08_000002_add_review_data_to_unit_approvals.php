<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('unit_approvals', function (Blueprint $table) {
            $table->json('review_data')->nullable()->after('review_reference');
        });
    }

    public function down(): void
    {
        Schema::table('unit_approvals', function (Blueprint $table) {
            $table->dropColumn('review_data');
        });
    }
};
