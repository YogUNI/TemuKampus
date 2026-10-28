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
        Schema::create('registrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('ticket_code', 16)->unique(); // mis. TK-7F3KQ9
            $table->string('status', 30); // enum RegistrationStatus
            $table->unsignedInteger('amount_due'); // harga + kode unik
            $table->unsignedSmallInteger('unique_code')->nullable(); // 1-999
            $table->string('payment_proof_path', 255)->nullable(); // disk proofs (privat)
            $table->char('payment_proof_hash', 64)->nullable(); // SHA-256
            $table->timestamp('proof_uploaded_at')->nullable();
            $table->text('review_note')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->json('answers')->nullable();
            $table->timestamp('consent_at'); // wajib untuk semua pendaftaran
            $table->timestamp('checked_in_at')->nullable();
            $table->foreignId('checked_in_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();

            // satu pendaftaran per peserta per event (daftar ulang memakai baris ini)
            $table->unique(['event_id', 'user_id']);
            $table->index(['event_id', 'status']);
            $table->index(['event_id', 'payment_proof_hash']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('registrations');
    }
};
