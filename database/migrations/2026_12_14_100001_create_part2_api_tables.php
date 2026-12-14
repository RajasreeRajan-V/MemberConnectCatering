<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('member_partners', function (Blueprint $table) {
            if (!Schema::hasColumn('member_partners', 'fee_amount')) {
                $table->decimal('fee_amount', 10, 2)->default(1000)->after('joined_association_year');
            }
            if (!Schema::hasColumn('member_partners', 'fee_status')) {
                $table->string('fee_status', 20)->default('PENDING')->after('fee_amount');
            }
        });

        if (!Schema::hasTable('member_reminders')) {
            Schema::create('member_reminders', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('title');
                $table->text('notes')->nullable();
                $table->dateTime('remind_at');
                $table->string('repeat_type', 30)->default('none');
                $table->boolean('is_completed')->default(false);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('announcements')) {
            Schema::create('announcements', function (Blueprint $table) {
                $table->id();
                $table->string('title');
                $table->text('description')->nullable();
                $table->json('images')->nullable();
                $table->json('pdfs')->nullable();
                $table->json('videos')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamp('published_at')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('announcement_reads')) {
            Schema::create('announcement_reads', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('announcement_id')->constrained('announcements')->cascadeOnDelete();
                $table->timestamp('read_at')->useCurrent();

                $table->unique(['user_id', 'announcement_id']);
            });
        }

        if (!Schema::hasTable('advertisements')) {
            Schema::create('advertisements', function (Blueprint $table) {
                $table->id();
                $table->string('title');
                $table->text('description')->nullable();
                $table->string('advertiser_name')->nullable();
                $table->string('image')->nullable();
                $table->string('redirect_url')->nullable();
                $table->date('valid_until')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('advertisements');
        Schema::dropIfExists('announcement_reads');
        Schema::dropIfExists('announcements');
        Schema::dropIfExists('member_reminders');

        Schema::table('member_partners', function (Blueprint $table) {
            foreach (['fee_amount', 'fee_status'] as $col) {
                if (Schema::hasColumn('member_partners', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
