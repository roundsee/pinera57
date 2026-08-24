<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class TblKodeposSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Tentukan path lokasi file JSON Anda disimpan
        // Disarankan simpan file 'tbl_kodepos.json' di folder: storage/app/tbl_kodepos.json
        $filePath = storage_path('app/tbl_kodepos.json');

        if (!File::exists($filePath)) {
            $this->command->error("File JSON tidak ditemukan di: {$filePath}");
            return;
        }

        $this->command->info("Sedang membaca data kodepos...");

        // 2. Decode isi file JSON
        $jsonContent = File::get($filePath);
        $dataMatrix = json_decode($jsonContent, true);

        // Ambil array di dalam properti key "select * from tbl_kodepos"
        $kodeposData = $dataMatrix['select * from tbl_kodepos'] ?? [];

        if (empty($kodeposData)) {
            $this->command->error("Format data di dalam JSON tidak sesuai atau kosong.");
            return;
        }

        // 3. Gunakan metode Chunking (di-insert per 2000 baris agar tidak Overload)
        $chunks = array_chunk($kodeposData, 2000);
        
        $this->command->getOutput()->progressStart(count($chunks));

        foreach ($chunks as $chunk) {
            $insertData = [];

            foreach ($chunk as $row) {
                $insertData[] = [
                    'id'        => $row['id'],
                    'kelurahan' => $row['kelurahan'],
                    'name'      => $row['name'], // Kecamatan
                    'city'      => $row['city'], // Kotakab
                    'province'  => $row['province'],
                    'kodepos'   => $row['kodepos'],
                    'prov_id'   => $row['prov_id'] ?? null,
                    'city_id'   => $row['city_id'] ?? null,
                    // Jika ingin menggunakan waktu saat ini ganti dengan now(), 
                    // jika ingin mempertahankan tanggal asli dari JSON gunakan $row['created_at']
                    'created_at'=> $row['created_at'] ?? now(),
                    'updated_at'=> $row['updated_at'] ?? now(),
                ];
            }

            // Gunakan DB::table agar proses insert massal (bulk insert) jauh lebih cepat
            DB::table('tbl_kodepos')->insert($insertData);

            $this->command->getOutput()->progressAdvance();
        }

        $this->command->getOutput()->progressFinish();
        $this->command->info("Seeding tbl_kodepos berhasil diselesaikan!");
    }
}