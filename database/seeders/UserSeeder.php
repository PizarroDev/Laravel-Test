<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(['name' => 'admin'], ['password' => 'admin1234'])->syncRoles(['admin']);
        User::updateOrCreate(['name' => 'usuario'], ['password' => 'usuario1234'])->syncRoles(['user']);

        $usuarios = [
            ['name' => 'maria.gonzalez', 'email' => 'maria.gonzalez@example.com'],
            ['name' => 'juan.perez', 'email' => 'juan.perez@example.com'],
            ['name' => 'camila.soto', 'email' => 'camila.soto@example.com'],
            ['name' => 'diego.rojas', 'email' => 'diego.rojas@example.com'],
            ['name' => 'sin.posts', 'email' => 'sin.posts@example.com'],
            ['name' => 'valentina.munoz', 'email' => 'valentina.munoz@example.com'],
            ['name' => 'sebastian.diaz', 'email' => 'sebastian.diaz@example.com'],
            ['name' => 'fernanda.silva', 'email' => 'fernanda.silva@example.com'],
            ['name' => 'matias.contreras', 'email' => 'matias.contreras@example.com'],
            ['name' => 'josefa.morales', 'email' => 'josefa.morales@example.com'],
            ['name' => 'tomas.araya', 'email' => 'tomas.araya@example.com'],
        ];

        foreach ($usuarios as $datos) {
            User::firstOrCreate(
                ['name' => $datos['name']],
                [
                    'email' => $datos['email'],
                    'email_verified_at' => now(),
                    'password' => Hash::make('password'),
                ],
            )->syncRoles(['user']);
        }
    }
}
