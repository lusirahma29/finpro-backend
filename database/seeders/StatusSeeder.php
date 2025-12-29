<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class StatusSeeder extends Seeder
{
    public function run()
    {
        DB::table('statuses')->insert([
            [
                'code' => 'pending',
                'label' => 'Menunggu Persetujuan',
                'color' => 'yellow',
                'description' => 'Surat sedang menunggu persetujuan admin',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'code' => 'approved',
                'label' => 'Disetujui',
                'color' => 'green',
                'description' => 'Surat telah disetujui dan ditandatangani',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'code' => 'rejected',
                'label' => 'Ditolak',
                'color' => 'red',
                'description' => 'Surat ditolak oleh admin',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }
}
