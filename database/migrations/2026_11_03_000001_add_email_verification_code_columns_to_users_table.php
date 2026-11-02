<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Kolom kode verifikasi email 6-angka (V2.4, menggantikan email tautan murni):
     * hash kode aktif, waktu kedaluwarsa, dan penghitung percobaan salah.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('verification_code_hash', 64)->nullable()->after('email_verified_at');
            $table->timestamp('verification_code_expires_at')->nullable()->after('verification_code_hash');
            $table->unsignedSmallInteger('verification_attempts')->default(0)->after('verification_code_expires_at');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['verification_code_hash', 'verification_code_expires_at', 'verification_attempts']);
        });
    }
};
