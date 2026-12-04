<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        $superAdminRole = Role::where('name', 'super_admin')->firstOrFail();

        User::firstOrCreate(
            ['email' => env('SUPER_ADMIN_EMAIL', 'superadmin@gmail.com')],
            [
                'full_name'   => 'Super Admin',
                'father_name' => null,
                'password'    => Hash::make((string) env('SUPER_ADMIN_PASSWORD', 'a12345678')),
                'role_id'     => $superAdminRole->id,
                'status'      => 'active',
            ]
        );
    }
}
