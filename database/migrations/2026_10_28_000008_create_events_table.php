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
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title', 160);
            $table->string('slug', 191)->unique();
            $table->string('summary', 280)->nullable();
            $table->text('description')->nullable();
            $table->string('poster_path', 255)->nullable();
            $table->string('format', 10); // enum EventFormat
            $table->string('location_name', 160)->nullable();
            $table->string('location_address', 255)->nullable();
            $table->text('online_url')->nullable(); // encrypted cast (BR-13)
            $table->dateTime('start_at')->nullable();
            $table->dateTime('end_at')->nullable();
            $table->dateTime('registration_open_at')->nullable();
            $table->dateTime('registration_close_at')->nullable();
            $table->unsignedInteger('quota')->nullable(); // null = tanpa batas
            $table->boolean('is_paid')->default(false);
            $table->unsignedInteger('price')->default(0); // rupiah
            $table->boolean('use_unique_code')->default(true);
            $table->string('payment_bank_name', 100)->nullable();
            $table->string('payment_account_number', 50)->nullable();
            $table->string('payment_account_name', 150)->nullable();
            $table->string('payment_qris_path', 255)->nullable();
            $table->text('payment_instructions')->nullable();
            $table->unsignedSmallInteger('skp_points')->nullable(); // null = tanpa SKP
            $table->boolean('certificate_provided')->default(false);
            $table->string('audience', 20)->default('umb_only'); // enum Audience
            $table->unsignedSmallInteger('cohort_min')->nullable();
            $table->unsignedSmallInteger('cohort_max')->nullable();
            $table->text('wa_group_link')->nullable(); // encrypted cast (BR-13)
            $table->string('status', 20)->default('draft'); // enum EventStatus
            $table->timestamp('published_at')->nullable();
            $table->timestamp('hidden_at')->nullable();
            $table->foreignId('hidden_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('hidden_reason')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->index(['status', 'start_at']);
            $table->index('hidden_at');
            $table->index('skp_points');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('events');
    }
};
