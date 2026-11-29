<?php

use App\Enums\Jenjang;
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
        Schema::create('school_units', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('jenjang', 20)->index();
            $table->string('regulation_scope', 20)->default('dasmen');
            $table->string('name');
            $table->string('npsn', 30)->nullable();
            $table->string('logo_path')->nullable();
            $table->string('theme_color', 20)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('operator_assignments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('school_unit_id')->constrained('school_units')->cascadeOnDelete();
            $table->string('sispena_account', 120)->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('assigned_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->string('notes', 500)->nullable();
            $table->timestamps();

            $table->index(['user_id', 'is_active'], 'op_assign_user_active_idx');
            $table->index(['school_unit_id', 'is_active'], 'op_assign_unit_active_idx');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->foreignId('school_unit_id')->nullable()->after('role')->constrained('school_units')->nullOnDelete();
        });

        foreach (['archive_folders', 'archive_files', 'accreditation_predictions', 'accreditation_documents'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->foreignId('school_unit_id')->nullable()->after('user_id')->constrained('school_units')->nullOnDelete();
            });
        }

        $this->backfillExistingOperatorsAndData();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (['accreditation_documents', 'accreditation_predictions', 'archive_files', 'archive_folders', 'users'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->dropConstrainedForeignId('school_unit_id');
            });
        }

        Schema::dropIfExists('operator_assignments');
        Schema::dropIfExists('school_units');
    }

    /**
     * Ensure existing operator accounts & their unit records migrate seamlessly into school_units + operator_assignments.
     */
    private function backfillExistingOperatorsAndData(): void
    {
        $now = now();
        $operators = DB::table('users')->where('role', 'operator')->get();
        if ($operators->isEmpty()) {
            return;
        }

        $unitMap = [];
        foreach (Jenjang::cases() as $jenjang) {
            $theme = $jenjang->themeColors();
            $matchingOp = $operators->firstWhere('jenjang', $jenjang->value);
            $existingUnit = DB::table('school_units')->where('code', $jenjang->value)->first();

            if ($existingUnit) {
                $unitMap[$jenjang->value] = (int) $existingUnit->id;

                continue;
            }

            $unitId = DB::table('school_units')->insertGetId([
                'code' => $jenjang->value,
                'jenjang' => $jenjang->value,
                'regulation_scope' => $jenjang->regulationScope()->value,
                'name' => $matchingOp?->school_name ?: ($jenjang->label().' Putra Harapan'),
                'npsn' => $matchingOp?->npsn,
                'logo_path' => $jenjang === Jenjang::Sd ? 'images/logo-sd-putra-harapan.jpg' : 'images/logo-putra-harapan.png',
                'theme_color' => $theme['primary'],
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $unitMap[$jenjang->value] = $unitId;
        }

        foreach ($operators as $op) {
            $unitId = $unitMap[$op->jenjang] ?? null;
            if (! $unitId) {
                continue;
            }

            DB::table('users')->where('id', $op->id)->update(['school_unit_id' => $unitId]);

            DB::table('operator_assignments')->insert([
                'user_id' => $op->id,
                'school_unit_id' => $unitId,
                'sispena_account' => $op->npsn ? 'SISPENA-'.$op->npsn : null,
                'is_active' => (bool) $op->is_active,
                'assigned_at' => $now,
                'revoked_at' => $op->is_active ? null : $now,
                'notes' => 'Penugasan awal migrasi unit sekolah',
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            foreach (['archive_folders', 'archive_files', 'accreditation_predictions', 'accreditation_documents'] as $ownedTable) {
                DB::table($ownedTable)
                    ->where('user_id', $op->id)
                    ->whereNull('school_unit_id')
                    ->update(['school_unit_id' => $unitId]);
            }
        }
    }
};
