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
        Schema::create('assessment_regulations', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('regulation_number')->nullable();
            $table->unsignedSmallInteger('year')->default((int) date('Y'));
            $table->string('jenjang', 20)->default('semua'); // semua, paud, sd, smp, sma
            $table->string('category')->nullable();
            $table->text('description')->nullable();
            $table->json('scoring_rules')->nullable();
            $table->string('file_path');
            $table->string('file_name');
            $table->string('file_extension', 10)->default('pdf');
            $table->unsignedBigInteger('file_size')->default(0);
            $table->boolean('is_active')->default(true);
            $table->foreignId('uploaded_by')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('assessment_regulations');
    }
};
