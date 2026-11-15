<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kode 6 angka untuk aplikasi mobile pada baris token reset yang SUDAH ada.
 *
 * Web memakai tautan (`token`), aplikasi memakai kode. Keduanya menunjuk baris
 * `password_reset_tokens` yang sama, jadi masa berlaku 60 menit, sekali pakai,
 * dan penghapusan sesi setelah reset tetap satu aturan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('password_reset_tokens', function (Blueprint $table): void {
            $table->string('code_hash')->nullable()->after('token');
            $table->unsignedTinyInteger('attempts')->default(0)->after('code_hash');
        });
    }

    public function down(): void
    {
        Schema::table('password_reset_tokens', function (Blueprint $table): void {
            $table->dropColumn(['code_hash', 'attempts']);
        });
    }
};
