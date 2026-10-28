<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Samakan panjang kolom bawaan skeleton dengan kamus data §5.2.
            $table->string('name', 120)->change();
            $table->string('email', 191)->change();

            $table->string('role', 20)->default('user')->after('password')->index();
            $table->string('account_type', 20)->default('umb')->after('role');
            $table->char('nim', 11)->nullable()->unique()->after('account_type');
            $table->foreignId('study_program_id')->nullable()->after('nim')->constrained()->nullOnDelete();
            $table->smallInteger('cohort_year')->unsigned()->nullable()->after('study_program_id');
            $table->string('phone', 20)->nullable()->after('cohort_year');
            $table->string('institution_name', 150)->nullable()->after('phone');
            $table->timestamp('terms_accepted_at')->nullable()->after('institution_name');
            $table->string('status', 20)->default('active')->after('terms_accepted_at')->index();
            $table->timestamp('suspended_at')->nullable()->after('status');
            $table->text('suspended_reason')->nullable()->after('suspended_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('name', 255)->change();
            $table->string('email', 255)->change();

            $table->dropForeign(['study_program_id']);
            $table->dropUnique(['nim']);
            $table->dropIndex(['role']);
            $table->dropIndex(['status']);
            $table->dropColumn([
                'role',
                'account_type',
                'nim',
                'study_program_id',
                'cohort_year',
                'phone',
                'institution_name',
                'terms_accepted_at',
                'status',
                'suspended_at',
                'suspended_reason',
            ]);
        });
    }
};
