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
        Schema::create('regulation_components', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('assessment_regulation_id')->constrained('assessment_regulations')->cascadeOnDelete();
            $table->string('code', 30)->nullable();
            $table->string('name');
            $table->decimal('weight', 6, 2)->nullable(); // Bobot komponen (%) untuk SAW, nullable jika belum ada di dokumen
            $table->unsignedInteger('sort_order')->default(1);
            $table->timestamps();
        });

        Schema::create('regulation_criteria', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('regulation_component_id')->constrained('regulation_components')->cascadeOnDelete();
            $table->string('code', 30)->nullable();
            $table->text('title'); // Syarat penilaian / pernyataan kriteria BAN-PDM
            $table->decimal('weight', 6, 2)->nullable(); // Bobot opsional kriteria
            $table->text('required_document_note')->nullable(); // Petunjuk bukti dokumen fisik
            $table->unsignedInteger('sort_order')->default(1);
            $table->timestamps();
        });

        Schema::create('regulation_questions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('regulation_criterion_id')->constrained('regulation_criteria')->cascadeOnDelete();
            $table->text('question_text');
            $table->string('scale_1_label', 100)->default('Buruk');
            $table->string('scale_2_label', 100)->default('Cukup');
            $table->string('scale_3_label', 100)->default('Baik');
            $table->string('scale_4_label', 100)->default('Sangat Baik');
            $table->boolean('is_auto_generated')->default(false);
            $table->unsignedInteger('sort_order')->default(1);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('regulation_questions');
        Schema::dropIfExists('regulation_criteria');
        Schema::dropIfExists('regulation_components');
    }
};

