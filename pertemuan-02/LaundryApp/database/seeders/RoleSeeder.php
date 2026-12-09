<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            ['name' => 'owner', 'description' => 'Pemilik usaha, akses semua cabang'],
            ['name' => 'admin_cabang', 'description' => 'Admin operasional cabang'],
            ['name' => 'kasir', 'description' => 'Kasir dan penerimaan order'],
            ['name' => 'operator', 'description' => 'Operator produksi'],
            ['name' => 'keuangan', 'description' => 'Keuangan: pembayaran, kas, dan laporan'],
        ];

        foreach ($roles as $role) {
            Role::updateOrCreate(['name' => $role['name']], $role);
        }
    }
}
