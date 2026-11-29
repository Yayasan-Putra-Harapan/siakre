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
        Schema::create('accreditation_predictions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('regulation_id')->nullable()->constrained('assessment_regulations')->nullOnDelete();
            $table->string('regulation_title_snapshot');
            $table->string('regulation_number_snapshot', 150)->nullable();
            $table->unsignedSmallInteger('regulation_year_snapshot');
            $table->string('jenjang', 20);
            $table->string('academic_year', 20)->default('2025/2026');
            $table->string('title');
            $table->string('current_step', 30)->default('documents'); // documents, questions, completed
            $table->unsignedInteger('current_component_order')->default(1);
            $table->string('status', 30)->default('draft'); // draft, calculated
            $table->string('admin_sync_status', 30)->default('pending'); // pending, submitted, has_revision, all_valid
            $table->decimal('final_score', 7, 3)->nullable();
            $table->string('predicted_grade', 80)->nullable();
            $table->json('saw_breakdown')->nullable();
            $table->json('recommendations')->nullable();
            $table->timestamp('submitted_to_admin_at')->nullable();
            $table->timestamp('calculated_at')->nullable();
            $table->timestamps();
        });

        Schema::create('accreditation_prediction_answers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('prediction_id')->constrained('accreditation_predictions')->cascadeOnDelete();
            $table->foreignId('regulation_component_id')->constrained('regulation_components')->cascadeOnDelete();
            $table->foreignId('regulation_criterion_id')->constrained('regulation_criteria')->cascadeOnDelete();
            $table->foreignId('regulation_question_id')->constrained('regulation_questions')->cascadeOnDelete();
            $table->unsignedTinyInteger('rating'); // 1..4
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['prediction_id', 'regulation_question_id'], 'pred_question_unique');
        });

        Schema::table('accreditation_documents', function (Blueprint $table): void {
            $table->foreignId('prediction_id')->nullable()->after('regulation_id')->constrained('accreditation_predictions')->nullOnDelete();
            $table->foreignId('regulation_component_id')->nullable()->after('prediction_id')->constrained('regulation_components')->nullOnDelete();
            $table->foreignId('regulation_criterion_id')->nullable()->after('regulation_component_id')->constrained('regulation_criteria')->nullOnDelete();
            $table->foreignId('archive_file_id')->nullable()->after('regulation_criterion_id')->constrained('archive_files')->nullOnDelete();
            $table->string('source_type', 20)->default('upload')->after('archive_file_id'); // upload, archive
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('accreditation_documents', function (Blueprint $table): void {
            $table->dropForeign(['prediction_id']);
            $table->dropForeign(['regulation_component_id']);
            $table->dropForeign(['regulation_criterion_id']);
            $table->dropForeign(['archive_file_id']);
            $table->dropColumn([
                'prediction_id',
                'regulation_component_id',
                'regulation_criterion_id',
                'archive_file_id',
                'source_type',
            ]);
        });

        Schema::dropIfExists('accreditation_prediction_answers');
        Schema::dropIfExists('accreditation_predictions');
    }
};

