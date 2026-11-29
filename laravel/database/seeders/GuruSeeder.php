<?php

namespace Database\Seeders;

use App\Models\Guru;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class GuruSeeder extends Seeder
{
    public function run(): void
    {
        $gurus = [
            [
                'nip' => '199001012020011001',
                'nama_lengkap' => 'DEWI SYAROH HIDAYATI, S.Pd',
                'password' => Hash::make('password123'),
            ],
            [
                'nip' => '199202022020012002',
                'nama_lengkap' => 'Dewi aisyah, S.pd',
                'password' => Hash::make('password123'),
            ],
            [
                'nip' => '198803032015033003',
                'nama_lengkap' => 'zainal abidin,S.Kom,MM',
                'password' => Hash::make('password123'),
            ],
            [
                'nip' => '199504042022212004',
                'nama_lengkap' => 'jefri nur ardiansyah, S.Pd',
                'password' => Hash::make('password123'),
            ],
            [
                'nip' => '197211022022212006',
                'nama_lengkap' => 'TRIYANI, ST',
                'password' => Hash::make('password123'),
            ],
            [
                'nik' => '3509010190010005',
                'nama_lengkap' => 'Rina Marlina, S.Pd',
                'password' => Hash::make('password123'),
            ],
        ];

        foreach ($gurus as $guru) {
            $key = $guru['nip'] ?? $guru['nik'];
            $keyField = isset($guru['nip']) ? 'nip' : 'nik';
            Guru::firstOrCreate([$keyField => $key], $guru);
        }
    }
}
