<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $roles = Role::pluck('id', 'name');
        $b = Branch::pluck('id', 'code');

        $make = function (string $email, string $name, string $role, array $branches) use ($roles) {
            $user = User::updateOrCreate(
                ['email' => $email],
                [
                    'name' => $name,
                    'password' => Hash::make('password'),
                    'role_id' => $roles[$role],
                    'is_active' => true,
                    'email_verified_at' => now(),
                ]
            );
            $user->branches()->syncWithoutDetaching($branches);

            return $user;
        };

        $make('owner@laundry.test', 'Pemilik Usaha', 'owner', [
            $b['BJM'] => ['is_default' => true],
            $b['SMD'] => ['is_default' => false],
            $b['BPN'] => ['is_default' => false],
        ]);

        $make('admin.bjm@laundry.test', 'Admin Banjarmasin', 'admin_cabang', [$b['BJM'] => ['is_default' => true]]);
        $make('admin.bpn@laundry.test', 'Admin Balikpapan', 'admin_cabang', [$b['BPN'] => ['is_default' => true]]);
        $make('kasir.bjm@laundry.test', 'Kasir Banjarmasin', 'kasir', [$b['BJM'] => ['is_default' => true]]);
        $make('kasir.smd@laundry.test', 'Kasir Samarinda', 'kasir', [$b['SMD'] => ['is_default' => true]]);
        $make('operator.bjm@laundry.test', 'Operator Banjarmasin', 'operator', [$b['BJM'] => ['is_default' => true]]);
        $make('keuangan@laundry.test', 'Staf Keuangan', 'keuangan', [$b['BJM'] => ['is_default' => true]]);
    }
}
