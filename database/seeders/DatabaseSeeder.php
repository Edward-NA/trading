<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

// Mengisi 8 data dari soal dengan aturan duplikat / beda sumber / revisi
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            // Akun uji untuk lokal saja. Ganti password-nya sebelum deploy online.
            $operator    = $this->add('users', ['name' => 'Operator', 'email' => 'operator@example.test', 'password' => Hash::make('password'), 'role' => 'operator']);
            $verifikator = $this->add('users', ['name' => 'Verifikator', 'email' => 'verifikator@example.test', 'password' => Hash::make('password'), 'role' => 'verifikator']);
            $this->add('users', ['name' => 'Viewer', 'email' => 'viewer@example.test', 'password' => Hash::make('password'), 'role' => 'viewer']);

            $countries = [];
            foreach (['Indonesia' => 'IDN', 'China' => 'CHN', 'Japan' => 'JPN'] as $name => $iso) {
                $countries[$name] = $this->add('countries', ['name' => $name, 'iso_code' => $iso]);
            }

            $products = [
                '1511' => $this->add('products', ['hs_code' => '1511', 'description' => 'Minyak kelapa sawit']),
                '2701' => $this->add('products', ['hs_code' => '2701', 'description' => 'Batu bara']),
            ];

            $sources = [
                'Trade Map'   => $this->add('data_sources', ['name' => 'Trade Map']),
                'UN Comtrade' => $this->add('data_sources', ['name' => 'UN Comtrade']),
            ];

            $batch = $this->add('upload_batches', [
                'user_id' => $operator,
                'file_name' => 'data_awal_soal.csv',
                'file_hash' => hash('sha256', 'data_awal_soal'),
            ]);

            // [partner, hs, tahun, jenis, nilai, sumber]
            $rows = [
                1 => ['China', '1511', 2024, 'export', 850000, 'Trade Map'],
                2 => ['China', '1511', 2024, 'export', 850000, 'Trade Map'],
                3 => ['China', '1511', 2024, 'export', 870000, 'UN Comtrade'],
                4 => ['Japan', '2701', 2024, 'export', 750000, 'Trade Map'],
                5 => ['Japan', '2701', 2024, 'import', 150000, 'Trade Map'],
                6 => ['China', '1511', 2023, 'export', 650000, 'Trade Map'],
                7 => ['Japan', '2701', 2023, 'export', 700000, 'Trade Map'],
                8 => ['China', '1511', 2024, 'export', 880000, 'Trade Map'],
            ];

            foreach ($rows as $no => [$partner, $hs, $year, $flow, $value, $source]) {
                $key = [
                    'reporter_id' => $countries['Indonesia'],
                    'partner_id'  => $countries[$partner],
                    'product_id'  => $products[$hs],
                    'year'        => $year,
                    'flow'        => $flow,
                    'source_id'   => $sources[$source],
                ];

                $record = DB::table('trade_records')->where($key)->first();
                $last = $record
                    ? DB::table('trade_record_versions')->where('trade_record_id', $record->id)->orderByDesc('version_no')->first()
                    : null;

                $isDuplicate = $last && (float) $last->value_usd === (float) $value;

                $this->add('import_rows', [
                    'upload_batch_id' => $batch,
                    'row_no' => $no,
                    'raw_data' => json_encode(compact('partner', 'hs', 'year', 'flow', 'value', 'source')),
                    'result' => $isDuplicate ? 'duplicate' : 'valid',
                    'message' => $isDuplicate ? 'Kunci, sumber, dan nilai sama' : ($record ? 'Usulan revisi' : null),
                ]);

                if ($isDuplicate) {
                    continue;
                }

                $recordId = $record->id ?? $this->add('trade_records', $key);
                $isNew = ! $record; // data baru dianggap sudah disetujui, revisi masih pending

                $versionId = $this->add('trade_record_versions', [
                    'trade_record_id' => $recordId,
                    'version_no' => $last ? $last->version_no + 1 : 1,
                    'value_usd' => $value,
                    'status' => $isNew ? 'approved' : 'pending',
                    'submitted_by' => $operator,
                    'verified_by' => $isNew ? $verifikator : null,
                    'verified_at' => $isNew ? now() : null,
                    'upload_batch_id' => $batch,
                ]);

                if ($isNew) {
                    DB::table('trade_records')->where('id', $recordId)->update(['published_version_id' => $versionId]);
                }

                DB::table('audit_logs')->insert([
                    'user_id' => $operator,
                    'action' => $isNew ? 'create' : 'propose_revision',
                    'entity_type' => 'trade_record',
                    'entity_id' => $recordId,
                    'new_values' => json_encode(['value_usd' => $value]),
                ]);
            }
        });
    }

    private function add(string $table, array $data): int
    {
        return DB::table($table)->insertGetId($data + ['created_at' => now(), 'updated_at' => now()]);
    }
}
