<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('certificate_settings', function (Blueprint $table) {
            $table->id();
            $table->string('logo_path')->nullable();
            $table->string('association_name')->default('CATERO MEMBER ASSOCIATION');

            $table->string('sign_1_name')->nullable();
            $table->string('sign_1_title')->nullable();
            $table->string('sign_1_subtitle')->nullable();
            $table->string('sign_1_image')->nullable();

            $table->string('sign_2_name')->nullable();
            $table->string('sign_2_title')->nullable();
            $table->string('sign_2_subtitle')->nullable();
            $table->string('sign_2_image')->nullable();

            $table->string('sign_3_name')->nullable();
            $table->string('sign_3_title')->nullable();
            $table->string('sign_3_subtitle')->nullable();
            $table->string('sign_3_image')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('certificate_settings');
    }
};
