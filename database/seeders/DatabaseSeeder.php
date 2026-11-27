<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@bmkg.sabang.go.id'],
            [
                'name' => 'Admin STAMET Sabang',
                'password' => Hash::make('password'),
            ]
        );
    }
}