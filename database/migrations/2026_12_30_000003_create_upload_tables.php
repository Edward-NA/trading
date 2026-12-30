<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// File yang diunggah beserta isi mentah tiap barisnya
return new class extends Migration {
    public function up(): void
    {
        Schema::create('upload_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained();
            $table->string('file_name');
            $table->char('file_hash', 64)->unique(); // SHA-256: file yang sama ditolak
            $table->timestamps();
        });

        Schema::create('import_rows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('upload_batch_id')->constrained();
            $table->unsignedInteger('row_no');
            $table->json('raw_data');
            $table->enum('result', ['valid', 'duplicate', 'invalid']);
            $table->string('message')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('import_rows');
        Schema::dropIfExists('upload_batches');
    }
};
