<?php

namespace Database\Seeders;

use App\Models\Tenant;
use App\Models\SubscriptionPackage;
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
            'subscription_status' => 'active',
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
            'name' => 'Staf Kemahasiswaan Demo',
            'email' => 'kemahasiswaan@universitasdemo.ac.id',
            'username' => 'stafkemahasiswaan',
            'password' => Hash::make('Password123!'),
            'role' => 'staf_kemahasiswaan',
            'identity_number' => '199001012015012001',
            'email_verified_at' => now(),
        ]);

        User::create([
            'tenant_id' => $tenant->id,
            'name' => 'Prof. Dr. Budi Santoso',
            'email' => 'pimpinan@universitasdemo.ac.id',
            'username' => 'pimpinan',
            'password' => Hash::make('Password123!'),
            'role' => 'pimpinan',
            'identity_number' => '198501012010011001',
            'email_verified_at' => now(),
        ]);

        User::create([
            'tenant_id' => $tenant->id,
            'name' => 'Pak Ahmad Hidayat',
            'email' => 'dosen@universitasdemo.ac.id',
            'username' => 'dosendemo1',
            'password' => Hash::make('Password123!'),
            'role' => 'dosen',
            'identity_number' => '199201012018011001',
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
        // Create subscription packages
        // Trial Package (auto-assigned on registration)
        SubscriptionPackage::create([
            'name' => 'Trial',
            'slug' => 'trial',
            'description' => 'Paket percobaan gratis 7 hari',
            'price' => 0,
            'duration_days' => 7,
            'max_users' => 10,
            'max_reports_per_month' => 20,
            'features' => ['Akses Dasar', 'Email Support'],
            'is_active' => true,
            'is_trial' => true,
            'sort_order' => 0,
        ]);

        SubscriptionPackage::create([
            'name' => 'Starter',
            'slug' => 'starter',
            'description' => 'Untuk kampus kecil',
            'price' => 99000,
            'duration_days' => 30,
            'max_users' => 25,
            'max_reports_per_month' => 50,
            'features' => ['Email Support'],
            'is_trial' => false,
            'sort_order' => 1,
        ]);

        SubscriptionPackage::create([
            'name' => 'Professional',
            'slug' => 'professional',
            'description' => 'Untuk kampus menengah',
            'price' => 249000,
            'duration_days' => 30,
            'max_users' => 100,
            'max_reports_per_month' => 200,
            'features' => ['Priority Support', 'Export Data'],
            'is_trial' => false,
            'sort_order' => 2,
        ]);

        SubscriptionPackage::create([
            'name' => 'Enterprise',
            'slug' => 'enterprise',
            'description' => 'Untuk kampus besar',
            'price' => 499000,
            'duration_days' => 30,
            'max_users' => 500,
            'max_reports_per_month' => 1000,
            'features' => ['24/7 Support', 'Export Data', 'Custom Branding', 'API Access'],
            'is_trial' => false,
            'sort_order' => 3,
        ]);
    }
}
