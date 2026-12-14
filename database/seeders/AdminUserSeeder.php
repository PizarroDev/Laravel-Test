<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RoleSeeder::class);

        User::updateOrCreate(
            ['name' => 'administrador'],
            [
                'email' => 'admin@admin.com',
                'password' => Hash::make('password'),
            ],
        )->syncRoles(['admin']);
    }
}
