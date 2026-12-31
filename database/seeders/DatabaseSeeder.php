<?php

namespace Database\Seeders;

use App\Models\JenisPupuk;
use App\Models\Pengaturan;
use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['admin_kios', 'ketua_kelompok', 'petani'] as $role) {
            Role::findOrCreate($role, 'web');
        }

        $pupuk = [
            'UREA' => 'Urea',
            'NPK' => 'NPK',
            'NPK_FORMULA' => 'NPK Formula',
            'ORGANIK' => 'Organik',
            'ZA' => 'ZA',
        ];

        foreach ($pupuk as $kode => $nama) {
            JenisPupuk::query()->firstOrCreate(['kode' => $kode], ['nama' => $nama]);
        }

        Pengaturan::query()->firstOrCreate(['key' => 'kode_kios'], ['value' => '']);
        Pengaturan::query()->firstOrCreate(['key' => 'nama_kios'], ['value' => 'UD. Rahma Tani']);

        $admin = User::query()->firstOrCreate(
            ['username' => 'admin'],
            ['name' => 'Admin Kios', 'password' => env('ADMIN_PASSWORD', 'password'), 'is_active' => true],
        );
        $admin->assignRole('admin_kios');
    }
}
