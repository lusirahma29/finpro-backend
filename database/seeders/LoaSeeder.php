<?php

namespace Database\Seeders;

use App\Models\Loa;
use App\Models\Status;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class LoaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $user = User::first();

        $pendingStatus = Status::where('code', 'pending')->first();

        if ($user) {
            Loa::create([
                'user_id' => $user->id,
                'nama' => 'Intan',
                'nim' => '123456789',
                'universitas' => 'Universitas z',
                'aktivitas' => 'Program MBKM',
                'status_id' => $pendingStatus->id,
            ]);
        }
    }
}
