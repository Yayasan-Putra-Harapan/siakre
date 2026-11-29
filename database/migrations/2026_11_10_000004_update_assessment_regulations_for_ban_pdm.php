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
        Schema::table('assessment_regulations', function (Blueprint $table): void {
            $table->string('input_mode', 20)->default('manual')->after('jenjang'); // upload, manual
            $table->string('status', 20)->default('draft')->after('is_active'); // draft, active, archived
            $table->longText('extracted_raw_text')->nullable()->after('scoring_rules');
            $table->string('file_path')->nullable()->change();
            $table->string('file_name')->nullable()->change();
            $table->string('file_extension', 10)->nullable()->change();
            $table->timestamp('approved_at')->nullable()->after('uploaded_by');
            $table->foreignId('approved_by')->nullable()->after('approved_at')->constrained('users')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('assessment_regulations', function (Blueprint $table): void {
            $table->dropForeign(['approved_by']);
            $table->dropColumn([
                'input_mode',
                'status',
                'extracted_raw_text',
                'approved_at',
                'approved_by',
            ]);
        });
    }
};

