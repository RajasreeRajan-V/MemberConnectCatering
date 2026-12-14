<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('announcements', function (Blueprint $table) {
            if (!Schema::hasColumn('announcements', 'target_type')) {
                $table->string('target_type', 20)->default('all')->after('description');
            }
            if (!Schema::hasColumn('announcements', 'district_id')) {
                $table->foreignId('district_id')->nullable()->after('target_type')->constrained('districts')->nullOnDelete();
            }
            if (!Schema::hasColumn('announcements', 'unit_id')) {
                $table->foreignId('unit_id')->nullable()->after('district_id')->constrained('units')->nullOnDelete();
            }
            if (!Schema::hasColumn('announcements', 'zone_id')) {
                $table->foreignId('zone_id')->nullable()->after('unit_id')->constrained('zones')->nullOnDelete();
            }
            if (!Schema::hasColumn('announcements', 'creator_role')) {
                $table->string('creator_role', 30)->nullable()->after('created_by');
            }
        });
    }

    public function down(): void
    {
        Schema::table('announcements', function (Blueprint $table) {
            foreach (['district_id', 'unit_id', 'zone_id'] as $fk) {
                if (Schema::hasColumn('announcements', $fk)) {
                    $table->dropForeign([$fk]);
                    $table->dropColumn($fk);
                }
            }
            foreach (['target_type', 'creator_role'] as $col) {
                if (Schema::hasColumn('announcements', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
