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
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('operator')->after('email');
            $table->string('jenjang', 20)->nullable()->after('role'); // paud, sd, smp, sma
            $table->string('school_name')->nullable()->after('jenjang');
            $table->string('npsn', 30)->nullable()->after('school_name');
            $table->string('phone', 30)->nullable()->after('npsn');
            $table->string('avatar')->nullable()->after('phone');
            $table->boolean('is_active')->default(true)->after('avatar');
            $table->timestamp('last_login_at')->nullable()->after('is_active');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'role',
                'jenjang',
                'school_name',
                'npsn',
                'phone',
                'avatar',
                'is_active',
                'last_login_at',
            ]);
        });
    }
};
