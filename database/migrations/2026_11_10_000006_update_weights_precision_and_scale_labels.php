<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('regulation_components', function (Blueprint $table): void {
            $table->decimal('weight', 8, 4)->nullable()->change();
        });

        Schema::table('regulation_criteria', function (Blueprint $table): void {
            $table->decimal('weight', 8, 4)->nullable()->change();
        });

        Schema::table('regulation_questions', function (Blueprint $table): void {
            $table->string('scale_1_label', 100)->default('Kurang')->change();
            $table->string('scale_2_label', 100)->default('Cukup Baik')->change();
        });

        DB::table('regulation_questions')
            ->where('scale_1_label', 'Buruk')
            ->update(['scale_1_label' => 'Kurang']);

        DB::table('regulation_questions')
            ->where('scale_2_label', 'Cukup')
            ->update(['scale_2_label' => 'Cukup Baik']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('regulation_questions')
            ->where('scale_1_label', 'Kurang')
            ->update(['scale_1_label' => 'Buruk']);

        DB::table('regulation_questions')
            ->where('scale_2_label', 'Cukup Baik')
            ->update(['scale_2_label' => 'Cukup']);

        Schema::table('regulation_questions', function (Blueprint $table): void {
            $table->string('scale_1_label', 100)->default('Buruk')->change();
            $table->string('scale_2_label', 100)->default('Cukup')->change();
        });

        Schema::table('regulation_criteria', function (Blueprint $table): void {
            $table->decimal('weight', 6, 2)->nullable()->change();
        });

        Schema::table('regulation_components', function (Blueprint $table): void {
            $table->decimal('weight', 6, 2)->nullable()->change();
        });
    }
};

