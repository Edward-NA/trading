<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

// Semua aturan bisnis ada di sini, supaya nanti upload CSV bisa memakai aturan yang sama
class TradeService
{
    // Data baru: ditolak kalau identitasnya sudah ada
    public function create(array $key, int $value, int $userId): void
    {
        DB::transaction(function () use ($key, $value, $userId) {
            if (DB::table('trade_records')->where($key)->lockForUpdate()->exists()) {
                $this->fail('Data dengan negara, produk, tahun, jenis, dan sumber ini sudah ada. Gunakan tombol Revisi di menu Data atau Ajuan Saya.');
            }

            $recordId = DB::table('trade_records')->insertGetId($key + ['created_at' => now(), 'updated_at' => now()]);
            $this->addVersion($recordId, 1, $value, $userId);
            $this->log($userId, 'create', $recordId, null, ['value_usd' => $value]);
        }, 3);
    }

    // Revisi: nilai lama tetap ada, versi baru menunggu verifikasi
    public function revise(int $recordId, int $baseVersionId, int $value, int $userId): void
    {
        DB::transaction(function () use ($recordId, $baseVersionId, $value, $userId) {
            $record = DB::table('trade_records')->where('id', $recordId)->lockForUpdate()->first();
            abort_unless($record, 404);

            $latest = DB::table('trade_record_versions')->where('trade_record_id', $recordId)->orderByDesc('version_no')->first();

            // Optimistic locking: tolak kalau ada versi lain sejak form dibuka
            if ($latest->id !== $baseVersionId) {
                $this->fail('Data ini sudah diubah pengguna lain. Periksa versi terakhir sebelum mengajukan lagi.');
            }
            if ($latest->status === 'pending') {
                $this->fail('Masih ada ajuan yang menunggu verifikasi untuk data ini.');
            }

            $published = DB::table('trade_record_versions')->where('id', $record->published_version_id)->first();
            if ($published && (int) $published->value_usd === $value) {
                $this->fail('Nilainya sama dengan data yang sudah terbit (duplikat).');
            }

            $this->addVersion($recordId, $latest->version_no + 1, $value, $userId);
            $this->log($userId, 'propose_revision', $recordId, ['value_usd' => $published->value_usd ?? null], ['value_usd' => $value]);
        }, 3);
    }

    public function approve(int $versionId, int $userId): void
    {
        DB::transaction(function () use ($versionId, $userId) {
            $version = $this->lockPending($versionId, $userId);
            $record = DB::table('trade_records')->where('id', $version->trade_record_id)->lockForUpdate()->first();
            $old = DB::table('trade_record_versions')->where('id', $record->published_version_id)->value('value_usd');

            DB::table('trade_record_versions')->where('id', $versionId)->update([
                'status' => 'approved', 'verified_by' => $userId, 'verified_at' => now(), 'updated_at' => now(),
            ]);
            // Baru di sinilah nilai yang terbit berganti
            DB::table('trade_records')->where('id', $record->id)->update([
                'published_version_id' => $versionId, 'updated_at' => now(),
            ]);
            $this->log($userId, 'approve', $record->id, ['value_usd' => $old], ['value_usd' => $version->value_usd]);
        }, 3);
    }

    public function reject(int $versionId, string $reason, int $userId): void
    {
        DB::transaction(function () use ($versionId, $reason, $userId) {
            $version = $this->lockPending($versionId, $userId);

            DB::table('trade_record_versions')->where('id', $versionId)->update([
                'status' => 'rejected', 'rejection_reason' => $reason,
                'verified_by' => $userId, 'verified_at' => now(), 'updated_at' => now(),
            ]);
            $this->log($userId, 'reject', $version->trade_record_id, null, ['reason' => $reason]);
        }, 3);
    }

    private function lockPending(int $versionId, int $userId): object
    {
        $version = DB::table('trade_record_versions')->where('id', $versionId)->lockForUpdate()->first();
        abort_unless($version, 404);

        if ($version->status !== 'pending') {
            $this->fail('Ajuan ini sudah diproses.');
        }
        if ((int) $version->submitted_by === $userId) {
            $this->fail('Anda tidak boleh memverifikasi data yang Anda ajukan sendiri.');
        }

        return $version;
    }

    private function addVersion(int $recordId, int $no, int $value, int $userId): void
    {
        DB::table('trade_record_versions')->insert([
            'trade_record_id' => $recordId, 'version_no' => $no, 'value_usd' => $value,
            'status' => 'pending', 'submitted_by' => $userId,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function log(int $userId, string $action, int $recordId, ?array $old, ?array $new): void
    {
        DB::table('audit_logs')->insert([
            'user_id' => $userId, 'action' => $action,
            'entity_type' => 'trade_record', 'entity_id' => $recordId,
            'old_values' => $old ? json_encode($old) : null,
            'new_values' => $new ? json_encode($new) : null,
        ]);
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['data' => $message]);
    }
}
