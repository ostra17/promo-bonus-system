<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Promocode;
use Illuminate\Support\Facades\Hash;

class PromoSeeder extends Seeder
{
    public function run(): void
    {
        // Создаем тестового игрока
        User::firstOrCreate(
            ['email' => 'player@example.com'],
            [
                'name' => 'Test Player',
                'password' => Hash::make('password123'),
                'balance' => 100.00
            ]
        );

        // Создаем тестовые промокоды
        Promocode::firstOrCreate(['code' => 'WELCOME100'], ['bonus_amount' => 100.00, 'is_active' => true]);
        Promocode::firstOrCreate(['code' => 'BONUS500'], ['bonus_amount' => 500.00, 'is_active' => true]);
        Promocode::firstOrCreate(['code' => 'EXPIRED20'], [
            'bonus_amount' => 20.00, 
            'expires_at' => now()->subDays(5), 
            'is_active' => true
        ]);
    }
}