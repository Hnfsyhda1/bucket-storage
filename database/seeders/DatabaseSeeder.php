<?php

namespace Database\Seeders;

use App\Models\Bucket;
use App\Models\Folder;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $buckets = [
            'bucket-akademik' => [
                'desc' => 'Penyimpanan data mahasiswa',
                'folders' => ['Data Mahasiswa', 'Data Nilai', 'Kartu_Rencana_Studi', 'Transkrip_Nilai'],
            ],
            'bucket-dosen' => [
                'desc' => 'Penyimpanan data dosen',
                'folders' => ['Data Dosen', 'RPS', 'Materi_Pengajaran'],
            ],
            'bucket-materi' => [
                'desc' => 'Penyimpanan materi perkuliahan',
                'folders' => ['Cloud Computing', 'Web Programming', 'Basis Data'],
            ],
            'bucket-administrasi' => [
                'desc' => 'Dokumen administrasi',
                'folders' => ['Surat Masuk', 'Surat Keluar', 'SOP'],
            ],
            'bucket-arsip' => [
                'desc' => 'Penyimpanan arsip akademik',
                'folders' => ['Arsip 2025', 'Arsip 2026'],
            ],
        ];

        foreach ($buckets as $name => $info) {
            $bucket = Bucket::firstOrCreate(
                ['name' => $name],
                ['description' => $info['desc']]
            );

            foreach ($info['folders'] as $folderName) {
                Folder::firstOrCreate([
                    'bucket_id' => $bucket->id,
                    'parent_id' => null,
                    'name' => $folderName,
                ]);
            }
        }
    }
}
