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
        Schema::create('notifications', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        Schema::create('archive_folders', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('archive_folders')->cascadeOnDelete();
            $table->string('name');
            $table->string('description', 500)->nullable();
            $table->string('color', 20)->default('primary');
            $table->timestamps();
        });

        Schema::create('archive_files', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('archive_folder_id')->nullable()->constrained('archive_folders')->cascadeOnDelete();
            $table->string('title');
            $table->string('description', 500)->nullable();
            $table->string('file_path');
            $table->string('file_name');
            $table->string('file_extension', 15)->default('pdf');
            $table->unsignedBigInteger('file_size')->default(0);
            $table->string('mime_type', 120)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('archive_files');
        Schema::dropIfExists('archive_folders');
        Schema::dropIfExists('notifications');
    }
};

