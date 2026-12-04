<?php

namespace Database\Seeders;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Seed report templates first (global templates)
        // $this->call(ReportTemplateSeeder::class);
        // Create Super Admin (no tenant)
        User::create([
            'name' => 'Super Admin',
            'email' => 'superadmin@ereport.systems',
            'username' => 'superadmin',
            'password' => Hash::make('Password123!'),
            'role' => 'super_admin',
            'email_verified_at' => now(),
        ]);

        // Create a demo tenant (kampus)
        $tenant = Tenant::create([
            'name' => 'Universitas Demo',
            'email' => 'admin@universitasdemo.ac.id',
            'institution_code' => '012345',
            'join_code' => 'DEMO01',
            'phone' => '+6221123456',
            'address' => 'Jl. Pendidikan No. 1',
            'province' => 'DKI Jakarta',
            'city' => 'Jakarta Pusat',
        ]);

        // Create tenant users
        User::create([
            'tenant_id' => $tenant->id,
            'name' => 'Admin Kampus',
            'email' => 'admin@universitasdemo.ac.id',
            'username' => 'admintenant',
            'password' => Hash::make('Password123!'),
            'role' => 'admin_tenant',
            'email_verified_at' => now(),
        ]);

        User::create([
            'tenant_id' => $tenant->id,
            'name' => 'Pengelola Aduan Demo',
            'email' => 'pengelola@universitasdemo.ac.id',
            'username' => 'stafftenant',
            'password' => Hash::make('Password123!'),
            'role' => 'staff_tenant',
            'identity_number' => '199001012015012001',
            'email_verified_at' => now(),
        ]);

        // Demo students (mahasiswa)
        $mahasiswa = [
            ['Andi Pratama', 'mahasiswa@universitasdemo.ac.id', 'mahasiswademo1', '2021010001'],
            ['Siti Nurhaliza', 'mahasiswa2@universitasdemo.ac.id', 'mahasiswademo2', '2021010002'],
            ['Budi Hartono', 'mahasiswa3@universitasdemo.ac.id', 'mahasiswademo3', '2021010003'],
            ['Citra Lestari', 'mahasiswa4@universitasdemo.ac.id', 'mahasiswademo4', '2021010004'],
        ];
        foreach ($mahasiswa as [$name, $email, $username, $nim]) {
            User::create([
                'tenant_id' => $tenant->id,
                'name' => $name,
                'email' => $email,
                'username' => $username,
                'password' => Hash::make('Password123!'),
                'role' => 'mahasiswa',
                'identity_number' => $nim,
                'email_verified_at' => now(),
            ]);
        }
    }
}
