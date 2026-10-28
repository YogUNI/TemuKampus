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
        Schema::create('event_form_fields', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->string('key', 60);
            $table->string('label', 160);
            $table->string('type', 20); // enum FormFieldType
            $table->json('options')->nullable();
            $table->boolean('is_required')->default(false);
            $table->string('help_text', 255)->nullable();
            $table->smallInteger('sort_order')->default(0);
            $table->timestamps();

            // kunci field unik per event
            $table->unique(['event_id', 'key']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('event_form_fields');
    }
};
