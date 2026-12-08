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
        Schema::table('users', function (Blueprint $table): void {
            $table->unsignedBigInteger('master_user_id')->nullable()->unique()->after('id');
            $table->string('username', 80)->nullable()->unique()->after('name');
            $table->string('password')->nullable()->change();
            $table->string('master_role', 50)->nullable()->after('role');
            $table->unsignedBigInteger('master_unit_id')->nullable()->index()->after('school_unit_id');
            $table->unsignedBigInteger('master_karyawan_id')->nullable()->index()->after('master_unit_id');
            $table->timestamp('master_synced_at')->nullable()->after('last_login_at');
        });

        Schema::table('school_units', function (Blueprint $table): void {
            $table->unsignedBigInteger('master_unit_id')->nullable()->unique()->after('id');
            $table->string('master_code', 30)->nullable()->after('code');
            $table->string('master_jenjang', 30)->nullable()->after('jenjang');
            $table->string('headmaster_name', 150)->nullable()->after('npsn');
            $table->string('phone', 40)->nullable()->after('headmaster_name');
            $table->string('email', 120)->nullable()->after('phone');
            $table->text('address')->nullable()->after('email');
            $table->unsignedInteger('student_count')->nullable()->after('address');
            $table->unsignedInteger('staff_count')->nullable()->after('student_count');
            $table->timestamp('master_synced_at')->nullable()->after('is_active');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('school_units', function (Blueprint $table): void {
            $table->dropColumn([
                'master_unit_id',
                'master_code',
                'master_jenjang',
                'headmaster_name',
                'phone',
                'email',
                'address',
                'student_count',
                'staff_count',
                'master_synced_at',
            ]);
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn([
                'master_user_id',
                'username',
                'master_role',
                'master_unit_id',
                'master_karyawan_id',
                'master_synced_at',
            ]);
        });
    }
};
