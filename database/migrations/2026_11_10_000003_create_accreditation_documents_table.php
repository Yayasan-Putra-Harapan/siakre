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
        Schema::create('accreditation_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('regulation_id')->nullable()->constrained('assessment_regulations')->nullOnDelete();
            $table->string('jenjang', 20); // paud, sd, smp, sma
            $table->string('standard_component'); // Mutu Lulusan, Proses Pembelajaran, Mutu Guru, Manajemen Sekolah
            $table->string('indicator_code', 50)->nullable();
            $table->string('document_title');
            $table->text('description')->nullable();
            $table->decimal('self_score', 5, 2)->nullable();
            $table->string('file_path');
            $table->string('file_name');
            $table->string('file_extension', 10)->default('pdf');
            $table->unsignedBigInteger('file_size')->default(0);
            $table->boolean('is_for_prediction')->default(true); // Memastikan khusus keperluan prediksi akreditasi
            $table->string('status', 20)->default('menunggu'); // menunggu, valid, revisi
            $table->text('admin_notes')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->string('academic_year', 20)->default('2025/2026');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('accreditation_documents');
    }
};
