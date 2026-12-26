<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Product;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        User::firstOrCreate(
            ['email' => 'demo@example.com'],
            [
                'name' => 'Demo Customer',
                'password' => Hash::make('password'),
            ]
        );

        Product::firstOrCreate(
            ['name' => 'Demo Laptop'],
            [
                'price' => 1000,
                'stock' => 10,
            ]
        );

        Product::firstOrCreate(
            ['name' => 'Demo Mouse'],
            [
                'price' => 25,
                'stock' => 100,
            ]
        );

        Product::firstOrCreate(
            ['name' => 'Demo Keyboard'],
            [
                'price' => 75,
                'stock' => 50,
            ]
        );
    }
}
