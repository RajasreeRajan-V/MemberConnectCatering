<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('member_profiles', function (Blueprint $table) {
            if (!Schema::hasColumn('member_profiles', 'reference_no')) {
                $table->string('reference_no', 50)->nullable()->unique()->after('membership_id');
            }
            if (!Schema::hasColumn('member_profiles', 'registration_level')) {
                $table->string('registration_level', 30)->default('zone')->after('reference_no');
            }
            if (!Schema::hasColumn('member_profiles', 'meghala_id')) {
                $table->unsignedBigInteger('meghala_id')->nullable()->after('district_id');
            }
            if (!Schema::hasColumn('member_profiles', 'blood_group')) {
                $table->string('blood_group', 10)->nullable()->after('dob');
            }
            if (!Schema::hasColumn('member_profiles', 'aadhaar_number')) {
                $table->string('aadhaar_number', 20)->nullable()->after('address');
            }
            if (!Schema::hasColumn('member_profiles', 'aadhaar_document')) {
                $table->string('aadhaar_document')->nullable()->after('aadhaar_number');
            }
            if (!Schema::hasColumn('member_profiles', 'panchayat_licence_no')) {
                $table->string('panchayat_licence_no', 100)->nullable()->after('aadhaar_document');
            }
            if (!Schema::hasColumn('member_profiles', 'panchayat_licence_expiry')) {
                $table->date('panchayat_licence_expiry')->nullable()->after('panchayat_licence_no');
            }
            if (!Schema::hasColumn('member_profiles', 'panchayat_licence_document')) {
                $table->string('panchayat_licence_document')->nullable()->after('panchayat_licence_expiry');
            }
            if (!Schema::hasColumn('member_profiles', 'food_safety_licence_no')) {
                $table->string('food_safety_licence_no', 100)->nullable()->after('panchayat_licence_document');
            }
            if (!Schema::hasColumn('member_profiles', 'food_safety_licence_expiry')) {
                $table->date('food_safety_licence_expiry')->nullable()->after('food_safety_licence_no');
            }
            if (!Schema::hasColumn('member_profiles', 'food_safety_licence_document')) {
                $table->string('food_safety_licence_document')->nullable()->after('food_safety_licence_expiry');
            }
            if (!Schema::hasColumn('member_profiles', 'fatafat_licence_no')) {
                $table->string('fatafat_licence_no', 100)->nullable()->after('food_safety_licence_document');
            }
            if (!Schema::hasColumn('member_profiles', 'fatafat_licence_expiry')) {
                $table->date('fatafat_licence_expiry')->nullable()->after('fatafat_licence_no');
            }
            if (!Schema::hasColumn('member_profiles', 'fatafat_licence_document')) {
                $table->string('fatafat_licence_document')->nullable()->after('fatafat_licence_expiry');
            }
            if (!Schema::hasColumn('member_profiles', 'rejection_reason')) {
                $table->text('rejection_reason')->nullable()->after('status');
            }
            if (!Schema::hasColumn('member_profiles', 'inactive_message')) {
                $table->text('inactive_message')->nullable()->after('rejection_reason');
            }
            if (!Schema::hasColumn('member_profiles', 'member_fee')) {
                $table->decimal('member_fee', 10, 2)->default(0)->after('fee_id');
            }
            if (!Schema::hasColumn('member_profiles', 'partner_fee')) {
                $table->decimal('partner_fee', 10, 2)->default(0)->after('member_fee');
            }
            if (!Schema::hasColumn('member_profiles', 'total_registration_fee')) {
                $table->decimal('total_registration_fee', 10, 2)->default(0)->after('partner_fee');
            }
            if (!Schema::hasColumn('member_profiles', 'registration_fee_paid')) {
                $table->decimal('registration_fee_paid', 10, 2)->default(0)->after('total_registration_fee');
            }
            if (!Schema::hasColumn('member_profiles', 'registration_fee_status')) {
                $table->string('registration_fee_status', 20)->default('PENDING')->after('registration_fee_paid');
            }
            if (!Schema::hasColumn('member_profiles', 'registration_fee_paid_date')) {
                $table->date('registration_fee_paid_date')->nullable()->after('registration_fee_status');
            }
        });

        if (!Schema::hasTable('member_partners')) {
            Schema::create('member_partners', function (Blueprint $table) {
                $table->id();
                $table->foreignId('member_profile_id')->constrained('member_profiles')->cascadeOnDelete();
                $table->string('partner_id', 60)->nullable();
                $table->string('name');
                $table->string('contact_number', 20)->nullable();
                $table->string('whatsapp_number', 20)->nullable();
                $table->string('email')->nullable();
                $table->string('blood_group', 10)->nullable();
                $table->string('partner_since_year', 10)->nullable();
                $table->string('joined_association_year', 10)->nullable();
                $table->timestamps();
            });
        }

        Schema::table('registration_fees', function (Blueprint $table) {
            if (!Schema::hasColumn('registration_fees', 'partner_amount')) {
                $table->decimal('partner_amount', 10, 2)->default(1000)->after('amount');
            }
        });
    }

    public function down(): void
    {
        Schema::table('registration_fees', function (Blueprint $table) {
            if (Schema::hasColumn('registration_fees', 'partner_amount')) {
                $table->dropColumn('partner_amount');
            }
        });
        Schema::dropIfExists('member_partners');
        Schema::table('member_profiles', function (Blueprint $table) {
            $cols = [
                'reference_no', 'registration_level', 'meghala_id', 'blood_group',
                'aadhaar_number', 'aadhaar_document',
                'panchayat_licence_no', 'panchayat_licence_expiry', 'panchayat_licence_document',
                'food_safety_licence_no', 'food_safety_licence_expiry', 'food_safety_licence_document',
                'fatafat_licence_no', 'fatafat_licence_expiry', 'fatafat_licence_document',
                'rejection_reason', 'inactive_message',
                'member_fee', 'partner_fee', 'total_registration_fee',
                'registration_fee_paid', 'registration_fee_status', 'registration_fee_paid_date',
            ];
            foreach ($cols as $c) {
                if (Schema::hasColumn('member_profiles', $c)) {
                    $table->dropColumn($c);
                }
            }
        });
    }
};
