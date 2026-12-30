<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Tabel inti: identitas data dan versi nilainya
return new class extends Migration {
    public function up(): void
    {
        Schema::create('trade_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reporter_id')->constrained('countries');
            $table->foreignId('partner_id')->constrained('countries');
            $table->foreignId('product_id')->constrained();
            $table->unsignedSmallInteger('year');
            $table->enum('flow', ['export', 'import']);
            $table->foreignId('source_id')->constrained('data_sources');
            $table->unsignedBigInteger('published_version_id')->nullable();
            $table->timestamps();

            // Nama index ditulis sendiri karena nama otomatisnya terlalu panjang untuk MySQL
            $table->unique(
                ['reporter_id', 'partner_id', 'product_id', 'year', 'flow', 'source_id'],
                'trade_records_identity_unique'
            );
        });

        Schema::create('trade_record_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trade_record_id')->constrained();
            $table->unsignedInteger('version_no');
            $table->decimal('value_usd', 18, 2); // decimal, bukan float, agar uang tidak meleset
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->foreignId('submitted_by')->constrained('users');
            $table->foreignId('verified_by')->nullable()->constrained('users');
            $table->timestamp('verified_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->foreignId('upload_batch_id')->nullable()->constrained();
            $table->timestamps();

            $table->unique(['trade_record_id', 'version_no']);
            $table->index('status');
        });

        // Ditambahkan belakangan karena tabel versions harus ada lebih dulu
        Schema::table('trade_records', function (Blueprint $table) {
            $table->foreign('published_version_id')->references('id')->on('trade_record_versions');
        });

        // Aturan integritas tambahan (MySQL / MariaDB)
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'])) {
            DB::statement('ALTER TABLE trade_records ADD CONSTRAINT chk_partner
                CHECK (reporter_id <> partner_id)');
            DB::statement('ALTER TABLE trade_record_versions ADD CONSTRAINT chk_verifier
                CHECK (verified_by IS NULL OR verified_by <> submitted_by)');
            DB::statement("ALTER TABLE trade_record_versions ADD CONSTRAINT chk_reason
                CHECK (status <> 'rejected' OR rejection_reason IS NOT NULL)");
        }
    }

    public function down(): void
    {
        Schema::table('trade_records', fn (Blueprint $table) => $table->dropForeign(['published_version_id']));
        Schema::dropIfExists('trade_record_versions');
        Schema::dropIfExists('trade_records');
    }
};
