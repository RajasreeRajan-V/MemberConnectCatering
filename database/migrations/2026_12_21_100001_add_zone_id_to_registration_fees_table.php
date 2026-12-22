<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('registration_fees', function (Blueprint $table) {
            if (!Schema::hasColumn('registration_fees', 'zone_id')) {
                $table->foreignId('zone_id')
                    ->nullable()
                    ->after('id')
                    ->constrained('zones')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('registration_fees', function (Blueprint $table) {
            if (Schema::hasColumn('registration_fees', 'zone_id')) {
                $table->dropForeign(['zone_id']);
                $table->dropColumn('zone_id');
            }
        });
    }
};
