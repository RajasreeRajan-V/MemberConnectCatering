<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('zones')) {
            Schema::create('zones', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('unit_id')->index();
                $table->string('name');
                $table->string('code', 40)->nullable();
                $table->text('description')->nullable();
                $table->boolean('is_active')->default(true);
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();

                $table->unique(['unit_id', 'name']);
                $table->index(['unit_id', 'is_active']);
            });
        }

        if (!Schema::hasTable('zone_admins')) {
            Schema::create('zone_admins', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->unique();
                $table->unsignedBigInteger('unit_id');
                $table->unsignedBigInteger('zone_id');
                $table->unsignedBigInteger('assigned_by')->nullable();
                $table->timestamps();

                $table->index(['unit_id', 'zone_id']);
            });
        }

        Schema::table('member_profiles', function (Blueprint $table) {
            if (!Schema::hasColumn('member_profiles', 'zone_id')) {
                $table->unsignedBigInteger('zone_id')->nullable()->after('unit_id')->index();
            }
        });

        Schema::table('expenses', function (Blueprint $table) {
            if (!Schema::hasColumn('expenses', 'zone_id')) {
                $table->unsignedBigInteger('zone_id')->nullable()->after('unit_id')->index();
            }
        });
    }

    public function down(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            if (Schema::hasColumn('expenses', 'zone_id')) {
                $table->dropColumn('zone_id');
            }
        });
        Schema::table('member_profiles', function (Blueprint $table) {
            if (Schema::hasColumn('member_profiles', 'zone_id')) {
                $table->dropColumn('zone_id');
            }
        });
        Schema::dropIfExists('zone_admins');
        Schema::dropIfExists('zones');
    }
};
